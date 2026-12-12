# Liste des tiers — éléments propres à la v25 (RM3860). La carte v24 → v25 les fait apparaître :
# le bouton « Statistiques » (societe/stats/geo.php) n'existe pas avant la 25.
#
# Lancer : comme 10_list.hurl — le workflow SocieteList ne le joue qu'à partir de Dolibarr 25.

GET {{base_url}}/societe/list.php?search_nom=ZZTK
HTTP 200
[Asserts]
xpath "count(//input[@name='actionlogin'])" == 0
xpath "count(//a[contains(@href,'societe/stats/geo.php')])" >= 1

GET {{base_url}}/societe/stats/geo.php?mode=thirdpartybycountry
HTTP 200
[Asserts]
body not contains "xdebug-error"
body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/
xpath "count(//div[contains(concat(' ',normalize-space(@class),' '),' error ')])" == 0
