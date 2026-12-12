# Tests HTTP et CSRF

Les tests CLI ne peuvent pas vérifier une session web, un cookie, une page de
connexion ou un jeton CSRF. Depuis RM3857, les parcours HTTP s'écrivent en
**Hurl** : voir [hurl.md](hurl.md) (adaptateur, variables, mode hybride, scénarios
natifs Dolibarr). Le client cURL et `http_business` restent en PHP.

## Configuration

```bash
export MMI_TEST_HTTP_USER='<compte-de-recette>'
export MMI_TEST_HTTP_PASSWORD='<mot-de-passe>'
```

Le mot de passe ne doit jamais être mis dans un manifeste ou un rapport.

## Compte de recette

Après le déploiement d’un env Dolibarr :

```bash
MMI_TEST_HTTP_USER=testkit \
MMI_TEST_HTTP_PASSWORD="$(cat /chemin/secret)" \
php plugins/dolibarr/scripts/create-test-user.php /chemin/vers/htdocs
```

Le script crée le compte s’il n’existe pas, le passe admin/actif, lui donne tous
les droits des modules activés (un admin sans droit de module reçoit « Access
denied » sur certaines fiches) et met à jour
le mot de passe. Réserver ce compte à la recette.

En CI, le job manuel `recette-account` fait la même chose sur le runner
`dolibarr-recette`, avec les variables CI `MMI_TEST_HTTP_USER` /
`MMI_TEST_HTTP_PASSWORD` : le secret ne sort pas de la CI. Pipeline lancé avec
`RUN_RECETTE_ACCOUNT=1` et `DOLIBARR_ROOT` ; le job refuse un docroot hors
`dolibarr-test`.

## Workflow

Le manifeste v20 contient :

```yaml
- id: http_security
  type: hurl
  files: [plugins/dolibarr/hurl/security]
```

Scénarios `plugins/dolibarr/hurl/security/` (ex-workflow PHP `HttpSecurity`,
réécrit en Hurl par RM3857) :

1. `login-page.hurl` : page de connexion, champs et jeton CSRF ;
2. `login-invalid-token.hurl` : `POST` de connexion avec un token invalide, la
   session ne doit pas s’ouvrir ;
3. `login-valid-token.hurl` : nouvelle session, token relu, la page authentifiée
   est servie ;
4. `protected-page-anonymous.hurl` : sans session, une page métier renvoie le
   formulaire de connexion.

Le manifeste v20 contient aussi `http_business` :

```yaml
- id: http_business
  class: Mmi\TestKit\Workflows\HttpBusiness
```

Il crée une commande, une ligne, une facture depuis la commande et un paiement,
en passant par les formulaires HTML et leurs jetons CSRF. Il vérifie aussi
qu’une création avec un token invalide est refusée. Les objets sont marqués
`ZZ TESTKIT HTTP` et restent dans la base de recette.

`http_business` est placé **en premier** dans le manifeste : ses écritures HTTP
sont commitées par le serveur web, alors que les suites CLI travaillent dans une
transaction unique. Le lancer après une suite qui a déjà écrit ferait attendre
la requête HTTP sur les verrous jusqu’au timeout.

Sans `MMI_TEST_HTTP_USER` / `MMI_TEST_HTTP_PASSWORD`, le workflow ajoute un warning
explicite et ne prétend pas avoir testé le CSRF.

## Client cURL

`core/src/Http/Client.php` fournit :

- `get($path)` ;
- `postForm($path, $fields)` ;
- conservation des cookies ;
- suivi des redirections ;
- `token()` pour extraire un jeton de formulaire ;
- `isLoginPage()` et `isAuthenticated()`.

Il est indépendant de Dolibarr : il peut tester une autre application à condition
que le workflow adapte les champs du formulaire.

## Limites

- `http_security` couvre la connexion et le CSRF de connexion ; `hurl_order`
  (mode hybride PHP + Hurl) couvre la commande et nettoie ce qu'il crée.
- `http_business` couvre commande, facture et paiement ; il écrit dans la base
  de recette et ne fait pas de nettoyage automatique.
- Les tests HTTP ne remplacent pas les tests de données : ils vérifient la
  session et la surface web.

## Workflows à gestes (déprécié)

> **Déprécié (RM3857).** Le DSL de gestes n'évolue plus : écrire les nouveaux
> parcours en `.hurl` ([hurl.md](hurl.md), table de correspondance des gestes).
> Il sera retiré après une campagne de non-régression.

L'exemple ci-dessous, en Hurl :

```hurl
GET {{base_url}}/
HTTP 200
[Captures]
csrf: xpath "string(//input[@name='csrf']/@value)"

POST {{base_url}}/contact
[FormParams]
csrf: {{csrf}}
nom: ZZ Test
HTTP 200
[Asserts]
body contains "Merci"
```

Un workflow peut être décrit sans texte libre, avec des gestes exécutés par
`core/bin/mmi-gesture` :

```yaml
steps:
  - {gesture: get, path: '/', expect_status: 200}
  - {gesture: csrf_retrieve, field: csrf, as: csrf}
  - {gesture: post, path: '/contact', csrf: csrf, csrf_field: csrf,
     data: {nom: 'ZZ Test'}, expect_status: 200}
  - {gesture: expect_text, text: 'Merci'}
```

Gestes disponibles : `get`, `post`, `login`, `csrf_retrieve`, `expect_status`,
`expect_text`, `expect_redirect`. Les variables `{{nom}}` sont remplacées via
`--var nom=valeur` ; `--insecure` autorise un certificat de recette invalide.
Le geste `login` prend `username`/`password` via `--var`, sans les stocker dans le YAML.

Exemple :

```bash
php core/bin/mmi-gesture --workflow=workflow.yml \
  --base-url=https://recette.example.test --insecure
```

Le LLM ne sert qu’à écrire le YAML ; l’exécution est déterministe.
