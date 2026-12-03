<div class="error-page">
  <div class="ds-empty">
    <strong><?= e($title) ?></strong>
    <?= e($message) ?>
    <br><a class="ds-button" data-variant="primary" href="<?= current_user() ? '/painel' : '/' ?>">Voltar ao início</a>
  </div>
</div>
