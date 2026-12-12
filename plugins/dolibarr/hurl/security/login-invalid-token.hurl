# Connexion avec un jeton CSRF invalide : la session ne doit PAS s'ouvrir, même avec le bon mot de passe
# (RM3857, ex-HttpSecurity étape 3).

# Ouvre la session PHP (cookie) avant de poster, comme un navigateur.
GET {{base_url}}/index.php
HTTP 200

POST {{base_url}}/index.php
[FormParams]
token: invalid-csrf-token
actionlogin: login
loginfunction: loginfunction
username: {{user}}
password: {{password}}
tz: 0
HTTP *

GET {{base_url}}/index.php?mainmenu=home
HTTP 200
[Asserts]
body not contains "logout.php"
xpath "count(//input[@name='password'])" == 1
