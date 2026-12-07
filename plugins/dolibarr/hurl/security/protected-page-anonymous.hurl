# Sans session, une page métier renvoie le formulaire de connexion, jamais ses données (RM3857).
# Pas de compte requis : le scénario ne se connecte pas.

GET {{base_url}}/commande/list.php
HTTP 200
[Asserts]
xpath "count(//input[@name='password'])" == 1
body not contains "logout.php"
