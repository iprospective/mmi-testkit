# Inventaire et migration des tests Dolibarr

État au 2026-11-03. Objectif : savoir ce qui est exécuté par TestKit, ce qui reste
colocalisé dans les modules, et ce qui n’est pas automatisable.

## 1. Principe

La décision d’architecture reste : **tests au plus près du code**.

- les parcours transverses du fork sont dans `plugins/dolibarr/workflows/` ;
- les tests d’un module restent dans `<module>/test/` ;
- TestKit fournit le runner, les manifests, les rapports et les garde-fous ;
- un test client spécifique ne remonte pas dans TestKit : il reste dans le projet
  client ou est abstrait.

Il n’y a donc **pas** de copie des suites PHPUnit des modules dans TestKit. La
migration consiste à brancher les suites transverses et à documenter la frontière.

## 1.1 Catalogue Knowledge

Le catalogue générique `recipe:dolibarr/test-catalog` couvre le cœur et les modules MMI
(workflows, étapes, contrôles). Il sert à choisir les suites d’une migration ; voir
`mmi-kb view tests --tool dolibarr`.

## 2. Suites transverses migrées

| Suite | Workflow | Niveau | Manifeste |
|---|---|---|---|
| S1 `sales_chain` | `SalesChain` | intégration | 19.0/20.0 |
| S2 `documents` | `Documents` | intégration | 19.0/20.0 |
| S3 `products_stock` | `ProductsStock` | intégration | 19.0/20.0 |
| S4 `shipping` | `Shipping` | intégration | 19.0/20.0 |
| S5 `payments` | `Payments` | intégration | 19.0/20.0 |
| S6 `sync` | `Sync` | intégration | 19.0/20.0 |
| S7 `security` | `Security` | intégration | 19.0/20.0 |

Les manifests sont dans `plugins/dolibarr/manifests/19.0-mmi.yml` et
`20.0-mmi.yml`. Les résultats S1–S7 sont la référence de non-régression du fork.

## 3. Tests de modules conservés

Les fichiers suivants restent dans leur module. Ils ne sont pas dupliqués dans
TestKit ; le runner pourra les appeler via un adaptateur PHPUnit/CLI.

| Module | Tests |
|---|---|
| `mmicommon` | `test/unit/mmi_parameters_test.php`, `test/phpunit/MMICommonFunctionalTest.php` |
| `mmicrm` | `test/unit/mmi_crm_template_test.php`, `test/phpunit/MMICRMFunctionalTest.php` |
| `mmidocuments` | `test/phpunit/MMIDocumentsFunctionalTest.php` |
| `mmientrepots` | `test/phpunit/MMIEntrepotsFunctionalTest.php` |
| `mmifilters` | `test/functional/shipment_pro_filter_test.php`, `test/phpunit/MMIFiltersFunctionalTest.php` |
| `mmifournisseurprice` | `test/phpunit/MMIFournisseurPriceFunctionalTest.php` |
| `mmipayments` | `test/unit/mmi_payments_label_test.php`, `test/phpunit/MMIPaymentsFunctionalTest.php` |
| `mmiprestasync` | `test/phpunit/MMIPrestaSyncFunctionalTest.php` |
| `mmiproduct` | `test/unit/mmi_default_supplier_test.php`, `test/unit/mmi_replenish_query_test.php`, `test/functional/default_supplier_trigger_test.php`, `test/functional/replenish_seuils_test.php`, `test/functional/supplier_switch_test.php`, `test/functional/supplier_switch_hooks_test.php`, `test/phpunit/MMIProductFunctionalTest.php` |
| `mmiproductdluo` | `test/phpunit/MMIProductDluoFunctionalTest.php` |
| `mmiproject` | `test/phpunit/MMIProjectFunctionalTest.php` |
| `mmisecurity` | `test/phpunit/MMISecurityFunctionalTest.php` |
| `mmishipping` | `test/cli/port_edit_test.php`, `test/phpunit/MMIShippingFunctionalTest.php` |
| `mmistats` | `test/phpunit/MMIStatsFunctionalTest.php` |
| `mmivateec` | `test/phpunit/MMIVATEECFunctionalTest.php` |
| `mmiyounited` | `test/unit/mmi_younited_maturity_test.php` |
| `mmiavisverifies` | `test/phpunit/MMIAvisVerifiesFunctionalTest.php` |
| `mmiatelier` | `test/phpunit/MMIAtelierFunctionalTest.php` |
| `mmicompta` | `test/phpunit/MMIComptaFunctionalTest.php` |
| `mmiredmine` | `test/phpunit/MMIRedmineFunctionalTest.php` |
| `mmidevtools` | `test/unit/enrich_module_test.php` |

## 4. Tests spécifiques client

Les scénarios qui dépendent d’une base, d’un module ou d’une donnée client
restent dans le projet client. Ils peuvent être promus en test générique seulement
après abstraction des données et des identifiants.

Exemples de sujets restant côté client : volumes de production, données de
facturation réelles, connecteurs d’un client, imports ponctuels, recettes métier.

## 5. Non automatisable

- rendu visuel et ergonomie ;
- matériel (douchette, imprimante, TPE) ;
- CAPTCHA et parcours qui exigent une intervention humaine ;
- validation métier d’un document par un utilisateur ;
- vérifications de production qui ne doivent pas être rejouées en recette.

Ces cas sont documentés comme **protocole humain** dans le ticket ou le manifeste,
pas transformés en faux test vert.

## 6. Couverture restante

- S8 performance/smoke : listes volumineuses, recherche, PDF, sync ;
- tests HTTP/UI avec session et droits réels : socle Hurl livré (RM3857,
  [hurl.md](hurl.md)), parcours à étendre ;
- adaptateur PHPUnit/CLI pour exécuter les tests de modules depuis un manifeste ;
- matrice version cœur × modules × PHP.

Voir aussi `docs/plan-coverage.md` pour les volumes et les priorités.
