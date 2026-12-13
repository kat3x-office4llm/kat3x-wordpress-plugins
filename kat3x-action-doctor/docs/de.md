# Kat3x Action Doctor · 0.1.2

Ihr Shop erledigt Arbeit im Hintergrund, und Sie sehen nicht immer, ob diese Arbeit gelaufen ist.
Action Doctor liest Action Scheduler, WP-Cron und WooCommerce-Webhooks auf Ihrer aktuellen Website.
Sie starten jede Abfrage. Sie erhalten ein signiertes Dossier mit Lesezeitpunkten und Grenzen.
Das Plugin repariert nichts und versendet nichts erneut. In 0.1 wird kein E-Mail-Kanal unterstützt. Multisite wird nicht unterstützt.

## 1. Welches Problem es löst und wo es aufhört

Das Problem: Ihr Shop führt Aufgaben im Hintergrund aus, zum Beispiel geplante Aktionen, WP-Cron-Ereignisse und Webhooks, die Shopdaten an andere Dienste senden. Wenn etwas verspätet oder fehlend wirkt, sieht man schwer an einer Stelle, was wartet, verspätet oder pausiert ist.

Was es tut: Action Doctor liest diese drei Quellen auf Ihrer aktuellen Website. Es zeigt sie in einem Dossier. Das Dossier nennt, wann jede Quelle gelesen wurde und welche Grenzen gelten. [F01]

Was es nicht tut:

- Es startet keine Aktionen, ruft keine Hooks auf und versendet keine Webhooks erneut.
- Es sendet keine E-Mails und ruft keinen Netzwerkdienst auf.
- Es speichert keinen Bericht.

Alle beschriebenen Funktionen gehören zu `0.1.2`. Es gibt keine Zeitgrenze und keine Bezahlschranke. Aktivierung und Deinstallation verwalten die lokalen Identitätsoptionen getrennt. [F01]

## 2. Wählen Sie Ihren Leseweg

Wählen Sie die Zeile, die zu Ihrer Rolle passt.

| Leser | Abschnitte |
|---|---|
| Nutzer | 4–9, 13, 14 |
| Administrator | 2, 3, 12, 15 |
| Techniker | `reference.md` |
| Eingerichteter Assistent | 10 |


## 3. Voraussetzungen

Sie brauchen:

- WordPress `6.9` oder neuer.
- PHP `8.1` oder neuer, mit Sodium.
- WooCommerce.
- Die Berechtigung `manage_woocommerce` auf der aktuellen Einzelwebsite.
- Einen lokalen Knoten und einen gültigen Installationsschlüssel. Beide müssen bereits vorhanden sein.

Ohne die Berechtigung wird die Abfrage abgelehnt, bevor eine Quelle gelesen wird. Fehlt eine Tabelle einer Quelle, zeigt der Kanal `non_osservabile`. Das Plugin legt fehlende Tabellen nicht an. Die netzwerkweite Aktivierung wird abgelehnt. [F03]

## 4. Installieren, aktualisieren und entfernen

**Bevor Sie beginnen**
Verwenden Sie ein berechtigtes Konto auf der vorgesehenen Einzelwebsite. Bewahren Sie das vollständige Release-ZIP auf. [F03]

1. Laden Sie das vollständige Release-ZIP über die Plugin-Upload-Seite von WordPress hoch.
2. Aktivieren Sie es auf der vorgesehenen Einzelwebsite.
3. Öffnen Sie **WooCommerce > Action Doctor**.
4. Ersetzen Sie für ein Update das vollständige Release. Bewahren Sie eine Sicherung des passenden vorherigen Release auf.
5. Deaktivieren und löschen Sie es zum Entfernen über WordPress.

**Prüfen**
Prüfen Sie nach der Aktivierung, dass sich die Seite öffnet und ein Dossier gelesen werden kann. Updates behalten die Identitätsoptionen. Die Deaktivierung allein löscht nichts. Die Deinstallation entfernt `kat3x_action_doctor_node`, `kat3x_action_doctor_installation` und `kat3x_action_doctor_installation_public`. Gespeicherte Kopien und Sicherungen bleiben. Ein externer Widerruf ist ein eigener Schritt. [F04]

**Wenn etwas schiefgeht**
Wenn Zugriff oder Abfrage fehlschlagen, nutzen Sie Abschnitt 14. Ein Fehler bedeutet nicht, dass eine Quelle leer ist. [F14]


## 5. Lesen Sie das erste Dossier

**Bevor Sie beginnen**
Verwenden Sie ein berechtigtes Konto auf der vorgesehenen Einzelwebsite. Bewahren Sie das vollständige Release-ZIP auf. [F03]

1. Öffnen Sie **WooCommerce > Action Doctor**.
2. Wählen Sie **Lokales Dossier lesen**.
3. Lesen Sie im angezeigten JSON das Lesefenster (`scope`), den Zeitpunkt jeder Quelle und `result.channels`.

**Prüfen**
Erwarten Sie vier Kanäle: `scheduler`, `cron`, `webhooks`, `email`. E-Mail ist `non_osservabile`. Eine verfügbare Quelle ohne akzeptierte Datensätze zeigt `osservato_vuoto`. Das ist keine Aussage über eine Zustellung. Es gibt kein eingebautes Demonstrationsbeispiel und keine feste Zahl von Datensätzen. Nutzen Sie für synthetische Beispiele eine isolierte Testwebsite. [F05]

**Wenn etwas schiefgeht**
Wenn Zugriff oder Abfrage fehlschlagen, nutzen Sie Abschnitt 14. Ein Fehler bedeutet nicht, dass eine Quelle leer ist. [F14]


## 6. Prüfen Sie Aktionen und Cron

Nutzen Sie dies, wenn eine geplante Aufgabe verspätet wirkt.

Beispiel (synthetische Daten auf einer Testwebsite):
- Vorher: Eine geplante Aktion ist noch `pending`. Sie wissen nicht, ob sie verspätet ist oder nur wartet.
- Nachher: Das Dossier führt sie unter `scheduler` mit einem lokalen Alias wie `e0`. Es markiert sie als verspätet, weil sie älter ist als ihr Lesezeitpunkt minus `300` Sekunden. Es nennt weder den Hook noch eine Ursache.

**Bevor Sie beginnen**
Verwenden Sie ein berechtigtes Konto auf der vorgesehenen Einzelwebsite. Bewahren Sie das vollständige Release-ZIP auf. [F03]

1. Wählen Sie **Lokales Dossier lesen**.
2. Suchen Sie `scheduler` und `cron` unter `result.channels`.
3. Vergleichen Sie `scaduti_osservati`, `troncato` und `completezza` mit dem Lesefenster (`scope`).

**Prüfen**
Ein Ereignis ist verspätet, wenn es älter ist als sein Lesezeitpunkt minus `300` Sekunden. Beim Scheduler betrifft die Verspätung `pending`. Das Standardfenster reicht von der aktuellen Zeit minus `86400` Sekunden bis zur aktuellen Zeit plus `86400` Sekunden. Jede Quelle liefert höchstens `50` Datensätze. `cron_wp_disabilitato` spiegelt `DISABLE_WP_CRON`. `cron_di_sistema` bleibt nicht beobachtbar. Weder die Verspätung noch dieses Flag beweisen einen angehaltenen Worker oder einen Hostingfehler. [F06]

**Wenn etwas schiefgeht**
Wenn Zugriff oder Abfrage fehlschlagen, nutzen Sie Abschnitt 14. Ein Fehler bedeutet nicht, dass eine Quelle leer ist. [F14]


## 7. Prüfen Sie Webhooks und E-Mail-Grenzen

Nutzen Sie dies, wenn ein anderer Dienst keine Aktualisierungen mehr von Ihrem Shop erhält.

Beispiel (synthetische Daten auf einer Testwebsite):
- Vorher: Ein Test-Webhook sendet keine Aktualisierungen mehr. Sie kennen seinen aktuellen Zustand nicht.
- Nachher: Das Dossier zeigt seinen Zustand, zum Beispiel `paused`, und seinen gespeicherten Fehlerzähler. Die Vollständigkeit bleibt `parziale`. Es sagt nicht, warum der Webhook angehalten hat.

**Bevor Sie beginnen**
Verwenden Sie ein berechtigtes Konto auf der vorgesehenen Einzelwebsite. Bewahren Sie das vollständige Release-ZIP auf. [F03]

1. Wählen Sie **Lokales Dossier lesen**.
2. Suchen Sie `webhooks`. Lesen Sie den aktuellen `stato` und `fallimenti`.
3. Betrachten Sie den E-Mail-Kanal und seine Nachweisgrenze getrennt.

**Prüfen**
Webhook-Zustände sind `active`, `paused`, `disabled`. Der gespeicherte Fehlerzähler zeigt nicht die wirksame Schwelle. Er zeigt nicht, warum ein Webhook deaktiviert wurde. Die Vollständigkeit der Webhooks bleibt `parziale`. Fehlende Zustellungen und Log-Historie werden nicht rekonstruiert. Dieses Release hat keinen echten E-Mail-Adapter. Synthetische Mailer- oder Provider-Stufen in Tests sind kein unterstützter Zustellungsnachweis. [F07]

**Wenn etwas schiefgeht**
Wenn Zugriff oder Abfrage fehlschlagen, nutzen Sie Abschnitt 14. Ein Fehler bedeutet nicht, dass eine Quelle leer ist. [F14]


## 8. Bewahren Sie Beobachtungen auf und vergleichen Sie sie

Nutzen Sie dies, wenn Sie dieselbe Website zu zwei Zeitpunkten vergleichen wollen.

Beispiel (synthetische Daten auf einer Testwebsite):
- Vorher: Sie lesen ein Dossier und ändern dann eine Einstellung auf der Testwebsite. Sie wollen die beiden Zeitpunkte vergleichen.
- Nachher: Sie bewahren zwei getrennte Dateien auf. Jede Datei hat ihre eigene `receipt_id`, ihr Fenster und ihre Lesezeitpunkte. Der Alias `e0` in einer Datei ist nicht dasselbe Ereignis wie `e0` in der anderen.

**Bevor Sie beginnen**
Verwenden Sie ein berechtigtes Konto auf der vorgesehenen Einzelwebsite. Bewahren Sie das vollständige Release-ZIP auf. [F03]

1. Kopieren Sie das vollständige angezeigte JSON in eine lokale Textdatei. Ändern Sie kein Feld.
2. Bewahren Sie die Lesezeitpunkte und das Lesefenster mit dieser Kopie auf.
3. Starten Sie für eine spätere Beobachtung eine neue Abfrage. Bewahren Sie sie als getrennte Datei auf.

**Prüfen**
Prüfen Sie, dass jede Kopie ihre eigene `receipt_id`, ihr Fenster und ihre Lesezeitpunkte hat. Aliase wie `e0` gehören nur zu einer Antwort. Sie können dasselbe Ereignis nicht über Abfragen hinweg bezeichnen. Die Seite hat kein Berichtsarchiv und keine Download-Schaltfläche. Abschnitt 12 erklärt, wie Sie die Signatur prüfen. [F08]

**Wenn etwas schiefgeht**
Wenn Zugriff oder Abfrage fehlschlagen, nutzen Sie Abschnitt 14. Ein Fehler bedeutet nicht, dass eine Quelle leer ist. [F14]


## 9. Bereiten Sie Parameter vor

| Parameter | Erforderlich | Beispiel | Regel |
|---|---|---|---|
| `da_utc` | Nein | `2026-11-08T00:00:00Z` | Beginn in UTC |
| `a_utc` | Nein | `2026-11-09T00:00:00Z` | Ende in UTC, nach Beginn |
| `limite` | Nein | `50` | Ganzzahl von `1` bis `50` |

Die Seite sendet eine leere Eingabe und nutzt die Standardwerte. Anfragen eines Assistenten akzeptieren nur diese Parameter. Alle sind optional. Das maximale Intervall beträgt `604800` Sekunden. Zeitpunkte brauchen echte UTC-Daten im angezeigten Format. Nichts anderes wird akzeptiert: keine CSV, kein Trennzeichen, keine Dezimalkonvention, keine Kodierungswahl, kein Upload, keine URL, kein Pfad, kein Callback und keine Website-Kennung. Das folgende JSON-Beispiel ist synthetisch. [F09]

```json
{"da_utc":"2026-11-08T00:00:00Z","a_utc":"2026-11-09T00:00:00Z","limite":50}
```

## 10. Verwenden Sie Ihren eingerichteten Assistenten

Sie können einen KI-Assistenten bitten, das Dossier für Sie zu lesen. Der Assistent erreicht Ihre Website über einen Connector, den Sie einrichten und authentifizieren. Eine Ability ist eine benannte Aktion, die das Plugin diesem Connector anbietet; alle Abilities hier lesen nur. Ein großes Sprachmodell (LLM) ist das KI-Modell hinter dem Assistenten. Der Payload ist der Inhalt, den ein Webhook sendet.

Ihr Connector braucht `manage_woocommerce` und Ihre Zustimmung, bevor er einen reduzierten Beleg an einen Assistenten weitergibt. Das Plugin ruft kein Modell auf. Die Abilities `read-scheduler`, `read-cron`, `read-webhooks`, `read-email` und `read-dossier` starten neue Abfragen. `node-status` und `node-key` lesen Identität und öffentlichen Schlüssel. Stellen Sie jedem Namen `kat3x-action-doctor/` voran. Welche Abilities der Assistent sieht, hängt von Ihrem eingerichteten Connector ab. [F10]

- „Lies das aktuelle Dossier und erkläre die Grenzen jeder Quelle.“
- „Erkläre, warum dieses synthetische `pending`-Ereignis als verspätet markiert ist, ohne eine Ursache zu nennen.“
- „Vergleiche den Unterzeichner mit `node-key` und unterscheide Integrität von Zustellung.“

Weisen Sie Aussagen über eine erfolgreiche Reparatur, eine Zustellung an einen Empfänger oder eine bekannte Hostingursache zurück, wenn sie nur auf diesem Beleg beruhen. Der Beleg enthält keinen privaten Schlüssel, keine Hook-Namen, keine Webhook-URL, keinen Payload und keinen Empfänger. Ein erfolgreicher Aufruf macht nicht jeden Kanal beobachtbar. Siehe [technische Referenz](reference.md). [F10]

## 11. Lesen Sie das Ergebnis

| Kanalwert | Bedeutung | Bedeutet nicht | Nächster Schritt |
|---|---|---|---|
| `osservato` | Akzeptierte Datensätze gelesen | Zustellung | Fenster prüfen |
| `osservato_vuoto` | Verfügbare Quelle ohne akzeptierte Datensätze | Keine historischen Ereignisse | Fenster prüfen |
| `non_osservabile` | Nicht unterstützte oder unlesbare Quelle | Keine Ereignisse | Quellenverfügbarkeit prüfen |
| `parziale` | Kürzung, ungültige Datensätze oder Webhook-Historiengrenze | Vollständige Abdeckung | Grund und Grenzen lesen |
| `completa_nella_finestra` | Akzeptierte Datensätze innerhalb der beobachteten Grenze | Vollständige Historie oder bekannte Ursache | Fenster und Zeit aufbewahren |

`esito` und `completezza` gehören zu jedem Kanal. Der äußere `state` des Belegs ist eine getrennte Gesamtbewertung. Seine Wörter umfassen `verified`, `partial`, `conflict`, `unknown`, `stale`, `denied`. Dieser Leser erzeugt nicht jeden davon. Lesen Sie `state_reasons` und `not_observable`. Eine Signatur macht aus einer teilweisen Beobachtung keine vollständige. Es sind keine Kompatibilitätskombinationen zugelassen, daher bleibt `combo_unknown` eine Grenze. [F11]

## 12. Prüfen Sie den signierten Beleg

**Bevor Sie beginnen**
Verwenden Sie ein berechtigtes Konto auf der vorgesehenen Einzelwebsite. Bewahren Sie das vollständige Release-ZIP auf. [F03]

1. Bewahren Sie das vollständige Original-JSON des Belegs auf.
2. Holen Sie `kat3x-action-doctor/node-key` über Ihren authentifizierten Connector.
3. Vergleichen Sie Knoten, Schlüssel-ID und dekodierten öffentlichen Schlüssel mit dem Unterzeichner.
4. Wenden Sie die kanonischen Byte-Regeln und das Ed25519-Verfahren in der [technischen Referenz](reference.md) an.
5. Bewerten Sie Aktualität, Vertrauen und Lesefenster getrennt vom Signaturergebnis.

**Prüfen**
Eine gültige Signatur zeigt Integrität gegenüber dem gewählten öffentlichen Schlüssel. Sie zeigt nicht Zustellung, Ursache, Aktualität, Widerruf, Zulassung oder die Identität des laufenden Codes. Die Seite hat keine Signaturprüfung per Upload. Geben Sie einem Assistenten niemals einen privaten Schlüssel. Unbekannte ältere Schlüssel brauchen vertrauenswürdige öffentliche Nachweise, die Sie getrennt aufbewahrt haben. [F12]

**Wenn etwas schiefgeht**
Wenn Zugriff oder Abfrage fehlschlagen, nutzen Sie Abschnitt 14. Ein Fehler bedeutet nicht, dass eine Quelle leer ist. [F14]


## 13. Daten und Datenschutz

Diagnoseanfragen speichern keinen Bericht, keine Datei und kein Diagnoseprotokoll. Daher hat das Plugin keine Aufbewahrungsfrist für Berichte. Sie entscheiden, wie lange Sie gespeicherte Kopien aufbewahren. Beobachtungen exportieren aufgezählte Zustände, Zeiten, Zähler und Aliase, die nur in einer Antwort gelten. Argumente, Hook-Namen, Webhook-URLs, Webhook-Daten, Empfänger und rohe Fehler werden weggelassen. Reduzierte Daten können dennoch Pseudonyme von Knoten und Shop sowie Zeitinformationen enthalten. [F13]

Die lokale Identität nutzt die drei Optionen aus Abschnitt 4, mit deaktiviertem Autoload. Der private Schlüssel liegt in der Datenbank. Wer Datenbankzugriff hat oder Code auf der Website ausführt, kann ihn lesen. Schützen Sie Sicherungen und Kopien. Das Lesen des Knotens nutzt die Options-Funktionen von WordPress. Externe persistente Objekt-Caches und andere Komponenten liegen außerhalb des getesteten Diagnosefensters. Quellprotokolle können eine eigene Aufbewahrung haben, aber das Plugin liest oder rekonstruiert sie nicht. Das Plugin sendet nichts automatisch. Was Ihren Assistenten erreicht, hängt von Ihrem Connector und Ihrer Zustimmung ab. [F13]

## 14. Beheben Sie Probleme nach Symptom

| Symptom oder Meldung | Mögliche Ursache | Prüfung | Abhilfe und Grenze |
|---|---|---|---|
| Zugriff verweigert. | Berechtigung fehlt | `manage_woocommerce` | Berechtigtes Konto verwenden; Zugriffsschutz nicht umgehen |
| Anfrage abgelehnt. | Nonce oder Parameter ungültig | `scope`, UTC, `limite`, nonce | Seite neu laden oder die Parameter der Anfrage korrigieren |
| Lokaler Knoten nicht verfügbar. Aktivieren Sie das Plugin vor dem Lesen. | Knoten fehlt, Adresse geändert oder Schlüssel ungültig | `node-status`, `node-key` | Aktivierung und Websitekopie administrativ prüfen; kein automatischer Identitätsreset |
| Beobachtung nicht verfügbar. Weder Zustellung noch Ursache sind nachgewiesen. | Belegbildung oder Signatur fehlgeschlagen | `observation_unavailable`, release, `node-key` | Fehlercode und synthetische Reproduktion für Support aufbewahren; Ursache nicht nachgewiesen |
| Die netzwerkweite Aktivierung wird nicht unterstützt. Code: node_network_activation_refused | Netzwerkaktivierung angefordert | `node_network_activation_refused` | Nur unterstützte Einzelwebsite verwenden |
| `non_osservabile` | Quelle fehlt oder nicht unterstützt | Tabellen und Kanal | Verfügbarkeit prüfen; E-Mail bleibt nicht unterstützt |

[F14]

## 15. Häufige Fragen

### Repariert es oder versendet es erneut?

Nein. Diagnoseanfragen lesen nur. [F15]

### Beweist ein E-Mail-Ergebnis die Zustellung?

Dieses Release unterstützt keinen echten E-Mail-Adapter. [F15]

### Ist ein leerer Kanal eine vollständige Historie?

Nein. Prüfen Sie Verfügbarkeit, Lesefenster und Vollständigkeit. [F15]

### Kann ich eine andere Website wählen?

Nein. Website- und Blog-Kennungen werden abgelehnt. [F15]

### Ist ein Assistent erforderlich?

Nein. Die lokale Seite funktioniert ohne Modell. [F15]

### Belegt eine Signatur die Ursache?

Nein. Sie deckt die Bytes der erklärten Beobachtung ab. [F15]

### Werden Berichte gespeichert?

Nein. Speichern Sie bei Bedarf eine eigene Kopie und entscheiden Sie, wie lange Sie sie aufbewahren. [F15]

### Ist die Ausgabe zeitlich begrenzt?

Nein. Die beschriebenen Funktionen haben keinen Ablauf und keine Bezahlschranke. [F15]

## 16. Kompatibilität und bekannte Grenzen

Die Diagnosebank beobachtete WordPress `7.1.3`, WooCommerce `11.2.1` und PHP `8.3.36`. Mindestens PHP `8.1` ist nötig. Das ist eine Voraussetzung, keine Aussage, dass jede PHP-Version getestet wurde. Die Bank nutzt synthetische Daten für Berechtigungen, reinen Lesezugriff, Datenschutz, Signaturen und begrenzte Kanäle. Sie deckt nicht jede Kombination aus Theme, Hosting, Cache oder Erweiterung ab. [F16]

Nicht unterstützt: Multisite, ein externer E-Mail-Adapter, Hintergrundscans und die Rekonstruktion der Log-Historie. Ein Dossier liest Quellen zu unterschiedlichen Zeitpunkten. Es ist keine atomare Momentaufnahme über alle Quellen. Die Liste der zugelassenen Kombinationen ist leer. Beschriftungen sind übersetzt; Ergebniscodes bleiben unverändert. [F16]

## 17. Version und Support

Diese Anleitung dokumentiert `0.1.2`. Siehe das Änderungsprotokoll im passenden `readme.txt`. Für Support nutzen Sie das Forum der WordPress.org-Seite des Plugins, sobald verfügbar; eine Veröffentlichung wird hier nicht behauptet. Nennen Sie Release, festen Code, Kanal und Grenzen, mit einer synthetischen Reproduktion. Senden Sie keine privaten Schlüssel, keine Webhook-Daten aus der Produktion und keine Empfängerdaten. [F17]
