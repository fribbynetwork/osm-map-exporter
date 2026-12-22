/* SPDX-License-Identifier: GPL-3.0-or-later
 * Copyright (C) 2026 MiloMix
 */
/* global L */
(function () {
  'use strict';

  var CFG = window.APP;
  var EQUATOR_MPP = 156543.03392804097;
  var LANG = CFG.lang;

  /** Testo tradotto, con segnaposto {nome}. I testi arrivano da resources/lang. */
  function t(key, params) {
    var s = Object.prototype.hasOwnProperty.call(CFG.i18n, key) ? CFG.i18n[key] : key;
    if (params) {
      Object.keys(params).forEach(function (k) { s = s.split('{' + k + '}').join(params[k]); });
    }
    return s;
  }

  /** Numero con i decimali indicati e il separatore decimale della lingua. */
  function num(n, digits) {
    return Number(n).toLocaleString(LANG, {
      minimumFractionDigits: digits, maximumFractionDigits: digits, useGrouping: false
    });
  }

  var PRESETS = [
    { label: 'HD',        w: 1280, h: 720 },
    { label: 'Full HD',   w: 1920, h: 1080 },
    { label: '2K',        w: 2560, h: 1440 },
    { label: '4K',        w: 3840, h: 2160 },
    { label: '5K',        w: 5120, h: 2880 },
    { label: '8K',        w: 7680, h: 4320 },
    { label: 'A4 300dpi', w: 3508, h: 2480 },
    { label: 'A3 300dpi', w: 4961, h: 3508 },
    { label: t('preset.square'), w: 2048, h: 2048 }
  ];

  var MARKER_COLORS = ['E5322D', 'F08A00', '2E9E4F', '1F78D1', '7B3FC4', '222222'];

  var state = {
    lat: 45.4642, lng: 9.1900,
    zoom: 14,
    width: 1920, height: 1080,
    format: 'png', quality: 88,
    provider: 'osm', overlay: '', overlayOpacity: 0.85,
    hiQuality: false,
    blur: 0, dark: false,
    scaleBar: false, northArrow: false, centerMarker: false,
    title: '', subtitle: '',
    markers: [],
    markerShape: 'drop', markerColor: MARKER_COLORS[0], markerSize: 1,
    worldFile: false,
    attributionScale: 1,
    lockRatio: false,
    place: ''
  };

  var map, baseLayer = null, overlayLayer = null, markerGroup;
  var applyingView = false;
  var lastPinScale = null;
  var ratio = state.width / state.height;
  var busy = false;

  var $ = function (id) { return document.getElementById(id); };

  // ------------------------------------------------------------- geometria

  function metersPerPixel(lat, zoom) {
    return EQUATOR_MPP * Math.cos(lat * Math.PI / 180) / Math.pow(2, zoom);
  }

  /**
   * Zoom a cui mostrare la mappa affinche' il riquadro di export entri nello
   * schermo. Mai superiore allo zoom di export: l'anteprima non deve mostrare
   * piu' dettaglio di quanto ne avra' l'immagine.
   */
  function previewZoom() {
    var stage = $('stage');
    var vw = stage.clientWidth * 0.9;
    // Il riquadro e' centrato: con formati alti (A4, A3) toccherebbe il bordo
    // superiore e il riquadro informativo coprirebbe l'anteprima del titolo.
    // Si lascia libera sopra e sotto l'altezza dell'HUD.
    var hud = $('hud');
    var reserve = hud ? hud.offsetTop + Math.max(hud.offsetHeight, 96) + 10 : 0;
    var vh = Math.min(stage.clientHeight * 0.9, stage.clientHeight - 2 * reserve);
    if (vw <= 0 || vh <= 0) { return state.zoom; }
    var factor = Math.min(vw / state.width, vh / state.height);
    var offset = Math.min(0, Math.log(factor) / Math.LN2);
    return Math.max(0, state.zoom + offset);
  }

  function previewScale() {
    return Math.pow(2, map.getZoom() - state.zoom);
  }

  function providerMaxZoom() {
    var max = CFG.providers[state.provider].maxZoom;
    if (state.overlay) { max = Math.min(max, CFG.providers[state.overlay].maxZoom); }
    return max;
  }

  function estimatedTiles() {
    var tileSize = 256;
    var w = state.width, h = state.height;
    if (state.hiQuality) { w *= 2; h *= 2; if (CFG.providers[state.provider].retina) { tileSize = 512; } }
    var n = (Math.ceil(w / tileSize) + 1) * (Math.ceil(h / tileSize) + 1);
    return state.overlay ? n * 2 : n;
  }

  function estimatedBytes() {
    var px = state.width * state.height;
    var perPx = state.format === 'png' ? 0.42 : (state.format === 'jpg' ? 0.13 : 0.09);
    if (state.format !== 'png') { perPx *= (0.4 + state.quality / 100 * 0.9); }
    return px * perPx;
  }

  function humanBytes(b) {
    if (b > 1048576) { return num(b / 1048576, 1) + ' MB'; }
    if (b > 1024) { return Math.round(b / 1024) + ' KB'; }
    return Math.round(b) + ' B';
  }

  function humanDistance(m) {
    return m >= 1000 ? num(m / 1000, m >= 10000 ? 0 : 1) + ' km' : Math.round(m) + ' m';
  }

  // ----------------------------------------------------------------- mappa

  function buildLayer(id, opts) {
    var p = CFG.providers[id];
    return L.tileLayer(p.url.replace('{r}', ''), Object.assign({
      subdomains: p.subdomains || '',
      minZoom: 0,
      maxZoom: 20,
      maxNativeZoom: p.maxZoom,
      attribution: p.attribution,
      crossOrigin: true
    }, opts || {}));
  }

  function refreshLayers() {
    if (baseLayer) { map.removeLayer(baseLayer); }
    baseLayer = buildLayer(state.provider).addTo(map);

    if (overlayLayer) { map.removeLayer(overlayLayer); overlayLayer = null; }
    if (state.overlay) {
      overlayLayer = buildLayer(state.overlay, { opacity: state.overlayOpacity }).addTo(map);
    }
  }

  function applyView(animate) {
    if (!map) { return; }
    var z = previewZoom();
    applyingView = true;
    map.setView([state.lat, state.lng], z, { animate: !!animate });
    applyingView = false;
    updateFrame();
  }

  function updateFrame() {
    if (!map) { return; }
    var stage = $('stage');
    var scale = previewScale();
    var fw = Math.round(state.width * scale);
    var fh = Math.round(state.height * scale);
    var vw = stage.clientWidth;
    var vh = stage.clientHeight;
    var left = Math.round((vw - fw) / 2);
    var top = Math.round((vh - fh) / 2);

    var frame = $('frame');
    frame.style.left = left + 'px';
    frame.style.top = top + 'px';
    frame.style.width = fw + 'px';
    frame.style.height = fh + 'px';

    var masks = document.querySelectorAll('#frameLayer .mask');
    var box = { top: top, left: left, right: left + fw, bottom: top + fh };
    masks.forEach(function (m) {
      var side = m.dataset.side;
      if (side === 'top') { setBox(m, 0, 0, vw, Math.max(0, box.top)); }
      if (side === 'bottom') { setBox(m, 0, box.bottom, vw, Math.max(0, vh - box.bottom)); }
      if (side === 'left') { setBox(m, 0, Math.max(0, box.top), Math.max(0, box.left), Math.min(vh, fh)); }
      if (side === 'right') { setBox(m, box.right, Math.max(0, box.top), Math.max(0, vw - box.right), Math.min(vh, fh)); }
    });

    updateHud(scale);
    updateEffects();
    updateAnnotations();

    // I pin vanno ricreati solo quando cambia la scala dell'anteprima.
    if (lastPinScale !== scale) {
      lastPinScale = scale;
      redrawMarkers();
    }
  }

  /**
   * Sfocatura e versione scura come le applichera' MapEffects.php. La
   * sfocatura sta sul contenitore delle tile (sulle singole tile si vedrebbero
   * le giunture) e non tocca marker e annotazioni.
   */
  function updateEffects() {
    var sigma = state.blur * state.width / 1000 * previewScale();
    map.getPane('tilePane').style.filter = sigma > 0 ? 'blur(' + sigma.toFixed(2) + 'px)' : '';
    $('map').classList.toggle('dark', state.dark);
  }

  // ---------------------------------------- anteprima live delle annotazioni

  /**
   * Ridisegna dentro il riquadro gli elementi che ExportMap stampera'
   * sull'immagine. Le misure replicano quelle di ExportMap.php: sono espresse
   * in pixel dell'immagine finale e convertite in pixel schermo moltiplicando
   * per la scala dell'anteprima. Il font e' lo stesso file .ttf usato dal
   * render, quindi anche gli ingombri del testo corrispondono.
   */
  function updateAnnotations() {
    var box = $('annotations');
    if (!box || !map) { return; }
    box.innerHTML = '';

    var s = previewScale();               // px schermo per px immagine
    var ui = Math.max(1, state.width / 1000);
    var px = function (v) { return (v * s) + 'px'; };

    var el = function (cls, css, html) {
      var d = document.createElement('div');
      d.className = 'anno ' + cls;
      Object.keys(css).forEach(function (k) { d.style[k] = css[k]; });
      if (html !== undefined) { d.innerHTML = html; }
      box.appendChild(d);
      return d;
    };

    // --- attribution (obbligatoria, in basso a destra) ---
    var aScale = ui * state.attributionScale;
    var aFont = Math.max(10, 11 * aScale);
    var aPad = Math.round(5 * aScale);
    var text = CFG.providers[state.provider].attributionText;
    if (state.overlay) { text += ' - ' + CFG.providers[state.overlay].attributionText; }

    el('anno-attr', {
      right: '0', bottom: '0',
      padding: px(aPad), fontSize: px(aFont)
    }, escapeHtml(text));

    // --- barra di scala (in basso a sinistra) ---
    if (state.scaleBar) {
      var mpp = metersPerPixel(state.lat, state.zoom);
      var maxMeters = (state.width / 6) * mpp;
      var pow = Math.pow(10, Math.floor(Math.log(maxMeters) / Math.LN10));
      var meters = pow;
      [1, 2, 5].forEach(function (mult) {
        if (mult * pow <= maxMeters) { meters = mult * pow; }
      });

      var barPx = Math.round(meters / mpp);
      var label = meters >= 1000
        ? num(meters / 1000, meters % 1000 === 0 ? 0 : 1) + ' km'
        : Math.round(meters) + ' m';

      var sFont = Math.max(10, 12 * ui);
      var barH = Math.max(4, Math.round(7 * ui));
      var sPad = Math.round(9 * ui);
      var margin = Math.round(12 * ui);
      var textH = Math.round(sFont * 1.5);

      var panel = el('anno-scale', {
        left: px(margin), bottom: px(margin),
        width: px(barPx + sPad * 2),
        height: px(barH + textH + sPad * 2),
        background: 'rgba(255,255,255,.73)'
      }, '');

      var lbl = document.createElement('div');
      lbl.style.cssText = 'position:absolute;left:' + px(sPad) + ';top:' + px(sPad) +
        ';font-size:' + px(sFont) + ';line-height:1';
      lbl.textContent = label;
      panel.appendChild(lbl);

      var top = sPad + textH;
      var bar = document.createElement('div');
      bar.className = 'bar-outer';
      bar.style.cssText = 'left:' + px(sPad) + ';top:' + px(top) +
        ';width:' + px(barPx) + ';height:' + px(barH);
      var half = Math.round(barPx / 2);
      bar.innerHTML =
        '<div class="bar-a" style="left:' + px(1) + ';top:' + px(1) + ';width:' + px(half - 1) + ';height:' + px(barH - 2) + '"></div>' +
        '<div class="bar-b" style="left:' + px(half + 1) + ';top:' + px(1) + ';width:' + px(barPx - half - 2) + ';height:' + px(barH - 2) + '"></div>';
      panel.appendChild(bar);
    }

    // --- freccia del nord (in alto a destra) ---
    if (state.northArrow) {
      var nSize = Math.round(58 * ui);
      var nMargin = Math.round(12 * ui);
      var nFont = Math.max(10, 13 * ui);
      var cx = nSize / 2;

      el('north', {
        right: px(nMargin), top: px(nMargin),
        width: px(nSize), height: px(nSize),
        background: 'rgba(255,255,255,.73)'
      },
        '<svg width="100%" height="100%" viewBox="0 0 ' + nSize + ' ' + nSize + '">' +
        '<polygon points="' + cx + ',' + (nSize * 0.14) + ' ' + (cx - nSize * 0.20) + ',' + (nSize * 0.68) + ' ' + cx + ',' + (nSize * 0.56) + '" fill="#111"/>' +
        '<polygon points="' + cx + ',' + (nSize * 0.14) + ' ' + (cx + nSize * 0.20) + ',' + (nSize * 0.68) + ' ' + cx + ',' + (nSize * 0.56) + '" fill="#777"/>' +
        '</svg>' +
        '<div style="position:absolute;left:0;right:0;top:' + px(nSize * 0.80) + ';text-align:center;font-size:' + px(nFont) + ';line-height:1">N</div>');
    }

    // --- titolo e sottotitolo (in alto a sinistra) ---
    if (state.title || state.subtitle) {
      var tFont = Math.max(14, 26 * ui);
      var stFont = Math.max(10, 14 * ui);
      var tPad = Math.round(14 * ui);
      var tMargin = Math.round(12 * ui);

      var html = '';
      if (state.title) {
        html += '<div class="t1" style="font-size:' + px(tFont) + ';height:' + px(tFont * 1.35) + ';line-height:' + px(tFont * 1.15) + '">' + escapeHtml(state.title) + '</div>';
      }
      if (state.subtitle) {
        html += '<div class="t2" style="font-size:' + px(stFont) + ';height:' + px(stFont * 1.45) + ';line-height:' + px(stFont * 1.2) + '">' + escapeHtml(state.subtitle) + '</div>';
      }

      el('anno-title', {
        left: px(tMargin), top: px(tMargin),
        padding: px(tPad),
        background: 'rgba(255,255,255,.77)'
      }, html);
    }
  }

  /** Marker disegnato dallo stesso elenco di figure usato da MarkerShapes.php. */
  function markerSvg(look, k) {
    var shape = CFG.markerShapes[look.shape];
    var box = shape.box, w = box[2] - box[0], h = box[3] - box[1];
    var svg = '<svg width="' + (w * k) + '" height="' + (h * k) + '" viewBox="' + [box[0], box[1], w, h].join(' ') + '">';
    shape.parts.forEach(function (p) {
      var fill = '#' + (p.f === 'c' ? look.color : p.f);
      svg += p.t === 'c'
        ? '<circle cx="' + p.x + '" cy="' + p.y + '" r="' + p.r + '" fill="' + fill + '"/>'
        : '<polygon points="' + p.p.join(' ') + '" fill="' + fill + '"' +
          (p.s ? ' stroke="' + fill + '" stroke-width="' + (p.s * 2) + '" stroke-linejoin="round"' : '') + '/>';
    });
    return svg + '</svg>';
  }

  function markerIcon(look, k) {
    var box = CFG.markerShapes[look.shape].box;
    k *= look.size;
    return L.divIcon({
      html: markerSvg(look, k),
      className: 'pin-preview',
      iconSize: [(box[2] - box[0]) * k, (box[3] - box[1]) * k],
      iconAnchor: [-box[0] * k, -box[1] * k]
    });
  }

  /** Aspetto scelto nel pannello: vale per i nuovi marker e per quello al centro. */
  function currentLook() {
    return { shape: state.markerShape, color: state.markerColor, size: state.markerSize };
  }

  /** Aspetto letto da un link; quelli salvati in passato non lo indicano. */
  function parseLook(shape, color, size) {
    var n = parseFloat(size);
    return {
      shape: Object.prototype.hasOwnProperty.call(CFG.markerShapes, shape) ? shape : CFG.markerLegacy,
      color: /^[0-9a-f]{6}$/i.test(color || '') ? color.toUpperCase() : MARKER_COLORS[0],
      size: isNaN(n) ? 1 : Math.max(+$('markerSize').min, Math.min(+$('markerSize').max, n))
    };
  }

  function setBox(el, x, y, w, h) {
    el.style.left = x + 'px';
    el.style.top = y + 'px';
    el.style.width = w + 'px';
    el.style.height = h + 'px';
  }

  function updateHud(scale) {
    var mpp = metersPerPixel(state.lat, state.zoom);
    var w = state.width * mpp;
    var h = state.height * mpp;
    var pct = Math.round(scale * 100);

    var note = pct < 100
      ? '<span class="sep">|</span>' + t('hud.preview_pct', { pct: pct })
      : '<span class="sep">|</span>' + t('hud.preview_1to1');

    $('hud').innerHTML =
      '<b>' + state.width + ' x ' + state.height + '</b> px<span class="sep">|</span>zoom <b>' + state.zoom + '</b>' + note +
      '<br>' + t('hud.area') + ' <b>' + humanDistance(w) + ' x ' + humanDistance(h) + '</b><span class="sep">|</span>' +
      num(mpp, mpp < 1 ? 2 : 1) + ' m/px' +
      (pct < 100 ? '<br><span style="color:#ffb454">' + t('hud.detail_warning') + '</span>' : '');
  }

  function updateEstimate() {
    var px = state.width * state.height * (state.hiQuality ? 4 : 1);
    var mp = px / 1e6;
    var over = mp > CFG.maxMegapixels;
    var tiles = estimatedTiles();

    var mpText = num(mp, 1);
    $('estimate').innerHTML =
      t('estimate.tiles', { n: tiles }) + '<span class="sep"> &middot; </span>' +
      t('estimate.size', { size: humanBytes(estimatedBytes()) }) + '<br>' +
      (over
        ? '<span class="bad">' + t('estimate.over', { mp: mpText, max: CFG.maxMegapixels }) + '</span>'
        : (tiles > 300
          ? '<span class="warn">' + t('estimate.slow', { mp: mpText }) + '</span>'
          : t('estimate.mp', { mp: mpText })));

    $('generate').disabled = over || busy;
  }

  // ------------------------------------------------------------- permalink

  function writeHash() {
    var p = new URLSearchParams();
    p.set('lat', state.lat.toFixed(6));
    p.set('lng', state.lng.toFixed(6));
    p.set('z', state.zoom);
    p.set('w', state.width);
    p.set('h', state.height);
    p.set('f', state.format);
    p.set('p', state.provider);
    if (state.quality !== 88) { p.set('q', state.quality); }
    if (state.overlay) { p.set('ov', state.overlay); p.set('ovo', state.overlayOpacity); }
    if (state.hiQuality) { p.set('hq', 1); }
    if (state.blur) { p.set('bl', state.blur); }
    if (state.dark) { p.set('dk', 1); }
    if (state.scaleBar) { p.set('sb', 1); }
    if (state.northArrow) { p.set('na', 1); }
    if (state.centerMarker) { p.set('cm', 1); }
    if (state.centerMarker || state.markers.length) {
      p.set('ms', [state.markerShape, state.markerColor, state.markerSize].join(','));
    }
    if (state.worldFile) { p.set('wf', 1); }
    if (state.attributionScale !== 1) { p.set('as', state.attributionScale); }
    if (state.title) { p.set('t', state.title); }
    if (state.subtitle) { p.set('st', state.subtitle); }
    if (state.markers.length) {
      p.set('m', state.markers.map(function (m) { return [m.lat.toFixed(5), m.lng.toFixed(5), m.shape, m.color, m.size].join(','); }).join(';'));
    }
    history.replaceState(null, '', '#' + p.toString());
  }

  function readHash() {
    if (!location.hash || location.hash.length < 2) { return; }
    var p = new URLSearchParams(location.hash.slice(1));
    var num = function (k, d) { var v = parseFloat(p.get(k)); return isNaN(v) ? d : v; };

    state.lat = num('lat', state.lat);
    state.lng = num('lng', state.lng);
    state.zoom = Math.round(num('z', state.zoom));
    state.width = Math.round(num('w', state.width));
    state.height = Math.round(num('h', state.height));
    state.quality = Math.round(num('q', state.quality));
    if (p.get('f')) { state.format = p.get('f'); }
    if (p.get('p') && CFG.providers[p.get('p')]) { state.provider = p.get('p'); }
    if (p.get('ov') && CFG.providers[p.get('ov')]) { state.overlay = p.get('ov'); state.overlayOpacity = num('ovo', 0.85); }
    state.hiQuality = p.get('hq') === '1';
    state.blur = Math.max(0, Math.min(CFG.maxBlur, num('bl', 0)));
    state.dark = p.get('dk') === '1';
    state.scaleBar = p.get('sb') === '1';
    state.northArrow = p.get('na') === '1';
    state.centerMarker = p.get('cm') === '1';
    if (p.get('ms') || state.centerMarker) {
      var ms = (p.get('ms') || '').split(',');
      var look = parseLook(ms[0], ms[1], ms[2]);
      state.markerShape = look.shape;
      state.markerColor = look.color;
      state.markerSize = look.size;
    }
    state.worldFile = p.get('wf') === '1';
    state.attributionScale = num('as', 1);
    state.title = p.get('t') || '';
    state.subtitle = p.get('st') || '';
    if (p.get('m')) {
      state.markers = p.get('m').split(';').map(function (pair) {
        var xy = pair.split(',');
        return Object.assign({ lat: parseFloat(xy[0]), lng: parseFloat(xy[1]) }, parseLook(xy[2], xy[3], xy[4]));
      }).filter(function (m) { return !isNaN(m.lat) && !isNaN(m.lng); });
    }
    ratio = state.width / state.height;
  }

  // --------------------------------------------------------------- marker

  function redrawMarkers() {
    if (!markerGroup) { return; }
    markerGroup.clearLayers();

    var s = map ? previewScale() : 1;
    var ui = Math.max(1, state.width / 1000);
    var all = state.markers.slice();

    // Il marker centrale non e' nella lista: lo aggiunge il server al volo.
    if (state.centerMarker) {
      all.push(Object.assign({ lat: state.lat, lng: state.lng }, currentLook()));
    }

    // Sull'immagine i marker si sovrappongono nell'ordine dell'elenco.
    all.forEach(function (m, i) {
      L.marker([m.lat, m.lng], { icon: markerIcon(m, s * ui), interactive: false, zIndexOffset: i * 10000 }).addTo(markerGroup);
    });
  }

  // ------------------------------------------------------------------- UI

  function syncControls() {
    $('width').value = state.width;
    $('height').value = state.height;
    $('zoom').value = state.zoom;
    $('zoom').max = providerMaxZoom();
    $('zoomVal').textContent = state.zoom;
    $('provider').value = state.provider;
    $('overlay').value = state.overlay;
    $('overlayOpacity').value = Math.round(state.overlayOpacity * 100);
    $('overlayOpacityVal').textContent = Math.round(state.overlayOpacity * 100) + '%';
    $('overlayOpacityRow').hidden = !state.overlay;
    $('quality').value = state.quality;
    $('qualityVal').textContent = state.quality;
    $('qualityRow').hidden = state.format === 'png';
    $('hiQuality').checked = state.hiQuality;
    $('blur').value = state.blur;
    $('blurVal').textContent = num(state.blur, 1);
    $('dark').checked = state.dark;
    $('scaleBar').checked = state.scaleBar;
    $('northArrow').checked = state.northArrow;
    $('centerMarker').checked = state.centerMarker;
    syncMarkerPicker();
    $('worldFile').checked = state.worldFile;
    $('lockRatio').checked = state.lockRatio;
    $('title').value = state.title;
    $('subtitle').value = state.subtitle;
    $('attributionScale').value = state.attributionScale;
    $('attrVal').textContent = num(state.attributionScale, 1) + 'x';
    $('latlng').value = state.lat.toFixed(6) + ', ' + state.lng.toFixed(6);

    Array.prototype.forEach.call($('formats').children, function (b) {
      b.classList.toggle('on', b.dataset.format === state.format);
    });
    Array.prototype.forEach.call($('presets').children, function (b) {
      b.classList.toggle('on', +b.dataset.w === state.width && +b.dataset.h === state.height);
    });

    var mpp = metersPerPixel(state.lat, state.zoom);
    $('scaleHint').textContent = t('hint.scale', { mpp: num(mpp, mpp < 1 ? 2 : 1), max: providerMaxZoom() });

    updateEstimate();
    writeHash();
    updateFrame();
    redrawMarkers();
  }

  function buildProviderSelects() {
    var base = $('provider'), ov = $('overlay');
    var groups = {};

    Object.keys(CFG.providers).forEach(function (id) {
      var p = CFG.providers[id];
      var target = p.overlay ? ov : base;
      var key = (p.overlay ? 'ov:' : 'ba:') + p.group;
      if (!groups[key]) {
        groups[key] = document.createElement('optgroup');
        groups[key].label = p.groupLabel;
        target.appendChild(groups[key]);
      }
      var o = document.createElement('option');
      o.value = id;
      o.textContent = p.label + (p.retina ? ' (HiDPI)' : '');
      groups[key].appendChild(o);
    });

    var none = document.createElement('option');
    none.value = '';
    none.textContent = t('select.none');
    ov.insertBefore(none, ov.firstChild);
  }

  function buildPresets() {
    var box = $('presets');
    PRESETS.forEach(function (p) {
      var b = document.createElement('button');
      b.type = 'button';
      b.textContent = p.label;
      b.dataset.w = p.w;
      b.dataset.h = p.h;
      b.title = p.w + ' x ' + p.h;
      b.addEventListener('click', function () {
        state.width = p.w;
        state.height = p.h;
        ratio = p.w / p.h;
        syncControls();
        applyView(true);
      });
      box.appendChild(b);
    });
  }

  function buildMarkerPicker() {
    Object.keys(CFG.markerShapes).forEach(function (id) {
      var b = document.createElement('button');
      b.type = 'button';
      b.dataset.shape = id;
      b.title = CFG.markerShapes[id].label;
      b.setAttribute('aria-label', b.title);
      b.addEventListener('click', function () { state.markerShape = id; markerLookChanged(); });
      $('markerShapes').appendChild(b);
    });

    MARKER_COLORS.forEach(function (c) {
      var b = document.createElement('button');
      b.type = 'button';
      b.dataset.color = c;
      b.style.background = '#' + c;
      b.setAttribute('aria-label', '#' + c);
      b.addEventListener('click', function () { state.markerColor = c; markerLookChanged(); });
      $('markerColors').insertBefore(b, $('markerColor'));
    });

    $('markerColor').addEventListener('input', function () {
      state.markerColor = this.value.slice(1).toUpperCase();
      markerLookChanged();
    });
    $('markerSize').addEventListener('input', function () {
      state.markerSize = +this.value;
      markerLookChanged();
    });
  }

  function markerLookChanged() {
    syncMarkerPicker();
    redrawMarkers();
    writeHash();
  }

  function syncMarkerPicker() {
    Array.prototype.forEach.call($('markerShapes').children, function (b) {
      var on = b.dataset.shape === state.markerShape;
      var box = CFG.markerShapes[b.dataset.shape].box;
      b.classList.toggle('on', on);
      b.setAttribute('aria-pressed', on);
      b.innerHTML = markerSvg({ shape: b.dataset.shape, color: state.markerColor }, 36 / Math.max(box[2] - box[0], box[3] - box[1]));
    });
    Array.prototype.forEach.call($('markerColors').querySelectorAll('button'), function (b) {
      b.classList.toggle('on', b.dataset.color === state.markerColor);
    });
    $('markerColor').value = '#' + state.markerColor.toLowerCase();
    $('markerSize').value = state.markerSize;
    $('markerSizeVal').textContent = num(state.markerSize, 1) + 'x';
  }

  function setZoom(z) {
    state.zoom = Math.max(0, Math.min(providerMaxZoom(), z));
    syncControls();
    applyView(false);
  }

  // ------------------------------------------------------------- ricerca

  function parseLocation(text) {
    var t = text.trim();
    var m = t.match(/^(-?\d+(?:[.,]\d+)?)\s*[,;\s]\s*(-?\d+(?:[.,]\d+)?)$/);
    if (m) {
      return { lat: parseFloat(m[1].replace(',', '.')), lng: parseFloat(m[2].replace(',', '.')) };
    }
    m = t.match(/#map=(\d+(?:\.\d+)?)\/(-?\d+\.\d+)\/(-?\d+\.\d+)/); // openstreetmap.org
    if (m) { return { lat: +m[2], lng: +m[3], zoom: Math.round(+m[1]) }; }
    m = t.match(/@(-?\d+\.\d+),(-?\d+\.\d+),(\d+(?:\.\d+)?)z/);       // google maps
    if (m) { return { lat: +m[1], lng: +m[2], zoom: Math.round(+m[3]) }; }
    m = t.match(/[?&]mlat=(-?\d+\.\d+)&mlon=(-?\d+\.\d+)/);
    if (m) { return { lat: +m[1], lng: +m[2] }; }
    return null;
  }

  function goTo(lat, lng, zoom, name) {
    state.lat = lat;
    state.lng = lng;
    if (zoom) { state.zoom = Math.max(0, Math.min(providerMaxZoom(), zoom)); }
    if (name) { state.place = name.split(',')[0]; }
    syncControls();
    applyView(true);
  }

  function setupSearch() {
    var input = $('search'), list = $('results'), timer = null;

    function hide() { list.hidden = true; list.innerHTML = ''; }

    input.addEventListener('input', function () {
      clearTimeout(timer);
      var q = input.value.trim();

      var direct = parseLocation(q);
      if (direct) {
        hide();
        return;
      }
      if (q.length < 3) { hide(); return; }

      timer = setTimeout(function () {
        fetch('geocode.php?lang=' + LANG + '&q=' + encodeURIComponent(q))
          .then(function (r) { return r.json(); })
          .then(function (items) {
            if (!Array.isArray(items) || !items.length) { hide(); return; }
            list.innerHTML = '';
            items.forEach(function (it) {
              var li = document.createElement('li');
              li.textContent = it.name;
              li.addEventListener('click', function () {
                var z = state.zoom;
                if (it.bbox) {
                  // Zoom che fa entrare il bounding box nella larghezza scelta.
                  var spanLat = Math.abs(it.bbox[1] - it.bbox[0]);
                  var spanLng = Math.abs(it.bbox[3] - it.bbox[2]);
                  var need = Math.max(spanLng * 111320 * Math.cos(it.lat * Math.PI / 180), spanLat * 111320);
                  var mppNeeded = need / Math.min(state.width, state.height);
                  z = Math.round(Math.log2(EQUATOR_MPP * Math.cos(it.lat * Math.PI / 180) / mppNeeded));
                }
                goTo(it.lat, it.lng, z, it.name);
                input.value = it.name.split(',')[0];
                hide();
              });
              list.appendChild(li);
            });
            list.hidden = false;
          })
          .catch(hide);
      }, 420);
    });

    input.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter') { return; }
      var direct = parseLocation(input.value);
      if (direct) { goTo(direct.lat, direct.lng, direct.zoom, ''); hide(); }
      else if (list.firstChild) { list.firstChild.click(); }
    });

    document.addEventListener('click', function (e) {
      if (!list.contains(e.target) && e.target !== input) { hide(); }
    });
  }

  // ------------------------------------------------------------ generazione

  function openModal(html) {
    $('modalBody').innerHTML = html;
    $('overlayModal').hidden = false;
    $('miniProgress').hidden = true;
  }

  /**
   * Chiudere il pannello non annulla nulla: il server porta comunque a termine
   * il render (ignore_user_abort). Se e' ancora in corso lascia in basso un
   * indicatore cliccabile, cosi' e' chiaro che sta continuando.
   */
  function closeModal() {
    $('overlayModal').hidden = true;
    $('miniProgress').hidden = !busy;
  }

  function generate() {
    if (busy) { return; }
    busy = true;
    $('generate').disabled = true;

    openModal(
      '<h2>' + t('progress.title') + '</h2>' +
      '<p class="sub">' + state.width + ' x ' + state.height + ' px, zoom ' + state.zoom +
      (state.hiQuality ? t('progress.hq') : '') + '</p>' +
      '<div class="bar"><div id="barFill"></div></div>' +
      '<p class="progressText" id="progressText">' + t('progress.preparing') + '</p>' +
      '<p class="sub" style="margin:12px 0 0">' + t('progress.close_hint') + '</p>'
    );

    var payload = Object.assign({}, state, {
      lang: LANG,
      overlayOpacity: state.overlayOpacity,
      jobId: Math.random().toString(36).slice(2, 12)
    });

    fetch('render.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    })
      .then(function (res) {
        var reader = res.body.getReader();
        var decoder = new TextDecoder();
        var buffer = '';

        function pump() {
          return reader.read().then(function (chunk) {
            if (chunk.done) { return; }
            buffer += decoder.decode(chunk.value, { stream: true });
            var lines = buffer.split('\n');
            buffer = lines.pop();
            lines.forEach(handleLine);
            return pump();
          });
        }
        return pump();
      })
      .catch(function (e) {
        openModal('<h2>' + t('error.title') + '</h2><div class="errorBox">' + escapeHtml(e.message) + '</div>');
      })
      .finally(function () {
        busy = false;
        $('miniProgress').hidden = true;
        updateEstimate();
      });
  }

  function handleLine(line) {
    if (!line.trim()) { return; }
    var msg;
    try { msg = JSON.parse(line); } catch (e) { return; }

    if (msg.type === 'progress') {
      var pct = msg.total > 0 ? Math.round(msg.done / msg.total * 100) : 0;
      var fill = $('barFill');
      if (fill) { fill.style.width = pct + '%'; }
      var detail = msg.step +
        (msg.total > 0 ? ' - ' + t('progress.tiles', {
          done: msg.done, total: msg.total, cached: msg.cached,
          failed: msg.failed ? t('progress.failed', { n: msg.failed }) : ''
        }) : '');
      var txt = $('progressText');
      if (txt) { txt.textContent = detail; }
      $('miniProgress').textContent = t('progress.mini', { pct: pct });
    } else if (msg.type === 'done') {
      showResult(msg.result);
    } else if (msg.type === 'error') {
      openModal('<h2>' + t('error.generate') + '</h2>' +
        '<div class="errorBox">' + escapeHtml(msg.message) + '</div>');
    }
  }

  function showResult(r) {
    var m = r.meta;
    if (window.OsmExporter) { window.OsmExporter.lastResult = r; }
    var sidecars = r.sidecars
      ? '<a class="ghost" style="padding:8px 10px;border:1px solid var(--line);border-radius:8px;text-decoration:none;color:inherit" ' +
        'href="download.php?dl=1&f=' + encodeURIComponent(r.basename + '.json') + '">' + t('result.download_json') + '</a>'
      : '';

    openModal(
      '<h2>' + t('result.title') + '</h2>' +
      '<p class="sub">' + t('result.note') + '</p>' +
      '<img class="previewImg" src="download.php?f=' + encodeURIComponent(r.preview) + '" alt="' + t('result.preview_alt') + '">' +
      '<div class="metaGrid">' +
      cell(t('result.size'), r.width + ' x ' + r.height + ' px') +
      cell(t('result.format'), r.format.toUpperCase() + ' - ' + humanBytes(r.bytes)) +
      cell(t('result.zoom'), String(m.zoom)) +
      cell(t('result.resolution'), num(m.metersPerPixel, 2) + ' m/px') +
      cell(t('result.tiles'), t('result.tiles_value', {
        n: r.tiles.tiles, cached: r.tiles.fromCache,
        failed: r.tiles.failed ? t('result.tiles_failed', { n: r.tiles.failed }) : ''
      })) +
      cell(t('result.time'), num(r.seconds, 1) + ' s') +
      cell(t('result.center'), m.center.lat.toFixed(5) + ', ' + m.center.lng.toFixed(5)) +
      cell(t('result.style'), CFG.providers[m.provider.id] ? CFG.providers[m.provider.id].label : m.provider.label) +
      '</div>' +
      '<div class="modalActions">' +
      '<a class="ghost" style="padding:10px 14px;border:1px solid var(--accent-2);background:var(--accent-2);color:#fff;border-radius:8px;text-decoration:none;font-weight:600" ' +
      'href="download.php?dl=1&f=' + encodeURIComponent(r.file) + '">' + t('result.download', { format: r.format.toUpperCase() }) + '</a>' +
      '<a class="ghost" style="padding:10px 14px;border:1px solid var(--line);border-radius:8px;text-decoration:none;color:inherit" ' +
      'href="download.php?f=' + encodeURIComponent(r.file) + '" target="_blank" rel="noopener">' + t('result.open_full') + '</a>' +
      sidecars +
      '</div>'
    );
  }

  function cell(label, value) {
    return '<div><span>' + label + '</span><b>' + escapeHtml(String(value)) + '</b></div>';
  }

  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }

  // ------------------------------------------------------------------ init

  function bindEvents() {
    // Cambiare lingua ricarica la pagina, ma l'inquadratura resta: sta nell'hash.
    Array.prototype.forEach.call(document.querySelectorAll('.lang-switch a'), function (a) {
      a.addEventListener('click', function (e) {
        e.preventDefault();
        location.href = location.pathname + '?lang=' + a.dataset.lang + location.hash;
      });
    });

    $('width').addEventListener('change', function () {
      state.width = clampDim(this.value);
      if (state.lockRatio) { state.height = clampDim(Math.round(state.width / ratio)); }
      else { ratio = state.width / state.height; }
      syncControls(); applyView(true);
    });

    $('height').addEventListener('change', function () {
      state.height = clampDim(this.value);
      if (state.lockRatio) { state.width = clampDim(Math.round(state.height * ratio)); }
      else { ratio = state.width / state.height; }
      syncControls(); applyView(true);
    });

    $('swap').addEventListener('click', function () {
      var w = state.width;
      state.width = state.height;
      state.height = w;
      ratio = state.width / state.height;
      syncControls(); applyView(true);
    });

    $('lockRatio').addEventListener('change', function () {
      state.lockRatio = this.checked;
      ratio = state.width / state.height;
    });

    $('zoom').addEventListener('input', function () { setZoom(+this.value); });
    $('zoomIn').addEventListener('click', function () { setZoom(state.zoom + 1); });
    $('zoomOut').addEventListener('click', function () { setZoom(state.zoom - 1); });

    $('provider').addEventListener('change', function () {
      state.provider = this.value;
      state.zoom = Math.min(state.zoom, providerMaxZoom());
      refreshLayers(); syncControls(); applyView(false);
    });

    $('overlay').addEventListener('change', function () {
      state.overlay = this.value;
      state.zoom = Math.min(state.zoom, providerMaxZoom());
      refreshLayers(); syncControls(); applyView(false);
    });

    $('overlayOpacity').addEventListener('input', function () {
      state.overlayOpacity = +this.value / 100;
      if (overlayLayer) { overlayLayer.setOpacity(state.overlayOpacity); }
      $('overlayOpacityVal').textContent = this.value + '%';
      writeHash();
    });

    Array.prototype.forEach.call($('formats').children, function (b) {
      if (b.dataset.format === 'webp' && !CFG.webp) {
        b.disabled = true;
        b.title = t('format.webp_unavailable');
        return;
      }
      b.addEventListener('click', function () { state.format = b.dataset.format; syncControls(); });
    });

    $('quality').addEventListener('input', function () {
      state.quality = +this.value;
      $('qualityVal').textContent = this.value;
      updateEstimate(); writeHash();
    });

    $('blur').addEventListener('input', function () {
      state.blur = +this.value;
      $('blurVal').textContent = num(state.blur, 1);
      writeHash();
      if (map) { updateEffects(); }
    });

    ['hiQuality', 'dark', 'scaleBar', 'northArrow', 'centerMarker', 'worldFile'].forEach(function (id) {
      $(id).addEventListener('change', function () { state[id] = this.checked; syncControls(); });
    });

    ['title', 'subtitle'].forEach(function (id) {
      $(id).addEventListener('input', function () {
        state[id] = this.value;
        writeHash();
        updateAnnotations();
      });
    });

    $('attributionScale').addEventListener('input', function () {
      state.attributionScale = +this.value;
      $('attrVal').textContent = num(+this.value, 1) + 'x';
      writeHash();
      updateAnnotations();
    });

    $('latlng').addEventListener('change', function () {
      var p = parseLocation(this.value);
      if (p) { goTo(p.lat, p.lng, p.zoom, ''); } else { syncControls(); }
    });

    $('copyCoords').addEventListener('click', function () {
      navigator.clipboard.writeText($('latlng').value);
      flash(this, t('flash.copied'));
    });

    $('permalink').addEventListener('click', function () {
      navigator.clipboard.writeText(location.href);
      flash(this, t('flash.link_copied'));
    });

    $('clearMarkers').addEventListener('click', function () {
      state.markers = [];
      redrawMarkers(); writeHash();
    });

    $('locate').addEventListener('click', function () {
      if (!navigator.geolocation) { return; }
      navigator.geolocation.getCurrentPosition(function (pos) {
        goTo(pos.coords.latitude, pos.coords.longitude, 15, '');
      });
    });

    $('generate').addEventListener('click', generate);
    // Si chiude solo con la X: un click a vuoto sullo sfondo, o un Escape
    // battuto per abitudine, faceva sparire il pannello a meta' generazione.
    $('modalClose').addEventListener('click', closeModal);
    $('miniProgress').addEventListener('click', function () {
      $('overlayModal').hidden = false;
      this.hidden = true;
    });

    window.addEventListener('resize', function () {
      map.invalidateSize({ animate: false, pan: false });
      applyView(false);
    });
  }

  function flash(btn, text) {
    var old = btn.textContent;
    btn.textContent = text;
    setTimeout(function () { btn.textContent = old; }, 1200);
  }

  function clampDim(v) {
    v = Math.round(+v || 0);
    return Math.max(CFG.minDimension, Math.min(CFG.maxDimension, v));
  }

  /**
   * Il pannello e' utilizzabile da subito; la mappa invece va creata solo
   * quando il contenitore ha una dimensione reale, perche' Leaflet ricava da
   * li' le tile da caricare (a contenitore alto zero tenta di caricarne
   * "un numero infinito").
   */
  function boot() {
    readHash();
    buildProviderSelects();
    buildPresets();
    buildMarkerPicker();
    setupSearch();
    bindEvents();
    syncControls();
    waitForStage();
  }

  function waitForStage() {
    var stage = document.getElementById('stage');
    if (!stage.clientWidth || !stage.clientHeight) {
      setTimeout(waitForStage, 60);
      return;
    }
    init();
  }

  function init() {
    map = L.map('map', {
      center: [state.lat, state.lng],
      zoom: state.zoom,
      zoomControl: false,
      attributionControl: true,
      // Lo zoom della mappa e' calcolato per far entrare il riquadro di
      // export: la rotellina agisce sul livello di dettaglio, non sulla
      // scala di visualizzazione.
      scrollWheelZoom: false,
      doubleClickZoom: false,
      touchZoom: false,
      boxZoom: false,
      keyboard: true,
      zoomSnap: 0,
      zoomDelta: 1,
      minZoom: 0,
      maxZoom: 22,
      // Le viste vengono impostate a comando: il fade-in delle tile resterebbe
      // interrotto a meta' e la mappa apparirebbe slavata.
      fadeAnimation: false,
      zoomAnimation: false
    });

    markerGroup = L.layerGroup().addTo(map);
    refreshLayers();
    redrawMarkers();

    map.on('move', function () {
      // Gli spostamenti che abbiamo generato noi non devono riscrivere lo
      // stato: il centro autorevole e' quello scelto dall'utente.
      if (applyingView) { return; }
      var c = map.getCenter().wrap();
      if (Math.abs(c.lat) > 85) { return; }
      state.lat = c.lat;
      state.lng = c.lng;
      $('latlng').value = state.lat.toFixed(6) + ', ' + state.lng.toFixed(6);
      // Durante il trascinamento il riquadro non si muove: basta aggiornare i
      // dati a schermo, senza ricostruire le annotazioni a ogni pixel.
      updateHud(previewScale());
    });
    map.on('moveend', function () {
      state.place = '';
      writeHash();
      updateAnnotations();
      if (state.centerMarker) { redrawMarkers(); }
    });

    map.on('click', function (e) {
      if (!$('markerMode').checked) { return; }
      state.markers.push(Object.assign({ lat: e.latlng.lat, lng: e.latlng.lng }, currentLook()));
      redrawMarkers();
      writeHash();
    });

    $('map').addEventListener('wheel', function (e) {
      e.preventDefault();
      setZoom(state.zoom + (e.deltaY < 0 ? 1 : -1));
    }, { passive: false });

    syncControls();
    applyView(false);

    // Il container puo' assumere la sua dimensione definitiva solo dopo il
    // primo layout: senza questo Leaflet carica le tile per una viewport
    // sbagliata e la mappa resta un francobollo al centro.
    // Il contenitore della mappa raggiunge la sua dimensione definitiva dopo
    // il primo layout, e cambia ancora quando la finestra viene ridimensionata.
    // Osservarlo e' piu' affidabile che indovinare il momento giusto.
    if (window.ResizeObserver) {
      var lastSize = '';
      new ResizeObserver(function () {
        var s = $('stage');
        if (!s.clientWidth || !s.clientHeight) { return; }
        var size = s.clientWidth + 'x' + s.clientHeight;
        if (size === lastSize) { return; }
        lastSize = size;
        map.invalidateSize({ animate: false, pan: false });
        applyView(false);
      }).observe($('stage'));
    } else {
      requestAnimationFrame(function () {
        map.invalidateSize({ animate: false, pan: false });
        applyView(false);
      });
    }

    // Comodo per ispezionare o pilotare la mappa dalla console del browser.
    window.OsmExporter = { map: map, state: state, applyView: applyView };
  }

  boot();
})();
