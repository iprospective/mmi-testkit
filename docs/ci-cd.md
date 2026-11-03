# CI/CD et versioning

## Déclencheurs

- **MR / pull request** : lint PHP, validation des schémas, tests locaux.
- **Push `main`/`dev`** : mêmes contrôles.
- **Tag `vX.Y.Z`** : contrôle puis artefact `mmi-testkit-vX.Y.Z.tar.gz`.

## Runners

- **Jobs statiques** : runner GitLab partagé, image `php:8.1-cli`.
- **Intégration Dolibarr** : runner dédié tagué `dolibarr-recette`, accès aux envs
  et à la base de recette, utilisateur non privilégié. Le job est manuel et exige
  `RUN_INTEGRATION=1`, `DOLIBARR_ROOT`, `TASK`.
- **Runner TestKit** : `core/bin/mmi-test` reste le moteur ; GitLab CI l’appelle.
- **GitHub Actions** : contrôle public (lint/tests) ; les artefacts de release
  officiels sont produits par GitLab.

## Contrôles

- `php -l` sur `core/` et `plugins/` ;
- JSON valide pour `core/schema/*.schema.json` ;
- `php core/bin/mmi-test --help` ;
- `php core/tests/run.php` : rédaction, contrat d’environnement, idempotence,
  schémas.

La CI ne dépend pas d’une base Dolibarr : les tests d’intégration restent exécutés
sur les envs de recette.

## Versioning

- Core et plugins suivent SemVer ;
- un changement de contrat (`schema`) incrémente la version majeure ;
- un tag produit l’archive de release ;
- la matrice de compatibilité est publiée dans `docs/compatibility.md`.

## Artefact

L’archive contient `core/`, `plugins/`, `docs/`, `composer.json`, `README.md`,
`CHANGELOG.md` et `LICENSE`. Elle exclut `.git`, `reports/`, `var/` et `dist/`.

## Limites

- Les tests d’intégration Dolibarr ne tournent pas dans la CI générique : ils
  exigent une base et un environnement de recette.
- Les secrets ne sont jamais injectés dans la CI générique ; les jobs de recette
  utilisent l’environnement dédié.
