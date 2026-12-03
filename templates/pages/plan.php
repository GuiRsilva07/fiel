<?php $plans = ['gratis' => plan_info('gratis'), 'pro' => plan_info('pro'), 'rede' => plan_info('rede')];
$desc = ['gratis' => 'Para começar a largar o caderno.', 'pro' => 'Para o comércio que vende fiado todo dia.', 'rede' => 'Para quem tem mais de uma loja.'];
$feat = [
  'gratis' => ['Até 30 clientes', '1 pessoa', 'Cobrança pelo WhatsApp', 'Pix copia e cola', 'Extrato para o cliente'],
  'pro' => ['Até 500 clientes', 'Até 3 pessoas no balcão', 'Tudo do Grátis', 'Lembrete antes do vencimento', 'Relatórios de recebimento'],
  'rede' => ['Até 5.000 clientes', 'Até 15 pessoas', 'Tudo do Pro', 'Várias lojas no mesmo login', 'Suporte prioritário'],
]; ?>
<div class="page-head">
  <div>
    <h1 class="page-title">Plano</h1>
    <p class="page-lead">Você está no plano <?= e($plan['name']) ?>. O valor recuperado de um único cliente atrasado costuma pagar a mensalidade.</p>
  </div>
</div>
<div class="tile-row">
  <div class="ds-tile"><span class="ds-tile-label">Clientes</span><span class="ds-tile-value"><?= $customersCount ?> <span class="muted small">de <?= number_format($plan['customers'], 0, ',', '.') ?></span></span><div class="meter" data-size="sm"><div class="meter-fill" data-tone="<?= $customersCount / $plan['customers'] > .9 ? 'warn' : 'brand' ?>" data-w="<?= min(100, round($customersCount / $plan['customers'] * 100)) ?>"></div></div></div>
  <div class="ds-tile"><span class="ds-tile-label">Equipe</span><span class="ds-tile-value"><?= $usersCount ?> <span class="muted small">de <?= $plan['users'] ?></span></span><div class="meter" data-size="sm"><div class="meter-fill" data-w="<?= min(100, round($usersCount / $plan['users'] * 100)) ?>"></div></div></div>
</div>
<div class="grid-3 mt-5 plans">
<?php foreach ($plans as $k => $p): $current = $store['plan'] === $k; ?>
  <section class="ds-card card-pad plan-card" <?= $current ? 'data-current="true"' : '' ?> aria-label="Plano <?= e($p['name']) ?>">
    <div class="spread"><h2 class="section-title"><?= e($p['name']) ?></h2><?= $current ? '<span class="ds-badge" data-tone="brand">Seu plano</span>' : ($k === 'pro' ? '<span class="ds-badge" data-tone="info">Mais escolhido</span>' : '') ?></div>
    <p class="plan-price mt-4"><?= $p['price'] ? money($p['price']) : 'R$ 0' ?><span class="small muted"> /mês</span></p>
    <p class="small muted"><?= e($desc[$k]) ?></p>
    <ul class="check-list mt-4"><?php foreach ($feat[$k] as $f): ?><li><?php partial('icon', ['name' => 'check']) ?> <?= e($f) ?></li><?php endforeach; ?></ul>
    <?php if (!$current): ?><a class="ds-button mt-5" data-block <?= $k === 'pro' ? 'data-variant="primary"' : '' ?> href="https://wa.me/?text=<?= rawurlencode('Quero assinar o plano ' . $p['name'] . ' do Fiel para a loja ' . $store['name']) ?>" target="_blank" rel="noopener">Quero o <?= e($p['name']) ?></a><?php endif; ?>
  </section>
<?php endforeach; ?>
</div>
<p class="small muted mt-4">Durante o piloto, a assinatura é feita com a gente pelo WhatsApp e paga por Pix. Sem fidelidade: cancela quando quiser.</p>
