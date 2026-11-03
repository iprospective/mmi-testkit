# Supervision — TestKit interne

## Checks

| Check | Méthode | Seuil |
|---|---|---|
| HTTPS / certificat | GET `/health` | réponse 200, certificat valide |
| Login | page de connexion | réponse 200 |
| Dernier run | `reports/<env>/latest.json` | présent et récent |
| Runs en échec | `reports/<env>/history.jsonl` | alerte si échec répété |
| Espace disque | `df` sur le volume `reports/` | < 20 % libre |
| Logs PHP | Apache/PHP-FPM | pas d’erreur nouvelle |

## Alertes cibles

- service indisponible ;
- certificat expirant ;
- run de référence en échec ;
- disque presque plein ;
- erreur PHP répétée.

Le canal d’alerte et l’astreinte restent à définir avec l’exploitation.

## Diagnostic

1. `/health` et logs Apache/PHP-FPM.
2. Dernier rapport et log de job.
3. Contrat d’env et garde-fous (`recette`, mails, sync, PSP).
4. Si la release est en cause : rollback selon `docs/deployment.md`.

## Rétention

- conserver `latest.json` et les rapports utiles à la comparaison ;
- purger les rapports anciens selon la politique d’exploitation ;
- ne jamais purger un rapport rattaché à un incident ou une UAT en cours.
