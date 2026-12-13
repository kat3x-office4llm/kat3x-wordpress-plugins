# Kat3x View Statistics · 0.1.1

**Das Problem.** Das Shop-Team will wissen, wie viele Menschen eine Anleitung lesen, ein Produkt herunterladen oder bezahlen. Viele Statistik-Werkzeuge mischen sehr verschiedene Zahlen, speichern Daten zu jedem Besucher und zeigen null, wenn sie einfach nicht nachgesehen haben.

**Die Lösung.** Dieses Plugin zeigt wenige Zahlen des Shops für einen Zeitraum, ohne Daten über Personen. Zu jeder Zahl sagt es, ob sie gemessen wurde, für wie viele Tage und aus welcher Quelle. Eine fehlende Quelle erscheint als "nicht verfügbar", nie als null.

**Beispiel.** Die Shop-Leitung öffnet die Seite der letzten Woche: 4 gelesene Anleitungen, 1 Download, 1 bezahlte Bestellung, Abdeckung vollständig. Die Zahl der Installationsversuche sagt "nicht verfügbar", weil diese Quelle noch nicht verbunden ist.

## Drei Schritte
1. **Aktivieren.** WooCommerce und dieses Plugin im Shop installieren.
2. **Öffnen.** WooCommerce > Kat3x View Statistics: Sie sehen die letzten sieben Tage.
3. **Lesen.** Prüfen Sie die Zeile zur Abdeckung, bevor Sie zwei Zahlen vergleichen.

## Was es nie tut
Es zeigt nie eine Person, eine Adresse, einen Benutzer, eine Bestellnummer oder einen Betrag und verbindet sich nie mit anderen Websites.

## Grenzen
Die Zahlen kommen aus einer Übersicht, die ein anderer Teil des Shops vorbereitet. Diese erste Version sammelt selbst keine Besuche: ohne die Übersicht sagt die Seite "nicht verfügbar".
