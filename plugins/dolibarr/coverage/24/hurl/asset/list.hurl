# GÉNÉRÉ par mmi-coverage (RM3860) depuis la carte de asset/list.php — Dolibarr 24.0.4
# Ne pas éditer : régénérer. Compte : {"sort":12,"filter":14,"column":25,"mass_action":1,"button":1,"limit":10}
# Filtres non générés (date décomposée ou sans valeur) : search_fk_asset_model, search_date_acquisition_dtstart, search_date_acquisition_dtend, search_reversal_date_dtstart, search_reversal_date_dtend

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
GET {{base_url}}/asset/list.php
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.ref asc — Réf.
GET {{base_url}}/asset/list.php?sortfield=t.ref&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.ref desc — Réf.
GET {{base_url}}/asset/list.php?sortfield=t.ref&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.label asc — Libellé
GET {{base_url}}/asset/list.php?sortfield=t.label&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.label desc — Libellé
GET {{base_url}}/asset/list.php?sortfield=t.label&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.fk_asset_model asc — Modèle d'immobilisation
GET {{base_url}}/asset/list.php?sortfield=t.fk_asset_model&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.fk_asset_model desc — Modèle d'immobilisation
GET {{base_url}}/asset/list.php?sortfield=t.fk_asset_model&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.acquisition_type asc — Type d'acquisition
GET {{base_url}}/asset/list.php?sortfield=t.acquisition_type&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.acquisition_type desc — Type d'acquisition
GET {{base_url}}/asset/list.php?sortfield=t.acquisition_type&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.asset_type asc — Type d'immobilisation
GET {{base_url}}/asset/list.php?sortfield=t.asset_type&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.asset_type desc — Type d'immobilisation
GET {{base_url}}/asset/list.php?sortfield=t.asset_type&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.not_depreciated asc — Non amortissable
GET {{base_url}}/asset/list.php?sortfield=t.not_depreciated&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.not_depreciated desc — Non amortissable
GET {{base_url}}/asset/list.php?sortfield=t.not_depreciated&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.date_acquisition asc — Date d'acquisition
GET {{base_url}}/asset/list.php?sortfield=t.date_acquisition&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.date_acquisition desc — Date d'acquisition
GET {{base_url}}/asset/list.php?sortfield=t.date_acquisition&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.acquisition_value_ht asc — Montant de l'acquisition (hors taxes)
GET {{base_url}}/asset/list.php?sortfield=t.acquisition_value_ht&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.acquisition_value_ht desc — Montant de l'acquisition (hors taxes)
GET {{base_url}}/asset/list.php?sortfield=t.acquisition_value_ht&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.recovered_vat asc — TVA récupérée
GET {{base_url}}/asset/list.php?sortfield=t.recovered_vat&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.recovered_vat desc — TVA récupérée
GET {{base_url}}/asset/list.php?sortfield=t.recovered_vat&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.reversal_date asc — Date d'annulation
GET {{base_url}}/asset/list.php?sortfield=t.reversal_date&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.reversal_date desc — Date d'annulation
GET {{base_url}}/asset/list.php?sortfield=t.reversal_date&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.reversal_amount_ht asc — Montant de l'annulation (hors taxes)
GET {{base_url}}/asset/list.php?sortfield=t.reversal_amount_ht&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.reversal_amount_ht desc — Montant de l'annulation (hors taxes)
GET {{base_url}}/asset/list.php?sortfield=t.reversal_amount_ht&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.status asc — État
GET {{base_url}}/asset/list.php?sortfield=t.status&sortorder=asc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Tri t.status desc — État
GET {{base_url}}/asset/list.php?sortfield=t.status&sortorder=desc
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

# Filtre search_ref (text) = 1
GET {{base_url}}/asset/list.php?search_ref=1
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_ref'])[1]/@value)" == "1"
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)"

# … puis clic sur un tri : le filtre search_ref doit survivre
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_ref'])[1]/@value)" == "1"
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_ref"

# Filtre search_label (text) = 1
GET {{base_url}}/asset/list.php?search_label=1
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

# Filtre search_acquisition_type (select) = 1
GET {{base_url}}/asset/list.php?search_acquisition_type=1
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "count(//select[@name='search_acquisition_type']/option[@selected and @value='1'])" >= 1
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)"

# … puis clic sur un tri : le filtre search_acquisition_type doit survivre
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "count(//select[@name='search_acquisition_type']/option[@selected and @value='1'])" >= 1
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_acquisition_type"

# Filtre search_asset_type (select) = 1
GET {{base_url}}/asset/list.php?search_asset_type=1
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "count(//select[@name='search_asset_type']/option[@selected and @value='1'])" >= 1
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)"

# … puis clic sur un tri : le filtre search_asset_type doit survivre
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "count(//select[@name='search_asset_type']/option[@selected and @value='1'])" >= 1
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_asset_type"

# Filtre search_not_depreciated (text) = 1
GET {{base_url}}/asset/list.php?search_not_depreciated=1
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_not_depreciated'])[1]/@value)" == "1"
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)"

# … puis clic sur un tri : le filtre search_not_depreciated doit survivre
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_not_depreciated'])[1]/@value)" == "1"
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_not_depreciated"

# Filtre search_acquisition_value_ht (text) = 1
GET {{base_url}}/asset/list.php?search_acquisition_value_ht=1
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_acquisition_value_ht'])[1]/@value)" == "1"
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)"

# … puis clic sur un tri : le filtre search_acquisition_value_ht doit survivre
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_acquisition_value_ht'])[1]/@value)" == "1"
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_acquisition_value_ht"

# Filtre search_recovered_vat (text) = 1
GET {{base_url}}/asset/list.php?search_recovered_vat=1
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_recovered_vat'])[1]/@value)" == "1"
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)"

# … puis clic sur un tri : le filtre search_recovered_vat doit survivre
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_recovered_vat'])[1]/@value)" == "1"
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_recovered_vat"

# Filtre search_reversal_amount_ht (text) = 1
GET {{base_url}}/asset/list.php?search_reversal_amount_ht=1
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_reversal_amount_ht'])[1]/@value)" == "1"
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)"

# … puis clic sur un tri : le filtre search_reversal_amount_ht doit survivre
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0
xpath "string((//input[@name='search_reversal_amount_ht'])[1]/@value)" == "1"
xpath "string((//th//a[contains(@href,'sortfield=')])[1]/@href)" contains "search_reversal_amount_ht"

# Filtre search_status (select) = 1
GET {{base_url}}/asset/list.php?search_status=1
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

# Bouton Nouveau
GET {{base_url}}/asset/card.php?action=create
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not contains "DB_ERROR"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
xpath "count(//input[@name='actionlogin'])" == 0

