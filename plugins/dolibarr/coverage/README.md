# Cartes de couverture et scénarios générés — Dolibarr, par version (RM3860)

Un dossier par version majeure (`22/`, `23/`, `24/`, `25/`) :

- `pages.txt` — pages de liste de la version (fichiers qui portent le formulaire `searchFormList`) ;
- `maps/<page>.json` — carte de la page sur une recette où **tous les modules stables** sont actifs (compte agent, tous droits) : tris, filtres, colonnes, actions de masse, boutons, tailles de page ;
- `hurl/<page>.hurl` — scénario **généré** depuis cette carte : il ne teste que ce qui existe dans CETTE version. Il ne se connecte pas : il se joue comme suite `type: hurl` de TestKit, dont le `setup` donne la session.

Les tests à faire diffèrent selon la version : un tri, un filtre, une colonne ou un bouton qui apparaît ou disparaît change la carte, donc le scénario, de cette version seulement. Comparer deux cartes dit ce qui a changé.

Régénérer (une session, toutes les pages) :

    MMI_TEST_HTTP_USER=… MMI_TEST_HTTP_PASSWORD=… core/bin/mmi-coverage --tool=dolibarr \
      --base-url=<url de la recette> --pages-file=plugins/dolibarr/coverage/<v>/pages.txt \
      --out-maps=plugins/dolibarr/coverage/<v>/maps --out-hurl=plugins/dolibarr/coverage/<v>/hurl

Régénérer les scénarios depuis les cartes commitées, hors ligne (après une évolution du générateur) :

    core/bin/mmi-coverage --tool=dolibarr --from-maps=plugins/dolibarr/coverage/<v>/maps \
      --out-hurl=plugins/dolibarr/coverage/<v>/hurl

Rejouer — par `mmi-test`, manifeste `plugins/dolibarr/manifests/coverage-lists.yml` (suite `coverage_lists` : les
scénarios de la version **testée**, `{app_major}`, après `setup: plugins/dolibarr/hurl/session/login.hurl` ; suite
`societe_list` : la liste des tiers écrite à la main, avec son jeu de données) :

    MMI_TEST_HTTP_USER=… MMI_TEST_HTTP_PASSWORD=… php core/bin/mmi-test \
      --manifest=plugins/dolibarr/manifests/coverage-lists.yml \
      --dolibarr-root=<htdocs> --env=<env> --env-url=<url> --task=RM<id> [--subset=coverage_lists]

Un scénario = une page = un contrôle du rapport, et il compte dans le verdict. Voir [`docs/hurl.md`](../../../docs/hurl.md).

Ce que vérifie un scénario généré (robustesse, sans jeu de données) : chargement, chaque tri dans les deux sens, chaque bouton de titre sans effet ; chaque filtre réaffiché, puis un clic sur un tri qui doit garder le filtre (lien et page). Contrôles : HTTP 200 (une erreur SQL répond 202), pas de `DB_ERROR`, pas d'erreur PHP rendue, pas de bloc d'erreur non vide, session ouverte.

Non générés en v1 : filtres de date (jour/mois/année) et opérateurs de catégorie. Hurl s'arrête au premier échec d'un fichier : un second défaut sur la même page n'apparaît qu'une fois le premier corrigé. L'exactitude des tris et des filtres se teste à la main, avec un jeu de données (`plugins/dolibarr/hurl/`).
