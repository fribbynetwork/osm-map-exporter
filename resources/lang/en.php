<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Copyright (C) 2026 MiloMix
/**
 * English strings. English is also the fallback for keys missing elsewhere.
 * Keys starting with "js." are sent to the browser. Placeholders use {name}.
 */

return [
    // ---------------------------------------------------------------- general
    'number.decimal'            => '.',
    'lang.label'                => 'Language',
    'brand.tagline'             => 'Export high-resolution OpenStreetMap images',

    // ------------------------------------------------------------------ panel
    'place.label'               => 'Place',
    'place.search_placeholder'  => 'Search, or paste coordinates or a link',
    'place.locate_title'        => 'Use my location',
    'place.coords_aria'         => 'Centre coordinates',
    'place.copy_title'          => 'Copy coordinates',
    'place.copy'                => 'Copy',

    'size.label'                => 'Image size',
    'size.width'                => 'Width',
    'size.height'               => 'Height',
    'size.swap_title'           => 'Swap width and height',
    'size.lock_ratio'           => 'Lock aspect ratio',

    'detail.label'              => 'Level of detail (zoom {zoom})',

    'style.label'               => 'Map style',
    'style.overlay'             => 'Overlay layer',
    'style.overlay_opacity'     => 'Overlay opacity {value}',

    'effects.label'             => 'Background effect',
    'effects.blur'              => 'Blur {value}',
    'effects.dark'              => 'Dark version',

    'format.label'              => 'Format',
    'format.quality'            => 'Quality {value}',
    'format.hiquality'          => '2x quality (sharper, slower)',

    'anno.label'                => 'Annotations',
    'anno.scale_bar'            => 'Scale bar',
    'anno.north_arrow'          => 'North arrow',
    'anno.center_marker'        => 'Centre marker',
    'anno.marker_mode'          => 'Add markers by clicking',
    'anno.title_placeholder'    => 'Title on the image',
    'anno.subtitle_placeholder' => 'Subtitle',
    'anno.attribution_size'     => 'Attribution size {value}',

    'marker.label'              => 'Markers',
    'marker.color'              => 'Custom colour',
    'marker.size'               => 'Marker size {value}',
    'marker.hint'               => 'Shape, colour and size apply to the markers you add from now on and to the centre one. Existing markers stay as they are.',
    'marker.drop'               => 'Pin',
    'marker.star-pin'           => 'Pin with star',
    'marker.heart-pin'          => 'Pin with heart',
    'marker.home'               => 'Home',
    'marker.food'               => 'Restaurant',
    'marker.parking'            => 'Parking',
    'marker.classic'            => 'Classic',
    'marker.flag'               => 'Flag',
    'marker.dot'                => 'Dot',
    'marker.target'             => 'Target',
    'marker.star'               => 'Star',
    'marker.heart'              => 'Heart',

    'extra.label'               => 'Extras',
    'extra.world_file'          => 'Save georeferencing (world file + JSON)',
    'extra.permalink'           => 'Copy link to this view',
    'extra.clear_markers'       => 'Remove markers',

    'actions.generate'          => 'Generate image',
    'policy.tiles'              => "Tiles come from the selected providers' servers. Very large images need hundreds of tiles: rely on the cache and don't overdo it ({link}).",
    'policy.tiles_link'         => 'OSM tile policy',
    'policy.source'             => 'Source code',

    'zoom.in_title'             => 'More detail',
    'zoom.out_title'            => 'Less detail',
    'modal.close_title'         => 'Close',

    // ---------------------------------------------------------- map styles
    'group.map'                 => 'Map',
    'group.thematic'            => 'Thematic',
    'group.minimal'             => 'Minimal',
    'group.satellite'           => 'Satellite',
    'group.overlay'             => 'Overlays',

    // ------------------------------------------------------ server messages
    'step.prepare'              => 'Preparing',
    'step.tiles'                => 'Downloading tiles',
    'step.resize'               => 'Scaling to final size',
    'step.encode'               => 'Encoding {format}',
    'step.preview'              => 'Preview',
    'step.done'                 => 'Done',
    'step.error'                => 'Error',

    'error.bad_request'         => 'Invalid request.',
    'error.too_large'           => 'Image too large: {mp} megapixels to render (limit {max} MP). Reduce the size{hq} or raise max_megapixels in config.php.',
    'error.too_large_hq'        => ', turn off 2x quality (it quadruples the pixels),',
    'error.bad_filename'        => 'Invalid file name.',
    'error.file_not_found'      => 'File not found.',
    'error.geocode'             => 'Search unavailable (Nominatim returned {code}).',
    'error.job_missing'         => 'Missing job parameter.',
    'error.job_unknown'         => 'Unknown job.',

    'file.default_slug'         => 'map',

    // ------------------------------------------------------------- browser
    'js.preset.square'          => 'Square',
    'js.select.none'            => 'None',

    'js.hud.preview_pct'        => 'preview at <b>{pct}%</b> of actual size',
    'js.hud.preview_1to1'       => 'preview <b>1:1</b>',
    'js.hud.area'               => 'area',
    'js.hud.detail_warning'     => 'The saved image will be more detailed than shown.',

    'js.estimate.tiles'         => '<b>{n}</b> tiles to assemble',
    'js.estimate.size'          => 'estimated size <b>{size}</b>',
    'js.estimate.over'          => '{mp} MP to render: over the {max} MP limit.',
    'js.estimate.slow'          => '{mp} MP: the first export may take a few minutes.',
    'js.estimate.mp'            => '{mp} MP to render',

    'js.hint.scale'             => 'About {mpp} metres per pixel, up to zoom {max} for this style.',

    'js.progress.title'         => 'Generating',
    'js.progress.hq'            => ', 2x quality',
    'js.progress.preparing'     => 'Preparing...',
    'js.progress.close_hint'    => "You can close this window with the X: the export keeps running on the server and the preview reopens by itself when it's ready.",
    'js.progress.tiles'         => '{done}/{total} tiles ({cached} from cache{failed})',
    'js.progress.failed'        => ', {n} unavailable',
    'js.progress.mini'          => 'Generating {pct}% – click to view',

    'js.error.title'            => 'Error',
    'js.error.generate'         => 'The image could not be generated',

    'js.result.title'           => 'Image ready',
    'js.result.note'            => 'This preview is a scaled-down copy of the saved file, not a simulation.',
    'js.result.preview_alt'     => 'Preview',
    'js.result.size'            => 'Dimensions',
    'js.result.format'          => 'Format',
    'js.result.zoom'            => 'Zoom',
    'js.result.resolution'      => 'Resolution',
    'js.result.tiles'           => 'Tiles',
    'js.result.tiles_value'     => '{n} ({cached} from cache{failed})',
    'js.result.tiles_failed'    => ', {n} failed',
    'js.result.time'            => 'Time',
    'js.result.center'          => 'Centre',
    'js.result.style'           => 'Style',
    'js.result.download'        => 'Download {format}',
    'js.result.open_full'       => 'Open full size',
    'js.result.download_json'   => 'Download JSON metadata',

    'js.format.webp_unavailable' => 'GD was built without WebP support',
    'js.flash.copied'           => 'Copied',
    'js.flash.link_copied'      => 'Link copied',
];
