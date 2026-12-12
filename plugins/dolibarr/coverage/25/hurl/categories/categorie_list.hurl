# GÉNÉRÉ par mmi-coverage (RM3860) depuis la carte de categories/categorie_list.php — Dolibarr 25.0.0-beta
# Ne pas éditer : régénérer. Compte : {"sort":0,"filter":0,"column":0,"mass_action":0,"button":3,"limit":0}
# Se joue en suite `type: hurl` (plugins/dolibarr/manifests/coverage-lists.yml) : la session vient du
# `setup` plugins/dolibarr/hurl/session/login.hurl, ce scénario ne se connecte pas lui-même.

# Page de base
GET {{base_url}}/categories/categorie_list.php
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Bouton Vue liste
GET {{base_url}}/categories/categorie_list.php?mode=common&type=product
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Bouton Vue hiérarchique
GET {{base_url}}/categories/categorie_list.php?mode=hierarchy&type=product
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Bouton Nouveau tag/catégorie
GET {{base_url}}/categories/card.php?action=create&type=product
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

