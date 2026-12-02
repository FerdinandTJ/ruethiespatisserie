#!/usr/bin/env bash
# Install outside public_html. Git/tar/curl run in Bash, never through PHP.
set -euo pipefail
umask 077
branch=${1:-}
request=${SSH_ORIGINAL_COMMAND:-}
if [[ ! "$branch" =~ ^(main|staging)$ ]] || [[ ! "$request" =~ ^deploy\ (main|staging)\ ([a-f0-9]{40})$ ]] || [[ "${BASH_REMATCH[1]:-}" != "$branch" ]]; then
  echo 'STOP: Only the assigned branch and exact commit are accepted.' >&2
  exit 1
fi
sha=${BASH_REMATCH[2]}
script_dir=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd -P)
base=$(dirname -- "$script_dir")
root="$base/public_html"
if [ "$branch" = staging ]; then root="$root/staging"; fi
if [ ! -d "$root/.git" ] || [ "$(cd -- "$root" && pwd -P)" != "$root" ]; then echo 'STOP: Expected hosting checkout missing.' >&2; exit 1; fi
php_cli=${HPANEL_PHP_CLI:-php}
helper="$script_dir/deploy-files.php"
command -v git tar curl flock "$php_cli" >/dev/null
exec 9> "$script_dir/deploy.lock"
flock -n 9 || { echo 'STOP: Another deployment is active.' >&2; exit 1; }
cd -- "$root"
test "$(git branch --show-current)" = "$branch"
test "$(git remote get-url origin)" = 'https://github.com/FerdinandTJ/ruethiespatisserie.git'
test -z "$(git diff --cached --name-only)"
git fetch --no-tags origin "$branch"
if [ "$(git rev-parse "origin/$branch")" != "$sha" ]; then echo 'STOP: Branch moved; use its newest successful CI run.' >&2; exit 1; fi
old_sha=$(git rev-parse HEAD)
git merge-base --is-ancestor "$old_sha" "$sha"
mkdir -p "$base/deploy-backups"
backup=$(mktemp -d "$base/deploy-backups/cd-$branch-$(date -u +%Y%m%d-%H%M%S)-XXXXXX")
chmod 700 "$backup"
changed=0
rollback() {
  result=$?
  trap - EXIT HUP INT TERM
  if [ "$result" -ne 0 ] && [ "$changed" -eq 1 ]; then
    if "$php_cli" "$helper" rollback "$root" "$backup" && git reset --mixed "$old_sha"; then
      echo 'Code rolled back; hosting CMS, accounts and orders retained.' >&2
    else
      echo "STOP: Automatic rollback failed; inspect private backup $backup" >&2
    fi
  fi
  exit "$result"
}
trap rollback EXIT
trap 'exit 130' HUP INT TERM
git ls-tree -rz "$old_sha" > "$backup/before.tree"
git ls-tree -rz "$sha" > "$backup/after.tree"
git diff --name-only -z > "$backup/dirty.paths"
"$php_cli" "$helper" plan "$root" "$backup" "$branch" "$old_sha" "$sha"
tar -czf "$backup/public.tar.gz" --exclude=./.git --exclude=./staging '--exclude=*.lock' -C "$root" .
private="$base/ruethies-data"
if [ "$branch" = staging ]; then private="$private-staging"; fi
if [ -d "$private" ]; then tar -czf "$backup/private.tar.gz" '--exclude=*.lock' -C "$private" .; fi
mkdir "$backup/candidate"
git archive "$sha" | tar -xf - -C "$backup/candidate"
changed=1
"$php_cli" "$helper" apply "$root" "$backup"
git reset --mixed "$sha"
"$php_cli" -l "$root/index.php"
host=ruethiespatisserie.com
if [ "$branch" = staging ]; then host="staging.$host"; fi
for path in / /menu/ /sitemap.xml; do
  status=$(curl --silent --show-error --max-time 20 --proto '=https' --output "$backup/smoke.body" --write-out '%{http_code}' "https://$host$path")
  if [ "$status" != 200 ]; then echo "STOP: HTTP smoke test failed: $path ($status)" >&2; exit 1; fi
  if [ "$path" = /sitemap.xml ]; then grep -q '<urlset' "$backup/smoke.body"; else grep -q '<html' "$backup/smoke.body"; fi
done
changed=0
printf 'DEPLOY OK: %s %s\nBackup: %s\n' "$branch" "$sha" "$backup"
