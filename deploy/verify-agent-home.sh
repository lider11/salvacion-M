#!/usr/bin/env bash
set -euo pipefail
base="${1:-https://salvacionm.site}"
base="${base%/}"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
checks=0

request() {
  curl -fsS --max-time 25 -D "$tmp/headers" -o "$tmp/body" "$@"
  grep -Eq '^HTTP/[^ ]+ 200([[:space:]]|$)' "$tmp/headers"
}
header() {
  grep -Ei "$1" "$tmp/headers" >/dev/null
}
pass() { checks=$((checks+1)); echo "OK: $1"; }

for accept in 'text/markdown' 'text/markdown; charset=utf-8' 'text/markdown;q=0.5, text/html;q=0.1'; do
  request -H "Accept: $accept" "$base/"
  header '^Content-Type:[[:space:]]*text/markdown([;[:space:]]|$)'
  header '^Vary:.*(^|[[:space:],])Accept([[:space:],]|$)'
  header '^Link:.*agent-home\.txt.*rel="alternate".*type="text/markdown"'
  header '^Link:.*llms\.txt'
  grep -q '^# Salvación M' "$tmp/body"
  pass "GET Markdown ($accept)"
done

for accept in 'text/html' '*/*' 'text/markdown;q=0, text/html' 'text/markdown;q=0.000, text/html' 'text/html, application/xhtml+xml, */*;q=0.8'; do
  request -H "Accept: $accept" "$base/"
  header '^Content-Type:[[:space:]]*text/html([;[:space:]]|$)'
  header '^Vary:.*(^|[[:space:],])Accept([[:space:],]|$)'
  header '^Link:.*agent-home\.txt'
  header '^Link:.*llms\.txt'
  grep -qi '<!doctype html>' "$tmp/body"
  pass "GET HTML ($accept)"
done

curl -fsSI --max-time 25 -H 'Accept: text/markdown' "$base/" >"$tmp/headers"
header '^Content-Type:[[:space:]]*text/markdown([;[:space:]]|$)'
header '^Vary:.*(^|[[:space:],])Accept([[:space:],]|$)'
header '^Link:.*llms\.txt'
pass 'HEAD Markdown'

request -H 'Accept: text/markdown' "$base/index.html"
header '^Content-Type:[[:space:]]*text/markdown([;[:space:]]|$)'
grep -q '^# Salvación M' "$tmp/body"
pass 'GET /index.html Markdown'

request "$base/agent-home.txt"
header '^Content-Type:[[:space:]]*text/markdown([;[:space:]]|$)'
cp "$tmp/body" "$tmp/alternate"
request -H 'Accept: text/markdown' "$base/"
cmp -s "$tmp/alternate" "$tmp/body"
pass 'Alternate equivale al inicio Markdown'

request "$base/llms.txt"
header '^Content-Type:[[:space:]]*text/plain([;[:space:]]|$)'
grep -q '/agent-home.txt' "$tmp/body"
pass 'llms.txt accesible con URL nueva'

request -H 'Accept: text/markdown' "$base/contact.html"
header '^Content-Type:[[:space:]]*text/html([;[:space:]]|$)'
pass 'La negociación no afecta otras páginas'

echo "$checks comprobaciones HTTP aprobadas."
