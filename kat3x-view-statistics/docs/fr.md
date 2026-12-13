# Kat3x View Statistics · 0.1.1

**Le problème.** L'équipe de la boutique veut savoir combien de personnes lisent un guide, téléchargent un produit ou le paient. Beaucoup d'outils de statistiques mélangent des chiffres très différents, gardent des données sur chaque visiteur et affichent zéro quand ils n'ont tout simplement pas regardé.

**La solution.** Cette extension affiche quelques chiffres de la boutique pour une période, sans aucune donnée sur les personnes. Pour chaque chiffre, elle dit s'il a été mesuré, pendant combien de jours et de quelle source. Une source absente apparaît comme "non disponible", jamais comme zéro.

**Exemple.** Le responsable de la boutique ouvre la page de la semaine passée : 4 lectures de guides, 1 téléchargement, 1 commande payée, couverture complète. Le nombre de tentatives d'installation dit "non disponible", car cette source n'est pas encore reliée.

## Trois étapes
1. **Activer.** Installez WooCommerce et cette extension sur la boutique.
2. **Ouvrir.** Allez dans WooCommerce > Kat3x View Statistics : vous voyez les sept derniers jours.
3. **Lire.** Regardez la ligne de couverture avant de comparer deux chiffres.

## Ce qu'elle ne fait jamais
Elle n'affiche jamais une personne, une adresse, un utilisateur, un numéro de commande ou un montant, et ne se connecte jamais à d'autres sites.

## Limites
Les chiffres viennent d'un résumé qu'une autre partie de la boutique prépare. Cette première version ne collecte pas les visites elle-même : sans le résumé, la page dit "non disponible".
