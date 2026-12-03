<div class="page-head">
  <div>
    <h1 class="page-title">Lançar</h1>
    <p class="page-lead">Para usar no balcão: escolha o cliente, digite o valor e pronto. O Fiel avisa se passar do limite ou se o cliente estiver bloqueado.</p>
  </div>
</div>
<div class="grid-main">
  <form class="ds-card card-pad" method="post" action="/lancar" data-entry-form data-quick-entry>
    <?= csrf_field() ?>
    <input type="hidden" name="kind" value="sale" data-kind-input>
    <input type="hidden" name="customer_id" value="" data-customer-id>
    <div class="seg seg-block" role="group" aria-label="Tipo de lançamento">
      <button type="button" data-value="sale" aria-pressed="true"><?php partial('icon', ['name' => 'compra']) ?> Compra no fiado</button>
      <button type="button" data-value="payment" aria-pressed="false"><?php partial('icon', ['name' => 'pagamento']) ?> Pagamento</button>
    </div>
    <div class="form-grid mt-4">
      <label class="ds-field full"><span class="ds-field-label">Cliente</span>
        <input class="ds-input" name="customer_name" list="lista-clientes" placeholder="Comece a digitar o nome" autocomplete="off" required autofocus data-customer-name>
        <datalist id="lista-clientes"><?php foreach ($customers as $cu): ?><option value="<?= e($cu['name']) ?>" data-id="<?= (int)$cu['id'] ?>"></option><?php endforeach; ?></datalist>
        <span class="ds-field-hint" data-customer-hint>Cliente novo? <a href="/clientes/novo">Cadastre aqui</a>.</span>
      </label>
      <label class="ds-field"><span class="ds-field-label">Valor</span><span class="input-money"><input class="ds-input input-xl" name="amount" inputmode="decimal" placeholder="0,00" required autocomplete="off" data-money></span></label>
      <label class="ds-field" data-for-kind="sale"><span class="ds-field-label">O que levou <span class="muted">(opcional)</span></span><input class="ds-input" name="description" maxlength="140" placeholder="Pão, leite, gás…"></label>
      <label class="ds-field" data-for-kind="payment" hidden><span class="ds-field-label">Forma de pagamento</span>
        <select class="ds-input ds-select" name="method"><option value="pix">Pix</option><option value="dinheiro">Dinheiro</option><option value="cartao">Cartão</option></select></label>
    </div>
    <div class="row mt-5 form-actions">
      <button class="ds-button" data-variant="primary" data-size="lg" type="submit" data-submit-label>Lançar compra</button>
    </div>
  </form>
  <section class="ds-card card-pad" aria-labelledby="t-ultimos">
    <h2 class="section-title" id="t-ultimos">Últimos lançamentos</h2>
    <?php if (!$recent): ?>
      <div class="ds-empty mt-4"><strong>Nada lançado ainda</strong>O que você lançar aparece aqui.</div>
    <?php else: ?>
    <ul class="timeline mt-3">
      <?php foreach ($recent as $r): ?>
      <li>
        <span class="tl-dot" data-kind="<?= e($r['kind']) ?>"><?php partial('icon', ['name' => $r['kind'] === 'sale' ? 'compra' : 'pagamento']) ?></span>
        <div><a class="tl-title" href="/clientes/<?= (int)$r['customer_id'] ?>"><?= e($r['customer_name']) ?></a><div class="tl-meta"><?= e(dt($r['created_at'])) ?></div></div>
        <span class="tl-amount" data-kind="<?= e($r['kind']) ?>"><?= $r['kind'] === 'payment' ? '−' : '+' ?><?= money((int)$r['amount_cents']) ?></span>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </section>
</div>
<script type="application/json" id="clientes-saldo" nonce="<?= e(nonce()) ?>"><?= json_encode(array_values(array_map(fn($c) => ['id' => (int)$c['id'], 'name' => $c['name'], 'balance' => $c['balance'], 'available' => $c['available'], 'blocked' => (bool)$c['blocked'], 'overdue' => $c['overdue']], $ledger)), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
