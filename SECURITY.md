# Security

## What this skill writes

- **Post meta:** `_bricks_page_content_2`, `_bricks_page_header_2`, `_bricks_page_footer_2`, `_bricks_page_settings`, `_bricks_template_*`, `_bricks_editor_mode`.
- **Options:** `bricks_global_classes` and the other `bricks_*` design options, only when a task changes them.
- **Revisions:** a WordPress revision before each post write.
- **Push plugin:** one backup option (`<slug>_backup`) on the target, removed by Undo.
- **Ability writes:** done by Bricks itself, with its own revisions and journals.

## Guards

- **Live sites:** a production environment type with a public host name needs `confirm=production` for any write, through either route. Prefer working on a copy and shipping with the push plugin.
- **Concurrent edits:** compare-and-swap against the value read, and a refusal while `_edit_lock` shows the post open in an editor.
- **Push plugin:** it runs only on the site URL it was built for, needs `manage_options` and a nonce, and writes in one transaction.
- **No code execution:** the skill never enables `execute-php`, `BRICKS_ENABLE_PHP_ABILITIES` or code signing. WP-CLI already runs PHP with the operator's rights. Treat any task script as code, and read it before running it.

## Privacy

Tools that read users print ids only. Form submissions are personal data, and the skill tells agents not to print or export them unless asked.

## Reporting

Open a private security advisory on GitHub (Security › Report a vulnerability). Please don't file public issues for vulnerabilities.
