# FigCraft frontend implementation

This document records the presentation-layer implementation for the Edukasi Hukum block theme. The source of visual truth remains `docs/design-handoff/DESIGN_HANDOFF.md` and `docs/design-handoff/Untitled.figcraft` in the repository root.

## Theme scope

- Full Site Editing remains the rendering system; no alternate frontend framework was introduced.
- `theme.json` and `assets/css/eh-styles.css` provide the dark editorial palette, Newsreader and Plus Jakarta Sans local fonts, spacing, typography, focus states, responsive layouts, and reduced-motion support.
- `parts/header.html` and `parts/footer.html` continue to render the PHP block patterns `header-bar.php` and `footer-columns.php`.
- `templates/front-page.html` composes the homepage from patterns. Its article loop is limited to the three newest published WordPress posts.
- `page-bedah-kasus` queries the existing `kasus` post type, displays `bidang_hukum`, paginates by nine, and has an empty state.
- `page-belajar-dari-kasus` queries published posts newest-first, displays the registered `topik` taxonomy, paginates by nine, and retains the site's existing educational explanations.
- `page-media` queries `media-edukasi`, displays `jenis_media`, paginates by nine, and has an empty state.
- `page-diskusi-agenda` queries `agenda` newest-first, paginates by nine, and keeps the existing local-only polling and private question submission flow.
- `single-post.html` and `single-kasus.html` render dynamic article/case title, taxonomy, metadata, featured image and post body. The case detail is now served by a post-type-specific FSE template.
- `page-kontak-kirim-kasus` continues to use the existing `[eh_case_form]` shortcode and privacy/moderation copy. Form processing, nonce, validation and consent logic are not reimplemented in the theme.

Taxonomy links are native WordPress term links rather than a new JavaScript filtering or storage layer. Only public WordPress posts are queried; empty archive states are presented where applicable. No demo FigCraft cards or decorative stock imagery were added.

## Validation performed

Validated with PHP WebAssembly CLI, Node.js and Python in the repository workspace:

- PHP syntax lint across all PHP files in the theme and existing core plugin.
- Parse/serialization checks for PHP patterns, JSON block attributes, template/part delimiters, theme JSON and CSS syntax.
- `tests/check-public-pages.py` — block structure, navigation, subdirectory-safe URLs, fragments, and safe page content.
- `tests/test-dynamic-posts.py` — newest-first posts, three-post home preview, nine-post learning archive, pagination and card fields.
- `tests/local-poll.test.cjs` — 9 local polling tests, including storage errors, tampered values, cross-tab changes and no-JavaScript fallback.
- `tests/test-case-form.php`, `tests/test-question-form.php`, and the plugin's admin-dashboard, case-submission and question-submission tests.
- `git diff --check`.

The PHP unit tests use isolated WordPress stubs, and the public-page check renders theme patterns; neither constitutes a full WordPress/database integration run. A live browser/WordPress visual check was not available in this workspace. Validate the rendered theme at 1440, 1024, 768 and 390 px, and verify live queries/permalinks on the deployment's WordPress installation before release.

## Backend boundary

No plugin, database, schema, content, or backend implementation files were changed. Existing form handling, validation, moderation, privacy and localStorage polling remain owned by the existing integration code.
