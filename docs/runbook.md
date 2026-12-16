# Runbook — TestKit interne

## Healthcheck

```bash
curl -fsS https://dolibarr-testkit.iprospective.fr/health   # testkit.iprospective.fr est derrière OIDC
```

Vérifier aussi :

- la page de connexion ;
- un run court sur un env de recette ;
- l’espace disque du répertoire `reports/`.

## Incident : service inaccessible

1. Vérifier Apache, PHP-FPM `dolibarr-testkit-85` et le certificat.
2. Vérifier le vhost et le DNS `testkit.iprospective.fr`.
3. Consulter les logs Apache/PHP-FPM.
4. Si la dernière release est en cause, appliquer le rollback de
   `docs/deployment.md`.

## Incident : run en échec

1. Ouvrir le rapport et le log du job.
2. Vérifier l’environnement (`kind: recette`, `MMI_TEST_ENV=1`, base accessible).
3. Vérifier les garde-fous : mails coupés, sync/PSP désactivés.
4. Rejouer la suite isolée.
5. Si le log contient un secret, le traiter comme incident de sécurité : le
   redactor ne remplace pas une revue.

## Incident : disque plein

1. Identifier les rapports les plus anciens.
2. Appliquer la rétention prévue ; ne pas supprimer `latest.json` sans copie.
3. Vérifier que les nouveaux runs peuvent écrire.
4. Documenter la rétention réellement appliquée.

## Rollback

Voir `docs/deployment.md` § Rollback. Conserver les rapports hors du répertoire
de code, restaurer la release précédente, puis rejouer le healthcheck et un run
de fumée.

## Supervision cible

- service HTTP et certificat ;
- dernier run par environnement ;
- runs en échec ;
- espace disque `reports/` ;
- erreurs PHP nouvelles.

Les alertes et le canal d’astreinte restent à configurer.
