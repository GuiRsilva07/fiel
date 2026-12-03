<!doctype html>
<html lang="pt-BR">
<head><?php partial('head', ['title' => $title ?? 'Fiel']) ?></head>
<body class="site">
<header class="site-head">
  <div class="site-wrap spread">
    <a class="brand" href="/"><span class="brand-mark">F</span><span><span class="brand-name">Fiel</span><span class="brand-sub">Fiado sob controle</span></span></a>
    <nav class="site-nav" aria-label="Site">
      <a href="#como-funciona" class="hide-sm">Como funciona</a>
      <a href="#precos" class="hide-sm">Preços</a>
      <?php if (current_user()): ?>
        <a class="ds-button" data-variant="primary" href="/painel">Ir para o painel</a>
      <?php else: ?>
        <a href="/entrar">Entrar</a>
        <a class="ds-button" data-variant="primary" href="/criar-conta">Criar conta grátis</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main id="conteudo"><?= $content ?></main>
<footer class="site-foot">
  <div class="site-wrap spread">
    <span class="brand-sub">Fiel · feito em Mogi das Cruzes</span>
    <span class="small muted">Startup Challenge UMC 2026</span>
  </div>
</footer>
<?php partial('flashes') ?>
<?php partial('scripts') ?>
</body>
</html>
