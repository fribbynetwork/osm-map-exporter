# Componenti di terze parti

OSM Map Exporter e' distribuito con licenza GPL-3.0-or-later (vedi `LICENSE`).
Usa i componenti elencati qui sotto, ciascuno con la propria licenza. Le licenze
MIT e BSD sono compatibili con la GPLv3.

## Librerie PHP (installate con Composer, non incluse nel repository)

Lo ZIP delle release le contiene, senza esempi e senza i font che portano con se'.

### dantsu/php-osm-static-api

https://github.com/DantSu/php-osm-static-api — Composizione dell'immagine a partire dalle tile. Le classi `ExportMap` e
`CachedTileLayer` estendono le sue classi e ne adattano alcuni metodi.

```text
MIT License

Copyright (c) 2021 Franck ALARY

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
```

### dantsu/php-image-editor

https://github.com/DantSu/php-image-editor — Manipolazione delle immagini con GD.

```text
MIT License

Copyright (c) 2021 Franck ALARY

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
```

## Font

### Noto Sans

`resources/fonts/NotoSans-Regular.ttf` — https://notofonts.github.io/ —
usato per il testo stampato sulle immagini e per la sua anteprima nel browser.
Distribuito con licenza SIL Open Font License 1.1, il cui testo completo e' in
`resources/fonts/OFL.txt`. La OFL consente di includere il font in software
distribuito con altre licenze; il font in se' resta sotto OFL.

La libreria `dantsu/php-osm-static-api` include un proprio font
(`src/resources/font.ttf`, *Louis George Cafe*), i cui metadati non riportano
una licenza aperta: questo progetto non lo usa e non lo ridistribuisce.

## Librerie JavaScript (caricate da CDN, non incluse nel repository)

### Leaflet 1.9.4

https://leafletjs.com/ — Copyright (c) 2010-2023, Volodymyr Agafonkin;
Copyright (c) 2010-2011, CloudMade. Licenza BSD 2-Clause:
https://github.com/Leaflet/Leaflet/blob/main/LICENSE

## Dati e servizi esterni

Questi non sono componenti software ma servizi che l'applicazione interroga;
hanno condizioni d'uso proprie, che valgono anche per le immagini generate.

- **Dati OpenStreetMap** — (c) OpenStreetMap contributors, licenza
  [ODbL](https://www.openstreetmap.org/copyright). L'attribution va mantenuta
  sulle immagini.
- **Tile server di OpenStreetMap** — [Tile Usage Policy](https://operations.osmfoundation.org/policies/tiles/).
- **Nominatim** — [Usage Policy](https://operations.osmfoundation.org/policies/nominatim/).
- **Humanitarian OSM, CyclOSM, OpenTopoMap, OPNVKarte** — stili con licenze e
  condizioni proprie, indicate nell'attribution di ciascuno.
- **Esri World Imagery / World Topo / Reference** — soggetti ai
  [termini di Esri](https://www.esri.com/en-us/legal/terms/full-master-agreement).
- **CARTO** — richiede una chiave API e ne segue i termini.
