# Kat3x Action Doctor · 0.1.2

Votre boutique effectue du travail en arrière-plan, et vous ne voyez pas toujours si ce travail a eu lieu.
Action Doctor lit Action Scheduler, WP-Cron et les webhooks WooCommerce du site courant.
Vous lancez chaque lecture. Vous recevez un dossier signé avec les heures et les limites des sources.
Le plugin ne répare ni ne renvoie rien. Aucun canal e-mail n’est pris en charge dans la version 0.1. Le multisite n’est pas pris en charge.

## 1. Quel problème il résout et où il s’arrête

Le problème : Votre boutique exécute des tâches en arrière-plan, comme des actions planifiées, des événements WP-Cron et des webhooks qui envoient des données de la boutique à d’autres services. Quand quelque chose semble en retard ou manquant, il est difficile de voir en un seul endroit ce qui attend, ce qui est en retard ou ce qui est en pause.

Ce qu’il fait : Action Doctor lit ces trois sources sur le site courant. Il les montre dans un seul dossier. Le dossier indique quand chaque source a été lue et quelles limites s’appliquent. [F01]

Ce qu’il ne fait pas :

- Il ne lance pas d’actions, n’appelle pas de hooks et ne renvoie pas de webhooks.
- Il n’envoie pas d’e-mail et n’appelle aucun service réseau.
- Il n’enregistre pas de rapport.

Toutes les fonctions décrites appartiennent à `0.1.2`. Il n’y a ni limite de durée ni accès payant. L’activation et la désinstallation gèrent à part les options d’identité locale. [F01]

## 2. Choisir votre parcours

Choisissez la ligne qui correspond à votre rôle.

| Lecteur | Sections |
|---|---|
| Utilisateur | 4–9, 13, 14 |
| Administrateur | 2, 3, 12, 15 |
| Technicien | `reference.md` |
| Assistant configuré | 10 |


## 3. Prérequis

Il vous faut :

- WordPress `6.9` ou plus récent.
- PHP `8.1` ou plus récent, avec Sodium.
- WooCommerce.
- Le droit `manage_woocommerce` sur le site unique courant.
- Un nœud local et une clé d’installation valide. Ils doivent déjà exister.

Sans le droit, la lecture est refusée avant toute lecture de source. Si une table de source manque, le canal affiche `non_osservabile`. Le plugin ne crée pas les tables manquantes. L’activation réseau est refusée. [F03]

## 4. Installer, mettre à jour et supprimer

**Avant de commencer**
Utilisez un compte autorisé sur le site unique prévu. Conservez le ZIP complet de la release. [F03]

1. Téléversez le ZIP complet par la page de téléversement des plugins de WordPress.
2. Activez-le sur le site unique prévu.
3. Ouvrez **WooCommerce > Action Doctor**.
4. Pour une mise à jour, remplacez la release complète. Gardez une sauvegarde de la release précédente correspondante.
5. Pour le supprimer, désactivez-le et supprimez-le dans WordPress.

**Vérifier**
Après l’activation, vérifiez que la page s’ouvre et qu’un dossier peut être lu. Les mises à jour gardent les options d’identité. La désactivation seule ne supprime rien. La désinstallation supprime `kat3x_action_doctor_node`, `kat3x_action_doctor_installation` et `kat3x_action_doctor_installation_public`. Les copies enregistrées et les sauvegardes restent. La révocation externe est une étape à part. [F04]

**En cas de problème**
Si l’accès ou la lecture échoue, utilisez la section 14. Une erreur ne veut pas dire qu’une source est vide. [F14]


## 5. Lire votre premier dossier

**Avant de commencer**
Utilisez un compte autorisé sur le site unique prévu. Conservez le ZIP complet de la release. [F03]

1. Ouvrez **WooCommerce > Action Doctor**.
2. Sélectionnez **Lire le dossier local**.
3. Dans le JSON affiché, lisez la fenêtre de lecture (`scope`), l’heure de chaque source et `result.channels`.

**Vérifier**
Attendez quatre canaux : `scheduler`, `cron`, `webhooks`, `email`. L’e-mail est `non_osservabile`. Une source disponible sans enregistrement accepté affiche `osservato_vuoto`. Ce n’est pas une preuve de livraison. Il n’y a ni exemple de démonstration intégré ni nombre fixe d’enregistrements. Utilisez un site de test isolé pour les exemples synthétiques. [F05]

**En cas de problème**
Si l’accès ou la lecture échoue, utilisez la section 14. Une erreur ne veut pas dire qu’une source est vide. [F14]


## 6. Examiner les actions et cron

Utilisez cette activité quand une tâche planifiée semble en retard.

Exemple (données synthétiques sur un site de test) :
- Avant : Une action planifiée est encore `pending`. Vous ne savez pas si elle est en retard ou si elle attend seulement.
- Après : Le dossier la liste sous `scheduler` avec un alias local comme `e0`. Il la marque en retard, car elle est plus ancienne que son heure de lecture moins `300` secondes. Il ne nomme ni le hook ni une cause.

**Avant de commencer**
Utilisez un compte autorisé sur le site unique prévu. Conservez le ZIP complet de la release. [F03]

1. Sélectionnez **Lire le dossier local**.
2. Repérez `scheduler` et `cron` sous `result.channels`.
3. Comparez `scaduti_osservati`, `troncato` et `completezza` avec la fenêtre de lecture (`scope`).

**Vérifier**
Un événement est en retard quand il est plus ancien que son heure de lecture moins `300` secondes. Pour le planificateur, le retard concerne `pending`. La fenêtre par défaut va de l’heure courante moins `86400` secondes à l’heure courante plus `86400` secondes. Chaque source rend au plus `50` enregistrements. `cron_wp_disabilitato` reflète `DISABLE_WP_CRON`. `cron_di_sistema` reste non observable. Ni le retard ni cet indicateur ne prouvent un worker arrêté ou une panne d’hébergement. [F06]

**En cas de problème**
Si l’accès ou la lecture échoue, utilisez la section 14. Une erreur ne veut pas dire qu’une source est vide. [F14]


## 7. Examiner les webhooks et les limites e-mail

Utilisez cette activité quand un autre service ne reçoit plus les mises à jour de votre boutique.

Exemple (données synthétiques sur un site de test) :
- Avant : Un webhook de test n’envoie plus de mises à jour. Vous ne connaissez pas son état actuel.
- Après : Le dossier montre son état, par exemple `paused`, et son compteur d’échecs enregistré. La complétude reste `parziale`. Il ne dit pas pourquoi le webhook s’est arrêté.

**Avant de commencer**
Utilisez un compte autorisé sur le site unique prévu. Conservez le ZIP complet de la release. [F03]

1. Sélectionnez **Lire le dossier local**.
2. Repérez `webhooks`. Lisez `stato` et `fallimenti` actuels.
3. Examinez à part le canal e-mail et sa limite de preuve.

**Vérifier**
Les états des webhooks sont `active`, `paused`, `disabled`. Le compteur d’échecs enregistré ne montre pas le seuil effectif. Il ne montre pas pourquoi un webhook a été désactivé. La complétude des webhooks reste `parziale`. Les livraisons manquantes et l’historique des journaux ne sont pas reconstruits. Cette release n’a pas d’adaptateur e-mail réel. Les étapes synthétiques mailer ou fournisseur des tests ne sont pas des preuves de livraison prises en charge. [F07]

**En cas de problème**
Si l’accès ou la lecture échoue, utilisez la section 14. Une erreur ne veut pas dire qu’une source est vide. [F14]


## 8. Conserver et comparer les observations

Utilisez cette activité quand vous voulez comparer le même site à deux moments.

Exemple (données synthétiques sur un site de test) :
- Avant : Vous lisez un dossier, puis vous changez un réglage sur le site de test. Vous voulez comparer les deux moments.
- Après : Vous gardez deux fichiers séparés. Chaque fichier a son propre `receipt_id`, sa fenêtre et ses heures de source. L’alias `e0` d’un fichier n’est pas le même événement que `e0` dans l’autre.

**Avant de commencer**
Utilisez un compte autorisé sur le site unique prévu. Conservez le ZIP complet de la release. [F03]

1. Copiez tout le JSON affiché dans un fichier texte local. Ne modifiez aucun champ.
2. Gardez les heures des sources et la fenêtre de lecture avec cette copie.
3. Pour une observation plus tard, lancez une nouvelle lecture. Gardez-la dans un fichier séparé.

**Vérifier**
Vérifiez que chaque copie a son propre `receipt_id`, sa fenêtre et ses heures de source. Les alias comme `e0` appartiennent à une seule réponse. Ils ne désignent pas le même événement d’une lecture à l’autre. La page n’a ni archive de rapports ni bouton de téléchargement. La section 12 explique comment vérifier la signature. [F08]

**En cas de problème**
Si l’accès ou la lecture échoue, utilisez la section 14. Une erreur ne veut pas dire qu’une source est vide. [F14]


## 9. Préparer les paramètres

| Paramètre | Obligatoire | Exemple | Règle |
|---|---|---|---|
| `da_utc` | Non | `2026-11-08T00:00:00Z` | Début en UTC |
| `a_utc` | Non | `2026-11-09T00:00:00Z` | Fin en UTC, après le début |
| `limite` | Non | `50` | Entier de `1` à `50` |

La page envoie une entrée vide et utilise les valeurs par défaut. Les requêtes d’un assistant n’acceptent que ces paramètres. Tous sont facultatifs. L’intervalle maximal est de `604800` secondes. Les horodatages exigent des dates UTC réelles au format affiché. Rien d’autre n’est accepté : ni CSV, ni séparateur, ni convention décimale, ni choix d’encodage, ni téléversement, ni URL, ni chemin, ni callback, ni identifiant de site. L’exemple JSON ci-dessous est synthétique. [F09]

```json
{"da_utc":"2026-11-08T00:00:00Z","a_utc":"2026-11-09T00:00:00Z","limite":50}
```

## 10. Utiliser votre assistant configuré

Vous pouvez demander à un assistant d’intelligence artificielle de lire le dossier pour vous. L’assistant atteint votre site par un connecteur que vous configurez et authentifiez. Une ability est une action nommée que le plugin offre à ce connecteur ; ici, toutes les abilities ne font que lire. Un grand modèle de langage (LLM) est le modèle d’intelligence artificielle derrière l’assistant. Le payload est le contenu qu’un webhook envoie.

Votre connecteur exige `manage_woocommerce` et votre consentement avant de transmettre un reçu réduit à un assistant. Le plugin n’appelle aucun modèle. Les abilities `read-scheduler`, `read-cron`, `read-webhooks`, `read-email` et `read-dossier` lancent de nouvelles lectures. `node-status` et `node-key` lisent l’identité et la clé publique. Préfixez chaque nom par `kat3x-action-doctor/`. Les abilities que voit l’assistant dépendent du connecteur configuré. [F10]

- « Lis le dossier actuel et explique les limites de chaque source. »
- « Explique pourquoi cet événement synthétique `pending` est marqué en retard sans nommer de cause. »
- « Compare le signataire avec `node-key` et distingue intégrité et livraison. »

Rejetez les affirmations de réparation réussie, de réception par le destinataire ou de cause connue d’hébergement fondées sur ce seul reçu. Le reçu ne contient ni clé privée, ni noms de hooks, ni URL de webhook, ni payload, ni destinataire. Un appel réussi ne rend pas chaque canal observable. Voir la [référence technique](reference.md). [F10]

## 11. Lire le résultat

| Valeur du canal | Sens | Ne signifie pas | Action |
|---|---|---|---|
| `osservato` | Enregistrements acceptés lus | Livraison | Vérifiez la fenêtre |
| `osservato_vuoto` | Source disponible sans enregistrement accepté | Aucun événement historique | Vérifiez la fenêtre |
| `non_osservabile` | Source non prise en charge ou illisible | Zéro événement | Vérifiez la disponibilité |
| `parziale` | Troncature, lignes invalides ou limite historique webhook | Couverture complète | Lisez la raison et les limites |
| `completa_nella_finestra` | Enregistrements acceptés dans la limite observée | Historique complet ou cause connue | Conservez fenêtre et heure |

`esito` et `completezza` appartiennent à chaque canal. Le `state` externe du reçu est une évaluation globale séparée. Ses mots comprennent `verified`, `partial`, `conflict`, `unknown`, `stale`, `denied`. Ce lecteur ne les produit pas tous. Lisez `state_reasons` et `not_observable`. Une signature ne transforme pas une observation partielle en observation complète. Aucune combinaison de compatibilité n’est admise, donc `combo_unknown` reste une limite. [F11]

## 12. Vérifier le reçu signé

**Avant de commencer**
Utilisez un compte autorisé sur le site unique prévu. Conservez le ZIP complet de la release. [F03]

1. Conservez le JSON original complet du reçu.
2. Obtenez `kat3x-action-doctor/node-key` par votre connecteur authentifié.
3. Comparez le nœud, l’identifiant de clé et la clé publique décodée avec le signataire.
4. Appliquez les règles d’octets canoniques et la procédure Ed25519 de la [référence technique](reference.md).
5. Évaluez fraîcheur, confiance et fenêtre de lecture à part du résultat de signature.

**Vérifier**
Une signature valide montre l’intégrité par rapport à la clé publique choisie. Elle ne montre ni livraison, ni cause, ni fraîcheur, ni révocation, ni admission, ni l’identité du code en cours. La page n’offre pas de vérification de signature par téléversement. Ne donnez jamais une clé privée à un assistant. Les anciennes clés inconnues exigent des preuves publiques de confiance conservées à part. [F12]

**En cas de problème**
Si l’accès ou la lecture échoue, utilisez la section 14. Une erreur ne veut pas dire qu’une source est vide. [F14]


## 13. Données et confidentialité

Les requêtes de diagnostic n’enregistrent ni rapport, ni fichier, ni journal de diagnostic. Le plugin n’a donc pas de durée de conservation des rapports. Vous décidez combien de temps garder les copies enregistrées. Les observations exportent des états énumérés, des heures, des compteurs et des alias propres à une réponse. Les arguments, noms de hooks, URL de webhooks, données de webhooks, destinataires et erreurs brutes sont omis. Les données réduites peuvent quand même contenir des pseudonymes de nœud et de boutique et des informations temporelles. [F13]

L’identité locale utilise les trois options de la section 4, avec autoload désactivé. La clé privée est dans la base de données. Quiconque accède à la base de données ou exécute du code sur le site peut la lire. Protégez sauvegardes et copies. La lecture du nœud utilise les fonctions d’options de WordPress. Les caches d’objets persistants externes et d’autres composants restent hors de la fenêtre de diagnostic testée. Les journaux des sources peuvent avoir leur propre conservation, mais le plugin ne les lit pas et ne les reconstruit pas. Le plugin n’envoie rien automatiquement. Ce qui parvient à votre assistant dépend de votre connecteur et de votre consentement. [F13]

## 14. Résoudre les problèmes par symptôme

| Symptôme ou message | Cause probable | Confirmation | Remède et limite |
|---|---|---|---|
| Accès refusé. | Droit absent | `manage_woocommerce` | Utilisez un compte autorisé ; ne contournez pas le droit |
| Requête refusée. | Nonce ou paramètres invalides | `scope`, UTC, `limite`, nonce | Rechargez la page ou corrigez les paramètres de la requête |
| Nœud local indisponible. Activez le plugin avant la lecture. | Nœud absent, adresse modifiée ou clé invalide | `node-status`, `node-key` | Vérifiez activation et copie du site avec un administrateur ; aucun rétablissement automatique d’identité |
| Observation indisponible. Aucune livraison ni cause n’est établie. | Échec de création du reçu ou de signature | `observation_unavailable`, release, `node-key` | Conservez code et reproduction synthétique pour l’assistance ; aucune cause établie |
| L’activation réseau n’est pas prise en charge. Code : node_network_activation_refused | Activation réseau demandée | `node_network_activation_refused` | Utilisez uniquement une installation à site unique prise en charge |
| `non_osservabile` | Source absente ou non prise en charge | Tables et canal | Vérifiez la disponibilité ; e-mail reste non pris en charge |

[F14]

## 15. Questions fréquentes

### Répare-t-il ou renvoie-t-il ?

Non. Les requêtes de diagnostic ne font que lire. [F15]

### Un résultat e-mail prouve-t-il la livraison ?

Cette release ne prend en charge aucun adaptateur e-mail réel. [F15]

### Un canal vide est-il un historique complet ?

Non. Vérifiez la disponibilité, la fenêtre de lecture et la complétude. [F15]

### Puis-je choisir un autre site ?

Non. Les identifiants de site et de blog sont refusés. [F15]

### Un assistant est-il nécessaire ?

Non. La page locale fonctionne sans modèle. [F15]

### La signature établit-elle la cause ?

Non. Elle couvre les octets de l’observation déclarée. [F15]

### Les rapports sont-ils enregistrés ?

Non. Enregistrez votre propre copie si besoin et décidez combien de temps la garder. [F15]

### L’édition est-elle limitée dans le temps ?

Non. Les fonctions décrites n’ont ni expiration ni accès payant. [F15]

## 16. Compatibilité et limites connues

Le banc de diagnostic a observé WordPress `7.1.3`, WooCommerce `11.2.1` et PHP `8.3.36`. Le minimum PHP est `8.1`. C’est une exigence, pas l’affirmation que chaque version PHP a été testée. Le banc utilise des données synthétiques pour les droits, la lecture seule, la confidentialité, les signatures et les canaux bornés. Il ne couvre pas chaque combinaison de thème, d’hébergeur, de cache ou d’extension. [F16]

Non pris en charge : multisite, adaptateur e-mail externe, analyses en arrière-plan et reconstruction de l’historique des journaux. Un dossier lit les sources à des heures différentes. Ce n’est pas un instantané atomique entre les sources. La liste des combinaisons admises est vide. Les libellés sont traduits ; les codes de résultat restent inchangés. [F16]

## 17. Version et assistance

Ce guide documente `0.1.2`. Consultez le journal des modifications du `readme.txt` correspondant. Pour l’assistance, utilisez le forum de la fiche WordPress.org du plugin lorsqu’elle sera disponible ; aucune publication n’est affirmée ici. Indiquez la release, le code fixe, le canal et les limites, avec une reproduction synthétique. N’envoyez ni clés privées, ni données de webhooks de production, ni données de destinataires. [F17]
