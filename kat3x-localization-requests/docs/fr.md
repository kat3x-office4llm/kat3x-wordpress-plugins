# Kat3x Localization Requests · 0.1.1

**Le problème.** Un client veut lire un plugin ou un guide de la boutique dans sa propre langue. Il ne sait pas si une traduction vérifiée existe déjà, et il ne doit jamais recevoir une traduction automatique rapide que personne n'a vérifiée.

**La solution.** Ce plugin, sur la boutique, liste les langues que la boutique prend en charge et dit si une traduction vérifiée existe pour une version d'un plugin ou pour un guide public. Quand la langue manque, il le dit et donne la langue de repli. Un client connecté peut aussi voir l'aperçu d'une demande pour une nouvelle langue et suivre l'état de ses propres demandes.

**Exemple.** Un client demande au chat : "le guide SYN-G01 existe-t-il en coréen ?". Le chat interroge la boutique et reçoit la réponse "non disponible, lisible en anglais". Ensuite le client voit dans l'aperçu que rien n'existe encore et que l'envoi d'une demande n'est pas possible dans cette version.

## Trois étapes
1. **Activer.** Installez WooCommerce et ce plugin sur la boutique.
2. **Vérifier.** Ouvrez WooCommerce > Kat3x Localization Requests : la page montre quelles parties de la boutique sont reliées.
3. **Essayer.** Demandez au chat dans quelles langues un plugin ou un guide peut être lu.

## Ce qu'il ne fait jamais
Il ne traduit jamais, ne vérifie aucun texte et ne livre aucun fichier. Il ne montre jamais les guides privés d'un client à un autre client ou aux visiteurs.

## Limites
L'envoi d'une demande pour une nouvelle langue n'est pas actif dans cette version. La liste des langues, le catalogue et les traductions viennent d'autres parties de la boutique : quand l'un manque, la réponse le dit.
