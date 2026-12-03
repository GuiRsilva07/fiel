<?php
$u = current_user();
$store = current_store();
$nav = $nav ?? '';
$lateCount = 0;
foreach (ledger_for_store((int)$store['id']) as $lc) if ($lc['overdue'] > 0) $lateCount++;
$plan = plan_info($store['plan']);
$ccount = (int)scalar('SELECT COUNT(*) FROM customers WHERE store_id = ?', [$store['id']]);
$item = function (string $key, string $href, string $label, string $icon, string $extra = '') use ($nav) {
    $cur = $nav === $key ? ' aria-current="page"' : '';
    echo '<a href="' . e($href) . '"' . $cur . '>';
    partial('icon', ['name' => $icon]);
    echo '<span>' . e($label) . '</span>' . $extra . '</a>';
};
?><!doctype html>
<html lang="pt-BR">
<head><?php partial('head', ['title' => $title ?? 'Fiel']) ?></head>
<body>
<a class="sr-only" href="#conteudo">Pular para o conteúdo</a>
<div class="app-shell">
  <aside class="app-rail" id="menu-lateral" aria-label="Menu principal">
    <a class="brand" href="/painel">
      <span class="brand-mark">F</span>
      <span><span class="brand-name">Fiel</span><span class="brand-sub">Fiado sob controle</span></span>
    </a>
    <nav class="app-nav">
      <span class="group">Operação</span>
      <?php $item('painel', '/painel', 'Painel', 'painel') ?>
      <?php $item('lancar', '/lancar', 'Lançar', 'lancar') ?>
      <?php $item('clientes', '/clientes', 'Clientes', 'clientes') ?>
      <?php $item('cobrancas', '/cobrancas', 'Cobranças', 'cobrancas', $lateCount ? '<span class="count" aria-label="' . $lateCount . ' clientes com valor vencido">' . $lateCount . '</span>' : '') ?>
      <?php $item('lancamentos', '/lancamentos', 'Lançamentos', 'lancamentos') ?>
      <span class="group">Conta</span>
      <?php $item('configuracoes', '/configuracoes', 'Configurações', 'configuracoes') ?>
      <?php $item('plano', '/plano', 'Plano', 'plano') ?>
      <?php $item('ajuda', '/ajuda', 'Ajuda', 'ajuda') ?>
    </nav>
    <div class="rail-foot">
      <div class="spread"><strong class="strong">Plano <?= e($plan['name']) ?></strong><?php if ($store['is_demo']) echo badge('demo') ?></div>
      <div class="meter" data-size="sm"><div class="meter-fill" data-tone="<?= $ccount / $plan['customers'] > .9 ? 'warn' : 'brand' ?>" data-w="<?= min(100, round($ccount / $plan['customers'] * 100)) ?>"></div></div>
      <span class="muted"><?= $ccount ?> de <?= $plan['customers'] ?> clientes</span>
    </div>
  </aside>
  <div class="app-body">
    <header class="app-topbar">
      <button class="ds-button menu-toggle" data-variant="ghost" type="button" aria-controls="menu-lateral" aria-expanded="false" data-menu-toggle><?php partial('icon', ['name' => 'menu']) ?><span>Menu</span></button>
      <span class="strong hide-sm"><?= e($store['name']) ?></span>
      <span class="spacer"></span>
      <button class="ds-button hide-sm kbd-hint" type="button" data-cmdk-open><span class="row row-tight"><?php partial('icon', ['name' => 'busca']) ?> Ir para…</span><kbd>Ctrl K</kbd></button>
      <a class="ds-button" data-variant="primary" href="/lancar"><?php partial('icon', ['name' => 'mais']) ?><span>Lançar fiado</span></a>
      <div class="menu">
        <button class="user-chip" type="button" aria-haspopup="true" aria-expanded="false" data-menu-button><span class="avatar"><?= e(initials($u['name'])) ?></span><span class="hide-sm"><?= e(first_name($u['name'])) ?></span></button>
        <div class="menu-panel" hidden>
          <div class="menu-label"><?= e($u['email']) ?></div>
          <div class="menu-label">Tema</div>
          <div class="seg seg-menu" role="group" aria-label="Tema">
            <button type="button" data-theme-choice="light">Claro</button>
            <button type="button" data-theme-choice="system">Sistema</button>
            <button type="button" data-theme-choice="dark">Escuro</button>
          </div>
          <hr>
          <a href="/configuracoes"><?php partial('icon', ['name' => 'configuracoes']) ?> Configurações</a>
          <a href="/ajuda"><?php partial('icon', ['name' => 'ajuda']) ?> Ajuda</a>
          <form method="post" action="/sair"><?= csrf_field() ?><button type="submit"><?php partial('icon', ['name' => 'sair']) ?> Sair</button></form>
        </div>
      </div>
    </header>
    <main class="app-main page-enter" id="conteudo">
      <?= $content ?>
    </main>
  </div>
</div>
<div class="cmdk" hidden data-cmdk>
  <div class="cmdk-box" role="dialog" aria-modal="true" aria-label="Ir para">
    <input type="text" placeholder="Buscar cliente ou tela…" aria-label="Buscar" data-cmdk-input autocomplete="off">
    <ul class="cmdk-list" role="listbox" data-cmdk-list></ul>
  </div>
</div>
<script type="application/json" id="cmdk-data" nonce="<?= e(nonce()) ?>"><?= json_encode([
    'pages' => [['Painel', '/painel'], ['Lançar fiado ou pagamento', '/lancar'], ['Clientes', '/clientes'], ['Novo cliente', '/clientes/novo'], ['Cobranças', '/cobrancas'], ['Lançamentos', '/lancamentos'], ['Configurações', '/configuracoes'], ['Plano', '/plano'], ['Ajuda', '/ajuda']],
    'customers' => array_map(fn($c) => [$c['name'], '/clientes/' . $c['id']], all('SELECT id, name FROM customers WHERE store_id = ? ORDER BY name', [$store['id']])),
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php partial('flashes') ?>
<?php partial('scripts') ?>
</body>
</html>
