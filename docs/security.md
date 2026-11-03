# Sécurité d’exécution

TestKit exécute du code de test : les garde-fous ne sont pas optionnels.

## Environnement

- `MMI_TEST_ENV=1` obligatoire ; sans lui, le bootstrap refuse de démarrer.
- Le contrat d’environnement PM doit porter `kind: recette`.
- Les mails sont coupés (`MAIN_DISABLE_ALL_MAILS`), la synchro PrestaShop et le
  PSP sont désactivés ou en sandbox.
- La base doit être dédiée, clonée ou utilisée en transaction annulée ; jamais la
  production.
- `credentials_ref` est une référence `vault://...` ; aucun secret dans le
  manifeste ou le contrat.

## Secrets et artefacts

- Les rapports, historiques et logs sont passés par `Security\Redactor`.
- Sont masqués : `password=…`, `token=…`, `secret=…`, `api_key=…`,
  `Authorization`, les URLs `scheme://user:pass@…`, les `Bearer …` et les clés
  privées PEM/OpenSSH.
- Les artefacts ne contiennent que des noms de fichiers ; pas de chemin absolu
  ni de secret.
- Un test qui manipule un secret doit le lire depuis l’environnement ou
  Vaultwarden, jamais l’écrire dans un rapport.

## Quotas et ressources

- `--timeout=SECONDS` applique une limite de temps au processus.
- `--memory-limit=256M` applique une limite mémoire PHP.
- Le service d’exécution doit être lancé sous un utilisateur non privilégié,
  avec des quotas système (CPU/RAM/temps) et un répertoire de travail dédié.
- Le nettoyage des fichiers temporaires doit être fait même en cas d’échec.

## Réseau

- Pas de réseau sortant par défaut.
- Une suite qui a besoin d’un accès réseau doit le déclarer et être autorisée
  explicitement.
- Les intégrations externes sont remplacées par des doubles ou désactivées.

## Xdebug

Les jobs d’intégration tournent avec `XDEBUG_MODE=off` et
`xdebug.collect_params=0`. Sans cela, une simple `PHP Warning` peut inclure les
arguments des fonctions — dont `$conf`, `$user` ou `$object` — dans la trace du job.

## Limites actuelles

- L’isolation réseau et les quotas système sont portés par le service
  d’exécution, pas par le seul code PHP.
- Le redactor couvre les motifs usuels ; il ne remplace pas une revue des
  artefacts avant publication.
- Un test peut encore écrire hors de son env s’il exécute du code arbitraire :
  l’exécution doit rester dans un conteneur/service dédié et non privilégié.
