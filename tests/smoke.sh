#!/usr/bin/env bash
# End-to-end check: sign-up, publish, approve, order, review, backup and restore.
# Runs in its own Docker project on port 8391 (override with PORT), so it never touches development data.
set -uo pipefail
cd "$(dirname "$0")/.."
PORT=${PORT:-8391}; B=http://localhost:$PORT; W=$(mktemp -d); FAILED=0
printf 'services:\n  db:\n    ports: !override ["127.0.0.1:%s:8000"]\n' "$PORT" > "$W/override.yaml"
export COMPOSE_PROJECT_NAME=agrilien-smoke COMPOSE_FILE="$PWD/compose.yaml:$W/override.yaml" AGRILIEN_DB_PASSWORD=''
UPLOADS=$(find public/uploads -type f | sort)
cleanup() {
  # only photos this run created
  comm -13 <(echo "$UPLOADS") <(find public/uploads -type f | sort) | while read -r f; do rm -- "$f"; done
  docker compose down -v -t 1 >/dev/null 2>&1; rm -r -- "${W:?}"
}
trap cleanup EXIT

sql() { docker compose exec -T db mariadb --default-character-set=utf8mb4 -uroot agrilien -N -e "$1"; }
check() { if [[ "$2" == *"$3"* ]]; then echo "ok    $1"; else echo "FAIL  $1: expected '$3', got '${2:0:200}'"; FAILED=1; fi; }
get() { curl -s --max-time 15 -b "$W/$1" -c "$W/$1" "$B/$2"; }
post() { # user page field=value... ; prints the status and the message shown
  local user=$1 page=$2 token args=(); shift 2
  token=$(get "$user" "$page" | grep -o 'name="csrf_token" value="[a-f0-9]*"' | head -1 | grep -o '[a-f0-9]\{64\}')
  for f in "$@"; do [[ $f == *=@* ]] && args+=(-F "$f") || args+=(--form-string "$f"); done
  curl -s -L --max-time 15 -b "$W/$user" -c "$W/$user" -w '\nHTTP %{http_code}' --form-string "csrf_token=$token" "${args[@]}" "$B/$page"
}

docker compose up -d >"$W/up.log" 2>&1 || { cat "$W/up.log"; echo "FAIL  docker compose up"; exit 1; }
for _ in $(seq 60); do curl -sf -o /dev/null "$B/" && break; sleep .5; done
cp public/assets/images/logo-agrilien.jpg "$W/ok.jpg"; cp "$W/ok.jpg" "$W/big.jpg"; head -c 9000000 /dev/zero >> "$W/big.jpg"

signup() { post "$1" inscription.php "name=Test $1" "phone=$2" "email=$1@example.cd" location=Goma "role=${3:-$1}" password=smoketest1 >/dev/null; post "$1" connexion.php "login=$2" password=smoketest1 > "$W/$1.login"; }
signup farmer 900000001 & signup buyer 900000002 & signup other 900000004 farmer & signup stranger 900000005 buyer & post admin connexion.php login=admin password=1234 > "$W/admin.login" & wait
for u in farmer buyer admin; do check "$u signs in" "$(cat "$W/$u.login")" 'class="workspace"'; done

product=(category=Tubercules description=test unit=kg quantity=10 currency=USD location=Masisi place=Sake)
check 'duplicate email is explained' "$(post guest inscription.php name=Dup phone=900000003 email=farmer@example.cd location=Goma role=buyer password=smoketest1 "profile_photo=@$W/ok.jpg;type=image/jpeg")" 'déjà associé'
check 'oversized photo is refused' "$(post farmer publier.php "${product[@]}" name=Big price=1 "photo=@$W/big.jpg;type=image/jpeg")" '5 Mo'
check 'database errors stay private' "$(post farmer publier.php "${product[@]}" "description=$(head -c 70000 /dev/zero | tr '\0' a)" name=Long price=1 "photo=@$W/ok.jpg;type=image/jpeg" | tr -d '\n')" 'Une erreur est survenue. Veuillez réessayer dans quelques instants.HTTP 500'
check 'failed uploads leave no photo' "$(diff <(echo "$UPLOADS") <(find public/uploads -type f | sort) && echo none)" none

post farmer publier.php "${product[@]}" 'name=Produit test' price=100 "photo=@$W/ok.jpg;type=image/jpeg" >/dev/null
P=$(sql "SELECT id FROM products WHERE name='Produit test'")
check 'listing is online at once' "$(get guest "produit.php?id=$P")" 'Masisi, Sake'
check 'visitors see no phone number' "$(get guest "produit.php?id=$P" | grep -c '900000001')" 0
check 'buyers see the phone number' "$(get buyer "produit.php?id=$P")" '+243900000001'
check 'views are counted once a visit' "$(get buyer "produit.php?id=$P" >/dev/null; sql "SELECT views FROM products WHERE id=$P")" 2
check 'a photo is required' "$(post farmer publier.php "${product[@]}" name=Sans price=1)" 'Ajoutez une photo'
check 'others cannot edit a listing' "$(get other "modifier-produit.php?id=$P")" 'pas dans votre espace'
check 'search ignores plurals and word order' "$(get guest 'index.php?q=tests+produits&lieu=Masisi')" "produit.php?id=$P"
check 'price range uses the currency' "$(get guest 'index.php?q=Produit&prix_min=50&prix_max=150&devise=USD')" "produit.php?id=$P"
check 'price range excludes the other currency' "$(get guest 'index.php?q=Produit&prix_min=50&prix_max=150&devise=CDF')" 'Aucun résultat trouvé'
curl -s -b "$W/late" -c "$W/late" -o /dev/null "$B/commander.php?id=$P"
check 'sign-in returns to the order' "$(post late connexion.php login=900000005 password=smoketest1)" 'Envoyer la commande'
sql "INSERT INTO products (user_id,name,category,description,price,unit,quantity,location,status,created_at) SELECT user_id,CONCAT('Lot ',seq),'Tubercules','test',seq,'sac de 50 kg',2,'Beni','published','2020-01-01' FROM products JOIN seq_1_to_12 WHERE id=$P"
check 'filters combine' "$(get guest 'index.php?q=Lot&categorie=Tubercules&lieu=Beni')" '<strong>12</strong> produits disponibles'
check 'filters exclude' "$(get guest 'index.php?q=Lot&categorie=Tubercules&lieu=Goma')" 'Aucun résultat trouvé'
check 'older products have a page' "$(get guest 'index.php?page=2')" 'Page 2 sur 2'
check 'cheapest first' "$(get guest 'index.php?q=Lot&tri=prix' | grep -o '>Lot [0-9]*<' | head -1)" '>Lot 1<'
check 'units are plural' "$(get guest 'index.php?q=Lot')" '2 sacs de 50 kg'
post buyer "commander.php?id=$P" "product_id=$P" quantity=4 phone=+243900000002 delivery_location=Goma >/dev/null
O=$(sql "SELECT id FROM orders WHERE product_id=$P")
check 'farmer is notified' "$(get farmer notifications.php)" 'Nouvelle commande'
F=$(sql "SELECT id FROM users WHERE username='+243900000001'"); Y=$(sql "SELECT id FROM users WHERE username='+243900000002'"); S=$(sql "SELECT id FROM users WHERE username='+243900000005'")
post buyer "messages.php?avec=$F&produit=$P" 'body=Bonjour <b>prix</b> ?' >/dev/null
check 'message arrives, escaped' "$(get farmer "messages.php?avec=$Y")" 'Bonjour &lt;b&gt;prix&lt;/b&gt; ?'
check 'farmers cannot write first' "$(get farmer "messages.php?avec=$S")" 'pas disponible'
check 'times are in Goma time' "$(get farmer "messages.php?avec=$Y")" "$(TZ=UTC-2 date '+%d/%m à %H:')"
check 'conversations are private' "$(get other messages.php)" 'Aucun message'
post farmer commandes.php "order_id=$O" action=accept >/dev/null
check 'order is confirmed' "$(get buyer commandes.php)" 'Confirmée'
post buyer commandes.php "order_id=$O" action=complete >/dev/null
post buyer commandes.php "order_id=$O" action=review rating=5 >/dev/null
check 'stock, status and review' "$(sql "SELECT p.quantity,o.status,r.rating,o.currency FROM products p JOIN orders o ON o.product_id=p.id JOIN reviews r ON r.order_id=o.id WHERE p.id=$P")" $'6.00\tcompleted\t5\tUSD'

post admin admin.php action=verify "user_id=$F" >/dev/null
check 'verified badge shows' "$(get guest "produit.php?id=$P")" 'Vérifié'
check 'renamed category moves its listings' "$(post admin admin.php action=save_category category_id=1 name=Racines art=tubercules >/dev/null; get guest 'index.php?q=Produit+test&categorie=Racines')" "produit.php?id=$P"
check 'duplicate category is refused' "$(post admin admin.php action=save_category name=Fruits art=fruits)" 'existe déjà'
check 'members cannot open the admin area' "$(get buyer admin.php)" 'pas ouverte'
post farmer "modifier-produit.php?id=$P" "product_id=$P" action=sold >/dev/null
check 'sold listing is hidden' "$(get guest "produit.php?id=$P")" 'plus disponible'

for page in farmer:tableau-de-bord.php farmer:tableau-de-bord.php?view=products farmer:commandes.php farmer:parametres.php "farmer:modifier-produit.php?id=$P" farmer:publier.php farmer:messages.php buyer:messages.php buyer:commandes.php buyer:notifications.php buyer:tableau-de-bord.php "buyer:signaler.php?id=$P" admin:admin.php admin:admin.php?view={approvals,publications,orders,accounts,categories,reports,activity,backup}; do
  body=$(get "${page%%:*}" "${page#*:}")
  [[ $body == *'</html>'* && $body != *'<b>Warning'* && $body != *'<b>Deprecated'* && $body != *'<b>Fatal'* ]] || { echo "FAIL  ${page} renders"; FAILED=1; }
done; echo 'ok    workspace pages checked'

post farmer "modifier-produit.php?id=$P" "product_id=$P" action=delete >/dev/null
post admin admin.php action=delete_account "user_id=$F" >/dev/null
check 'deleted account keeps the buyer history' "$(sql "SELECT name,phone,status FROM users WHERE id=$F")$(get buyer commandes.php)" $'Compte supprimé\t\tdeleted'
check 'order stays after deletion' "$(get buyer commandes.php)" 'Produit test'
check 'deleted account cannot sign in' "$(post gone connexion.php login=900000001 password=smoketest1)" 'incorrect'

# Inside the container, so a real backup in storage/ is never overwritten
docker compose exec -T -e AGRILIEN_BACKUP_DIR=/tmp/backup web php -r 'foreach (["database", "backup"] as $f) require "/app/src/$f.php"; echo file_get_contents(create_database_backup());' > "$W/backup.sql"
sql 'CREATE DATABASE restored'; sed 's/^USE `agrilien`;/USE `restored`;/' "$W/backup.sql" | docker compose exec -T db mariadb -uroot
check 'backup restores' "$(sql 'SELECT (SELECT COUNT(*) FROM restored.users)=(SELECT COUNT(*) FROM users), (SELECT COUNT(*) FROM restored.orders)')" $'1\t1'
for private in database/schema.sql src/database.php .env.example README.md; do check "$private is private" "$(curl -s "$B/$private" | grep -cE 'CREATE TABLE|new PDO|AGRILIEN_DB|XAMPP')" 0; done
[ "$FAILED" = 0 ] && echo 'All good.'; exit "$FAILED"
