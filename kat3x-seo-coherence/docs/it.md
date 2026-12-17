# Kat3x SEO Coherence · 0.1.4

Legge ciò che le pagine del tuo sito pubblicano per i motori di ricerca e gli assistenti, e segnala all'amministratore dove si contraddicono. Non cambia niente sul tuo sito.

## 1. Il problema

Un sito può dire due cose diverse ai motori di ricerca e agli assistenti IA senza che nessuno se ne accorga. Due plugin stampano due indirizzi principali per la stessa pagina, le stesse domande compaiono due volte nei dati strutturati, oppure un file robots.txt chiude tutto il sito. Ogni pezzo da solo sembra giusto; insieme si contraddicono.

## 2. La soluzione

Il plugin legge ciò che una pagina del tuo sito stampa, e due file del sito, e ti dice in parole chiare dove non sono d'accordo. Non corregge niente: ogni problema arriva col rimedio detto a parole, e decidi tu.

**Esempio**

**Prima**
Il tuo tema stampa un indirizzo principale per la pagina "SYN-PAGINA-1" e un plugin SEO ne stampa un secondo. Nessuno lo vede, perché la pagina sembra uguale.

**Dopo**
Il rapporto dice "Questa pagina dichiara 2 indirizzi principali diversi" (in inglese "This page declares 2 different main addresses") e suggerisce di lasciare un solo plugin a stamparlo.

**La lingua del rapporto.** Lo ZIP del plugin porta solo il modello delle traduzioni. In italiano il rapporto arriva col pacchetto lingua italiano (da translate.wordpress.org, o il file che ti diamo noi per le prove). Senza il pacchetto lingua il rapporto è in inglese: questa guida cita le frasi in italiano con l'inglese accanto.

## 3. Cosa controlla

| Controllo | Cosa legge | Quando segnala un problema |
|---|---|---|
| LS-16 robots.txt | il file `robots.txt` nella cartella del sito, o quello che WordPress costruisce quando il file non c'è; dice anche se nomina una mappa del sito (riga `Sitemap:`) | solo quando a tutti i lettori si chiede di non leggere nessuna pagina (`Disallow: /` o `Disallow: /*` per `User-agent: *`, senza un `Allow: /` nello stesso gruppo); chiudere una cartella, per esempio `/api/` o `/_next/`, non è un problema. Con il sito in una sottocartella del dominio dice **Non visto** (vedi la sezione 6) |
| LS-18 llms.txt | un file `llms.txt` nella cartella del sito, e se Kat3x Store GEO serve il suo elenco | quando lo servono due fonti; nessun llms.txt è solo una nota |
| LS-01 indirizzo principale | i collegamenti `canonical` nella testa della pagina | nessuno (avviso), lo stesso due volte (avviso), due diversi (errore) |
| LS-02 indirizzo principale | l'indirizzo principale confrontato con la pagina che hai aperto | quando porta a un'altra pagina (avviso) |
| LS-04 e LS-05 dati strutturati | i blocchi JSON-LD della pagina | un blocco che non si può leggere (errore); lo stesso elemento in blocchi diversi (errore per pagine, domande e prodotti, avviso per gli altri tipi) |
| LS-08 domande visibili | domande e risposte dei dati strutturati, cercate nel testo della pagina; anche le domande collegate per `@id` nello stesso blocco, come le scrivono alcuni plugin SEO. Se le trova tutte, il rapporto dice quante ne ha lette, per esempio «Le 3 domande dei dati strutturati sono anche nel testo della pagina.» (“The 3 questions in the structured data are also in the page text.”). Con una sola domanda dice «La domanda dei dati strutturati è anche nel testo della pagina (1 domanda letta).» (“The 1 question in the structured data is also in the page text.”) | quando le persone non vedono una domanda o la sua risposta (errore). Apostrofi, virgolette, trattini e puntini tipografici contano come quelli dritti. Se un elemento delle domande non si può leggere, dice **Non visto** e quanti sono, mai "nessuna domanda" |

## 4. Passi

1. Installa lo ZIP della release su un sito con PHP 8.1 o successivo e WordPress 6.9 o successivo. WooCommerce non serve.
2. Attiva il plugin su un sito. L'attivazione su tutta la rete è rifiutata.
3. Come amministratore, apri Strumenti > Kat3x SEO Coherence.
4. In **Leggi una pagina**, apri una delle pagine dell'elenco. La pagina si apre come sempre.
   **Scrivi l'indirizzo** di una pagina che non è nell'elenco nel campo "Oppure scrivi l'indirizzo di una pagina di questo sito" (in inglese "Or write the address of a page of this site") e premi "Controlla l'indirizzo" ("Check the address"). Il plugin accetta solo indirizzi del tuo sito, con lo stesso indirizzo all'inizio, e ti dà il collegamento per aprirla; non scarica niente.
5. Torna a Strumenti > Kat3x SEO Coherence e leggi il **Rapporto**.

**Verifica**
La riga "Ultima pagina letta" mostra l'indirizzo che hai aperto e l'ora in UTC, e la tabella ha una riga per ogni controllo.

## 5. Leggere il risultato

| Esito | Cosa significa | Cosa NON significa |
|---|---|---|
| **Nessun problema visto** | il controllo ha letto la sua fonte e non ha trovato contraddizioni | che i motori di ricerca useranno la pagina in un certo modo |
| **Da controllare** | il controllo ha trovato una contraddizione; la riga dice quale e suggerisce un rimedio | che la pagina sia rotta per i visitatori |
| **Non visto** | la fonte non si è potuta leggere; la riga dice perché | un controllo superato: non è stato controllato niente |
| **Non applicabile** | il controllo ha letto la sua fonte e non c'era niente da controllare: LS-02 senza indirizzo principale, LS-04 e LS-05 senza blocchi di dati strutturati, LS-08 senza domande frequenti nei dati strutturati | che la pagina sia a posto: su quel punto non c'era niente da confrontare |

Senza il pacchetto lingua italiano gli esiti si leggono in inglese: Nessun problema visto = No problem seen, Da controllare = To check, Non visto = Not seen, Non applicabile = Not applicable.

La colonna **Gravità** dice **Errore** quando il sito dice due cose che si contraddicono, **Avviso** per una probabile incoerenza da guardare, e **Nota** per un'informazione.

## 6. Cosa non fa e limiti noti

- Non scrive titoli, indirizzi principali, mappe del sito, robots.txt, dati strutturati o llms.txt, e non cambia le impostazioni di altri plugin.
- Il plugin non si collega a internet.
- Legge una pagina alla volta, aperta da un amministratore. La pagina letta è quella che riceve un amministratore collegato, con la barra degli strumenti spenta per quella sola richiesta; un visitatore anonimo può ricevere una pagina diversa.
- Ciò che il server web o una CDN cambiano dopo WordPress non si vede. Una pagina servita da una cache senza PHP non viene letta.
- In questa versione i plugin SEO non sono riconosciuti per nome. Il rapporto dice cosa stampa la pagina, chiunque lo stampi.
- Un llms.txt servito da un altro plugin, o dal server web senza un file, non si vede.
- Se WordPress sta in una sottocartella del dominio (per esempio `https://example.test/sito/`), il robots.txt che i motori leggono è quello della radice del dominio, che il plugin lascia da controllare a mano. LS-16 dice **Non visto** e spiega «e questo plugin non lo legge, perché non si collega a internet.» (“and this plugin does not read it, because it does not connect to the internet.”). Per LS-18 invece un file `llms.txt` nella cartella del sito è ammesso: il rapporto dice che non sta alla radice del dominio e che alcuni lettori potrebbero cercarlo solo lì.

## 7. Dati e privacy

Il plugin tiene una sola opzione, `kat3x_seo_coherence_lettura`, col riassunto dell'ultima pagina letta: ora, indirizzo, conteggi e tipi, al più cinque indirizzi e al più 16 KB. Non è caricata in automatico. Non si salvano testi delle pagine, commenti o dati dei visitatori. La disinstallazione del plugin toglie l'opzione. L'attivazione salva anche le opzioni dell'identità del nodo locale del codice comune dei plugin; la disinstallazione le toglie.

## 8. Risoluzione dei problemi

| Sintomo | Causa probabile | Come confermarla | Rimedio |
|---|---|---|---|
| Ogni controllo della pagina dice **Non visto** | non è stata ancora letta nessuna pagina | manca la riga "Ultima pagina letta" | apri una pagina da **Leggi una pagina** |
| Un controllo della pagina dice "troppo grande per leggerla intera" | la pagina supera 2 MB | il sorgente della pagina supera 2 MB | leggi una pagina più leggera; questa versione legge pagine fino a 2 MB |
| Il rapporto non cambia dopo aver aperto una pagina | la pagina è arrivata da una cache e PHP non ha girato | l'ora in "Ultima pagina letta" è più vecchia | apri di nuovo la pagina dopo aver svuotato la cache, o escludi dalla cache gli utenti collegati |
| Non hai il permesso di leggere questo rapporto. | l'utente non ha `manage_options` | la voce del menu non c'è | usa un account di amministratore |
| LS-16 dice **Non visto** e parla di una sottocartella | il sito sta in una sottocartella del dominio | l'indirizzo del sito in Impostazioni > Generali finisce con una cartella | controlla a mano il robots.txt della radice del dominio |
| LS-08 dice **Non visto** e conta degli elementi che non si leggono | un elemento delle domande dei dati strutturati porta a una domanda che non è nella pagina, o è vuoto, o è di un altro tipo | il messaggio dice quanti sono | segnalalo all'autore del plugin che stampa le domande |
| "Questo indirizzo non è una pagina di questo sito." | l'indirizzo scritto nel campo è di un altro sito | l'inizio dell'indirizzo è diverso da quello del tuo sito | scrivi l'indirizzo di una pagina del tuo sito |

## 9. Domande frequenti

### Corregge quello che trova?

No. Legge e riferisce, e descrive il rimedio a parole.

### I visitatori vedono qualche differenza?

No. Senza il collegamento dell'amministratore non si aggancia niente e la pagina esce uguale.

### Chi può vedere il rapporto?

Solo gli utenti con `manage_options`.

### Contatta qualche servizio?

No. Legge la pagina mentre WordPress la manda, e i due file dalla cartella del sito o da WordPress.

### Funziona col mio plugin SEO?

Legge ciò che la pagina stampa, chiunque lo stampi. Questa versione è stata provata su un sito di prova senza plugin SEO di terzi, e con pezzi di pagine stampati da un plugin SEO in una prova sul campo, usati come file di prova. Non riconosce i plugin SEO per nome.

### Che cos'è la riga in fondo al rapporto?

Un promemoria di che cosa è il rapporto: dice cosa è stato letto sul tuo sito, non come lo useranno i motori di ricerca o gli assistenti.

## 10. Versione e supporto

Questa guida documenta la versione 0.1.1. Le modifiche sono nel Changelog del readme. Il supporto è sul forum della pagina del plugin su wordpress.org.
