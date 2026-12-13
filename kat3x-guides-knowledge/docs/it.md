# Kat3x Guides Knowledge · 0.1.2

**Il problema**
I tuoi clienti comprano un plugin e poi non trovano come usarlo, oppure leggono una guida scritta per un'altra versione. Rinunciano, o ti fanno sempre le stesse domande.

Questo plugin mostra a ogni cliente la guida della release che ha, con le fonti dietro ogni sezione, e dice chiaramente quando una guida è vecchia, manca in una lingua o è ancora in riscrittura.

## 1. Che cosa fa e dove si ferma

Mostra le guide che la fabbrica dei plugin ha scritto e approvato per ogni release. I visitatori le leggono come pagine web o con una casella di ricerca. Un assistente esterno può fare quattro domande in sola lettura: cercare nelle guide, aprire una guida, spiegare un'attività passo per passo e cercare un problema dal suo sintomo.

Non cambia mai il tuo negozio, non traduce mai una guida da solo e non dice mai di aver controllato il tuo sito.

## 2. Esempio

**Esempio**

**Prima**
Un visitatore cerca nel negozio "colonna mancante". Il negozio mostra una pagina su una versione precedente, e i passi non corrispondono più alla schermata.

**Dopo**
Il visitatore riceve la sezione 6 della guida della release attuale, coi passi, come controllare il risultato e che cosa fare se non riesce. Una riga di link porta alla stessa sezione nelle altre lingue della stessa release.

## 3. Requisiti

Usa WordPress 6.9 o successivo, PHP 8.1 o successivo e WooCommerce, su un sito. Ti serve il permesso manage_woocommerce per caricare, approvare e pubblicare le guide. L'attivazione su tutta la rete è rifiutata.

## 4. Installare il plugin

**Prima di iniziare**
Tieni pronti lo ZIP della release e un account da amministratore.

1. Carica lo ZIP della release nella pagina di caricamento dei plugin di WordPress.
2. Attivalo sul sito dove gira il tuo negozio.
3. Apri **WooCommerce > Guide dei plugin**.

**Verifica**
La pagina si apre e mostra un elenco vuoto di pacchetti di guide.

**Se qualcosa va storto**
Se la pagina non compare, controlla che WooCommerce sia attivo e che il tuo account possa gestire il negozio.

## 5. Caricare, approvare e pubblicare un pacchetto di guide

Un pacchetto di guide contiene le guide di una release di un plugin in fino a cinque lingue, con un'impronta per ogni file. La fabbrica dei plugin lo costruisce per ogni release.

**Prima di iniziare**
Fatti dare dalla fabbrica dei plugin il file del pacchetto della release e l'impronta dello ZIP di quella release.

1. Carica il pacchetto: wp kat3x-guides carica package.json --user=admin
2. Segna la release come qualificata: wp kat3x-guides evento qualified.json --user=admin
3. Apri **WooCommerce > Guide dei plugin**, leggi il pacchetto e scegli **Approva**.
4. Scegli **Pubblica**.

**Verifica**
La release mostra lo stato PUBBLICATO. Una pagina per i visitatori con la guida mostra il numero della release nei suoi link.

**Se qualcosa va storto**
Se il pacchetto è rifiutato, il plugin ne dice il motivo, per esempio un file cambiato o un fatto senza fonte. Chiedi alla fabbrica dei plugin un pacchetto nuovo. Niente è pubblicato finché il pacchetto non è approvato.

## 6. Mostrare le guide e la casella di ricerca sul tuo sito

**Prima di iniziare**
Pubblica almeno un pacchetto di guide.

1. Crea una pagina e aggiungi lo shortcode [kat3x_guides_search].
2. Per mostrare una guida, aggiungi [kat3x_guide document="kat3x-catalog-guard.guide" lang="it"].
3. Salva la pagina e aprila come visitatore.

**Verifica**
La casella di ricerca rende sezioni con link. Ogni pagina di guida mostra i link alla stessa guida nelle sue altre lingue.

**Se qualcosa va storto**
Se una guida dice di essere mostrata in un'altra lingua, la tua lingua manca dal pacchetto e si usa la lingua di ripiego. Il plugin non la traduce mai.

## 7. Ritirare una release

Quando il servizio delle licenze ritira una release, le sue guide vanno via con lei.

**Prima di iniziare**
Tieni il file dell'evento che nomina la release ritirata.

1. Applica l'evento: wp kat3x-guides evento withdrawn.json --user=admin
2. Apri la pagina della guida del plugin.

**Verifica**
Torna a vedersi la release precedente, con le sue guide. La release ritirata non si vede più, nemmeno chiedendola per numero.

**Se qualcosa va storto**
Se non esiste una release precedente, i visitatori vedono che nessuna guida è pubblicata.

## 8. Leggere gli avvisi

- "Stai leggendo la guida di una versione precedente del plugin." Il visitatore ha chiesto una release precedente.
- "Questa guida può non essere aggiornata…" Una delle sue fonti è cambiata dopo l'approvazione.
- "Questa guida è ancora in riscrittura…" La guida non ha ancora la descrizione del problema o un esempio.
- "Questa guida non è ancora disponibile nella tua lingua. È mostrata in un'altra lingua…" La lingua manca dal pacchetto; la pagina mostra la sua lingua di ripiego.

## 9. Dati e riservatezza

Il plugin tiene i pacchetti di guide, le approvazioni e gli eventi tecnici in una sola opzione del database, senza caricamento automatico. Non registra niente su chi legge una guida. Niente è mandato a un servizio esterno. Cancellare il plugin toglie questa opzione e l'identità locale del nodo.

## 10. Limiti

- Sola lettura per visitatori e assistenti; i cambi richiedono un amministratore, con un codice di conferma (nonce) nella pagina di amministrazione.
- Le guide vengono dalla fabbrica dei plugin. Il plugin non controlla che una guida sia giusta per il tuo sito.
- Nessuna traduzione automatica. Una lingua mancante è mostrata nella sua lingua di ripiego, con un avviso. Una lingua nuova si aggiunge prima all'elenco delle lingue (wp kat3x-guides lingua ko-KR ltr en --user=admin), poi le sue guide arrivano come pacchetto approvato.
- Alcuni segnali vengono da altre parti del negozio non ancora pronte: il varco del negozio per gli assistenti esterni, il catalogo del negozio per i nomi dei prodotti, il servizio delle licenze per le release promosse e ritirate. Fino ad allora questi segnali si inseriscono con WP-CLI.
- L'avviso sulle parole chiare misura la disposizione della guida: prima il problema, un esempio con prima e dopo, passi e limiti. Non giudica quanto sono chiare le frasi.

## 11. Versione e assistenza

Questa guida documenta la release 0.1.0. Altre lingue arriveranno in una release successiva. Quando chiedi aiuto, indica il numero della release, l'avviso che hai visto e i passi che hai seguito, solo con dati di prova.
