/* Núcleo: aviso (toast), diálogo de confirmação e formato brasileiro. O navegador do Fiel nunca usa alert/confirm/prompt. */
(function () {
  'use strict';

  var BRL = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
  function money(cents) { return BRL.format((cents || 0) / 100).replace(/ /g, ' '); }
  function moneyShort(cents) {
    var v = cents / 100;
    if (Math.abs(v) >= 1000) return 'R$ ' + (v / 1000).toLocaleString('pt-BR', { maximumFractionDigits: 1 }) + ' mil';
    return 'R$ ' + Math.round(v).toLocaleString('pt-BR');
  }
  function parseMoney(raw) {
    var s = String(raw || '').replace(/[^\d,.-]/g, '');
    if (!s) return 0;
    if (s.indexOf(',') >= 0) s = s.replace(/\./g, '').replace(',', '.');
    else if ((s.match(/\./g) || []).length > 1) s = s.replace(/\./g, '');
    return Math.round(parseFloat(s) * 100) || 0;
  }

  function el(tag, attrs, text) {
    var n = document.createElement(tag);
    if (attrs) Object.keys(attrs).forEach(function (k) { n.setAttribute(k, attrs[k]); });
    if (text != null) n.textContent = text;
    return n;
  }

  function closeAviso(node) {
    if (!node || node.classList.contains('saindo')) return;
    node.classList.add('saindo');
    node.addEventListener('animationend', function () { node.remove(); }, { once: true });
  }

  /** Aviso no canto inferior direito: diz o que aconteceu, sem desculpas. */
  function toast(message, tom) {
    var box = document.getElementById('avisos');
    if (!box) { box = el('div', { id: 'avisos', class: 'avisos', 'aria-live': 'polite' }); document.body.appendChild(box); }
    var node = el('div', { class: 'aviso', 'data-tom': tom || 'good', role: 'status' });
    node.appendChild(el('p', null, message));
    var btn = el('button', { type: 'button', 'aria-label': 'Fechar aviso' }, '×');
    btn.addEventListener('click', function () { closeAviso(node); });
    node.appendChild(btn);
    box.appendChild(node);
    setTimeout(function () { closeAviso(node); }, 6000);
    return node;
  }

  /** Diálogo de confirmação. Devolve Promise<boolean>. */
  function confirmDialog(opts) {
    return new Promise(function (resolve) {
      var last = document.activeElement;
      var back = el('div', { class: 'dialog-backdrop' });
      var dlg = el('div', { class: 'dialog', role: 'alertdialog', 'aria-modal': 'true', 'aria-labelledby': 'dlg-t', 'aria-describedby': 'dlg-d' });
      dlg.appendChild(el('h2', { id: 'dlg-t' }, opts.title || 'Confirmar'));
      dlg.appendChild(el('p', { id: 'dlg-d' }, opts.message || ''));
      var actions = el('div', { class: 'actions' });
      var cancel = el('button', { class: 'ds-button', type: 'button' }, opts.cancel || 'Cancelar');
      var ok = el('button', { class: 'ds-button', type: 'button', 'data-variant': opts.tone === 'danger' ? 'danger' : 'primary' }, opts.action || 'Confirmar');
      actions.appendChild(cancel); actions.appendChild(ok); dlg.appendChild(actions); back.appendChild(dlg);
      document.body.appendChild(back);
      ok.focus();
      function done(v) {
        document.removeEventListener('keydown', onKey, true);
        back.remove();
        if (last && last.focus) last.focus();
        resolve(v);
      }
      function onKey(e) {
        if (e.key === 'Escape') { e.preventDefault(); done(false); }
        if (e.key === 'Tab') { e.preventDefault(); (document.activeElement === ok ? cancel : ok).focus(); }
      }
      document.addEventListener('keydown', onKey, true);
      cancel.addEventListener('click', function () { done(false); });
      ok.addEventListener('click', function () { done(true); });
      back.addEventListener('click', function (e) { if (e.target === back) done(false); });
    });
  }

  window.Fiel = { money: money, moneyShort: moneyShort, parseMoney: parseMoney, toast: toast, confirmDialog: confirmDialog, closeAviso: closeAviso, el: el };
})();
