<div class="page-head">
  <div>
    <h1 class="page-title">Clientes</h1>
    <p class="page-lead">Quem compra no fiado, quanto deve, até quando pode comprar e quem já passou do prazo.</p>
  </div>
  <div class="page-head-actions">
    <a class="ds-button" data-variant="primary" href="/clientes/novo"><?php partial('icon', ['name' => 'mais']) ?> Novo cliente</a>
  </div>
</div>

<nav class="ds-tabs" aria-label="Situação">
<?php foreach (['todos' => 'Todos', 'aberto' => 'Com saldo', 'vencido' => 'Vencidos', 'em_dia' => 'Em dia', 'bloqueado' => 'Bloqueados'] as $k => $label): ?>
  <a class="ds-tab" href="/clientes?situacao=<?= $k ?><?= $q !== '' ? '&q=' . e(urlencode($q)) : '' ?>" aria-selected="<?= $filter === $k ? 'true' : 'false' ?>"><?= e($label) ?> <span class="ds-tab-count"><?= (int)$counts[$k] ?></span></a>
<?php endforeach; ?>
</nav>

<form class="filter-bar" method="get" action="/clientes" role="search">
  <input type="hidden" name="situacao" value="<?= e($filter) ?>">
  <label class="search"><span class="sr-only">Buscar cliente</span><?php partial('icon', ['name' => 'busca']) ?><input class="ds-input" type="search" name="q" value="<?= e($q) ?>" placeholder="Nome ou telefone" data-live-filter="#tabela-clientes"></label>
  <button class="ds-button" type="submit">Buscar</button>
</form>

<?php if (!$list): ?>
  <div class="ds-empty">
    <?php if ($counts['todos'] === 0): ?>
      <strong>Nenhum cliente ainda</strong>Cadastre quem compra no fiado: nome, WhatsApp e limite. Leva 20 segundos.<br><a class="ds-button" data-variant="primary" href="/clientes/novo">Cadastrar o primeiro cliente</a>
    <?php else: ?>
      <strong>Ninguém com esse filtro</strong>Mude a busca ou a aba acima.
    <?php endif; ?>
  </div>
<?php else: ?>
<div class="table-wrap">
  <table class="ds-table" id="tabela-clientes" data-sortable>
    <thead><tr>
      <th data-sort="text">Cliente</th>
      <th>Situação</th>
      <th class="num" data-sort="num">Saldo</th>
      <th class="num" data-sort="num">Vencido</th>
      <th class="hide-sm" data-sort="num">Uso do limite</th>
      <th class="hide-md" data-sort="text">Última compra</th>
      <th class="hide-md" data-sort="text">Último pagamento</th>
    </tr></thead>
    <tbody>
    <?php foreach ($list as $c): [$tone] = tone_for($c['situation']); $use = min(100, round($c['usage'] * 100)); ?>
      <tr data-href="/clientes/<?= (int)$c['id'] ?>" tabindex="0" data-filter-text="<?= e(mb_strtolower($c['name'] . ' ' . $c['phone'])) ?>">
        <td data-value="<?= e($c['name']) ?>"><a class="cell-title" href="/clientes/<?= (int)$c['id'] ?>"><?= e($c['name']) ?></a><span class="cell-sub tabular"><?= e($c['phone'] ? phone_br($c['phone']) : 'Sem WhatsApp') ?></span></td>
        <td><?= badge($c['situation']) ?></td>
        <td class="num tabular strong" data-value="<?= $c['balance'] ?>"><?= money($c['balance']) ?></td>
        <td class="num tabular" data-value="<?= $c['overdue'] ?>"><?= $c['overdue'] > 0 ? money($c['overdue']) . '<span class="cell-sub">há ' . days_label($c['days_late']) . '</span>' : '<span class="muted">—</span>' ?></td>
        <td class="hide-sm" data-value="<?= $use ?>"><div class="limit-cell"><div class="meter" data-size="sm"><div class="meter-fill" data-tone="<?= $use >= 90 ? 'warn' : 'brand' ?>" data-w="<?= $use ?>"></div></div><span class="small muted tabular"><?= $use ?>% de <?= money((int)$c['credit_limit_cents']) ?></span></div></td>
        <td class="hide-md tabular" data-value="<?= e($c['last_sale'] ?? '') ?>"><?= e(dt($c['last_sale'], false)) ?></td>
        <td class="hide-md tabular" data-value="<?= e($c['last_payment'] ?? '') ?>"><?= e(dt($c['last_payment'], false)) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<p class="small muted mt-3"><?= count($list) ?> clientes · clique na linha para abrir a ficha</p>
<?php endif; ?>
