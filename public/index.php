<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Copyright (C) 2026 MiloMix
/**
 * Interfaccia dell'esportatore di mappe.
 * Tutta la configurazione utile al client viene serializzata in window.APP.
 */

use OsmExporter\Providers;

$config = require __DIR__ . '/../bootstrap.php';

$providers = [];
foreach (Providers::all() as $id => $p) {
    $providers[$id] = [
        'id'          => $id,
        'label'       => $p['label'],
        'url'         => $p['url'],
        'subdomains'  => $p['subdomains'],
        'attribution' => $p['attribution_html'],
        // Versione testuale: e' quella che finisce stampata sull'immagine,
        // e serve al client per mostrarne l'anteprima.
        'attributionText' => $p['attribution'],
        'minZoom'     => $p['minZoom'],
        'maxZoom'     => $p['maxZoom'],
        'retina'      => $p['retina'],
        'group'       => $p['group'],
        'overlay'     => !empty($p['overlay']),
    ];
}

$appConfig = [
    'providers'     => $providers,
    'maxMegapixels' => $config['max_megapixels'],
    'maxDimension'  => $config['max_dimension'],
    'minDimension'  => $config['min_dimension'],
    'webp'          => \function_exists('imagewebp'),
];
?>
<!DOCTYPE html>
<html lang="it">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>OSM Map Exporter</title>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<link rel="stylesheet" href="assets/app.css?v=<?= filemtime(__DIR__ . "/assets/app.css") ?>">
</head>
<body>

<aside id="panel">
  <header class="brand">
    <h1>OSM Map Exporter</h1>
    <p>Esporta mappe OpenStreetMap ad alta risoluzione</p>
  </header>

  <section class="group">
    <label class="lbl" for="search">Luogo</label>
    <div class="search">
      <input type="text" id="search" placeholder="Cerca, oppure incolla coordinate o un link" autocomplete="off">
      <button type="button" id="locate" title="Usa la mia posizione">&#9678;</button>
    </div>
    <ul id="results" class="results" hidden></ul>
    <div class="coords">
      <input type="text" id="latlng" spellcheck="false" aria-label="Coordinate del centro">
      <button type="button" id="copyCoords" title="Copia coordinate">Copia</button>
    </div>
  </section>

  <section class="group">
    <label class="lbl">Dimensione immagine</label>
    <div class="presets" id="presets"></div>
    <div class="size">
      <input type="number" id="width" min="64" step="1" aria-label="Larghezza">
      <button type="button" id="swap" title="Scambia larghezza e altezza">&#8646;</button>
      <input type="number" id="height" min="64" step="1" aria-label="Altezza">
      <span class="unit">px</span>
    </div>
    <label class="check"><input type="checkbox" id="lockRatio"> Blocca proporzioni</label>
  </section>

  <section class="group">
    <label class="lbl" for="zoom">Livello di dettaglio (zoom <span id="zoomVal">14</span>)</label>
    <input type="range" id="zoom" min="0" max="19" step="1">
    <p class="hint" id="scaleHint"></p>
  </section>

  <section class="group">
    <label class="lbl" for="provider">Stile mappa</label>
    <select id="provider"></select>
    <label class="lbl" for="overlay">Livello sovrapposto</label>
    <select id="overlay"></select>
    <div id="overlayOpacityRow" hidden>
      <label class="lbl small" for="overlayOpacity">Opacita sovrapposizione <span id="overlayOpacityVal">85%</span></label>
      <input type="range" id="overlayOpacity" min="5" max="100" step="5" value="85">
    </div>
  </section>

  <section class="group">
    <label class="lbl">Formato</label>
    <div class="segmented" id="formats">
      <button type="button" data-format="png" class="on">PNG</button>
      <button type="button" data-format="jpg">JPEG</button>
      <button type="button" data-format="webp">WebP</button>
    </div>
    <div id="qualityRow" hidden>
      <label class="lbl small" for="quality">Qualita <span id="qualityVal">88</span></label>
      <input type="range" id="quality" min="30" max="100" step="1" value="88">
    </div>
    <label class="check"><input type="checkbox" id="hiQuality"> Qualita 2x (piu nitida, piu lenta)</label>
  </section>

  <section class="group">
    <label class="lbl">Annotazioni</label>
    <label class="check"><input type="checkbox" id="scaleBar"> Barra di scala</label>
    <label class="check"><input type="checkbox" id="northArrow"> Freccia del nord</label>
    <label class="check"><input type="checkbox" id="centerMarker"> Marker al centro</label>
    <label class="check"><input type="checkbox" id="markerMode"> Aggiungi marker con un click</label>
    <input type="text" id="title" placeholder="Titolo sull'immagine" maxlength="120">
    <input type="text" id="subtitle" placeholder="Sottotitolo" maxlength="120">
    <label class="lbl small" for="attributionScale">Dimensione attribution <span id="attrVal">1.0x</span></label>
    <input type="range" id="attributionScale" min="0.6" max="3" step="0.1" value="1">
  </section>

  <section class="group">
    <label class="lbl">Extra</label>
    <label class="check"><input type="checkbox" id="worldFile"> Salva georeferenziazione (world file + JSON)</label>
    <button type="button" class="ghost" id="permalink">Copia link di questa inquadratura</button>
    <button type="button" class="ghost" id="clearMarkers">Rimuovi i marker</button>
  </section>

  <footer class="actions">
    <div id="estimate" class="estimate"></div>
    <button type="button" id="generate" class="primary">Genera immagine</button>
    <p class="policy">
      Le tile arrivano dai server dei provider selezionati. Le immagini molto grandi
      richiedono centinaia di tile: usa la cache e non abusarne
      (<a href="https://operations.osmfoundation.org/policies/tiles/" target="_blank" rel="noopener">tile policy OSM</a>).
    </p>
    <p class="policy">
      <a href="https://github.com/fribbynetwork/osm-map-exporter" target="_blank" rel="noopener">Codice sorgente</a>
      &middot; GPL-3.0-or-later
    </p>
  </footer>
</aside>

<main id="stage">
  <div id="map"></div>

  <div id="frameLayer" aria-hidden="true">
    <div class="mask" data-side="top"></div>
    <div class="mask" data-side="bottom"></div>
    <div class="mask" data-side="left"></div>
    <div class="mask" data-side="right"></div>
    <div id="frame">
      <div class="cross"></div>
      <!-- Riproduce sullo schermo cio' che ExportMap disegnera' sull'immagine. -->
      <div id="annotations"></div>
    </div>
  </div>

  <div id="hud"></div>
  <button type="button" id="miniProgress" hidden></button>

  <div id="zoomButtons">
    <button type="button" id="zoomIn" title="Piu dettaglio">+</button>
    <button type="button" id="zoomOut" title="Meno dettaglio">&minus;</button>
  </div>
</main>

<div id="overlayModal" hidden>
  <div class="modal">
    <button type="button" class="close" id="modalClose">&times;</button>
    <div id="modalBody"></div>
  </div>
</div>

<script>window.APP = <?= \json_encode($appConfig, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;</script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="assets/app.js?v=<?= filemtime(__DIR__ . "/assets/app.js") ?>"></script>
</body>
</html>
