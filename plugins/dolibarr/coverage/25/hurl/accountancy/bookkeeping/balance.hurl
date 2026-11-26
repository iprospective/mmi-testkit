# GÉNÉRÉ par mmi-coverage (RM3860) depuis la carte de accountancy/bookkeeping/balance.php — Dolibarr 25.0.0-beta
# Ne pas éditer : régénérer. Compte : {"sort":3,"filter":3,"column":0,"mass_action":0,"button":4,"limit":10}
# Filtres non générés (date décomposée ou sans valeur) : search_accountancy_code_start, search_accountancy_code_end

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
GET {{base_url}}/accountancy/bookkeeping/balance.php
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.numero_compte asc — Compte comptable
GET {{base_url}}/accountancy/bookkeeping/balance.php?sortfield=t.numero_compte&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.numero_compte desc — Compte comptable
GET {{base_url}}/accountancy/bookkeeping/balance.php?sortfield=t.numero_compte&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.debit asc — Débit
GET {{base_url}}/accountancy/bookkeeping/balance.php?sortfield=t.debit&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.debit desc — Débit
GET {{base_url}}/accountancy/bookkeeping/balance.php?sortfield=t.debit&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.credit asc — Crédit
GET {{base_url}}/accountancy/bookkeeping/balance.php?sortfield=t.credit&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.credit desc — Crédit
GET {{base_url}}/accountancy/bookkeeping/balance.php?sortfield=t.credit&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Filtre search_ledger_code (multiselect) = AC
GET {{base_url}}/accountancy/bookkeeping/balance.php?search_ledger_code%5B%5D=AC
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "count(//select[@name='search_ledger_code[]']/option[@selected and @value='AC'])" >= 1
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)"

# … puis clic sur un tri : le filtre search_ledger_code doit survivre
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "count(//select[@name='search_ledger_code[]']/option[@selected and @value='AC'])" >= 1
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_ledger_code"

# Bouton Balance - Affichage par compte comptable
GET {{base_url}}/accountancy/bookkeeping/balance.php
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Bouton Balance - Affichage par compte auxiliaire
GET {{base_url}}/accountancy/bookkeeping/balance.php?type=sub
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Bouton Exporter au format PDF
GET {{base_url}}/accountancy/bookkeeping/balance.php&token=a47ce2d6f72bcedadbf4a870fe4daad4c28d43de4ba6a5584fad42dcfecc055d
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Bouton Nouvelle écriture comptable
GET {{base_url}}/accountancy/bookkeeping/card.php?action=create
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

