# Connexion du compte de recette (RM3857) — remplace le geste `login` du GestureRunner.
# Sert de `setup` aux suites authentifiées : le cookie de session qu'il pose est repris par leurs scénarios.
# Variables : base_url, user ; secret : password.

GET {{base_url}}/index.php
HTTP 200
[Captures]
token: xpath "string(//input[@name='token']/@value)"
[Asserts]
xpath "string(//input[@name='token']/@value)" matches /^.{16,}$/

POST {{base_url}}/index.php
[FormParams]
token: {{token}}
actionlogin: login
loginfunction: loginfunction
username: {{user}}
password: {{password}}
tz: 0
HTTP *

# La session est ouverte : la page d'accueil n'est plus le formulaire de connexion.
GET {{base_url}}/index.php?mainmenu=home
HTTP 200
[Asserts]
body contains "logout.php"
xpath "count(//input[@name='password'])" == 0
