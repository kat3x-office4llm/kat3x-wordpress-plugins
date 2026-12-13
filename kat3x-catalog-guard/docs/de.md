# Kat3x Catalog Guard · 0.5.1

Sie erhalten Produktlisten und müssen wissen, wo sie sich voneinander oder von Ihrem Shop unterscheiden.
Catalog Guard vergleicht zwei Produktlisten oder eine Liste mit dem aktuellen WooCommerce-Katalog.
Es zeigt Unterschiede, doppelte Schlüssel und Werte, die sich nicht zweifelsfrei lesen lassen.
Dieses Release liest Katalogdaten. Es ändert keine Produkte.
Bewahren Sie die Originaldateien mit dem Bericht auf, damit Sie später prüfen können, was er abgedeckt hat. [F01]

## 1. Welches Problem es löst und wo es aufhört

Das Problem: Sie erhalten Produktlisten von Lieferanten, aus Exporten oder Importen, und Preise, Bestände oder SKU-Codes können zwischen zwei Listen oder zwischen einer Liste und Ihrem Shop abweichen. Zeile für Zeile von Hand zu prüfen dauert lange, und eine einzelne falsche Zeile kann unbemerkt bleiben.

Was es tut: Catalog Guard vergleicht zwei Dateien mit kommagetrennten Werten (CSV). Es kann auch eine Datei mit dem vergleichen, was der Shop jetzt zeigt. Die Artikelnummer (SKU) ist der Schlüssel, der die Zeilen zuordnet. Sie bestätigen die Spalten und die Dezimalformate. Danach lesen Sie die Unterschiede und den Summenabgleich. [F01]

Was es nicht tut:

- Es importiert, repariert, löscht oder aktualisiert keine Produkte.
- Es liest keine Bestellungen und keine Kundendaten.
- Es ruft keine externen Dienste auf.
- Ein Bericht beschreibt nur, was er abgedeckt hat. Er beweist nicht, dass ein ganzer Shop oder ein Importer korrekt ist.

Alles in dieser Anleitung gehört zu Release `0.5.1`. Keine künftige Ausgabe wird als verfügbar dargestellt. Der Shop-Vergleich nutzt zwei Leseebenen über derselben Datenbank. Ein Fehler in dieser Datenbank betrifft beide Ebenen, daher kann ihre Übereinstimmung nicht beweisen, was im Shop wahr ist. Eine Signatur schützt die Integrität der Erklärung des Knotens, soweit Sie seinem Schlüssel vertrauen. Eine kompromittierte Website kann falsche Daten signieren. [F01]

## 2. Lesewege wählen

| Ihr Ziel | Lesen |
|---|---|
| Vergleichen und untersuchen | Abschnitte 4–9, 13, 14 |
| Installation verwalten | Abschnitte 2, 3, 12, 15 |
| Integration oder Byteprüfung | [Technische Referenz](reference.md) |
| Konfigurierten Assistenten verwenden | Abschnitt 10 |

Beginnen Sie mit der eingebauten Demonstration, wenn Sie eine neue Installation zum ersten Mal nutzen. Wenn Sie den Bericht einer anderen Person prüfen, beginnen Sie mit der Identität der Quelldateien, den zugeordneten Feldern und dem Beobachtungszustand. Eine passende Summe bedeutet nicht, dass jedes Produkt passt. Ein Bericht ohne Ausnahmen kann dennoch nicht zugeordnete Felder auslassen. [F02]

## 3. Voraussetzungen

Sie brauchen:

- WordPress `6.9` oder neuer.
- PHP `8.1` oder neuer.
- Aktives WooCommerce.

Die Release-Karte nennt WordPress `7.1.3` und WooCommerce `11.2.1` als getestet. PHP sodium unterstützt Schlüssel und Signaturen. Die Windows-1252-Konvertierung braucht `iconv`. Die Klassifizierung der Unicode-Normalisierung braucht `intl`. Ohne `intl` bleiben die ursprünglichen Unterschiede, und ein Hinweis auf den Ersatzweg kann erscheinen. [F03]

Die Seite und die vier Assistenten-Werkzeuge brauchen `manage_woocommerce`. Knoteneinstellungen brauchen zusätzlich `manage_options`. Ohne Leserecht wird die Seite verweigert. Ohne Verwaltungsrecht sind die Identitätssteuerungen ausgeblendet. Die netzwerkweite Aktivierung wird abgelehnt: Aktivieren Sie das Plugin pro Website. Für die Seite brauchen Sie kein KI-Modell. Optionale Unterstützung braucht Ihren eingerichteten Connector, Authentifizierung und Zustimmung. [F03]

## 4. Installieren, aktualisieren und entfernen

### Vollständige Release installieren

**Bevor Sie beginnen**
Lesen Sie die Voraussetzungen und Berechtigungen in Abschnitt 3. Bewahren Sie das vollständige Release und die benötigte Originalevidenz auf. [F03] [F04]

1. Öffnen Sie die Plugin-Upload-Seite von WordPress.
2. Laden Sie `kat3x-catalog-guard-0.5.1.zip` hoch.
3. Aktivieren Sie es für die einzelne Website.
4. Öffnen Sie **Kat3x Catalog Guard** unter WooCommerce.
5. Prüfen Sie, dass die Steuerungen zum Laden von Dateien erscheinen.

**Prüfen**
Finden Sie **Demonstrationsbeispiel verwenden** und die zwei Vergleichsmodi. Die Aktivierung erzeugt Knoten- und Schlüsselmaterial oder verwendet es wieder. Nutzen Sie das verteilbare ZIP, nicht das Bank- oder Test-ZIP. Wird die Seite verweigert, prüfen Sie die Berechtigungen. Wird die netzwerkweite Aktivierung abgelehnt, aktivieren Sie auf einer einzelnen Website. [F04]

**Wenn etwas schiefgeht**
Prüfen Sie Symptom, Evidenz und Abhilfe in Abschnitt 14, bevor Sie den Vorgang wiederholen. Bewahren Sie die Originaldateien auf, um das Ergebnis zu vergleichen. [F14]

### Mit passendem Paar aktualisieren

**Bevor Sie beginnen**
Lesen Sie die Voraussetzungen und Berechtigungen in Abschnitt 3. Bewahren Sie das vollständige Release und die benötigte Originalevidenz auf. [F03] [F04]

1. Bewahren Sie das vorherige vollständige Release und Ihre Wartungssicherung auf.
2. Installieren Sie das vollständige passende Ersatz-Release.
3. Aktivieren Sie es und führen Sie Abschnitt 5 aus.

**Prüfen**
Vergleichen Sie Zählungen und Summen der Demonstration mit Abschnitt 5. Code und Konfiguration müssen zusammengehören. Ein Fehler der Ladeprüfung ist ein Installationsproblem. Er ist kein Grund, die CSV zu bearbeiten. Gültiges Knotenmaterial wird wiederverwendet. Die Aktivierung kann die öffentliche Kopie aus gültigem gespeichertem Schlüsselmaterial wiederherstellen. Sie stellt keinen ungültigen privaten Schlüssel wieder her. Für die Rückkehr brauchen Sie das vorherige passende Paar. [F04]

**Wenn etwas schiefgeht**
Prüfen Sie Symptom, Evidenz und Abhilfe in Abschnitt 14, bevor Sie den Vorgang wiederholen. Bewahren Sie die Originaldateien auf, um das Ergebnis zu vergleichen. [F14]

### Deaktivieren und deinstallieren

**Bevor Sie beginnen**
Lesen Sie die Voraussetzungen und Berechtigungen in Abschnitt 3. Bewahren Sie das vollständige Release und die benötigte Originalevidenz auf. [F03] [F04]

1. Laden Sie die benötigte Evidenz vor der Deaktivierung herunter.
2. Deaktivieren Sie das Plugin über WordPress.
3. Löschen Sie das Plugin über WordPress, wenn Sie es deinstallieren wollen.

**Prüfen**
Die Deaktivierung entfernt das geplante Bereinigungsereignis. Sie entfernt temporäre Upload-Daten und löscht das Vergleichs-Transient des aktuellen Benutzers. Die Deinstallation entfernt `kat3x_catalog_guard_node`, `kat3x_catalog_guard_installation` und `kat3x_catalog_guard_installation_public`. Sie geht die Transients anderer Benutzer nicht durch. Sie entfernt den geschützten Upload-Ordner mit seinem Inhalt nicht. Lokales Entfernen widerruft keine externe Registrierung. [F04]

**Wenn etwas schiefgeht**
Prüfen Sie Symptom, Evidenz und Abhilfe in Abschnitt 14, bevor Sie den Vorgang wiederholen. Bewahren Sie die Originaldateien auf, um das Ergebnis zu vergleichen. [F14]

## 5. Muster ausführen

**Bevor Sie beginnen**
Lesen Sie die Voraussetzungen und Berechtigungen in Abschnitt 3. Bewahren Sie das vollständige Release und die benötigte Originalevidenz auf. [F03] [F04]

1. Öffnen Sie die Guard-Seite.
2. Wählen Sie **Demonstrationsbeispiel verwenden**.
3. Prüfen Sie **2. Spalten zuordnen**.
4. Behalten Sie die vorgeschlagenen Zuordnungen, mit Dezimalpunkt für A und Dezimalkomma für B.
5. Wählen Sie **Vergleichen**.
6. Prüfen Sie **Ausnahmen** und **Summenabgleich**.
7. Laden Sie die Ausnahmen-CSV und den nicht signierten lokalen Bericht herunter.

**Prüfen**
Erwartet werden `15` Ausnahmen: `9` abweichende Werte, `2` nur in A, `1` nur in B, `1` doppelter Schlüssel, `1` mehrdeutige Lesung und `1` unlesbarer Wert. Schlüssel: `20` in A, `19` in B und `17` eindeutig zugeordnet. Bestandssummen: `1672` und `1613`, Differenz `59`. Wertsummen: `1288400` und `1214990` Cent, Differenz `73410`. Das Orakel prüft jede Ausnahme, nicht nur die Anzahl. [F05]

Die Demonstration prüft den Dateivergleich. Sie prüft keinen Importer und keine Shop-Abdeckung. Ohne `intl` kann die Unicode-Klassifizierung der Namen abweichen. Der ursprüngliche Unterschied bleibt, und der Bericht zeigt `normalizzazione_non_disponibile`. Lesen Sie Zeilenwerte und Klassifizierung zusammen. Schlägt die Demonstration fehl, wiederholen Sie sie in einer neuen Sitzung und prüfen Sie die Installation, bevor Sie Ihre eigenen Daten untersuchen. [F05]

**Wenn etwas schiefgeht**
Prüfen Sie Symptom, Evidenz und Abhilfe in Abschnitt 14, bevor Sie den Vorgang wiederholen. Bewahren Sie die Originaldateien auf, um das Ergebnis zu vergleichen. [F14]

## 6. Zwei Listen vergleichen

Nutzen Sie dies, wenn Sie zwei Listen haben und sehen wollen, wo sie sich unterscheiden. Das Ergebnis vergleicht die zugeordneten Felder in A und B. Summen rechnen A minus B. Ein Unterschied sagt nicht, welche Seite Sie ändern sollen. [F06]

Beispiel (synthetische Daten):
- Vorher: Liste A sagt, `SYN-A1` kostet `10.00` und `SYN-A2` hat `5` Stück Lagerbestand. Liste B sagt `12.00` und `4`. Sie wissen nicht, welche Zeilen abweichen.
- Nachher: Der Bericht zeigt einen Preisunterschied für `SYN-A1` und einen Bestandsunterschied für `SYN-A2`, jeweils mit dem Verweis auf die Originalzeile.

**Bevor Sie beginnen**
Bereiten Sie stabile SKU-Schlüssel und eindeutige Spaltennamen vor. Nur der Schlüssel ist erforderlich. Um ein optionales Feld zu vergleichen, ordnen Sie es auf beiden Seiten zu. Summen, die ein nicht zugeordnetes Feld brauchen, sind nicht berechenbar. Jede CSV darf `5242880` Byte haben. Beide Dateien zusammen dürfen `10000` Datenzeilen haben. Halten Sie Originale und Exporte getrennt. [F06]

Verwenden Sie dieses synthetische A. Ändern Sie in B den Preis von `SYN-A1` auf `12.00` und den Bestand von `SYN-A2` auf `4`.

```csv
SKU,Name,Regular price,Stock
SYN-A1,SYN-item-A,10.00,2
SYN-A2,SYN-item-B,8.00,5
```

1. Wählen Sie **Zwei Dateien vergleichen**.
2. Wählen Sie A unter **Datei A (CSV, bis zu 5 MB)**.
3. Wählen Sie B unter **Datei B (beim Vergleich zweier Dateien erforderlich)**.
4. Wählen Sie **Dateien laden**.
5. Prüfen Sie **2. Spalten zuordnen** und **Alternativen:**.
6. Wählen Sie den Schlüssel und jedes optionale Feld auf beiden Seiten.
7. Bestätigen Sie **Dezimalformat des Preises** für jede Datei.
8. Wählen Sie **Vergleichen**.
9. Lesen Sie die Ausnahmen, die ausgeschlossenen Felder und den Abgleich.
10. Laden Sie die Ausnahmen-CSV und den lokalen Bericht herunter.

**Prüfen**
Finden Sie den Preisunterschied bei `SYN-A1` und den Bestandsunterschied bei `SYN-A2`. Bestätigen Sie die Felder und die Verweise auf die Originalzeilen. Prüfen Sie die Kategorien, die die Summendifferenz erklären. Eine abgeglichene Summe kann trotzdem Unterschiede in einzelnen Zeilen enthalten. Null Ausnahmen können zusammen mit nicht zugeordneten Feldern auftreten. [F06]

**Wenn etwas schiefgeht**
Nutzen Sie **Spaltenzuordnung ändern**, um einen Vorschlag zu korrigieren. Auch ein exakter Alias ist nur ein Vorschlag zu einem Spaltennamen. Er bestätigt nicht, was die Spalte für Ihr Geschäft bedeutet. Nutzen Sie **Nicht zugeordnet** für ein optionales Feld, das Sie nicht erkennen. Ordnen Sie eine Spalte nicht mehreren Feldern zu. Prüfen Sie Dezimalformat und Kodierung, bevor Sie Werte ändern. Laden Sie nach Ablauf der Sitzung die Originale erneut. [F06]

## 7. Liste mit dem Shop vergleichen

Nutzen Sie dies vor oder nach einem Import, den Sie mit Ihrem eigenen Werkzeug ausführen. Die Importphase kennzeichnet nur die Quittung. Sie führt keinen Import aus und baut den vorherigen Katalog nicht wieder auf. [F07]

Beispiel (synthetische Daten):
- Vorher: Sie haben eine synthetische Liste mit `SYN-A1` zu `10.00` importiert. Sie sind nicht sicher, ob der Shop jetzt denselben Preis zeigt.
- Nachher: Der Bericht zeigt zuerst den Zustand der Lesung. Zeigt der Shop einen anderen Preis für `SYN-A1`, führt der Bericht ihn als Befund, zusammen mit den nicht verglichenen Feldern.

**Bevor Sie beginnen**
Entscheiden Sie, ob A eine Auswahl oder den ganzen Katalog beschreibt. Die Wahl des ganzen Katalogs entscheidet, ob die Quittung unerwartete Produkte meldet. Produkte ohne SKU werden getrennt gezählt. Variantennamen sind ausgeschlossen, weil WooCommerce sie aus Eltern und Attributen bildet. Die zwei Leser, der interne REST-Leser und der Datenbankleser, sind lokal und nutzen dieselbe Datenbank. Fehlt der zweite Leser, ist die Abdeckung teilweise. [F07]

1. Wählen Sie A unter **Datei A (CSV, bis zu 5 MB)**.
2. Wählen Sie **Mit dem Shop vergleichen (nur lesend)**.
3. Wählen Sie **Dateien laden**.
4. Bestätigen Sie den Schlüssel und die unterstützten Spalten.
5. Prüfen Sie **Dezimalformat des Preises**; der Shop-Modus startet mit der Shop-Einstellung.
6. Wählen Sie **Vor dem Import** oder **Nach dem Import** unter **Importphase**.
7. Aktivieren Sie **Die Datei beschreibt den gesamten Katalog (unerwartete Produkte melden)** nur, wenn das zutrifft.
8. Wählen Sie **Vergleichen**.
9. Lesen Sie Zustand, Gründe, Abdeckung und Ausschlüsse vor den Befunden.
10. Laden Sie den lokalen Bericht und die angebotene signierte Quittung herunter.

**Prüfen**
Bestätigen Sie Phase, Quell-Digest, Zuordnung und Abdeckung. Lesen Sie **Produkte ohne Artikelnummer (SKU) (nicht verglichen):**, die Seitenabdeckung und **Nicht verglichene Felder:**. Prüfen Sie bei einer zweifelhaften synthetischen SKU die aktuellen WooCommerce-Werte als getrennte Beobachtung zu einem späteren Zeitpunkt. Änderungen zwischen den beiden Beobachtungen können einen neuen Unterschied erklären. [F07]

**Wenn etwas schiefgeht**
Untersuchen Sie `conflict` oder `stale`, bevor Sie den Vergleich wiederholen. Bei `conflict`, `stale`, `unknown` und `denied` werden die Vergleichsbefunde geleert und Summen werden nicht berechenbar. Leere Zeilen in diesen Zuständen genehmigen den Katalog nicht. Lesen Sie bei `partial` die Gründe. Vom Elternprodukt verwalteter Bestand nennt das Elternprodukt als Herkunft. Attribute und nicht unterstützte benutzerdefinierte Felder liegen außerhalb dieses Vergleichs. [F07]

## 8. Evidenz aufbewahren und untersuchen

Nutzen Sie dies, wenn Sie den Nachweis eines Ergebnisses aufbewahren oder es Zeile für Zeile untersuchen müssen. Nutzen Sie die Ausnahmen-CSV, um Zeilen zu untersuchen. Nutzen Sie das lokale JSON für den vollständigen Vergleich. Nutzen Sie eine signierte Quittung, um die Integrität der Erklärung des Knotens zu prüfen. Diese Dateien haben unterschiedliche Zwecke und unterschiedliche Weitergaberegeln. [F08]

Beispiel (synthetische Daten):
- Vorher: Die Demonstration zeigt `15` Ausnahmen auf dem Bildschirm. Sie wollen nur die abweichenden Werte untersuchen und einen Nachweis aufbewahren.
- Nachher: **Nach Typ filtern** zeigt eine Klasse. **Alle Typen** zeigt wieder alle `15`. Sie bewahren `eccezioni.csv`, `resoconto.json` und die CSV-Originaldateien zusammen auf.

**Bevor Sie beginnen**
Der lokale Bericht enthält vollständige Namen und Werte. Signierte Quittungen lassen den Inhalt der Namen weg. Die Quittung für einen Assistenten ersetzt zusätzlich SKU-Verweise durch undurchsichtige Kennungen, die nur in dieser Quittung gelten. Der signierte Download der Seite und die signierte Antwort für den Assistenten zeigen unterschiedliche Teile des Ergebnisses. Das Entfernen der Namen allein macht Evidenz nicht anonym. [F08]

1. Öffnen Sie **Ausnahmen**.
2. Nutzen Sie **Nach Typ filtern**, um eine Klasse anzusehen.
3. Kehren Sie zu **Alle Typen** zurück, bevor Sie über das ganze Ergebnis urteilen.
4. Wählen Sie **Ausnahmen als CSV herunterladen** für `eccezioni.csv`.
5. Wählen Sie **Lokalen Bericht als JSON herunterladen (nicht signiert)** für `resoconto.json`.
6. Wählen Sie **Signierten Beleg als JSON herunterladen (ohne Namen)**, wenn angeboten.
7. Bewahren Sie die CSV-Originaldateien mit den Downloads auf.
8. Folgen Sie Abschnitt 12, um eine Signatur zu prüfen.

**Prüfen**
Öffnen Sie die Dateien lokal. Prüfen Sie Release, ungefilterte Zählungen und Abgleich. Die Ausnahmen-CSV nutzt UTF-8 mit Byte-Order-Mark, Semikolons, Zellen in Anführungszeichen und CRLF-Zeilenenden. Werte, die wie eine Formel beginnen, erhalten für den Tabellenexport ein Apostroph. Wenn das wichtig ist, nutzen Sie die Quellwerte im lokalen JSON. [F08]

**Wenn etwas schiefgeht**
Laden Sie herunter, bevor die Sitzung abläuft. Auch Ergebnisse im Cache brauchen die temporären Dateien des Benutzers. Bei `session_expired` laden Sie die Originale erneut und vergleichen erneut. Der Filter ändert die Anzeige, nicht das Ergebnis. Bereiten Sie für den Support eine synthetische Reproduktion vor, statt einen vollständigen Produktionsbericht weiterzugeben. [F08]

## 9. Dateien vorbereiten

| Feld | Erforderlich | Beispiel | Hinweise |
|---|---|---|---|
| SKU → `chiave` | Ja | `SYN-A1` | Abgleichsschlüssel; Duplikate werden gemeldet |
| Name → `nome` | Nein | `SYN-item-A` | Originalbytes; Variantennamen im Shop ausgeschlossen |
| Regular price → `prezzo` | Nein | `10.00` | Dezimalformat bestätigen |
| Stock → `scorta` | Nein | `2` | Ganzzahl; übergeordneter Bestand mit Herkunft |
| Published → `stato` | Nein | `1` | Vergleichsstatus, kein Schreibvorgang |
| Type → `tipo` | Nein | `simple` | Produkttyp, kein Erstellungsbefehl |
| Parent → `padre` | Nein | `SYN-PARENT` | Shop löst `id:` über gelesene Produkte auf |
| Sale price → `saldo` | Nein | `8.00` | Vom regulären Preis getrennt |
| Date sale price starts → `inizio_saldo` | Nein | `2026-11-07T10:00:00Z` | Website-Zeitzone für Datumsvergleich |
| Date sale price ends → `fine_saldo` | Nein | `2026-11-08T10:00:00Z` | Effektiver Preis hängt vom Zeitpunkt ab |

Der Leser wählt Komma, Semikolon oder Tabulator, indem er die Zellen der gelesenen Kopfzeile zählt. Ein Trennzeichen in Anführungszeichen teilt keine Zelle. Kopfzeilen müssen vorhanden, eindeutig und nicht leer sein. Jede Zeile muss so viele Zellen wie die Kopfzeile haben. Leere Zeilen werden ignoriert. Zellen in Anführungszeichen über mehrere Zeilen behalten ihre Verweise auf die Originalzeilen. [F09]

Nutzen Sie UTF-8, mit oder ohne Byte-Order-Mark. Ungültiges UTF-8 startet eine Windows-1252-Konvertierung über `iconv`. Andere Kodierungen werden nicht unterstützt. SHA-256 und Byteanzahl kennzeichnen die ursprünglich hochgeladenen Bytes vor der Konvertierung. Erneutes Speichern aus einer Tabellenkalkulation kann Anführungszeichen, Kodierung, Zeilenenden oder Dezimalzeichen ändern, während die Zellen gleich aussehen. [F09]

Bestätigen Sie Dezimalpunkt mit Komma für Tausender oder Dezimalkomma mit Punkt für Tausender. Preise erlauben höchstens `2` Nachkommastellen und werden in ganzen Cent gespeichert. Eine leere Zelle bedeutet fehlend, nicht null. Ein Wert, der auch im anderen Format lesbar ist, kann mehrdeutig sein. Er wird nicht stillschweigend korrigiert. Mengen erlauben ganze Zahlen mit Vorzeichen. Fehlerhafte Werte oder Werte außerhalb des Bereichs werden abgelehnt. Begrenzte Summen können `numeric_range_exceeded` liefern. [F09]

Der Veröffentlichungsstatus macht aus `1`, `pubblicato`, `publish`, `published` den Wert `publish`; aus `0`, `privato`, `private` den Wert `private`; aus `-1`, `bozza`, `draft` den Wert `draft`; aus `pending`, `in attesa` den Wert `pending`. Das sind Formen für den Vergleich, keine Anweisungen zum Veröffentlichen. Bilder, Kategorien, Attribute, Metadaten und Versandfelder werden nicht unterstützt. Sie werden wie erklärt ausgeschlossen oder ignoriert. [F09]

## 10. Konfigurierten Assistenten verwenden

Sie können einen KI-Assistenten bitten, für Sie mit Catalog Guard zu arbeiten. Der Assistent erreicht Ihre Website über einen Connector, den Sie einrichten. Diese Wörter können Ihnen begegnen:

- Eine Ability ist eine benannte Aktion, die das Plugin einem Connector anbietet. Catalog Guard bietet vier an.
- MCP (Model Context Protocol) ist ein verbreiteter Weg, über den ein Assistent solche Aktionen erreicht.
- Ein großes Sprachmodell (LLM) ist das KI-Modell hinter dem Assistenten.

Alle vier Abilities brauchen `manage_woocommerce`. Sie lesen den Status, die Knotenidentität, den öffentlichen Schlüssel und eine neu berechnete Quittung. Steuerungen, die die Identität ändern, bleiben auf der Seite und brauchen `manage_options`. Die Status-Ability ist nicht MCP-öffentlich. Die anderen drei sind als öffentlich markiert, abhängig davon, was Ihr Connector freigibt, und von der Authentifizierung. [F10]

Beispielanfragen:

- „Vergleiche diese synthetische CSV nach Import mit dem Shop, `whole=false`; erkläre Zustand und Ausschlüsse vor Befunden.“
- „Lies den öffentlichen Knotenschlüssel und prüfe den Unterzeichner dieser Quittung; unterscheide Integrität und Aktualität.“
- „Erkläre `partial` und `conflict` für diese synthetische Quittung, ohne Produkte zu verändern.“

Die Quittungs-Ability akzeptiert CSV-Text, Zuordnung, `decimal`, `whole`, `phase` und ein optionales `request`. Sie akzeptiert keine Pfade, URLs oder gespeicherten Seitenergebnisse. Jeder Aufruf liest den Shop erneut. Ihre CSV-Grenze beträgt `1048576` Byte. Die [Technische Referenz](reference.md) beschreibt ihr geschlossenes Schema. [F10]

Prüfen Sie Weitergabe und Zustimmung, bevor ein Connector eine reduzierte Quittung über Ihr Modell oder einen anderen Dienst sendet. Das Plugin ruft selbst kein Modell auf. Weisen Sie einen Assistenten zurück, der aus einer Signatur Importer-Kompatibilität ableitet, aus einem undurchsichtigen Verweis eine globale SKU-Identität oder aus einer teilweisen Lesung Vollständigkeit. Ein erfolgreicher Aufruf ist nicht dasselbe wie der Beobachtungszustand `verified`. [F10]

## 11. Ergebnis lesen

| Zustand | Bedeutung | Bedeutet nicht | Nächste Aktion |
|---|---|---|---|
| `verified` | Vollständige unabhängige Ebenen stimmen überein | Keine Wahrheit des Shops | Abdeckung und Befunde prüfen |
| `partial` | Unvollständige Evidenz oder Felder | Keine Übereinstimmung bei Auslassungen | Gründe und Ausschlüsse prüfen |
| `conflict` | Unabhängige Lesungen widersprechen sich | Kein Wert als wahr gewählt | Quellen und Cache untersuchen |
| `stale` | Watermark änderte sich beim Lesen | Keine aktuelle Evidenz | Parallele Änderungen prüfen und erneut lesen |
| `unknown` | Lesung nicht abgeschlossen | Keine bestandene Prüfung | Quellenfehler untersuchen |
| `denied` | Zugriff auf erforderliche Quelle verweigert | Kein Nachweis fehlender Produkte | Zugriff herstellen und erneut lesen |

Zu den Gründen gehören `pages_missing`, `single_observation`, `same_dependency`, `identity_ambiguous`, `field_excluded` und `permission_denied`. `combo_unknown` ist ein Kompatibilitätsgrund, kein eigener Zustand. Die aktuelle Release-Karte lässt keine Kombinationen zu. Daher kann eine Beobachtung `verified` sein und trotzdem diesen Grund tragen. [F11]

Dateiausnahmen umfassen abweichende Werte, Schlüssel nur in A oder nur in B, doppelte Schlüssel, mehrdeutige Lesungen und unlesbare Werte. Quittungsbefunde nutzen strukturierte Arten und Evidenz. Eine Art, die ein Schema erlaubt, ist kein Versprechen, dass jeder Lauf sie erzeugt. Der Abgleich erklärt Summen nach Kategorie. Er beweist nicht, dass die Zuordnung korrekt ist. Unterschiede, die sich ausgleichen, können eine passende Summe ergeben. [F11]

## 12. Signierte Quittung prüfen

Ed25519 deckt die kanonischen Bytes der Quittung ab, außer `signature.value`. Die übrigen Signaturmetadaten sind abgedeckt. Integrität beweist nicht Aktualität, Widerruf, Zulassung, Importer-Kompatibilität oder die Wahrheit des Shops. Datenbankzugriff oder Code auf der Website können privates Material offenlegen. [F12]

**Bevor Sie beginnen**
Lesen Sie die Voraussetzungen und Berechtigungen in Abschnitt 3. Bewahren Sie das vollständige Release und die benötigte Originalevidenz auf. [F03] [F04]

1. Bewahren Sie das originale `ricevuta.json` und die referenzierten CSV-Bytes auf.
2. Lesen Sie `kat3x-catalog-guard/node-key` über Ihren authentifizierten Connector.
3. Vergleichen Sie Knoten, Schlüsselkennung und dekodierten öffentlichen Schlüssel mit der Quittung.
4. Folgen Sie der Prüfung der kanonischen Bytes in der [Technischen Referenz](reference.md).
5. Prüfen Sie SHA-256 und Größe der Original-CSV gegen `source_file`.
6. Laden Sie die Quittung im Signaturprüfbereich der Seite hoch.
7. Wählen Sie **Signatur prüfen**.
8. Lesen Sie die Meldung. Bewerten Sie danach Zustand, Abdeckung und Anfrage getrennt.

**Prüfen**
Ein lokaler Erfolg bedeutet, dass die Signatur zum Schlüssel dieser Installation passt. Die Seite gibt der Prüfung nicht die Original-CSV-Bytes. `chiave_sconosciuta` kann eine mathematisch gültige Signatur außerhalb der bekannten Schlüssel bedeuten. Die Rotation ersetzt den lokal bekannten Schlüssel. Wenn Sie ältere Quittungen prüfen müssen, bewahren Sie vertrauenswürdige Nachweise des öffentlichen Schlüssels getrennt auf. [F12]

Ohne externe Challenge lautet die Anfrage `plugin-locale`. Eine `kernel`-Anfrage wird auf Struktur und UTC-Kalender geprüft. Sie wird nicht auf echte Ausstellung oder frühere Verwendung geprüft. Die anfragende Prüfung muss Aktualität und Wiederverwendung bewerten. `build_digest` erklärt einen Build. Es beweist nicht, welcher PHP-Code läuft. [F12]

**Wenn etwas schiefgeht**
Prüfen Sie Symptom, Evidenz und Abhilfe in Abschnitt 14, bevor Sie den Vorgang wiederholen. Bewahren Sie die Originaldateien auf, um das Ergebnis zu vergleichen. [F14]

### Knotenidentität verwalten

**Bevor Sie beginnen**
Lesen Sie die Voraussetzungen und Berechtigungen in Abschnitt 3. Bewahren Sie das vollständige Release und die benötigte Originalevidenz auf. [F03] [F04]

1. Lesen Sie **Knotenidentität** und ihren Zustand.
2. Wählen Sie für eine geplante Adressänderung derselben Website **Identität beibehalten**; für eine getrennte Kopie **Neue Identität erstellen**.
3. Nutzen Sie **Signaturschlüssel wechseln**, wenn Sie den Unterzeichner ersetzen.
4. Speichern Sie bei Bedarf eine zulässige **Shop-Referenz** mit **Shop-Referenz speichern**.
5. Geben Sie **Zulassungscode** ein und wählen Sie **Zulassungsanfrage erstellen** nur mit einem Code aus Ihrem Zulassungsprozess.
6. Lesen Sie Knotenstatus und öffentlichen Schlüssel erneut.

**Prüfen**
Prüfen Sie Knotenkennung, Schlüsselkennung, `shop_ref` und Zustand gegen Ihre Wahl. Eine neue Identität setzt `shop_ref` auf `locale-non-ammesso` und wechselt den Schlüssel. Die Rotation behält den Knoten, setzt aber `chiave_da_ammettere`. Der Adressfingerabdruck erkennt Änderungen an normalisiertem Host, Port und Pfad. Er erkennt nicht jeden Klon. Das Erstellen einer Zulassungsanfrage sendet nichts und lässt den Knoten nicht zu. [F12]

**Wenn etwas schiefgeht**
Prüfen Sie Symptom, Evidenz und Abhilfe in Abschnitt 14, bevor Sie den Vorgang wiederholen. Bewahren Sie die Originaldateien auf, um das Ergebnis zu vergleichen. [F14]

## 13. Daten und Datenschutz

Uploads liegen in `kat3x-catalog-guard` unter dem Upload-Ordner von WordPress, mit zufälligen Dateinamen und Dateien, die den Zugriff sperren. Apache-Zugriffsregeln wirken nicht bei jedem Host: Ihre Administration muss die Erreichbarkeit auf Ihrem Server prüfen. Das Plugin liest Listen und Katalogdaten, keine Bestellungen und keine Kunden. Es ruft keinen ausgehenden Dienst auf. [F13]

Das Transient pro Benutzer heißt `kat3x_catalog_guard_` gefolgt von der Benutzer-ID. Es läuft nach `3600` Sekunden ab. Ältere temporäre Daten werden beim Lesen abgelehnt. Die stündliche WP-Cron-Bereinigung hängt von Website-Aufrufen ab, daher kann das tatsächliche Löschen später erfolgen. Ein neuer Upload entfernt die temporären Daten der vorherigen Sitzung. Downloads verlängern die Aufbewahrung nicht. [F13]

Die drei gespeicherten Optionen enthalten den Knoten, den privaten Installationsschlüssel und eine Kopie des öffentlichen Schlüssels, mit deaktiviertem Autoload. Datenbankadministratoren oder Code auf der Website können das private Material lesen. Schützen Sie Sicherungen und Kopien. Geben Sie einer getrennten Kopie eine neue Identität. Quittungen lassen Namen weg, aber Längen, Klassifizierung, Pseudonyme von Knoten und Shop und weitere Evidenz können bleiben. Die `prodotto:`-Verweise der Quittung für den Assistenten gelten nur in dieser Quittung. Sie sind keine globalen Kennungen. [F13]

Heruntergeladene lokale Berichte enthalten vollständige Namen. Wenn Sie Unterstützung nutzen, entscheiden Ihre eingerichteten Dienste über Weitergabe und Aufbewahrung jenseits der lokalen Bereinigung. Lokales Deinstallieren widerruft keine externe Registrierung. Abschnitt 4 nennt die genauen Grenzen des Entfernens. [F13]

## 14. Probleme nach Symptom lösen

| Symptom/Code | Wahrscheinliche Ursache | Evidenz | Abhilfe | Grenze |
|---|---|---|---|---|
| `file_too_large` | CSV überschreitet Bytegrenze | Originalgröße | Unter `5242880` reduzieren; Assistent `1048576` | Host kann weniger zulassen |
| `row_limit_exceeded` | Zu viele Zeilen | Gelesene Datenzeilen | Insgesamt höchstens `10000` Zeilen | Vergleiche bleiben getrennt |
| `mapping_invalid` | Ungültige Zuordnung | Schlüssel und doppelte Spaltennutzung | Vorhandene eindeutige Spalten wählen | Aliase sind Vorschläge |
| `decimal_invalid` | Nicht unterstütztes Format | Gewähltes Dezimalzeichen | Punkt oder Komma wählen | Mehrdeutigkeit weiter prüfen |
| `encoding_invalid` | Konvertierung fehlgeschlagen | Originalkodierung | UTF-8 exportieren | Originalbytes behalten |
| `encoding_unsupported` | Konvertierungsunterstützung fehlt | Nicht-UTF-8 und iconv | UTF-8 nutzen oder iconv prüfen | Nicht jede Kodierung |
| `header_invalid` | Leere oder doppelte Kopfzeile | Erster CSV-Datensatz | Eindeutige nichtleere Spaltennamen | CSV-Anführungsregeln gelten |
| `header_missing` | Keine Kopfzeile gelesen | Leere Datei | Kopfzeile ergänzen | Dateiname ist keine Kopfzeile |
| `row_width_invalid` | Falsche Zellenzahl | Kopfzeile und zitierte Zeile | Anführungen und Spalten korrigieren | Mehrzeilige Zellen möglich |
| `identity_invalid` | Ungültige Identitätszelle | SKU-Werte | Vorgesehenen Schlüssel angeben | Kein erfundener Abgleich |
| `session_expired` | Temporärer Zustand abgelaufen | Alter von Sitzung und Datei | Originale neu laden und vergleichen | Cache-Ergebnis reicht nicht |
| `upload_invalid` | Upload unvollständig | Dateiauswahl und Hostgrenzen | Zulässigen Upload wiederholen | Host kann vorher ablehnen |
| `woocommerce_unavailable` | Leser nicht verfügbar | Aktives WooCommerce | Quelle herstellen und erneut lesen | Keine erfundene Quelle |
| `numeric_range_exceeded` | Rechengrenze überschritten | Gewählte Größen | Werte und Abdeckung prüfen | Begrenzte Summen |
| `load_check_failed` | Release-Paar inkonsistent | Installierte vollständige Dateien | Passendes Paar herstellen | CSV repariert keinen Code |
| `node_address_changed` | Adressfingerabdruck geändert | Knotenzustand und Websitezweck | Gleiche oder neue Identität bewusst wählen | Kopien brauchen eigene Identität |
| `key_invalid` | Ungültiger oder inkonsistenter Schlüssel | Knoten-/Schlüsselstatus | Wiederherstellung oder bewusste Rotation prüfen | Keine stille Neuerzeugung beim Lesen |
| `shop_ref_invalid` | Ungültiges Referenzformat | Eingegebene Referenz | Referenzformat verwenden | Kein Anzeigename |
| `node_permission_denied` | Verwaltungsberechtigung fehlt | `manage_options` | Berechtigte Verwaltung nutzen | Leserecht reicht nicht |
| `admission_code_invalid` | Ungültiger Zulassungscode | Code des Zulassungsprozesses | Zulässigen Code angeben | Anfrage ist keine Zulassung |
| `operation_failed` | Nicht offengelegter Vorgangsfehler | Schritt und synthetische Reproduktion | Muster wiederholen, dann Support | Eingaben und Pfade verborgen |

Meldungen nutzen feste Codes. Sie wiederholen keine Zellen, Dateipfade oder Transportdetails. Die genauen übersetzten Meldungen der Seite stehen unten. Ist ein Zustand `conflict` oder `stale`, untersuchen Sie die Quelle. Behandeln Sie ein leeres Ergebnis nicht als Genehmigung. Technische Fehlernamen und interne Fehlergrenzen stehen in der [Technischen Referenz](reference.md). [F14]

| Angezeigte Meldung | Zugehörige Evidenz | Abhilfe und Grenze |
|---|---|---|
| Sie haben keine Berechtigung, Catalog Guard zu verwenden. | `manage_woocommerce` | Zugriff, Sitzung oder vertrauenswürdiges Original prüfen; eine gültige Signatur beweist keinen korrekten aktuellen Shop. |
| Die Sitzung ist abgelaufen. Laden Sie die Dateien erneut. | `session_expired` | Zugriff, Sitzung oder vertrauenswürdiges Original prüfen; eine gültige Signatur beweist keinen korrekten aktuellen Shop. |
| Knoten nicht verfügbar. Aktivieren Sie das Plugin erneut oder prüfen Sie den lokalen Schlüssel. | `node_invalid / key_invalid` | Zugriff, Sitzung oder vertrauenswürdiges Original prüfen; eine gültige Signatur beweist keinen korrekten aktuellen Shop. |
| Der Vorgang konnte nicht abgeschlossen werden. Code: | `operation_failed` | Zugriff, Sitzung oder vertrauenswürdiges Original prüfen; eine gültige Signatur beweist keinen korrekten aktuellen Shop. |
| Der Beleg enthält keine Signatur. | `firma_assente` | Zugriff, Sitzung oder vertrauenswürdiges Original prüfen; eine gültige Signatur beweist keinen korrekten aktuellen Shop. |
| Die Signaturprüfung konnte nicht ausgeführt werden. | `non_verificabile` | Zugriff, Sitzung oder vertrauenswürdiges Original prüfen; eine gültige Signatur beweist keinen korrekten aktuellen Shop. |
| Die Signatur stimmt nicht mit dem Beleg überein. | `firma_non_valida` | Zugriff, Sitzung oder vertrauenswürdiges Original prüfen; eine gültige Signatur beweist keinen korrekten aktuellen Shop. |
| Ein referenzierter Inhalt wurde geändert. | `contenuto_cambiato` | Zugriff, Sitzung oder vertrauenswürdiges Original prüfen; eine gültige Signatur beweist keinen korrekten aktuellen Shop. |
| Der Signaturschlüssel ist dieser Installation nicht bekannt. | `chiave_sconosciuta` | Zugriff, Sitzung oder vertrauenswürdiges Original prüfen; eine gültige Signatur beweist keinen korrekten aktuellen Shop. |
| Die Signatur stimmt mit diesem Installationsschlüssel überein. Dies belegt weder die Aktualität noch die Richtigkeit der Shop-Daten. | `firma_valida` | Zugriff, Sitzung oder vertrauenswürdiges Original prüfen; eine gültige Signatur beweist keinen korrekten aktuellen Shop. |

## 15. Häufige Fragen

### Korrigiert es Unterschiede?
Nein. Es liest und vergleicht. Sie entscheiden, ob und wie Sie in Ihrer gewohnten Arbeitsweise handeln. [F15]

### Ist ausschließlich SKU erforderlich?
Ja. Optionale Felder brauchen Zuordnungen. Fehlt etwas, wovon sie abhängen, sind die abhängigen Summen nicht berechenbar. [F15]

### Bedeutet verified einen erfolgreichen Import?
Nein. Es geht um Übereinstimmung zwischen Lesungen und um Abdeckung. Es geht nicht darum, wie ein Importer gelaufen ist, und nicht um geschäftliche Richtigkeit. [F15]

### Kann ich eine Auswahl vergleichen?
Ja. Lassen Sie die Wahl des ganzen Katalogs aus, wenn die Datei eine Teilmenge ist. Befunde zu unerwarteten Produkten in der Quittung hängen von dieser Wahl ab. [F15]

### Warum unterscheiden sich signierte und unsignierte Downloads?
Sie haben unterschiedliche Zwecke und Exportregeln. Das lokale JSON behält alle Details des Vergleichs. Signierte Quittungen reduzieren sie. Die Quittung für einen Assistenten ersetzt zusätzlich SKU-Verweise. [F15]

### Brauche ich einen Assistenten?
Nein. Die Seite funktioniert ohne Modell. Optionale Unterstützung braucht Ihren eingerichteten Connector, Authentifizierung und Zustimmung. [F15]

### Was passiert beim Kopieren der Website?
Die Datenbankkopie kann den alten Knoten und Unterzeichner enthalten. Erstellen Sie für eine getrennte Kopie eine neue Identität und lesen Sie danach Knoten- und Schlüsseldaten erneut. Eine Adressänderung kann das Signieren blockieren, bis Sie sie klären. [F15]

### Widerruft Löschen den Unterzeichner extern?
Nein. Die Deinstallation entfernt die lokalen Optionen. Externer Widerruf und die Prüfung älterer Quittungen sind getrennte Prozesse. [F15]

## 16. Kompatibilität und Grenzen

Die Karte nennt als getestet WordPress `7.1.3` und WooCommerce `11.2.1`. Mindestens nötig sind WordPress `6.9` und PHP `8.1`. Die Release-Bank führt den Guard allein, die Koexistenz-Sonde und beide zusammen geladen aus. Das deckt nicht jede Kombination aus Theme, Erweiterung, Host oder Importer ab. Die Liste der zugelassenen Kombinationen ist leer; `combo_unknown` ist keine Genehmigung. [F16]

Die netzwerkweite Aktivierung wird abgelehnt. Der Abgleich nutzt die SKU, nicht den Namen. Variantennamen und Attribute sind vom Shop-Vergleich ausgeschlossen. Eine gemeinsame Datenbank, gleichzeitige Änderungen und ein alter REST-Cache können die beiden Lesungen begrenzen. Ohne `intl` bleiben die ursprünglichen Unicode-Unterschiede. [F16]

CSV-Grenze der Seite: `5242880` Byte pro Datei. CSV-Grenze für den Assistenten: `1048576` Byte. Datenzeilen: `10000`, für zwei Dateien zusammen. Das Hosting kann kleinere Upload-Grenzen setzen. Eine Datei aufzuteilen oder eine Lesung zu wiederholen, fügt Berichte nicht zu einer vollständigen Historie zusammen. [F16]

## 17. Version und Support

Diese Anleitung dokumentiert `0.5.1`. Lesen Sie das Änderungsprotokoll im passenden `readme.txt`. Für Support nennen Sie Release, Schritt, festen Fehlercode, Zustand und ausgeschlossene Felder, mit einer synthetischen Reproduktion. Geben Sie kein privates Schlüsselmaterial und keinen vollständigen Produktionsbericht weiter. [F17]

Verwenden Sie das Forum des WordPress.org-Eintrags, sobald verfügbar; Veröffentlichung wird hier nicht behauptet. Plattformhilfe unter [WordPress-Plugins](https://wordpress.org/plugins/) und [WooCommerce-Dokumentation](https://woocommerce.com/documentation/). [F17]
