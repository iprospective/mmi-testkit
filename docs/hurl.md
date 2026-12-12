# Scénarios Hurl

TestKit joue des scénarios [Hurl](https://hurl.dev) (fichiers `.hurl`) comme n'importe quelle suite : un manifeste les
déclare, leurs résultats entrent dans le rapport et comptent dans le verdict go/no-go (RM3857).

TestKit ne réimplémente pas Hurl. Pour la navigation HTTP (formulaires, jetons CSRF, cookies, redirections,
assertions sur le HTML ou le JSON), on écrit du `.hurl`. Les workflows PHP gardent ce que Hurl ne sait pas faire :
choisir des fixtures, vérifier la base, la logique métier fine (TVA, arrondis, stock).

## Installer Hurl

Hurl ≥ 6 (testé avec 8.1.0) doit être installé sur la machine qui lance `mmi-test`, y compris le runner CI
`dolibarr-recette`. Voir <https://hurl.dev/docs/installation.html>. Pour une installation sans droits root :

```bash
VERSION=8.1.0
curl -sL https://github.com/Orange-OpenSource/hurl/releases/download/$VERSION/hurl-$VERSION-x86_64-unknown-linux-gnu.tar.gz \
  | tar xz -C /tmp && install -m 755 /tmp/hurl-$VERSION-x86_64-unknown-linux-gnu/bin/hurl ~/.local/bin/
```

TestKit cherche `hurl` dans `MMI_TEST_HURL_BIN`, puis le `PATH`, puis `~/.local/bin`. Hurl introuvable : la suite
**échoue**, elle n'est jamais comptée verte.

## Déclarer une suite Hurl

```yaml
suites:
  - id: http_security
    type: hurl
    files: [plugins/dolibarr/hurl/security]      # fichiers ou dossiers, relatifs à la racine TestKit
```

| Clé | Rôle | Défaut |
|---|---|---|
| `files` | fichiers `.hurl` ou dossiers (parcourus récursivement, triés) | requis |
| `include` | ne garder que les fichiers qui correspondent à l'un de ces motifs `fnmatch` (`*/00*.hurl`) | tous |
| `exclude` | motifs `fnmatch` sur le chemin (`*/api/*/10_*.hurl`) | aucun |
| `setup` | scénario joué d'abord (connexion) : son cookie de session est repris par les autres | aucun |
| `variables` | variables Hurl en plus de celles de TestKit | aucune |
| `credentials` | le compte de recette est requis | `true` |
| `optional` | « aucun scénario trouvé » = avertissement au lieu d'un échec | `false` |
| `jobs` | scénarios en parallèle (garder 1 pour des scénarios qui écrivent) | `1` |
| `location` | suivre les redirections | `false` |
| `insecure` | accepter un certificat de recette invalide | `false` |
| `max_time` / `timeout` | délai par requête / pour toute la suite, en secondes | aucun |
| `resolve` | `hôte:port:adresse`, pour viser un vhost sans DNS | aucun |

Un fichier `.hurl` = **un contrôle** du rapport, nommé par son chemin (`security/login-page.hurl`). En échec, le
contrôle porte le message de Hurl (ligne, valeur attendue, valeur reçue). Le bloc `meta.hurl` de la suite donne la
version de Hurl, l'URL visée, le nombre de fichiers et de requêtes, la durée et le code de sortie.

### Variables fournies

| Variable | Valeur |
|---|---|
| `base_url` | URL de l'env testé, sans `/` final |
| `host` | la même sans le schéma (`recette.example/dolibarr`) |
| `user` | `MMI_TEST_HTTP_USER` |
| `password` | `MMI_TEST_HTTP_PASSWORD`, passé en **secret** |

Le mot de passe ne passe jamais sur la ligne de commande (visible dans `ps`) : il est transmis par l'environnement du
processus (`HURL_SECRET_password`), et Hurl le masque dans ses sorties et ses rapports. Les corps de réponse que Hurl
écrit pour son rapport JSON sont supprimés dès le rapport lu.

Dans `files`, `exclude`, `setup` et les valeurs de `variables`, on peut écrire `{testkit}`, `{docroot}` (racine web
de l'application testée), `{base_url}`, `{host}`, `{user}`, `{app_version}` (version de l'application testée, ex.
`25.0.0-beta`) et `{app_major}` (sa version majeure, `25`). `{app_major}` sert à jouer des scénarios propres à une
version : `files: [plugins/dolibarr/coverage/{app_major}/hurl]` (RM3860). Version sans dossier : avec `optional: true`,
un avertissement, jamais un faux vert.

### Quelle URL ?

L'URL visée est celle de l'env **testé**, résolue dans cet ordre : `--env-url`, puis `env.url` du contrat d'env
(`--env-contract`), puis `env.url` du manifeste. Un manifeste sert plusieurs recettes de la même version : sans
`--env-url`, une recette B serait testée à l'adresse de la recette A écrite dans le manifeste.

En dernier recours, l'URL que l'instance testée déclare elle-même (`$dolibarr_main_url_root` de son `conf.php`) :
un manifeste partagé entre recettes, comme `coverage-lists.yml`, n'écrit pas d'URL (RM3860).

### Compte de recette

Sans `MMI_TEST_HTTP_USER` / `MMI_TEST_HTTP_PASSWORD`, une suite qui en a besoin est **ignorée avec un
avertissement** : elle n'est pas comptée verte. `credentials: false` pour des scénarios publics. Création du compte :
voir [tests HTTP](http-tests.md#compte-de-recette).

## Scénarios Dolibarr livrés

`plugins/dolibarr/hurl/` :

| Fichier | Contrôle |
|---|---|
| `session/login.hurl` | connexion du compte de recette (sert de `setup`) |
| `security/login-page.hurl` | page de connexion, champs et jeton CSRF |
| `security/login-invalid-token.hurl` | jeton CSRF invalide : la session ne s'ouvre pas |
| `security/login-valid-token.hurl` | jeton relu : la session s'ouvre, la page authentifiée est servie |
| `security/protected-page-anonymous.hurl` | sans session, une page métier renvoie le formulaire de connexion |
| `business/order-create.hurl` | commande : création, ligne libre, validation (mode hybride) |
| `business/order-delete.hurl` | suppression de cette commande par l'interface (mode hybride) |

| `societe/10_list.hurl` | liste des tiers : tris, filtres, filtre puis tri, formulaire, pagination, boutons (RM3860) |
| `societe/25_list_v25.hurl` | liste des tiers, éléments propres à la v25 (bouton Statistiques) |

`http_security` (ex-workflow PHP `HttpSecurity`) est la suite `security/` ; `hurl_order` est le mode hybride.

## Carte de couverture : scénarios générés par version

`plugins/dolibarr/manifests/coverage-lists.yml` (RM3860) joue, sur la version testée :

- `societe_list` — workflow hybride `SocieteList` : jeu de données `ZZTK` posé par PHP, `societe/10_list.hurl`
  (et `25_list_v25.hurl` à partir de la 25), jeu retiré même en cas d'échec ;
- `coverage_lists` — les scénarios **générés** depuis la carte de couverture de chaque page de liste,
  `plugins/dolibarr/coverage/{app_major}/hurl/`, en 4 tâches parallèles, après `setup: session/login.hurl`.

Un scénario généré ne se connecte pas lui-même : la session vient du `setup` de la suite, et chaque requête vérifie
que la page servie n'est pas le formulaire de connexion. Génération, régénération et ce qu'ils contrôlent :
[`plugins/dolibarr/coverage/README.md`](../plugins/dolibarr/coverage/README.md).

## Mode hybride : PHP + Hurl

Un workflow PHP construit une `HurlSuite` et l'appelle avec ses propres variables :

```php
$suite = new \Mmi\TestKit\Hurl\HurlSuite($this->ctx, $this->test, array(
	'files' => array('plugins/dolibarr/hurl/business/order-create.hurl'),
	'setup' => 'plugins/dolibarr/hurl/session/login.hurl',
));
$suite->run(array('socid' => $socid, 'ref_client' => $ref));   // un contrôle par fichier, dans le même TestCase
```

`plugins/dolibarr/workflows/HurlOrder.php` en est l'exemple complet :

1. **PHP** choisit un tiers client actif, une référence unique, la date du jour ;
2. **Hurl** crée la commande, ajoute une ligne, la valide (`order-create.hurl`) ;
3. **PHP** vérifie en base : commande validée, sur le bon tiers, une ligne, totaux ;
4. **Hurl** supprime la commande par l'interface (`order-delete.hurl`) ;
5. **PHP** vérifie qu'il n'en reste rien.

Les écritures du serveur web sont commitées par une autre connexion que la transaction du Runner : on les lit par
`Mmi\TestKit\Fixtures\CommittedDb` (connexion à part, en autocommit), et on place ces suites **avant** les suites CLI
du manifeste.

## Scénarios natifs de Dolibarr

Dolibarr livre des scénarios Hurl dans `test/hurl/` depuis la v23 (`api/`, `gui/`, `public/`). Le manifeste
`plugins/dolibarr/manifests/hurl-native.yml` les rejoue sur un env TestKit :

```bash
php core/bin/mmi-test --manifest=plugins/dolibarr/manifests/hurl-native.yml \
  --dolibarr-root=<htdocs> --env=<env> --env-url=<url> --task=RM<id>
```

- `dolibarr_hurl_public` : scénarios `00*` (sans authentification) de `api/`, `gui/` et `public/` ;
- `dolibarr_hurl_gui` : scénarios `gui/**/10*`, après la connexion native `gui/save_login_cookie.hurl`.

C'est la sélection du `test/hurl/run.sh` de Dolibarr : un fichier sans préfixe numérique, ou en `20_`, n'est joué
par aucun des deux. Les scénarios API qui demandent une clé (`api/**/10*`) ne sont pas joués : TestKit ne pose pas de
clé API sur un env.
Les scénarios natifs écrivent `http://{{hostnport}}/…` ; `hostnport` reçoit `host`, et `location: true` suit la
redirection vers https. Sur une version sans `test/hurl/` (≤ 22), les deux suites sont **ignorées avec un
avertissement** (`optional: true`).

Les scénarios natifs vérifient des **libellés anglais**. Sur une recette en français, donner l'anglais au seul
compte de recette (pas à l'instance) : `MMI_TEST_HTTP_LANG=en_US` à la création du compte
(`create-test-user.php`). Les pages anonymes (`gui/00_HOME`, `public/payment`) suivent la langue de l'instance :
leur écart de langue reste attendu.

⚠ Le README de Dolibarr le dit : certains scénarios **écrivent et suppriment**. Uniquement sur une recette.

### Lire les écarts

Un échec d'un scénario natif est un **écart** entre notre env et un Dolibarr standard, à qualifier :

- **défaut de l'env** (module MMI qui casse une page, configuration) → ticket sur le projet concerné ;
- **dépendance du scénario** à une configuration absente (langue, module désactivé, constante, données) → noter,
  ignorer. Constatés sur des Dolibarr 23 à 25 standard : `MAIN_SHOW_LOGO` (`admin/10_mails_templates`),
  `PROJECT_ENABLE_SUB_PROJECT` (`projet/10_projet_element`), `PROJECT_USE_OPPORTUNITIES`
  (`eventorganization/10_eventorganization`) ;
- **défaut de Dolibarr lui-même** → remonter en amont. Exemple : `api/login/00_login_GET` attend « Access denied »,
  alors que depuis la v24 l'API de login est désactivée par défaut (`API_ENABLE_LOGIN_API`) et répond un autre
  message.

`mmi-test --diagnose` donne, pour chaque échec, le premier commit en échec et le dernier en succès.

## Workflows à gestes (déprécié)

Le DSL de gestes (`GestureRunner`, `core/bin/mmi-gesture`) réimplémentait Hurl en moins complet. Il n'évolue plus
(décision du 26/11) et sera retiré après une campagne de non-régression : écrire les nouveaux parcours en `.hurl`.
Correspondance :

| Geste | Hurl |
|---|---|
| `get` + `expect_status` | `GET {{base_url}}/chemin` puis `HTTP 200` |
| `csrf_retrieve` | `[Captures]` `token: xpath "string(//input[@name='token']/@value)"` |
| `post` (+ `csrf`) | `POST …` + `[FormParams]` avec `token: {{token}}` |
| `login` | `setup: plugins/dolibarr/hurl/session/login.hurl` |
| `expect_text` | `[Asserts]` `body contains "…"` |
| `expect_redirect` | `HTTP 302` + `[Asserts]` `header "Location" contains "…"` |
