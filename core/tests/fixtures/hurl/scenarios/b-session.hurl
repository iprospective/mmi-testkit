# repose sur le cookie posé par le setup
GET {{base_url}}/home?id={{record_id}}
HTTP 200
[Asserts]
body contains "Bienvenue"
body contains "id={{record_id}}"
