<h1>Mon carnet d'adresses</h1>
<?php require __DIR__ . '/_menu.php'; ?>

<div class="grille-2">
  <section>
    <?php if (!$adresses): ?>
      <p class="vide">Aucune adresse enregistrée.</p>
    <?php endif; ?>
    <?php foreach ($adresses as $a): ?>
      <article class="carte">
        <p><strong><?= e($a->libelle()) ?></strong>
          <?php if ($a->parDefaut()): ?><span class="badge badge--payee">Par défaut</span><?php endif; ?></p>
        <p><?= e($a->enLigne()) ?></p>
        <div class="actions-ligne">
          <?php if (!$a->parDefaut()): ?>
            <form method="post" action="/mon-compte/adresses/<?= $a->id() ?>/defaut">
              <?= champ_csrf() ?><button class="lien-bouton" type="submit">Utiliser par défaut</button>
            </form>
          <?php endif; ?>
          <form method="post" action="/mon-compte/adresses/<?= $a->id() ?>/retirer">
            <?= champ_csrf() ?><button class="lien-bouton lien-bouton--danger" type="submit">Retirer</button>
          </form>
        </div>
      </article>
    <?php endforeach; ?>
  </section>

  <section class="carte">
    <h2>Ajouter une adresse</h2>
    <?php require __DIR__ . '/_form_adresse.php'; ?>
  </section>
</div>
