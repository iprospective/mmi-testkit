# Commande client par l'interface web : création, ligne libre, validation (RM3857, mode hybride).
# Joué par le workflow PHP HurlOrder, qui fournit les fixtures et vérifie le résultat EN BASE :
#   socid, ref_client, day, month, year  ← PHP
# Session : ouverte par le setup session/login.hurl (cookie partagé).

# 1. Formulaire de création : jeton CSRF
GET {{base_url}}/commande/card.php?action=create&socid={{socid}}
HTTP 200
[Captures]
token: xpath "string(//form//input[@name='token']/@value)"

# 2. Création → redirection vers la fiche
POST {{base_url}}/commande/card.php?action=add&socid={{socid}}
[FormParams]
token: {{token}}
action: add
socid: {{socid}}
ref_client: {{ref_client}}
note_private: ZZ TESTKIT HURL COMMANDE
cond_reglement_id: 0
mode_reglement_id: 0
reday: {{day}}
remonth: {{month}}
reyear: {{year}}
HTTP 302
[Captures]
order_id: header "Location" regex "[?&]id=(\\d+)"

# 3. Ligne libre
GET {{base_url}}/commande/card.php?id={{order_id}}
HTTP 200
[Captures]
token: xpath "string(//form//input[@name='token']/@value)"
[Asserts]
body contains "{{ref_client}}"

POST {{base_url}}/commande/card.php?id={{order_id}}&action=addline
[FormParams]
token: {{token}}
action: addline
id: {{order_id}}
prod_entry_mode: free
type: 1
product_type: 1
dp_desc: ZZ TESTKIT HURL LIGNE
price_ht: 10
qty: 1
tva_tx: 20
remise_percent: 0
info_bits: 0
# Dolibarr réaffiche la fiche après l'ajout de ligne (200, pas de redirection) : la ligne est vérifiée juste après.
HTTP 200

# 4. Validation
GET {{base_url}}/commande/card.php?id={{order_id}}
HTTP 200
[Captures]
token: xpath "string(//form//input[@name='token']/@value)"
[Asserts]
body contains "ZZ TESTKIT HURL LIGNE"

POST {{base_url}}/commande/card.php?id={{order_id}}&action=confirm_validate&confirm=yes
[FormParams]
token: {{token}}
action: confirm_validate
confirm: yes
id: {{order_id}}
HTTP *

GET {{base_url}}/commande/card.php?id={{order_id}}
HTTP 200
[Asserts]
# en échec, Hurl affiche la ligne de l'erreur SQL (pas le début de la page)
regex /([^\n]{0,200}DB_ERROR[^\n]{0,300})/ not exists
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')][normalize-space()!=''])" == 0
