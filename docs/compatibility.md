# Matrice de compatibilité

## Principe

Une suite ne doit pas être déclarée compatible « par défaut ». La compatibilité se
prouve par un run daté sur un environnement identifié.

| Composant | Version | PHP | Statut |
|---|---|---|---|
| Dolibarr | 19.0.4 | 7.4 | S1–S7 validés (recette) |
| Dolibarr | 20.0.5 | 8.1 | S1–S7 validés (recette) |
| TestKit core | `schema: 1` | 7.4+ | contrats et redaction |
| Plugin Dolibarr | `19.0-mmi` / `20.0-mmi` | 7.4 / 8.1 | workflows |
| PrestaShop | — | — | planifié |
| Nextcloud | — | — | planifié |
| WordPress | — | — | planifié |

## Règles

- une suite déclare ses prérequis (`Dolibarr`, modules, PHP) ;
- une version non testée est **skippée avec raison**, jamais verte ;
- un changement de contrat incrémente la version du schéma ;
- la matrice est mise à jour après chaque campagne de recette.

## Publication

La matrice est publiée avec l’artefact de release et reste lisible dans le dépôt.
Un run conserve `php`, `dolibarr_version`, `code.branch`, `code.commit` et
`knowledge_commit` pour être comparable.
