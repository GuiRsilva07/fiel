<!doctype html>
<html lang="pt-BR">
<head><?php partial('head', ['title' => $title ?? 'Fiel']) ?></head>
<body>
<div class="auth">
  <aside class="auth-side">
    <a class="brand" href="/"><span class="brand-mark">F</span><span><span class="brand-name">Fiel</span><span class="brand-sub">Fiado sob controle</span></span></a>
    <div class="stack">
      <p class="auth-quote">O caderno do fiado, agora com limite, prazo e cobrança no WhatsApp.</p>
      <ul class="check-list">
        <li><?php partial('icon', ['name' => 'check']) ?> Lançamento em 5 segundos no balcão</li>
        <li><?php partial('icon', ['name' => 'check']) ?> Pix copia e cola gerado para cada cliente</li>
        <li><?php partial('icon', ['name' => 'check']) ?> O cliente vê o próprio extrato, sem baixar nada</li>
      </ul>
    </div>
    <p class="small muted">Grátis até 30 clientes. Sem cartão.</p>
  </aside>
  <main class="auth-main page-enter">
    <?= $content ?>
  </main>
</div>
<?php partial('flashes') ?>
<?php partial('scripts') ?>
</body>
</html>
