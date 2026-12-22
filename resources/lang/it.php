<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Copyright (C) 2026 MiloMix
/**
 * Testi in italiano. Le chiavi che mancano ricadono sull'inglese (en.php).
 * Le chiavi "js." vengono passate al browser. I segnaposto sono {nome}.
 */

return [
    // ---------------------------------------------------------------- generale
    'number.decimal'            => ',',
    'lang.label'                => 'Lingua',
    'brand.tagline'             => 'Esporta mappe OpenStreetMap ad alta risoluzione',

    // ---------------------------------------------------------------- pannello
    'place.label'               => 'Luogo',
    'place.search_placeholder'  => 'Cerca, oppure incolla coordinate o un link',
    'place.locate_title'        => 'Usa la mia posizione',
    'place.coords_aria'         => 'Coordinate del centro',
    'place.copy_title'          => 'Copia coordinate',
    'place.copy'                => 'Copia',

    'size.label'                => 'Dimensione immagine',
    'size.width'                => 'Larghezza',
    'size.height'               => 'Altezza',
    'size.swap_title'           => 'Scambia larghezza e altezza',
    'size.lock_ratio'           => 'Blocca proporzioni',

    'detail.label'              => 'Livello di dettaglio (zoom {zoom})',

    'style.label'               => 'Stile mappa',
    'style.overlay'             => 'Livello sovrapposto',
    'style.overlay_opacity'     => 'Opacità sovrapposizione {value}',

    'effects.label'             => 'Effetto sfondo',
    'effects.blur'              => 'Sfocatura {value}',
    'effects.dark'              => 'Versione scura',

    'format.label'              => 'Formato',
    'format.quality'            => 'Qualità {value}',
    'format.hiquality'          => 'Qualità 2x (più nitida, più lenta)',

    'anno.label'                => 'Annotazioni',
    'anno.scale_bar'            => 'Barra di scala',
    'anno.north_arrow'          => 'Freccia del nord',
    'anno.center_marker'        => 'Marker al centro',
    'anno.marker_mode'          => 'Aggiungi marker con un click',
    'anno.title_placeholder'    => "Titolo sull'immagine",
    'anno.subtitle_placeholder' => 'Sottotitolo',
    'anno.attribution_size'     => 'Dimensione attribution {value}',

    'marker.label'              => 'Marker',
    'marker.color'              => 'Colore personalizzato',
    'marker.size'               => 'Dimensione marker {value}',
    'marker.hint'               => 'Forma, colore e dimensione valgono per i marker che aggiungi da ora e per quello al centro. Gli altri restano come sono.',
    'marker.drop'               => 'Goccia',
    'marker.star-pin'           => 'Goccia con stella',
    'marker.heart-pin'          => 'Goccia con cuore',
    'marker.home'               => 'Casa',
    'marker.food'               => 'Ristorante',
    'marker.parking'            => 'Parcheggio',
    'marker.classic'            => 'Classico',
    'marker.flag'               => 'Bandierina',
    'marker.dot'                => 'Punto',
    'marker.target'             => 'Bersaglio',
    'marker.star'               => 'Stella',
    'marker.heart'              => 'Cuore',

    'extra.label'               => 'Extra',
    'extra.world_file'          => 'Salva georeferenziazione (world file + JSON)',
    'extra.permalink'           => 'Copia link di questa inquadratura',
    'extra.clear_markers'       => 'Rimuovi i marker',

    'actions.generate'          => 'Genera immagine',
    'policy.tiles'              => 'Le tile arrivano dai server dei provider selezionati. Le immagini molto grandi richiedono centinaia di tile: usa la cache e non abusarne ({link}).',
    'policy.tiles_link'         => 'tile policy OSM',
    'policy.source'             => 'Codice sorgente',

    'zoom.in_title'             => 'Più dettaglio',
    'zoom.out_title'            => 'Meno dettaglio',
    'modal.close_title'         => 'Chiudi',

    // ------------------------------------------------------------ stili mappa
    'group.map'                 => 'Mappa',
    'group.thematic'            => 'Tematica',
    'group.minimal'             => 'Minimale',
    'group.satellite'           => 'Satellite',
    'group.overlay'             => 'Livelli',

    'provider.osm-de'           => 'OpenStreetMap Germania',
    'provider.cyclosm'          => 'CyclOSM (ciclabile)',
    'provider.opentopomap'      => 'OpenTopoMap (rilievo)',
    'provider.esri-street'      => 'Esri World Street Map (stradale)',
    'provider.esri-light-gray'  => 'Esri grigio chiaro',
    'provider.esri-dark-gray'   => 'Esri grigio scuro',
    'provider.esri-labels'      => 'Etichette e confini (Esri)',
    'provider.osm-transport'    => 'Trasporto pubblico (OPNVKarte)',
    'provider.carto-light'      => 'Carto Positron (chiaro)',
    'provider.carto-dark'       => 'Carto Dark Matter (scuro)',

    // -------------------------------------------------------- messaggi server
    'step.prepare'              => 'Preparazione',
    'step.tiles'                => 'Download delle tile',
    'step.resize'               => 'Riduzione a dimensione finale',
    'step.encode'               => 'Codifica {format}',
    'step.preview'              => 'Anteprima',
    'step.done'                 => 'Completato',
    'step.error'                => 'Errore',

    'error.bad_request'         => 'Richiesta non valida.',
    'error.too_large'           => 'Immagine troppo grande: {mp} megapixel da renderizzare (limite {max} MP). Riduci le dimensioni{hq} oppure alza max_megapixels in config.php.',
    'error.too_large_hq'        => ' o disattiva la qualità 2x (quadruplica i pixel)',
    'error.bad_filename'        => 'Nome file non valido.',
    'error.file_not_found'      => 'File non trovato.',
    'error.geocode'             => 'Ricerca non disponibile (Nominatim ha risposto {code}).',
    'error.job_missing'         => 'Parametro job mancante.',
    'error.job_unknown'         => 'Job sconosciuto.',

    'file.default_slug'         => 'mappa',

    // ---------------------------------------------------------------- browser
    'js.preset.square'          => 'Quadrato',
    'js.select.none'            => 'Nessuno',

    'js.hud.preview_pct'        => 'anteprima al <b>{pct}%</b> del reale',
    'js.hud.preview_1to1'       => 'anteprima <b>1:1</b>',
    'js.hud.area'               => 'area',
    'js.hud.detail_warning'     => 'Il dettaglio reale sarà maggiore di quello mostrato.',

    'js.estimate.tiles'         => '<b>{n}</b> tile da comporre',
    'js.estimate.size'          => 'peso stimato <b>{size}</b>',
    'js.estimate.over'          => '{mp} MP da renderizzare: oltre il limite di {max} MP.',
    'js.estimate.slow'          => '{mp} MP: la prima generazione può richiedere qualche minuto.',
    'js.estimate.mp'            => '{mp} MP da renderizzare',

    'js.hint.scale'             => 'Circa {mpp} metri per pixel, fino allo zoom {max} per questo stile.',

    'js.progress.title'         => 'Generazione in corso',
    'js.progress.hq'            => ', qualità 2x',
    'js.progress.preparing'     => 'Preparazione...',
    'js.progress.close_hint'    => "Puoi chiudere questa finestra con la X: la generazione prosegue sul server e l'anteprima si riapre da sola quando è pronta.",
    'js.progress.tiles'         => '{done}/{total} tile ({cached} dalla cache{failed})',
    'js.progress.failed'        => ', {n} non disponibili',
    'js.progress.mini'          => 'Generazione in corso {pct}% – clicca per vedere',

    'js.error.title'            => 'Errore',
    'js.error.generate'         => "Non è stato possibile generare l'immagine",

    'js.result.title'           => 'Immagine pronta',
    'js.result.note'            => 'Questa anteprima è una riduzione del file salvato, non una simulazione.',
    'js.result.preview_alt'     => 'Anteprima',
    'js.result.size'            => 'Dimensioni',
    'js.result.format'          => 'Formato',
    'js.result.zoom'            => 'Zoom',
    'js.result.resolution'      => 'Risoluzione',
    'js.result.tiles'           => 'Tile',
    'js.result.tiles_value'     => '{n} ({cached} dalla cache{failed})',
    'js.result.tiles_failed'    => ', {n} fallite',
    'js.result.time'            => 'Tempo',
    'js.result.center'          => 'Centro',
    'js.result.style'           => 'Stile',
    'js.result.download'        => 'Scarica {format}',
    'js.result.open_full'       => 'Apri a dimensione piena',
    'js.result.download_json'   => 'Scarica metadati JSON',

    'js.format.webp_unavailable' => 'GD compilato senza supporto WebP',
    'js.flash.copied'           => 'Fatto',
    'js.flash.link_copied'      => 'Link copiato',
];
