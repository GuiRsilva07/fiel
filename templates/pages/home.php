<section class="hero">
  <div class="site-wrap hero-grid">
    <div class="hero-copy page-enter">
      <p class="section-eyebrow hero-eyebrow">Para mercadinhos, padarias e comércios de bairro</p>
      <h1 class="hero-title">O fiado da sua loja, <span class="hero-accent">sem caderno e sem calote.</span></h1>
      <p class="hero-lead">O Fiel anota cada compra fiado, avisa quem passou do prazo e cobra pelo WhatsApp com o Pix pronto, no valor certo. O cliente confere o próprio extrato no celular e paga na hora.</p>
      <div class="row mt-5">
        <form method="post" action="/demo"><?= csrf_field() ?><button class="ds-button" data-variant="primary" data-size="lg" type="submit">Testar agora, sem cadastro</button></form>
        <a class="ds-button" data-size="lg" href="/criar-conta">Criar conta grátis</a>
      </div>
      <p class="small muted mt-3">Grátis até 30 clientes. Funciona no celular, no tablet e no computador do caixa.</p>
    </div>

    <div class="hero-preview" aria-hidden="true">
      <div class="preview-card">
        <div class="spread"><span class="ds-tile-label">A receber</span><span class="ds-badge" data-tone="crit">3 atrasados</span></div>
        <p class="ds-tile-value">R$ 2.847,30</p>
        <div class="preview-rows">
          <div class="preview-row"><span class="avatar">JC</span><span><b>José Carlos</b><small>Atrasado há 22 dias</small></span><span class="tabular">R$ 214,80</span><span class="preview-btn"><?php partial('icon', ['name' => 'whatsapp', 'size' => 14]) ?> Cobrar</span></div>
          <div class="preview-row"><span class="avatar">LM</span><span><b>Luciana Martins</b><small>Vencido há 6 dias</small></span><span class="tabular">R$ 96,50</span><span class="preview-btn"><?php partial('icon', ['name' => 'whatsapp', 'size' => 14]) ?> Cobrar</span></div>
          <div class="preview-row"><span class="avatar">MA</span><span><b>Maria Aparecida</b><small>Em dia</small></span><span class="tabular">R$ 0,00</span><span class="ds-badge" data-tone="good">Em dia</span></div>
        </div>
      </div>
      <div class="preview-phone">
        <div class="bubble">Oi, José! Aqui é do Mercadinho Bom Preço. Seu fiado está em <b>R$ 214,80</b>. Dá para pagar pelo Pix neste link: fiel.app/c/…</div>
        <div class="bubble bubble-me">Pago! Valeu 🙏</div>
      </div>
    </div>
  </div>
</section>

<section class="site-section">
  <div class="site-wrap">
    <p class="section-eyebrow">O problema</p>
    <div class="grid-3">
      <div class="pain"><span class="pain-n">01</span><h3>O caderno não avisa</h3><p>Ninguém sabe quem passou do prazo até a conta não fechar no fim do mês. O dinheiro some aos poucos, em valores pequenos.</p></div>
      <div class="pain"><span class="pain-n">02</span><h3>Cobrar é constrangedor</h3><p>O dono conhece o cliente pelo nome e não quer perder a amizade. Sem número certo e sem jeito fácil de pagar, a cobrança fica para depois.</p></div>
      <div class="pain"><span class="pain-n">03</span><h3>Briga por conta de valor</h3><p>“Eu não comprei isso.” Sem extrato que o cliente possa conferir, cada cobrança vira discussão de palavra contra palavra.</p></div>
    </div>
  </div>
</section>

<section class="site-section site-section-alt" id="como-funciona">
  <div class="site-wrap">
    <p class="section-eyebrow">Como funciona</p>
    <div class="steps">
      <div class="step"><span class="step-icon"><?php partial('icon', ['name' => 'compra', 'size' => 20]) ?></span><h3>Lance no balcão</h3><p>Nome do cliente, valor e pronto: 5 segundos. O Fiel trava se passar do limite ou se o cliente estiver bloqueado.</p></div>
      <div class="step"><span class="step-icon"><?php partial('icon', ['name' => 'cobrancas', 'size' => 20]) ?></span><h3>Saiba quem cobrar</h3><p>Cada compra vence no prazo combinado. O painel mostra quem está atrasado, há quantos dias e quanto.</p></div>
      <div class="step"><span class="step-icon"><?php partial('icon', ['name' => 'whatsapp', 'size' => 20]) ?></span><h3>Cobre com um toque</h3><p>A mensagem sai pronta no WhatsApp, gentil, com o valor e o link do extrato. Sem constrangimento.</p></div>
      <div class="step"><span class="step-icon"><?php partial('icon', ['name' => 'pix', 'size' => 20]) ?></span><h3>Receba no Pix</h3><p>O cliente abre o link, confere as compras e paga com QR Code ou copia e cola. Direto na sua conta, sem taxa.</p></div>
    </div>
  </div>
</section>

<section class="site-section" id="precos">
  <div class="site-wrap">
    <p class="section-eyebrow">Preços</p>
    <div class="grid-3 plans">
      <?php foreach (['gratis' => ['Para largar o caderno.', ['Até 30 clientes', 'Cobrança pelo WhatsApp', 'Pix copia e cola e QR Code', 'Extrato para o cliente']], 'pro' => ['Para quem vende fiado todo dia.', ['Até 500 clientes', 'Até 3 pessoas no balcão', 'Lembrete antes do vencimento', 'Relatórios de recebimento']], 'rede' => ['Para quem tem mais de uma loja.', ['Até 5.000 clientes', 'Até 15 pessoas', 'Várias lojas no mesmo login', 'Suporte prioritário']]] as $k => [$d, $fs]): $p = plan_info($k); ?>
      <section class="ds-card card-pad plan-card" <?= $k === 'pro' ? 'data-current="true"' : '' ?>>
        <div class="spread"><h3 class="section-title"><?= e($p['name']) ?></h3><?= $k === 'pro' ? '<span class="ds-badge" data-tone="brand">Mais escolhido</span>' : '' ?></div>
        <p class="plan-price mt-4"><?= $p['price'] ? money($p['price']) : 'R$ 0' ?><span class="small muted"> /mês</span></p>
        <p class="small muted"><?= e($d) ?></p>
        <ul class="check-list mt-4"><?php foreach ($fs as $f): ?><li><?php partial('icon', ['name' => 'check']) ?> <?= e($f) ?></li><?php endforeach; ?></ul>
        <a class="ds-button mt-5" data-block <?= $k === 'pro' ? 'data-variant="primary"' : '' ?> href="/criar-conta">Começar grátis</a>
      </section>
      <?php endforeach; ?>
    </div>
    <p class="small muted mt-4">Sem taxa por Pix recebido e sem fidelidade. Se um cliente atrasado pagar por causa do Fiel, a mensalidade do mês já se pagou.</p>
  </div>
</section>

<section class="site-section site-section-alt">
  <div class="site-wrap cta">
    <h2 class="hero-title cta-title">Veja o seu fiado organizado em 1 minuto.</h2>
    <p class="hero-lead">Abra uma loja de demonstração com clientes fictícios e teste lançar, cobrar e receber.</p>
    <form class="mt-5" method="post" action="/demo"><?= csrf_field() ?><button class="ds-button" data-variant="primary" data-size="lg" type="submit">Abrir demonstração</button></form>
  </div>
</section>
