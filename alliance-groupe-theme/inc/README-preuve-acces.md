# Preuve d'accès déontologique : contrat runner Kali

Le pont WordPress (`inc/ag-pentest-bridge.php` + `inc/ag-pentest-proof.php`) sait
maintenant recevoir, masquer, stocker et afficher une **preuve d'accès** pour
chaque faille. Le principe : prouver qu'une faille est réelle **sans jamais
extraire de vraie donnée client ni de coordonnée bancaire**.

## Déjà intégré
Le runner du dépôt (`pentest-bridge/ag-runner.sh`, version sans jq) **inclut déjà**
la génération de preuve (`build_proof`) et envoie le champ `proof` à chaque rapport.
Rien à coller : il suffit de redéployer ce `ag-runner.sh` sur la machine Kali.
Le bloc `runner-proof-snippet.sh` (version jq) reste fourni pour un runner tiers.

## Ce que le site fait tout seul
- À chaque job, `/wp-json/ag/v1/pentest-next` renvoie un champ `proof_policy`
  (les règles, en clair) que le runner doit lire.
- Quand le runner renvoie son résultat sur `/wp-json/ag/v1/pentest-report`, il
  peut ajouter un champ POST `proof` (JSON). Le site **re-masque systématiquement**
  toute donnée personnelle (email, IBAN, carte validée Luhn, téléphone, mot de
  passe, hash) avant de stocker ou d'afficher. Même une vraie donnée envoyée par
  erreur ne ressort jamais en clair : garde-fou côté serveur.
- La preuve masquée s'affiche dans l'admin (file des audits), dans l'email client
  et se range dans le stock riche des failles (rapport client).

## Format du champ `proof` (POST, JSON)
Un tableau d'items. Chaque item :

```json
[
  {"finding":"Injection SQL","kind":"count","evidence":"table wp_users","count":4812},
  {"finding":"Sauvegarde exposée","kind":"file","evidence":"backup.sql 48 Mo, HTTP 200"},
  {"finding":"Injection SQL","kind":"marker","evidence":"MySQL 8.0.36 / base client_db"}
]
```

- `finding` : libellé de la faille (sert à rapprocher la preuve de la faille). Vide = preuve globale, rattachée à toutes.
- `kind` : `marker` (marqueur neutre), `count` (comptage sans lecture), `sample` (échantillon masqué), `file` (fichier atteignable), `witness` (enregistrement témoin). Toute autre valeur devient `marker`.
- `evidence` : texte court. Le site le masque de toute façon.
- `count` : entier, nombre d'enregistrements atteignables (jamais lus).

## Règles de génération côté runner (ce qui est autorisé)
1. **Marqueur neutre** : `SELECT @@version`, nom de la base, bannière serveur.
2. **Comptage** : `SELECT COUNT(*) FROM wp_users` → le nombre, pas les lignes.
3. **Échantillon masqué** : au besoin, 1 seule valeur, déjà tronquée côté runner (`j***@***.fr`). Le site re-masque par-dessus.
4. **Fichier atteignable** : URL + code HTTP + taille. Ne pas télécharger le contenu.
5. **Enregistrement témoin** : pour une démo, semer une fiche bidon (« Jean Témoin ») et prouver qu'on l'atteint.

## Interdit (le site refuse de le garder en clair, et c'est illégal sans mandat)
- Télécharger, stocker ou renvoyer des données clients ou bancaires réelles.
- Dumper une table, exporter une base, copier des fichiers de données.

## Exemple d'envoi depuis le runner (curl)
Variables en haut, prêtes à remplir :

```bash
API='https://alliancegroupe-inc.com/wp-json/ag/v1/pentest-report'
TOKEN='<jeton affiché dans wp-admin → Audits Kali>'
JOB_ID='<id du job reçu via /pentest-next>'

PROOF='[{"finding":"Injection SQL","kind":"count","evidence":"table wp_users","count":4812}]'

curl -s -X POST "$API" \
  -H "X-AG-Token: $TOKEN" \
  --data-urlencode "id=$JOB_ID" \
  --data-urlencode "status=done" \
  --data-urlencode "summary=$(cat SYNTHESE.md)" \
  --data-urlencode "proof=$PROOF"
```
