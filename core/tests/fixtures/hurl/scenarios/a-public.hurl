GET {{base_url}}/
HTTP 200
[Asserts]
xpath "string(//input[@name='token']/@value)" matches /^.{16,}$/
