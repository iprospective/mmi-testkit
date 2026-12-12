# Connexion avec le jeton CSRF relu sur la page : la session s'ouvre et la page authentifiée est servie
# (RM3857, ex-HttpSecurity étapes 4-5).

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
[Asserts]
# connexion refusée : Hurl affiche ici le message de Dolibarr (« Bad value for login or password », compte désactivé…)
xpath "normalize-space(string(//div[contains(concat(' ',normalize-space(@class),' '),' error ')]))" == ""

GET {{base_url}}/index.php?mainmenu=home
HTTP 200
[Asserts]
body contains "logout.php"
xpath "count(//input[@name='password'])" == 0
