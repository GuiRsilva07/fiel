<div class="auth-card">
  <a class="brand auth-brand-sm" href="/"><span class="brand-mark">F</span><span class="brand-name">Fiel</span></a>
  <h1 class="auth-title">Entrar</h1>
  <p class="small muted">Acesse o fiado da sua loja.</p>
  <?php if ($error): ?><div class="ds-callout mt-4" data-tone="crit"><strong><?= e($error) ?></strong></div><?php endif; ?>
  <form class="stack mt-5" method="post" action="/entrar">
    <?= csrf_field() ?>
    <label class="ds-field"><span class="ds-field-label">E-mail</span><input class="ds-input" type="email" name="email" value="<?= old('email') ?>" required autofocus autocomplete="email"></label>
    <label class="ds-field"><span class="ds-field-label">Senha</span><input class="ds-input" type="password" name="password" required autocomplete="current-password"></label>
    <button class="ds-button" data-variant="primary" data-size="lg" data-block type="submit">Entrar</button>
  </form>
  <div class="divider"><span>ou</span></div>
  <form method="post" action="/demo"><?= csrf_field() ?><button class="ds-button" data-block type="submit">Testar com uma loja de demonstração</button></form>
  <p class="small muted mt-5">Ainda não tem conta? <a href="/criar-conta">Criar conta grátis</a></p>
</div>
