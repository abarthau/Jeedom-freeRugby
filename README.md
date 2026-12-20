<p align="center"><img src="plugin_info/freeRugby_icon.png" width="120" alt="Icône du plugin"></p>

# Jeedom – Rugby en clair

[![Licence GPL v3](https://img.shields.io/badge/licence-GPL%20v3-blue.svg)](LICENSE)
![Jeedom 4.2+](https://img.shields.io/badge/Jeedom-4.2%2B-green.svg)

Plugin Jeedom gratuit qui prévient quand un **match de rugby est diffusé en clair** sur une chaîne de la TNT française (France 2, France 3, France 4, TF1, M6, L'Équipe...).

📖 **Documentation : https://abarthau.github.io/Jeedom-freeRugby/fr_FR/**

## Fonctionnement

Le plugin télécharge le guide TV gratuit au format XMLTV publié par [xmltvfr.fr](https://xmltvfr.fr) (projet [XML-TV-Fr](https://github.com/racacax/XML-TV-Fr)), y repère les matchs de rugby et ne garde que ceux des chaînes surveillées. Il fournit le prochain match, un indicateur « match imminent », le match en cours, la liste des matchs à venir, et envoie des notifications quand un nouveau match est programmé puis avant le coup d'envoi.

Pas de dépendance, pas de démon : une tâche toutes les 5 minutes, et un téléchargement du guide (1 Mo compressé) toutes les 6 heures.

## Installation

Dans Jeedom, activez GitHub dans *Réglages → Système → Configuration → Mises à jour/Market*, puis dans *Plugins → Gestion des plugins → Plugins*, ajoutez une source GitHub :

| Champ | Valeur |
|---|---|
| ID logique du plugin | `freeRugby` |
| Utilisateur ou organisation | `abarthau` |
| Nom du dépôt | `Jeedom-freeRugby` |
| Branche | `main` |

Activez le plugin, ajoutez un équipement, choisissez éventuellement une commande de notification. Détails dans la [documentation](https://abarthau.github.io/Jeedom-freeRugby/fr_FR/).

## Tests

La reconnaissance des matchs ne dépend pas de Jeedom et se teste en ligne de commande :

```
php tests/test_guide.php                       # cas de test
php tests/test_guide.php xmltv_tnt.xml.gz      # matchs trouvés dans un vrai guide
```

## Signaler un problème

Ouvrez une [issue](https://github.com/abarthau/Jeedom-freeRugby/issues) avec le titre exact du programme, la chaîne et la date.

## Structure du dépôt

```
core/class/freeRugby.class.php       équipement, commandes, téléchargement, notifications
core/class/freeRugbyGuide.class.php  lecture du guide XMLTV et reconnaissance des matchs
desktop/                             page de configuration des équipements
plugin_info/                         métadonnées, installation, configuration du plugin
docs/                                documentation (GitHub Pages)
tests/                               tests de la reconnaissance des matchs
```

## Licence

GPL v3 ou ultérieure.
