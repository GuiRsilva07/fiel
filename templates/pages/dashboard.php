<?php $store = current_store(); ?>
<div class="page-head">
  <div>
    <h1 class="page-title"><?= greeting() ?>, <?= e(first_name(current_user()['name'])) ?></h1>
    <p class="page-lead">Quanto o seu comércio tem para receber, quem está atrasado e quanto entrou este mês.</p>
  </div>
  <div class="page-head-actions">
    <a class="ds-button" href="/clientes/novo"><?php partial('icon', ['name' => 'mais']) ?> Novo cliente</a>
    <a class="ds-button" data-variant="primary" href="/cobrancas"><?php partial('icon', ['name' => 'whatsapp']) ?> Cobrar atrasados</a>
  </div>
</div>

<?php if (!$store['pix_key']): ?>
<div class="ds-callout" data-tone="info"><strong>Cadastre a chave Pix da loja</strong><div>Com ela, cada cobrança já leva o Pix copia e cola com o valor certo. <a href="/configuracoes">Cadastrar agora</a>.</div></div>
<?php endif; ?>

<div class="tile-row mt-4">
  <a class="ds-tile" data-tone="brand" href="/clientes?situacao=aberto">
    <span class="ds-tile-label">A receber</span>
    <span class="ds-tile-value" data-count="<?= $receivable ?>"><?= money($receivable) ?></span>
    <span class="ds-tile-hint"><?= $activeCount ?> clientes com saldo em aberto</span>
  </a>
  <a class="ds-tile" data-tone="<?= $overdue > 0 ? 'crit' : 'good' ?>" href="/cobrancas">
    <span class="ds-tile-label">Vencido</span>
    <span class="ds-tile-value" data-count="<?= $overdue ?>"><?= money($overdue) ?></span>
    <span class="ds-tile-hint"><?= $lateCount ? $lateCount . ' clientes passaram do prazo' : 'Ninguém passou do prazo' ?></span>
  </a>
  <div class="ds-tile">
    <span class="ds-tile-label">Recebido no mês</span>
    <span class="ds-tile-value" data-count="<?= $receivedMonth ?>"><?= money($receivedMonth) ?></span>
    <span class="ds-tile-hint">Fiado lançado no mês: <?= money($soldMonth) ?></span>
  </div>
  <div class="ds-tile" data-tone="<?= $onTime >= 80 ? 'good' : ($onTime >= 60 ? 'warn' : 'crit') ?>">
    <span class="ds-tile-label">Clientes em dia</span>
    <span class="ds-tile-value"><?= pct($onTime) ?></span>
    <span class="ds-tile-hint"><?= $recovered > 0 ? money($recovered) . ' recebidos após cobrança (30 dias)' : 'Sem valor vencido = em dia' ?></span>
  </div>
</div>

<div class="grid-main mt-5">
  <section class="ds-card card-pad" aria-labelledby="t-semanas">
    <div class="section-head">
      <h2 class="section-title" id="t-semanas">Fiado lançado × recebido</h2>
      <span class="small muted">Últimas 8 semanas</span>
    </div>
    <?php
      $chart = ['type' => 'bar', 'labels' => array_column($weeks, 'label'), 'series' => [
          ['name' => 'Fiado lançado', 'values' => array_column($weeks, 's')],
          ['name' => 'Recebido', 'values' => array_column($weeks, 'p')],
      ], 'format' => 'money'];
    ?>
    <div class="chart" data-chart="<?= e(json_encode($chart)) ?>" tabindex="0" role="group" aria-label="Gráfico de barras: fiado lançado e recebido por semana. Use as setas para navegar."></div>
    <details class="chart-table">
      <summary>Ver dados em tabela</summary>
      <div class="table-wrap"><table class="ds-table"><thead><tr><th>Semana de</th><th class="num">Fiado lançado</th><th class="num">Recebido</th></tr></thead><tbody>
      <?php foreach ($weeks as $w): ?><tr><td class="tabular"><?= e($w['label']) ?></td><td class="num tabular"><?= money($w['s']) ?></td><td class="num tabular"><?= money($w['p']) ?></td></tr><?php endforeach; ?>
      </tbody></table></div>
    </details>
  </section>

  <section class="ds-card card-pad" aria-labelledby="t-maiores">
    <div class="section-head">
      <h2 class="section-title" id="t-maiores">Maiores saldos</h2>
      <a class="small" href="/clientes?situacao=aberto">Ver todos</a>
    </div>
    <?php if (!$top): ?>
      <div class="ds-empty"><strong>Ninguém deve nada</strong>Quando lançar o primeiro fiado, ele aparece aqui.</div>
    <?php else: $max = max(1, $top[0]['balance']); ?>
    <ol class="ranking">
      <?php foreach ($top as $c): [$tone] = tone_for($c['situation']); ?>
      <li>
        <a class="r-name" href="/clientes/<?= (int)$c['id'] ?>"><?= e($c['name']) ?></a>
        <span class="r-val"><?= money($c['balance']) ?></span>
        <div class="meter" data-size="sm"><div class="meter-fill" data-tone="<?= $tone === 'neutral' ? 'brand' : e($tone) ?>" data-w="<?= round($c['balance'] / $max * 100) ?>"></div></div>
      </li>
      <?php endforeach; ?>
    </ol>
    <?php endif; ?>
  </section>
</div>

<div class="grid-2 mt-4">
  <section class="ds-card card-pad" aria-labelledby="t-atrasados">
    <div class="section-head">
      <h2 class="section-title" id="t-atrasados">Quem cobrar hoje</h2>
      <a class="small" href="/cobrancas">Abrir cobranças</a>
    </div>
    <?php if (!$lateList): ?>
      <div class="ds-empty"><strong>Nenhum valor vencido</strong>Todo mundo está dentro do prazo.</div>
    <?php else: ?>
    <ul class="timeline">
      <?php foreach ($lateList as $c): ?>
      <li>
        <span class="avatar"><?= e(initials($c['name'])) ?></span>
        <div><a class="tl-title" href="/clientes/<?= (int)$c['id'] ?>"><?= e($c['name']) ?></a><div class="tl-meta"><?= badge($c['situation']) ?> há <?= days_label($c['days_late']) ?><?= $c['last_reminder'] ? ' · cobrado ' . e(dt($c['last_reminder'], false)) : '' ?></div></div>
        <div class="stack-sm">
          <span class="tl-amount"><?= money($c['overdue']) ?></span>
        </div>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </section>

  <section class="ds-card card-pad" aria-labelledby="t-recentes">
    <div class="section-head">
      <h2 class="section-title" id="t-recentes">Últimos lançamentos</h2>
      <a class="small" href="/lancamentos">Ver todos</a>
    </div>
    <?php if (!$recent): ?>
      <div class="ds-empty"><strong>Nenhum lançamento ainda</strong>Cadastre um cliente e lance o primeiro fiado.<br><a class="ds-button" data-variant="primary" href="/clientes/novo">Cadastrar cliente</a></div>
    <?php else: ?>
    <ul class="timeline">
      <?php foreach ($recent as $r): ?>
      <li>
        <span class="tl-dot" data-kind="<?= e($r['kind']) ?>"><?php partial('icon', ['name' => $r['kind'] === 'sale' ? 'compra' : 'pagamento']) ?></span>
        <div><a class="tl-title" href="/clientes/<?= (int)$r['customer_id'] ?>"><?= e($r['customer_name']) ?></a><div class="tl-meta"><?= e($r['kind'] === 'sale' ? ($r['description'] ?: 'Compra no fiado') : 'Pagamento' . ($r['method'] ? ' · ' . method_label($r['method']) : '')) ?> · <?= e(dt($r['created_at'])) ?></div></div>
        <span class="tl-amount" data-kind="<?= e($r['kind']) ?>"><?= $r['kind'] === 'payment' ? '−' : '+' ?><?= money((int)$r['amount_cents']) ?></span>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </section>
</div>
