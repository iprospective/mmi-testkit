# Changelog

Toutes les évolutions notables de MMI TestKit.

Format : [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) ;
versionnage [SemVer](https://semver.org/lang/fr/).

## [Unreleased]

### Ajouté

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
