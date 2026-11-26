# GÉNÉRÉ par mmi-coverage (RM3860) depuis la carte de societe/list.php — Dolibarr 23.0.4
# Ne pas éditer : régénérer. Compte : {"sort":8,"filter":14,"column":42,"mass_action":7,"button":3,"limit":10}
# Filtres non générés (date décomposée ou sans valeur) : search_category_customer_operator, search_category_supplier_list, search_category_supplier_operator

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
GET {{base_url}}/societe/list.php
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri s.nom asc — Nom du tiers
GET {{base_url}}/societe/list.php?sortfield=s.nom&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri s.nom desc — Nom du tiers
GET {{base_url}}/societe/list.php?sortfield=s.nom&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri s.name_alias asc — Nom alternatif
GET {{base_url}}/societe/list.php?sortfield=s.name_alias&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri s.name_alias desc — Nom alternatif
GET {{base_url}}/societe/list.php?sortfield=s.name_alias&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri s.barcode asc — Code-barres
GET {{base_url}}/societe/list.php?sortfield=s.barcode&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri s.barcode desc — Code-barres
GET {{base_url}}/societe/list.php?sortfield=s.barcode&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri s.code_client asc — Code client
GET {{base_url}}/societe/list.php?sortfield=s.code_client&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri s.code_client desc — Code client
GET {{base_url}}/societe/list.php?sortfield=s.code_client&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri s.zip asc — Code postal
GET {{base_url}}/societe/list.php?sortfield=s.zip&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri s.zip desc — Code postal
GET {{base_url}}/societe/list.php?sortfield=s.zip&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri typent.code asc — Type du tiers
GET {{base_url}}/societe/list.php?sortfield=typent.code&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri typent.code desc — Type du tiers
GET {{base_url}}/societe/list.php?sortfield=typent.code&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri s.phone asc — Téléphone
GET {{base_url}}/societe/list.php?sortfield=s.phone&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri s.phone desc — Téléphone
GET {{base_url}}/societe/list.php?sortfield=s.phone&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri s.status asc — État
GET {{base_url}}/societe/list.php?sortfield=s.status&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri s.status desc — État
GET {{base_url}}/societe/list.php?sortfield=s.status&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Filtre search_category_customer_list (multiselect) = 2
GET {{base_url}}/societe/list.php?search_category_customer_list%5B%5D=2
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "count(//select[@name='search_category_customer_list[]']/option[@selected and @value='2'])" >= 1
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)"

# … puis clic sur un tri : le filtre search_category_customer_list doit survivre
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "count(//select[@name='search_category_customer_list[]']/option[@selected and @value='2'])" >= 1
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_category_customer_list"

# Filtre search_sale (multiselect) = 1
GET {{base_url}}/societe/list.php?search_sale%5B%5D=1
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "count(//select[@name='search_sale[]']/option[@selected and @value='1'])" >= 1
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)"

# … puis clic sur un tri : le filtre search_sale doit survivre
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "count(//select[@name='search_sale[]']/option[@selected and @value='1'])" >= 1
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_sale"

# Filtre search_nom (text) = 1
GET {{base_url}}/societe/list.php?search_nom=1
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_nom'])[1]/@value)" == "1"
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)"

# … puis clic sur un tri : le filtre search_nom doit survivre
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_nom'])[1]/@value)" == "1"
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_nom"

# Filtre search_alias (text) = 1
GET {{base_url}}/societe/list.php?search_alias=1
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_alias'])[1]/@value)" == "1"
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)"

# … puis clic sur un tri : le filtre search_alias doit survivre
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_alias'])[1]/@value)" == "1"
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_alias"

# Filtre search_barcode (text) = 1
GET {{base_url}}/societe/list.php?search_barcode=1
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_barcode'])[1]/@value)" == "1"
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)"

# … puis clic sur un tri : le filtre search_barcode doit survivre
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_barcode'])[1]/@value)" == "1"
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_barcode"

# Filtre search_customer_code (text) = 1
GET {{base_url}}/societe/list.php?search_customer_code=1
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_customer_code'])[1]/@value)" == "1"
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)"

# … puis clic sur un tri : le filtre search_customer_code doit survivre
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_customer_code'])[1]/@value)" == "1"
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_customer_code"

# Filtre search_zip (text) = 1
GET {{base_url}}/societe/list.php?search_zip=1
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_zip'])[1]/@value)" == "1"
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)"

# … puis clic sur un tri : le filtre search_zip doit survivre
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_zip'])[1]/@value)" == "1"
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_zip"

# Filtre search_type_thirdparty (select) = 5
GET {{base_url}}/societe/list.php?search_type_thirdparty=5
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "count(//select[@name='search_type_thirdparty']/option[@selected and @value='5'])" >= 1
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)"

# … puis clic sur un tri : le filtre search_type_thirdparty doit survivre
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "count(//select[@name='search_type_thirdparty']/option[@selected and @value='5'])" >= 1
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_type_thirdparty"

# Filtre search_phone (text) = 1
GET {{base_url}}/societe/list.php?search_phone=1
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_phone'])[1]/@value)" == "1"
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)"

# … puis clic sur un tri : le filtre search_phone doit survivre
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_phone'])[1]/@value)" == "1"
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_phone"

# Filtre search_type (select) = 2,3
GET {{base_url}}/societe/list.php?search_type=2%2C3
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "count(//select[@name='search_type']/option[@selected and @value='2,3'])" >= 1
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
xpath "count(//select[@name='search_type']/option[@selected and @value='2,3'])" >= 1
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_type"

# Filtre search_status (select) = 1
GET {{base_url}}/societe/list.php?search_status=1
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "count(//select[@name='search_status']/option[@selected and @value='1'])" >= 1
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
xpath "count(//select[@name='search_status']/option[@selected and @value='1'])" >= 1
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_status"

# Bouton Vue liste
GET {{base_url}}/societe/list.php?mode=common
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Bouton Vue Kanban
GET {{base_url}}/societe/list.php?mode=kanban
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Bouton Nouveau tiers
GET {{base_url}}/societe/card.php?action=create
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

