#!/bin/bash
# Run WP-CLI against a Local (Flywheel) site from any terminal, without Local's "Open site shell".
#
#   local-wp.sh <site> <wp args...>
#   local-wp.sh my-site eval 'echo BRICKS_VERSION;'
#   local-wp.sh . eval-file task.php          # "." = the Local site that contains the current folder
#
# <site> is a Local site name, id, folder name or path. The site must be started in Local:
# its MySQL socket only exists while it runs. Deprecation noise from PHP 8.4 is filtered out.

# macOS paths by default; on Linux or Windows (WSL) set LOCAL_DIR and LOCAL_WPCLI to Local's data folder and wp-cli.phar.
L="${LOCAL_DIR:-$HOME/Library/Application Support/Local}"
[ -f "$L/sites.json" ] || L="$HOME/.config/Local"
[ -f "$L/sites.json" ] || { echo "Local's sites.json was not found. Set LOCAL_DIR to Local's data folder." >&2; exit 2; }
q="$1"; shift

read -r id path ver < <(python3 - "$L/sites.json" "$q" "$PWD" <<'PY'
import json, os, sys
sites = json.load(open(sys.argv[1])); q = sys.argv[2].rstrip('/'); cwd = os.path.realpath(sys.argv[3])
for sid, s in sites.items():
    p = os.path.realpath(os.path.expanduser(s['path']))
    here = q == '.' and (cwd == p or cwd.startswith(p + os.sep))
    if here or q in (sid, s.get('name'), os.path.basename(p)) or os.path.realpath(os.path.expanduser(q)) == p:
        print(sid, p.replace(' ', '\x1f'), s['services']['php']['version']); break
PY
)
[ -n "$id" ] || { echo "No Local site matches '$q'." >&2; exit 2; }
path="${path//$'\x1f'/ }"

PHP=$(ls -d "$L/lightning-services/php-$ver"*/bin/*/bin/php 2>/dev/null | tail -1)
[ -x "$PHP" ] || PHP=$(ls -d "$L/lightning-services/"php-*/bin/*/bin/php 2>/dev/null | tail -1)
SOCK="$L/run/$id/mysql/mysqld.sock"
WPCLI="${LOCAL_WPCLI:-/Applications/Local.app/Contents/Resources/extraResources/bin/wp-cli/wp-cli.phar}"
[ -f "$WPCLI" ] || WPCLI=/opt/Local/resources/extraResources/bin/wp-cli/wp-cli.phar
[ -x "$PHP" ] || { echo "No Local PHP binary found under $L/lightning-services." >&2; exit 2; }
[ -S "$SOCK" ] || { echo "The Local site '$q' ($id) is not running: start it in Local first." >&2; exit 3; }
[ -f "$WPCLI" ] || { echo "Local's wp-cli.phar was not found at $WPCLI." >&2; exit 2; }

"$PHP" -d mysqli.default_socket="$SOCK" -d memory_limit=1024M "$WPCLI" --path="$path/app/public" "$@" 2>&1 \
  | grep -v -e '^Deprecated' -e '^PHP Deprecated' -e '^Warning: Undefined' -e 'CFPropertyListCreateFromXMLData'
exit "${PIPESTATUS[0]}"
