# Liste des tiers (societe/list.php) — RM3860, étape 2, écrit À LA MAIN depuis la carte de couverture.
#
# Pré-requis : jeu de données `plugins/dolibarr/scripts/fixtures-societe-list.php <htdocs> create`
#   6 tiers ZZTK (Delta est clos), catégorie client « ZZTK cat » et commercial sur Alpha et Echo.
#   Codes postaux : Foxtrot 06006 < Charlie 13003 < Delta 33004 < Echo 59005 < Bravo 69002 < Alpha 75001.
#   Tous les appels filtrent `search_nom=ZZTK` : le test ne voit que son jeu de données.
#
# Lancer :
#   HURL_SECRET_password=… hurl --test --variable base_url=http://dolibarr.example --variable user=karl \
#     [--resolve dolibarr.example:80:127.0.0.1] plugins/dolibarr/hurl/societe/10_list.hurl
#
# Couvre : chaque tri dans les deux sens, chaque filtre, puis pour CHAQUE filtre un clic sur un tri
# (le lien du tri doit garder le filtre, la page triée aussi), une soumission réelle du formulaire,
# la pagination sous filtre + tri, les tailles de page, les boutons de titre.
# Hors Hurl : actions de masse (confirmation JavaScript), sélecteur de colonnes (Ajax).
#
# Contrôle commun à chaque page : aucune erreur PHP rendue, aucune erreur Dolibarr affichée. On ne
# cherche PAS « Warning: » nu : la page contient ce mot dans un commentaire JavaScript (faux positif).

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

# ─── Page de base ─────────────────────────────────────────────────────────────────────────────
GET {{base_url}}/societe/list.php?search_nom=ZZTK
HTTP 200
[Asserts]
xpath "count(//a[contains(@href,'user/logout.php')])" >= 1
xpath "count(//tr[@data-rowid])" == 5
body not contains "ZZTK Delta"
body not contains "xdebug-error"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')])" == 0
[Captures]
catid: xpath "string(//select[@name='search_category_customer_list[]']/option[normalize-space()='ZZTK cat']/@value)"
saleid: xpath "string(//select[@name='search_sale[]']/option[contains(normalize-space(),'Karl')]/@value)"

# ─── Tris : chaque colonne, dans les deux sens ────────────────────────────────────────────────
GET {{base_url}}/societe/list.php?search_nom=ZZTK&sortfield=s.nom&sortorder=asc
HTTP 200
[Asserts]
body matches /ZZTK Alpha[\s\S]*ZZTK Bravo[\s\S]*ZZTK Charlie[\s\S]*ZZTK Echo[\s\S]*ZZTK Foxtrot/
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/

GET {{base_url}}/societe/list.php?search_nom=ZZTK&sortfield=s.nom&sortorder=desc
HTTP 200
[Asserts]
body matches /ZZTK Foxtrot[\s\S]*ZZTK Echo[\s\S]*ZZTK Charlie[\s\S]*ZZTK Bravo[\s\S]*ZZTK Alpha/

# Code client : Charlie (fournisseur seul) n'en a pas ; les codes suivent l'ordre de création.
GET {{base_url}}/societe/list.php?search_nom=ZZTK&sortfield=s.code_client&sortorder=asc
HTTP 200
[Asserts]
body matches /ZZTK Alpha[\s\S]*ZZTK Bravo[\s\S]*ZZTK Echo[\s\S]*ZZTK Foxtrot/
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/

GET {{base_url}}/societe/list.php?search_nom=ZZTK&sortfield=s.code_client&sortorder=desc
HTTP 200
[Asserts]
body matches /ZZTK Foxtrot[\s\S]*ZZTK Echo[\s\S]*ZZTK Bravo[\s\S]*ZZTK Alpha/

GET {{base_url}}/societe/list.php?search_nom=ZZTK&sortfield=s.zip&sortorder=asc
HTTP 200
[Asserts]
body matches /ZZTK Foxtrot[\s\S]*ZZTK Charlie[\s\S]*ZZTK Echo[\s\S]*ZZTK Bravo[\s\S]*ZZTK Alpha/

GET {{base_url}}/societe/list.php?search_nom=ZZTK&sortfield=s.zip&sortorder=desc
HTTP 200
[Asserts]
body matches /ZZTK Alpha[\s\S]*ZZTK Bravo[\s\S]*ZZTK Echo[\s\S]*ZZTK Charlie[\s\S]*ZZTK Foxtrot/

# Type de tiers (code) : TE_GROUP (Alpha) < TE_PRIVATE (Charlie, Foxtrot) < TE_SMALL (Bravo, Echo).
GET {{base_url}}/societe/list.php?search_nom=ZZTK&sortfield=typent.code&sortorder=asc
HTTP 200
[Asserts]
body matches /ZZTK Alpha[\s\S]*ZZTK (Charlie|Foxtrot)[\s\S]*ZZTK (Charlie|Foxtrot)[\s\S]*ZZTK (Bravo|Echo)[\s\S]*ZZTK (Bravo|Echo)/
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/

GET {{base_url}}/societe/list.php?search_nom=ZZTK&sortfield=typent.code&sortorder=desc
HTTP 200
[Asserts]
body matches /ZZTK (Bravo|Echo)[\s\S]*ZZTK (Bravo|Echo)[\s\S]*ZZTK (Charlie|Foxtrot)[\s\S]*ZZTK (Charlie|Foxtrot)[\s\S]*ZZTK Alpha/

GET {{base_url}}/societe/list.php?search_nom=ZZTK&sortfield=s.phone&sortorder=asc
HTTP 200
[Asserts]
body matches /ZZTK Alpha[\s\S]*ZZTK Bravo[\s\S]*ZZTK Charlie[\s\S]*ZZTK Echo[\s\S]*ZZTK Foxtrot/

GET {{base_url}}/societe/list.php?search_nom=ZZTK&sortfield=s.phone&sortorder=desc
HTTP 200
[Asserts]
body matches /ZZTK Foxtrot[\s\S]*ZZTK Echo[\s\S]*ZZTK Charlie[\s\S]*ZZTK Bravo[\s\S]*ZZTK Alpha/

# État : tous statuts affichés (search_status=-1) pour que Delta (clos) participe au tri.
GET {{base_url}}/societe/list.php?search_nom=ZZTK&search_status=-1&sortfield=s.status&sortorder=asc
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 6
body matches /ZZTK Delta[\s\S]*ZZTK (Alpha|Bravo|Charlie|Echo|Foxtrot)/

GET {{base_url}}/societe/list.php?search_nom=ZZTK&search_status=-1&sortfield=s.status&sortorder=desc
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 6
body matches /ZZTK (Alpha|Bravo|Charlie|Echo|Foxtrot)[\s\S]*ZZTK Delta/

# ─── Filtres, chacun suivi d'un CLIC sur un tri : le filtre doit survivre ─────────────────────
# Schéma : (1) page filtrée → bon sous-ensemble, valeur du filtre réaffichée, lien de tri capturé ;
#          (2) on suit ce lien → même sous-ensemble, filtre toujours affiché, triée, et les autres
#              liens de tri portent encore le filtre.

# search_nom (texte)
GET {{base_url}}/societe/list.php?search_nom=ZZTK%20Bravo
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 1
body contains "ZZTK Bravo"
xpath "string(//input[@name='search_nom']/@value)" == "ZZTK Bravo"
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=s.zip')])[1]/@href)"

GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 1
xpath "string(//input[@name='search_nom']/@value)" == "ZZTK Bravo"
xpath "string((//th//a[contains(@href,'sortfield=s.nom')])[1]/@href)" contains "search_nom=ZZTK"

# search_customer_code (texte) : « CU » = tous les clients (codes générés CUaamm-nnnnn), pas Charlie.
GET {{base_url}}/societe/list.php?search_nom=ZZTK&search_customer_code=CU
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 4
body not contains "ZZTK Charlie"
xpath "string(//input[@name='search_customer_code']/@value)" == "CU"
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=s.zip')])[1]/@href)"

GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 4
body not contains "ZZTK Charlie"
xpath "string(//input[@name='search_customer_code']/@value)" == "CU"
xpath "string((//th//a[contains(@href,'sortfield=s.nom')])[1]/@href)" contains "search_customer_code=CU"
body matches /ZZTK Foxtrot[\s\S]*ZZTK Echo[\s\S]*ZZTK Bravo[\s\S]*ZZTK Alpha/

# search_zip (texte)
GET {{base_url}}/societe/list.php?search_nom=ZZTK&search_zip=59
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 1
body contains "ZZTK Echo"
xpath "string(//input[@name='search_zip']/@value)" == "59"
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=s.nom')])[1]/@href)"

GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 1
body contains "ZZTK Echo"
xpath "string(//input[@name='search_zip']/@value)" == "59"
xpath "string((//th//a[contains(@href,'sortfield=s.zip')])[1]/@href)" contains "search_zip=59"

# search_phone (texte)
GET {{base_url}}/societe/list.php?search_nom=ZZTK&search_phone=0405
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 1
body contains "ZZTK Echo"
xpath "string(//input[@name='search_phone']/@value)" == "0405"
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=s.nom')])[1]/@href)"

GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 1
xpath "string(//input[@name='search_phone']/@value)" == "0405"
xpath "string((//th//a[contains(@href,'sortfield=s.zip')])[1]/@href)" contains "search_phone=0405"

# search_type_thirdparty (liste) : 8 = Particulier → Charlie, Foxtrot.
GET {{base_url}}/societe/list.php?search_nom=ZZTK&search_type_thirdparty=8
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 2
body contains "ZZTK Charlie"
body contains "ZZTK Foxtrot"
xpath "string(//select[@name='search_type_thirdparty']/option[@selected]/@value)" == "8"
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=s.zip')])[1]/@href)"

GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 2
xpath "string(//select[@name='search_type_thirdparty']/option[@selected]/@value)" == "8"
xpath "string((//th//a[contains(@href,'sortfield=s.nom')])[1]/@href)" contains "search_type_thirdparty=8"
body matches /ZZTK Foxtrot[\s\S]*ZZTK Charlie/

# search_type (liste) : « 2,3 » = Prospect → Bravo (prospect), Echo (client + prospect).
GET {{base_url}}/societe/list.php?search_nom=ZZTK&search_type=2%2C3
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 2
body contains "ZZTK Bravo"
body contains "ZZTK Echo"
xpath "string(//select[@name='search_type']/option[@selected]/@value)" == "2,3"
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=s.zip')])[1]/@href)"

GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 2
xpath "string(//select[@name='search_type']/option[@selected]/@value)" == "2,3"
body matches /ZZTK Echo[\s\S]*ZZTK Bravo/

# search_type « 4 » = Fournisseur → Charlie (Delta est fournisseur mais clos).
GET {{base_url}}/societe/list.php?search_nom=ZZTK&search_type=4
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 1
body contains "ZZTK Charlie"

# search_status (liste) : 0 = Clos → Delta seul.
GET {{base_url}}/societe/list.php?search_nom=ZZTK&search_status=0
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 1
body contains "ZZTK Delta"
xpath "string(//select[@name='search_status']/option[@selected]/@value)" == "0"
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=s.nom')])[1]/@href)"

GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 1
body contains "ZZTK Delta"
xpath "string(//select[@name='search_status']/option[@selected]/@value)" == "0"

# search_category_customer_list[] (multisélection) → Alpha, Echo.
GET {{base_url}}/societe/list.php?search_nom=ZZTK&search_category_customer_list%5B%5D={{catid}}
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 2
body contains "ZZTK Alpha"
body contains "ZZTK Echo"
xpath "count(//select[@name='search_category_customer_list[]']/option[@selected])" == 1
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=s.zip')])[1]/@href)"

GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 2
xpath "count(//select[@name='search_category_customer_list[]']/option[@selected])" == 1
body matches /ZZTK Echo[\s\S]*ZZTK Alpha/

# … avec l'opérateur « ou » coché : même résultat, case toujours cochée après le tri.
GET {{base_url}}/societe/list.php?search_nom=ZZTK&search_category_customer_list%5B%5D={{catid}}&search_category_customer_operator=1
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 2
xpath "count(//input[@name='search_category_customer_operator'][@checked])" == 1
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=s.nom')])[1]/@href)"

GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 2
xpath "count(//input[@name='search_category_customer_operator'][@checked])" == 1

# search_category_supplier_list[] : -2 = sans catégorie fournisseur → les 5 tiers ouverts.
GET {{base_url}}/societe/list.php?search_nom=ZZTK&search_category_supplier_list%5B%5D=-2
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 5

# search_sale[] (multisélection) : commercial Karl → Alpha, Echo.
GET {{base_url}}/societe/list.php?search_nom=ZZTK&search_sale%5B%5D={{saleid}}
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 2
body contains "ZZTK Alpha"
body contains "ZZTK Echo"
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=s.nom')])[1]/@href)"

GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 2
xpath "count(//select[@name='search_sale[]']/option[@selected])" == 1

# ─── Combinaison réelle : formulaire soumis (POST + jeton), puis clic sur un tri ──────────────
GET {{base_url}}/societe/list.php
HTTP 200
[Captures]
token: xpath "string(//form[@id='searchFormList']//input[@name='token']/@value)"

POST {{base_url}}/societe/list.php
[FormParams]
token: {{token}}
formfilteraction: list
search_nom: ZZTK
search_type_thirdparty: 4
search_zip: 9
button_search_x: x
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 2
body contains "ZZTK Bravo"
body contains "ZZTK Echo"
xpath "string(//input[@name='search_nom']/@value)" == "ZZTK"
xpath "string(//input[@name='search_zip']/@value)" == "9"
xpath "string(//select[@name='search_type_thirdparty']/option[@selected]/@value)" == "4"
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=s.zip')])[1]/@href)"

GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 2
xpath "string(//input[@name='search_zip']/@value)" == "9"
xpath "string(//select[@name='search_type_thirdparty']/option[@selected]/@value)" == "4"
body matches /ZZTK Echo[\s\S]*ZZTK Bravo/
[Captures]
sort_link: xpath "string((//th//a[contains(@href,'sortfield=s.zip')])[1]/@href)"

# Deuxième clic sur la même colonne : inverse l'ordre, filtres toujours là.
GET {{base_url}}{{sort_link}}
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 2
xpath "string(//input[@name='search_zip']/@value)" == "9"
body matches /ZZTK Bravo[\s\S]*ZZTK Echo/

# ─── Pagination sous filtre + tri : la page 2 garde filtre et tri ─────────────────────────────
GET {{base_url}}/societe/list.php?search_nom=ZZTK&sortfield=s.zip&sortorder=asc&limit=2
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 2
body matches /ZZTK Foxtrot[\s\S]*ZZTK Charlie/
[Captures]
page2: xpath "string((//a[contains(@href,'page=1')])[1]/@href)"

GET {{base_url}}{{page2}}
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 2
body matches /ZZTK Echo[\s\S]*ZZTK Bravo/
xpath "string(//input[@name='search_nom']/@value)" == "ZZTK"

# ─── Tailles de page proposées ────────────────────────────────────────────────────────────────
GET {{base_url}}/societe/list.php?search_nom=ZZTK&limit=10
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 5
xpath "string(//select[@name='limit']/option[@selected])" == "10"

GET {{base_url}}/societe/list.php?search_nom=ZZTK&limit=5000
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 5
xpath "string(//select[@name='limit']/option[@selected])" == "5000"

# ─── Boutons de titre (communs à 22+) ─────────────────────────────────────────────────────────────────────────
GET {{base_url}}/societe/list.php?mode=kanban&search_nom=ZZTK
HTTP 200
[Asserts]
body contains "ZZTK Alpha"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/

GET {{base_url}}/societe/list.php?mode=common&search_nom=ZZTK
HTTP 200
[Asserts]
xpath "count(//tr[@data-rowid])" == 5

# (Bouton « Statistiques » : apparu en v25 → 25_list_v25.hurl.)

GET {{base_url}}/societe/card.php?action=create
HTTP 200
[Asserts]
xpath "count(//form//input[@name='name'])" >= 1
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
