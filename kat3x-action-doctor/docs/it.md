# Kat3x Action Doctor · 0.1.2

Il tuo negozio fa dei lavori in sottofondo, e non sempre vedi se sono stati eseguiti.
Action Doctor legge Action Scheduler, WP-Cron e i webhook di WooCommerce nel sito corrente.
Avvii tu ogni lettura. Ricevi un dossier firmato con gli istanti e i limiti delle fonti.
Non ripara e non reinvia nulla. Nella 0.1 non è supportato alcun canale email. Il multisito non è supportato.

## 1. Quale problema risolve e dove si ferma

Il problema: Il tuo negozio esegue lavori in sottofondo, come azioni pianificate, eventi WP-Cron e webhook che inviano dati del negozio ad altri servizi. Quando qualcosa sembra in ritardo o mancante, è difficile vedere in un solo posto cosa è in attesa, in ritardo o in pausa.

Cosa fa: Action Doctor legge queste tre fonti nel sito corrente. Le mostra in un solo dossier. Il dossier dice quando è stata letta ogni fonte e quali limiti valgono. [F01]

Cosa non fa:

- Non avvia azioni, non chiama hook e non reinvia webhook.
- Non invia email e non contatta servizi in rete.
- Non salva rapporti.

Tutte le funzioni descritte appartengono alla `0.1.2`. Non c’è scadenza e non c’è blocco a pagamento. Attivazione e disinstallazione gestiscono a parte le opzioni di identità locale. [F01]

## 2. Scegli il percorso di lettura

Scegli la riga che corrisponde al tuo ruolo.

| Lettore | Sezioni |
|---|---|
| Utente | 4–9, 13, 14 |
| Amministratore | 2, 3, 12, 15 |
| Tecnico | `reference.md` |
| Assistente configurato | 10 |


## 3. Requisiti

Ti servono:

- WordPress `6.9` o successivo.
- PHP `8.1` o successivo, con Sodium.
- WooCommerce.
- Il permesso `manage_woocommerce` nel sito singolo corrente.
- Un nodo locale e una chiave di installazione valida. Devono già esistere.

Senza il permesso, la lettura viene rifiutata prima di leggere qualsiasi fonte. Se manca una tabella di una fonte, il canale mostra `non_osservabile`. Il plugin non crea le tabelle mancanti. L’attivazione di rete è rifiutata. [F03]

## 4. Installa, aggiorna e rimuovi

**Prima di iniziare**
Usa un account autorizzato nel sito singolo previsto. Conserva lo ZIP completo. [F03]

1. Carica lo ZIP completo dalla pagina di caricamento plugin di WordPress.
2. Attivalo nel sito singolo previsto.
3. Apri **WooCommerce > Action Doctor**.
4. Per aggiornare, sostituisci la release completa. Conserva una copia della release precedente abbinata.
5. Per rimuoverlo, disattivalo ed eliminalo da WordPress.

**Verifica**
Dopo l’attivazione, controlla che la pagina si apra e che il dossier si possa leggere. L’aggiornamento conserva le opzioni di identità. La sola disattivazione non cancella nulla. La disinstallazione elimina `kat3x_action_doctor_node`, `kat3x_action_doctor_installation` e `kat3x_action_doctor_installation_public`. Copie salvate e backup restano. La revoca esterna è un passo separato. [F04]

**Se qualcosa va storto**
Se accesso o lettura falliscono, usa la sezione 14. Un errore non vuol dire che una fonte sia vuota. [F14]


## 5. Leggi il primo dossier

**Prima di iniziare**
Usa un account autorizzato nel sito singolo previsto. Conserva lo ZIP completo. [F03]

1. Apri **WooCommerce > Action Doctor**.
2. Seleziona **Leggi il dossier locale**.
3. Nel JSON mostrato, leggi la finestra di lettura (`scope`), l’istante di ogni fonte e `result.channels`.

**Verifica**
Aspettati quattro canali: `scheduler`, `cron`, `webhooks`, `email`. Email è `non_osservabile`. Una fonte disponibile ma senza record accettati mostra `osservato_vuoto`. Non è una prova di consegna. Non esiste un campione dimostrativo incorporato né un numero fisso di record. Usa un sito di prova isolato per gli esempi sintetici. [F05]

**Se qualcosa va storto**
Se accesso o lettura falliscono, usa la sezione 14. Un errore non vuol dire che una fonte sia vuota. [F14]


## 6. Controlla azioni e cron

Usala quando un lavoro pianificato sembra in ritardo.

Esempio (dati sintetici su un sito di prova):
- Prima: Un’azione pianificata è ancora `pending`. Non sai se è in ritardo o se sta solo aspettando.
- Dopo: Il dossier la elenca sotto `scheduler` con un alias locale come `e0`. La segna in ritardo, perché è più vecchia del suo istante di lettura meno `300` secondi. Non nomina né l’hook né una causa.

**Prima di iniziare**
Usa un account autorizzato nel sito singolo previsto. Conserva lo ZIP completo. [F03]

1. Seleziona **Leggi il dossier locale**.
2. Trova `scheduler` e `cron` in `result.channels`.
3. Confronta `scaduti_osservati`, `troncato` e `completezza` con la finestra di lettura (`scope`).

**Verifica**
Un evento è in ritardo quando è più vecchio del suo istante di lettura meno `300` secondi. Per lo scheduler il ritardo riguarda `pending`. La finestra predefinita va dall’ora corrente meno `86400` secondi all’ora corrente più `86400` secondi. Ogni fonte rende al massimo `50` record. `cron_wp_disabilitato` riflette `DISABLE_WP_CRON`. `cron_di_sistema` resta non osservabile. Né il ritardo né quel flag provano un worker fermo o un guasto dell’hosting. [F06]

**Se qualcosa va storto**
Se accesso o lettura falliscono, usa la sezione 14. Un errore non vuol dire che una fonte sia vuota. [F14]


## 7. Controlla webhook e limiti email

Usala quando un altro servizio smette di ricevere aggiornamenti dal tuo negozio.

Esempio (dati sintetici su un sito di prova):
- Prima: Un webhook di prova ha smesso di inviare aggiornamenti. Non conosci il suo stato attuale.
- Dopo: Il dossier mostra il suo stato, per esempio `paused`, e il contatore dei fallimenti salvato. La completezza resta `parziale`. Non dice perché il webhook si è fermato.

**Prima di iniziare**
Usa un account autorizzato nel sito singolo previsto. Conserva lo ZIP completo. [F03]

1. Seleziona **Leggi il dossier locale**.
2. Trova `webhooks`. Leggi `stato` e `fallimenti` correnti.
3. Guarda a parte il canale email e il suo limite di osservazione.

**Verifica**
Gli stati dei webhook sono `active`, `paused`, `disabled`. Il contatore salvato non mostra la soglia effettiva. Non mostra perché un webhook è stato disattivato. La completezza dei webhook resta `parziale`. Consegne mancanti e storico dei log non vengono ricostruiti. Questa release non ha un adattatore email reale. Gli stadi sintetici mailer o provider dei test non sono prove di consegna supportate. [F07]

**Se qualcosa va storto**
Se accesso o lettura falliscono, usa la sezione 14. Un errore non vuol dire che una fonte sia vuota. [F14]


## 8. Conserva e confronta le osservazioni

Usala quando vuoi confrontare lo stesso sito in due momenti.

Esempio (dati sintetici su un sito di prova):
- Prima: Leggi un dossier, poi cambi un’impostazione nel sito di prova. Vuoi confrontare i due momenti.
- Dopo: Conservi due file separati. Ogni file ha il proprio `receipt_id`, la propria finestra e i propri istanti. L’alias `e0` di un file non è lo stesso evento di `e0` nell’altro.

**Prima di iniziare**
Usa un account autorizzato nel sito singolo previsto. Conserva lo ZIP completo. [F03]

1. Copia tutto il JSON mostrato in un file di testo locale. Non modificare nessun campo.
2. Conserva gli istanti delle fonti e la finestra di lettura insieme alla copia.
3. Per un’osservazione successiva, avvia una nuova lettura. Conservala in un file separato.

**Verifica**
Controlla che ogni copia abbia `receipt_id`, finestra e istanti propri. Alias come `e0` appartengono a una sola risposta. Non identificano lo stesso evento fra letture diverse. La pagina non ha un archivio dei rapporti né un comando di download. La sezione 12 spiega come controllare la firma. [F08]

**Se qualcosa va storto**
Se accesso o lettura falliscono, usa la sezione 14. Un errore non vuol dire che una fonte sia vuota. [F14]


## 9. Prepara i parametri

| Parametro | Obbligatorio | Esempio | Regola |
|---|---|---|---|
| `da_utc` | No | `2026-11-08T00:00:00Z` | Inizio in UTC |
| `a_utc` | No | `2026-11-09T00:00:00Z` | Fine in UTC, dopo l’inizio |
| `limite` | No | `50` | Intero da `1` a `50` |

La pagina invia un input vuoto e usa i valori predefiniti. Le richieste di un assistente accettano soltanto questi parametri. Sono tutti facoltativi. L’intervallo massimo è `604800` secondi. Gli istanti richiedono date UTC reali nel formato mostrato. Nient’altro è accettato: niente CSV, separatore, convenzione decimale, scelta di codifica, caricamento, URL, percorso, callback o identificativo di sito. L’esempio JSON seguente è sintetico. [F09]

```json
{"da_utc":"2026-11-08T00:00:00Z","a_utc":"2026-11-09T00:00:00Z","limite":50}
```

## 10. Usalo con il tuo assistente

Puoi chiedere a un assistente di intelligenza artificiale di leggere il dossier per te. L’assistente raggiunge il tuo sito tramite un connettore che configuri e autentichi tu. Una ability è un’azione con un nome che il plugin offre a quel connettore; qui tutte le abilities leggono soltanto. Un modello linguistico di grandi dimensioni (LLM) è il modello di intelligenza artificiale dietro l’assistente. Il payload è il contenuto che un webhook invia.

Il connettore richiede `manage_woocommerce` e il tuo consenso prima di passare una ricevuta ridotta a un assistente. Il plugin non chiama modelli. Le abilities `read-scheduler`, `read-cron`, `read-webhooks`, `read-email` e `read-dossier` avviano letture nuove. `node-status` e `node-key` leggono identità e chiave pubblica. Anteponi `kat3x-action-doctor/` a ogni nome. Quali abilities vede l’assistente dipende dal connettore configurato. [F10]

- «Leggi il dossier corrente e spiega i limiti di ogni fonte.»
- «Spiega perché questo evento sintetico `pending` risulta in ritardo senza attribuire una causa.»
- «Confronta il firmatario con `node-key` e distingui integrità e consegna.»

Rifiuta affermazioni di riparazione riuscita, di arrivo al destinatario o di causa nota dell’hosting basate sulla sola ricevuta. La ricevuta non contiene chiavi private, nomi di hook, URL di webhook, payload o destinatari. Una chiamata riuscita non rende osservabile ogni canale. Leggi il [riferimento tecnico](reference.md). [F10]

## 11. Leggi il risultato

| Valore del canale | Significato | Non significa | Azione |
|---|---|---|---|
| `osservato` | Record accettati letti | Consegna | Controlla la finestra |
| `osservato_vuoto` | Fonte disponibile, nessun record accettato | Nessun evento storico | Controlla finestra |
| `non_osservabile` | Fonte non supportata o illeggibile | Zero eventi | Verifica disponibilità fonte |
| `parziale` | Troncamento, record invalidi o limite storico webhook | Copertura completa | Leggi motivo e limiti |
| `completa_nella_finestra` | Record accettati entro il limite osservato | Storico completo o causa nota | Conserva finestra e istante |

`esito` e `completezza` appartengono a ogni canale. `state` della ricevuta è una valutazione complessiva separata. Le sue parole comprendono `verified`, `partial`, `conflict`, `unknown`, `stale`, `denied`. Questo lettore non le produce tutte. Leggi `state_reasons` e `not_observable`. Una firma non trasforma un’osservazione parziale in una completa. Non ci sono combinazioni di compatibilità ammesse, quindi `combo_unknown` resta un limite. [F11]

## 12. Verifica la ricevuta firmata

**Prima di iniziare**
Usa un account autorizzato nel sito singolo previsto. Conserva lo ZIP completo. [F03]

1. Conserva il JSON originale completo della ricevuta.
2. Ottieni `kat3x-action-doctor/node-key` tramite il connettore autenticato.
3. Confronta nodo, ID della chiave e chiave pubblica decodificata con il firmatario.
4. Applica le regole dei byte canonici e la procedura Ed25519 del [riferimento tecnico](reference.md).
5. Valuta freschezza, fiducia e finestra di lettura separatamente dall’esito della firma.

**Verifica**
Una firma valida mostra l’integrità rispetto alla chiave pubblica scelta. Non mostra consegna, causa, freschezza, revoca, ammissione o identità del codice in esecuzione. La pagina non offre un controllo della firma tramite caricamento. Non dare mai chiavi private a un assistente. Le chiavi più vecchie e sconosciute richiedono prove pubbliche fidate conservate a parte. [F12]

**Se qualcosa va storto**
Se accesso o lettura falliscono, usa la sezione 14. Un errore non vuol dire che una fonte sia vuota. [F14]


## 13. Dati e privacy

Le richieste diagnostiche non salvano rapporti, file o log diagnostici. Quindi il plugin non ha un periodo di conservazione dei rapporti. Decidi tu quanto conservare le copie salvate. Le osservazioni esportano stati elencati, istanti, contatori e alias locali a una risposta. Argomenti, nomi di hook, URL dei webhook, dati dei webhook, destinatari ed errori grezzi sono omessi. I dati ridotti possono comunque contenere pseudonimi di nodo e negozio e informazioni temporali. [F13]

L’identità locale usa le tre opzioni della sezione 4, con autoload disabilitato. La chiave privata è nel database. Chi accede al database o esegue codice nel sito può leggerla. Proteggi backup e copie. La lettura del nodo usa le funzioni delle opzioni di WordPress. Cache persistenti esterne e altri componenti restano fuori dalla finestra diagnostica provata. I log delle fonti possono avere una conservazione propria, ma il plugin non li legge e non li ricostruisce. Il plugin non invia nulla automaticamente. Cosa arriva all’assistente dipende dal connettore e dal tuo consenso. [F13]

## 14. Risolvi i problemi per sintomo

| Sintomo o messaggio | Causa probabile | Conferma | Rimedio e limite |
|---|---|---|---|
| Permesso negato. | Permesso assente | `manage_woocommerce` | Usa un account autorizzato; non aggirare il permesso |
| Richiesta rifiutata. | Nonce o parametri invalidi | `scope`, UTC, `limite`, nonce | Ricarica la pagina o correggi i parametri della richiesta |
| Nodo locale non disponibile. Attiva il plugin prima della lettura. | Nodo assente, indirizzo cambiato o chiave invalida | `node-status`, `node-key` | Verifica attivazione e copia del sito con un amministratore; non è offerto un reset automatico |
| Osservazione non disponibile. Nessuna consegna o causa accertata. | Creazione ricevuta o firma fallita | `observation_unavailable`, release, `node-key` | Conserva codice e riproduzione sintetica per il supporto; nessuna causa è accertata |
| L’attivazione di rete non è supportata. Codice: node_network_activation_refused | Attivazione di rete richiesta | `node_network_activation_refused` | Usa soltanto una configurazione a sito singolo supportata |
| `non_osservabile` | Fonte assente o non supportata | Tabelle e canale | Verifica disponibilità; email resta non supportata |

[F14]

## 15. Domande frequenti

### Ripara o reinvia?

No. Le richieste diagnostiche leggono soltanto. [F15]

### Il risultato email prova la consegna?

Questa release non supporta adattatori email reali. [F15]

### Un canale vuoto è uno storico completo?

No. Controlla disponibilità, finestra di lettura e completezza. [F15]

### Posso scegliere un altro sito?

No. Gli identificativi di sito e blog sono rifiutati. [F15]

### Serve un assistente?

No. La pagina locale funziona senza modelli. [F15]

### La firma stabilisce la causa?

No. Copre i byte delle osservazioni dichiarate. [F15]

### I rapporti vengono salvati?

No. Se serve, salva una tua copia e decidi quanto conservarla. [F15]

### L’edizione ha una scadenza?

No. Le funzioni descritte non hanno scadenza né blocco a pagamento. [F15]

## 16. Compatibilità e limiti noti

Il banco diagnostico ha osservato WordPress `7.1.3`, WooCommerce `11.2.1` e PHP `8.3.36`. PHP minimo è `8.1`. È un requisito, non la dichiarazione che ogni versione PHP sia stata provata. Il banco usa dati sintetici per permessi, sola lettura, privacy, firme e canali limitati. Non copre ogni combinazione di tema, hosting, cache o estensione. [F16]

Non supportati: multisito, adattatori email esterni, scansioni in background e ricostruzione dello storico dei log. Il dossier legge le fonti in istanti diversi. Non è una fotografia atomica fra le fonti. La lista delle combinazioni ammesse è vuota. Le etichette sono tradotte; i codici dei risultati restano invariati. [F16]

## 17. Versione e supporto

Questa guida documenta la `0.1.2`. Leggi il changelog del `readme.txt` abbinato. Per il supporto usa il forum della scheda WordPress.org del plugin quando disponibile; qui non si dichiara una pubblicazione. Fornisci release, codice fisso, canale e limiti, con una riproduzione sintetica. Non inviare chiavi private, dati di webhook di produzione o dati dei destinatari. [F17]
