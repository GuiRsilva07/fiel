/* Comportamentos das telas. Tudo é melhoria progressiva: sem JS, os formulários continuam funcionando. */
(function () {
  'use strict';
  var F = window.Fiel;
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* Avisos vindos do servidor: fecham sozinhos */
  $$('.aviso').forEach(function (n) { setTimeout(function () { F.closeAviso(n); }, 7000); });
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-close-aviso]');
    if (b) F.closeAviso(b.closest('.aviso'));
  });

  /* Larguras de medidor (a política de conteúdo não aceita style="" no HTML) */
  $$('[data-w]').forEach(function (n) { n.style.width = Math.max(0, Math.min(100, +n.dataset.w || 0)) + '%'; });

  /* Tema: Claro, Sistema, Escuro */
  function currentTheme() { try { return localStorage.getItem('fiel-tema') || 'system'; } catch (e) { return 'system'; } }
  function paintTheme() { $$('[data-theme-choice]').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.themeChoice === currentTheme() ? 'true' : 'false'); }); }
  $$('[data-theme-choice]').forEach(function (b) {
    b.addEventListener('click', function () {
      var v = b.dataset.themeChoice;
      try { if (v === 'system') localStorage.removeItem('fiel-tema'); else localStorage.setItem('fiel-tema', v); } catch (e) {}
      if (v === 'system') delete document.documentElement.dataset.theme; else document.documentElement.dataset.theme = v;
      paintTheme();
    });
  });
  paintTheme();

  /* Menu do usuário */
  $$('[data-menu-button]').forEach(function (btn) {
    var panel = btn.parentElement.querySelector('.menu-panel');
    function set(open) { panel.hidden = !open; btn.setAttribute('aria-expanded', open ? 'true' : 'false'); }
    btn.addEventListener('click', function (e) { e.stopPropagation(); set(panel.hidden); });
    document.addEventListener('click', function (e) { if (!panel.hidden && !panel.contains(e.target)) set(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) { set(false); btn.focus(); } });
  });

  /* Menu lateral no celular vira gaveta */
  var rail = $('#menu-lateral'), toggle = $('[data-menu-toggle]'), railBack = null;
  function setRail(open) {
    if (!rail) return;
    rail.dataset.open = open ? 'true' : 'false';
    toggle && toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) { railBack = F.el('div', { class: 'drawer-backdrop' }); railBack.addEventListener('click', function () { setRail(false); }); document.body.appendChild(railBack); }
    else if (railBack) { railBack.remove(); railBack = null; }
  }
  toggle && toggle.addEventListener('click', function () { setRail(rail.dataset.open !== 'true'); });

  /* Copiar */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-copy]');
    if (!b) return;
    var text = b.dataset.copy;
    var ok = function () { F.toast('Copiado.', 'good'); };
    if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(text).then(ok, fallback); else fallback();
    function fallback() {
      var t = F.el('textarea'); t.value = text; t.setAttribute('readonly', ''); t.className = 'sr-only';
      document.body.appendChild(t); t.select();
      try { document.execCommand('copy'); ok(); } catch (err) { F.toast('Não deu para copiar. Selecione o texto e copie.', 'warn'); }
      t.remove();
    }
  });

  /* Confirmação antes de ação destrutiva */
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.matches('[data-confirm]') || form.dataset.confirmed === '1') return;
    e.preventDefault();
    F.confirmDialog({ title: form.dataset.confirmAction ? form.dataset.confirmAction + '?' : 'Confirmar', message: form.dataset.confirm, action: form.dataset.confirmAction || 'Confirmar', tone: form.dataset.confirmTone || 'danger' })
      .then(function (yes) { if (yes) { form.dataset.confirmed = '1'; form.requestSubmit ? form.requestSubmit() : form.submit(); } });
  }, true);

  /* Botão de enviar mostra o que está acontecendo */
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (e.defaultPrevented || form.target === '_blank') return;
    var btn = form.querySelector('button[type="submit"][data-variant="primary"]');
    if (btn && !btn.disabled) {
      setTimeout(function () { btn.disabled = true; btn.insertBefore(F.el('span', { class: 'ds-spinner', 'aria-hidden': 'true' }), btn.firstChild); }, 0);
    }
  });

  /* Cobrança abre o WhatsApp em outra aba: recarrega a lista para mostrar a data da cobrança */
  $$('form[data-mark-sent]').forEach(function (f) {
    f.addEventListener('submit', function () { setTimeout(function () { location.reload(); }, 1200); });
  });

  /* Linha de tabela que abre o detalhe */
  document.addEventListener('click', function (e) {
    var tr = e.target.closest('tr[data-href]');
    if (!tr || e.target.closest('a,button,input,form')) return;
    location.href = tr.dataset.href;
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && e.target.matches && e.target.matches('tr[data-href]')) location.href = e.target.dataset.href;
  });

  /* Ordenação de tabela */
  $$('table[data-sortable]').forEach(function (table) {
    $$('th[data-sort]', table).forEach(function (th) {
      th.tabIndex = 0;
      function sort() {
        var idx = Array.prototype.indexOf.call(th.parentElement.children, th);
        var asc = th.getAttribute('aria-sort') !== 'ascending';
        $$('th', table).forEach(function (o) { o.removeAttribute('aria-sort'); });
        th.setAttribute('aria-sort', asc ? 'ascending' : 'descending');
        var body = table.tBodies[0];
        var rows = Array.prototype.slice.call(body.rows);
        var num = th.dataset.sort === 'num';
        rows.sort(function (a, b) {
          var x = a.cells[idx].dataset.value != null ? a.cells[idx].dataset.value : a.cells[idx].textContent.trim();
          var y = b.cells[idx].dataset.value != null ? b.cells[idx].dataset.value : b.cells[idx].textContent.trim();
          var r = num ? (+x - +y) : x.localeCompare(y, 'pt-BR');
          return asc ? r : -r;
        });
        rows.forEach(function (r) { body.appendChild(r); });
      }
      th.addEventListener('click', sort);
      th.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); sort(); } });
    });
  });

  /* Busca que filtra enquanto digita */
  $$('[data-live-filter]').forEach(function (input) {
    var table = $(input.dataset.liveFilter);
    if (!table) return;
    input.addEventListener('input', function () {
      var q = input.value.trim().toLowerCase();
      $$('tbody tr', table).forEach(function (tr) { tr.hidden = q !== '' && (tr.dataset.filterText || '').indexOf(q) < 0; });
    });
  });

  /* Máscaras simples */
  $$('[data-phone]').forEach(function (i) {
    i.addEventListener('input', function () {
      var d = i.value.replace(/\D/g, '').slice(0, 11);
      i.value = d.length > 10 ? '(' + d.slice(0, 2) + ') ' + d.slice(2, 7) + '-' + d.slice(7)
        : d.length > 6 ? '(' + d.slice(0, 2) + ') ' + d.slice(2, 6) + '-' + d.slice(6)
        : d.length > 2 ? '(' + d.slice(0, 2) + ') ' + d.slice(2) : d;
    });
  });
  $$('[data-money]').forEach(function (i) {
    i.addEventListener('blur', function () {
      var c = F.parseMoney(i.value);
      if (c > 0) i.value = (c / 100).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    });
  });

  /* Formulário de lançamento: compra × pagamento */
  $$('[data-entry-form]').forEach(function (form) {
    var kindInput = $('[data-kind-input]', form);
    var label = $('[data-submit-label]', form);
    function setKind(k) {
      kindInput.value = k;
      $$('.seg [data-value]', form).forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.value === k ? 'true' : 'false'); });
      $$('[data-for-kind]', form).forEach(function (n) { n.hidden = n.dataset.forKind !== k; });
      if (label) label.textContent = k === 'sale' ? 'Lançar compra' : 'Registrar pagamento';
      updateHint();
    }
    $$('.seg [data-value]', form).forEach(function (b) { b.addEventListener('click', function () { setKind(b.dataset.value); }); });

    /* Lançamento rápido: mostra saldo e limite do cliente escolhido */
    var nameInput = $('[data-customer-name]', form), idInput = $('[data-customer-id]', form), hint = $('[data-customer-hint]', form);
    var data = [];
    try { data = JSON.parse(($('#clientes-saldo') || {}).textContent || '[]'); } catch (e) {}
    var hintDefault = hint ? hint.innerHTML : '';
    function updateHint() {
      if (!nameInput || !hint) return;
      var v = nameInput.value.trim().toLowerCase();
      var c = data.find(function (x) { return x.name.toLowerCase() === v; });
      idInput.value = c ? c.id : '';
      if (!c) { hint.innerHTML = hintDefault; hint.className = 'ds-field-hint'; return; }
      var t = 'Deve ' + F.money(c.balance) + ' · disponível ' + F.money(c.available);
      if (c.blocked && kindInput.value === 'sale') { t = 'Bloqueado para fiado. Libere na ficha do cliente.'; hint.className = 'ds-field-error'; }
      else if (c.overdue > 0) { t += ' · ' + F.money(c.overdue) + ' vencido'; hint.className = 'ds-field-error'; }
      else hint.className = 'ds-field-hint';
      hint.textContent = t;
    }
    nameInput && nameInput.addEventListener('input', updateHint);
    nameInput && nameInput.addEventListener('change', updateHint);
  });

  /* Atalhos: N lança, Ctrl K abre "Ir para…" */
  var cmdk = $('[data-cmdk]'), cmdInput = $('[data-cmdk-input]'), cmdList = $('[data-cmdk-list]');
  var cmdData = { pages: [], customers: [] };
  try { cmdData = JSON.parse(($('#cmdk-data') || {}).textContent || '{}'); } catch (e) {}
  var sel = 0, items = [];
  function norm(s) { return s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }
  function renderCmd() {
    var q = norm(cmdInput.value.trim());
    items = (cmdData.pages || []).map(function (p) { return { label: p[0], href: p[1], kind: 'Tela' }; })
      .concat((cmdData.customers || []).map(function (c) { return { label: c[0], href: c[1], kind: 'Cliente' }; }))
      .filter(function (i) { return !q || norm(i.label).indexOf(q) >= 0; }).slice(0, 12);
    sel = Math.min(sel, Math.max(0, items.length - 1));
    cmdList.innerHTML = '';
    if (!items.length) { cmdList.appendChild(F.el('li', { class: 'cmdk-empty muted small' }, 'Nada encontrado.')); return; }
    items.forEach(function (it, i) {
      var li = F.el('li'), a = F.el('a', { href: it.href, role: 'option', 'aria-selected': i === sel ? 'true' : 'false' });
      a.appendChild(F.el('span', null, it.label)); a.appendChild(F.el('small', null, it.kind));
      li.appendChild(a); cmdList.appendChild(li);
    });
  }
  function openCmd() { if (!cmdk) return; cmdk.hidden = false; cmdInput.value = ''; sel = 0; renderCmd(); cmdInput.focus(); }
  function closeCmd() { if (cmdk) cmdk.hidden = true; }
  $$('[data-cmdk-open]').forEach(function (b) { b.addEventListener('click', openCmd); });
  if (cmdk) {
    cmdk.addEventListener('click', function (e) { if (e.target === cmdk) closeCmd(); });
    cmdInput.addEventListener('input', function () { sel = 0; renderCmd(); });
    cmdInput.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown') { e.preventDefault(); sel = Math.min(items.length - 1, sel + 1); renderCmd(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); sel = Math.max(0, sel - 1); renderCmd(); }
      else if (e.key === 'Enter' && items[sel]) { e.preventDefault(); location.href = items[sel].href; }
      else if (e.key === 'Escape') closeCmd();
    });
  }
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); cmdk && cmdk.hidden ? openCmd() : closeCmd(); return; }
    if (e.key === 'Escape') { closeCmd(); setRail(false); }
    var typing = /^(INPUT|TEXTAREA|SELECT)$/.test((e.target || {}).tagName || '') || e.target.isContentEditable;
    if (!typing && !e.ctrlKey && !e.metaKey && !e.altKey && e.key.toLowerCase() === 'n' && rail) location.href = '/lancar';
  });

  /* Gráficos e QR */
  $$('[data-chart]').forEach(function (n) { try { window.FielCharts && window.FielCharts.mount(n, JSON.parse(n.dataset.chart)); } catch (e) {} });
  $$('[data-qr]').forEach(function (n) { try { n.innerHTML = window.FielQR.svg(n.dataset.qr); } catch (e) { n.textContent = ''; } });
})();
