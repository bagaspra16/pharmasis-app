#!/usr/bin/env bash
# One-time release handover helper. No schema, billing or shared-data mutations.
set -euo pipefail
umask 077
sha=2caa1016939f4c9173c1e3d9a76ec4eec3ae5344
old=550ed6f
new=2caa101
repo="$HOME/pharmasis-app"
prev="$HOME/pharmasis-releases/$old"
release="$HOME/pharmasis-releases/$new"
public="$HOME/public_html"
backup="$HOME/private-backups/pharmasis/pre-$new-drug-detail"
php=/usr/local/bin/php
cd "$repo"
git cat-file -e "$sha^{commit}"
git merge-base --is-ancestor "$sha" origin/release/20270101-candidate
test "$(git rev-parse --short=7 "$sha")" = "$new"
test "$(grep -c "pharmasis-releases/$old" "$public/index.php")" = 3
test ! -e "$release"
test ! -e "$backup"
mkdir -p "$release" "$backup"
cp -p "$public/index.php" "$backup/index.php"
crontab -l > "$backup/cron.txt"
grep -q "pharmasis-releases/$old" "$backup/cron.txt"
git archive "$sha" | tar --exclude=tests --exclude=phpunit.xml --exclude=resources/private-design --exclude=storage -xf - -C "$release"
test ! -e "$release/.env"
cmp -s "$prev/composer.lock" "$release/composer.lock"
cp -a "$prev/vendor" "$release/vendor"
install -m 0600 "$prev/.env" "$release/.env"
cmp -s "$prev/.env" "$release/.env"
cp -a "$prev/storage" "$release/storage"
test ! -L "$release/storage/framework/views"
for path in storage/app storage/logs storage/framework/sessions storage/framework/cache/data; do
  test "$(readlink -f "$prev/$path")" = "$(readlink -f "$release/$path")"
done
cd "$release"
"$php" -l app/Services/AiSimplifierService.php
"$php" -l app/Http/Controllers/Api/AiController.php
"$php" -l config/pharmasis_drug_reference.php
"$php" artisan config:cache
"$php" artisan route:cache
"$php" artisan view:cache
"$php" artisan pharmasis:release-check --phase post --stage-live
test ! -e "$release/tests"
test ! -e "$release/resources/private-design"
test -s "$release/public/js/pharmasis-drug-reference.js"
cmp -s "$backup/index.php" "$public/index.php"
crontab -l | cmp -s "$backup/cron.txt" -
sed "s/pharmasis-releases\/$old/pharmasis-releases\/$new/g" "$backup/index.php" > "$backup/next-index.php"
sed "s/pharmasis-releases\/$old/pharmasis-releases\/$new/g" "$backup/cron.txt" > "$backup/next-cron.txt"
test "$(grep -c "pharmasis-releases/$new" "$backup/next-index.php")" = 3
grep -q "pharmasis-releases/$new" "$backup/next-cron.txt"
"$php" -l "$backup/next-index.php"
install -m 0644 "$release/public/js/pharmasis-drug-reference.js" "$public/js/.pharmasis-drug-reference.next"
mv -f "$public/js/.pharmasis-drug-reference.next" "$public/js/pharmasis-drug-reference.js"
install -m 0644 "$backup/next-index.php" "$public/.index.next"
rollback() {
  install -m 0644 "$backup/index.php" "$public/.index.rollback"
  mv -f "$public/.index.rollback" "$public/index.php"
  crontab "$backup/cron.txt"
  echo ROLLED_BACK
}
trap 'rollback' ERR
mv -f "$public/.index.next" "$public/index.php"
crontab "$backup/next-cron.txt"
curl -fsS --max-time 25 'https://pharmasis.biz.id/drugs/8fcb5172-c107-461b-bbc2-d89033909bc8?lang=id' > "$backup/smoke.html"
grep -q 'data-ref-global-status' "$backup/smoke.html"
grep -q 'pharmasis-drug-reference.js' "$backup/smoke.html"
curl -fsS --max-time 15 'https://pharmasis.biz.id/js/pharmasis-drug-reference.js' | cmp -s "$release/public/js/pharmasis-drug-reference.js" -
curl -fsS --max-time 20 'https://pharmasis.biz.id/?lang=id' > "$backup/home.html"
grep -q 'healthcare-partnerships' "$backup/home.html"
test "$(grep -c "pharmasis-releases/$new" "$public/index.php")" = 3
crontab -l | cmp -s "$backup/next-cron.txt" -
trap - ERR
echo "RELEASE_ACTIVE $new PUBLIC_OK"
