<div class="avisos" id="avisos" aria-live="polite">
<?php foreach (take_flashes() as $f): ?>
  <div class="aviso" data-tom="<?= e($f['t']) ?>" role="status"><p><?= e($f['m']) ?></p><button type="button" aria-label="Fechar aviso" data-close-aviso>×</button></div>
<?php endforeach; ?>
</div>
