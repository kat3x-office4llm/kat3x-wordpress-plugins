# Kat3x Store Catalog · 0.1.2

Una guida per le persone che gestiscono il negozio.

## Il problema

I tuoi visitatori arrivano con un problema, per esempio "i miei prezzi sono sbagliati dopo un'importazione",
non col nome di un plugin. Se le pagine dei tuoi plugin dicono solo che cosa è ogni plugin, le persone se ne vanno
senza sapere quale le aiuta.

## Che cosa fa il catalogo

Mostra i tuoi plugin Kat3x secondo il problema che risolvono. Ogni scheda di plugin segue
lo stesso ordine:

1. il problema che risolve;
2. che cosa fa;
3. che cosa non fa;
4. un esempio;
5. che cosa ti serve (versioni di WordPress e WooCommerce);
6. il prezzo, letto da WooCommerce quando la pagina è mostrata;
7. il pulsante per acquistare;
8. la prima guida di quella release.

I visitatori possono anche cercare per problema, confrontare due plugin su fatti che mostrano
la loro fonte, e controllare se un plugin è stato provato con le loro versioni di WordPress e
WooCommerce.

## Che cosa non fa

- Non vende. Prezzo, magazzino, carrello e pagamento restano in WooCommerce.
- Non inventa mai un prezzo. Senza un prezzo in WooCommerce la scheda dice
  "Prezzo non ancora disponibile".
- Non dice quale plugin è "il numero uno". Un confronto mostra solo fatti con le fonti,
  e dice che il negozio vende anche questi plugin.
- Non dà diritti di download o licenze.
- Non cambia prodotti, ordini o clienti.

## Un esempio

Un visitatore scrive "controllare gli errori del catalogo". Il catalogo mostra il plugin fatto per quel
problema. Sulla sua scheda il visitatore legge che cosa controlla, che cosa lascia stare, un breve
esempio, le versioni su cui è stato provato, il prezzo del tuo negozio e un link alla prima
guida. Se un fatto non ha ancora una fonte, la scheda dice "Non noto" invece di tirare a indovinare.

## Uso di tutti i giorni

Ti serve il permesso "gestire WooCommerce" (gestore del negozio o amministratore).

1. Apri **WooCommerce > Catalogo del negozio**.
2. **Ricevi la release**: incolla il file della release (`<plugin>-<version>.s04.json`) e il suo
   SHA-256 dal pacchetto della release. Puoi aggiungere testi e fatti per la scheda.
   Una release ricevuta non è ancora pubblica.
3. **Pubblica le release approvate**: una release compare solo quando ha passato il controllo d'uscita,
   il suo file corrisponde allo ZIP controllato e l'approvazione della release ha detto sì.
4. **Ripristina la revisione precedente**: se un aggiornamento ha lasciato la scheda, la guida e il download
   che puntano a release diverse, questo torna all'ultima revisione coerente.
5. **Ritira il plugin**: toglie subito un plugin dal catalogo, anche dalla cache.

Le stesse azioni esistono dalla riga di comando:

```
wp kat3x-store-catalog importa <plugin>-<version>.s04.json --contenuti=<texts>.json
wp kat3x-store-catalog promuovi
wp kat3x-store-catalog ripristina
wp kat3x-store-catalog ritira <plugin-id>
wp kat3x-store-catalog stato
```

Per mostrare una scheda in una pagina, aggiungi lo shortcode `[kat3x_store_catalog id="plugin-id"]`.
Aggiungi `lingua="it"` (o de, fr, es) per un'altra lingua. Se un testo manca in quella
lingua, si mostra il testo della sua lingua di ripiego (l'inglese all'inizio) e la
risposta lo dice.

## Lingue

Il catalogo tiene un elenco delle lingue in cui risponde: inglese, italiano, tedesco,
francese e spagnolo all'inizio. Ogni lingua ha il suo verso di lettura (da sinistra a destra
o da destra a sinistra) e una lingua di ripiego. Una lingua nuova arriva come pacchetto della lingua
con la sua versione e il suo SHA-256: usa **Carica il pacchetto della lingua** nella stessa pagina, oppure
`wp kat3x-store-catalog lingua <package>.json`. Non serve nessun cambio al plugin.
Il catalogo non traduce mai un testo da solo, e una lingua che non è nell'elenco
è rifiutata.

## Che cosa tiene il plugin

- `kat3x_store_catalog_proiezione`: le release approvate mostrate nel catalogo, la
  revisione precedente per il ripristino e gli eventi delle release già ricevuti. Non è caricata in
  ogni pagina.
- `kat3x_store_catalog_cache_<language>`: una cache tecnica di un'ora, svuotata quando cambia un
  prodotto, una release o un ritiro.
- `kat3x_store_catalog_lingue`: l'elenco delle lingue, col verso e la lingua di ripiego.
- Le opzioni del nodo locale dello scheletro Kat3x.

Non c'è nessun registro, nessuna operazione programmata e nessuna connessione verso l'esterno.

## La casella delle domande in una pagina

Il problema: un visitatore, o un assistente che sfoglia la pagina per lui, deve leggere una
pagina intera per trovare una risposta. La soluzione: metti lo shortcode
`[kat3x_faccia_kat3x_store_catalog]` in una pagina. Mostra una casella con quattro domande:
cercare per problema, leggere la scheda di un plugin, confrontare due plugin su fatti con le fonti,
e controllare le versioni di WordPress e WooCommerce.

Esempio: un visitatore scrive "errori nell'elenco dei prodotti" nella domanda di ricerca e preme Chiedi.
La casella mostra i plugin che corrispondono, letti dal catalogo.

- Mostra solo dati pubblici del catalogo, gli stessi che un visitatore vede già. Ogni risposta è
  letta come un visitatore che non ha fatto l'accesso, anche quando chiede un gestore del negozio.
- Funziona senza JavaScript: la casella manda la domanda al tuo stesso sito. Senza JavaScript
  la domanda viaggia nell'indirizzo della pagina (per esempio `?kat3x_faccia_input[query]=...`),
  quindi può comparire nella cronologia del browser e nel registro degli accessi del tuo hosting.
  Una domanda più lunga di 8192 byte viene rifiutata con un breve messaggio.
- Lo script della casella e l'indirizzo a cui chiede sono sul tuo stesso sito. Il plugin stesso non
  contatta nessun altro sito.
- Alcuni browser possono offrire le quattro domande a un assistente come strumenti. La casella lo fa
  solo quando il browser lo offre; per le persone funziona allo stesso modo in entrambi i casi.
- Un assistente che scegli tu può portare altrove quello che legge. Il plugin non può controllare
  l'assistente, gli altri script della pagina o quello che si vede sullo schermo.
- La casella non ha un limite a quante volte le si può chiedere: le raffiche di richieste le ferma
  la protezione delle richieste del negozio o il tuo hosting.
- La casella non è ancora coperta dal servizio di assistenza Kat3x.
- Se la casella dice di essere spenta, uno dei suoi file non è quello atteso o una delle sue
  domande non è aperta ai visitatori: avvisa il titolare del sito.

Quali browser e assistenti funzionano con la casella, per data della prova:

| Browser | Versione | Assistente | Modo d'uso | Sito | Data | Risultato |
|---|---|---|---|---|---|---|
| (nessuno per ora) | | | | | | non misurato |

La pagina è pensata anche per gli assistenti che sfogliano e fanno clic; usarla come strumenti dipende
dal browser e dall'assistente, e pubblichiamo le combinazioni che abbiamo provato.

## Quando qualcosa non è disponibile

- WooCommerce non si può leggere: resta l'ultima descrizione approvata, segnata come forse
  non aggiornata; nessun prezzo e nessun pulsante per acquistare.
- I pagamenti non funzionano: il catalogo continua a funzionare; l'acquisto lo gestisce la pagina di pagamento.
- Un aggiornamento di release fallisce: la release coerente precedente resta sulla scheda, sulla guida
  e sul download.

## Riferimento tecnico

Il catalogo risponde a quattro letture pubbliche, usate dagli assistenti delle persone attraverso il varco
del negozio: `catalog.search`, `catalog.get`, `catalog.compare` e
`catalog.compatibility` (registrate come `kat3x-store-catalog/catalog-*`). Ogni risposta
usa l'involucro `s04.catalog/0.1`. L'approvazione della release si legge dal filtro
`kat3x_store_catalog_release_approvata`; gli eventi del catalogo escono dall'azione
`kat3x_store_catalog_evento` con l'involucro comune del registro del negozio 0.2.
Stato del nodo e chiave del nodo restano riservati ai gestori del negozio.

Faccia nel browser (`fabbrica.json/0.4` aggiunta 3, gruppo `browser_face`, forma `kat3x.faccia/0.1`):
solo le quattro letture pubbliche, come alias `kat3x-store-catalog.catalog-search`,
`kat3x-store-catalog.catalog-get`, `kat3x-store-catalog.catalog-compare` e
`kat3x-store-catalog.catalog-compatibility`. Un percorso, `POST rest_url()` più
`kat3x-faccia/v1/kat3x-store-catalog/run`, corpo `{"tool", "input"}` di al massimo 8192 byte;
ogni chiamata è `wp_get_ability($name)->execute($input)` con utente corrente 0, ripristinato dopo.
Le risposte dichiarano una cache di 60 secondi e non aggiungono intestazioni `Access-Control-Allow-*`. Handle dello script
`kat3x-kat3x-store-catalog-faccia`, controllato contro `browser_face.script_sha256` prima di essere
messo in coda; strumenti della pagina solo attraverso `document.modelContext` quando c'è, al massimo 16 per pagina.
