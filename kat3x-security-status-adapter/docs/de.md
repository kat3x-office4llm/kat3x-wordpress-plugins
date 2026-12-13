# Kat3x Security Status Adapter · 0.1.1

**Das Problem.** Wer einen Shop betreibt, sieht oft nicht auf einen Blick, ob die Seite geschuetzt ist. Die Sicherheitskonsole ist voller technischer Details und schwer lesbarer Warnungen.

**Die Loesung.** Dieses Plugin zeigt dem Administrator der Seite einen kurzen Status: geschuetzt, pruefen, nicht pruefbar, veraltet oder nicht verfuegbar. Es zaehlt die Warnungen der letzten Tage und schlaegt Pruefungen vor, die ein Mensch machen soll. Es aendert nie etwas.

**Beispiel.** Der Administrator fragt "ist meine Seite geschuetzt?". Die Antwort lautet: "pruefen: die Anmeldung in zwei Schritten fuer Administratoren fehlt". In der Liste steht "Anmeldung in zwei Schritten fuer Administratoren einschalten", und ein Mensch tut das in der Konsole.

## Drei Schritte
1. **Aktivieren.** WooCommerce und dieses Plugin auf der Seite installieren.
2. **Verbinden.** Die gewaehlte Sicherheitskomponente gibt ihren Zustand an das Plugin. Ohne diese Verbindung lautet die Antwort "nicht pruefbar".
3. **Pruefen.** WooCommerce > Kat3x Security Status Adapter als Administrator oeffnen: dort steht, was verbunden ist, und der aktuelle Status.

## Was es nie tut
Es blockiert, loescht oder aendert nie Einstellungen, Benutzer, Rollen, Schluessel oder Plugins. Es zeigt keine Adressen, Benutzernamen oder E-Mails und verbindet sich mit keiner anderen Seite.

## Grenzen
Das Plugin schuetzt die Seite nicht selbst: das tut die gewaehlte Sicherheitskomponente. Nur der Administrator kann lesen. Das Vorfallregister und Benachrichtigungen sind nicht Teil dieser Version.
