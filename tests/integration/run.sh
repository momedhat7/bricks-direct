#!/bin/bash
# Integration tests against a real Bricks 2.4+ site. Use a local or staging copy, never a live site.
# They create draft pages titled "bx selftest (delete me)" and delete them at the end.
#
#   tests/integration/run.sh <wp command...>
#   tests/integration/run.sh scripts/local-wp.sh my-site
#   tests/integration/run.sh wp --path=/var/www/site
set -u
[ $# -gt 0 ] || { echo "usage: run.sh <wp command...>"; exit 2; }
WP=("$@")
HERE=$(cd "$(dirname "$0")" && pwd); S=$(cd "$HERE/../../scripts" && pwd)
export BX_TEST_DIR; BX_TEST_DIR=$(mktemp -d)
pass=0; fail=0

tally() { while IFS= read -r l; do case "$l" in PASS*) pass=$((pass + 1)); echo "  $l" ;; FAIL*) fail=$((fail + 1)); echo "  $l" ;; Error:*|*Fatal*) fail=$((fail + 1)); echo "  FAIL $l" ;; esac; done; }
run() { echo "== $1"; shift; tally < <("${WP[@]}" "$@" 2>&1); }
# expect_stop <name> <pattern> <wp args...>: the command must exit non-zero with <pattern> in its output
expect_stop() {
	local name=$1 pat=$2 out code; shift 2
	out=$("${WP[@]}" "$@" 2>&1); code=$?
	if [ $code -ne 0 ] && grep -q -- "$pat" <<<"$out"; then pass=$((pass + 1)); echo "  PASS $name"
	else fail=$((fail + 1)); echo "  FAIL $name (exit $code)"; tail -5 <<<"$out" | sed 's/^/      /'; fi
}
# expect_out <name> <pattern> <wp args...>: the command must exit 0 with <pattern> in its output
expect_out() {
	local name=$1 pat=$2 out code; shift 2
	out=$("${WP[@]}" "$@" 2>&1); code=$?
	if [ $code -eq 0 ] && grep -q -- "$pat" <<<"$out"; then pass=$((pass + 1)); echo "  PASS $name"
	else fail=$((fail + 1)); echo "  FAIL $name (exit $code)"; tail -5 <<<"$out" | sed 's/^/      /'; fi
}

echo "Site: $("${WP[@]}" eval 'echo home_url(), " | Bricks ", defined("BRICKS_VERSION") ? BRICKS_VERSION : "missing";' 2>&1 | tail -1)"
run "setup" eval-file "$HERE/10-setup.php"
POST=$(cat "$BX_TEST_DIR/post" 2>/dev/null) || { echo "setup failed"; exit 1; }
run "tree helpers and saving" eval-file "$HERE/20-tree.php"
echo "== safety"
expect_stop "compare-and-swap refuses to overwrite a newer save" "changed in the database" eval-file "$HERE/30-cas.php"
run "  (state after)" eval-file "$HERE/31-cas-after.php"
expect_stop "an open builder stops the save" "open in the builder" eval-file "$HERE/40-lock.php"
run "  (force=1)" eval-file "$HERE/40-lock.php" force=1
export BX_ASSUME_LIVE=1
expect_stop "a live site needs confirm=production" "looks like a live site" eval-file "$HERE/50-live.php"
run "  (confirm=production)" eval-file "$HERE/50-live.php" confirm=production
if "${WP[@]}" eval-file "$S/ability.php" describe update-element >/dev/null 2>&1; then
	expect_stop "abilities that write are guarded on a live site too" "looks like a live site" eval-file "$S/ability.php" run update-element "{\"postId\":$POST,\"elementId\":\"x\",\"settings\":{}}"
else
	echo "  skip: no bricks/update-element ability on this site (off under Bricks > Settings > AI?), so its live-site guard cannot be exercised"
fi
unset BX_ASSUME_LIVE
run "dry run" eval-file "$HERE/60-dry.php" dry=1
run "rendered-page check" eval-file "$HERE/70-verify.php"
run "diff" eval-file "$HERE/80-diff.php"
run "recipes" eval-file "$HERE/85-recipes.php"
echo "== checks from the Academy review"
run "  fixtures, custom selectors, draft check" eval-file "$HERE/88-academy.php"
L="$S/lint.php"
expect_out  "lint: code signed on this site passes" "0 errors" eval-file "$L" file "$BX_TEST_DIR/lint-signed-ok.json"
expect_stop "lint: an invalid code signature is an error" "INVALID signature" eval-file "$L" file "$BX_TEST_DIR/lint-signed-bad.json"
expect_stop "lint: unsigned SVG code is an error" "SVG code without a signature" eval-file "$L" file "$BX_TEST_DIR/lint-svg-unsigned.json"
expect_stop "lint: a query editor signed elsewhere is an error" "query editor has an INVALID signature" eval-file "$L" file "$BX_TEST_DIR/lint-query-bad.json"
expect_out  "lint: a custom tag Bricks will not render is flagged" "custom tag <form> is not allowed" eval-file "$L" file "$BX_TEST_DIR/lint-tag.json"
expect_out  "lint: a link type Bricks does not render is flagged" "is not one Bricks renders" eval-file "$L" file "$BX_TEST_DIR/lint-link.json"
expect_out  "lint: {echo:} outside the allow-list is flagged" "bx_selftest_not_allowed is allowed through" eval-file "$L" file "$BX_TEST_DIR/lint-echo.json"
expect_stop "lint: custom selectors are checked (token + shape)" "needs id, selector and settings" eval-file "$L" file "$BX_TEST_DIR/lint-selectors.json"
expect_out  "lint: classes carried in clipboard JSON count as present" "0 errors" eval-file "$L" file "$BX_TEST_DIR/lint-clipboard.json"
expect_stop "lint: a class that is neither on the site nor in the clipboard is an error" "does not exist" eval-file "$L" file "$BX_TEST_DIR/lint-clipboard-missing.json"
expect_out  "lint: a Toggle without a selector next to an Offcanvas" "opens the FIRST Offcanvas" eval-file "$L" file "$BX_TEST_DIR/lint-pitfalls.json"
expect_out  "lint: two \"Is main query\" loops" "query loops are marked" eval-file "$L" file "$BX_TEST_DIR/lint-pitfalls.json"
echo "== native controls"
run "  setup" eval-file "$HERE/91-native-prepare.php"
NPOST=$(cat "$BX_TEST_DIR/native-post" 2>/dev/null)
expect_out  "lint: page CSS that styles the page points to bricks native" "native controls first" eval-file "$L" "$NPOST"
expect_out  "native: report first, nothing written" "REPORT ONLY" eval-file "$S/native.php" "$NPOST"
expect_out  "native: apply" "Next: bricks lint" eval-file "$S/native.php" "$NPOST" apply
expect_out  "native: class mode" "native _padding" eval-file "$S/native.php" class:bx-selftest-n-btn apply as=button
run "  (results)" eval-file "$HERE/92-native-check.php"
expect_out  "native: the converted page lints without errors" " 0 errors" eval-file "$L" "$NPOST"
run "drafts and global history (2.5)" eval-file "$HERE/89-drafts.php"
run "  (history, read after the writing process ended)" eval-file "$HERE/90-history-check.php"
echo "== command-line tools"
expect_out "dump.php outlines the page" "heading" eval-file "$S/dump.php" "$POST"
expect_out "dump.php site summary" "CSS loading" eval-file "$S/dump.php" site
expect_out "schema.php reads controls from this Bricks" "_padding" eval-file "$S/schema.php" heading padding
expect_out "diff.php reports changes since a backup" "changes since the backup" eval-file "$S/diff.php" "$BX_TEST_DIR/tree-backup.json.gz"
expect_out "verify.php passes a clean page" "PASS" eval-file "$S/verify.php" "$POST"
expect_out "ability.php status" "abilities registered" eval-file "$S/ability.php" status
echo "== push package"
PREP=$("${WP[@]}" eval-file "$HERE/95-push-prepare.php" 2>&1); ADD=$(sed -n 's/^ADD=//p' <<<"$PREP")
[ -n "$ADD" ] && { pass=$((pass + 1)); echo "  PASS push: dev changes made"; } || { fail=$((fail + 1)); echo "  FAIL push: prepare"; tail -5 <<<"$PREP"; }
HOME_URL=$("${WP[@]}" option get home 2>&1 | tail -1)
expect_out "build-push packages page + new posts" "package:" eval-file "$S/build-push.php" "$BX_TEST_DIR/push-backup.json.gz" "$BX_TEST_DIR/out" bx-selftest "$HOME_URL" "add=$ADD"
expect_out "build-push for another site" "package:" eval-file "$S/build-push.php" "$BX_TEST_DIR/push-backup.json.gz" "$BX_TEST_DIR/out2" bx-guardtest https://elsewhere.example "add=$ADD"
DEVHOST=$(sed -E 's#^https?://([^/]+).*#\1#' <<<"$HOME_URL")
expect_out "build-push with a host swap (dev host -> target host)" "package:" eval-file "$S/build-push.php" "$BX_TEST_DIR/push-backup.json.gz" "$BX_TEST_DIR/out3" bx-swaptest https://swapped.example "$DEVHOST" swapped.example "add=$ADD"
expect_out "build-push: only= keeps the posts named in add=" "bx selftest new page (" eval-file "$S/build-push.php" "$BX_TEST_DIR/push-backup.json.gz" "$BX_TEST_DIR/out4" bx-onlytest "$HOME_URL" "only=post:$POST:_bricks_page_content_2" "add=$ADD"
run "  (target state)" eval-file "$HERE/96-push-target.php"
run "  (apply on target)" eval-file "$HERE/97-push-apply.php"
run "  (wrong-site guard)" eval-file "$HERE/98-push-guard.php"
echo "== template library (Wireframes, Design sets)"
if "${WP[@]}" eval-file "$S/library.php" list wireframes hero-section-01 >/dev/null 2>&1; then
	run "  back up shared data" eval-file "$HERE/86-library-backup.php"
	expect_out "library: lists Bricks' own templates" "hero-section-01" eval-file "$S/library.php" list wireframes hero
	expect_out "library: show prints the outline and what the site lacks" "variables used" eval-file "$S/library.php" show hero-section-01
	expect_out "library: dry run plans and writes nothing" "DRY RUN" eval-file "$S/library.php" insert hero-section-01 "$POST" route=direct dry=1
	expect_out "library: direct insert passes the render check" "content: PASS" eval-file "$S/library.php" insert hero-section-01 "$POST" route=direct position=start
	expect_out "library: the result lints without errors" " 0 errors" eval-file "$S/lint.php" "$POST"
	run "  restore shared data" eval-file "$HERE/86-library-restore.php"
else
	echo "  skip: this site cannot load Bricks' template library (license or network)"
fi
run "cleanup" eval-file "$HERE/99-cleanup.php"
rm -rf "${BX_TEST_DIR:?}"
echo
echo "$pass passed, $fail failed"
[ "$fail" -eq 0 ]
