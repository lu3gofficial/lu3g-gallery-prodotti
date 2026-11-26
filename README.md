# LU3G Gallery Prodotti

Widget Elementor **Gallery Prodotti LU3G** (categoria **LU3G**) che mostra una gallery animata con le immagini di un campo **Gallery di JetEngine**: griglia, masonry, carosello o immagine principale con miniature. Funziona nei template single, nei Listing Grid di JetEngine (anche con load more e JetSmartFilters), nei popup e nell'anteprima live dell'editor.

Richiede **Elementor** (3.5 o successivo) e **JetEngine**: se ne manca uno compare un avviso in bacheca e il plugin non carica nulla.

## Struttura

```
lu3g-gallery-prodotti.php        header, costanti, updater, controllo dipendenze, avvio
includes/class-dependencies.php  Elementor + JetEngine presenti? altrimenti avviso
includes/class-fields.php        campi Gallery di JetEngine per la select del widget
includes/class-source.php        lettura del campo (contesti, formati, vuoto, ordine, limite)
includes/class-image.php         <img> di WordPress, formato della foto, didascalia
includes/class-plugin.php        categoria LU3G, registrazione di widget, CSS e JS
includes/widgets/class-gallery-widget.php   controlli e render()
includes/class-updater.php       generato da lu3gofficial/lu3g-updater (non modificarlo a mano)
assets/css/gallery.css · assets/js/gallery.js     layout, formati misti, animazioni
assets/css/lightbox.css · assets/js/lightbox.js   lightbox condivisa
```

## Sorgente
- **Campo**: select con i campi Gallery trovati in JetEngine (CPT, meta box, pagine opzioni) oppure nome scritto a mano (vince quello scritto; `pagina::campo` per una pagina opzioni).
- **Contesto**: post corrente (dentro un Listing Grid l'elemento del listing: post, termine, utente o voce CCT), un post per ID, una pagina opzioni.
- **Formati letti**: ID separati da virgola, URL separati da virgola (riportati all'allegato quando sono nella Libreria media, anche le misure ridotte `-300x200`), array `{id, url}`, serializzato, JSON, un solo elemento.
- **Campo vuoto**: nascondi il widget (sparisce anche il contenitore di Elementor), immagine in evidenza, segnaposto solo nell'editor.
- Numero massimo, ordine come nel backend o casuale, escludi la prima.

## Foto di formati diversi
Ogni foto riceve `is-landscape` / `is-portrait` / `is-square` e il rapporto in `--gp-r` (dal file originale; per gli URL esterni lo calcola il JS al caricamento). Opzione **Formati misti** per layout:

| Layout | Scelte |
|---|---|
| Griglia | Ritaglia alla stessa proporzione · Intere nello stesso riquadro · Verticali su due righe e orizzontali su due colonne (incastro automatico) |
| Masonry | Proporzione originale, ogni foto nella colonna più corta |
| Carosello | Stessa altezza e larghezza secondo la foto · Stessa proporzione (ritagliata o intera) |
| Principale + miniature | Riquadro fisso con foto intera (sfondo colore o la foto sfocata) · Riquadro che si adatta alla foto · Riquadro fisso ritagliato |

### Scheda prodotto "foto grande + miniature accanto"
Layout **Immagine principale + miniature**, Miniature **A destra** (o a sinistra), formati misti **Riquadro fisso, foto ritagliata** con la proporzione voluta (es. 4:5), poi Stile → Miniature: **Larghezza 20 %**, **Proporzione 3:4**; facoltative le **Frecce sulle miniature**. La colonna è alta quanto la foto grande e scorre da sola sulla miniatura attiva. Su mobile le miniature vanno sotto.

## Scelte tecniche
- **Carosello con lo Swiper di Elementor** (`elementorFrontend.utils.swiper`): è già nelle pagine Elementor, ha touch, loop, autoplay, slide per dispositivo e `slidesPerView: auto` per le slide di larghezza variabile. Classe `swiper` / `swiper-container` secondo la versione. Senza Swiper resta uno scorrimento a mano con snap.
- **Lightbox propria** (~5 KB): quella di Elementor dipende dall'impostazione del Kit, prende la didascalia solo dalle impostazioni globali e raggruppa male le foto caricate via AJAX. Sulle foto del widget la lightbox di Elementor è spenta (`data-elementor-open-lightbox="no"`).
- Animazioni solo `transform`/`opacity` con IntersectionObserver, dentro `prefers-reduced-motion: no-preference`. Eccezioni volute: il riquadro "che si adatta alla foto" anima l'altezza; il bianco e nero è un velo con `backdrop-filter` che sparisce in opacità.
- `render()` lato server, nessun `content_template()`; nessuna lettura delle impostazioni in `get_style_depends()` sul widget modello; nessun elemento con classe `elementor`.
- CSS e JS registrati e caricati solo dove c'è il widget; ogni widget ha la sua configurazione in `data-lu3g-gp`, più widget nella stessa pagina non interferiscono.

## Filtri
- `lu3g_gp_gallery_fields` — elenco dei campi Gallery della select.
- `lu3g_gp_raw_value` — valore grezzo del campo prima della lettura dei formati.

## Sviluppo
- Pacchetto: `sh bin/build.sh` → `dist/lu3g-gallery-prodotti.zip`.
- Release: aumenta `Version`, `LU3G_GP_VERSION`, `readme.txt`, sezione nel CHANGELOG, poi tag `vX.Y.Z` (o Actions → Release → Run workflow).
- Banco di prova (finto WordPress + JetEngine + Elementor con render, CSS e JS veri): `_strumenti/gallery-prova.php` + `_strumenti/gallery-prova-img.py`.
