# Kat3x Store GEO · 0.1.3

Un breve elenco di lettura per gli assistenti IA, all'indirizzo `/llms.txt`, a partire dai prodotti approvati in Store Catalog.

## 1. Il problema

Un assistente IA che visita il tuo negozio non sa quali pagine vale la pena leggere. Può leggere una bozza, una guida vecchia o un prodotto che non vendi più, e ripeterlo ai tuoi clienti.

## 2. La soluzione

Il plugin prepara `/llms.txt` partendo dai prodotti approvati in Store Catalog con una pagina pubblica in WooCommerce. L'elenco mostra indirizzo, lingua e versione di ciascuna voce. Di norma, una persona rivede e approva l'elenco prima che vada online. Le guide non sono collegate in questa versione.

**Esempio**

**Prima**
Ritiri il prodotto "Kit stampante di etichette". La sua pagina compare ancora in vecchi elenchi, e gli assistenti continuano a indicarla ai clienti.

**Dopo**
Il prodotto esce dalla prossima anteprima. Dopo l'approvazione, il vecchio indirizzo può rispondere 410 per indicare che la pagina è stata rimossa. Se è cambiato solo l'indirizzo, può portare il visitatore a quello nuovo.

## 3. Passi

1. Installa prima lo ZIP della release su una copia di prova del negozio. Servono PHP 8.1, WordPress 6.9 o successivo e WooCommerce.
2. Attiva Store Catalog e poi Store GEO sullo stesso sito. Attiva i permalink personalizzati (Impostazioni > Permalink) affinché WordPress riceva l'indirizzo `/llms.txt`.
3. Da amministratore, apri WooCommerce > Indice per gli assistenti IA.
4. Verifica che i prodotti siano collegati, poi premi **Prepara un'anteprima** e controlla che cosa aggiunge o toglie.
5. Premi **Approva e pubblica**. L'approvazione è registrata prima che la nuova versione vada online.
6. Apri `tuo-sito/llms.txt` per vedere l'elenco approvato. GEO risponde 404 se il sito è ancora senza una versione approvata. Un elenco già online resta in servizio fino a una nuova pubblicazione.
7. Per tornare indietro, premi **Torna a questa versione** accanto a una versione precedente. Torna online il testo esatto di quella versione.

## 4. Che cosa si controlla prima che una versione vada online

- Ogni voce è ricontrollata con WordPress: pubblicata, non privata, non protetta da password, visibile nel catalogo.
- Ogni prodotto ha bisogno di un'approvazione in Store Catalog.
- I titoli non possono aggiungere link o titoli all'elenco.
- Il testo deve essere UTF-8 valido e non contenere frasi vietate (per esempio la promessa di essere citati per primi).
- Se un controllo fallisce, o una fonte non risponde, la versione online resta online.

## 5. Impostazioni che puoi cambiare più avanti

Queste impostazioni sono state scelte per partire subito. Si possono confermare o cambiare più avanti, ognuna in un solo punto, con un filtro di WordPress. La schermata di amministrazione mostra il valore in vigore e il nome del filtro.

| Impostazione | Valore adesso | Filtro |
|---|---|---|
| Approva una persona, mai un assistente | sì | `kat3x_store_geo_approvazione_per_assistenti` (solo `false` nella 0.1) |
| `/llm.txt` porta a `/llms.txt` | 301 | `kat3x_store_geo_alias_llm_txt` (`301` o `nessuno`) |
| `llms-full.txt` | non pubblicato | `kat3x_store_geo_llms_full_txt` (solo `false` nella 0.1) |
| Guide superate nell'elenco | no | `kat3x_store_geo_guide_stantie_nell_indice` |
| Listini di altri venditori | no | `kat3x_store_geo_prezzi_di_terzi` |
| Risposta per una pagina ritirata | 410 | `kat3x_store_geo_risposta_url_ritirato` (`410` o `404`) |
| Lettori rifiutati | nessuno | `kat3x_store_geo_agenti_bloccati` (elenco di nomi di lettori) |
| Un altro plugin o un file serve già `/llms.txt` | farsi da parte e dirlo | `kat3x_store_geo_altro_indice` (`farsi_da_parte` o `servire`) |
| Chi approva | amministratori (`manage_options`) | `kat3x_store_geo_permesso_approvatore` |
| Lingue | en, it, de, fr, es; ripiego en | `kat3x_store_geo_registro_lingue` |
| Pubblicazione automatica dopo un evento del Catalog | spenta di default | `kat3x_store_geo_pubblicazione_automatica_da_eventi` |
| Versioni precedenti conservate | 10 | `kat3x_store_geo_revisioni_conservate` (da 2 a 50) |

Esempio: uno sviluppatore aggiunge questa riga a un piccolo plugin del sito per rispondere 404 invece di 410:

```php
add_filter('kat3x_store_geo_risposta_url_ritirato', fn() => 404);
```

Un valore che non ha la forma attesa è ignorato: resta in vigore il valore di adesso, e la schermata lo dice.

## 6. Lingue

L'elenco mostra i prodotti nelle lingue disponibili e supportate da GEO. Le voci in lingue non supportate restano fuori. Una richiesta per una lingua registrata senza voci può ricevere la lingua di ripiego, indicata nella risposta.

## 7. Limiti

- Il plugin non scrive guide, prodotti, prezzi o ordini, e non traduce.
- Non crea la mappa del sito (sitemap), robots.txt, i dati strutturati o i collegamenti fra le lingue; controlla che siano d'accordo con l'elenco. Un cambio: le pagine protette da password restano fuori dalla mappa del sito di WordPress, perché non sono pubbliche.
- Non promette niente su che cosa un assistente leggerà, citerà o consiglierà.
- Non manda niente a nessun servizio esterno.
- Store GEO legge le voci approvate da Store Catalog quando è attivo. Le guide restano fuori da questa versione.
- Se due persone pubblicano nello stesso istante, la seconda pubblicazione è rifiutata e va preparata di nuovo.
- Un vero file `llms.txt` nella cartella del sito è servito dal server web prima di WordPress; in quel caso il plugin si fa da parte.

## 8. Togliere il plugin

Disattivalo e cancellalo dalla pagina Plugin. La cancellazione toglie ogni opzione del plugin: versioni, puntatore, ricevute ed eventi.

## 9. Nomi tecnici (per gli sviluppatori)

Letture pubbliche: `kat3x-store-geo/geo-public-index-read` (lo stesso contenuto di `/llms.txt`), `kat3x-store-geo/geo-publication-status`; anteprima per chi approva: `kat3x-store-geo/geo-preview`. WP-CLI: `wp kat3x-geo stato|anteprima|approva|ritorna <versione> --user=<amministratore>`. Eventi prodotti: `geo_index_candidate_built`, `geo_index_published`, `geo_index_publish_failed`, `geo_index_rolled_back`, `geo_url_retired`, `geo_publication_approved`. Store GEO riceve gli eventi di Store Catalog tramite `kat3x_store_catalog_evento`. Le fonti entrano col filtro `kat3x_store_geo_fonti`. Di norma gli eventi preparano una versione da approvare.
