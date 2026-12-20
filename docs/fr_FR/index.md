# Plugin Rugby en clair (freeRugby)

Ce plugin vous prévient quand un match de rugby est diffusé **en clair** sur une chaîne de la TNT française : France 2, France 3, France 4, TF1, M6, L'Équipe, TMC, TFX, Arte...

Il lit le guide TV gratuit au format XMLTV publié par [xmltvfr.fr](https://xmltvfr.fr) (toutes les chaînes de la TNT, sur une douzaine de jours, mis à jour chaque jour), y repère les matchs de rugby, et ne garde que ceux des chaînes que vous surveillez.

## Installation

**Depuis GitHub** : activez GitHub dans *Réglages → Système → Configuration → Mises à jour/Market*, puis dans *Plugins → Gestion des plugins → Plugins*, ajoutez une source GitHub :

| Champ | Valeur |
|---|---|
| ID logique du plugin | `freeRugby` |
| Utilisateur ou organisation | `abarthau` |
| Nom du dépôt | `Jeedom-freeRugby` |
| Branche | `main` |

Activez ensuite le plugin. Il n'a ni dépendance ni démon.

## Configuration du plugin

- **Adresse du guide XMLTV** : par défaut `https://xmltvfr.fr/xmltv/xmltv_tnt.xml.gz`. Vous pouvez mettre une autre source XMLTV (fichier `.xml` ou `.xml.gz`), à condition qu'elle utilise les mêmes identifiants de chaînes (`France2.fr`...).
- **Télécharger le guide toutes les (heures)** : 6 par défaut. La source n'est mise à jour qu'une fois par jour.
- **Dernier téléchargement** : date et résultat du dernier téléchargement (nombre de chaînes et de matchs de rugby trouvés, toutes chaînes confondues).

## Équipement

Créez un équipement par besoin (par exemple « Tous les matchs » et « XV de France »).

### Filtres

- **Seulement si contient** : mots séparés par des virgules, cherchés dans le titre et la description. Exemples : `France`, `Toulouse, Stade Toulousain`, `Six Nations`. Vide : tous les matchs.
- **Ignorer si contient** : mots séparés par des virgules, cherchés dans le titre. Exemples : `féminine`, `XIII`, `sevens`.
- **Inclure les rediffusions** : décoché par défaut. Une diffusion est une rediffusion si le guide l'indique, ou si la même affiche a déjà été diffusée dans les 7 jours précédents (par exemple le direct sur France 2 puis la rediffusion sur France 4).
- **Horizon** : nombre de jours pris en compte (7 par défaut).

### Chaînes

Toutes les chaînes gratuites de la TNT sont cochées par défaut. Les chaînes payantes (Canal+, Canal+ Sport...) sont proposées mais décochées : les plages en clair de Canal+ ne sont pas indiquées dans le guide.

### Notifications

- **Commande de notification** : une commande action de type *message* (Telegram, Pushover, application mobile Jeedom, SMS...). Plusieurs commandes possibles, séparées par `&&`. Laissez vide si vous préférez gérer les alertes dans vos scénarios.
- **Prévenir dès qu'un match apparaît au programme** : un message part quand un nouveau match entre dans le guide (en général une dizaine de jours avant).
- **Prévenir avant le coup d'envoi** : un rappel part le nombre de minutes choisi avant le début.

Les matchs déjà au programme au moment où vous enregistrez l'équipement ne sont pas annoncés, pour éviter une rafale de messages : seuls les suivants le sont. Le rappel avant le coup d'envoi concerne tous les matchs.

Exemple de message : `France 2, sam. 06/02 à 21h10 : Tournoi des Six Nations : France / Irlande`

## Commandes

| Commande | Type | Contenu |
|---|---|---|
| Prochain match | info texte | chaîne, date et affiche du prochain match, ou « Aucun match en clair prévu » |
| Prochain match - Affiche | info texte | compétition et affiche |
| Prochain match - Chaîne | info texte | nom de la chaîne |
| Prochain match - Début | info texte | « sam. 06/02 à 21h10 », « aujourd'hui à 15h00 »... |
| Prochain match - Horodatage | info numérique | heure de début (timestamp Unix), 0 si aucun |
| Prochain match - Délai | info numérique | minutes avant le début, -1 si aucun |
| Match imminent | info binaire | 1 entre le délai d'alerte et le coup d'envoi |
| Match en cours | info binaire | 1 pendant un match |
| Match en cours - Affiche | info texte | chaîne et affiche du match en cours |
| Nombre de matchs prévus | info numérique | matchs dans l'horizon choisi |
| Liste des matchs | info texte | un match par ligne |
| Dernier match annoncé | info texte | change à chaque nouveau match au programme : déclencheur pratique pour un scénario |
| Rafraîchir | action | retélécharge le guide (au plus une fois toutes les 10 minutes) et met à jour l'équipement |

Les commandes sont mises à jour toutes les 5 minutes.

### Exemples de scénarios

- Allumer la télé sur la bonne chaîne : déclencheur `#[Salon][Rugby en clair][Match imminent]# == 1`, puis action sur votre box TV avec `#[Salon][Rugby en clair][Prochain match - Chaîne]#`.
- Annonce vocale : déclencheur `#[Salon][Rugby en clair][Dernier match annoncé]#`, puis TTS du contenu de cette commande.

## Comment un match est reconnu

Le guide classe les programmes par catégorie et les titres des matchs suivent souvent la forme `Rugby : Top 14 | Bordeaux-Bègles / Pau`. Un programme est retenu comme match si :

- son titre commence par « Rugby », ou
- son sous-titre commence par « Rugby » (forme `Pau / Clermont-Auvergne`, sous-titre `Rugby. Top 14. 13e journée.`), ou
- il est dans la catégorie « Rugby » et contient une affiche (`A / B`, `A - B`, `A vs B`) ou un nom de compétition, ou
- il est dans une catégorie sportive et son titre contient une compétition de rugby (Six Nations, Top 14, Pro D2, Champions Cup, Challenge Cup, Coupe du monde de rugby, test-match, tournée d'automne, Élite 1, WXV, sevens, rugby à XIII...).

Les magazines, résumés, débriefs, avant-match et après-match sont écartés.

## Confidentialité

Le plugin télécharge seulement le fichier du guide TV. Il n'envoie aucune donnée.

## Dépannage

- **« Aucun match en clair prévu »** : c'est fréquent hors des grandes compétitions, la plupart des matchs de club passant sur Canal+. Vérifiez le nombre de matchs trouvés dans la configuration du plugin, et le log `freeRugby` en mode Debug.
- **Un match n'est pas reconnu, ou un magazine l'est à tort** : ouvrez une [issue](https://github.com/abarthau/Jeedom-freeRugby/issues) avec le titre exact, la chaîne et la date du programme.
