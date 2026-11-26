# GÉNÉRÉ par mmi-coverage (RM3860) depuis la carte de contrat/services_list.php — Dolibarr 25.0.0-beta
# Ne pas éditer : régénérer. Compte : {"sort":10,"filter":8,"column":16,"mass_action":0,"button":0,"limit":10}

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
GET {{base_url}}/contrat/services_list.php
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri c.ref asc — Contrat
GET {{base_url}}/contrat/services_list.php?sortfield=c.ref&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri c.ref desc — Contrat
GET {{base_url}}/contrat/services_list.php?sortfield=c.ref&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri c.fk_contract_type asc — Type de contrat
GET {{base_url}}/contrat/services_list.php?sortfield=c.fk_contract_type&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri c.fk_contract_type desc — Type de contrat
GET {{base_url}}/contrat/services_list.php?sortfield=c.fk_contract_type&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri p.description asc — Service
GET {{base_url}}/contrat/services_list.php?sortfield=p.description&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri p.description desc — Service
GET {{base_url}}/contrat/services_list.php?sortfield=p.description&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri cd.qty asc — Qté
GET {{base_url}}/contrat/services_list.php?sortfield=cd.qty&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri cd.qty desc — Qté
GET {{base_url}}/contrat/services_list.php?sortfield=cd.qty&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri s.nom asc — Tiers
GET {{base_url}}/contrat/services_list.php?sortfield=s.nom&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri s.nom desc — Tiers
GET {{base_url}}/contrat/services_list.php?sortfield=s.nom&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri cd.date_ouverture_prevue asc — Date début prévue
GET {{base_url}}/contrat/services_list.php?sortfield=cd.date_ouverture_prevue&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri cd.date_ouverture_prevue desc — Date début prévue
GET {{base_url}}/contrat/services_list.php?sortfield=cd.date_ouverture_prevue&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri cd.date_ouverture asc — Date début
GET {{base_url}}/contrat/services_list.php?sortfield=cd.date_ouverture&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri cd.date_ouverture desc — Date début
GET {{base_url}}/contrat/services_list.php?sortfield=cd.date_ouverture&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri cd.date_fin_validite asc — Date fin prévue
GET {{base_url}}/contrat/services_list.php?sortfield=cd.date_fin_validite&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri cd.date_fin_validite desc — Date fin prévue
GET {{base_url}}/contrat/services_list.php?sortfield=cd.date_fin_validite&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri cd.date_cloture asc — Date effective fin
GET {{base_url}}/contrat/services_list.php?sortfield=cd.date_cloture&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri cd.date_cloture desc — Date effective fin
GET {{base_url}}/contrat/services_list.php?sortfield=cd.date_cloture&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri cd.statut,c.statut asc — État
GET {{base_url}}/contrat/services_list.php?sortfield=cd.statut%2Cc.statut&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri cd.statut,c.statut desc — État
GET {{base_url}}/contrat/services_list.php?sortfield=cd.statut%2Cc.statut&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Filtre search_product_category (select) = 5
GET {{base_url}}/contrat/services_list.php?search_product_category=5
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "count(//select[@name='search_product_category']/option[@selected and @value='5'])" >= 1
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)"

# … puis clic sur un tri : le filtre search_product_category doit survivre
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "count(//select[@name='search_product_category']/option[@selected and @value='5'])" >= 1
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_product_category"

# Filtre search_option (checkbox) = late
GET {{base_url}}/contrat/services_list.php?search_option=late
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "count(//input[@name='search_option'][@checked])" >= 1
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)"

# … puis clic sur un tri : le filtre search_option doit survivre
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "count(//input[@name='search_option'][@checked])" >= 1
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_option"

# Filtre search_contract (text) = 1
GET {{base_url}}/contrat/services_list.php?search_contract=1
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_contract'])[1]/@value)" == "1"
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)"

# … puis clic sur un tri : le filtre search_contract doit survivre
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_contract'])[1]/@value)" == "1"
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_contract"

# Filtre search_type (select) = 1
GET {{base_url}}/contrat/services_list.php?search_type=1
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "count(//select[@name='search_type']/option[@selected and @value='1'])" >= 1
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)"

# … puis clic sur un tri : le filtre search_type doit survivre
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "count(//select[@name='search_type']/option[@selected and @value='1'])" >= 1
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_type"

# Filtre search_service (text) = 1
GET {{base_url}}/contrat/services_list.php?search_service=1
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_service'])[1]/@value)" == "1"
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)"

# … puis clic sur un tri : le filtre search_service doit survivre
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_service'])[1]/@value)" == "1"
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_service"

# Filtre search_qty (text) = 1
GET {{base_url}}/contrat/services_list.php?search_qty=1
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_qty'])[1]/@value)" == "1"
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)"

# … puis clic sur un tri : le filtre search_qty doit survivre
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_qty'])[1]/@value)" == "1"
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_qty"

# Filtre search_name (text) = 1
GET {{base_url}}/contrat/services_list.php?search_name=1
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_name'])[1]/@value)" == "1"
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)"

# … puis clic sur un tri : le filtre search_name doit survivre
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_name'])[1]/@value)" == "1"
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_name"

# Filtre search_status (select) = 4
GET {{base_url}}/contrat/services_list.php?search_status=4
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "count(//select[@name='search_status']/option[@selected and @value='4'])" >= 1
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)"

# … puis clic sur un tri : le filtre search_status doit survivre
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "count(//select[@name='search_status']/option[@selected and @value='4'])" >= 1
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_status"

