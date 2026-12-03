<?php $totalLate = array_sum(array_column($late, 'overdue')); ?>
<div class="page-head">
  <div>
    <h1 class="page-title">Cobranças</h1>
    <p class="page-lead">Quem passou do prazo, do mais atrasado para o menos. Cada botão abre o WhatsApp com a mensagem pronta, o valor e o link do Pix.</p>
  </div>
</div>
<?php if (!$store['pix_key']): ?>
<div class="ds-callout" data-tone="warn"><strong>Sem chave Pix, a cobrança vai sem o Pix pronto</strong><div>O cliente ainda recebe o extrato, mas paga melhor quando o Pix já vem com o valor. <a href="/configuracoes">Cadastrar chave Pix</a>.</div></div>
<?php endif; ?>
<div class="tile-row mt-4">
  <div class="ds-tile" data-tone="<?= $late ? 'crit' : 'good' ?>"><span class="ds-tile-label">Vencido</span><span class="ds-tile-value"><?= money($totalLate) ?></span><span class="ds-tile-hint"><?= count($late) ?> clientes</span></div>
  <div class="ds-tile" data-tone="<?= $soon ? 'warn' : 'neutral' ?>"><span class="ds-tile-label">Vence em 7 dias</span><span class="ds-tile-value"><?= money(array_sum(array_column($soon, 'balance'))) ?></span><span class="ds-tile-hint"><?= count($soon) ?> clientes</span></div>
  <div class="ds-tile"><span class="ds-tile-label">Cobranças enviadas</span><span class="ds-tile-value"><?= $sent ?></span><span class="ds-tile-hint">Nos últimos 30 dias</span></div>
</div>

<p class="section-eyebrow">Vencidos</p>
<?php if (!$late): ?>
  <div class="ds-empty"><strong>Nenhum valor vencido</strong>Todo mundo está dentro do prazo. Boa!</div>
<?php else: ?>
<div class="table-wrap">
  <table class="ds-table" data-sortable>
    <thead><tr><th data-sort="text">Cliente</th><th>Situação</th><th class="num" data-sort="num">Vencido</th><th class="num" data-sort="num">Atraso</th><th class="num hide-sm" data-sort="num">Saldo total</th><th class="hide-md" data-sort="text">Última cobrança</th><th><span class="sr-only">Ação</span></th></tr></thead>
    <tbody>
    <?php foreach ($late as $c): ?>
      <tr>
        <td data-value="<?= e($c['name']) ?>"><a class="cell-title" href="/clientes/<?= (int)$c['id'] ?>"><?= e($c['name']) ?></a><span class="cell-sub tabular"><?= e($c['phone'] ? phone_br($c['phone']) : 'Sem WhatsApp') ?></span></td>
        <td><?= badge($c['situation']) ?></td>
        <td class="num tabular strong" data-value="<?= $c['overdue'] ?>"><?= money($c['overdue']) ?></td>
        <td class="num tabular" data-value="<?= $c['days_late'] ?>"><?= days_label($c['days_late']) ?></td>
        <td class="num tabular hide-sm" data-value="<?= $c['balance'] ?>"><?= money($c['balance']) ?></td>
        <td class="hide-md tabular" data-value="<?= e($c['last_reminder'] ?? '') ?>"><?= $c['last_reminder'] ? e(dt($c['last_reminder'])) : '<span class="muted">Nunca</span>' ?></td>
        <td class="num"><form method="post" action="/clientes/<?= (int)$c['id'] ?>/cobrar" target="_blank" data-mark-sent><?= csrf_field() ?><button class="ds-button" data-size="sm" type="submit" <?= $c['phone'] ? '' : 'disabled title="Cadastre o WhatsApp do cliente"' ?>><?php partial('icon', ['name' => 'whatsapp']) ?> Cobrar</button></form></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<p class="section-eyebrow">Vencem nos próximos 7 dias</p>
<?php if (!$soon): ?>
  <div class="ds-empty"><strong>Nada vencendo esta semana</strong>Quando houver, dá para lembrar o cliente antes do prazo.</div>
<?php else: ?>
<div class="table-wrap">
  <table class="ds-table">
    <thead><tr><th>Cliente</th><th class="num">Saldo</th><th class="num">Vence em</th><th><span class="sr-only">Ação</span></th></tr></thead>
    <tbody>
    <?php foreach ($soon as $c): ?>
      <tr>
        <td><a class="cell-title" href="/clientes/<?= (int)$c['id'] ?>"><?= e($c['name']) ?></a></td>
        <td class="num tabular strong"><?= money($c['balance']) ?></td>
        <td class="num tabular"><?= e(date_br($c['next_due'])) ?></td>
        <td class="num"><form method="post" action="/clientes/<?= (int)$c['id'] ?>/cobrar" target="_blank" data-mark-sent><?= csrf_field() ?><button class="ds-button" data-size="sm" data-variant="ghost" type="submit" <?= $c['phone'] ? '' : 'disabled' ?>><?php partial('icon', ['name' => 'whatsapp']) ?> Lembrar</button></form></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
