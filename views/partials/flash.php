<?php foreach ($messagesFlash ?? [] as $m): ?>
  <div class="alerte alerte--<?= e($m['type']) ?>" role="<?= $m['type'] === 'erreur' ? 'alert' : 'status' ?>"><?= e($m['message']) ?></div>
<?php endforeach; ?>
