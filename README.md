# OSM Map Exporter

**English** · [Italiano](README.it.md)

A web tool for exporting high-resolution OpenStreetMap images (up to 8K and beyond)
as PNG, JPEG or WebP. Drag the map to frame the area, choose the image size, and
generate. The on-screen preview shows exactly what will be saved, even when the
image is far larger than your monitor.

Built on top of [DantSu/php-osm-static-api](https://github.com/DantSu/php-osm-static-api),
which assembles the final image from map tiles.

![Main interface: Venice framed for a Full HD export, with title, north arrow, scale bar and marker](docs/screenshots/01-interface.jpg)

> The interface is available in **English and Italian**: use the EN / IT switch at the
> top of the panel. On the first visit it follows your browser's language. The
> screenshots below show the Italian interface.

## Features

- **English and Italian interface**, with a language switch that keeps your current view
- **True-to-output framing preview**, even for images much larger than the screen
- **Live annotation preview**: scale bar, north arrow, title, markers and attribution,
  drawn with the same font and proportions as the final render
- **PNG, JPEG and WebP**, with adjustable quality and a size estimate
- **2x quality** for print and high-density displays
- **10 map styles** (13 with a CARTO key) plus 2 overlays with adjustable opacity
- **Markers** in 12 shapes, any colour and size, at the centre or placed by clicking
- **Background effect**: adjustable blur and a dark version, to use a map as a page background
- **Place search** via Nominatim; paste coordinates or OpenStreetMap / Google Maps links
- **Presets** from HD to 8K and A4/A3 at 300 dpi, custom sizes, aspect-ratio lock
- **Georeferencing**: world file (`.pgw`/`.jgw`) and JSON metadata for QGIS
- **Permalinks**: the URL always holds the current framing and reopens it exactly
- **Tile cache** and a megapixel cap, to be gentle on public tile servers

---

## Screenshots

### Exporting larger than the screen

Asking for a **4K** image on a Full HD display: the map zooms out until the whole
export area fits, and the box in the top-left corner shows what fraction of the real
size you are looking at. The bright frame is exactly the area that ends up in the
file.

![The same area of Venice set to 4K: the map zooms out to show the full frame](docs/screenshots/02-4k-preview.jpg)

### Map styles and overlays

Esri satellite imagery with the labels-and-borders overlay on top, exported as JPEG.

![Rome's Colosseum on satellite imagery with a labels overlay](docs/screenshots/03-satellite.jpg)

### Print sizes and annotations

OpenTopoMap at A4, 300 dpi. The annotation options on the left update the preview
immediately.

![Tre Cime di Lavaredo on OpenTopoMap with the A4 300 dpi preset and annotation options](docs/screenshots/04-topographic-a4.jpg)

### Generating

Progress is streamed live while tiles are downloaded; once done, the preview shown
is the saved file itself, scaled down.

<table>
  <tr>
    <td><img src="docs/screenshots/05-progress.jpg" alt="Generation in progress with tile counter"></td>
    <td><img src="docs/screenshots/06-result.jpg" alt="Result panel with preview and metadata"></td>
  </tr>
</table>

### Example output

A real 3840×2160 export of Florence, scaled down for this page, and a crop of the
same file at 1:1 scale:

![Florence exported at 4K, scaled down](docs/screenshots/example-florence-4k.jpg)

![1:1 crop from the centre of the 4K Florence image](docs/screenshots/example-florence-detail.jpg)

---

## Requirements

- PHP 8.0 or newer with the **gd** (with WebP and FreeType support), **curl**,
  **mbstring** and **openssl** extensions
- [Composer](https://getcomposer.org/), only if you install from source
- A CA certificate bundle known to cURL (`curl.cainfo` in `php.ini`); without it every
  tile download fails with *unable to get local issuer certificate*

Check your environment:

```bash
php -r "var_dump(gd_info());"
```

`WebP Support` and `FreeType Support` must be `true`. Without WebP the format is
simply hidden in the interface.

<details>
<summary>Installing PHP on Windows without XAMPP</summary>

1. Download the *VS16/VS17 x64 Thread Safe* zip from <https://windows.php.net/download/>
   and extract it, for example to `C:\php`.
2. Copy `php.ini-development` to `php.ini` and set:

   ```ini
   extension_dir = "C:\php\ext"
   extension=curl
   extension=gd
   extension=mbstring
   extension=openssl
   extension=fileinfo
   memory_limit = 1G
   curl.cainfo = "C:\php\extras\ssl\cacert.pem"
   openssl.cafile = "C:\php\extras\ssl\cacert.pem"
   ```

3. Download the CA bundle from <https://curl.se/ca/cacert.pem> to that path.

</details>

## Installation

### On a website, without Composer

1. Download `osm-map-exporter-x.y.z.zip` from the
   [releases page](https://github.com/fribbynetwork/osm-map-exporter/releases/latest)
   (not *Source code*, which does not include the libraries).
2. Unzip it and upload the `osm-map-exporter` folder to your site, for example via FTP.
3. Open `https://your-site.example/osm-map-exporter/`.

No database is needed. PHP must be able to write to the app folder, where it creates
`cache` and `output`. If something is missing, the page says what.

- **Memory**: with a 128 MB `memory_limit`, 4K images worked in our tests and 8K did not.
- **Access**: the app has no login and no per-visitor limits. On a public site, protect
  the folder with a password and set your contact in `user_agent`.
- **nginx** ignores the bundled `.htaccess`: use `public/` as the document root, so that
  the other folders cannot be reached.

### From source

```bash
git clone https://github.com/fribbynetwork/osm-map-exporter.git
```

```bash
cd osm-map-exporter
```

```bash
composer install
```

## Running

Windows:

```bash
start.bat
```

Linux and macOS:

```bash
./start.sh
```

Then open <http://localhost:8080>. If `php` is not on your `PATH`, point the
`PHP_BIN` environment variable at it (for example `set PHP_BIN=C:\php\php.exe`).

To run it under Apache or nginx, use the `public/` folder as the document root.

## Configuration

Defaults live in `config.php`. Personal settings go in `config.local.php`, which is
ignored by git; start from the example:

```bash
cp config.local.example.php config.local.php
```

| Key | Purpose |
|---|---|
| `user_agent` | Identifies the app to tile servers; add a contact if you host it publicly |
| `provider_keys.carto` | CARTO API key, enables the Positron, Dark Matter and Voyager styles |
| `max_megapixels` | Cap on rendered pixels (default 40 MP, i.e. 8K) |
| `font_path` | `.ttf` font used for text drawn on the images |
| `ca_bundle` | CA bundle for cURL, if `php.ini` does not define one |

---

## How the preview works

The tricky part is exporting an image larger than the browser window, so the app
keeps two zoom levels apart:

- **export zoom**: the level of detail of the saved image, set with the slider or
  the mouse wheel;
- **preview zoom**: the level the map is displayed at, computed so the export frame
  fits entirely on screen.

Comparing the on-screen frame with the bounding box of the generated image, the
measured difference is about 1 m in latitude and 10 m in longitude over an 8.6 km
wide area, due to rounding to whole pixels.

Annotations are drawn inside the frame using the same formulas as
`src/ExportMap.php` and the same font as the render; their sizes match the output
within a few percent. When the preview is zoomed out, map labels come from a lower
zoom level, so the app warns that the saved image will be more detailed.

## 2x quality

Renders the same area with twice the pixels, then scales it down for crisp lines and
text. The method is picked automatically:

| Method | When | Cost |
|---|---|---|
| Native HiDPI tiles (`@2x`) | styles that offer them (CARTO, with a key) | same as a normal render |
| Supersampling (zoom+1 on a double canvas) | all other styles | 4× the tiles |

## Map styles

OpenStreetMap Standard, OpenStreetMap Germany, Humanitarian OSM, CyclOSM,
OpenTopoMap, Esri World Street Map, Esri Light Gray and Dark Gray (up to zoom 16),
Esri World Imagery and Esri World Topo, plus two overlays: Esri labels and borders,
and OPNVKarte public transport.

Blur and the dark version only affect the map itself: markers, annotations and the
attribution stay sharp. Blur scales with the image width, so the same value looks
the same at any size.

CARTO styles only appear once an API key is configured; without one their CDN
serves tiles stamped *API KEY REQUIRED*. To check that tile servers respond:

```bash
php bin/check-providers.php
```

## Using tile servers responsibly

A 4K image needs about 150 tiles, 8K over 600, and supersampling quadruples that.
OpenStreetMap's tile servers run on donated resources and their
[Tile Usage Policy](https://operations.osmfoundation.org/policies/tiles/) forbids
bulk downloading. The app therefore:

- **caches** every tile for 30 days, so re-exporting the same area never hits the network;
- sends an **identifying User-Agent**;
- **throttles** downloads and retries on transient errors;
- rejects requests above the **megapixel cap** with a clear message.

For heavy use, run your own tile server or use a paid provider.

---

## Project layout

```
config.php                 defaults
config.local.example.php   template for personal settings
bootstrap.php              autoload and shared configuration
src/
  Providers.php            tile server catalogue
  CachedTileLayer.php      disk cache, User-Agent, throttling, @2x tiles
  ExportMap.php            scaled attribution, scale bar, north arrow, title, markers
  ExportRequest.php        validation and render strategy
  Exporter.php             PNG/JPEG/WebP encoding, preview, world file
  JobProgress.php          progress state
public/                    document root
  index.php                user interface
  render.php               generation, with progress streamed as NDJSON
  progress.php             job status, for multi-process servers
  geocode.php              Nominatim proxy with cache and throttling
  download.php             serves generated files
  font.php                 serves the render font to the browser preview
resources/fonts/
  NotoSans-Regular.ttf     font for text on images (SIL OFL 1.1)
  OFL.txt                  font licence
bin/
  test-render.php          command-line test render
  test-formats.php         compares formats and 2x strategies
  check-providers.php      checks the tile servers
docs/screenshots/          images used in this README
```

`cache/` and `output/` are created on first run; generated files are deleted after
7 days.

## Known limitations

- Public tile servers can be slow or fail: missing tiles leave a transparent area
  (white in JPEG) and are reported in the summary.
- Rendering is sequential: a first-time 8K export takes minutes.
- Above 40 MP you need to raise `max_megapixels` and, almost certainly, `memory_limit`.

---

## License

OSM Map Exporter is free software, released under the
**GNU General Public License v3.0 or later** (`GPL-3.0-or-later`); see [`LICENSE`](LICENSE).

The libraries it uses have their own GPLv3-compatible licences, listed with their full
texts in [`THIRD-PARTY-NOTICES.md`](THIRD-PARTY-NOTICES.md). The bundled Noto Sans font
in `resources/fonts/` remains under the SIL Open Font License 1.1. Generated images
contain OpenStreetMap data (ODbL) and third-party tiles subject to their own terms:
keep the attribution printed on the image.
