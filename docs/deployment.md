# Déploiement — TestKit interne

## Cible actuelle

TestKit est déployé sur le conteneur **dev** de l’infra, et non sur `mmi` :
`mmi` ne porte pas les environnements Dolibarr 19/20 nécessaires aux suites.

- URL : `https://testkit.iprospective.fr`
- DNS : CNAME vers `dev`
- TLS : certificat Let’s Encrypt dédié
- Serveur web : Apache + PHP-FPM `dolibarr-testkit-85` ; vhosts `testkit.iprospective.fr`
  (OIDC) et `dolibarr-testkit.iprospective.fr` (mot de passe), même release
- Code : `/home/siteadm/iprospective/public/dolibarr-test/toolkit`
- Rapports : `/home/siteadm/iprospective/public/dolibarr-test/reports/<env>/`

Le code déployé est une **copie de release**, pas un worktree de développement.

## Pré-requis

- PHP compatible avec la matrice de l’env ;
- extension YAML ou `symfony/yaml` ;
- accès en lecture aux `htdocs` des envs de test ;
- accès à la base de recette ;
- répertoire `reports/` inscriptible par le service web ;
- secrets dans l’environnement ou Vaultwarden, jamais dans le dépôt.

## Mise à jour

1. Sauvegarder le répertoire courant (`toolkit.bak-<date>`).
2. Récupérer la version validée du dépôt `iprospective/mmi-testkit`.
3. Copier `core/`, `plugins/`, `docs/`, `composer.json`, `LICENSE`, `README.md`
   dans le répertoire de release.
4. Vérifier les permissions et la configuration locale, conservée d'une release à
   l'autre : `plugins/dolibarr/config/envs.php`, `var/` (jobs, `var/config/admin.json`).
5. Rejouer les tests de fumée : login, `/health` (sur `dolibarr-testkit`), `/config`, un run court.
6. Conserver l’ancienne release pour rollback.

## Rollback

- Arrêter la mise à jour ; restaurer le répertoire `toolkit.bak-<date>`.
- Vérifier que les rapports ne sont pas écrasés : `reports/` est **hors** du
  répertoire de code.
- Rejouer le login et un run de fumée.
- Ne jamais supprimer l’ancienne release avant validation de la nouvelle.

## Sauvegarde / restauration

À couvrir par l’exploitation :

- configuration (`config/envs.php`, variables d’environnement) ;
- rapports/historique ;
- certificat et vhost ;
- version exacte du code déployé.

Une restauration doit être testée sur un répertoire temporaire avant d’être
considérée comme acquise.

## Limites

- Le déploiement actuel ne repose pas sur une unité systemd dédiée : Apache et
  PHP-FPM assurent le service. Une unité `mmi-testkit` reste une cible possible
  pour isoler les quotas et l’utilisateur.
- Les quotas CPU/RAM et l’isolation réseau doivent être portés par le service
  d’exécution, pas par le seul code PHP (voir `docs/security.md`).
- UAT et supervision restent à finaliser.
