# Installation de MMI TestKit

Cette page décrit l’installation d’une instance TestKit et d’un environnement
Dolibarr de recette. Elle complète `docs/how-a-test-runs.md` et
`docs/deployment.md`.

## 1. Pré-requis

- PHP **7.4 ou 8.1** selon l’env Dolibarr ;
- extensions PHP nécessaires à Dolibarr et à TestKit ;
- `composer` pour `symfony/yaml` (fallback possible si l’extension YAML est
  présente) ;
- accès à une base de **recette** dédiée ou clonée ;
- accès en lecture aux `htdocs` de l’env ;
- répertoire `reports/` inscriptible ;
- utilisateur système dédié, non privilégié ;
- aucun accès à la production.

## 2. Installer le code

Le code doit être installé dans un **répertoire de release**, pas dans un worktree
de développement.

```bash
git clone git@gitlab.iprospective.fr:iprospective/mmi-testkit.git
cd mmi-testkit
composer install --no-dev --optimize-autoloader
```

Sans Composer, vérifier que l’extension PHP `yaml` est disponible ; sinon
`Manifest::load()` échouera avec un message explicite.

Arborescence utile :

```text
core/bin/mmi-test          CLI
core/src/                  moteur
core/public/               front controller web
plugins/dolibarr/          bootstrap, workflows, manifests, envs
docs/                      documentation
composer.json
```

## 3. Préparer l’environnement Dolibarr

L’env doit être une copie de recette, jamais la production.

Vérifier dans Dolibarr :

- `MMI_TEST_ENV=1` (constante Dolibarr lue par `Bootstrap`) ;
- mails désactivés ;
- synchro PrestaShop désactivée ;
- PSP en sandbox ;
- base dédiée ou transaction annulée ;
- `DOL_DATA_ROOT` accessible en lecture/écriture au service.

`Bootstrap` applique aussi ces garde-fous à l’exécution, mais la configuration
doit déjà être saine.

### Documents

Le répertoire `documents` peut être partagé entre les envs de recette. Dans ce cas,
la racine commune est déclarée dans `htdocs/conf/conf.php` :

```php
$dolibarr_main_data_root = '/home/siteadm/iprospective/public/dolibarr-documents';
```

Prévoir les droits du service et, si nécessaire, du runner :

```bash
install -d -o php_iprospective -g iprospective2 -m 2775 \
  /home/siteadm/iprospective/public/dolibarr-documents
setfacl -R -m g:iprospective2:rwX /home/siteadm/iprospective/public/dolibarr-documents
find /home/siteadm/iprospective/public/dolibarr-documents -type d \
  -exec setfacl -d -m g:iprospective2:rwX {} +
```

## 4. Configurer les envs TestKit

Copier et adapter :

```bash
cp plugins/dolibarr/config/envs.example.php plugins/dolibarr/config/envs.php
```

Exemple :

```php
return array(
	'dolibarr-test-19' => array(
		'label' => '19.0-mmi',
		'root' => '/home/siteadm/iprospective/public/dolibarr-test/19.0-mmi/htdocs',
		'php' => '7.4',
	),
	'dolibarr-test-20' => array(
		'label' => '20.0-mmi',
		'root' => '/home/siteadm/iprospective/public/dolibarr-test/20.0-mmi/htdocs',
		'php' => '8.1',
	),
);
```

Le manifeste doit référencer le même `env.name`.

## 5. Configurer le service web

La configuration générale est dans `core/config/app.php`, surchargeable par
environnement :

| Variable | Rôle |
|---|---|
| `MMI_TESTKIT_REPORT_DIR` | répertoire des rapports |
| `MMI_TESTKIT_JOB_DIR` | logs et état des jobs |
| `MMI_TESTKIT_BASE_URL` | URL publique de l’UI |
| `MMI_TESTKIT_WEB_PASSWORD_HASH` | mot de passe UI (hash) |
| `MMI_TESTKIT_WEB_PASSWORD` | fallback mot de passe en clair, à éviter |

Vérifier que `report_dir` et `job_dir` sont inscriptibles par l’utilisateur du
service web, et **hors** du code versionné.

Déploiement web type :

- docroot : `core/public` ;
- Apache + PHP-FPM dédié ;
- TLS et authentification ;
- pas d’accès direct aux rapports contenant des données de recette.

Pour un test local :

```bash
core/scripts/serve-web.sh 8099
# http://127.0.0.1:8099
```

## 5.1 Knowledge (optionnel)

TestKit peut lire la vue `tests` de Knowledge :

```bash
export MMI_KB_CLI=/chemin/vers/mmi-dev-knowledge/bin/mmi-kb
export MMI_KB_ROOT=/chemin/vers/mmi-dev-knowledge
# ou API Basic auth :
export MMI_KB_URL=https://kb.example.test
export MMI_KB_USER=...
export MMI_KB_PASSWORD=...
# ou snapshot JSON :
export MMI_KB_SNAPSHOT=/chemin/vers/view-tests.json
```

Sans source Knowledge, un manifeste qui ne déclare pas `knowledge` fonctionne
normalement. Un `knowledge.required: true` échoue si la vue ou une référence
manque.

## 6. Première vérification CLI

Depuis le répertoire TestKit :

```bash
php core/bin/mmi-test \
  --manifest=plugins/dolibarr/manifests/20.0-mmi.yml \
  --dolibarr-root=/home/siteadm/iprospective/public/dolibarr-test/20.0-mmi/htdocs \
  --task=RM0 \
  --report-dir=/tmp/testkit-reports
```

Ou avec un contrat d’environnement :

```bash
php core/bin/mmi-test \
  --manifest=plugins/dolibarr/manifests/20.0-mmi.yml \
  --env-contract=/chemin/environment.yml \
  --task=RM3595
```

Un code retour `0` signifie « aucun échec ». Les warnings n’échouent pas le run.

## 7. Vérifier l’installation

```bash
php core/tests/run.php
php core/bin/mmi-test --help
```

Puis :

- ouvrir la page de connexion ;
- lancer une suite courte ;
- vérifier `reports/<env>/latest.json` ;
- vérifier qu’aucun secret n’apparaît dans le rapport ou le log ;
- vérifier que le log est redacté après la fin du job.

## 8. CI / runner

Pour l’exécution CI, installer le runner GitLab sur un hôte dédié :

- tag `dolibarr-recette` ;
- exécuteur `shell` ;
- utilisateur non privilégié ;
- accès aux envs de recette et à leurs documents ;
- `XDEBUG_MODE=off` ou `php -d xdebug.mode=off` pour ne pas exposer les
  arguments des warnings.

Le job `integration` est manuel et reçoit `DOLIBARR_ROOT`, `TASK`,
`MANIFEST` et `RUN_ID`. Voir `docs/ci-cd.md`.

## 9. Mise à jour et rollback

1. sauvegarder la release courante ;
2. récupérer la version validée ;
3. mettre à jour `core/`, `plugins/`, `docs/` et les dépendances ;
4. rejouer `php core/tests/run.php` ;
5. rejouer un run de fumée ;
6. conserver la release précédente pour rollback.

Le répertoire `reports/` est **hors** du code : une mise à jour ne doit pas
l’écraser. Le rollback restaure le code, pas les rapports.

## 10. Checklist

- [ ] env Dolibarr marqué recette (`MMI_TEST_ENV`) ;
- [ ] base dédiée ou transaction annulée ;
- [ ] mails, sync et PSP neutralisés ;
- [ ] `documents` accessible au service et au runner ;
- [ ] `plugins/dolibarr/config/envs.php` renseigné ;
- [ ] `reports/` et `job_dir` inscriptibles ;
- [ ] TLS + authentification UI ;
- [ ] `php core/tests/run.php` OK ;
- [ ] run CLI de fumée OK ;
- [ ] logs/rapports redactés ;
- [ ] runner CI tagué et en ligne ;
- [ ] release précédente conservée.
