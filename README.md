# OSM Map Exporter

Interfaccia web per esportare mappe OpenStreetMap ad alta risoluzione — fino a 8K
e oltre — in PNG, JPEG o WebP. Si sceglie l'inquadratura trascinando la mappa, si
imposta la dimensione dell'immagine e si genera, con un'anteprima fedele di cio'
che verra' salvato.

Costruita sopra [DantSu/php-osm-static-api](https://github.com/DantSu/php-osm-static-api),
che compone l'immagine finale a partire dalle tile dei tile server.

## Funzionalita

- **Anteprima dell'inquadratura reale**, anche per immagini molto piu' grandi
  dello schermo: chiedendo un 4K su un monitor Full HD la mappa si riduce finche'
  l'intera area da salvare non e' visibile
- **Anteprima delle annotazioni** — barra di scala, freccia del nord, titolo,
  marker e attribution — con lo stesso font e le stesse proporzioni del render
- **PNG, JPEG e WebP**, con qualita' regolabile e stima del peso
- **Qualita 2x** per stampa e schermi ad alta densita'
- **9 stili di mappa** e 2 livelli sovrapponibili con opacita' regolabile
- **Ricerca dei luoghi** con Nominatim, coordinate e link OSM/Google Maps incollabili
- **Preset** da HD a 8K e A4/A3 a 300 dpi, misure libere, blocco delle proporzioni
- **Georeferenziazione**: world file (`.pgw`/`.jgw`) e JSON per QGIS
- **Permalink**: l'indirizzo contiene l'inquadratura e la riapre identica
- **Cache delle tile** su disco e limite ai megapixel, per un uso rispettoso dei
  tile server

---

## Requisiti

- PHP 8.0 o superiore con le estensioni **gd** (con supporto WebP e FreeType),
  **curl**, **mbstring**, **openssl**
- [Composer](https://getcomposer.org/)
- Un bundle di certificati CA noto a cURL (`curl.cainfo` in `php.ini`): senza, ogni
  download di tile fallisce con *unable to get local issuer certificate*

Verifica dell'ambiente:

```bash
php -r "var_dump(gd_info());"
```

`WebP Support` e `FreeType Support` devono risultare `true`. Senza WebP il formato
viene nascosto dall'interfaccia.

<details>
<summary>Installare PHP su Windows senza XAMPP</summary>

1. Scarica lo zip *VS16/VS17 x64 Thread Safe* da <https://windows.php.net/download/>
   ed estrailo, ad esempio in `C:\php`.
2. Copia `php.ini-development` in `php.ini` e imposta:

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

3. Scarica il bundle CA da <https://curl.se/ca/cacert.pem> nel percorso indicato.

</details>

## Installazione

```bash
git clone https://github.com/fribbynetwork/osm-map-exporter.git
cd osm-map-exporter
composer install
```

## Avvio

Windows:

```bash
start.bat
```

Linux e macOS:

```bash
./start.sh
```

Poi apri <http://localhost:8080>. Se `php` non e' nel `PATH`, indica il percorso con
la variabile `PHP_BIN` (ad esempio `set PHP_BIN=C:\php\php.exe`).

Per un'installazione su Apache o nginx, la document root e' la cartella `public/`.

## Configurazione

I valori predefiniti stanno in `config.php`. Le impostazioni personali vanno in
un file `config.local.php`, escluso da git, che si crea a partire dall'esempio:

```bash
cp config.local.example.php config.local.php
```

Le voci principali:

| Chiave | A cosa serve |
|---|---|
| `user_agent` | Identifica l'app verso i tile server; se la pubblichi, mettici un contatto |
| `provider_keys.carto` | Chiave CARTO per abilitare Positron, Dark Matter e Voyager |
| `max_megapixels` | Limite ai pixel renderizzati (default 40 MP, l'8K) |
| `font_path` | Font `.ttf` usato per il testo sulle immagini |
| `ca_bundle` | Bundle CA per cURL, se `php.ini` non lo definisce |

---

## Come funziona l'anteprima

Il punto delicato e' esportare un'immagine piu' grande della finestra del browser.
L'app tiene distinti due livelli di zoom:

- **zoom di export** — il livello di dettaglio dell'immagine salvata, scelto con lo
  slider o con la rotellina;
- **zoom di anteprima** — quello a cui la mappa viene mostrata, calcolato perche' il
  riquadro di export entri per intero nello schermo.

Il riquadro chiaro corrisponde ai pixel che finiranno nel file, e l'indicatore in
alto dice a che percentuale del reale lo si sta guardando. Confrontando il riquadro
con il bounding box dell'immagine prodotta lo scarto misurato e' di circa 1 metro in
latitudine e 10 in longitudine su un'area di 8,6 km, dovuto agli arrotondamenti al
pixel.

Le annotazioni vengono disegnate nel riquadro con le stesse formule di
`src/ExportMap.php` e con lo stesso font del render; le misure combaciano con il
risultato entro pochi punti percentuali. Poiche' a zoom ridotto le etichette della
mappa sono quelle di un livello inferiore, l'app avvisa che il dettaglio reale sara'
maggiore. L'anteprima mostrata a fine generazione e' il file salvato, ridotto.

## Qualita 2x

Produce la stessa area con il doppio dei pixel e poi la riduce, per linee e testo
nitidi. La strada viene scelta in automatico:

| Strada | Quando | Costo |
|---|---|---|
| Tile HiDPI native (`@2x`) | stili che le offrono (CARTO, con chiave) | come un render normale |
| Supersampling (zoom+1 su tela doppia) | tutti gli altri | 4 volte le tile |

## Stili disponibili

OSM Standard, OSM Germania, Humanitarian OSM, CyclOSM, OpenTopoMap, Esri World
Imagery, Esri World Topo, piu' due livelli sovrapponibili: etichette e confini Esri,
trasporto pubblico OPNVKarte.

Gli stili CARTO compaiono solo con una chiave API configurata: senza, il loro CDN
restituisce tile marchiate *API KEY REQUIRED*. Per verificare che i tile server
rispondano:

```bash
php bin/check-providers.php
```

## Uso responsabile dei tile server

Un 4K richiede circa 150 tile, un 8K oltre 600, e il supersampling le quadruplica.
I tile server di OpenStreetMap funzionano con risorse donate e la loro
[Tile Usage Policy](https://operations.osmfoundation.org/policies/tiles/) vieta il
download massivo. Per questo l'app:

- mette in **cache** ogni tile per 30 giorni: rigenerare la stessa area non tocca la rete;
- invia uno **User-Agent identificativo**;
- **rallenta** i download e riprova sugli errori temporanei;
- rifiuta con un messaggio chiaro le richieste oltre il **limite di megapixel**.

Per volumi importanti usa un tile server tuo o un servizio in abbonamento.

---

## Struttura

```
config.php                 valori predefiniti
config.local.example.php   modello per le impostazioni personali
bootstrap.php              autoload e configurazione condivisa
src/
  Providers.php            catalogo dei tile server
  CachedTileLayer.php      cache su disco, User-Agent, throttle, tile @2x
  ExportMap.php            attribution proporzionata, scala, nord, titolo, marker
  ExportRequest.php        validazione e scelta della strategia di render
  Exporter.php             codifica PNG/JPEG/WebP, anteprima, world file
  JobProgress.php          stato di avanzamento
public/                    document root
  index.php                interfaccia
  render.php               generazione, con avanzamento in streaming NDJSON
  progress.php             stato del job, per server multi-processo
  geocode.php              proxy Nominatim con cache e throttle
  download.php             consegna dei file generati
  font.php                 consegna del font al browser per l'anteprima
resources/fonts/
  NotoSans-Regular.ttf     font del testo sulle immagini (SIL OFL 1.1)
  OFL.txt                  licenza del font
bin/
  test-render.php          render di prova da riga di comando
  test-formats.php         confronto fra formati e strategie 2x
  check-providers.php      verifica dei tile server
```

`cache/` e `output/` vengono create al primo avvio; i file generati si cancellano
dopo 7 giorni.

**Avanzamento.** Il server integrato di PHP su Windows serve una richiesta alla
volta, quindi un endpoint di polling resterebbe in coda dietro al render:
`render.php` trasmette l'avanzamento sulla stessa risposta, riga per riga.
Chiudendo il pannello la generazione prosegue sul server, e un indicatore in basso
permette di riaprirlo.

## Limiti noti

- I tile server pubblici possono rallentare o fallire: le tile non recuperate
  lasciano un'area trasparente (bianca nel JPEG) e vengono segnalate nel riepilogo.
- Il rendering e' sequenziale: un 8K alla prima generazione richiede minuti.
- Oltre i 40 MP va alzato `max_megapixels` e, quasi certamente, `memory_limit`.

---

## Licenza

OSM Map Exporter e' software libero, distribuito con licenza
**GNU General Public License v3.0 o successive** (`GPL-3.0-or-later`): vedi
[`LICENSE`](LICENSE).

Le librerie usate hanno licenze proprie, compatibili con la GPLv3, e sono elencate
con i relativi testi in [`THIRD-PARTY-NOTICES.md`](THIRD-PARTY-NOTICES.md). Il font
Noto Sans incluso in `resources/fonts/` resta sotto SIL Open Font License 1.1.
Le immagini generate contengono dati OpenStreetMap (ODbL) e tile di terzi soggette
alle rispettive condizioni: l'attribution stampata sull'immagine va mantenuta.
