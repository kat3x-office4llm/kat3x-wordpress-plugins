# Kat3x Store Onboarding · 0.1.1

**Le probleme.** Un nouveau client veut utiliser son application de discussion avec la boutique et avec son propre site, mais ne sait pas par ou commencer. Beaucoup finissent par coller un mot de passe dans la discussion, ce qui n'est jamais sur.

**La solution.** Ce plugin, sur la boutique, donne des etapes claires en cinq langues et ne demande jamais de mot de passe, de cle ou de code. Il montre ce que la boutique voit de la session du client et guide une premiere tache avec le plugin Guard sur le site du client. A la fin, le client peut apporter un recu signe, et la boutique verifie qu'il est intact.

**Exemple.** Un client demande a la discussion "comment relier mon site ?". La discussion lit les etapes : installer le Guard, creer un mot de passe separe dans le profil WordPress, le saisir seulement dans les reglages de l'application, jamais dans la discussion. Ensuite le client apporte le recu du premier controle et la boutique repond "intact, version 0.4.1".

## Trois etapes
1. **Activer.** Installer WooCommerce et ce plugin sur la boutique.
2. **Verifier.** Ouvrir WooCommerce > Kat3x Store Onboarding : la page montre quelles parties de la boutique sont reliees.
3. **Essayer.** Demander a la discussion les etapes, dans votre langue.

## Ce qu'il ne fait jamais
Il ne se connecte jamais au site du client, n'y installe et n'y change rien, ne garde aucun recu et ne demande jamais de mot de passe.

## Limites
Le controle d'un recu dit qu'il n'a pas ete modifie et quelle version l'a produit. Il ne dit pas a qui appartient le site. Sans paquet de langue, les etapes restent en anglais et la reponse le dit.
