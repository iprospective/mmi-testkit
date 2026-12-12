# Scénario de la version 7 seulement (RM3860, {app_major}) : session du setup requise.
GET {{base_url}}/home
HTTP 200
[Asserts]
body contains "logout.php"
