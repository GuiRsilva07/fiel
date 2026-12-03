<?php $isOwner = current_user()['role'] === 'owner'; ?>
<div class="page-head">
  <div>
    <h1 class="page-title">Lançamentos</h1>
    <p class="page-lead">Tudo o que entrou e saiu do fiado, com quem lançou e quando.</p>
  </div>
</div>
<div class="filter-bar">
  <div class="seg" role="group" aria-label="Tipo">
    <?php foreach (['todos' => 'Todos', 'sale' => 'Compras', 'payment' => 'Pagamentos'] as $k => $l): ?>
      <a href="/lancamentos?tipo=<?= $k ?>&periodo=<?= e($period) ?>" aria-current="<?= $kind === $k ? 'true' : 'false' ?>"><?= $l ?></a>
    <?php endforeach; ?>
  </div>
  <div class="seg" role="group" aria-label="Período">
    <?php foreach (['7' => '7 dias', '30' => '30 dias', '90' => '90 dias', 'todos' => 'Tudo'] as $k => $l): ?>
      <a href="/lancamentos?tipo=<?= e($kind) ?>&periodo=<?= $k ?>" aria-current="<?= $period === (string)$k ? 'true' : 'false' ?>"><?= $l ?></a>
    <?php endforeach; ?>
  </div>
</div>
<div class="tile-row">
  <div class="ds-tile"><span class="ds-tile-label">Fiado lançado</span><span class="ds-tile-value"><?= money($sum['sale']) ?></span></div>
  <div class="ds-tile"><span class="ds-tile-label">Recebido</span><span class="ds-tile-value"><?= money($sum['payment']) ?></span></div>
  <div class="ds-tile"><span class="ds-tile-label">Diferença</span><span class="ds-tile-value"><?= money($sum['sale'] - $sum['payment']) ?></span><span class="ds-tile-hint"><?= $sum['sale'] > $sum['payment'] ? 'O fiado cresceu no período' : 'Recebeu mais do que vendeu fiado' ?></span></div>
</div>
<p class="section-eyebrow"><?= count($rows) ?> lançamentos</p>
<?php if (!$rows): ?>
  <div class="ds-empty"><strong>Nenhum lançamento no período</strong>Mude os filtros acima.</div>
<?php else: ?>
<div class="table-wrap">
  <table class="ds-table" data-sortable>
    <thead><tr><th data-sort="text">Data</th><th data-sort="text">Cliente</th><th>Tipo</th><th class="hide-sm">Detalhe</th><th class="num" data-sort="num">Valor</th><th class="hide-md">Por</th><?php if ($isOwner): ?><th><span class="sr-only">Ações</span></th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td class="tabular" data-value="<?= e($r['created_at']) ?>"><?= e(dt($r['created_at'])) ?></td>
        <td data-value="<?= e($r['customer_name']) ?>"><a href="/clientes/<?= (int)$r['customer_id'] ?>"><?= e($r['customer_name']) ?></a></td>
        <td><?= badge($r['kind']) ?></td>
        <td class="hide-sm"><?= e($r['kind'] === 'sale' ? ($r['description'] ?: '—') . ($r['due_date'] ? ' · vence ' . date_br($r['due_date']) : '') : method_label($r['method'])) ?></td>
        <td class="num tabular strong" data-value="<?= (int)$r['amount_cents'] ?>"><?= money((int)$r['amount_cents']) ?></td>
        <td class="hide-md"><?= e($r['user_name'] ? first_name($r['user_name']) : '—') ?></td>
        <?php if ($isOwner): ?><td class="num"><form method="post" action="/lancamentos/<?= (int)$r['id'] ?>/excluir" data-confirm="Apagar este lançamento de <?= e(money((int)$r['amount_cents'])) ?>?" data-confirm-action="Apagar"><?= csrf_field() ?><input type="hidden" name="back" value="lancamentos"><button class="icon-btn" type="submit" aria-label="Apagar lançamento"><?php partial('icon', ['name' => 'lixo', 'size' => 15]) ?></button></form></td><?php endif; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
