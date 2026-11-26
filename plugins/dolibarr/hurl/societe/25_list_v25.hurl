# Liste des tiers — éléments propres à la v25 (RM3860). La carte v24 → v25 les fait apparaître :
# le bouton « Statistiques » (societe/stats/geo.php) n'existe pas avant la 25.
#
# Lancer : comme 10_list.hurl, sur un env 25+ uniquement.

# ─── Connexion ────────────────────────────────────────────────────────────────────────────────
GET {{base_url}}/index.php
HTTP 200
[Captures]
token: xpath "string(//input[@name='token']/@value)"

POST {{base_url}}/index.php
[FormParams]
token: {{token}}
actionlogin: login
loginfunction: loginfunction
username: {{user}}
password: {{password}}
HTTP *

GET {{base_url}}/societe/list.php?search_nom=ZZTK
HTTP 200
[Asserts]
xpath "count(//a[contains(@href,'societe/stats/geo.php')])" >= 1

GET {{base_url}}/societe/stats/geo.php?mode=thirdpartybycountry
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')])" == 0
