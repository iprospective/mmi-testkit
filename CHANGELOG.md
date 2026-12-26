# Changelog

Toutes les évolutions notables de MMI TestKit.

Format : [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) ;
versionnage [SemVer](https://semver.org/lang/fr/).

## [Unreleased]

### Ajouté

- **Interface web : OIDC, page `/config`, mise en page (RM3649).** Versé depuis la release servie le 06/11, qui ne l'était pas. Authentification par `mod_auth_openidc` (`REMOTE_USER`), administrateurs par utilisateur ou groupe OIDC (`MMI_TESTKIT_ADMIN_USERS`, `MMI_TESTKIT_ADMIN_GROUPS`), déconnexion OIDC vers `/logged-out`. Page `/config` : défauts, surcharges administrateur (`var/config/admin.json`) et préférences de session (éléments par page). Logo, barre supérieure fixe. Route `/health`. Les réglages sans effet du serveur (env par défaut, parallélisme, timeout, rétention) ne sont pas repris. Corrigé au passage : sur le vhost à mot de passe, un en-tête `X-Remote-Groups` envoyé par le client donnait les droits d'administrateur ; les groupes ne sont plus lus que derrière OIDC.
- **Suites Hurl (RM3857).** Une suite `type: hurl` du manifeste joue des fichiers ou dossiers `.hurl` contre l'env testé ; un fichier = un contrôle du rapport, avec le message de Hurl en cas d'échec, et la suite compte dans le verdict go/no-go. Options : `exclude`, `setup` (connexion dont le cookie est repris), `variables`, `credentials`, `optional`, `jobs`, `location`, `insecure`, `resolve`. TestKit fournit `base_url`, `host`, `user` et `password` (en secret : jamais sur la ligne de commande, masqué par Hurl). Hurl absent = échec, compte de recette absent = avertissement. Voir `docs/hurl.md`.
- **`--env-url` et URL du contrat d'env (RM3857, RM3846).** Les suites HTTP visent l'URL de l'env testé : `--env-url`, puis `env.url` du contrat (`--env-contract`), puis le manifeste.
- **Mode hybride PHP + Hurl (RM3857).** `HurlOrder` : fixtures PHP → commande créée et validée par Hurl → vérification en base → suppression par Hurl → vérification du nettoyage. `CommittedDb` lit la base hors de la transaction du Runner.
- **Carte de couverture des tests (RM3860).** `core/bin/mmi-coverage` : carte d'une page (`Coverage\CoverageMap`, générique ; extracteur Dolibarr des pages de liste) en ligne, hors ligne ou en lot, et génération d'un scénario Hurl par page qui ne teste que ce qui existe dans la version (chaque tri, chaque filtre puis un clic sur un tri qui doit le garder, boutons sans effet). Cartes et scénarios commités pour Dolibarr 22, 23, 24 et 25 (`plugins/dolibarr/coverage/<v>/`) ; `--from-maps` les régénère sans recette. Manifeste `coverage-lists.yml` : suite `type: hurl` sur `coverage/{app_major}/hurl` après `setup: session/login.hurl`, et workflow hybride `SocieteList` (liste des tiers écrite à la main, avec son jeu de données).
- **`{app_version}` et `{app_major}` dans les suites Hurl (RM3860).** Version de l'application testée, pour jouer des scénarios propres à une version.
- **URL de l'env : repli sur l'URL déclarée par l'instance (RM3860).** Sans `--env-url`, contrat ni `env.url` du manifeste, les suites HTTP/Hurl visent `$dolibarr_main_url_root` de l'instance testée (contexte `app_url`, avec `app_version`).
- **Scénarios Hurl natifs de Dolibarr (RM3857).** Manifeste `hurl-native.yml` : rejoue `test/hurl/` (v23+) sur un env TestKit — scénarios publics, puis GUI après connexion ; ignoré avec un avertissement sur une version qui n'en livre pas.

- **Plusieurs envs pour un même manifeste (RM3837).** `--env=NOM` désigne l'env testé : le run est rangé sous ce nom (historique, `latest.json`, rapport), au lieu de l'env écrit en dur dans le manifeste. Ordre : `--env`, puis le nom du contrat d'env (`--env-contract`, jusqu'ici ignoré pour le nommage), puis le manifeste. `--history` et `--diagnose` suivent le même nom. Deux recettes de la même version (ex. `dolibarr-test-20` et `dolibarr-test-20-git`) ont désormais deux historiques distincts.
- **Un run interrompu échoue, avec un rapport (RM3837).** Une dépendance qui meurt en plein run (TCPDF qui ne peut pas écrire un PDF appelle `die`) arrêtait PHP en code 0 : le job CI « réussissait » sans rapport. Le gardien `Interruption`, armé avant le run, range alors un rapport `status: interrupted` (avec la suite en cours, `interrupted_in`) dans l'historique de l'env et sort en code 2.
- **CI `integration` :** `ENV` et `SUBSET` posés par `pm-testkit run` sont transmis à `mmi-test` (`--env`, `--subset`) ; le job échoue si aucun rapport n'a été écrit pendant le run.

- `http_business` : parcours HTTP commande, facture et paiement avec formulaires et CSRF.
- Préparation des PDF de recette pour que le serveur web puisse les régénérer.
- Correction du parcours de vente : plus de faux `fk_remise_except` et `createFromOrder` strict.

### Modifié

- **Garde PHP CLI vs environnement.** `Runner::phpCompatible()` compare `PHP_VERSION` (le PHP qui exécute les suites et charge le code Dolibarr) à la contrainte `php` de l'environnement — contrat d'env (`--env-contract`) d'abord, puis `env.php` du manifeste. En cas d'écart, le run est refusé avant tout chargement applicatif avec un message explicite. Motif : lancer Dolibarr avec un autre PHP que celui de l'env produit des faux positifs (ex. `pdf_sponge::round(string)` dès PHP 8.1) impossibles à distinguer d'une régression. Contraintes acceptées : version simple (`7.4`), plage (`>=7.4 <8.2`), caret/tilde (`^8.1`, `~8.1`).
- `umask(002)` dans le runner pour les fichiers partagés.
- `http_security` est réécrit en Hurl (`plugins/dolibarr/hurl/security/`) ; le workflow PHP `HttpSecurity` est retiré (RM3857). Les suites HTTP passent en tête du manifeste 20.0.
- Le DSL de gestes (`GestureRunner`, `mmi-gesture`) est déprécié au profit de Hurl (RM3857).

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
