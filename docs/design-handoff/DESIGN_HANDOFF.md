# Edukasi Hukum: FigCraft Design Handoff

## Source of truth

- Native design file: `Untitled.figcraft`
- Document name inside file: `Untitled`
- Format: FigCraft document archive
- Pages in document: 10
- Nodes in document: 2,269
- The archive contains `document.json`, a thumbnail, and two version snapshots.
- `imageIndex` is empty. The current design uses vector/shape/text elements and does not embed raster image assets.

Use the native `.figcraft` file as the design source where the receiving environment can inspect it. Use this handoff as a readable implementation specification. Do not invent design values where the native file gives exact values.

## Visual direction

Pure black editorial, Swiss Modernist, minimalist academic. It should feel like an independent legal publication or academic reading platform. The design is typography-led and intentionally uses very few decorative elements and no raster photography.

## Exact color tokens

| Token | Hex | Intended use |
|---|---|---|
| `color/bg` | `#080808` | Main page background |
| `color/bg-secondary` | `#101010` | Alternating section background |
| `color/surface` | `#171717` | Raised surfaces and input fill |
| `color/text` | `#F5F5F5` | Primary text |
| `color/text-secondary` | `#A3A3A3` | Secondary text |
| `color/text-muted` | `#737373` | Muted metadata |
| `color/border` | `#292929` | Thin borders/dividers |
| `color/gold` | `#B99555` | Restrained accent only |
| `color/error` | `#B4574E` | Form error state only |
| `color/success` | `#7D9471` | Form success state only |

Other visible neutral values such as `#C7C7C7`, `#4A4A4A`, `#262626`, `#0C0C0C`, and `#141414` occur in some individual components. Preserve them only where needed to match the actual component state; do not expand the palette unnecessarily.

## Typography tokens

| Style | Font | Weight/style | Size | Line height | Letter spacing |
|---|---|---|---:|---:|---:|
| Display | Newsreader | Regular | 76 px | 78 px | -1.5 px |
| H1 | Newsreader | Regular | 56 px | 62 px | -1 px |
| H2 | Newsreader | Regular | 38 px | 46 px | -0.5 px |
| H3 | Newsreader | Regular | 28 px | 38 px | 0 |
| H4 | Newsreader | Regular | 22 px | 30 px | 0 |
| Lead | Plus Jakarta Sans | Regular | 18 px | 31 px | 0 |
| Body | Plus Jakarta Sans | Regular | 16 px | 28 px | 0 |
| Meta | Plus Jakarta Sans | Medium, uppercase | 11 px | 16 px | 1.8 px |
| Quote | Newsreader | Italic | 26 px | 38 px | 0 |

Load and use these font families in the WordPress theme. Do not rely on fallback fonts.

## Spacing tokens

The FigCraft variable collection defines the following spacing values in pixels:

`4, 8, 12, 16, 24, 32, 48, 64, 96, 128`.

Use these as the spacing scale. Match component-specific gaps and padding to the native design where available.

## Responsive grid and breakpoints

| Viewport | Outer margin | Columns | Gutter | Content width |
|---|---:|---:|---:|---:|
| Desktop 1440 | 120 px | 12 | 24 px | 1200 px |
| Laptop 1024 | 64 px | 12 | 24 px | 896 px |
| Tablet 768 | 40 px | 8 | 24 px | 688 px |
| Mobile 390 | 20 px | 4 | 16 px | 350 px |

Behavior specified in the design system:

- Below 1024 px, replace desktop navigation links with the full mobile/tablet menu.
- Indicate active navigation through text color, not a filled background.
- A three-column article grid becomes one column on mobile.
- Two-column forms become one column on mobile.
- Form buttons become full-width on mobile.
- Display and H1 typography step down by two levels on mobile.
- Body text remains 16 px / 28 px for reading comfort.

## Page inventory and available frames

The native file contains these ten pages:

1. `00 · Cover`
2. `01 · Design System`
3. `02 · Beranda`
4. `03 · Bedah Kasus`
5. `04 · Belajar dari Kasus`
6. `05 · Detail Artikel`
7. `06 · Detail Kasus`
8. `07 · Media`
9. `08 · Diskusi & Agenda`
10. `09 · Kontak & Kirim Kasus`

Frame inventory:

| Page | Frame | Dimensions |
|---|---|---:|
| Cover | Cover / 1440 | 1440 × 1024 |
| Beranda | Beranda / Desktop 1440 | 1440 × 2616 |
| Beranda | Beranda / Tablet 768 | 768 × 2139 |
| Beranda | Beranda / Mobile 390 | 390 × 2769 |
| Beranda | Menu / Open | 350 × 640 |
| Bedah Kasus | Bedah Kasus / Desktop 1440 | 1440 × 1827 |
| Belajar dari Kasus | Belajar dari Kasus / Desktop 1440 | 1440 × 1536 |
| Detail Artikel | Detail Artikel / Desktop 1440 | 1440 × 2437 |
| Detail Artikel | Detail Artikel / Mobile 390 | 390 × 2648 |
| Detail Kasus | Detail Kasus / Desktop 1440 | 1440 × 2548 |
| Media | Media / Desktop 1440 | 1440 × 1793 |
| Diskusi & Agenda | Diskusi & Agenda / Desktop 1440 | 1440 × 1916 |
| Kontak & Kirim Kasus | Kontak / Desktop 1440 | 1440 × 1771 |
| Kontak & Kirim Kasus | Kontak / Mobile 390 | 390 × 2140 |

Important responsive coverage note: explicit tablet frames exist for the homepage only. Explicit mobile frames exist for Beranda, Detail Artikel, and Kontak. The other content pages currently have desktop frames only. Implement responsive tablet/mobile behavior for those pages using the design-system grid and behavior rules above, but do not claim those layouts were explicitly supplied in FigCraft.

## FigCraft document organization note

The page named `01 · Design System` currently has no direct child frames in the document structure. The actual `DS · Foundations` frame is stored under the page `09 · Kontak & Kirim Kasus`. The document also includes a separate `TEST` frame on that page. Treat `DS · Foundations` as the authoritative design-system reference and treat `TEST` as an auxiliary artifact, not a production website section.

## Content and WordPress integration rules

The design contains sample article, case, discussion, and agenda text for layout demonstration. These labels and examples must not automatically become production content.

For WordPress implementation:

- Use real WordPress Posts for article listings and article detail pages.
- Preserve the existing homepage integration that displays up to three latest published posts.
- Preserve nine posts per page in Belajar dari Kasus.
- Use the existing CPT and taxonomy for cases. Do not create duplicates.
- Preserve the existing media, discussion, and agenda data structures where they already exist.
- Keep draft, private, and pending posts hidden from public visitors.
- Connect the contact and case-submission presentation to the existing `edukasi-hukum-core` plugin handlers.
- Do not hardcode sample case/article content from the design file as production content.

## WordPress project constraints

- Existing theme: `wp-content/themes/edukasi-hukum/`
- Existing plugin: `wp-content/plugins/edukasi-hukum-core/`
- Platform: WordPress Block Theme / Full Site Editing
- Local URL: `http://localhost/cms/`
- Repository: `4fterhours/cmskelompok12`

Prefer presentation-layer changes in the existing theme. Preserve all existing CPTs, taxonomies, database tables, polling, form validation, private submission storage, moderation, dashboard behavior, permalinks, pagination, and WordPress Posts integration. Do not rebuild the site using React/Next.js or create a separate frontend application.

## Implementation acceptance criteria

1. The desktop WordPress pages visually match the supplied desktop frames in layout, proportions, typography, spacing, color, borders, and alignment.
2. Explicit mobile frames are followed closely for Beranda, Detail Artikel, and Kontak.
3. Other pages receive responsive layouts consistent with the defined grid and behavior rules.
4. The site remains image-light. The source document has no embedded raster image assets.
5. All live content is dynamic from the existing WordPress data sources.
6. Existing plugin/backend functionality remains intact.
7. Changes are implemented on a dedicated Git branch and delivered as a separate Pull Request. Do not merge without approval.
8. Only report tests that were actually run.
