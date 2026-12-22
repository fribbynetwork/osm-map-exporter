# OSM Map Exporter

[English](README.md) · **Italiano**

Uno strumento web per esportare immagini di OpenStreetMap ad alta risoluzione — fino
a 8K e oltre — in PNG, JPEG o WebP. Trascini la mappa per inquadrare la zona, scegli
la dimensione dell'immagine e generi. L'anteprima mostra esattamente cio' che verra'
salvato, anche quando l'immagine e' molto piu' grande del tuo schermo.

Costruito sopra [DantSu/php-osm-static-api](https://github.com/DantSu/php-osm-static-api),
che compone l'immagine finale a partire dalle tile della mappa.

![Interfaccia principale: Venezia inquadrata per un export Full HD, con titolo, freccia del nord, barra di scala e marker](docs/screenshots/01-interface.jpg)

## Cosa fa

- **Interfaccia in italiano e in inglese**, con un selettore di lingua che mantiene
  l'inquadratura corrente; alla prima visita segue la lingua del browser
- **Anteprima fedele dell'inquadratura**, anche per immagini molto piu' grandi dello schermo
- **Anteprima delle annotazioni** — barra di scala, freccia del nord, titolo, marker e
  attribution — con lo stesso font e le stesse proporzioni del risultato
- **PNG, JPEG e WebP**, con qualita' regolabile e stima del peso
- **Qualita 2x** per la stampa e gli schermi ad alta densita'
- **10 stili di mappa** (13 con una chiave CARTO) e 2 livelli sovrapponibili con opacita' regolabile
- **Marker** in 12 forme, di qualunque colore e dimensione, al centro o piazzati a click
- **Effetto sfondo**: sfocatura regolabile e versione scura, per usare la mappa come sfondo di una pagina
- **Ricerca dei luoghi** con Nominatim; si possono incollare coordinate e link di
  OpenStreetMap o Google Maps
- **Preset** da HD a 8K e A4/A3 a 300 dpi, misure libere, blocco delle proporzioni
- **Georeferenziazione**: world file (`.pgw`/`.jgw`) e metadati JSON per QGIS
- **Permalink**: l'indirizzo contiene sempre l'inquadratura e la riapre identica
- **Cache delle tile** e limite ai megapixel, per non sovraccaricare i tile server pubblici

---

## Come si usa

### Esportare piu' grande dello schermo

Chiedendo un'immagine **4K** su un monitor Full HD, la mappa si allontana finche'
l'intera area da esportare non entra nello schermo, e il riquadro in alto a sinistra
indica a che frazione della dimensione reale la stai guardando. La cornice chiara e'
esattamente l'area che finira' nel file.

![La stessa zona di Venezia impostata in 4K: la mappa si allontana per mostrare tutto il riquadro](docs/screenshots/02-4k-preview.jpg)

### Stili e livelli sovrapposti

Immagini satellitari Esri con sopra il livello di etichette e confini, esportate in JPEG.

![Il Colosseo su immagini satellitari con le etichette sovrapposte](docs/screenshots/03-satellite.jpg)

### Formati di stampa e annotazioni

OpenTopoMap in formato A4 a 300 dpi. Le opzioni delle annotazioni sulla sinistra
aggiornano subito l'anteprima.

![Tre Cime di Lavaredo su OpenTopoMap con il preset A4 300 dpi e le opzioni delle annotazioni](docs/screenshots/04-topographic-a4.jpg)

### Generazione

L'avanzamento si aggiorna in tempo reale mentre vengono scaricate le tile; alla fine
l'anteprima mostrata e' il file salvato, ridotto. Il pannello si chiude solo con la X,
e anche chiudendolo la generazione prosegue.

<table>
  <tr>
    <td><img src="docs/screenshots/05-progress.jpg" alt="Generazione in corso con il conteggio delle tile"></td>
    <td><img src="docs/screenshots/06-result.jpg" alt="Pannello del risultato con anteprima e metadati"></td>
  </tr>
</table>

### Un risultato reale

Un export di Firenze a 3840×2160, ridotto per questa pagina, e un ritaglio dello stesso
file a scala 1:1:

![Firenze esportata in 4K, ridotta](docs/screenshots/example-florence-4k.jpg)

![Ritaglio 1:1 dal centro dell'immagine 4K di Firenze](docs/screenshots/example-florence-detail.jpg)

---

## Requisiti

- PHP 8.0 o superiore con le estensioni **gd** (con supporto WebP e FreeType),
  **curl**, **mbstring** e **openssl**
- [Composer](https://getcomposer.org/), solo se installi dai sorgenti
- Un bundle di certificati CA noto a cURL (`curl.cainfo` in `php.ini`): senza, ogni
  download di tile fallisce con *unable to get local issuer certificate*

Per verificare l'ambiente:

```bash
php -r "var_dump(gd_info());"
```

`WebP Support` e `FreeType Support` devono risultare `true`. Senza WebP il formato
viene semplicemente nascosto dall'interfaccia.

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

### Su un sito, senza Composer

1. Scarica `osm-map-exporter-x.y.z.zip` dalla
   [pagina delle release](https://github.com/fribbynetwork/osm-map-exporter/releases/latest)
   (non *Source code*, che non contiene le librerie).
2. Estrailo e carica la cartella `osm-map-exporter` sul tuo sito, ad esempio via FTP.
3. Apri `https://tuo-sito.example/osm-map-exporter/`.

Non serve un database. PHP deve poter scrivere nella cartella dell'app, dove crea
`cache` e `output`. Se manca qualcosa, la pagina dice che cosa.

- **Memoria**: con `memory_limit` a 128 MB nelle nostre prove il 4K riesce, l'8K no.
- **Accesso**: l'app non ha login ne' limiti per visitatore. Su un sito pubblico proteggi
  la cartella con una password e metti un tuo contatto in `user_agent`.
- **nginx** ignora il file `.htaccess` incluso: usa `public/` come document root, cosi'
  le altre cartelle non sono raggiungibili.

### Dai sorgenti

```bash
git clone https://github.com/fribbynetwork/osm-map-exporter.git
```

```bash
cd osm-map-exporter
```

```bash
composer install
```

## Avvio

Su Windows:

```bash
start.bat
```

Su Linux e macOS:

```bash
./start.sh
```

Poi apri <http://localhost:8080>. Se `php` non e' nel `PATH`, indica il percorso con la
variabile `PHP_BIN` (ad esempio `set PHP_BIN=C:\php\php.exe`).

Per installarlo su Apache o nginx, usa la cartella `public/` come document root.

## Configurazione

I valori predefiniti stanno in `config.php`. Le impostazioni personali vanno in
`config.local.php`, escluso da git, che si crea a partire dall'esempio:

```bash
cp config.local.example.php config.local.php
```

| Chiave | A cosa serve |
|---|---|
| `user_agent` | Identifica l'app verso i tile server; se la pubblichi, aggiungi un contatto |
| `provider_keys.carto` | Chiave API CARTO, abilita gli stili Positron, Dark Matter e Voyager |
| `max_megapixels` | Limite ai pixel renderizzati (default 40 MP, cioe' l'8K) |
| `font_path` | Font `.ttf` usato per il testo sulle immagini |
| `ca_bundle` | Bundle CA per cURL, se `php.ini` non lo definisce |

---

## Come funziona l'anteprima

Il punto delicato e' esportare un'immagine piu' grande della finestra del browser.
Per questo l'app tiene distinti due livelli di zoom:

- **zoom di export**: il livello di dettaglio dell'immagine salvata, scelto con lo
  slider o con la rotellina;
- **zoom di anteprima**: quello a cui viene mostrata la mappa, calcolato perche' il
  riquadro di export entri per intero nello schermo.

Confrontando il riquadro sullo schermo con il bounding box dell'immagine generata, lo
scarto misurato e' di circa 1 metro in latitudine e 10 in longitudine su un'area larga
8,6 km, dovuto agli arrotondamenti al pixel.

Le annotazioni vengono disegnate nel riquadro con le stesse formule di
`src/ExportMap.php` e con lo stesso font del render; le misure combaciano con il
risultato entro pochi punti percentuali. Quando l'anteprima e' ridotta, le etichette
della mappa sono quelle di un livello di zoom inferiore, e l'app avvisa che l'immagine
salvata sara' piu' dettagliata.

## Qualita 2x

Renderizza la stessa area con il doppio dei pixel e poi la riduce, per linee e testo
nitidi. Il metodo viene scelto in automatico:

| Metodo | Quando | Costo |
|---|---|---|
| Tile HiDPI native (`@2x`) | stili che le offrono (CARTO, con chiave) | come un render normale |
| Supersampling (zoom+1 su tela doppia) | tutti gli altri | 4 volte le tile |

## Stili disponibili

OpenStreetMap Standard, OpenStreetMap Germania, Humanitarian OSM, CyclOSM,
OpenTopoMap, Esri World Street Map, Esri grigio chiaro e grigio scuro (fino allo
zoom 16), Esri World Imagery ed Esri World Topo, piu' due livelli sovrapponibili:
etichette e confini Esri, trasporto pubblico OPNVKarte.

Sfocatura e versione scura agiscono solo sulla mappa: marker, annotazioni e
attribution restano nitidi. La sfocatura e' proporzionata alla larghezza, quindi lo
stesso valore ha lo stesso aspetto a qualunque dimensione.

Gli stili CARTO compaiono solo con una chiave API configurata: senza, il loro CDN
restituisce tile marchiate *API KEY REQUIRED*. Per verificare che i tile server
rispondano:

```bash
php bin/check-providers.php
```

## Uso responsabile dei tile server

Un 4K richiede circa 150 tile, un 8K oltre 600, e il supersampling le quadruplica. I
tile server di OpenStreetMap funzionano con risorse donate e la loro
[Tile Usage Policy](https://operations.osmfoundation.org/policies/tiles/) vieta il
download massivo. Per questo l'app:

- mette in **cache** ogni tile per 30 giorni: riesportare la stessa area non tocca la rete;
- invia uno **User-Agent identificativo**;
- **rallenta** i download e riprova sugli errori temporanei;
- rifiuta con un messaggio chiaro le richieste oltre il **limite di megapixel**.

Per un uso intensivo conviene un tile server proprio o un servizio a pagamento.

---

## Struttura del progetto

```
config.php                 valori predefiniti
config.local.example.php   modello per le impostazioni personali
bootstrap.php              autoload e configurazione condivisa
src/
  Providers.php            catalogo dei tile server
  CachedTileLayer.php      cache su disco, User-Agent, throttling, tile @2x
  ExportMap.php            attribution proporzionata, scala, nord, titolo, marker
  ExportRequest.php        validazione e strategia di render
  Exporter.php             codifica PNG/JPEG/WebP, anteprima, world file
  JobProgress.php          stato di avanzamento
public/                    document root
  index.php                interfaccia
  render.php               generazione, con avanzamento in streaming NDJSON
  progress.php             stato del job, per server multi-processo
  geocode.php              proxy Nominatim con cache e throttling
  download.php             consegna dei file generati
  font.php                 consegna del font del render all'anteprima nel browser
resources/fonts/
  NotoSans-Regular.ttf     font del testo sulle immagini (SIL OFL 1.1)
  OFL.txt                  licenza del font
bin/
  test-render.php          render di prova da riga di comando
  test-formats.php         confronto fra formati e strategie 2x
  check-providers.php      verifica dei tile server
docs/screenshots/          immagini usate in questo README
```

`cache/` e `output/` vengono create al primo avvio; i file generati si cancellano dopo
7 giorni.

## Limiti noti

- I tile server pubblici possono essere lenti o fallire: le tile mancanti lasciano
  un'area trasparente (bianca nel JPEG) e vengono segnalate nel riepilogo.
- Il rendering e' sequenziale: un 8K alla prima generazione richiede alcuni minuti.
- Oltre i 40 MP va alzato `max_megapixels` e, quasi certamente, anche `memory_limit`.

---

## Licenza

OSM Map Exporter e' software libero, distribuito con licenza
**GNU General Public License v3.0 o successive** (`GPL-3.0-or-later`): vedi [`LICENSE`](LICENSE).

Le librerie usate hanno licenze proprie compatibili con la GPLv3, elencate con i testi
completi in [`THIRD-PARTY-NOTICES.md`](THIRD-PARTY-NOTICES.md). Il font Noto Sans incluso
in `resources/fonts/` resta sotto SIL Open Font License 1.1. Le immagini generate
contengono dati OpenStreetMap (ODbL) e tile di terzi soggette alle rispettive
condizioni: l'attribution stampata sull'immagine va mantenuta.
