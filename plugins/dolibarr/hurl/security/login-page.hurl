# Page de connexion et jeton CSRF (RM3857, ex-HttpSecurity étapes 1-2).

GET {{base_url}}/index.php
HTTP 200
[Asserts]
xpath "count(//input[@name='username'])" == 1
xpath "count(//input[@name='password'])" == 1
xpath "string(//input[@name='token']/@value)" matches /^.{16,}$/
