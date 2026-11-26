# GÉNÉRÉ par mmi-coverage (RM3860) depuis la carte de hrm/job_list.php — Dolibarr 25.0.0-beta
# Ne pas éditer : régénérer. Compte : {"sort":3,"filter":3,"column":8,"mass_action":1,"button":3,"limit":10}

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

# Page de base
GET {{base_url}}/hrm/job_list.php
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.label asc — Libellé
GET {{base_url}}/hrm/job_list.php?sortfield=t.label&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.label desc — Libellé
GET {{base_url}}/hrm/job_list.php?sortfield=t.label&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.description asc — Description
GET {{base_url}}/hrm/job_list.php?sortfield=t.description&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.description desc — Description
GET {{base_url}}/hrm/job_list.php?sortfield=t.description&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.deplacement asc — Voyages d'affaires
GET {{base_url}}/hrm/job_list.php?sortfield=t.deplacement&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.deplacement desc — Voyages d'affaires
GET {{base_url}}/hrm/job_list.php?sortfield=t.deplacement&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Filtre search_label (text) = 1
GET {{base_url}}/hrm/job_list.php?search_label=1
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_label'])[1]/@value)" == "1"
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)"

# … puis clic sur un tri : le filtre search_label doit survivre
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_label'])[1]/@value)" == "1"
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_label"

# Filtre search_description (text) = 1
GET {{base_url}}/hrm/job_list.php?search_description=1
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_description'])[1]/@value)" == "1"
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)"

# … puis clic sur un tri : le filtre search_description doit survivre
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_description'])[1]/@value)" == "1"
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_description"

# Filtre search_deplacement (select) = 1
GET {{base_url}}/hrm/job_list.php?search_deplacement=1
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "count(//select[@name='search_deplacement']/option[@selected and @value='1'])" >= 1
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)"

# … puis clic sur un tri : le filtre search_deplacement doit survivre
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "count(//select[@name='search_deplacement']/option[@selected and @value='1'])" >= 1
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_deplacement"

# Bouton Vue liste
GET {{base_url}}/hrm/job_list.php?mode=common
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Bouton Vue Kanban
GET {{base_url}}/hrm/job_list.php?mode=kanban
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Bouton Nouveau
GET {{base_url}}/hrm/job_card.php?action=create
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

