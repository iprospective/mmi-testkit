# Cartes de couverture et scénarios générés — Dolibarr, par version (RM3860)

Un dossier par version majeure (`22/`, `23/`, `24/`, `25/`) :

- `pages.txt` — pages de liste de la version (fichiers qui portent le formulaire `searchFormList`) ;
- `maps/<page>.json` — carte de la page sur une recette où **tous les modules stables** sont actifs (compte agent, tous droits) : tris, filtres, colonnes, actions de masse, boutons, tailles de page ;
- `hurl/<page>.hurl` — scénario **généré** depuis cette carte : il ne teste que ce qui existe dans CETTE version.

Les tests à faire diffèrent selon la version : un tri, un filtre, une colonne ou un bouton qui apparaît ou disparaît change la carte, donc le scénario, de cette version seulement. Comparer deux cartes dit ce qui a changé.

Régénérer (une session, toutes les pages) :

    MMI_TEST_HTTP_USER=… MMI_TEST_HTTP_PASSWORD=… core/bin/mmi-coverage --tool=dolibarr \
      --base-url=<url de la recette> --pages-file=plugins/dolibarr/coverage/<v>/pages.txt \
      --out-maps=plugins/dolibarr/coverage/<v>/maps --out-hurl=plugins/dolibarr/coverage/<v>/hurl

Rejouer :

    HURL_SECRET_password=… hurl --test --jobs 4 --variable base_url=<url> --variable user=<compte> \
      $(find plugins/dolibarr/coverage/<v>/hurl -name '*.hurl')

Ce que vérifie un scénario généré (robustesse, sans jeu de données) : chargement, chaque tri dans les deux sens, chaque bouton de titre sans effet ; chaque filtre réaffiché, puis un clic sur un tri qui doit garder le filtre (lien et page). Contrôles : HTTP 200 (une erreur SQL répond 202), pas de `DB_ERROR`, pas d'erreur PHP rendue, pas de bloc d'erreur non vide, session ouverte.

Non générés en v1 : filtres de date (jour/mois/année) et opérateurs de catégorie. Hurl s'arrête au premier échec d'un fichier : un second défaut sur la même page n'apparaît qu'une fois le premier corrigé. L'exactitude des tris et des filtres se teste à la main, avec un jeu de données (`plugins/dolibarr/hurl/`).
