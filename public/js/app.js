// =====================================================================
// Comptoir · scripts du site
//   1. Panier (stocké dans le navigateur, localStorage)
//   2. Panneau latéral du panier
//   3. Ajout au panier depuis les cartes produits
//   4. Recherche, filtre et tri du catalogue
//   5. Formulaires : un seul envoi à la fois
//   6. Messages : fermeture
//   7. Mot de passe : afficher, règles en direct, confirmation
//   8. Compteur de caractères
//
// Le panier est envoyé au serveur au format attendu par la procédure
// passerCommande : [{"id_produit": 3, "quantite": 2}, ...].
// Le serveur revérifie toujours le prix et le stock : rien n'est fait
// confiance côté navigateur.
// =====================================================================
'use strict';

const CLE_PANIER = 'comptoir.panier';
// mêmes limites que src/Models/Panier.php
const MAX_LIGNES = 50;
const MAX_QUANTITE = 99;
const maximum = (stock) => Math.min(stock, MAX_QUANTITE);
const euros = new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' });
const $ = (sel, racine = document) => racine.querySelector(sel);
const $$ = (sel, racine = document) => [...racine.querySelectorAll(sel)];

// ---------------------------------------------------------------- 1. Panier
const Panier = {
  lire() {
    try {
      const brut = JSON.parse(localStorage.getItem(CLE_PANIER) || '{}');
      // ne garde que les lignes valides
      return Object.fromEntries(Object.entries(brut)
        .filter(([, l]) => l && l.quantite > 0 && l.prix >= 0)
        .slice(0, MAX_LIGNES)
        .map(([id, l]) => [id, { ...l, quantite: Math.min(l.quantite, MAX_QUANTITE) }]));
    } catch {
      return {};
    }
  },
  ecrire(panier) {
    localStorage.setItem(CLE_PANIER, JSON.stringify(panier));
    document.dispatchEvent(new CustomEvent('panier:change'));
  },
  ajouter(produit) {
    const panier = this.lire();
    const ligne = panier[produit.id] || { ...produit, quantite: 0 };
    if (ligne.quantite >= maximum(produit.stock)) return false;
    if (!panier[produit.id] && Object.keys(panier).length >= MAX_LIGNES) return false;
    ligne.quantite += 1;
    ligne.stock = produit.stock;
    ligne.prix = produit.prix;
    ligne.image = produit.image;
    panier[produit.id] = ligne;
    this.ecrire(panier);
    return true;
  },
  changerQuantite(id, delta) {
    const panier = this.lire();
    const ligne = panier[id];
    if (!ligne) return;
    ligne.quantite = Math.min(maximum(ligne.stock), ligne.quantite + delta);
    if (ligne.quantite <= 0) delete panier[id];
    this.ecrire(panier);
  },
  retirer(id) {
    const panier = this.lire();
    delete panier[id];
    this.ecrire(panier);
  },
  lignes() { return Object.entries(this.lire()).map(([id, l]) => ({ id, ...l })); },
  nombreArticles() { return this.lignes().reduce((n, l) => n + l.quantite, 0); },
  total() { return this.lignes().reduce((t, l) => t + l.prix * l.quantite, 0); },
  pourCommande() {
    return this.lignes().map((l) => ({ id_produit: Number(l.id), quantite: l.quantite }));
  },
};

// ---------------------------------------------------------- notification
let minuterieNotif;
function notifier(message) {
  const zone = $('[data-notification]');
  if (!zone) return;
  zone.textContent = message;
  zone.classList.add('visible');
  clearTimeout(minuterieNotif);
  minuterieNotif = setTimeout(() => zone.classList.remove('visible'), 2400);
}

// ------------------------------------------------------- 2. Panneau panier
const tiroir = $('#panier');
const voile = $('[data-voile]');
const boutonOuvrir = $('[data-ouvrir-panier]');

let minuterieVoile;
function ouvrirPanier() {
  clearTimeout(minuterieVoile);   // réouverture pendant le fondu de fermeture
  voile.hidden = false;
  requestAnimationFrame(() => voile.classList.add('visible'));
  tiroir.classList.add('ouvert');
  tiroir.setAttribute('aria-hidden', 'false');
  boutonOuvrir.setAttribute('aria-expanded', 'true');
  document.body.classList.add('tiroir-ouvert');
  tiroir.focus();
}

function fermerPanier() {
  voile.classList.remove('visible');
  tiroir.classList.remove('ouvert');
  tiroir.setAttribute('aria-hidden', 'true');
  boutonOuvrir.setAttribute('aria-expanded', 'false');
  document.body.classList.remove('tiroir-ouvert');
  minuterieVoile = setTimeout(() => { voile.hidden = true; }, 250);
  boutonOuvrir.focus();
}

const echapper = (t) => String(t).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

function afficherPanier() {
  const lignes = Panier.lignes();
  const corps = $('[data-lignes-panier]');
  const pied = $('[data-pied-panier]');

  const compteur = $('[data-compteur-panier]');
  const nb = Panier.nombreArticles();
  compteur.textContent = nb;
  compteur.hidden = nb === 0;
  boutonOuvrir.setAttribute('aria-label', `Ouvrir le panier (${nb} article${nb > 1 ? 's' : ''})`);

  if (lignes.length === 0) {
    corps.innerHTML = `
      <div class="panier-vide">
        <p>Votre panier est vide.</p>
        <a class="bouton" href="/">Découvrir le catalogue</a>
      </div>`;
    pied.hidden = true;
    return;
  }

  // seules les URL du site (/...) ou en https sont acceptées
  const vignette = (l) => (typeof l.image === 'string' && (l.image.startsWith('/') || l.image.startsWith('https://'))
    ? `<img class="ligne-panier__vignette" src="${echapper(l.image)}" alt="">` : '');

  corps.innerHTML = lignes.map((l) => `
    <div class="ligne-panier${vignette(l) ? ' ligne-panier--photo' : ''}">
      ${vignette(l)}
      <div>
        <p class="ligne-panier__nom">${echapper(l.nom)}</p>
        <p class="ligne-panier__pu">${euros.format(l.prix)} l'unité</p>
      </div>
      <p class="ligne-panier__total">${euros.format(l.prix * l.quantite)}</p>
      <div class="ligne-panier__actions">
        <div class="quantite">
          <button type="button" data-moins="${l.id}" aria-label="Retirer un ${echapper(l.nom)}">−</button>
          <output aria-label="Quantité">${l.quantite}</output>
          <button type="button" data-plus="${l.id}" aria-label="Ajouter un ${echapper(l.nom)}" ${l.quantite >= maximum(l.stock) ? 'disabled' : ''}>+</button>
        </div>
        <button type="button" class="lien-retirer" data-retirer="${l.id}">Retirer</button>
      </div>
    </div>`).join('');

  $('[data-total-panier]').textContent = euros.format(Panier.total());
  $('[data-champ-panier]').value = JSON.stringify(Panier.pourCommande());
  pied.hidden = false;
}

if (tiroir) {
  boutonOuvrir.addEventListener('click', ouvrirPanier);
  $('[data-fermer-panier]').addEventListener('click', fermerPanier);
  voile.addEventListener('click', fermerPanier);
  document.addEventListener('keydown', (ev) => {
    if (ev.key === 'Escape' && tiroir.classList.contains('ouvert')) fermerPanier();
  });

  tiroir.addEventListener('click', (ev) => {
    const cible = ev.target.closest('button');
    if (!cible) return;
    if (cible.dataset.plus) Panier.changerQuantite(cible.dataset.plus, +1);
    if (cible.dataset.moins) Panier.changerQuantite(cible.dataset.moins, -1);
    if (cible.dataset.retirer) Panier.retirer(cible.dataset.retirer);
  });

  // le panier peut aussi changer dans un autre onglet
  window.addEventListener('storage', (ev) => { if (ev.key === CLE_PANIER) afficherPanier(); });
  document.addEventListener('panier:change', afficherPanier);
  afficherPanier();
}

// ------------------------------------------------------- 3. Ajout au panier
$$('[data-ajouter]').forEach((bouton) => {
  bouton.addEventListener('click', () => {
    const carte = bouton.closest('[data-produit]');
    const produit = {
      id: carte.dataset.id,
      nom: carte.dataset.nom,
      prix: Number(carte.dataset.prix),
      stock: Number(carte.dataset.stock),
      image: carte.dataset.image || '',
    };
    if (Panier.ajouter(produit)) {
      notifier(`« ${produit.nom} » ajouté au panier`);
      const pastille = $('[data-compteur-panier]');
      pastille.classList.remove('rebond');
      void pastille.offsetWidth;   // relance l'animation
      pastille.classList.add('rebond');
    } else {
      // produit absent du panier : c'est la limite de lignes qui a refusé l'ajout
      notifier(Panier.lire()[produit.id]
        ? `Quantité maximale atteinte pour « ${produit.nom} »`
        : `Panier complet : ${MAX_LIGNES} produits différents au maximum`);
    }
  });
});

// ------------------------------------------- 4. Recherche, filtre et tri
const catalogue = $('[data-catalogue]');
const grille = catalogue && $('[data-grille]', catalogue);

if (grille) {
  const cartes = $$('[data-produit]', grille);
  const champTexte = $('[data-filtre-texte]', catalogue);
  const caseStock = $('[data-filtre-stock]', catalogue);
  const choixTri = $('[data-tri]', catalogue);
  const compte = $('[data-compte]', catalogue);
  const aucun = $('[data-aucun-resultat]', catalogue);

  const normaliser = (t) => t.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();

  function appliquer() {
    const recherche = normaliser(champTexte.value.trim());
    let visibles = 0;

    cartes.forEach((carte) => {
      const ok = normaliser(carte.dataset.nom).includes(recherche)
        && (!caseStock.checked || Number(carte.dataset.stock) > 0);
      carte.hidden = !ok;
      if (ok) visibles += 1;
    });

    const tri = choixTri.value;
    const cle = (c) => (tri === 'rang' ? Number(c.dataset.rang) : Number(c.dataset.prix));
    const sens = tri === 'prix-desc' ? -1 : 1;
    [...cartes].sort((a, b) => (cle(a) - cle(b)) * sens).forEach((c) => grille.appendChild(c));

    compte.textContent = `${visibles} produit${visibles > 1 ? 's' : ''}`;
    aucun.hidden = visibles !== 0;
  }

  champTexte.addEventListener('input', appliquer);
  caseStock.addEventListener('change', appliquer);
  choixTri.addEventListener('change', appliquer);
}

// ------------------------------------- 5. Formulaires : un seul envoi à la fois
// Évite une commande ou un paiement en double si on clique deux fois.
$$('form[method="post"]').forEach((form) => {
  form.addEventListener('submit', (ev) => {
    if (ev.defaultPrevented) return;   // envoi refusé dans la boîte de confirmation
    // désactivé après l'envoi pour ne pas bloquer la soumission elle-même
    setTimeout(() => $$('button[type="submit"]', form).forEach((b) => { b.disabled = true; }), 0);
  });
});
// retour arrière du navigateur : la page revient de son cache, on réactive les boutons
window.addEventListener('pageshow', (ev) => {
  if (ev.persisted) $$('form[method="post"] button[type="submit"]').forEach((b) => { b.disabled = false; });
});

// ---------------------------------------------------- 6. Messages : fermeture
$$('.contenu > .alerte[role]').forEach((alerte) => {
  const fermer = document.createElement('button');
  fermer.type = 'button';
  fermer.className = 'alerte__fermer';
  fermer.setAttribute('aria-label', 'Fermer le message');
  fermer.textContent = '×';
  fermer.addEventListener('click', () => alerte.remove());
  alerte.appendChild(fermer);

  // seuls les succès partent seuls : erreurs et informations restent à lire
  if (alerte.classList.contains('alerte--succes')) {
    setTimeout(() => {
      alerte.classList.add('alerte--part');
      setTimeout(() => alerte.remove(), 450);
    }, 6000);
  }
});

// ----------------------------- 7. Mot de passe : afficher, règles, confirmation
$$('input[type="password"]').forEach((champ) => {
  const boite = document.createElement('span');
  boite.className = 'mdp';
  champ.before(boite);
  const bouton = document.createElement('button');
  bouton.type = 'button';
  bouton.textContent = 'Afficher';
  bouton.setAttribute('aria-pressed', 'false');
  bouton.addEventListener('click', () => {
    const visible = champ.type === 'password';
    champ.type = visible ? 'text' : 'password';
    bouton.textContent = visible ? 'Masquer' : 'Afficher';
    bouton.setAttribute('aria-pressed', String(visible));
  });
  boite.append(champ, bouton);
});

$$('[data-mdp-nouveau]').forEach((champ) => {
  const form = champ.form;
  const confirme = $('[data-mdp-confirme]', form);
  const message = $('[data-correspondance]', form);
  // mêmes règles que Utilisateur::validerMotDePasse (PHP revérifie toujours)
  const regles = {
    longueur: (v) => v.length >= 8 && new TextEncoder().encode(v).length <= 72,
    lettre: (v) => /[A-Za-z]/.test(v),
    chiffre: (v) => /\d/.test(v),
  };
  const verifier = () => {
    let toutBon = true;
    $$('[data-regle]', form).forEach((li) => {
      const ok = regles[li.dataset.regle](champ.value);
      li.classList.toggle('ok', ok);
      toutBon = toutBon && ok;
    });
    champ.setCustomValidity(champ.value && !toutBon ? 'Le mot de passe ne respecte pas les règles affichées.' : '');

    const pareil = champ.value === confirme.value;
    confirme.setCustomValidity(confirme.value && !pareil ? 'Les deux mots de passe ne sont pas identiques.' : '');
    message.classList.toggle('ok', pareil);
    message.textContent = confirme.value ? (pareil ? 'Les mots de passe correspondent' : 'Les mots de passe diffèrent') : '';
  };
  champ.addEventListener('input', verifier);
  confirme.addEventListener('input', verifier);
});

// ------------------------------------------------- 8. Compteur de caractères
$$('textarea[data-compter]').forEach((zone) => {
  const compte = document.createElement('small');
  compte.className = 'compte-caracteres';
  const maj = () => { compte.textContent = `${zone.value.length} / ${zone.maxLength}`; };
  zone.after(compte);
  zone.addEventListener('input', maj);
  maj();
});
