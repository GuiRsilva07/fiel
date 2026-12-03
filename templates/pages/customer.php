<?php
$isOwner = current_user()['role'] === 'owner';
$use = min(100, round($c['usage'] * 100));
$pix = ($store['pix_key'] && $c['balance'] > 0) ? pix_payload($store['pix_key'], $store['pix_name'] ?: $store['name'], $store['city'], $c['overdue'] ?: $c['balance'], 'FIEL' . $c['id']) : null;
?>
<div class="page-head">
  <div>
    <a class="crumb" href="/clientes"><?php partial('icon', ['name' => 'voltar']) ?> Clientes</a>
    <div class="row"><h1 class="page-title"><?= e($c['name']) ?></h1><?= badge($c['situation']) ?></div>
    <p class="page-lead tabular"><?= e($c['phone'] ? phone_br($c['phone']) : 'Sem WhatsApp cadastrado') ?> · cliente desde <?= e(date_br($c['created_at'])) ?></p>
  </div>
  <div class="page-head-actions">
    <a class="ds-button" href="/clientes/<?= (int)$c['id'] ?>/editar"><?php partial('icon', ['name' => 'editar']) ?> Editar</a>
    <form method="post" action="/clientes/<?= (int)$c['id'] ?>/cobrar" target="_blank">
      <?= csrf_field() ?>
      <button class="ds-button" data-variant="primary" type="submit" <?= $c['balance'] <= 0 ? 'disabled' : '' ?>><?php partial('icon', ['name' => 'whatsapp']) ?> Cobrar no WhatsApp</button>
    </form>
  </div>
</div>

<?php if ($c['blocked']): ?>
<div class="ds-callout" data-tone="crit"><strong>Bloqueado para fiado</strong><div>Novas compras no fiado ficam travadas até você liberar. Pagamentos continuam entrando normalmente.</div></div>
<?php elseif ($c['overdue'] > 0): ?>
<div class="ds-callout" data-tone="<?= $c['situation'] === 'atrasado' ? 'crit' : 'warn' ?>"><strong><?= money($c['overdue']) ?> vencidos há <?= days_label($c['days_late']) ?></strong><div>A compra mais antiga em aberto venceu em <?= e(date_br($c['oldest_due'])) ?>.<?= $c['last_reminder'] ? ' Última cobrança enviada em ' . e(dt($c['last_reminder'])) . '.' : ' Ainda não foi cobrado pelo Fiel.' ?></div></div>
<?php endif; ?>

<div class="tile-row mt-4">
  <div class="ds-tile" data-tone="brand"><span class="ds-tile-label">Saldo devedor</span><span class="ds-tile-value"><?= money($c['balance']) ?></span><span class="ds-tile-hint"><?= $c['next_due'] ? 'Próximo vencimento ' . e(date_br($c['next_due'])) : ($c['balance'] > 0 ? 'Com parcela vencida' : 'Nada em aberto') ?></span></div>
  <div class="ds-tile" data-tone="<?= $c['overdue'] > 0 ? 'crit' : 'good' ?>"><span class="ds-tile-label">Vencido</span><span class="ds-tile-value"><?= money($c['overdue']) ?></span><span class="ds-tile-hint"><?= $c['overdue'] > 0 ? 'Há ' . days_label($c['days_late']) : 'Dentro do prazo' ?></span></div>
  <div class="ds-tile" data-tone="<?= $use >= 90 ? 'warn' : 'neutral' ?>">
    <span class="ds-tile-label">Limite disponível</span><span class="ds-tile-value"><?= money($c['available']) ?></span>
    <div class="meter" data-size="sm"><div class="meter-fill" data-tone="<?= $use >= 90 ? 'warn' : 'brand' ?>" data-w="<?= $use ?>"></div></div>
    <span class="ds-tile-hint"><?= $use ?>% de <?= money((int)$c['credit_limit_cents']) ?> · prazo de <?= days_label((int)$c['term_days']) ?></span>
  </div>
</div>

<div class="grid-main mt-5">
  <div class="stack">
    <section class="ds-card card-pad" aria-labelledby="t-lancar">
      <h2 class="section-title" id="t-lancar">Lançar</h2>
      <form class="entry-form mt-4" method="post" action="/clientes/<?= (int)$c['id'] ?>/lancar" data-entry-form>
        <?= csrf_field() ?>
        <input type="hidden" name="kind" value="sale" data-kind-input>
        <div class="seg seg-block" role="group" aria-label="Tipo de lançamento">
          <button type="button" data-value="sale" aria-pressed="true"><?php partial('icon', ['name' => 'compra']) ?> Compra no fiado</button>
          <button type="button" data-value="payment" aria-pressed="false"><?php partial('icon', ['name' => 'pagamento']) ?> Pagamento</button>
        </div>
        <div class="form-grid mt-4">
          <label class="ds-field"><span class="ds-field-label">Valor</span><span class="input-money"><input class="ds-input" name="amount" inputmode="decimal" placeholder="0,00" required autocomplete="off" data-money></span></label>
          <label class="ds-field" data-for-kind="sale"><span class="ds-field-label">O que levou <span class="muted">(opcional)</span></span><input class="ds-input" name="description" maxlength="140" placeholder="Pão, leite, gás…"></label>
          <label class="ds-field" data-for-kind="payment" hidden><span class="ds-field-label">Forma de pagamento</span>
            <select class="ds-input ds-select" name="method"><option value="pix">Pix</option><option value="dinheiro">Dinheiro</option><option value="cartao">Cartão</option></select></label>
        </div>
        <div class="spread mt-4">
          <span class="small muted" data-for-kind="sale">Vence em <?= e(date_br(date('Y-m-d', strtotime('+' . (int)$c['term_days'] . ' days')))) ?> (prazo de <?= days_label((int)$c['term_days']) ?>)</span>
          <span class="small muted" data-for-kind="payment" hidden>Quita primeiro as compras mais antigas.</span>
          <button class="ds-button" data-variant="primary" type="submit" data-submit-label>Lançar compra</button>
        </div>
      </form>
    </section>

    <section class="ds-card card-pad" aria-labelledby="t-extrato">
      <div class="section-head"><h2 class="section-title" id="t-extrato">Extrato</h2><span class="small muted"><?= count($entries) ?> lançamentos · comprou <?= money($c['total_sales']) ?>, pagou <?= money($c['total_paid']) ?></span></div>
      <?php if (!$entries): ?>
        <div class="ds-empty"><strong>Nenhum lançamento</strong>Use o formulário acima para lançar a primeira compra.</div>
      <?php else: ?>
      <ul class="timeline">
        <?php foreach ($entries as $en): ?>
        <li>
          <span class="tl-dot" data-kind="<?= e($en['kind']) ?>"><?php partial('icon', ['name' => $en['kind'] === 'sale' ? 'compra' : 'pagamento']) ?></span>
          <div>
            <div class="tl-title"><?= e($en['kind'] === 'sale' ? ($en['description'] ?: 'Compra no fiado') : 'Pagamento · ' . method_label($en['method'])) ?></div>
            <div class="tl-meta"><?= e(dt($en['created_at'])) ?><?= $en['kind'] === 'sale' && $en['due_date'] ? ' · vence ' . e(date_br($en['due_date'])) : '' ?><?= $en['user_name'] ? ' · por ' . e(first_name($en['user_name'])) : '' ?></div>
          </div>
          <div class="row row-tight">
            <span class="tl-amount" data-kind="<?= e($en['kind']) ?>"><?= $en['kind'] === 'payment' ? '−' : '+' ?><?= money((int)$en['amount_cents']) ?></span>
            <?php if ($isOwner): ?>
            <form method="post" action="/lancamentos/<?= (int)$en['id'] ?>/excluir" data-confirm="Apagar este lançamento de <?= e(money((int)$en['amount_cents'])) ?>? O saldo do cliente é recalculado." data-confirm-action="Apagar">
              <?= csrf_field() ?><button class="icon-btn" type="submit" aria-label="Apagar lançamento de <?= e(money((int)$en['amount_cents'])) ?>"><?php partial('icon', ['name' => 'lixo', 'size' => 15]) ?></button>
            </form>
            <?php endif; ?>
          </div>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </section>
  </div>

  <aside class="stack">
    <section class="ds-card card-pad" aria-labelledby="t-cobrar">
      <h2 class="section-title" id="t-cobrar">Cobrança</h2>
      <p class="small muted mt-3">Mensagem que vai pelo WhatsApp (o texto muda em Configurações):</p>
      <div class="msg-preview mt-3"><?= nl2br(e($message)) ?></div>
      <form class="mt-4" method="post" action="/clientes/<?= (int)$c['id'] ?>/cobrar" target="_blank">
        <?= csrf_field() ?>
        <button class="ds-button" data-variant="primary" data-block type="submit" <?= $c['balance'] <= 0 ? 'disabled' : '' ?>><?php partial('icon', ['name' => 'whatsapp']) ?> Abrir no WhatsApp</button>
      </form>
      <?php if ($reminders): ?>
        <p class="small muted mt-3">Cobrado <?= count($reminders) ?>× · último em <?= e(dt($reminders[0]['created_at'])) ?></p>
      <?php endif; ?>
    </section>

    <section class="ds-card card-pad" aria-labelledby="t-link">
      <h2 class="section-title" id="t-link">Extrato do cliente</h2>
      <p class="small muted mt-3">Link só deste cliente, sem senha, para ele conferir as compras e pagar pelo Pix.</p>
      <div class="copy-field mt-3"><input class="ds-input mono" value="<?= e($link) ?>" readonly aria-label="Link do extrato"><button class="ds-button" type="button" data-copy="<?= e($link) ?>"><?php partial('icon', ['name' => 'copiar']) ?> Copiar</button></div>
      <a class="ds-button mt-3" data-variant="ghost" href="<?= e($link) ?>" target="_blank" rel="noopener"><?php partial('icon', ['name' => 'link']) ?> Ver como o cliente vê</a>
      <?php if ($pix): ?>
        <p class="small muted mt-4">Pix copia e cola de <?= money($c['overdue'] ?: $c['balance']) ?>:</p>
        <div class="copy-field mt-2"><input class="ds-input mono" value="<?= e($pix) ?>" readonly aria-label="Pix copia e cola"><button class="ds-button" type="button" data-copy="<?= e($pix) ?>"><?php partial('icon', ['name' => 'pix']) ?> Copiar</button></div>
      <?php elseif (!$store['pix_key']): ?>
        <p class="small mt-4"><a href="/configuracoes">Cadastre a chave Pix</a> para gerar o Pix com o valor certo.</p>
      <?php endif; ?>
    </section>

    <section class="ds-card card-pad" aria-labelledby="t-dados">
      <h2 class="section-title" id="t-dados">Dados</h2>
      <dl class="ds-deflist mt-4">
        <dt>WhatsApp</dt><dd class="tabular"><?= e($c['phone'] ? phone_br($c['phone']) : '—') ?></dd>
        <dt>Limite</dt><dd class="tabular"><?= money((int)$c['credit_limit_cents']) ?></dd>
        <dt>Prazo</dt><dd><?= days_label((int)$c['term_days']) ?></dd>
        <dt>Observações</dt><dd><?= $c['notes'] !== '' ? e($c['notes']) : '<span class="muted">—</span>' ?></dd>
      </dl>
      <form class="mt-4" method="post" action="/clientes/<?= (int)$c['id'] ?>/bloqueio" <?= $c['blocked'] ? '' : 'data-confirm="Bloquear ' . e(first_name($c['name'])) . ' para novas compras no fiado?" data-confirm-action="Bloquear" data-confirm-tone="danger"' ?>>
        <?= csrf_field() ?>
        <button class="ds-button" <?= $c['blocked'] ? '' : 'data-variant="danger"' ?> type="submit"><?php partial('icon', ['name' => $c['blocked'] ? 'liberar' : 'bloquear']) ?> <?= $c['blocked'] ? 'Liberar fiado' : 'Bloquear fiado' ?></button>
      </form>
    </section>
  </aside>
</div>
