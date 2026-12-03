<div class="page-head">
  <div>
    <h1 class="page-title">Ajuda</h1>
    <p class="page-lead">Como o Fiel calcula cada número e o que fazer em cada situação.</p>
  </div>
</div>
<div class="grid-2">
  <section class="ds-card card-pad"><h2 class="section-title">Como o vencido é calculado</h2><p class="mt-3">Cada compra no fiado vence no prazo do cliente (30 dias, por padrão). Quando o cliente paga, o valor quita primeiro a compra mais antiga. O que sobrar de compras com vencimento no passado é o <strong>vencido</strong>.</p></section>
  <section class="ds-card card-pad"><h2 class="section-title">O que cada situação quer dizer</h2>
    <dl class="ds-deflist mt-4">
      <dt><?= badge('em_dia') ?></dt><dd>Não deve nada.</dd>
      <dt><?= badge('aberto') ?></dt><dd>Deve, mas dentro do prazo.</dd>
      <dt><?= badge('limite') ?></dt><dd>Usou 90% ou mais do limite.</dd>
      <dt><?= badge('vencido') ?></dt><dd>Passou do prazo há até 15 dias.</dd>
      <dt><?= badge('atrasado') ?></dt><dd>Passou do prazo há mais de 15 dias.</dd>
      <dt><?= badge('bloqueado') ?></dt><dd>Você travou novas compras no fiado.</dd>
    </dl>
  </section>
  <section class="ds-card card-pad"><h2 class="section-title">Cobrança pelo WhatsApp</h2><p class="mt-3">O botão “Cobrar” abre o WhatsApp do seu celular ou computador com a mensagem pronta. Você confere e envia. O Fiel registra a data da cobrança para você não cobrar duas vezes no mesmo dia.</p></section>
  <section class="ds-card card-pad"><h2 class="section-title">Pix sem taxa</h2><p class="mt-3">O Pix copia e cola é gerado no padrão do Banco Central com a sua chave e o valor certo. O dinheiro cai direto na sua conta: o Fiel não passa a mão no dinheiro e não cobra taxa por transação. Quando o cliente pagar, lance o pagamento na ficha dele.</p></section>
  <section class="ds-card card-pad"><h2 class="section-title">Atalhos</h2><dl class="ds-deflist mt-4"><dt><kbd>Ctrl</kbd> <kbd>K</kbd></dt><dd>Ir para uma tela ou cliente</dd><dt><kbd>N</kbd></dt><dd>Lançar fiado</dd><dt><kbd>Esc</kbd></dt><dd>Fechar janela</dd></dl></section>
  <section class="ds-card card-pad"><h2 class="section-title">Seus dados</h2><p class="mt-3">Os dados dos seus clientes são seus. Guardamos só o necessário (nome, WhatsApp e lançamentos), não vendemos nem cedemos a ninguém, como manda a LGPD. O link do extrato é único por cliente e não aparece em buscadores.</p></section>
</div>
