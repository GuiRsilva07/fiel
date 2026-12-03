<?php $editing = !empty($c['id']); $err = fn($k) => isset($errors[$k]) ? '<span class="ds-field-error">' . e($errors[$k]) . '</span>' : ''; ?>
<div class="page-head">
  <div>
    <a class="crumb" href="<?= $editing ? '/clientes/' . (int)$c['id'] : '/clientes' ?>"><?php partial('icon', ['name' => 'voltar']) ?> <?= $editing ? e($c['name']) : 'Clientes' ?></a>
    <h1 class="page-title"><?= $editing ? 'Editar cliente' : 'Novo cliente' ?></h1>
    <p class="page-lead">Nome e WhatsApp bastam. Limite e prazo já vêm com o padrão da loja.</p>
  </div>
</div>
<form class="ds-card card-pad form-narrow" method="post" novalidate>
  <?= csrf_field() ?>
  <div class="form-grid">
    <label class="ds-field full"><span class="ds-field-label">Nome</span><input class="ds-input" name="name" value="<?= old('name', $c['name']) ?>" required autofocus maxlength="80" <?= isset($errors['name']) ? 'aria-invalid="true"' : '' ?>><?= $err('name') ?></label>
    <label class="ds-field full"><span class="ds-field-label">WhatsApp</span><input class="ds-input tabular" name="phone" value="<?= old('phone', $c['phone'] ? phone_br($c['phone']) : '') ?>" inputmode="tel" placeholder="(11) 98765-4321" data-phone <?= isset($errors['phone']) ? 'aria-invalid="true"' : '' ?>><span class="ds-field-hint">É para onde vai a cobrança.</span><?= $err('phone') ?></label>
    <label class="ds-field"><span class="ds-field-label">Limite de fiado</span><span class="input-money"><input class="ds-input" name="limit" value="<?= old('limit', money_input((int)$c['credit_limit_cents'])) ?>" inputmode="decimal" data-money></span><span class="ds-field-hint">Até quanto pode dever.</span><?= $err('limit') ?></label>
    <label class="ds-field"><span class="ds-field-label">Prazo para pagar</span><select class="ds-input ds-select" name="term">
      <?php foreach ([7, 15, 30, 45, 60] as $d): ?><option value="<?= $d ?>" <?= (int)($_POST['term'] ?? $c['term_days']) === $d ? 'selected' : '' ?>><?= $d ?> dias</option><?php endforeach; ?>
    </select><span class="ds-field-hint">Conta a partir de cada compra.</span><?= $err('term') ?></label>
    <label class="ds-field full"><span class="ds-field-label">Observações <span class="muted">(opcional)</span></span><textarea class="ds-input" name="notes" maxlength="500" placeholder="Ex.: paga sempre no dia 5, quando recebe."><?= old('notes', $c['notes']) ?></textarea></label>
  </div>
  <div class="row mt-5 form-actions">
    <a class="ds-button" href="<?= $editing ? '/clientes/' . (int)$c['id'] : '/clientes' ?>">Cancelar</a>
    <button class="ds-button" data-variant="primary" type="submit"><?= $editing ? 'Salvar alterações' : 'Cadastrar cliente' ?></button>
  </div>
</form>
