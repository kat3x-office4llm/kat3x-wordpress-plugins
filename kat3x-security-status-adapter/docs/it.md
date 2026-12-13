# Kat3x Security Status Adapter · 0.1.1

**Il problema.** Chi gestisce il negozio spesso non sa dire, a colpo d'occhio, se il sito e' protetto. La console di sicurezza e' piena di dettagli tecnici e di avvisi difficili da leggere.

**La soluzione.** Questo plugin mostra all'amministratore del sito uno stato breve: protetto, da guardare, non verificabile, vecchio o non disponibile. Conta gli avvisi degli ultimi giorni e suggerisce i controlli che una persona deve fare. Non cambia mai niente.

**Esempio.** L'amministratore chiede "il mio sito e' protetto?". La risposta e': "da guardare: l'accesso in due passaggi per gli amministratori manca". Nell'elenco dei controlli c'e' "attiva l'accesso in due passaggi per gli amministratori", e lo fa una persona, nella console.

## Tre passi
1. **Attiva.** Installa WooCommerce e questo plugin sul sito.
2. **Collega.** Il componente di sicurezza scelto per il sito passa il suo stato al plugin. Senza questo collegamento la risposta e' "non verificabile".
3. **Controlla.** Apri WooCommerce > Kat3x Security Status Adapter come amministratore: vedi cosa e' collegato e lo stato di adesso.

## Cosa non fa mai
Non blocca, non cancella e non cambia impostazioni, utenti, ruoli, chiavi o plugin. Non mostra indirizzi, nomi utente o email e non si collega ad altri siti.

## Limiti
Il plugin non protegge il sito da solo: lo fa il componente di sicurezza scelto. Legge solo l'amministratore. Il registro degli incidenti e le notifiche non sono in questa versione.
