# Suppression de la commande créée par order-create.hurl (RM3857, nettoyage du mode hybride).
# Le nettoyage passe par l'interface, pas par un DELETE SQL : Dolibarr retire lignes, liens et événements.
#   order_id ← PHP (lu en base d'après la ref_client)

GET {{base_url}}/commande/card.php?id={{order_id}}
HTTP 200
[Captures]
token: xpath "string(//form//input[@name='token']/@value)"

POST {{base_url}}/commande/card.php?id={{order_id}}&action=confirm_delete&confirm=yes
[FormParams]
token: {{token}}
action: confirm_delete
confirm: yes
id: {{order_id}}
HTTP 302
[Asserts]
header "Location" contains "list.php"
