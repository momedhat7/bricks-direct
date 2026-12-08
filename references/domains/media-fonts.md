# Media, icons and fonts

## Images

- **Route A:** `upload-media` (from a URL or file), `find-media`, `delete-media`; 2.5: `optimize-media`.
- **Route B:** `wp media import <file-or-url> --porcelain --title="…" --alt="…"` prints the new attachment id.
  - Image setting: `'image' => [ 'id' => <attachment id>, 'url' => '<full url>', 'size' => 'full|large|…' ]`.
  - An external image `[ 'url' => '…', 'external' => true ]` gets no srcset and no media-library alt. Prefer attachments.
- **Alt text:** set it in the media library, which every use picks up, or per element with `altText`. Purely decorative images get an empty alt. `lint.php` lists images without alt.
- **SVG:** upload only from trusted sources. Bricks allows SVG uploads only for roles granted the capability (`wp cap add administrator bricks_upload_svg`). Use an `image` or `svg` element, not inline `<svg>` in text.
- **Sizes:** use the right size for the slot. `full` on a 300 px card costs every visitor.

## Loading (Academy, 2.5)

- WordPress 6.4+ images use native `loading="lazy"`. The JavaScript loader stays for backgrounds, background videos and iframes.
- Hero: set `loading: eager` on the Image or Logo. For a hero background, turn on **Preload** (fetch priority high) or **Disable lazy load** on that Section, Container, Block or Div.
- Page setting `disableLazyLoad`, or Bricks › Settings › Performance › Disable lazy loading, turns it off wholesale. The element checkbox then disappears.
- Dynamic backgrounds inside loops are not preloaded.
- Media Health in the 2.5 media browser lists missing alt text, broken files, missing sizes and oversized files.
- "Decorative" clears the stored alt but adds no `aria-hidden`.

## Icons

- Route A: `list-icon-sets`, `set-disabled-icon-sets`, `list-custom-icons`, `upload-custom-icon`, `create-custom-icon-set`.
- Icon setting shape: `[ 'library' => 'themify|ionicons|fontawesomeSolid|fontawesomeBrands|…', 'icon' => '…' ]`, or an SVG with an attachment id. Copy from an existing element (`capture.php icon`) rather than guessing the class names.
- Disabling unused icon sets reduces CSS.

## Fonts

- Route A: `list-custom-fonts`, `get-custom-font`, `create-custom-font`, `update-custom-font`, `upload-custom-font-file` (8 MB per file).
- Native typography stores a single family, `font-family: 'Inter'` or `custom_font_<id>`. Never store a comma-separated stack there: it becomes one quoted name that matches nothing.
- Prefer self-hosted fonts. 2.5 stores imported Google fonts outside the media library by default.
- Route B has no safe direct path for font files. Use route A or the admin screen.
- **Preloading** (Bricks › Settings › Performance › Preload custom fonts) works only when the family **and** the weight or style are set in the same typography control. An inherited family plus a local weight is not preloaded.
- A custom font with the same family name as a Google font wins; Bricks then doesn't load the Google one.
- Font saves in 2.5 need InnoDB tables.
