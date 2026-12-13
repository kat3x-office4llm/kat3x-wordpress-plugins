# Kat3x License Updates Bridge · 0.1.2

Una guida per la persona che gestisce il negozio.

## Il problema che risolve

Un cliente ha comprato un plugin nel tuo negozio. Più avanti chiede: "Il mio acquisto è ancora valido? Che cosa posso scaricare? C'è un aggiornamento per il mio sito?" Senza aiuto rispondi a mano, ordine per ordine.

Questo plugin risponde al posto tuo. Il cliente che ha fatto l'accesso vede solo quello che ha comprato: se il diritto è attivo, quale release può scaricare e se c'è un aggiornamento in attesa. Quando rimborsi o annulli un ordine, nuovi download e aggiornamenti si fermano per quell'ordine.

Esempio: un cliente compra un plugin il 1° marzo. Fino al 1° marzo dell'anno dopo può scaricarlo e ricevere gli aggiornamenti. Il 10 maggio rimborsi l'ordine. Da quel momento non può più scaricarlo né ricevere aggiornamenti. La copia già installata sul suo sito continua a funzionare.

## Che cosa serve

- WordPress 6.9 o successivo, PHP 8.1 o successivo, WooCommerce.
- Un sito. L'attivazione su tutta la rete è rifiutata.
- Ogni plugin che vendi è un prodotto scaricabile in WooCommerce, coi file della sua release allegati.

## Uso di tutti i giorni

1. Vendi il plugin come sempre. Quando l'ordine è pagato, il diritto parte da solo.
2. Rimborsa un ordine intero, o annullalo: finisce il diritto di ogni riga.
3. Rimborsa solo alcune righe: finiscono solo quelle righe. Le altre righe continuano a funzionare.
4. Dopo 12 mesi il diritto finisce. Un rinnovo è un nuovo ordine.
5. Il tuo cliente trova link di download nuovi in Il mio account > Download. Ogni link vale 24 ore.

## Pubblicare una nuova release

Può farlo solo un amministratore, da WooCommerce > Licenze e aggiornamenti.

1. Aggiungi il file della release al prodotto.
2. Registra la release con la sua impronta firmata. Un file che non corrisponde alla sua impronta è rifiutato. Una costruzione di prova è rifiutata.
3. Approva la release.
4. Pubblicala. Se qualcosa non va lungo la strada, i clienti tengono la release precedente.
5. Se una release crea problemi, scegli "Torna alla release precedente".

## Le impostazioni provvisorie

Questi valori sono stati fissati l'8 novembre 2026 perché il negozio possa partire. Il titolare e la persona che gestisce il negozio possono cambiarli più avanti. Ogni valore sta in un solo punto, e cambiarlo non richiede una nuova versione del plugin.

| Che cosa | Valore oggi | Che cosa vuol dire |
|---|---|---|
| Motore dei diritti | WooCommerce | Decidono i prodotti scaricabili e i permessi di download. |
| Rimborso totale, annullamento, storno | il diritto finisce | Per ogni riga di quell'ordine, download e aggiornamenti. Uno storno conta quando il tuo plugin di pagamento lo registra come rimborso o annullamento. |
| Rimborso parziale | solo le righe rimborsate | Un rimborso di un importo senza righe non fa finire niente. |
| Durata | 12 mesi | Contati dalla data del pagamento. |
| Periodo di tolleranza | nessuno | Il giorno dopo la fine, download e aggiornamenti si fermano. |
| Siti | nessuna chiave per sito | Il diritto appartiene all'account del cliente. |
| Chi approva le release | il titolare del negozio | In WordPress: un amministratore. |
| Link di download | 24 ore | Il mio account ne dà sempre uno nuovo. |
| Plugin gratuiti su wordpress.org | non serviti qui | Per esempio Kat3x Catalog Guard si aggiorna da wordpress.org. |
| Chiavi fidate delle release | nessuna per ora | Aggiungi la chiave pubblica che firma le tue release prima della prima release. |

## Come cambiare un'impostazione (per uno sviluppatore)

Ogni impostazione ha un filtro WordPress che si chiama `kat3x_license_updates_bridge_` seguito dal nome dell'impostazione. Metti il filtro in un piccolo plugin del sito, non in questo plugin. Esempio: dare 24 mesi invece di 12.

```php
add_filter( 'kat3x_license_updates_bridge_durata_mesi', static fn() => 24 );
```

| Nome dell'impostazione | Valore oggi |
|---|---|
| `motore` | `woocommerce_core` |
| `stati_che_tolgono_il_diritto` | `['refunded', 'cancelled']` |
| `rimborso_parziale` | `solo_righe_rimborsate` |
| `durata_mesi` | `12` |
| `grazia_giorni` | `0` |
| `chiavi_per_sito` | `false` |
| `approva_release` | `founder` |
| `permesso_approvazione` | `manage_options` |
| `validita_link_ore` | `24` |
| `prodotti_canale_wordpress_org` | `['kat3x-catalog-guard']` |
| `chiavi_fidate_release` | `[]` (chiavi pubbliche Ed25519 in base64) |

Un filtro che rende un valore di un altro tipo è ignorato, e resta il valore di oggi.

## Che cosa il plugin non fa

- Non crea chiavi di licenza e non conta le attivazioni per sito.
- Non contatta mai un server esterno. Non serve nessun account presso un servizio esterno.
- Non toglie un plugin già installato sul sito di un cliente.
- Non fissa i prezzi. I prezzi restano in WooCommerce.

## Che cosa tiene sul tuo sito

- Due tabelle: `{prefix}kat3x_lub_diritti` (chi ha quale diritto e fino a quando) e `{prefix}kat3x_lub_registro` (il suo registro degli eventi, senza nomi, email o indirizzi).
- Due opzioni: `kat3x_lub_schema` e `kat3x_lub_release`.
- Un'operazione giornaliera, `kat3x_lub_scadenze`, che segna i diritti scaduti.

Disinstallare il plugin li toglie tutti.
