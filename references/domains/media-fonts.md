# Media, icons and fonts

## Images

- **Route A:** `upload-media` (from a URL or file), `find-media`, `delete-media`; 2.5: `optimize-media`.
- **Route B:** `wp media import <file-or-url> --porcelain --title="…" --alt="…"` prints the new attachment id.
  - Image setting: `'image' => [ 'id' => <attachment id>, 'url' => '<full url>', 'size' => 'full|large|…' ]`.
  - An external image `[ 'url' => '…', 'external' => true ]` gets no srcset and no media-library alt. Prefer attachments.
- **Alt text:** set it in the media library, which every use picks up, or per element with `altText`. Purely decorative images get an empty alt. `lint.php` lists images without alt.
- **SVG:** upload only from trusted sources. Bricks allows SVG uploads only for roles granted the capability (`wp cap add administrator bricks_upload_svg`). Use an `image` or `svg` element, not inline `<svg>` in text.
- **Sizes:** use the right size for the slot. `full` on a 300 px card costs every visitor.

## Icons

- Route A: `list-icon-sets`, `set-disabled-icon-sets`, `list-custom-icons`, `upload-custom-icon`, `create-custom-icon-set`.
- Icon setting shape: `[ 'library' => 'themify|ionicons|fontawesomeSolid|fontawesomeBrands|…', 'icon' => '…' ]`, or an SVG with an attachment id. Copy from an existing element (`capture.php icon`) rather than guessing the class names.
- Disabling unused icon sets reduces CSS.

## Fonts

- Route A: `list-custom-fonts`, `get-custom-font`, `create-custom-font`, `update-custom-font`, `upload-custom-font-file` (8 MB per file).
- Native typography stores a single family, `font-family: 'Inter'` or `custom_font_<id>`. Never store a comma-separated stack there: it becomes one quoted name that matches nothing.
- Prefer self-hosted fonts. 2.5 stores imported Google fonts outside the media library by default.
- Route B has no safe direct path for font files. Use route A or the admin screen.
