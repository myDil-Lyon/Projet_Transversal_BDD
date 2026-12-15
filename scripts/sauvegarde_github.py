#!/usr/bin/env python3
"""Agent de sauvegarde hors serveur (exécuté par GitHub Actions).

    sauvegarder  se connecte en SSH au serveur, récupère un dump frais de la base,
                 le vérifie, le chiffre (AES-256-GCM) et écrit un fichier .enc
    dechiffrer   rend le .sql.gz d'une sauvegarde chiffrée (restauration)

Même si le serveur et l'ordinateur de l'équipe sont perdus, les archives
conservées par GitHub suffisent à reconstruire la base : il faut seulement la
phrase secrète (BACKUP_PASSPHRASE), gardée hors de GitHub.

Réglages (variables d'environnement, fournies par les secrets GitHub) :
    SERVER_HOST, SERVER_USER   adresse et compte du serveur
    SERVER_SSH_KEY             clé privée SSH dédiée (ne sert qu'à lancer la sauvegarde)
    SERVER_HOST_KEY            ligne known_hosts du serveur (anti-usurpation)
    BACKUP_PASSPHRASE          phrase secrète de chiffrement

Rien de secret n'est affiché : ni clé, ni phrase, ni contenu de la base.
"""
from __future__ import annotations

import argparse
import datetime as dt
import getpass
import gzip
import hashlib
import os
import subprocess
import sys
import tempfile
from pathlib import Path

from cryptography.hazmat.primitives.ciphers.aead import AESGCM
from cryptography.hazmat.primitives.kdf.scrypt import Scrypt

MAGIE = b"CPT1"                  # identifie le format (et sa version)
TAILLE_MIN = 2_000               # un dump complet fait toujours plus
TAILLE_MAX = 200 * 1024 * 1024   # garde-fou contre un flux sans fin
DELAI_SSH = 300                  # secondes


class ErreurSauvegarde(Exception):
    pass


# --------------------------------------------------------------------- chiffrement

def _cle(phrase: str, sel: bytes) -> bytes:
    return Scrypt(salt=sel, length=32, n=2**15, r=8, p=1).derive(phrase.encode("utf-8"))


def chiffrer(donnees: bytes, phrase: str) -> bytes:
    sel, nonce = os.urandom(16), os.urandom(12)
    # l'en-tête (magie + sel + nonce) est authentifié avec les données
    entete = MAGIE + sel + nonce
    return entete + AESGCM(_cle(phrase, sel)).encrypt(nonce, donnees, entete)


def dechiffrer(contenu: bytes, phrase: str) -> bytes:
    if contenu[:4] != MAGIE or len(contenu) < 4 + 16 + 12 + 16:
        raise ErreurSauvegarde("fichier inconnu : ce n'est pas une sauvegarde Comptoir chiffrée")
    entete, corps = contenu[:32], contenu[32:]
    try:
        return AESGCM(_cle(phrase, entete[4:20])).decrypt(entete[20:32], corps, entete)
    except Exception as exc:  # InvalidTag : mauvaise phrase ou fichier altéré
        raise ErreurSauvegarde("déchiffrement impossible : mauvaise phrase secrète ou fichier altéré") from exc


# --------------------------------------------------------------------- récupération

def verifier_dump(archive: bytes) -> int:
    """Contrôle l'archive reçue ; renvoie la taille du SQL décompressé."""
    if not TAILLE_MIN <= len(archive) <= TAILLE_MAX:
        raise ErreurSauvegarde(f"taille anormale de l'archive reçue ({len(archive)} octets)")
    try:
        sql = gzip.decompress(archive)
    except (OSError, EOFError) as exc:
        raise ErreurSauvegarde("l'archive reçue n'est pas un gzip valide") from exc
    if not sql.startswith(b"-- MySQL dump"):
        raise ErreurSauvegarde("le contenu n'est pas un dump MySQL")
    if b"Dump completed" not in sql[-300:]:
        raise ErreurSauvegarde("le dump est incomplet (pas de ligne « Dump completed »)")
    if b"CREATE TABLE `commandes`" not in sql:
        raise ErreurSauvegarde("le dump ne contient pas les tables attendues")
    return len(sql)


def recuperer_dump() -> bytes:
    hote, utilisateur = os.environ["SERVER_HOST"], os.environ["SERVER_USER"]
    with tempfile.TemporaryDirectory() as dossier:
        cle, connus = Path(dossier, "cle"), Path(dossier, "known_hosts")
        # écriture en octets : une fin de ligne \r\n rendrait la clé illisible pour ssh
        cle.write_bytes((os.environ["SERVER_SSH_KEY"].strip() + "\n").encode("utf-8"))
        cle.chmod(0o600)
        connus.write_bytes((os.environ["SERVER_HOST_KEY"].strip() + "\n").encode("utf-8"))
        resultat = subprocess.run(
            ["ssh", "-i", str(cle), "-o", "IdentitiesOnly=yes", "-o", "BatchMode=yes",
             "-o", "StrictHostKeyChecking=yes", "-o", f"UserKnownHostsFile={connus}",
             "-o", "ConnectTimeout=20", f"{utilisateur}@{hote}", "sauvegarde"],
            capture_output=True, timeout=DELAI_SSH, check=False)
    if resultat.returncode != 0:
        # la sortie d'erreur du serveur ne contient que des messages de sauvegarde
        raise ErreurSauvegarde("échec de la connexion ou de la sauvegarde sur le serveur :\n"
                               + resultat.stderr.decode("utf-8", "replace")[-1500:])
    return resultat.stdout


# --------------------------------------------------------------------- commandes

def commande_sauvegarder(args: argparse.Namespace) -> None:
    phrase = os.environ["BACKUP_PASSPHRASE"]
    if len(phrase) < 20:
        raise ErreurSauvegarde("BACKUP_PASSPHRASE est trop courte (20 caractères au moins)")
    archive = recuperer_dump()
    taille_sql = verifier_dump(archive)
    chiffre = chiffrer(archive, phrase)
    if dechiffrer(chiffre, phrase) != archive:      # relecture : on ne garde que ce qui se relit
        raise ErreurSauvegarde("la relecture de la sauvegarde chiffrée ne correspond pas")
    sortie = Path(args.sortie or f"comptoir_{dt.datetime.now(dt.timezone.utc):%Y-%m-%d_%H%M}.sql.gz.enc")
    sortie.write_bytes(chiffre)
    print(f"Sauvegarde OK : {sortie.name} ({len(chiffre)} octets chiffrés, "
          f"SQL de {taille_sql} octets, SHA-256 du fichier {hashlib.sha256(chiffre).hexdigest()[:16]}…)")


def commande_dechiffrer(args: argparse.Namespace) -> None:
    phrase = os.environ.get("BACKUP_PASSPHRASE") or getpass.getpass("Phrase secrète : ")
    archive = dechiffrer(Path(args.fichier).read_bytes(), phrase)
    verifier_dump(archive)
    sortie = Path(args.sortie or Path(args.fichier).name.removesuffix(".enc"))
    sortie.write_bytes(archive)
    print(f"Déchiffré : {sortie}\nRestauration : gunzip -c {sortie} | mysql -u root -p ecommerce")


def main() -> int:
    analyseur = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    sous = analyseur.add_subparsers(dest="commande", required=True)
    a = sous.add_parser("sauvegarder", help="récupère, vérifie et chiffre un dump")
    a.add_argument("--sortie", help="fichier .enc à écrire")
    a.set_defaults(action=commande_sauvegarder)
    b = sous.add_parser("dechiffrer", help="déchiffre une sauvegarde")
    b.add_argument("fichier")
    b.add_argument("--sortie", help="fichier .sql.gz à écrire")
    b.set_defaults(action=commande_dechiffrer)
    args = analyseur.parse_args()
    try:
        args.action(args)
    except ErreurSauvegarde as exc:
        print(f"ERREUR : {exc}", file=sys.stderr)
        return 1
    except OSError as exc:
        print(f"ERREUR : fichier inutilisable ({exc.strerror} : {exc.filename})", file=sys.stderr)
        return 1
    except KeyError as exc:
        print(f"ERREUR : variable d'environnement manquante : {exc.args[0]}", file=sys.stderr)
        return 2
    return 0


if __name__ == "__main__":
    sys.exit(main())
