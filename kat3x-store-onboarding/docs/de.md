# Kat3x Store Onboarding · 0.1.1

**Das Problem.** Ein neuer Kunde will seine Chat-App mit dem Shop und mit der eigenen Website nutzen, weiss aber nicht, wo er anfangen soll. Viele fuegen dann ein Passwort in den Chat ein, und das ist nie sicher.

**Die Loesung.** Dieses Plugin gibt im Shop klare Schritte in fuenf Sprachen und fragt nie nach einem Passwort, einem Schluessel oder einem Code. Es zeigt, was der Shop von der eigenen Sitzung des Kunden sieht, und fuehrt durch eine erste Aufgabe mit dem Plugin Guard auf der Website des Kunden. Am Ende kann der Kunde einen signierten Beleg bringen, und der Shop prueft, ob er unveraendert ist.

**Beispiel.** Ein Kunde fragt den Chat: "Wie verbinde ich meine Website?". Der Chat liest die Schritte: Guard installieren, im WordPress-Profil ein eigenes Passwort anlegen, es nur in den Einstellungen der Chat-App eingeben, nie im Chat. Dann bringt der Kunde den Beleg der ersten Pruefung, und der Shop antwortet: "unveraendert, Version 0.4.1".

## Drei Schritte
1. **Aktivieren.** WooCommerce und dieses Plugin im Shop installieren.
2. **Pruefen.** WooCommerce > Kat3x Store Onboarding oeffnen: Die Seite zeigt, welche Teile des Shops verbunden sind.
3. **Ausprobieren.** Den Chat in der eigenen Sprache nach den Schritten fragen.

## Was es nie tut
Es verbindet sich nie mit der Website des Kunden, installiert oder aendert dort nichts, bewahrt keinen Beleg auf und fragt nie nach einem Passwort.

## Grenzen
Die Pruefung eines Belegs sagt, dass er nicht veraendert wurde und welche Version ihn erstellt hat. Sie sagt nicht, wem die Website gehoert. Ohne Sprachpaket bleiben die Schritte auf Englisch, und die Antwort sagt das.
