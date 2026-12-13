# Kat3x Catalog Guard · 0.5.1

Ricevi listini di prodotti e devi sapere dove differiscono fra loro o dal tuo negozio.
Catalog Guard confronta due listini, oppure un listino con il catalogo WooCommerce attuale.
Mostra differenze, chiavi duplicate e valori che non si leggono senza dubbi.
Questa versione legge i dati del catalogo. Non modifica i prodotti.
Conserva i file originali con il rapporto, così potrai controllare in seguito cosa ha coperto. [F01]

## 1. Quale problema risolve e dove si ferma

Il problema: Ricevi listini di prodotti da fornitori, esportazioni o importazioni, e prezzi, scorte o codici SKU possono differire fra due listini o fra un listino e il tuo negozio. Controllare a mano riga per riga è lento, e una sola riga sbagliata può passare inosservata.

Cosa fa: Catalog Guard confronta due file di valori separati da virgole (CSV). Può anche confrontare un file con quello che il negozio mostra adesso. Il codice articolo (SKU) è la chiave che abbina le righe. Confermi le colonne e le convenzioni dei decimali. Poi leggi le differenze e la riconciliazione dei totali. [F01]

Cosa non fa:

- Non importa, non corregge, non cancella e non aggiorna prodotti.
- Non legge ordini o dati dei clienti.
- Non chiama servizi esterni.
- Un rapporto descrive solo ciò che ha coperto. Non prova che un intero negozio o un importatore siano corretti.

Tutto ciò che questa guida descrive appartiene alla release `0.5.1`. Nessuna edizione futura è presentata come disponibile. Il confronto con il negozio usa due livelli di lettura sopra lo stesso database. Un errore in quel database è comune a entrambi i livelli, quindi il loro accordo non può provare cosa sia vero nel negozio. La firma protegge l’integrità della dichiarazione del nodo, nei limiti della fiducia nella sua chiave. Un sito compromesso può firmare dati falsi. [F01]

## 2. Scegli il percorso di lettura

| Vuoi | Leggi |
|---|---|
| Confrontare e indagare | Sezioni 4–9, 13, 14 |
| Amministrare l'installazione | Sezioni 2, 3, 12, 15 |
| Integrare o verificare i byte | [Riferimento tecnico](reference.md) |
| Usare un assistente configurato | Sezione 10 |

Parti dal campione incorporato quando usi per la prima volta una nuova installazione. Quando esamini il rapporto di un’altra persona, parti dall’identità dei file sorgente, dai campi abbinati e dallo stato dell’osservazione. Un totale uguale non vuol dire che ogni prodotto sia uguale. Un rapporto senza eccezioni può comunque lasciare fuori campi non abbinati. [F02]

## 3. Requisiti

Ti servono:

- WordPress `6.9` o successivo.
- PHP `8.1` o successivo.
- WooCommerce attivo.

La carta della release dichiara provati WordPress `7.1.3` e WooCommerce `11.2.1`. PHP sodium serve a chiavi e firme. La conversione Windows-1252 richiede `iconv`. La classificazione della normalizzazione Unicode richiede `intl`. Senza `intl` le differenze originali restano e può comparire una nota di ripiego. [F03]

La pagina e i quattro strumenti per l’assistente richiedono `manage_woocommerce`. Le impostazioni del nodo richiedono anche `manage_options`. Senza il permesso di lettura la pagina è negata. Senza il permesso amministrativo i comandi dell’identità sono nascosti. L’attivazione di rete è rifiutata: attiva il plugin sito per sito. La pagina non richiede un modello di intelligenza artificiale. L’assistenza facoltativa richiede connettore, autenticazione e consenso configurati da te. [F03]

## 4. Installare, aggiornare e rimuovere

### Installa la release completa

**Prima di iniziare**
Leggi i requisiti e i permessi nella sezione 3. Conserva la release completa e le evidenze originali che ti servono. [F03] [F04]

1. Apri la schermata di caricamento plugin di WordPress.
2. Carica `kat3x-catalog-guard-0.5.1.zip`.
3. Attivalo per il singolo sito.
4. Apri **Kat3x Catalog Guard** sotto WooCommerce.
5. Controlla che compaiano i comandi di caricamento dei file.

**Verifica**
Trova **Usa il campione dimostrativo** e le due modalità di confronto. L’attivazione crea nodo e chiave, oppure li riusa. Usa lo ZIP distribuibile, non quello del banco o di test. Se la pagina è negata, controlla i permessi. Se l’attivazione di rete è rifiutata, attiva sul singolo sito. [F04]

**Se qualcosa va storto**
Controlla sintomo, evidenza e rimedio nella sezione 14 prima di ripetere l’operazione. Conserva i file originali per confrontare il risultato. [F14]

### Aggiorna con una coppia coerente

**Prima di iniziare**
Leggi i requisiti e i permessi nella sezione 3. Conserva la release completa e le evidenze originali che ti servono. [F03] [F04]

1. Conserva la release precedente completa e il backup di manutenzione.
2. Installa la nuova release completa e coerente.
3. Attivala ed esegui la sezione 5.

**Verifica**
Confronta conteggi e totali del campione con la sezione 5. Codice e configurazione devono appartenere alla stessa coppia. Un errore del controllo di caricamento è un problema di installazione. Non è un motivo per modificare il CSV. Il materiale valido del nodo viene riusato. L’attivazione può ripristinare la copia pubblica da materiale salvato valido. Non recupera una chiave privata non valida. Per tornare indietro serve la coppia precedente completa. [F04]

**Se qualcosa va storto**
Controlla sintomo, evidenza e rimedio nella sezione 14 prima di ripetere l’operazione. Conserva i file originali per confrontare il risultato. [F14]

### Disattiva e disinstalla

**Prima di iniziare**
Leggi i requisiti e i permessi nella sezione 3. Conserva la release completa e le evidenze originali che ti servono. [F03] [F04]

1. Scarica le evidenze che ti servono prima di disattivare.
2. Disattiva il plugin da WordPress.
3. Elimina il plugin da WordPress quando vuoi disinstallarlo.

**Verifica**
La disattivazione cancella l’evento di pulizia pianificato. Rimuove i dati temporanei dei caricamenti e cancella il transient del confronto dell’utente corrente. La disinstallazione elimina `kat3x_catalog_guard_node`, `kat3x_catalog_guard_installation` e `kat3x_catalog_guard_installation_public`. Non scorre i transient degli altri utenti. Non rimuove la cartella protetta dei caricamenti con il suo contenuto. La rimozione locale non revoca registrazioni esterne. [F04]

**Se qualcosa va storto**
Controlla sintomo, evidenza e rimedio nella sezione 14 prima di ripetere l’operazione. Conserva i file originali per confrontare il risultato. [F14]

## 5. Eseguire il campione

**Prima di iniziare**
Leggi i requisiti e i permessi nella sezione 3. Conserva la release completa e le evidenze originali che ti servono. [F03] [F04]

1. Apri la pagina Guard.
2. Seleziona **Usa il campione dimostrativo**.
3. Esamina **2. Abbina le colonne**.
4. Mantieni gli abbinamenti proposti, con punto decimale per A e virgola decimale per B.
5. Seleziona **Confronta**.
6. Leggi **Eccezioni** e **Riconciliazione dei totali**.
7. Scarica il CSV delle eccezioni e il rapporto locale non firmato.

**Verifica**
Attese `15` eccezioni: `9` valori diversi, `2` solo in A, `1` solo in B, `1` chiave duplicata, `1` lettura ambigua e `1` valore illeggibile. Chiavi: `20` in A, `19` in B e `17` abbinate in modo univoco. Totali delle scorte: `1672` e `1613`, differenza `59`. Totali dei valori: `1288400` e `1214990` centesimi, differenza `73410`. L’oracolo controlla ogni eccezione, non solo il conteggio. [F05]

Il campione prova il confronto fra file. Non prova un importatore o la copertura del negozio. Senza `intl` la classificazione Unicode dei nomi può cambiare. La differenza originale resta e il rapporto mostra `normalizzazione_non_disponibile`. Leggi insieme valori delle righe e classificazione. Se il campione fallisce, ripetilo in una sessione nuova e controlla l’installazione prima di guardare i tuoi dati. [F05]

**Se qualcosa va storto**
Controlla sintomo, evidenza e rimedio nella sezione 14 prima di ripetere l’operazione. Conserva i file originali per confrontare il risultato. [F14]

## 6. Confrontare due listini

Usala quando hai due listini e vuoi vedere dove differiscono. Il risultato confronta i campi abbinati in A e B. I totali usano A meno B. Una differenza non ti dice quale lato correggere. [F06]

Esempio (dati sintetici):
- Prima: Il listino A dice che `SYN-A1` costa `10.00` e che `SYN-A2` ha `5` pezzi in magazzino. Il listino B dice `12.00` e `4`. Non sai quali righe differiscono.
- Dopo: Il rapporto mostra una differenza di prezzo per `SYN-A1` e una differenza di magazzino per `SYN-A2`, ognuna con il riferimento alla riga originale.

**Prima di iniziare**
Prepara SKU stabili e intestazioni uniche. Solo la chiave è obbligatoria. Per confrontare un campo facoltativo, abbinalo su entrambi i lati. I totali che richiedono un campo non abbinato non sono calcolabili. Ogni CSV ammette `5242880` byte. I due file insieme ammettono `10000` righe di dati. Tieni gli originali separati dalle esportazioni. [F06]

Usa questo A sintetico. In B porta il prezzo di `SYN-A1` a `12.00` e la scorta di `SYN-A2` a `4`.

```csv
SKU,Name,Regular price,Stock
SYN-A1,SYN-item-A,10.00,2
SYN-A2,SYN-item-B,8.00,5
```

1. Scegli **Confronta due file**.
2. Scegli A in **File A (CSV, fino a 5 MB)**.
3. Scegli B in **File B (necessario per due file)**.
4. Seleziona **Carica i file**.
5. Esamina **2. Abbina le colonne** e **Alternative:**.
6. Scegli la chiave e ogni campo facoltativo su entrambi i lati.
7. Conferma **Convenzione dei decimali del prezzo** per ciascun file.
8. Seleziona **Confronta**.
9. Leggi le eccezioni, i campi esclusi e la riconciliazione.
10. Scarica il CSV delle eccezioni e il rapporto locale.

**Verifica**
Trova la differenza di prezzo di `SYN-A1` e la differenza di scorta di `SYN-A2`. Conferma i campi e i riferimenti alle righe originali. Controlla le voci che spiegano la differenza dei totali. Un totale riconciliato può contenere comunque differenze su singole righe. Zero eccezioni possono comparire insieme a campi non abbinati. [F06]

**Se qualcosa va storto**
Usa **Cambia la mappatura delle colonne** per correggere una proposta. Anche un alias esatto è solo una proposta su un’intestazione. Non conferma cosa significa la colonna per la tua attività. Usa **Non abbinata** per un campo facoltativo che non sai identificare. Non abbinare una colonna a più campi. Controlla decimali e codifica prima di modificare i valori. Dopo la scadenza della sessione, carica di nuovo gli originali. [F06]

## 7. Confrontare un listino con il negozio

Usala prima o dopo un’importazione che esegui con il tuo strumento. La fase dell’importazione etichetta solo la ricevuta. Non esegue importazioni e non ricostruisce il catalogo precedente. [F07]

Esempio (dati sintetici):
- Prima: Hai importato un listino sintetico con `SYN-A1` a `10.00`. Non sei sicuro che il negozio mostri adesso lo stesso prezzo.
- Dopo: Il rapporto mostra prima lo stato della lettura. Se il negozio mostra un altro prezzo per `SYN-A1`, il rapporto lo elenca come rilievo, insieme ai campi non confrontati.

**Prima di iniziare**
Decidi se A descrive una selezione o tutto il catalogo. La scelta del catalogo intero decide se la ricevuta segnala i prodotti inattesi. I prodotti senza SKU sono contati a parte. I nomi delle variazioni sono esclusi, perché WooCommerce li genera da padre e attributi. I due lettori, il lettore REST interno e il lettore del database, sono locali e usano lo stesso database. Se manca il secondo lettore, la copertura è parziale. [F07]

1. Scegli A in **File A (CSV, fino a 5 MB)**.
2. Scegli **Confronta con il negozio (sola lettura)**.
3. Seleziona **Carica i file**.
4. Conferma la chiave e le colonne supportate.
5. Controlla **Convenzione dei decimali del prezzo**; la modalità negozio parte dall’impostazione del negozio.
6. Scegli **Prima dell’importazione** o **Dopo l’importazione** in **Fase dell’importazione**.
7. Abilita **Il file descrive tutto il catalogo (segnala i prodotti inattesi)** solo quando è vero.
8. Seleziona **Confronta**.
9. Leggi stato, motivi, copertura ed esclusioni prima dei rilievi.
10. Scarica il rapporto locale e la ricevuta firmata proposta.

**Verifica**
Conferma la fase, il digest della sorgente, la mappatura e la copertura. Leggi **Prodotti senza SKU (non confrontati):**, la copertura delle pagine e **Campi non confrontati:**. Per uno SKU sintetico in dubbio, controlla i valori attuali di WooCommerce come osservazione separata in un momento successivo. Le modifiche fra le due osservazioni possono spiegare una nuova differenza. [F07]

**Se qualcosa va storto**
Indaga `conflict` o `stale` prima di ripetere il confronto. Con `conflict`, `stale`, `unknown` e `denied` i rilievi del confronto vengono svuotati e i totali diventano non calcolabili. Righe vuote in questi stati non approvano il catalogo. Per `partial` leggi i motivi. Il magazzino gestito dal padre indica il padre come origine. Attributi e campi personalizzati non supportati restano fuori da questo confronto. [F07]

## 8. Conservare e indagare le evidenze

Usala quando devi conservare la prova di un risultato o studiarlo riga per riga. Usa il CSV delle eccezioni per studiare le righe. Usa il JSON locale per il confronto completo. Usa una ricevuta firmata per controllare l’integrità della dichiarazione del nodo. Questi file hanno scopi diversi e regole di diffusione diverse. [F08]

Esempio (dati sintetici):
- Prima: Il campione mostra `15` eccezioni sullo schermo. Vuoi studiare solo i valori diversi e conservare la prova.
- Dopo: **Filtra per tipo** mostra una sola classe. **Tutti i tipi** mostra di nuovo tutte le `15`. Conservi insieme `eccezioni.csv`, `resoconto.json` e i file CSV originali.

**Prima di iniziare**
Il rapporto locale include nomi e valori completi. Le ricevute firmate omettono il contenuto dei nomi. La ricevuta data a un assistente sostituisce anche i riferimenti SKU con identificativi opachi, validi solo dentro quella ricevuta. Il download firmato della pagina e la risposta firmata per l’assistente mostrano parti diverse del risultato. Togliere solo i nomi non rende anonime le evidenze. [F08]

1. Apri **Eccezioni**.
2. Usa **Filtra per tipo** per guardare una sola classe.
3. Torna a **Tutti i tipi** prima di concludere sull’intero risultato.
4. Seleziona **Scarica le eccezioni CSV** per `eccezioni.csv`.
5. Seleziona **Scarica il resoconto locale JSON (non firmato)** per `resoconto.json`.
6. Seleziona **Scarica la ricevuta firmata JSON (nomi omessi)** quando è proposta.
7. Conserva i file CSV originali con i download.
8. Segui la sezione 12 per controllare una firma.

**Verifica**
Apri i file in locale. Controlla la release, i conteggi senza filtro e la riconciliazione. Il CSV delle eccezioni usa UTF-8 con indicatore dell’ordine dei byte, punto e virgola, celle fra virgolette e fine riga CRLF. I valori che iniziano come una formula ricevono un apostrofo per l’esportazione verso il foglio di calcolo. Quando conta, usa i valori sorgente nel JSON locale. [F08]

**Se qualcosa va storto**
Scarica prima che la sessione scada. Anche i risultati in cache richiedono i file temporanei dell’utente. Con `session_expired` carica di nuovo gli originali e confronta di nuovo. Il filtro cambia la vista, non il risultato. Per il supporto prepara una riproduzione sintetica invece di condividere un rapporto completo di produzione. [F08]

## 9. Preparare i file

| Campo | Obbligatoria | Esempio | Note |
|---|---|---|---|
| SKU → `chiave` | Sì | `SYN-A1` | Chiave di abbinamento; duplicati segnalati |
| Name → `nome` | No | `SYN-item-A` | Byte originali; nomi varianti esclusi nel negozio |
| Regular price → `prezzo` | No | `10.00` | Conferma i decimali |
| Stock → `scorta` | No | `2` | Intero; scorta dal padre con provenienza |
| Published → `stato` | No | `1` | Stato da confrontare, nessuna scrittura |
| Type → `tipo` | No | `simple` | Tipo prodotto, nessuna creazione |
| Parent → `padre` | No | `SYN-PARENT` | Il negozio risolve `id:` dai prodotti osservati |
| Sale price → `saldo` | No | `8.00` | Separato dal prezzo regolare |
| Date sale price starts → `inizio_saldo` | No | `2026-11-07T10:00:00Z` | Zona del sito per le date del confronto negozio |
| Date sale price ends → `fine_saldo` | No | `2026-11-08T10:00:00Z` | Prezzo effettivo dipende dall istante |

Il lettore sceglie virgola, punto e virgola o tabulazione contando le celle dell’intestazione letta. Un separatore fra virgolette non divide una cella. Le intestazioni devono esistere, essere uniche e non vuote. Ogni riga deve avere tante celle quante l’intestazione. Le righe vuote sono ignorate. Le celle fra virgolette su più righe conservano i riferimenti alle righe originali. [F09]

Usa UTF-8, con o senza indicatore dell’ordine dei byte. UTF-8 non valido avvia una conversione Windows-1252 con `iconv`. Altre codifiche non sono supportate. SHA-256 e numero di byte identificano i byte originali caricati, prima della conversione. Salvare di nuovo da un foglio di calcolo può cambiare virgolette, codifica, fine riga o decimali, anche se le celle sembrano uguali. [F09]

Conferma punto decimale con virgola per le migliaia, oppure virgola decimale con punto per le migliaia. I prezzi ammettono al massimo `2` cifre decimali e sono salvati in centesimi interi. Una cella vuota significa assente, non zero. Un valore leggibile anche con l’altra convenzione può essere ambiguo. Non viene corretto in silenzio. Le quantità ammettono numeri interi con segno. Valori malformati o fuori limite sono rifiutati. I totali limitati possono rendere `numeric_range_exceeded`. [F09]

Lo stato di pubblicazione trasforma `1`, `pubblicato`, `publish`, `published` in `publish`; `0`, `privato`, `private` in `private`; `-1`, `bozza`, `draft` in `draft`; `pending`, `in attesa` in `pending`. Sono forme per il confronto, non comandi di pubblicazione. Immagini, categorie, attributi, metadati e campi di spedizione non sono supportati. Sono esclusi o ignorati, come dichiarato. [F09]

## 10. Usare l'assistente configurato

Puoi chiedere a un assistente di intelligenza artificiale di lavorare con Catalog Guard per te. L’assistente raggiunge il tuo sito tramite un connettore che configuri tu. Puoi incontrare queste parole:

- Una ability è un’azione con un nome che il plugin offre a un connettore. Catalog Guard ne offre quattro.
- MCP (Model Context Protocol) è un modo comune con cui un assistente raggiunge queste azioni.
- Un modello linguistico di grandi dimensioni (LLM) è il modello di intelligenza artificiale dietro l’assistente.

Tutte le quattro abilities richiedono `manage_woocommerce`. Leggono lo stato, l’identità del nodo, la chiave pubblica e una ricevuta appena calcolata. I comandi che cambiano l’identità restano nella pagina e richiedono `manage_options`. L’ability dello stato non è pubblica per MCP. Le altre tre sono marcate pubbliche, nei limiti di ciò che il connettore espone e dell’autenticazione. [F10]

Richieste d'esempio:

- «Confronta questo CSV sintetico col negozio dopo l'importazione con `whole=false`; spiega stato ed esclusioni prima dei rilievi».
- «Leggi la chiave pubblica e verifica il firmatario di questa ricevuta; distingui integrità e freschezza».
- «Spiega `partial` e `conflict` con questa ricevuta sintetica senza modificare prodotti».

L’ability della ricevuta accetta testo CSV, mappatura, `decimal`, `whole`, `phase` e una `request` facoltativa. Non accetta percorsi, URL o risultati salvati della pagina. Ogni chiamata rilegge il negozio. Il suo limite CSV è `1048576` byte. Il [Riferimento tecnico](reference.md) definisce il suo schema chiuso. [F10]

Controlla diffusione e consenso prima che un connettore invii una ricevuta ridotta attraverso il tuo modello o un altro servizio. Il plugin non chiama modelli. Rifiuta un assistente che deduce la compatibilità con l’importatore da una firma, un’identità SKU globale da un riferimento opaco o la completezza da una lettura parziale. Una chiamata riuscita non equivale a uno stato di osservazione `verified`. [F10]

## 11. Leggere il risultato

| Stato | Significato | Non significa | Azione successiva |
|---|---|---|---|
| `verified` | Letture complete indipendenti concordano | Non verità del negozio | Leggi copertura e rilievi |
| `partial` | Evidenze o campi incompleti | Non accordo sui dati omessi | Leggi motivi ed esclusioni |
| `conflict` | Letture indipendenti discordano | Nessun valore scelto | Esamina fonti e cache |
| `stale` | Watermark cambiato durante la lettura | Non evidenza attuale | Esamina modifiche concorrenti e rileggi |
| `unknown` | Lettura non completata | Non controllo superato | Diagnostica errore della fonte |
| `denied` | Accesso alla fonte richiesta negato | Non assenza del prodotto | Ripristina accesso e rileggi |

Fra i motivi ci sono `pages_missing`, `single_observation`, `same_dependency`, `identity_ambiguous`, `field_excluded` e `permission_denied`. `combo_unknown` è un motivo di compatibilità, non uno stato a sé. La carta attuale della release non ammette combinazioni. Quindi un’osservazione può essere `verified` e portare comunque quel motivo. [F11]

Le eccezioni dei file comprendono valori diversi, chiavi solo in A o solo in B, chiavi duplicate, letture ambigue e valori illeggibili. I rilievi della ricevuta usano tipi strutturati ed evidenze. Un tipo ammesso dallo schema non è una promessa che ogni confronto lo produca. La riconciliazione spiega i totali per categoria. Non prova che gli abbinamenti siano corretti. Differenze che si compensano possono lasciare un totale uguale. [F11]

## 12. Verificare la ricevuta firmata

Ed25519 copre i byte canonici della ricevuta, tranne `signature.value`. Gli altri metadati della firma sono coperti. L’integrità non prova freschezza, revoca, ammissione, compatibilità con l’importatore o verità del negozio. L’accesso al database o il codice del sito possono esporre il materiale privato. [F12]

**Prima di iniziare**
Leggi i requisiti e i permessi nella sezione 3. Conserva la release completa e le evidenze originali che ti servono. [F03] [F04]

1. Conserva `ricevuta.json` originale e i byte del CSV richiamato.
2. Leggi `kat3x-catalog-guard/node-key` tramite il connettore autenticato.
3. Confronta nodo, identificativo della chiave e chiave pubblica decodificata con la ricevuta.
4. Segui il controllo dei byte canonici nel [Riferimento tecnico](reference.md).
5. Confronta SHA-256 e dimensione del CSV originale con `source_file`.
6. Carica la ricevuta nell’area di verifica della firma della pagina.
7. Seleziona **Controlla la firma**.
8. Leggi il messaggio. Poi valuta separatamente stato, copertura e richiesta.

**Verifica**
Un successo locale significa che la firma corrisponde alla chiave di questa installazione. La pagina non fornisce al verificatore i byte originali del CSV. `chiave_sconosciuta` può indicare una firma matematicamente valida fuori dall’insieme delle chiavi note. La rotazione sostituisce la chiave nota in locale. Se devi controllare ricevute più vecchie, conserva a parte evidenze affidabili della chiave pubblica. [F12]

Senza una sfida esterna la richiesta dice `plugin-locale`. Una richiesta `kernel` è controllata per struttura e calendario UTC. Non è controllata per emissione reale o uso precedente. Il verificatore che la chiede deve valutare freschezza e riuso. `build_digest` dichiara una build. Non prova quale codice PHP sia in esecuzione. [F12]

**Se qualcosa va storto**
Controlla sintomo, evidenza e rimedio nella sezione 14 prima di ripetere l’operazione. Conserva i file originali per confrontare il risultato. [F14]

### Gestire l'identità del nodo

**Prima di iniziare**
Leggi i requisiti e i permessi nella sezione 3. Conserva la release completa e le evidenze originali che ti servono. [F03] [F04]

1. Leggi **Identità del nodo** e il suo stato.
2. Per un cambio di indirizzo voluto dello stesso sito scegli **Mantieni la stessa identità**; per una copia separata scegli **Crea una nuova identità**.
3. Usa **Ruota la chiave di firma** quando sostituisci il firmatario.
4. Salva un **Riferimento del negozio** ammesso con **Salva il riferimento del negozio** quando serve.
5. Inserisci **Codice di ammissione** e scegli **Crea una richiesta di ammissione** solo con un codice del tuo processo di ammissione.
6. Rileggi lo stato del nodo e la chiave pubblica.

**Verifica**
Controlla identificativo del nodo, identificativo della chiave, `shop_ref` e stato rispetto alla tua scelta. Una nuova identità riporta `shop_ref` a `locale-non-ammesso` e ruota la chiave. La rotazione mantiene il nodo ma imposta `chiave_da_ammettere`. L’impronta dell’indirizzo rileva cambi di host, porta e percorso normalizzati. Non rileva ogni clone. Creare una richiesta di ammissione non invia nulla e non ammette il nodo. [F12]

**Se qualcosa va storto**
Controlla sintomo, evidenza e rimedio nella sezione 14 prima di ripetere l’operazione. Conserva i file originali per confrontare il risultato. [F14]

## 13. Dati e privacy

I caricamenti vanno in `kat3x-catalog-guard` sotto la cartella dei caricamenti di WordPress, con nomi casuali e file che bloccano l’accesso. Le regole di accesso Apache non funzionano su ogni hosting: l’amministratore deve controllare l’esposizione sul tuo server. Il plugin legge listini e dati del catalogo, non ordini o clienti. Non fa chiamate verso servizi esterni. [F13]

Il transient per utente è `kat3x_catalog_guard_` seguito dall’ID utente. Scade dopo `3600` secondi. I dati temporanei più vecchi sono rifiutati in lettura. La pulizia oraria di WP-Cron dipende dalle visite al sito, quindi la cancellazione reale può arrivare in ritardo. Un nuovo caricamento rimuove i dati temporanei della sessione precedente. I download non prolungano la conservazione. [F13]

Le tre opzioni salvate conservano il nodo, la chiave privata di installazione e una copia della chiave pubblica, con autoload disattivato. Gli amministratori del database o il codice del sito possono leggere il materiale privato. Proteggi backup e copie. Dai una nuova identità a una copia separata. Le ricevute omettono i nomi, ma possono restare lunghezze, classificazione, pseudonimi di nodo e negozio e altre evidenze. I riferimenti `prodotto:` della ricevuta per l’assistente valgono solo dentro quella ricevuta. Non sono identificativi globali. [F13]

I rapporti locali scaricati contengono nomi completi. Se usi l’assistenza, i servizi che hai configurato decidono diffusione e conservazione oltre la pulizia locale. La disinstallazione locale non revoca una registrazione esterna. La sezione 4 indica i limiti esatti della rimozione. [F13]

## 14. Risolvere i problemi per sintomo

| Sintomo/codice | Causa probabile | Evidenza | Rimedio | Limite |
|---|---|---|---|---|
| `file_too_large` | CSV oltre limite byte | Byte originali | Riduci sotto `5242880`; assistente `1048576` | Hosting può ridurre il limite |
| `row_limit_exceeded` | Troppe righe | Righe dati lette | Resta entro `10000` righe complessive | I confronti restano distinti |
| `mapping_invalid` | Abbinamento non valido | Chiave e colonne riutilizzate | Scegli colonne esistenti univoche | Alias sono proposte |
| `decimal_invalid` | Convenzione non supportata | Decimale selezionato | Scegli punto o virgola | Ambiguità da esaminare |
| `encoding_invalid` | Conversione fallita | Codifica originale | Esporta UTF-8 | Conserva byte originali |
| `encoding_unsupported` | Supporto conversione assente | Non-UTF-8 e iconv | Usa UTF-8 o controlla iconv | Non ogni codifica |
| `header_invalid` | Intestazione vuota o duplicata | Primo record CSV | Usa intestazioni uniche non vuote | Valgono virgolette CSV |
| `header_missing` | Intestazione assente | File vuoto | Aggiungi intestazione | Nome file non è intestazione |
| `row_width_invalid` | Numero celle diverso | Intestazione e riga quotata | Correggi virgolette e colonne | Celle multilinea ammesse |
| `identity_invalid` | Cella identità non valida | Valori SKU | Fornisci chiave prevista | Nessun abbinamento inventato |
| `session_expired` | Stato temporaneo scaduto | Età sessione e file | Ricarica originali e confronta | Risultato in cache insufficiente |
| `upload_invalid` | Caricamento incompleto | File e limiti hosting | Riprova file ammesso | Hosting può rifiutare prima |
| `woocommerce_unavailable` | Lettore non disponibile | WooCommerce attivo | Ripristina fonte poi rileggi | Nessuna fonte inventata |
| `numeric_range_exceeded` | Limite aritmetico superato | Grandezze selezionate | Controlla valori e copertura | Totali limitati |
| `load_check_failed` | Coppia release incoerente | File installati completi | Ripristina coppia coerente | CSV non ripara codice |
| `node_address_changed` | Impronta indirizzo cambiata | Stato nodo e sito previsto | Scegli identità uguale o nuova consapevolmente | Copie richiedono identità distinta |
| `key_invalid` | Chiave non valida o incoerente | Stato nodo/chiave | Valuta recupero o rotazione deliberata | Nessuna rigenerazione silenziosa in lettura |
| `shop_ref_invalid` | Formato riferimento non valido | Riferimento inserito | Usa formato del riferimento | Non nome visualizzato |
| `node_permission_denied` | Permesso amministrativo assente | `manage_options` | Usa amministratore autorizzato | Permesso lettura insufficiente |
| `admission_code_invalid` | Codice ammissione non valido | Codice del processo ammissione | Fornisci codice ammesso | Richiesta non è ammissione |
| `operation_failed` | Errore operazione non esposto | Fase e riproduzione sintetica | Riprova campione poi supporto | Input e path nascosti |

I messaggi usano codici fissi. Non ripetono celle, percorsi dei file o dettagli del trasporto. Sotto trovi i messaggi tradotti esatti della pagina. Se uno stato è `conflict` o `stale`, indaga la fonte. Non trattare un risultato vuoto come un’approvazione. Nomi tecnici degli errori e limiti interni dei guasti sono nel [Riferimento tecnico](reference.md). [F14]

| Messaggio visualizzato | Evidenza collegata | Recupero e limite |
|---|---|---|
| Non disponi del permesso per usare Catalog Guard. | `manage_woocommerce` | Controlla accesso, sessione o l’originale attendibile. Una firma valida non prova che il negozio sia corretto adesso. |
| La sessione è scaduta. Carica di nuovo i file. | `session_expired` | Controlla accesso, sessione o l’originale attendibile. Una firma valida non prova che il negozio sia corretto adesso. |
| Nodo non disponibile. Riattiva il plugin o controlla la chiave locale. | `node_invalid / key_invalid` | Controlla accesso, sessione o l’originale attendibile. Una firma valida non prova che il negozio sia corretto adesso. |
| Non è stato possibile completare l’operazione. Codice: | `operation_failed` | Controlla accesso, sessione o l’originale attendibile. Una firma valida non prova che il negozio sia corretto adesso. |
| La ricevuta non ha una firma. | `firma_assente` | Controlla accesso, sessione o l’originale attendibile. Una firma valida non prova che il negozio sia corretto adesso. |
| Il controllo della firma non ha potuto essere eseguito. | `non_verificabile` | Controlla accesso, sessione o l’originale attendibile. Una firma valida non prova che il negozio sia corretto adesso. |
| La firma non corrisponde alla ricevuta. | `firma_non_valida` | Controlla accesso, sessione o l’originale attendibile. Una firma valida non prova che il negozio sia corretto adesso. |
| Un contenuto di riferimento è cambiato. | `contenuto_cambiato` | Controlla accesso, sessione o l’originale attendibile. Una firma valida non prova che il negozio sia corretto adesso. |
| La chiave di firma non è conosciuta da questa installazione. | `chiave_sconosciuta` | Controlla accesso, sessione o l’originale attendibile. Una firma valida non prova che il negozio sia corretto adesso. |
| La firma corrisponde alla chiave di questa installazione. Questo non attesta l’attualità dei dati né la verità del negozio. | `firma_valida` | Controlla accesso, sessione o l’originale attendibile. Una firma valida non prova che il negozio sia corretto adesso. |

## 15. Domande frequenti

### Corregge le differenze?
No. Legge e confronta. Decidi tu se e come intervenire, nel tuo modo di lavorare abituale. [F15]

### Solo SKU è obbligatorio?
Sì. I campi facoltativi richiedono abbinamenti. Se manca qualcosa da cui dipendono, i totali collegati non sono calcolabili. [F15]

### Verified significa importazione riuscita?
No. Riguarda l’accordo fra le letture e la copertura. Non riguarda come è andato un importatore né la correttezza commerciale. [F15]

### Posso confrontare una selezione?
Sì. Lascia disattivata la scelta del catalogo intero quando il file è un sottoinsieme. I rilievi sui prodotti inattesi nella ricevuta dipendono da questa scelta. [F15]

### Perché download firmati e non firmati differiscono?
Hanno scopi e regole di esportazione diversi. Il JSON locale conserva tutti i dettagli del confronto. Le ricevute firmate li riducono. La ricevuta per l’assistente sostituisce anche i riferimenti SKU. [F15]

### Serve un assistente?
No. La pagina funziona senza modelli. L’assistenza facoltativa richiede connettore, autenticazione e consenso configurati da te. [F15]

### Cosa succede copiando il sito?
La copia del database può contenere il vecchio nodo e il vecchio firmatario. Crea una nuova identità per una copia separata, poi rileggi i dati del nodo e della chiave. Un cambio di indirizzo può bloccare la firma finché non lo risolvi. [F15]

### L'eliminazione revoca il firmatario fuori dal sito?
No. La disinstallazione rimuove le opzioni locali. La revoca esterna e il controllo delle ricevute più vecchie sono processi separati. [F15]

## 16. Compatibilità e limiti

La carta dichiara provati WordPress `7.1.3` e WooCommerce `11.2.1`. I minimi sono WordPress `6.9` e PHP `8.1`. Il banco di release esegue il Guard da solo, la sonda di coesistenza ed entrambi caricati insieme. Questo non copre ogni combinazione di tema, estensione, hosting o importatore. La lista delle combinazioni ammesse è vuota; `combo_unknown` non è un’approvazione. [F16]

L’attivazione di rete è rifiutata. L’abbinamento usa lo SKU, non il nome. Nomi delle variazioni e attributi sono esclusi dal confronto con il negozio. Un database comune, modifiche fatte nello stesso momento e una cache REST vecchia possono limitare le due letture. Senza `intl` restano le differenze Unicode originali. [F16]

Limite CSV della pagina: `5242880` byte per file. Limite CSV per l’assistente: `1048576` byte. Righe di dati: `10000`, sommate sui due file. L’hosting può imporre limiti di caricamento più bassi. Dividere un file o ripetere una lettura non unisce i rapporti in uno storico completo. [F16]

## 17. Versione e supporto

Questa guida documenta la `0.5.1`. Leggi il changelog nel `readme.txt` della stessa release. Per il supporto indica release, fase, codice d’errore fisso, stato e campi esclusi, con una riproduzione sintetica. Non condividere materiale della chiave privata né un rapporto completo di produzione. [F17]

Usa il forum di supporto della scheda WordPress.org del plugin quando disponibile. Questo non afferma che la release sia già pubblicata lì. Aiuto sulla piattaforma in [Plugin WordPress](https://wordpress.org/plugins/) e [Documentazione WooCommerce](https://woocommerce.com/documentation/). [F17]
