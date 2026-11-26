# Changelog

## 1.0.2
- In Elementor il widget si chiama "Gallery Prodotti LU3G" (prima "Gallery Prodotti"). I widget già inseriti restano dove sono: cambia solo il nome mostrato.

## 1.0.1
- Corretto: su mobile, dentro i contenitori Elementor in colonna con "a capo", il widget veniva misurato più basso della gallery e le foto finivano sopra gli elementi sotto (visto su nozzedafavolamilano.it). Causa: `container-type: inline-size` sul contenitore; tolto, le righe della griglia "due righe / due colonne" ora le calcola il JS.
- Immagine principale + miniature, riquadro fisso con foto intera: lo spazio ai lati di una foto 9:16 è di serie la foto stessa sfocata (prima: colore di sfondo), più piena. Il colore resta tra le opzioni.

## 1.0.0
- Prima versione: widget Elementor "Gallery Prodotti" (categoria LU3G) con le immagini di un campo Gallery di JetEngine.
- Sorgente: select con i campi Gallery di JetEngine (CPT, meta box, pagine opzioni) o nome scritto a mano; post corrente (anche nei Listing Grid), post per ID o pagina opzioni. Legge tutti i formati del campo (ID, URL, array id/url, serializzato, JSON). Campo vuoto: nascondi, immagine in evidenza o segnaposto nell'editor. Numero massimo, ordine casuale, escludi la prima.
- Layout: griglia, masonry, carosello (Swiper di Elementor), immagine principale + miniature (sotto, a sinistra, a destra; colonna in % e miniature 3:4 per la scheda prodotto classica, frecce anche sulle miniature).
- Foto di formati diversi (16:9, 9:16, 1:1…): per ogni layout l'opzione "Formati misti" (ritaglio uniforme, foto intere, verticali su due righe, larghezza variabile nel carosello, riquadro fisso o adattivo con sfondo sfocato).
- Animazioni d'entrata allo scroll a cascata (dissolvenza, dal basso, zoom), hover (zoom, overlay con icona, bianco e nero → colori), transizioni tra le foto; nessuna animazione con "riduci movimento".
- Lightbox leggera propria: tastiera, swipe, contatore, didascalia a scelta.
