#!/bin/bash
# Installs every pattern on throwaway pages/templates of a real Bricks 2.4+ site (local or staging copy) and checks:
# lint (no errors), the post-save render check, axe accessibility (no serious/critical issues) and no horizontal
# overflow at 375/768/1280 px. Removes everything it created, including pattern classes that did not exist before.
#
#   tests/patterns/run.sh <bricks target>      e.g. tests/patterns/run.sh local:my-site
set -u
T=${1:?usage: run.sh <bricks target>}
HERE=$(cd "$(dirname "$0")" && pwd); B="$HERE/../../scripts/bricks"; A11Y="$HERE/../../scripts/a11y.js"
export BLOCK=${BLOCK:-'elfsight|googletag|google-analytics|facebook|hotjar'}
h() { "$B" -t "$T" run "$HERE/helper.php" "$@" 2>&1 | tail -1; }
pass=0; fail=0
ok() { if [ "$1" = 0 ]; then pass=$((pass + 1)); echo "  PASS $2"; else fail=$((fail + 1)); echo "  FAIL $2"; fi; }
BEFORE=$(h classes)
for name in $("$B" -t "$T" pattern list 2>/dev/null | awk '{print $1}'); do
	type=$("$B" -t "$T" pattern list 2>/dev/null | awk -v n="$name" '$1 == n {print $2}')
	echo "== $name ($type)"
	read -r PAGE URL <<<"$(h page "$name")"
	if [ "$type" = section ]; then
		out=$("$B" -t "$T" pattern "$name" "$PAGE" 2>&1); root=$(sed -n 's/.* as \([a-z0-9]\{6\}\)$/\1/p' <<<"$out"); target=$PAGE; scope="#brxe-$root"
		grep -q "verify post $PAGE content: PASS" <<<"$out"; ok $? "installed and the page renders cleanly"
	else
		out=$("$B" -t "$T" pattern "$name" new "bx selftest $name" 2>&1); target=$(sed -n 's/^created draft [a-z]* template \([0-9]*\).*/\1/p' <<<"$out")
		[ -n "$target" ]; ok $? "template created"; h attach "$target" "$PAGE" >/dev/null
		root=$("$B" -t "$T" dump "$target" "$([ "$type" = popup ] && echo content || echo "$type")" 2>/dev/null | sed -n '2s/^[a-z-]* \([a-z0-9]\{6\}\).*/\1/p'); scope="#brxe-$root"
		[ "$(h html "$URL" "brxe-$root")" = FOUND ]; ok $? "renders on a page its conditions match"
	fi
	# semantics carried over from Bricks' own templates (references/structure.md)
	case $name in
		features|pricing|team|blog-loop) [ "$(h match "$URL" '<ul[^>]*bxp-list-none[^>]*>\s*<li')" = FOUND ]; ok $? "cards are a list (ul.bxp-list-none > li)" ;;
		footer) [ "$(h match "$URL" '<ul[^>]*bxp-footer__links[^>]*>\s*<li')" = FOUND ]; ok $? "footer links are a list" ;;
		faq) [ "$(h match "$URL" '<i[^>]*aria-hidden="true"|<svg[^>]*aria-hidden="true"')" = FOUND ]; ok $? "accordion icons are hidden from screen readers" ;;
	esac
	if [ "$name" = blog-loop ]; then
		[ "$(h match "$URL" 'bxp-stretched-link[^"]*"[^>]*>\s*<a[^>]*href=')" = FOUND ]; ok $? "whole-card link: the stretched title link has an href"
		if [ "$(h match "$URL" 'class="[^"]*bxp-post__img')" = FOUND ]; then [ "$(h match "$URL" '<figure[^>]*bxp-post__img')" = FOUND ]; ok $? "post image is a figure"; fi
	fi
	"$B" -t "$T" lint "$target" >/tmp/bx-lint.$$ 2>&1; ok $? "lint: no errors"; grep -E "warn" /tmp/bx-lint.$$ | sed 's/^/      /' | head -5
	if [ "$type" != popup ]; then
		node "$A11Y" "$URL" 375,768,1280 "$scope" >/tmp/bx-a11y.$$ 2>&1; ok $? "accessibility and overflow at 375/768/1280"; grep -vE "^[0-9]+px: 0 serious/critical, 0 minor$" /tmp/bx-a11y.$$ | head -6 | sed 's/^/      /'
	fi
done
rm -f /tmp/bx-lint.$$ /tmp/bx-a11y.$$
h cleanup "$BEFORE" >/dev/null
echo; echo "$pass passed, $fail failed"
[ "$fail" -eq 0 ]
