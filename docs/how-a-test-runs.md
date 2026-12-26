# Fonctionnement d’un test

Ce document décrit le cycle complet d’un test dans MMI TestKit : depuis la commande
ou l’UI jusqu’au rapport, en passant par le bootstrap Dolibarr, les fixtures, les
contrôles, la transaction et les artefacts.

> Installation : voir [`installation.md`](installation.md).

## 1. Vocabulaire

| Terme | Sens |
|---|---|
| **Run** | Une exécution complète, avec un `run_id`, un env, un commit et un rapport. |
| **Suite** | Un ensemble de contrôles exécuté par une classe de workflow (`sales_chain`, `shipping`…). |
| **Workflow** | Code PHP qui pilote l’application et appelle `TestCase` (ex. `Mmi\TestKit\Workflows\SalesChain`). |
| **Test / contrôle** | Une assertion individuelle : `check`, `checkClose`, `ok`. |
| **Fixture** | Donnée créée pour le test (tiers, produit, …), destinée à être annulée avec la transaction. |
| **Manifeste** | Fichier YAML qui déclare le site, l’env et les suites à exécuter. |
| **Contrat d’env** | Document PM → TestKit qui décrit l’environnement de recette. |
| **Rapport** | JSON normalisé, rattaché à une tâche et à un commit. |

## 2. Point d’entrée

Un run peut être lancé par :

- le CLI : `core/bin/mmi-test` ;
- l’UI web : `RunService` lance le CLI en arrière-plan ;
- PM : `mmi-pm testkit`, qui déclenche un pipeline GitLab et joue le job `integration` ;
- la CI : le job `integration` appelle le CLI sur le runner `dolibarr-recette`.

Tous les chemins convergent vers le même moteur : `Mmi\TestKit\Runner`.

```text
CLI / UI / PM / CI
        │
        ▼
 core/bin/mmi-test
        │
        ▼
 Cli\Application
        │
        ├── Manifest::load()
        ├── EnvironmentContract::load()  (optionnel)
        ├── Bootstrap::boot()
        ├── Runner::run()
        ├── HistoryStore::save()
        └── sortie texte + code retour
```

## 3. Préparation

### 3.1 Manifeste

`Manifest::load()` lit un YAML et exige au moins une suite :

```yaml
site: dolibarr-test-20
env:
  name: dolibarr-test-20
  php: "8.1"
suites:
  - id: sales_chain
    class: Mmi\TestKit\Workflows\SalesChain
```

La suite est sélectionnée par `--subset=sales_chain,documents` si nécessaire.

### 3.2 Contrat d’environnement

Avec `--env-contract=FILE`, `EnvironmentContract::load()` vérifie :

- `schema: 1` ;
- `project` ;
- `env.name`, `env.tool`, `env.url`, `env.docroot`, `env.php`, `env.capabilities` ;
- `kind: recette` ;
- `credentials_ref` en `vault://...`.

Le `docroot` du contrat peut remplacer `--dolibarr-root`. Un env non marqué
`recette` est refusé avant tout chargement applicatif.

### 3.3 Version de PHP — la même que l'environnement

Les suites chargent le code Dolibarr en CLI : elles doivent tourner avec le
**même PHP que l'environnement** (`env.php` du manifeste, ou `env.php` du
contrat). `Runner::phpCompatible()` refuse le run sinon — un PHP différent
produit des faux positifs (ex. `pdf_sponge` passe une chaîne à `round()`, fatal
dès PHP 8.1) qu'on prendrait pour une régression.

Où trouver la version attendue, par ordre d'autorité :

1. le pool PHP-FPM du vhost / l'entrée de l'env dans `environments.md` du projet ;
2. le contrat d'environnement (`env.php`) ;
3. le manifeste (`env.php`).

Contrainte acceptée : version simple (`7.4`), plage (`>=7.4 <8.2`), caret (`^8.1`)
ou tilde (`~8.1`). Exemple :

```bash
php7.4 -d auto_prepend_file=vendor/autoload.php core/bin/mmi-test \
  --manifest=plugins/dolibarr/manifests/20.0-mmi.yml \
  --dolibarr-root=/chemin/htdocs --env-contract=…/environment.yml
```

### 3.3 Knowledge

Le manifeste peut déclarer un bloc `knowledge` :

```yaml
knowledge:
  view: tests
  refs:
    - tool:dolibarr
    - recipe:dolibarr/sales-chain
  filters:
    tool: dolibarr
  required: true
  lock: "a31a096"
```

`Runner` charge la vue avec `KnowledgeClient` (CLI `mmi-kb`, API
`/views/<view>` ou snapshot JSON), attache son commit au rapport et vérifie les
références. Les refs `tool:`/`component:`/`version:` servent de filtres ; les refs
`recipe:`/`quirk:`/`doc:` absentes sont listées dans `knowledge.missing`.

Si `required: true` et que la vue ou une référence manque, le run s’arrête avant
le bootstrap Dolibarr. Sinon le rapport porte `knowledge.error` et le run continue.

### 3.4 Racine Dolibarr

Sans contrat, `--dolibarr-root` est obligatoire et doit contenir
`master.inc.php`. Le répertoire est utilisé pour charger l’application et
déterminer `DOL_DATA_ROOT`.

## 4. Bootstrap Dolibarr

`Bootstrap::boot()` :

1. vérifie `master.inc.php` ;
2. charge Dolibarr (`chdir`, `require master.inc.php`) ;
3. expose `$db`, `$conf`, `$langs`, `$mysoc`, l’utilisateur et les variables
   globales (`dolibarr_main_db_*`, `dolibarr_main_data_root`, …) ;
4. charge un administrateur actif si aucun utilisateur n’est fourni ;
5. charge ses droits ;
6. initialise `mysoc` et son pays ;
7. **refuse de continuer si `MMI_TEST_ENV` est absent** ;
8. applique les garde-fous :
   - `MAIN_DISABLE_ALL_MAILS = 1` ;
   - `MMIPRESTASYNC_SYNC = 0` ;
   - `MMIYOUNITED_API_MODE_SANDBOX = 1` ;
   - langue par défaut `fr_FR`.

Le retour est un contexte `ctx` :

```php
['db' => ..., 'conf' => ..., 'user' => ..., 'langs' => ..., 'mysoc' => ..., 'root' => ...]
```

## 5. Transaction et exécution des suites

`Runner::run()` ouvre **une transaction** avant les suites :

```php
$db->begin();
```

Puis, pour chaque suite du manifeste (filtrée par `--subset`) :

1. crée un `TestCase` avec l’identifiant de suite ;
2. résout la classe de workflow ;
3. instancie la classe avec `$ctx` et `$test` ;
4. appelle `$workflow->run()` ;
5. récupère `$test->summary()`.

À la fin :

- sans `--keep` : `$db->rollback()` ;
- avec `--keep` : `$db->commit()` — **debug uniquement**, car les données restent
  en base.

Les effets **hors base** (fichiers, HTTP, mails, PSP) ne sont pas annulés par le
rollback. C’est pourquoi les workflows doivent être conçus pour la recette et les
intégrations externes doivent être désactivées ou simulées.

## 6. Un workflow, un TestCase

Un workflow reçoit le contexte déjà chargé et ne refait pas le bootstrap.

Exemple simplifié :

```php
class SalesChain
{
    public function __construct($ctx, TestCase $test)
    {
        $this->db = $ctx['db'];
        $this->user = $ctx['user'];
        $this->t = $test;
        $this->fixtures = new FixtureBuilder($ctx['db'], $ctx['user'], $ctx['mysoc']);
    }

    public function run()
    {
        $t = $this->t;
        $product = $this->fixtures->ensureProduct(20.0, 'ZZTEST20', 'Produit test', 20.0);
        $t->ok('produit de test disponible', $product !== null);

        $propal = new Propal($this->db);
        $propal->socid = ...;
        $id = $propal->create($this->user);
        $t->ok('devis créé', $id > 0);
        $t->check('devis validé', (int) $propal->statut, Propal::STATUS_VALIDATED);
    }
}
```

`TestCase` fournit :

| Méthode | Sens |
|---|---|
| `etape($label)` | Marque une étape lisible dans le rapport. |
| `check($label, $got, $want)` | Comparaison stricte `===` ; échec si différent. |
| `checkClose($label, $got, $want, $epsilon)` | Comparaison numérique avec tolérance. |
| `ok($label, $condition)` | Raccourci booléen. |
| `warn($label, $message)` | Avertissement : visible, mais ne fait pas échouer la suite. |
| `fail($label, $message)` | Échec explicite, compte comme un contrôle en échec. |

Une suite est `ok` seulement si elle n’a **aucun** `fail`. Les warnings restent
dans le rapport et sont visibles dans le diagnostic.

## 7. Fixtures

`FixtureBuilder` fournit le socle commun :

- `createCustomer($label)` : tiers client de test, nom unique ;
- `ensureProduct($taux, $ref, $label, $price)` : récupère ou crée un produit au
  taux demandé.

Les fixtures spécifiques à un module vivent dans `<module>/test/`. Elles doivent
être rejouables et ne pas dépendre d’un état manuel de la base.

En fonctionnement normal, la transaction annule les créations. Un test qui a
besoin de conserver une donnée doit le documenter et utiliser `--keep` seulement
en debug.

## 8. Du résultat au rapport

`Runner` construit un rapport versionné :

```json
{
  "schema": 1,
  "run_id": "20261103-120000-rm3595",
  "task": "RM3595",
  "env": "dolibarr-test-20",
  "plugin": "dolibarr",
  "status": "warning",
  "date": "...",
  "code": {"branch": "ci-test", "commit": "abc1234", "dirty": false},
  "checks": {"total": 129, "passed": 125, "failed": 0, "warnings": 4},
  "summary": {"checks": 129, "passed": 125, "failed": 0, "warnings": 4, "ok": true},
  "knowledge_commit": "...",
  "suites": [...]
}
```

Règles :

- `status = failed` si au moins un contrôle échoue ;
- `status = warning` si aucun échec mais des avertissements ;
- `status = passed` sinon ;
- `summary.ok` est vrai si `failed == 0` ;
- `task` et `run_id` rattachent le run à PM ;
- `knowledge_commit` référence la version de Knowledge utilisée ;
- les données sensibles sont passées par `Security\Redactor` avant écriture.

## 9. Historique, redaction et idempotence

`HistoryStore::save()` écrit :

```text
<report_dir>/<env>/<run_id>.json
<report_dir>/<env>/latest.json
<report_dir>/<env>/history.jsonl
```

- le rapport est redacté avant écriture ;
- un même `run_id` **remplace** sa ligne dans `history.jsonl` au lieu de la
  dupliquer ;
- `latest.json` représente le dernier run ;
- `--history` et `--diagnose` lisent cet historique.

## 10. Sortie et code retour

Le CLI affiche :

- le nombre de contrôles, échecs et avertissements par suite ;
- les avertissements ;
- les échecs avec `got` / `want`.

Code retour :

- `0` : aucun échec (même avec des warnings) ;
- `1` : au moins un échec, ou erreur de chargement/exécution.

La CI utilise ce code pour le verdict du job. PM ne ferme jamais une tâche
automatiquement sur un run : le verdict est une information.

## 11. UI et CI

### UI

`RunService` :

- valide le manifeste et l’env ;
- choisit le binaire PHP (`php8.1`, `php7.4`, …) ;
- lance `core/bin/mmi-test` en arrière-plan ;
- écrit un log de job ;
- expose le statut et le rapport via `ReportService`.

### CI GitLab

Le job `integration` :

- est manuel et tagué `dolibarr-recette` ;
- reçoit `DOLIBARR_ROOT`, `TASK`, `MANIFEST`, `RUN_ID` ;
- force `REPORT_DIR` dans `CI_PROJECT_DIR/reports` ;
- désactive Xdebug (`XDEBUG_MODE=off`, `xdebug.collect_params=0`) ;
- publie `reports/` comme artefact.

## 12. Sécurité et nettoyage

Avant d’exécuter un test :

- l’env doit être `recette` ;
- `MMI_TEST_ENV` doit être présent ;
- mails, sync et PSP doivent être neutralisés ;
- les secrets sont fournis par l’environnement ou Vaultwarden, jamais par le
  manifeste ;
- les rapports et logs sont redactés ;
- Xdebug est désactivé en CI pour ne pas exposer les arguments des warnings.

Après le test :

- rollback de la transaction ;
- nettoyage des fichiers temporaires ;
- conservation des rapports et du log de job ;
- vérification qu’aucun secret n’apparaît dans les artefacts.

## 13. Ce qu’un test ne fait pas

- il ne modifie pas la production ;
- il ne ferme pas une tâche PM ;
- il ne remplace pas une validation humaine ;
- il ne garantit pas les effets hors base (HTTP, fichiers, mails) par le seul
  rollback ;
- il ne doit pas dépendre d’un état manuel non documenté.

## 14. Résumé visuel

```text
Manifeste + env
      │
      ▼
Bootstrap Dolibarr + garde-fous
      │
      ▼
BEGIN transaction
      │
      ├── suite 1 → TestCase → contrôles
      ├── suite 2 → TestCase → contrôles
      └── suite N → TestCase → contrôles
      │
      ▼
ROLLBACK (ou COMMIT avec --keep)
      │
      ▼
Rapport + redaction + historique
      │
      ▼
Verdict CLI / UI / PM
```
