# Kat3x Security Status Adapter · 0.1.1

**Le probleme.** Le gerant d'une boutique ne sait souvent pas, d'un coup d'oeil, si le site est protege. La console de securite est pleine de details techniques et d'alertes difficiles a lire.

**La solution.** Ce plugin montre a l'administrateur du site un etat court : protege, a surveiller, non verifiable, ancien ou non disponible. Il compte les alertes des derniers jours et propose les controles qu'une personne doit faire. Il ne change jamais rien.

**Exemple.** L'administrateur demande "mon site est-il protege ?". La reponse est : "a surveiller : la connexion en deux etapes manque pour les administrateurs". La liste dit "activer la connexion en deux etapes pour les administrateurs", et une personne le fait dans la console.

## Trois etapes
1. **Activer.** Installez WooCommerce et ce plugin sur le site.
2. **Relier.** Le composant de securite choisi pour le site transmet son etat au plugin. Sans ce lien, la reponse est "non verifiable".
3. **Verifier.** Ouvrez WooCommerce > Kat3x Security Status Adapter en tant qu'administrateur : vous voyez ce qui est relie et l'etat actuel.

## Ce qu'il ne fait jamais
Il ne bloque, ne supprime et ne change jamais les reglages, les utilisateurs, les roles, les cles ou les plugins. Il ne montre ni adresses, ni noms d'utilisateur, ni e-mails, et ne se connecte a aucun autre site.

## Limites
Le plugin ne protege pas le site tout seul : c'est le composant de securite choisi qui le fait. Seul l'administrateur peut lire. Le registre des incidents et les notifications ne sont pas dans cette version.
