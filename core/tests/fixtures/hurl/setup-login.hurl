GET {{base_url}}/
HTTP 200
[Captures]
token: xpath "string(//input[@name='token']/@value)"

POST {{base_url}}/login
[FormParams]
token: {{token}}
username: {{user}}
password: {{password}}
HTTP 302

GET {{base_url}}/home
HTTP 200
[Asserts]
body contains "logout.php"
