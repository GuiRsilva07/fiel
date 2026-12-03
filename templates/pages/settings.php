<?php $isOwner = current_user()['role'] === 'owner'; $err = fn($k) => isset($errors[$k]) ? '<span class="ds-field-error">' . e($errors[$k]) . '</span>' : ''; ?>
<div class="page-head">
  <div>
    <h1 class="page-title">Configurações</h1>
    <p class="page-lead">Dados da loja, chave Pix, regras padrão do fiado e a mensagem de cobrança.</p>
  </div>
</div>
<?php if (!$isOwner): ?><div class="ds-callout" data-tone="info"><strong>Só o dono da conta altera as configurações</strong><div>Você pode lançar, cobrar e consultar clientes normalmente.</div></div><?php endif; ?>
<form method="post" class="stack mt-4">
  <?= csrf_field() ?>
  <fieldset class="ds-card card-pad plain" <?= $isOwner ? '' : 'disabled' ?>>
    <legend class="section-title">Loja</legend>
    <div class="form-grid mt-4">
      <label class="ds-field"><span class="ds-field-label">Nome do comércio</span><input class="ds-input" name="name" value="<?= old('name', $store['name']) ?>" required><?= $err('name') ?></label>
      <label class="ds-field"><span class="ds-field-label">Tipo</span><select class="ds-input ds-select" name="segment">
        <?php foreach (['mercadinho' => 'Mercadinho / mercearia', 'padaria' => 'Padaria', 'acougue' => 'Açougue', 'bar' => 'Bar / lanchonete', 'farmacia' => 'Farmácia', 'hortifruti' => 'Hortifrúti', 'outro' => 'Outro'] as $k => $l): ?><option value="<?= $k ?>" <?= $store['segment'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
      </select></label>
      <label class="ds-field"><span class="ds-field-label">Cidade</span><input class="ds-input" name="city" value="<?= old('city', $store['city']) ?>"></label>
    </div>
  </fieldset>

  <fieldset class="ds-card card-pad plain" <?= $isOwner ? '' : 'disabled' ?>>
    <legend class="section-title">Pix</legend>
    <div class="form-grid mt-4">
      <label class="ds-field"><span class="ds-field-label">Chave Pix</span><input class="ds-input mono" name="pix_key" value="<?= old('pix_key', $store['pix_key']) ?>" placeholder="CNPJ, celular, e-mail ou chave aleatória"><span class="ds-field-hint">Celular com DDD entre parênteses: (11) 98765-4321.</span></label>
      <label class="ds-field"><span class="ds-field-label">Nome do recebedor</span><input class="ds-input" name="pix_name" value="<?= old('pix_name', $store['pix_name']) ?>" maxlength="25"><span class="ds-field-hint">Como aparece no app do banco (até 25 letras).</span></label>
    </div>
    <?php if ($pixPreview): ?>
      <div class="pix-test mt-4">
        <div class="qr" data-qr="<?= e($pixPreview) ?>" role="img" aria-label="QR Code Pix de teste de R$ 10,00"></div>
        <div class="stack-sm">
          <strong class="strong">Confira antes de cobrar</strong>
          <span class="small muted">Abra o app do seu banco, leia este QR de R$ 10,00 e veja se o nome do recebedor está certo. Não precisa pagar.</span>
        </div>
      </div>
    <?php endif; ?>
  </fieldset>

  <fieldset class="ds-card card-pad plain" <?= $isOwner ? '' : 'disabled' ?>>
    <legend class="section-title">Regras do fiado</legend>
    <div class="form-grid mt-4">
      <label class="ds-field"><span class="ds-field-label">Prazo padrão</span><select class="ds-input ds-select" name="default_term_days">
        <?php foreach ([7, 15, 30, 45, 60] as $d): ?><option value="<?= $d ?>" <?= (int)$store['default_term_days'] === $d ? 'selected' : '' ?>><?= $d ?> dias</option><?php endforeach; ?>
      </select><?= $err('default_term_days') ?></label>
      <label class="ds-field"><span class="ds-field-label">Limite padrão para cliente novo</span><span class="input-money"><input class="ds-input" name="default_limit" value="<?= old('default_limit', money_input((int)$store['default_limit_cents'])) ?>" inputmode="decimal" data-money></span></label>
    </div>
  </fieldset>

  <fieldset class="ds-card card-pad plain" <?= $isOwner ? '' : 'disabled' ?>>
    <legend class="section-title">Mensagem de cobrança</legend>
    <label class="ds-field mt-4"><span class="sr-only">Mensagem</span><textarea class="ds-input" name="reminder_template" rows="4" <?= isset($errors['reminder_template']) ? 'aria-invalid="true"' : '' ?>><?= old('reminder_template', $store['reminder_template'] ?: default_reminder_template()) ?></textarea>
      <span class="ds-field-hint">Use <code>{nome}</code>, <code>{valor}</code>, <code>{saldo}</code>, <code>{vencimento}</code>, <code>{loja}</code> e <code>{link}</code>. Tom gentil cobra melhor.</span><?= $err('reminder_template') ?></label>
  </fieldset>
  <?php if ($isOwner): ?><div class="row form-actions"><button class="ds-button" data-variant="primary" type="submit">Salvar configurações</button></div><?php endif; ?>
</form>

<p class="section-eyebrow" id="equipe">Equipe</p>
<div class="grid-main">
  <div class="table-wrap">
    <table class="ds-table">
      <thead><tr><th>Nome</th><th class="hide-sm">E-mail</th><th>Papel</th><th class="hide-md">Desde</th></tr></thead>
      <tbody><?php foreach ($team as $t): ?><tr><td class="strong"><?= e($t['name']) ?></td><td class="hide-sm mono small"><?= e($t['email']) ?></td><td><span class="ds-badge" data-tone="<?= $t['role'] === 'owner' ? 'brand' : 'neutral' ?>"><?= $t['role'] === 'owner' ? 'Dono' : 'Balcão' ?></span></td><td class="hide-md tabular"><?= e(date_br($t['created_at'])) ?></td></tr><?php endforeach; ?></tbody>
    </table>
  </div>
  <?php if ($isOwner): ?>
  <form class="ds-card card-pad" method="post" action="/configuracoes/equipe">
    <?= csrf_field() ?>
    <h2 class="section-title">Dar acesso ao balcão</h2>
    <p class="small muted mt-3">Quem é do balcão lança e cobra, mas não apaga lançamentos nem muda configurações.</p>
    <div class="stack mt-4">
      <label class="ds-field"><span class="ds-field-label">Nome</span><input class="ds-input" name="name" required></label>
      <label class="ds-field"><span class="ds-field-label">E-mail</span><input class="ds-input" type="email" name="email" required></label>
      <button class="ds-button" type="submit">Gerar senha provisória</button>
    </div>
  </form>
  <?php endif; ?>
</div>
