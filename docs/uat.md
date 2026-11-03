# UAT — TestKit interne

## Objet

Valider le parcours **PM → TestKit → rapport** sur un environnement de recette,
avec un demandeur, avant de considérer le service exploitable.

## Pré-requis

- un contrat d’environnement PM valide (`kind: recette`, `vault://`) ;
- un manifeste avec au moins une suite ;
- `MMI_TEST_ENV=1` sur l’env ;
- mails, synchro PrestaShop et PSP désactivés ;
- droits d’accès à l’URL TestKit ;
- runbook et rollback disponibles (`docs/runbook.md`, `docs/deployment.md`).

## Scénario

1. Le demandeur choisit une tâche PM et un environnement.
2. TestKit charge le contrat d’environnement et vérifie `recette`.
3. Lancer une suite courte (`sales_chain` ou `security`).
4. Vérifier :
   - le run est rattaché à la tâche et au commit ;
   - le rapport contient `status`, `checks`, `knowledge_commit` ;
   - aucun secret n’apparaît dans le rapport ou le log ;
   - l’historique ne contient pas de doublon pour le même `run_id`.
5. Rejouer le même `run_id` : l’historique doit rester idempotent.
6. Vérifier le rollback documenté sur un répertoire de test.

## Critères d’acceptation

- [ ] Un env PM est utilisable sans configuration manuelle.
- [ ] Un run est rattaché à une tâche et à un commit.
- [ ] Le rapport est lisible dans l’UI et en JSON.
- [ ] Aucun secret dans les logs/rapports.
- [ ] Le rollback est compris et rejouable.

## Après UAT

- cocher les critères dans le ticket ;
- consigner l’URL, le run et le commit ;
- ouvrir les écarts éventuels ;
- mettre à jour la matrice de compatibilité.
