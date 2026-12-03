/* Gráficos em SVG escritos à mão (a política de conteúdo não aceita script de terceiro).
   Contrato: dica com todas as séries da posição; teclado (setas, Home, End, Escape); legenda que liga e desliga
   a série; tabela de dados ao lado (no HTML); barras crescem da base; sem animação para quem pede menos movimento. */
(function () {
  'use strict';
  var NS = 'http://www.w3.org/2000/svg';
  function s(tag, attrs) { var n = document.createElementNS(NS, tag); for (var k in attrs) n.setAttribute(k, attrs[k]); return n; }

  function niceMax(v) {
    if (v <= 0) return 100;
    var p = Math.pow(10, Math.floor(Math.log10(v)));
    var m = [1, 2, 2.5, 5, 10].find(function (x) { return x * p >= v; });
    return m * p;
  }

  function mountBar(root, cfg) {
    var F = window.Fiel;
    var fmt = cfg.format === 'money' ? F.money : function (v) { return String(v); };
    var fmtAxis = cfg.format === 'money' ? F.moneyShort : function (v) { return String(v); };
    var on = cfg.series.map(function () { return true; });
    var active = -1;

    var legend = document.createElement('div');
    legend.className = 'chart-legend';
    cfg.series.forEach(function (se, i) {
      var b = document.createElement('button');
      b.type = 'button';
      b.setAttribute('aria-pressed', 'true');
      b.innerHTML = '<i class="k' + (i + 1) + '"></i>';
      b.appendChild(document.createTextNode(se.name));
      b.addEventListener('click', function () {
        if (on.filter(Boolean).length === 1 && on[i]) return; // sempre fica uma série
        on[i] = !on[i];
        b.setAttribute('aria-pressed', on[i] ? 'true' : 'false');
        draw();
      });
      legend.appendChild(b);
    });
    root.appendChild(legend);

    var W = 640, H = 230, padL = 64, padR = 8, padT = 10, padB = 26;
    var svg = s('svg', { viewBox: '0 0 ' + W + ' ' + H, role: 'presentation' });
    root.appendChild(svg);
    var tip = document.createElement('div');
    tip.className = 'chart-tip';
    tip.hidden = true;
    root.appendChild(tip);
    var live = document.createElement('div');
    live.className = 'sr-only';
    live.setAttribute('aria-live', 'polite');
    root.appendChild(live);

    var n = cfg.labels.length;
    var slotW = (W - padL - padR) / n;

    function draw() {
      svg.innerHTML = '';
      var max = niceMax(Math.max.apply(null, cfg.series.flatMap(function (se, i) { return on[i] ? se.values : [0]; })));
      var y = function (v) { return padT + (H - padT - padB) * (1 - v / max); };
      var grid = s('g', { class: 'grid' }), axis = s('g', { class: 'axis' });
      for (var g = 0; g <= 4; g++) {
        var val = max * g / 4, yy = y(val);
        grid.appendChild(s('line', { x1: padL, x2: W - padR, y1: yy, y2: yy }));
        var t = s('text', { x: padL - 8, y: yy + 3.5, 'text-anchor': 'end' }); t.textContent = fmtAxis(val); axis.appendChild(t);
      }
      svg.appendChild(grid);
      var visible = cfg.series.map(function (se, i) { return i; }).filter(function (i) { return on[i]; });
      var barW = Math.min(22, (slotW * 0.62) / visible.length);
      cfg.labels.forEach(function (lab, i) {
        var x0 = padL + i * slotW;
        var slot = s('rect', { class: 'slot', x: x0, y: padT, width: slotW, height: H - padT - padB, rx: 3, 'data-i': i });
        if (i === active) slot.setAttribute('data-active', 'true');
        svg.appendChild(slot);
        var groupW = barW * visible.length + 3 * (visible.length - 1);
        visible.forEach(function (si, k) {
          var v = cfg.series[si].values[i];
          var bx = x0 + (slotW - groupW) / 2 + k * (barW + 3);
          var by = y(v);
          var bar = s('rect', { class: 'bar s' + (si + 1), x: bx, y: by, width: barW, height: Math.max(0, H - padB - by), rx: 2 });
          bar.style.animationDelay = (i * 35) + 'ms';
          svg.appendChild(bar);
        });
        var t = s('text', { x: x0 + slotW / 2, y: H - 8, 'text-anchor': 'middle' }); t.textContent = lab; axis.appendChild(t);
      });
      svg.appendChild(axis);
    }

    function show(i) {
      active = i;
      $$slots().forEach(function (r) { if (+r.dataset.i === i) r.setAttribute('data-active', 'true'); else r.removeAttribute('data-active'); });
      if (i < 0) { tip.hidden = true; return; }
      tip.innerHTML = '';
      var b = document.createElement('b'); b.textContent = 'Semana de ' + cfg.labels[i]; tip.appendChild(b);
      var spoken = [cfg.labels[i]];
      cfg.series.forEach(function (se, k) {
        if (!on[k]) return;
        var row = document.createElement('div');
        var a = document.createElement('span'); a.textContent = se.name;
        var c = document.createElement('span'); c.textContent = fmt(se.values[i]);
        row.appendChild(a); row.appendChild(c); tip.appendChild(row);
        spoken.push(se.name + ' ' + fmt(se.values[i]));
      });
      live.textContent = spoken.join(', ');
      tip.hidden = false;
      var rect = svg.getBoundingClientRect(), scale = rect.width / W;
      var cx = (padL + (i + 0.5) * slotW) * scale;
      var left = Math.min(Math.max(0, cx - tip.offsetWidth / 2), rect.width - tip.offsetWidth);
      tip.style.left = left + 'px';
      tip.style.top = (legend.offsetHeight + 4) + 'px';
    }
    function $$slots() { return Array.prototype.slice.call(svg.querySelectorAll('.slot')); }

    svg.addEventListener('mousemove', function (e) { var r = e.target.closest && e.target.closest('[data-i]'); if (r && +r.dataset.i !== active) show(+r.dataset.i); });
    svg.addEventListener('mouseleave', function () { show(-1); });
    svg.addEventListener('click', function (e) { var r = e.target.closest && e.target.closest('[data-i]'); if (r) show(+r.dataset.i); });
    root.addEventListener('keydown', function (e) {
      var k = e.key;
      if (k === 'ArrowRight') show(Math.min(n - 1, active + 1));
      else if (k === 'ArrowLeft') show(Math.max(0, active < 0 ? n - 1 : active - 1));
      else if (k === 'Home') show(0);
      else if (k === 'End') show(n - 1);
      else if (k === 'Escape') show(-1);
      else return;
      e.preventDefault();
    });
    root.addEventListener('blur', function () { show(-1); });
    draw();
  }

  window.FielCharts = { mount: function (root, cfg) { if (cfg.type === 'bar') mountBar(root, cfg); } };
})();
