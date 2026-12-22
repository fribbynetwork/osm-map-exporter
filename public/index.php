<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Copyright (C) 2026 MiloMix
/**
 * Interfaccia dell'esportatore di mappe.
 * Tutta la configurazione utile al client viene serializzata in window.APP.
 */

use OsmExporter\I18n;
use OsmExporter\MapEffects;
use OsmExporter\MarkerShapes;
use OsmExporter\Providers;

$config = require __DIR__ . '/../bootstrap.php';

$i18n = I18n::fromRequest();

// Una scelta esplicita dal selettore viene ricordata; senza, vale la lingua del browser.
if (isset($_GET['lang']) && I18n::isAvailable((string) $_GET['lang'])) {
    \setcookie('lang', $i18n->lang(), [
        'expires'  => \time() + 31536000,
        'path'     => '/',
        'samesite' => 'Lax',
    ]);
}

/** Testo tradotto ed escapato; i valori di $html sono frammenti HTML gia' sicuri. */
$t = static function (string $key, array $html = []) use ($i18n): string {
    $text = \htmlspecialchars($i18n->t($key), ENT_QUOTES, 'UTF-8');
    foreach ($html as $name => $value) {
        $text = \str_replace('{' . $name . '}', $value, $text);
    }
    return $text;
};

$providers = [];
foreach (Providers::all() as $id => $p) {
    $providers[$id] = [
        'id'          => $id,
        'label'       => $i18n->has('provider.' . $id) ? $i18n->t('provider.' . $id) : $p['label'],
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
        'groupLabel'  => $i18n->t('group.' . $p['group']),
        'overlay'     => !empty($p['overlay']),
    ];
}

$markerShapes = [];
foreach (MarkerShapes::all() as $id => $parts) {
    $markerShapes[$id] = ['label' => $i18n->t('marker.' . $id), 'box' => MarkerShapes::bounds($id), 'parts' => $parts];
}

$appConfig = [
    'lang'          => $i18n->lang(),
    'i18n'          => $i18n->group('js.'),
    'providers'     => $providers,
    'maxMegapixels' => $config['max_megapixels'],
    'maxDimension'  => $config['max_dimension'],
    'minDimension'  => $config['min_dimension'],
    'markerShapes'  => $markerShapes,
    'markerLegacy'  => MarkerShapes::LEGACY,
    'maxBlur'       => MapEffects::BLUR_MAX,
    'webp'          => \function_exists('imagewebp'),
];

$decimal = $i18n->t('number.decimal');
?>
<!DOCTYPE html>
<html lang="<?= $i18n->lang() ?>">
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
    <p><?= $t('brand.tagline') ?></p>
    <nav class="lang-switch" aria-label="<?= $t('lang.label') ?>">
<?php foreach (I18n::available() as $code => $name): ?>
      <a href="?lang=<?= $code ?>" data-lang="<?= $code ?>" hreflang="<?= $code ?>" lang="<?= $code ?>" title="<?= \htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>"<?= $code === $i18n->lang() ? ' class="on" aria-current="true"' : '' ?>><?= \strtoupper($code) ?></a>
<?php endforeach; ?>
    </nav>
  </header>

  <section class="group">
    <label class="lbl" for="search"><?= $t('place.label') ?></label>
    <div class="search">
      <input type="text" id="search" placeholder="<?= $t('place.search_placeholder') ?>" autocomplete="off">
      <button type="button" id="locate" title="<?= $t('place.locate_title') ?>">&#9678;</button>
    </div>
    <ul id="results" class="results" hidden></ul>
    <div class="coords">
      <input type="text" id="latlng" spellcheck="false" aria-label="<?= $t('place.coords_aria') ?>">
      <button type="button" id="copyCoords" title="<?= $t('place.copy_title') ?>"><?= $t('place.copy') ?></button>
    </div>
  </section>

  <section class="group">
    <label class="lbl"><?= $t('size.label') ?></label>
    <div class="presets" id="presets"></div>
    <div class="size">
      <input type="number" id="width" min="64" step="1" aria-label="<?= $t('size.width') ?>">
      <button type="button" id="swap" title="<?= $t('size.swap_title') ?>">&#8646;</button>
      <input type="number" id="height" min="64" step="1" aria-label="<?= $t('size.height') ?>">
      <span class="unit">px</span>
    </div>
    <label class="check"><input type="checkbox" id="lockRatio"> <?= $t('size.lock_ratio') ?></label>
  </section>

  <section class="group">
    <label class="lbl" for="zoom"><?= $t('detail.label', ['zoom' => '<span id="zoomVal">14</span>']) ?></label>
    <input type="range" id="zoom" min="0" max="19" step="1">
    <p class="hint" id="scaleHint"></p>
  </section>

  <section class="group">
    <label class="lbl" for="provider"><?= $t('style.label') ?></label>
    <select id="provider"></select>
    <label class="lbl" for="overlay"><?= $t('style.overlay') ?></label>
    <select id="overlay"></select>
    <div id="overlayOpacityRow" hidden>
      <label class="lbl small" for="overlayOpacity"><?= $t('style.overlay_opacity', ['value' => '<span id="overlayOpacityVal">85%</span>']) ?></label>
      <input type="range" id="overlayOpacity" min="5" max="100" step="5" value="85">
    </div>
  </section>

  <section class="group">
    <label class="lbl"><?= $t('effects.label') ?></label>
    <label class="lbl small" for="blur"><?= $t('effects.blur', ['value' => '<span id="blurVal">0</span>']) ?></label>
    <input type="range" id="blur" min="0" max="<?= MapEffects::BLUR_MAX ?>" step="0.1" value="0">
    <label class="check"><input type="checkbox" id="dark"> <?= $t('effects.dark') ?></label>
  </section>

  <section class="group">
    <label class="lbl"><?= $t('format.label') ?></label>
    <div class="segmented" id="formats">
      <button type="button" data-format="png" class="on">PNG</button>
      <button type="button" data-format="jpg">JPEG</button>
      <button type="button" data-format="webp">WebP</button>
    </div>
    <div id="qualityRow" hidden>
      <label class="lbl small" for="quality"><?= $t('format.quality', ['value' => '<span id="qualityVal">88</span>']) ?></label>
      <input type="range" id="quality" min="30" max="100" step="1" value="88">
    </div>
    <label class="check"><input type="checkbox" id="hiQuality"> <?= $t('format.hiquality') ?></label>
  </section>

  <section class="group">
    <label class="lbl"><?= $t('anno.label') ?></label>
    <label class="check"><input type="checkbox" id="scaleBar"> <?= $t('anno.scale_bar') ?></label>
    <label class="check"><input type="checkbox" id="northArrow"> <?= $t('anno.north_arrow') ?></label>
    <input type="text" id="title" placeholder="<?= $t('anno.title_placeholder') ?>" maxlength="120">
    <input type="text" id="subtitle" placeholder="<?= $t('anno.subtitle_placeholder') ?>" maxlength="120">
    <label class="lbl small" for="attributionScale"><?= $t('anno.attribution_size', ['value' => '<span id="attrVal">' . \number_format(1, 1, $decimal, '') . 'x</span>']) ?></label>
    <input type="range" id="attributionScale" min="0.6" max="3" step="0.1" value="1">
  </section>

  <section class="group">
    <label class="lbl"><?= $t('marker.label') ?></label>
    <div class="markerShapes" id="markerShapes"></div>
    <div class="markerColors" id="markerColors">
      <input type="color" id="markerColor" aria-label="<?= $t('marker.color') ?>" title="<?= $t('marker.color') ?>">
    </div>
    <label class="lbl small" for="markerSize"><?= $t('marker.size', ['value' => '<span id="markerSizeVal"></span>']) ?></label>
    <input type="range" id="markerSize" min="<?= MarkerShapes::SIZE_MIN ?>" max="<?= MarkerShapes::SIZE_MAX ?>" step="0.1">
    <label class="check"><input type="checkbox" id="centerMarker"> <?= $t('anno.center_marker') ?></label>
    <label class="check"><input type="checkbox" id="markerMode"> <?= $t('anno.marker_mode') ?></label>
    <p class="hint"><?= $t('marker.hint') ?></p>
    <button type="button" class="ghost" id="clearMarkers"><?= $t('extra.clear_markers') ?></button>
  </section>

  <section class="group">
    <label class="lbl"><?= $t('extra.label') ?></label>
    <label class="check"><input type="checkbox" id="worldFile"> <?= $t('extra.world_file') ?></label>
    <button type="button" class="ghost" id="permalink"><?= $t('extra.permalink') ?></button>
  </section>

  <footer class="actions">
    <div id="estimate" class="estimate"></div>
    <button type="button" id="generate" class="primary"><?= $t('actions.generate') ?></button>
    <p class="policy">
      <?= $t('policy.tiles', ['link' => '<a href="https://operations.osmfoundation.org/policies/tiles/" target="_blank" rel="noopener">' . $t('policy.tiles_link') . '</a>']) ?>
    </p>
    <p class="policy">
      <a href="https://github.com/fribbynetwork/osm-map-exporter" target="_blank" rel="noopener"><?= $t('policy.source') ?></a>
      &middot; GPL-3.0-or-later
    </p>
  </footer>
</aside>

<!-- Stessa trasformazione applicata dal render, per l'anteprima della versione scura. -->
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <filter id="darkMap" x="0" y="0" width="1" height="1" color-interpolation-filters="sRGB">
    <feColorMatrix type="matrix" values="<?= MapEffects::darkMatrix() ?>"/>
  </filter>
</svg>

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
    <button type="button" id="zoomIn" title="<?= $t('zoom.in_title') ?>" aria-label="<?= $t('zoom.in_title') ?>"><svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true"><path d="M8 2v12M2 8h12"/></svg></button>
    <button type="button" id="zoomOut" title="<?= $t('zoom.out_title') ?>" aria-label="<?= $t('zoom.out_title') ?>"><svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true"><path d="M2 8h12"/></svg></button>
  </div>
</main>

<div id="overlayModal" hidden>
  <div class="modal">
    <button type="button" class="close" id="modalClose" title="<?= $t('modal.close_title') ?>" aria-label="<?= $t('modal.close_title') ?>">&times;</button>
    <div id="modalBody"></div>
  </div>
</div>

<script>window.APP = <?= \json_encode($appConfig, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;</script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="assets/app.js?v=<?= filemtime(__DIR__ . "/assets/app.js") ?>"></script>
</body>
</html>
