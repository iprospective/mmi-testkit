# Snapshot Knowledge pour les manifests Dolibarr

`20.0-mmi-tests.json` est la vue `tests` de Knowledge filtrée sur `tool=dolibarr`,
utilisée par `plugins/dolibarr/manifests/20.0-mmi.yml`.

Elle permet à la CI de lire les recettes Knowledge **sans dépendre d’un accès
réseau ou d’un mot de passe Basic auth** sur le runner.

## Régénérer

Depuis un checkout de `mmi-dev-knowledge` :

```bash
bin/mmi-kb validate
bin/mmi-kb index
bin/mmi-kb view tests --tool dolibarr --format json \
  > /chemin/vers/mmi-testkit/plugins/dolibarr/knowledge/20.0-mmi-tests.json
```

Puis relire le diff et committer le snapshot avec le manifeste.

Le snapshot ne contient que des fiches génériques : aucun client, tâche, secret
ou credential.
