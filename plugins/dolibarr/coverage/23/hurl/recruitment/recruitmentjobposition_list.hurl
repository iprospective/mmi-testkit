# GÉNÉRÉ par mmi-coverage (RM3860) depuis la carte de recruitment/recruitmentjobposition_list.php — Dolibarr 23.0.4
# Ne pas éditer : régénérer. Compte : {"sort":0,"filter":0,"column":0,"mass_action":0,"button":0,"limit":0}
# Se joue en suite `type: hurl` (plugins/dolibarr/manifests/coverage-lists.yml) : la session vient du
# `setup` plugins/dolibarr/hurl/session/login.hurl, ce scénario ne se connecte pas lui-même.

# Page de base
GET {{base_url}}/recruitment/recruitmentjobposition_list.php
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

