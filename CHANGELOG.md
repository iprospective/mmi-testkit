# Changelog

Toutes les évolutions notables de MMI TestKit.

Format : [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) ;
versionnage [SemVer](https://semver.org/lang/fr/).

## [Unreleased]

### Ajouté

- **Plusieurs envs pour un même manifeste (RM3837).** `--env=NOM` désigne l'env testé : le run est rangé sous ce nom (historique, `latest.json`, rapport), au lieu de l'env écrit en dur dans le manifeste. Ordre : `--env`, puis le nom du contrat d'env (`--env-contract`, jusqu'ici ignoré pour le nommage), puis le manifeste. `--history` et `--diagnose` suivent le même nom. Deux recettes de la même version (ex. `dolibarr-test-20` et `dolibarr-test-20-git`) ont désormais deux historiques distincts.
- **Un run interrompu échoue, avec un rapport (RM3837).** Une dépendance qui meurt en plein run (TCPDF qui ne peut pas écrire un PDF appelle `die`) arrêtait PHP en code 0 : le job CI « réussissait » sans rapport. Le gardien `Interruption`, armé avant le run, range alors un rapport `status: interrupted` (avec la suite en cours, `interrupted_in`) dans l'historique de l'env et sort en code 2.
- **CI `integration` :** `ENV` et `SUBSET` posés par `pm-testkit run` sont transmis à `mmi-test` (`--env`, `--subset`) ; le job échoue si aucun rapport n'a été écrit pendant le run.

- `http_business` : parcours HTTP commande, facture et paiement avec formulaires et CSRF.
- Préparation des PDF de recette pour que le serveur web puisse les régénérer.
- Correction du parcours de vente : plus de faux `fk_remise_except` et `createFromOrder` strict.

### Modifié

- `umask(002)` dans le runner pour les fichiers partagés.

## [0.1.0] - 2026-11-02

### Ajouté

- Runner CLI, manifests YAML, fixtures, historique et diagnostic.
- Workflows S1–S7 : vente, documents/PDF, stock, expédition, paiements, synchro, sécurité.
- Interface web de recette et lancement des suites.
- Déploiement de test sur `testkit.iprospective.fr`.
- Correction du layout de la page de connexion.

### Modifié

- Migration du dépôt vers `iprospective/mmi-testkit`.
- Documentation d'architecture et handoff.
