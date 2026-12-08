<div class="page-erreur">
  <h1><?= e($titre ?? 'Erreur interne') ?></h1>
  <p><?= e($message ?? "Une erreur inattendue s'est produite. Merci de réessayer plus tard.") ?></p>
  <p><a href="/">Retour au catalogue</a></p>
</div>
