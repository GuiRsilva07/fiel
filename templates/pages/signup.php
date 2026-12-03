<?php $err = fn($k) => isset($errors[$k]) ? '<span class="ds-field-error">' . e($errors[$k]) . '</span>' : ''; $inv = fn($k) => isset($errors[$k]) ? 'aria-invalid="true"' : ''; ?>
<div class="auth-card">
  <a class="brand auth-brand-sm" href="/"><span class="brand-mark">F</span><span class="brand-name">Fiel</span></a>
  <h1 class="auth-title">Criar conta grátis</h1>
  <p class="small muted">Grátis até 30 clientes. Sem cartão de crédito.</p>
  <form class="stack mt-5" method="post" action="/criar-conta" novalidate>
    <?= csrf_field() ?>
    <label class="ds-field"><span class="ds-field-label">Nome do comércio</span><input class="ds-input" name="store" value="<?= old('store') ?>" placeholder="Mercadinho do Bairro" required autofocus <?= $inv('store') ?>><?= $err('store') ?></label>
    <div class="form-grid">
      <label class="ds-field"><span class="ds-field-label">Tipo</span><select class="ds-input ds-select" name="segment"><option value="mercadinho">Mercadinho</option><option value="padaria">Padaria</option><option value="acougue">Açougue</option><option value="bar">Bar / lanchonete</option><option value="farmacia">Farmácia</option><option value="outro">Outro</option></select></label>
      <label class="ds-field"><span class="ds-field-label">Cidade</span><input class="ds-input" name="city" value="<?= old('city', 'Mogi das Cruzes') ?>"></label>
    </div>
    <label class="ds-field"><span class="ds-field-label">Seu nome</span><input class="ds-input" name="name" value="<?= old('name') ?>" required autocomplete="name" <?= $inv('name') ?>><?= $err('name') ?></label>
    <label class="ds-field"><span class="ds-field-label">E-mail</span><input class="ds-input" type="email" name="email" value="<?= old('email') ?>" required autocomplete="email" <?= $inv('email') ?>><?= $err('email') ?></label>
    <label class="ds-field"><span class="ds-field-label">Senha</span><input class="ds-input" type="password" name="password" required minlength="8" autocomplete="new-password" <?= $inv('password') ?>><span class="ds-field-hint">Pelo menos 8 caracteres.</span><?= $err('password') ?></label>
    <button class="ds-button" data-variant="primary" data-size="lg" data-block type="submit">Criar conta</button>
  </form>
  <p class="small muted mt-5">Já tem conta? <a href="/entrar">Entrar</a></p>
</div>
