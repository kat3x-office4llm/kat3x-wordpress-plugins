# Kat3x Catalog Guard · 0.5.1

Vous recevez des listes de produits et vous devez savoir où elles diffèrent entre elles ou de votre boutique.
Catalog Guard compare deux listes de produits, ou une liste avec le catalogue WooCommerce actuel.
Il montre les différences, les clés en double et les valeurs qui ne se lisent pas sans doute.
Cette release lit les données du catalogue. Elle ne modifie pas les produits.
Gardez les fichiers originaux avec le rapport, pour vérifier plus tard ce qu’il a couvert. [F01]

## 1. Quel problème il résout et où il s’arrête

Le problème : Vous recevez des listes de produits de fournisseurs, d’exports ou d’imports, et les prix, les stocks ou les codes UGS peuvent différer entre deux listes ou entre une liste et votre boutique. Vérifier ligne par ligne à la main prend du temps, et une seule ligne fausse peut passer inaperçue.

Ce qu’il fait : Catalog Guard compare deux fichiers de valeurs séparées par des virgules (CSV). Il peut aussi comparer un fichier avec ce que la boutique montre maintenant. L’unité de gestion de stock (UGS, en anglais SKU) est la clé qui associe les lignes. Vous confirmez les colonnes et les conventions décimales. Ensuite vous lisez les différences et le rapprochement des totaux. [F01]

Ce qu’il ne fait pas :

- Il n’importe, ne répare, ne supprime et ne met à jour aucun produit.
- Il ne lit ni les commandes ni les données des clients.
- Il n’appelle aucun service externe.
- Un rapport décrit seulement ce qu’il a couvert. Il ne prouve pas qu’une boutique entière ou un importateur sont corrects.

Tout ce que décrit ce guide appartient à la release `0.5.1`. Aucune édition future n’est présentée comme disponible. La comparaison avec la boutique utilise deux couches de lecture au-dessus de la même base de données. Une erreur dans cette base touche les deux couches, donc leur accord ne peut pas prouver ce qui est vrai dans la boutique. Une signature protège l’intégrité de la déclaration du nœud, dans la mesure où vous faites confiance à sa clé. Un site compromis peut signer des données fausses. [F01]

## 2. Choisir votre parcours

| Objectif | Lecture |
|---|---|
| Comparer et enquêter | Sections 4–9, 13, 14 |
| Administrer l'installation | Sections 2, 3, 12, 15 |
| Intégrer ou vérifier les octets | [Référence technique](reference.md) |
| Utiliser un assistant configuré | Section 10 |

Commencez par la démonstration intégrée quand vous utilisez une nouvelle installation pour la première fois. Quand vous examinez le rapport d’une autre personne, commencez par l’identité des fichiers sources, les champs associés et l’état de l’observation. Un total identique ne veut pas dire que chaque produit est identique. Un rapport sans exception peut quand même laisser de côté des champs non associés. [F02]

## 3. Prérequis

Il vous faut :

- WordPress `6.9` ou plus récent.
- PHP `8.1` ou plus récent.
- WooCommerce actif.

La carte de la release indique WordPress `7.1.3` et WooCommerce `11.2.1` comme testés. PHP sodium prend en charge les clés et les signatures. La conversion Windows-1252 exige `iconv`. La classification de la normalisation Unicode exige `intl`. Sans `intl`, les différences originales restent et une note de repli peut apparaître. [F03]

La page et les quatre outils de l’assistant exigent `manage_woocommerce`. Les réglages du nœud exigent aussi `manage_options`. Sans le droit de lecture, la page est refusée. Sans le droit d’administration, les commandes d’identité sont cachées. L’activation réseau est refusée : activez le plugin site par site. La page ne demande pas de modèle d’intelligence artificielle. L’assistance facultative demande votre connecteur configuré, l’authentification et votre consentement. [F03]

## 4. Installer, mettre à jour et retirer

### Installer la release complète

**Avant de commencer**
Lisez les prérequis et les droits de la section 3. Gardez la release complète et les preuves originales dont vous avez besoin. [F03] [F04]

1. Ouvrez l’écran de téléversement des plugins de WordPress.
2. Téléversez `kat3x-catalog-guard-0.5.1.zip`.
3. Activez-le pour le site individuel.
4. Ouvrez **Kat3x Catalog Guard** sous WooCommerce.
5. Vérifiez que les commandes de chargement de fichiers apparaissent.

**Vérifier**
Trouvez **Utiliser l’exemple de démonstration** et les deux modes de comparaison. L’activation crée le matériel du nœud et de la clé, ou le réutilise. Utilisez le ZIP distribuable, pas le ZIP du banc ou de test. Si la page est refusée, vérifiez les droits. Si l’activation réseau est refusée, activez sur un site individuel. [F04]

**En cas de problème**
Vérifiez le symptôme, la preuve et le remède dans la section 14 avant de répéter l’opération. Gardez les fichiers originaux pour comparer le résultat. [F14]

### Actualiser avec une paire cohérente

**Avant de commencer**
Lisez les prérequis et les droits de la section 3. Gardez la release complète et les preuves originales dont vous avez besoin. [F03] [F04]

1. Gardez la release complète précédente et votre sauvegarde de maintenance.
2. Installez la release complète de remplacement correspondante.
3. Activez-la et exécutez la section 5.

**Vérifier**
Comparez les comptages et les totaux de la démonstration avec la section 5. Le code et la configuration doivent aller ensemble. Une erreur du contrôle de chargement est un problème d’installation. Ce n’est pas une raison de modifier le CSV. Le matériel valide du nœud est réutilisé. L’activation peut restaurer la copie publique à partir du matériel de clé enregistré valide. Elle ne récupère pas une clé privée invalide. Pour revenir en arrière, il faut la paire précédente correspondante. [F04]

**En cas de problème**
Vérifiez le symptôme, la preuve et le remède dans la section 14 avant de répéter l’opération. Gardez les fichiers originaux pour comparer le résultat. [F14]

### Désactiver et désinstaller

**Avant de commencer**
Lisez les prérequis et les droits de la section 3. Gardez la release complète et les preuves originales dont vous avez besoin. [F03] [F04]

1. Téléchargez les preuves dont vous avez besoin avant de désactiver.
2. Désactivez le plugin dans WordPress.
3. Supprimez le plugin dans WordPress quand vous voulez le désinstaller.

**Vérifier**
La désactivation retire l’événement de nettoyage planifié. Elle retire les données temporaires des téléversements et supprime le transient de comparaison de l’utilisateur courant. La désinstallation supprime `kat3x_catalog_guard_node`, `kat3x_catalog_guard_installation` et `kat3x_catalog_guard_installation_public`. Elle ne parcourt pas les transients des autres utilisateurs. Elle ne retire pas le dossier protégé des téléversements avec son contenu. Le retrait local ne révoque aucun enregistrement externe. [F04]

**En cas de problème**
Vérifiez le symptôme, la preuve et le remède dans la section 14 avant de répéter l’opération. Gardez les fichiers originaux pour comparer le résultat. [F14]

## 5. Exécuter l'échantillon

**Avant de commencer**
Lisez les prérequis et les droits de la section 3. Gardez la release complète et les preuves originales dont vous avez besoin. [F03] [F04]

1. Ouvrez la page Guard.
2. Sélectionnez **Utiliser l’exemple de démonstration**.
3. Examinez **2. Associer les colonnes**.
4. Gardez les associations proposées, avec point décimal pour A et virgule décimale pour B.
5. Sélectionnez **Comparer**.
6. Examinez **Exceptions** et **Rapprochement des totaux**.
7. Téléchargez le CSV des exceptions et le rapport local non signé.

**Vérifier**
Attendez `15` exceptions : `9` valeurs différentes, `2` seulement dans A, `1` seulement dans B, `1` clé en double, `1` lecture ambiguë et `1` valeur illisible. Clés : `20` dans A, `19` dans B et `17` associées de façon unique. Totaux de stock : `1672` et `1613`, différence `59`. Totaux de valeur : `1288400` et `1214990` centimes, différence `73410`. L’oracle vérifie chaque exception, pas seulement le nombre. [F05]

La démonstration teste la comparaison de fichiers. Elle ne teste ni un importateur ni la couverture de la boutique. Sans `intl`, la classification Unicode des noms peut changer. La différence originale reste et le rapport affiche `normalizzazione_non_disponibile`. Lisez ensemble les valeurs des lignes et la classification. Si la démonstration échoue, répétez-la dans une nouvelle session et vérifiez l’installation avant d’examiner vos propres données. [F05]

**En cas de problème**
Vérifiez le symptôme, la preuve et le remède dans la section 14 avant de répéter l’opération. Gardez les fichiers originaux pour comparer le résultat. [F14]

## 6. Comparer deux listes

Utilisez cette activité quand vous avez deux listes et voulez voir où elles diffèrent. Le résultat compare les champs associés dans A et B. Les totaux calculent A moins B. Une différence ne vous dit pas quel côté modifier. [F06]

Exemple (données synthétiques) :
- Avant : La liste A indique que `SYN-A1` coûte `10.00` et que `SYN-A2` a `5` unités en stock. La liste B indique `12.00` et `4`. Vous ne savez pas quelles lignes diffèrent.
- Après : Le rapport montre une différence de prix pour `SYN-A1` et une différence de stock pour `SYN-A2`, chacune avec la référence de la ligne originale.

**Avant de commencer**
Préparez des clés UGS stables et des en-têtes uniques. Seule la clé est obligatoire. Pour comparer un champ facultatif, associez-le des deux côtés. Les totaux qui demandent un champ non associé ne sont pas calculables. Chaque CSV admet `5242880` octets. Les deux fichiers ensemble admettent `10000` lignes de données. Gardez les originaux à part des exports. [F06]

Utilisez ce A synthétique. Dans B, passez le prix de `SYN-A1` à `12.00` et le stock de `SYN-A2` à `4`.

```csv
SKU,Name,Regular price,Stock
SYN-A1,SYN-item-A,10.00,2
SYN-A2,SYN-item-B,8.00,5
```

1. Choisissez **Comparer deux fichiers**.
2. Sélectionnez A dans **Fichier A (CSV, jusqu’à 5 Mo)**.
3. Sélectionnez B dans **Fichier B (requis pour comparer deux fichiers)**.
4. Sélectionnez **Charger les fichiers**.
5. Examinez **2. Associer les colonnes** et **Autres possibilités :**.
6. Sélectionnez la clé et chaque champ facultatif des deux côtés.
7. Confirmez **Convention décimale des prix** pour chaque fichier.
8. Sélectionnez **Comparer**.
9. Lisez les exceptions, les champs exclus et le rapprochement.
10. Téléchargez le CSV des exceptions et le rapport local.

**Vérifier**
Trouvez la différence de prix de `SYN-A1` et la différence de stock de `SYN-A2`. Confirmez les champs et les références des lignes originales. Vérifiez les catégories qui expliquent l’écart des totaux. Un total rapproché peut quand même contenir des différences sur des lignes isolées. Zéro exception peut apparaître avec des champs non associés. [F06]

**En cas de problème**
Utilisez **Modifier la correspondance des colonnes** pour corriger une proposition. Même un alias exact n’est qu’une proposition sur un en-tête. Il ne confirme pas ce que la colonne signifie pour votre activité. Utilisez **Sans correspondance** pour un champ facultatif que vous ne savez pas identifier. N’associez pas une colonne à plusieurs champs. Vérifiez décimales et encodage avant de modifier des valeurs. Après l’expiration de la session, chargez de nouveau les originaux. [F06]

## 7. Comparer une liste à la boutique

Utilisez cette activité avant ou après un import que vous lancez avec votre propre outil. La phase d’importation sert seulement d’étiquette à la preuve. Elle ne lance pas d’import et ne reconstruit pas le catalogue précédent. [F07]

Exemple (données synthétiques) :
- Avant : Vous avez importé une liste synthétique avec `SYN-A1` à `10.00`. Vous n’êtes pas sûr que la boutique affiche maintenant le même prix.
- Après : Le rapport montre d’abord l’état de la lecture. Si la boutique affiche un autre prix pour `SYN-A1`, le rapport le liste comme constat, avec les champs non comparés.

**Avant de commencer**
Décidez si A décrit une sélection ou tout le catalogue. Le choix du catalogue entier décide si la preuve signale les produits inattendus. Les produits sans UGS sont comptés à part. Les noms des variations sont exclus, car WooCommerce les génère à partir des parents et des attributs. Les deux lecteurs, le lecteur REST interne et le lecteur de base de données, sont locaux et utilisent la même base. Si le second lecteur manque, la couverture est partielle. [F07]

1. Sélectionnez A dans **Fichier A (CSV, jusqu’à 5 Mo)**.
2. Choisissez **Comparer avec la boutique (lecture seule)**.
3. Sélectionnez **Charger les fichiers**.
4. Confirmez la clé et les colonnes prises en charge.
5. Vérifiez **Convention décimale des prix** ; le mode boutique part du réglage de la boutique.
6. Choisissez **Avant l’importation** ou **Après l’importation** dans **Phase d’importation**.
7. Activez **Le fichier décrit l’ensemble du catalogue (signaler les produits inattendus)** seulement quand c’est vrai.
8. Sélectionnez **Comparer**.
9. Lisez l’état, les raisons, la couverture et les exclusions avant les constats.
10. Téléchargez le rapport local et la preuve signée proposée.

**Vérifier**
Confirmez la phase, l’empreinte de la source, l’association et la couverture. Lisez **Produits sans UGS (non comparés) :**, la couverture des pages et **Champs non comparés :**. Pour une UGS synthétique en doute, vérifiez les valeurs actuelles de WooCommerce comme observation séparée à un moment plus tard. Les changements entre les deux observations peuvent expliquer une nouvelle différence. [F07]

**En cas de problème**
Examinez `conflict` ou `stale` avant de relancer la comparaison. Avec `conflict`, `stale`, `unknown` et `denied`, les constats de comparaison sont vidés et les totaux deviennent non calculables. Des lignes vides dans ces états n’approuvent pas le catalogue. Pour `partial`, lisez les raisons. Le stock géré par le parent indique le parent comme origine. Les attributs et les champs personnalisés non pris en charge restent hors de cette comparaison. [F07]

## 8. Conserver et examiner les preuves

Utilisez cette activité quand vous devez garder la preuve d’un résultat ou l’étudier ligne par ligne. Utilisez le CSV des exceptions pour étudier les lignes. Utilisez le JSON local pour la comparaison complète. Utilisez une preuve signée pour vérifier l’intégrité de la déclaration du nœud. Ces fichiers ont des buts différents et des règles de diffusion différentes. [F08]

Exemple (données synthétiques) :
- Avant : La démonstration montre `15` exceptions à l’écran. Vous voulez étudier seulement les valeurs différentes et garder une preuve.
- Après : **Filtrer par type** montre une seule classe. **Tous les types** montre de nouveau les `15`. Vous gardez ensemble `eccezioni.csv`, `resoconto.json` et les fichiers CSV originaux.

**Avant de commencer**
Le rapport local contient les noms et les valeurs complets. Les preuves signées omettent le contenu des noms. La preuve donnée à un assistant remplace aussi les références UGS par des identifiants opaques, valables seulement dans cette preuve. Le téléchargement signé de la page et la réponse signée pour l’assistant montrent des parties différentes du résultat. Retirer seulement les noms ne rend pas les preuves anonymes. [F08]

1. Ouvrez **Exceptions**.
2. Utilisez **Filtrer par type** pour regarder une seule classe.
3. Revenez à **Tous les types** avant de conclure sur tout le résultat.
4. Sélectionnez **Télécharger les exceptions au format CSV** pour `eccezioni.csv`.
5. Sélectionnez **Télécharger le rapport local au format JSON (non signé)** pour `resoconto.json`.
6. Sélectionnez **Télécharger le reçu signé au format JSON (noms omis)** quand il est proposé.
7. Gardez les fichiers CSV originaux avec les téléchargements.
8. Suivez la section 12 pour vérifier une signature.

**Vérifier**
Ouvrez les fichiers en local. Vérifiez la release, les comptages sans filtre et le rapprochement. Le CSV des exceptions utilise UTF-8 avec indicateur d’ordre des octets, des points-virgules, des cellules entre guillemets et des fins de ligne CRLF. Les valeurs qui commencent comme une formule reçoivent une apostrophe pour l’export vers le tableur. Quand c’est important, utilisez les valeurs sources du JSON local. [F08]

**En cas de problème**
Téléchargez avant l’expiration de la session. Même les résultats en cache demandent les fichiers temporaires de l’utilisateur. Avec `session_expired`, chargez de nouveau les originaux et comparez de nouveau. Le filtre change l’affichage, pas le résultat. Pour l’assistance, préparez une reproduction synthétique au lieu de partager un rapport complet de production. [F08]

## 9. Préparer les fichiers

| Champ | Obligatoire | Exemple | Notes |
|---|---|---|---|
| SKU → `chiave` | Oui | `SYN-A1` | Clé de rapprochement ; doublons signalés |
| Name → `nome` | Non | `SYN-item-A` | Octets originaux ; noms de variations exclus dans la boutique |
| Regular price → `prezzo` | Non | `10.00` | Confirmez la convention décimale |
| Stock → `scorta` | Non | `2` | Entier ; stock du parent avec provenance |
| Published → `stato` | Non | `1` | État comparé, aucune écriture |
| Type → `tipo` | Non | `simple` | Type de produit, aucune création |
| Parent → `padre` | Non | `SYN-PARENT` | La boutique résout `id:` avec les produits observés |
| Sale price → `saldo` | Non | `8.00` | Distinct du prix normal |
| Date sale price starts → `inizio_saldo` | Non | `2026-11-07T10:00:00Z` | Fuseau du site pour les dates comparées |
| Date sale price ends → `fine_saldo` | Non | `2026-11-08T10:00:00Z` | Prix effectif selon l instant |

Le lecteur choisit virgule, point-virgule ou tabulation en comptant les cellules de l’en-tête lu. Un séparateur entre guillemets ne coupe pas une cellule. Les en-têtes doivent exister, être uniques et non vides. Chaque ligne doit avoir autant de cellules que l’en-tête. Les lignes vides sont ignorées. Les cellules entre guillemets sur plusieurs lignes gardent leurs références aux lignes originales. [F09]

Utilisez UTF-8, avec ou sans indicateur d’ordre des octets. Un UTF-8 invalide lance une conversion Windows-1252 avec `iconv`. Les autres encodages ne sont pas pris en charge. SHA-256 et le nombre d’octets identifient les octets originaux téléversés, avant la conversion. Enregistrer de nouveau depuis un tableur peut changer guillemets, encodage, fins de ligne ou décimales, alors que les cellules semblent identiques. [F09]

Confirmez point décimal avec virgule pour les milliers, ou virgule décimale avec point pour les milliers. Les prix acceptent au plus `2` décimales et sont enregistrés en centimes entiers. Une cellule vide signifie absent, pas zéro. Une valeur lisible aussi dans l’autre convention peut être ambiguë. Elle n’est pas corrigée en silence. Les quantités acceptent des entiers signés. Les valeurs mal formées ou hors limites sont refusées. Les totaux bornés peuvent donner `numeric_range_exceeded`. [F09]

Le statut de publication transforme `1`, `pubblicato`, `publish`, `published` en `publish` ; `0`, `privato`, `private` en `private` ; `-1`, `bozza`, `draft` en `draft` ; `pending`, `in attesa` en `pending`. Ce sont des formes pour la comparaison, pas des ordres de publication. Les images, catégories, attributs, métadonnées et champs d’expédition ne sont pas pris en charge. Ils sont exclus ou ignorés, comme déclaré. [F09]

## 10. Utiliser votre assistant configuré

Vous pouvez demander à un assistant d’intelligence artificielle de travailler avec Catalog Guard pour vous. L’assistant atteint votre site par un connecteur que vous configurez. Vous pouvez rencontrer ces mots :

- Une ability est une action nommée que le plugin offre à un connecteur. Catalog Guard en offre quatre.
- MCP (Model Context Protocol) est un moyen courant pour un assistant d’atteindre ces actions.
- Un grand modèle de langage (LLM) est le modèle d’intelligence artificielle derrière l’assistant.

Les quatre abilities exigent `manage_woocommerce`. Elles lisent l’état, l’identité du nœud, la clé publique et une preuve calculée à nouveau. Les commandes qui changent l’identité restent dans la page et exigent `manage_options`. L’ability d’état n’est pas publique pour MCP. Les trois autres sont marquées publiques, selon ce que votre connecteur expose et selon l’authentification. [F10]

Exemples de demandes :

- « Compare ce CSV synthétique à la boutique après import, `whole=false` ; explique état et exclusions avant les résultats. »
- « Lis la clé publique et vérifie le signataire ; distingue intégrité et fraîcheur. »
- « Explique `partial` et `conflict` avec cette preuve synthétique sans modifier de produits. »

L’ability de preuve accepte du texte CSV, l’association, `decimal`, `whole`, `phase` et une `request` facultative. Elle n’accepte ni chemins, ni URL, ni résultats enregistrés de la page. Chaque appel relit la boutique. Sa limite CSV est de `1048576` octets. La [référence technique](reference.md) définit son schéma fermé. [F10]

Vérifiez la diffusion et le consentement avant qu’un connecteur envoie une preuve réduite par votre modèle ou un autre service. Le plugin n’appelle lui-même aucun modèle. Rejetez un assistant qui déduit la compatibilité d’un importateur à partir d’une signature, une identité UGS globale à partir d’une référence opaque, ou la complétude à partir d’une lecture partielle. Un appel réussi n’équivaut pas à l’état d’observation `verified`. [F10]

## 11. Lire le résultat

| État | Sens | Ne signifie pas | Action suivante |
|---|---|---|---|
| `verified` | Lectures complètes indépendantes concordantes | Pas la vérité du catalogue | Examinez périmètre et résultats |
| `partial` | Preuves ou champs incomplets | Pas un accord sur les omissions | Examinez raisons et exclusions |
| `conflict` | Lectures indépendantes divergentes | Aucune valeur choisie | Examinez sources et cache |
| `stale` | Watermark modifié pendant la lecture | Pas une preuve actuelle | Examinez les changements puis relisez |
| `unknown` | Lecture inachevée | Pas un contrôle réussi | Diagnostiquez la source |
| `denied` | Accès à une source requise refusé | Pas une absence de produit | Rétablissez l accès et relisez |

Parmi les raisons figurent `pages_missing`, `single_observation`, `same_dependency`, `identity_ambiguous`, `field_excluded` et `permission_denied`. `combo_unknown` est une raison de compatibilité, pas un état à part. La carte actuelle de la release n’admet aucune combinaison. Une observation peut donc être `verified` et porter quand même cette raison. [F11]

Les exceptions de fichier comprennent des valeurs différentes, des clés seulement dans A ou seulement dans B, des clés en double, des lectures ambiguës et des valeurs illisibles. Les constats de la preuve utilisent des types structurés et des preuves. Un type permis par un schéma n’est pas une promesse que chaque exécution le produit. Le rapprochement explique les totaux par catégorie. Il ne prouve pas que l’association est correcte. Des différences qui se compensent peuvent laisser un total identique. [F11]

## 12. Vérifier la preuve signée

Ed25519 couvre les octets canoniques de la preuve, sauf `signature.value`. Les autres métadonnées de signature sont couvertes. L’intégrité ne prouve ni la fraîcheur, ni la révocation, ni l’admission, ni la compatibilité d’un importateur, ni la vérité de la boutique. L’accès à la base de données ou le code du site peuvent exposer le matériel privé. [F12]

**Avant de commencer**
Lisez les prérequis et les droits de la section 3. Gardez la release complète et les preuves originales dont vous avez besoin. [F03] [F04]

1. Gardez le `ricevuta.json` original et les octets CSV référencés.
2. Lisez `kat3x-catalog-guard/node-key` par votre connecteur authentifié.
3. Comparez le nœud, l’identifiant de clé et la clé publique décodée avec la preuve.
4. Suivez le contrôle des octets canoniques dans la [référence technique](reference.md).
5. Vérifiez SHA-256 et taille du CSV original avec `source_file`.
6. Téléversez la preuve dans la zone de vérification de signature de la page.
7. Sélectionnez **Vérifier la signature**.
8. Lisez le message. Ensuite, évaluez séparément l’état, la couverture et la demande.

**Vérifier**
Un succès local signifie que la signature correspond à la clé de cette installation. La page ne donne pas au vérificateur les octets CSV originaux. `chiave_sconosciuta` peut indiquer une signature mathématiquement valide hors de l’ensemble des clés connues. La rotation remplace la clé connue localement. Si vous devez vérifier des preuves plus anciennes, gardez à part des preuves fiables de la clé publique. [F12]

Sans défi externe, la demande indique `plugin-locale`. Une demande `kernel` est contrôlée pour sa structure et le calendrier UTC. Elle n’est pas contrôlée pour une émission réelle ou un usage précédent. Le vérificateur qui la demande doit évaluer fraîcheur et rejeu. `build_digest` déclare un build. Il ne prouve pas quel code PHP s’exécute. [F12]

**En cas de problème**
Vérifiez le symptôme, la preuve et le remède dans la section 14 avant de répéter l’opération. Gardez les fichiers originaux pour comparer le résultat. [F14]

### Gérer l'identité du nœud

**Avant de commencer**
Lisez les prérequis et les droits de la section 3. Gardez la release complète et les preuves originales dont vous avez besoin. [F03] [F04]

1. Lisez **Identité du nœud** et son état.
2. Pour un changement d’adresse voulu du même site, choisissez **Conserver la même identité** ; pour une copie séparée, choisissez **Créer une nouvelle identité**.
3. Utilisez **Renouveler la clé de signature** quand vous remplacez le signataire.
4. Enregistrez une **Référence de la boutique** admise avec **Enregistrer la référence de la boutique** si besoin.
5. Saisissez **Code d’admission** et sélectionnez **Créer une demande d’admission** seulement avec un code de votre processus d’admission.
6. Relisez l’état du nœud et la clé publique.

**Vérifier**
Vérifiez l’identifiant du nœud, l’identifiant de clé, `shop_ref` et l’état par rapport à votre choix. Une nouvelle identité remet `shop_ref` à `locale-non-ammesso` et renouvelle la clé. La rotation garde le nœud mais fixe `chiave_da_ammettere`. L’empreinte d’adresse détecte les changements d’hôte, de port et de chemin normalisés. Elle ne détecte pas chaque clone. Créer une demande d’admission n’envoie rien et n’admet pas le nœud. [F12]

**En cas de problème**
Vérifiez le symptôme, la preuve et le remède dans la section 14 avant de répéter l’opération. Gardez les fichiers originaux pour comparer le résultat. [F14]

## 13. Données et confidentialité

Les téléversements vont dans `kat3x-catalog-guard` sous le dossier des téléversements de WordPress, avec des noms aléatoires et des fichiers qui bloquent l’accès. Les règles d’accès Apache ne fonctionnent pas chez chaque hébergeur : votre administrateur doit vérifier l’exposition sur votre serveur. Le plugin lit des listes et des données de catalogue, pas les commandes ni les clients. Il ne fait aucun appel sortant vers un service. [F13]

Le transient par utilisateur est `kat3x_catalog_guard_` suivi de l’ID utilisateur. Il expire après `3600` secondes. Les données temporaires plus anciennes sont refusées à la lecture. Le nettoyage horaire WP-Cron dépend des visites du site, donc la suppression réelle peut être en retard. Un nouveau téléversement retire les données temporaires de la session précédente. Les téléchargements ne prolongent pas la conservation. [F13]

Les trois options enregistrées contiennent le nœud, la clé privée d’installation et une copie de la clé publique, avec autoload désactivé. Les administrateurs de la base de données ou le code du site peuvent lire le matériel privé. Protégez sauvegardes et copies. Donnez une nouvelle identité à une copie séparée. Les preuves omettent les noms, mais des longueurs, la classification, des pseudonymes de nœud et de boutique et d’autres preuves peuvent rester. Les références `prodotto:` de la preuve pour l’assistant valent seulement dans cette preuve. Ce ne sont pas des identifiants globaux. [F13]

Les rapports locaux téléchargés contiennent les noms complets. Si vous utilisez l’assistance, les services que vous avez configurés décident de la diffusion et de la conservation au-delà du nettoyage local. La désinstallation locale ne révoque pas un enregistrement externe. La section 4 donne les limites exactes du retrait. [F13]

## 14. Résoudre les problèmes par symptôme

| Symptôme/code | Cause probable | Preuve | Solution | Limite |
|---|---|---|---|---|
| `file_too_large` | CSV trop volumineux | Taille originale | Réduisez sous `5242880` ; assistant `1048576` | Limite hébergeur parfois inférieure |
| `row_limit_exceeded` | Trop de lignes | Lignes analysées | Restez dans `10000` lignes cumulées | Périmètres distincts |
| `mapping_invalid` | Affectation invalide | Clé et colonnes réutilisées | Choisissez des colonnes distinctes existantes | Alias proposés |
| `decimal_invalid` | Convention non prise en charge | Décimale choisie | Choisissez point ou virgule | Ambiguïté à examiner |
| `encoding_invalid` | Conversion échouée | Encodage original | Exportez en UTF-8 | Conservez les octets originaux |
| `encoding_unsupported` | Conversion indisponible | Non-UTF-8 et iconv | Utilisez UTF-8 ou examinez iconv | Pas tout encodage |
| `header_invalid` | En-tête vide ou dupliqué | Premier enregistrement CSV | Utilisez des en-têtes distincts non vides | Règles CSV applicables |
| `header_missing` | En-tête absent | Fichier vide | Ajoutez un en-tête | Nom de fichier distinct |
| `row_width_invalid` | Nombre de cellules différent | En-tête et ligne citée | Corrigez guillemets et colonnes | Cellules multilignes possibles |
| `identity_invalid` | Cellule identité invalide | Valeurs SKU | Indiquez la clé prévue | Aucun rapprochement inventé |
| `session_expired` | État temporaire expiré | Âge session et fichier | Rechargez les originaux et comparez | Résultat en cache insuffisant |
| `upload_invalid` | Téléversement incomplet | Fichier et limites hébergeur | Réessayez un fichier admis | Hébergeur peut refuser avant |
| `woocommerce_unavailable` | Lecteur indisponible | WooCommerce actif | Rétablissez la source et relisez | Aucune source inventée |
| `numeric_range_exceeded` | Limite de calcul dépassée | Grandeurs choisies | Examinez valeurs et périmètre | Totaux bornés |
| `load_check_failed` | Paire de release incohérente | Fichiers installés complets | Rétablissez la paire cohérente | CSV ne répare pas le code |
| `node_address_changed` | Empreinte adresse modifiée | État du nœud et rôle du site | Choisissez même ou nouvelle identité | Copies avec identité distincte |
| `key_invalid` | Clé invalide ou incohérente | État nœud/clé | Examinez récupération ou rotation délibérée | Aucune régénération silencieuse en lecture |
| `shop_ref_invalid` | Format référence invalide | Référence saisie | Utilisez le format de référence | Pas un nom affiché |
| `node_permission_denied` | Permission administrative absente | `manage_options` | Utilisez un administrateur autorisé | Lecture seule insuffisante |
| `admission_code_invalid` | Code admission invalide | Code du processus admission | Indiquez un code admis | Demande distincte de admission |
| `operation_failed` | Échec opération non exposé | Étape et reproduction synthétique | Réessayez échantillon puis assistance | Entrées et chemins masqués |

Les messages utilisent des codes fixes. Ils ne répètent ni cellules, ni chemins de fichiers, ni détails de transport. Les messages traduits exacts de la page figurent ci-dessous. Si un état est `conflict` ou `stale`, examinez la source. Ne traitez pas un résultat vide comme une approbation. Les noms techniques des erreurs et les limites internes des pannes sont dans la [référence technique](reference.md). [F14]

| Message affiché | Preuve associée | Solution et limite |
|---|---|---|
| Vous n’avez pas l’autorisation d’utiliser Catalog Guard. | `manage_woocommerce` | Vérifiez accès, session ou original fiable selon le cas ; une signature valide ne prouve pas la correction actuelle de la boutique. |
| La session a expiré. Chargez à nouveau les fichiers. | `session_expired` | Vérifiez accès, session ou original fiable selon le cas ; une signature valide ne prouve pas la correction actuelle de la boutique. |
| Nœud indisponible. Réactivez l’extension ou vérifiez la clé locale. | `node_invalid / key_invalid` | Vérifiez accès, session ou original fiable selon le cas ; une signature valide ne prouve pas la correction actuelle de la boutique. |
| L’opération n’a pas pu se terminer. Code : | `operation_failed` | Vérifiez accès, session ou original fiable selon le cas ; une signature valide ne prouve pas la correction actuelle de la boutique. |
| Le reçu ne comporte aucune signature. | `firma_assente` | Vérifiez accès, session ou original fiable selon le cas ; une signature valide ne prouve pas la correction actuelle de la boutique. |
| La vérification de la signature n’a pas pu être effectuée. | `non_verificabile` | Vérifiez accès, session ou original fiable selon le cas ; une signature valide ne prouve pas la correction actuelle de la boutique. |
| La signature ne correspond pas au reçu. | `firma_non_valida` | Vérifiez accès, session ou original fiable selon le cas ; une signature valide ne prouve pas la correction actuelle de la boutique. |
| Un contenu de référence a été modifié. | `contenuto_cambiato` | Vérifiez accès, session ou original fiable selon le cas ; une signature valide ne prouve pas la correction actuelle de la boutique. |
| La clé de signature est inconnue de cette installation. | `chiave_sconosciuta` | Vérifiez accès, session ou original fiable selon le cas ; une signature valide ne prouve pas la correction actuelle de la boutique. |
| La signature correspond à cette clé d’installation. Cela ne démontre ni l’actualité des données ni leur véracité dans la boutique. | `firma_valida` | Vérifiez accès, session ou original fiable selon le cas ; une signature valide ne prouve pas la correction actuelle de la boutique. |

## 15. Questions fréquentes

### Corrige-t-il les différences ?
Non. Il lit et compare. Vous décidez si et comment agir, dans votre façon habituelle de travailler. [F15]

### Seule SKU est obligatoire ?
Oui. Les champs facultatifs demandent des associations. S’il manque une chose dont ils dépendent, les totaux liés ne sont pas calculables. [F15]

### Verified signifie import réussi ?
Non. Il s’agit de l’accord entre les lectures et de la couverture. Il ne s’agit ni du déroulement d’un importateur ni de l’exactitude commerciale. [F15]

### Puis-je comparer une sélection ?
Oui. Laissez désactivé le choix du catalogue entier quand le fichier est un sous-ensemble. Les constats sur les produits inattendus dans la preuve dépendent de ce choix. [F15]

### Pourquoi des téléchargements différents ?
Ils ont des buts et des règles d’export différents. Le JSON local garde tous les détails de la comparaison. Les preuves signées les réduisent. La preuve pour un assistant remplace aussi les références UGS. [F15]

### Faut-il un assistant ?
Non. La page fonctionne sans modèle. L’assistance facultative demande votre connecteur configuré, l’authentification et votre consentement. [F15]

### Que fait une copie du site ?
La copie de la base de données peut contenir l’ancien nœud et l’ancien signataire. Créez une nouvelle identité pour une copie séparée, puis relisez les données du nœud et de la clé. Un changement d’adresse peut bloquer la signature jusqu’à ce que vous le régliez. [F15]

### Supprimer révoque-t-il le signataire ailleurs ?
Non. La désinstallation retire les options locales. La révocation externe et la vérification de preuves plus anciennes sont des processus séparés. [F15]

## 16. Compatibilité et limites

La carte déclare testés WordPress `7.1.3` et WooCommerce `11.2.1`. Le minimum est WordPress `6.9` et PHP `8.1`. Le banc de release exécute le Guard seul, la sonde de coexistence et les deux chargés ensemble. Cela ne couvre pas chaque combinaison de thème, d’extension, d’hébergeur ou d’importateur. La liste des combinaisons admises est vide ; `combo_unknown` n’est pas une approbation. [F16]

L’activation réseau est refusée. L’association utilise l’UGS, pas le nom. Les noms des variations et les attributs sont exclus de la comparaison avec la boutique. Une base de données commune, des changements faits au même moment et un vieux cache REST peuvent limiter les deux lectures. Sans `intl`, les différences Unicode originales restent. [F16]

Limite CSV de la page : `5242880` octets par fichier. Limite CSV pour l’assistant : `1048576` octets. Lignes de données : `10000`, cumulées sur les deux fichiers. L’hébergement peut fixer des limites de téléversement plus basses. Diviser un fichier ou répéter une lecture ne fusionne pas les rapports en un historique complet. [F16]

## 17. Version et support

Ce guide documente `0.5.1`. Lisez le journal des modifications du `readme.txt` correspondant. Pour l’assistance, indiquez la release, l’étape, le code d’erreur fixe, l’état et les champs exclus, avec une reproduction synthétique. Ne partagez ni matériel de clé privée ni rapport complet de production. [F17]

Utilisez le forum de la fiche WordPress.org lorsqu'elle existe ; cette guide ne déclare pas une publication déjà faite. Aide : [Extensions WordPress](https://wordpress.org/plugins/) et [Documentation WooCommerce](https://woocommerce.com/documentation/). [F17]
