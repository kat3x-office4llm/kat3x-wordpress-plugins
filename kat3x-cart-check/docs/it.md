# Kat3x Cart Check · 0.1.0

Prova un carrello in memoria e spiega prezzo, coupon, tasse e spedizione passo per passo, con la fonte di ogni passo. Non crea ordini.

## 1. Il problema

Un cliente paga una cifra diversa da quella che ti aspetti, e nessuno sa dire quale regola l'ha cambiata. Un coupon, un'aliquota, una zona di spedizione o un altro plugin possono cambiare il conto, e la cassa mostra solo il risultato.

## 2. La soluzione

Componi un carrello di prova dalla bacheca. Il plugin fa il conto in memoria, passo per passo, e per ogni passo ti dice da dove viene il numero. Non crea ordini, non salva carrelli, non riserva scorte e non manda email.

**Esempio**

**Prima**
Un carrello con due prodotti sintetici da 10,00 EUR e il coupon «syn10» (10%) costa 27,94 EUR alla cassa, e tu ti aspettavi 26,00 EUR.

**Dopo**
Il rapporto dice: prezzo 10,00 per unità, coupon −2,00, tassa per l'Italia 3,96, tariffa di spedizione 4,90 con la sua tassa 1,08, totale 27,94. La differenza dall'atteso è +1,94: rileggi la spedizione e le tasse.

**La lingua del rapporto.** Lo ZIP del plugin porta solo il modello delle traduzioni. In italiano il rapporto arriva col pacchetto lingua italiano (da translate.wordpress.org). Senza il pacchetto lingua il rapporto è in inglese: questa guida cita le frasi in italiano con l'inglese accanto.

## 3. Cosa controlla

* **Prezzo del prodotto e della variazione** (Product price), come lo usa WooCommerce. Se un altro componente cambia il prezzo, vedi la differenza; la regola che l'ha fatto è «Non visto» (Not seen): il plugin non indovina il nome di un plugin.
* **Ruolo della prova** (Role of the test): se un altro plugin può cambiare i prezzi per ruolo, il prezzo di un altro ruolo è «Non visto», perché si leggerebbe solo entrando con quel ruolo.
* **Coupon** (Coupon): valido, scaduto, sotto o sopra i limiti di spesa, o che non copre i prodotti della prova.
* **Tasse** (Taxes) per il Paese di destinazione, con prezzi inseriti senza tasse.
* **Pacchi e tariffe di spedizione** (Packages, Shipping rate) per la zona: tariffa fissa, spedizione gratuita, ritiro in negozio; il motivo se una tariffa sparisce; la differenza fra indirizzo incompleto e destinazione senza tariffe.
* **Totale** (Total) e **differenza dal totale atteso** (Expected total) che scrivi tu.
* **Cassa** (Checkout): se il negozio usa la cassa classica o la cassa a blocchi, dalla pagina della cassa.
* **Confronto con WooCommerce**: lo stesso carrello lo calcola anche WooCommerce, su un carrello che vive solo in memoria, senza sessione e senza cookie. Se i due conti non coincidono, vedi la differenza al suo passo, come «Da controllare» (Needs review), senza nome di plugin.
* **Controllo di sola lettura** (Read-only check): durante la prova il plugin blocca e conta ogni scrittura nel database, richiesta di rete ed email.

## 4. Passi

1. Apri **WooCommerce > Kat3x Cart Check** con un utente che ha manage_options.
2. Scrivi l'ID del prodotto (lo trovi nell'elenco dei prodotti) e la quantità; per un prodotto variabile scrivi anche l'ID della variazione.
3. Scegli il Paese di destinazione e, se vuoi, un coupon, il ruolo della prova e il totale atteso.
4. Premi **Fai la prova** (Run the test). Se vuoi conservare il riassunto, premi **Fai la prova e conserva il riassunto** (Run the test and keep its summary).

**Verifica**
Sotto il modulo compare una tabella: un passo per riga, col risultato, cosa ha trovato il plugin, la fonte e cosa puoi fare.

## 5. Leggere il risultato

Ogni passo ha uno di quattro risultati:

* **Nessun problema visto** (No issue seen): la fonte è stata letta e il passo torna.
* **Da controllare** (Needs review): il plugin ha visto una differenza, per esempio dal totale atteso o fra il suo conto e quello di WooCommerce.
* **Non visto** (Not seen): la fonte non si è potuta leggere; il motivo è scritto accanto. Un valore mancante resta vuoto: non diventa zero.
* **Non applicabile** (Not applicable): la fonte è stata letta e il passo non riguarda questo carrello, per esempio un carrello senza spedizione.

In fondo c'è ogni volta la stessa riga: «Questo è il conto fatto con le regole che il plugin ha potuto leggere. Non è il prezzo che la cassa addebiterà.» (This is the calculation made with the rules the plugin could read. It is not the price the checkout will charge.)

## 6. Cosa non fa e limiti noti

* Fa il conto con le regole che riesce a leggere. Una regola di un altro plugin che non si lascia leggere esce come «Non visto».
* Non è il prezzo che la cassa addebiterà: la cassa vera può dipendere dal cliente, dalla sessione e da plugin che agiscono solo al pagamento.
* In questa versione sono «Non visto»: prezzi inseriti con le tasse incluse, aliquote composte, formule nel costo delle spedizioni, coupon con limiti per categoria, email o cliente, e metodi di spedizione di altri plugin.
* Per i pochi millesimi di secondo della prova il plugin blocca anche le scritture degli altri plugin. Una cache a oggetti su un server (Redis, Memcached) resta fuori dal controllo.
* Il carrello di prova è dell'amministratore: i clienti e i loro carrelli non vengono toccati.

## 7. Dati e privacy

Il plugin scrive una sola opzione, kat3x_cart_check_ultima_prova, e solo quando premi «conserva»: i passi, i risultati, le fonti e il Paese della prova. Non conserva codici coupon, CAP, città o dati di clienti. Non è caricata in automatico, è al massimo 32 KB e si cancella quando disinstalli il plugin. Il plugin non fa richieste di rete.

## 8. Risoluzione dei problemi

* **«Alcuni campi non sono validi»** (Some fields are not valid): controlla gli ID dei prodotti, le quantità (da 1 a 100) e il totale atteso (solo numeri, con la virgola o il punto).
* **«Mancano dati per cercare le tariffe»** (More information is needed to look up shipping rates): scegli il Paese; se le impostazioni chiedono l'indirizzo completo, scrivi anche provincia, CAP e città.
* **«Scegli la tariffa di spedizione della prova»** (choose the shipping rate of the test): nella zona ci sono più tariffe; scrivi quella da usare, per esempio flat_rate:3.
* **«La prova si è fermata»** (This test stopped after an attempted change was detected): un componente ha provato a scrivere durante la prova; la scrittura è stata bloccata. Rifai la prova su una copia del sito.

## 9. Domande frequenti

### Crea ordini o cambia il negozio?
No. Il conto è in memoria. L'unica cosa che il plugin scrive è il riassunto dell'ultima prova, e solo se lo chiedi.

### Chi può fare la prova?
Solo chi ha manage_options. Uno Shop Manager senza manage_options non vede la pagina, e anche le due letture per gli assistenti chiedono lo stesso permesso.

### Mi dice quanto pagherà il cliente?
No. Ti dice cosa ha calcolato con le regole che ha potuto leggere, e dove non ha potuto leggere.

### Funziona col mio plugin di sconti o di spedizioni?
Questa versione è stata provata su un negozio di prova senza plugin di terzi, con piccoli filtri che imitano le loro regole. Una regola di un altro plugin si vede come differenza al suo passo, senza nome, oppure come «Non visto».

## 10. Versione e supporto

Kat3x Cart Check 0.1.0. Per le domande usa il forum del plugin su WordPress.org.
