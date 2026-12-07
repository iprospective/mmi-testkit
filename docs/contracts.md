# Contrats PM ↔ TestKit

Cette page décrit les deux contrats versionnés qui encadrent l’exécution d’un test :
**environnement** (PM → TestKit) et **run/rapport** (TestKit → PM). Les schémas
JSON sont la référence :

- `core/schema/environment.schema.json` — `schema: 1` ;
- `core/schema/run.schema.json` — `schema: 1` ;
- exemples : `core/examples/environment.dolibarr-test-20.yml` et
  `core/examples/run.dolibarr-test-20.json`.

## 1. Environnement PM → TestKit

- **PM est la source de vérité.** TestKit lit l’environnement et ne le réécrit pas.
- `kind` vaut obligatoirement `recette` : un env non marqué recette est refusé.
- `credentials_ref` est une référence `vault://...` ; aucun secret n’est présent
  dans le document.
- `database.clone_policy` décrit l’isolation : transaction annulée, base dédiée ou
  snapshot.
- `url` est l’adresse que visent les suites HTTP/Hurl (RM3857) : elle l’emporte
  sur `env.url` du manifeste, et `--env-url` l’emporte sur elle.
- `capabilities` déclare ce que le runner peut utiliser (`php`, `cli`, `http`,
  `db`, `pdf`, `mail`, `psp`, `sync`).
- Les chemins, URLs et versions sont des données de configuration, pas des
  secrets ; les valeurs réelles restent dans PM/Vaultwarden.

## 2. Run/rapport TestKit → PM

Le runner accepte `--task=RM…`, `--run-id=…` et `--knowledge-commit=…`.
`--env-contract=FILE` remplace `--dolibarr-root` en lisant le `docroot` du contrat.

- Un run est rattaché à une tâche (`task: RM…`) et à un environnement.
- `run_id` est la **clé d’idempotence** : réémettre le même run met à jour le même
  enregistrement et remplace sa ligne `history.jsonl`, il n’en crée pas un doublon.
- `status` : `passed`, `warning`, `failed`, `error` ou `skipped`.
- `checks` et `summary` donnent les compteurs ; `suites` porte le détail.
- `knowledge_commit` référence la version de Knowledge utilisée, si applicable.
- `artifacts` ne contient que des noms de fichiers, jamais un chemin absolu.
- Un run échoué **ne ferme jamais** une tâche automatiquement : PM décide.

## 2.1 Lecture Knowledge

TestKit lit une vue Knowledge (`tests`) via `KnowledgeClient` : CLI `mmi-kb`,
API `/views/<view>` ou snapshot JSON. Le bloc `knowledge` du manifeste porte
`view`, `refs`, `filters`, `required` et `lock`. Sources : `MMI_KB_CLI` (défaut
`mmi-kb`), `MMI_KB_ROOT`, `MMI_KB_URL` (avec `MMI_KB_USER`/`MMI_KB_PASSWORD` pour
l’API Basic auth) ou `MMI_KB_SNAPSHOT`. Le rapport expose `knowledge.commit`,
`knowledge.refs` et `knowledge.missing` ; les refs manquantes ou `deprecated`
ne sont jamais considérées comme utilisées.

## 3. Sécurité

- Le rapport ne contient **ni secret, ni token, ni donnée client réelle**.
- Les logs et artefacts sont filtrés avant écriture.
- Le runner refuse un env non `recette` et les intégrations externes non
  autorisées.
- Les credentials sont injectés à l’exécution depuis Vaultwarden, jamais lus dans
  le manifeste ni recopiés dans le rapport.

## 4. Validation

- Les schémas sont versionnés ; toute évolution incompatible passe par un nouveau
  `schema`.
- Les exemples sont validés avant merge.
- Le runner doit rejeter un document qui ne respecte pas le schéma, avec une erreur
  explicite et sans exécuter de test.
