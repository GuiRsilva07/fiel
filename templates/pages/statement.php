<main class="statement page-enter">
  <header class="statement-head">
    <span class="brand-mark"><?= e(mb_strtoupper(mb_substr($store['name'], 0, 1))) ?></span>
    <div><h1 class="statement-store"><?= e($store['name']) ?></h1><p class="small muted">Extrato do fiado de <?= e($c['name']) ?></p></div>
  </header>

  <section class="ds-card card-pad statement-total">
    <?php if ($c['balance'] <= 0): ?>
      <span class="ds-tile-label">Situação</span>
      <p class="statement-value"><?php partial('icon', ['name' => 'check', 'size' => 22]) ?> Tudo pago</p>
      <p class="small muted">Você não tem valores em aberto. Obrigado!</p>
    <?php else: ?>
      <span class="ds-tile-label"><?= $c['overdue'] > 0 ? 'Valor vencido' : 'Saldo em aberto' ?></span>
      <p class="statement-value"><?= money($amount) ?></p>
      <p class="small muted">
        <?php if ($c['overdue'] > 0 && $c['overdue'] < $c['balance']): ?>Saldo total <?= money($c['balance']) ?>, o restante vence depois.<?php elseif ($c['overdue'] > 0): ?>Venceu em <?= e(date_br($c['oldest_due'])) ?>.<?php else: ?>Próximo vencimento em <?= e(date_br($c['next_due'])) ?>.<?php endif; ?>
      </p>
      <?php if ($pix): ?>
        <div class="pix-box mt-4">
          <div class="qr" data-qr="<?= e($pix) ?>" role="img" aria-label="QR Code Pix de <?= e(money($amount)) ?>"></div>
          <div class="stack-sm pix-copy">
            <strong class="strong">Pague com Pix</strong>
            <span class="small muted">Leia o QR Code no app do banco ou copie o código abaixo e use “Pix copia e cola”.</span>
            <textarea class="ds-input mono pix-code" readonly rows="3" aria-label="Pix copia e cola"><?= e($pix) ?></textarea>
            <button class="ds-button" data-variant="primary" type="button" data-copy="<?= e($pix) ?>"><?php partial('icon', ['name' => 'copiar']) ?> Copiar código Pix</button>
          </div>
        </div>
        <p class="small muted mt-3">O pagamento vai direto para <?= e($store['pix_name'] ?: $store['name']) ?>. Depois de pagar, a loja dá baixa no seu fiado.</p>
      <?php else: ?>
        <p class="small mt-3">Combine o pagamento direto com a loja.</p>
      <?php endif; ?>
    <?php endif; ?>
  </section>

  <section class="ds-card card-pad">
    <h2 class="section-title">Compras e pagamentos</h2>
    <?php if (!$entries): ?>
      <div class="ds-empty mt-4"><strong>Nenhum lançamento</strong></div>
    <?php else: ?>
    <ul class="timeline mt-3">
      <?php foreach ($entries as $en): ?>
      <li>
        <span class="tl-dot" data-kind="<?= e($en['kind']) ?>"><?php partial('icon', ['name' => $en['kind'] === 'sale' ? 'compra' : 'pagamento']) ?></span>
        <div><div class="tl-title"><?= e($en['kind'] === 'sale' ? ($en['description'] ?: 'Compra') : 'Pagamento · ' . method_label($en['method'])) ?></div><div class="tl-meta"><?= e(dt($en['created_at'])) ?><?= $en['kind'] === 'sale' && $en['due_date'] ? ' · vence ' . e(date_br($en['due_date'])) : '' ?></div></div>
        <span class="tl-amount" data-kind="<?= e($en['kind']) ?>"><?= $en['kind'] === 'payment' ? '−' : '+' ?><?= money((int)$en['amount_cents']) ?></span>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </section>
  <p class="statement-foot small muted">Extrato gerado pelo <a href="/">Fiel</a>, o caderno de fiado digital. Este link é só seu: não compartilhe.</p>
</main>
