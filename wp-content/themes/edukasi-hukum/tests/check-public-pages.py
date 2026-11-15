#!/usr/bin/env python3
"""Static checks for FigCraft FSE templates, dynamic sources and public markup."""
import json
import re
from pathlib import Path

THEME = Path(__file__).resolve().parents[1]
SLUGS = ('bedah-kasus', 'belajar-dari-kasus', 'media', 'diskusi-agenda', 'kontak-kirim-kasus')
BLOCK = re.compile(r'<!--\s*(/?)wp:([a-z0-9-]+)(?:\s+(\{.*?\}))?\s*(/?)-->')


def inspect_blocks(text, name):
    stack = []
    for match in BLOCK.finditer(text):
        closing, block, attrs, self_closing = match.groups()
        if attrs:
            json.loads(attrs)
        if closing:
            assert stack and stack.pop() == block, f'{name}: unexpected closing {block}'
        elif not self_closing:
            stack.append(block)
    assert not stack, f'{name}: unclosed blocks {stack}'


settings = json.loads((THEME / 'theme.json').read_text(encoding='utf-8'))
assert settings['version'] == 3
colors = {entry['slug']: entry['color'] for entry in settings['settings']['color']['palette']}
assert colors['bg'] == '#080808' and colors['gold'] == '#B99555'
fonts = {entry['slug']: entry['fontFamily'] for entry in settings['settings']['typography']['fontFamilies']}
assert 'Newsreader' in fonts['heading'] and 'Plus Jakarta Sans' in fonts['body']
for file in list((THEME / 'templates').glob('*.html')) + list((THEME / 'parts').glob('*.html')):
    text = file.read_text(encoding='utf-8')
    inspect_blocks(text, str(file.relative_to(THEME)))
    if file.parent.name == 'templates':
        assert '"slug":"header"' in text and '"slug":"footer"' in text

patterns = {file.stem: file.read_text(encoding='utf-8') for file in (THEME / 'patterns').glob('*.php')}
for name, text in patterns.items():
    inspect_blocks(text, name)

header = patterns['header-bar']
nav_blocks = re.findall(r'<!--\s*wp:navigation-link\s+(\{.*?\})\s*/-->', header)
nav = [json.loads(item) for item in nav_blocks]
assert [item['label'] for item in nav] == ['Bedah Kasus', 'Belajar dari Kasus', 'Media', 'Diskusi', 'Tentang']
assert 'overlayMenu":"always"' in header
assert 'home_url( \'/bedah-kasus/\' )' in header

for slug, pattern in (
    ('bedah-kasus', 'halaman-bedah-kasus'),
    ('belajar-dari-kasus', 'halaman-belajar-dari-kasus'),
    ('media', 'halaman-media'),
    ('diskusi-agenda', 'halaman-diskusi-agenda'),
    ('kontak-kirim-kasus', 'halaman-kontak-kirim-kasus'),
):
    template = (THEME / 'templates' / f'page-{slug}.html').read_text(encoding='utf-8')
    assert f'edukasi-hukum/{pattern}' in template
    assert 'post-content' not in template
    assert 'eh-main' in template

# Public-facing listings are sourced from the existing WordPress content model.
queries = {
    'home latest three posts': (patterns['belajar'], 'post', 3),
    'home latest cases': (patterns['kasus-terbaru'], 'kasus', 3),
    'Bedah archive': (patterns['halaman-bedah-kasus'], 'kasus', 9),
    'Belajar archive': (patterns['halaman-belajar-dari-kasus'], 'post', 9),
    'Media archive': (patterns['halaman-media'], 'media-edukasi', 9),
    'Agenda archive': (patterns['halaman-diskusi-agenda'], 'agenda', 9),
}
for label, (text, post_type, per_page) in queries.items():
    matches = []
    for raw in re.findall(r'<!--\s*wp:query\s+(\{.*?\})\s*-->', text):
        query = json.loads(raw)['query']
        if query.get('postType') == post_type and query.get('perPage') == per_page:
            matches.append(query)
    assert matches, f'{label}: missing dynamic query for {post_type}, {per_page}/page'
    if post_type == 'post' and per_page in (3, 9):
        assert matches[0].get('order') == 'desc' and matches[0].get('orderBy') == 'date'
assert '"term":"bidang_hukum"' in patterns['kasus-terbaru']
assert '"term":"bidang_hukum"' in patterns['halaman-bedah-kasus']
assert '"term":"jenis_media"' in patterns['halaman-media']
assert 'query-pagination-numbers' in patterns['halaman-bedah-kasus']
assert 'query-pagination-numbers' in patterns['halaman-belajar-dari-kasus']
assert 'query-pagination-numbers' in patterns['halaman-media']
assert '[eh_case_form]' in patterns['halaman-kontak-kirim-kasus']
assert '[eh_question_form]' in patterns['halaman-diskusi-agenda']
assert 'eh-poll-status' in patterns['halaman-diskusi-agenda']

# No FigCraft sample article/case content is serialized into active pages.
for name in ('hero', 'belajar', 'kasus-terbaru', 'kasus-pilihan', 'cta',
             'halaman-bedah-kasus', 'halaman-belajar-dari-kasus', 'halaman-media',
             'halaman-diskusi-agenda', 'halaman-kontak-kirim-kasus'):
    text = patterns[name]
    for sample in ('Contoh Bedah:', 'Persetujuan yang tipis, retensi', 'Jual beli tanah warisan', 'Klinik hukum terbuka'):
        assert sample not in text, f'{name}: hard-coded FigCraft sample content found: {sample}'

css = (THEME / 'assets/css/eh-styles.css').read_text(encoding='utf-8')
assert '@font-face' in css and 'Newsreader' in css and 'Plus Jakarta Sans' in css
assert '@media (max-width: 1023px)' in css and '@media (max-width: 700px)' in css
assert 'prefers-reduced-motion' in css
assert '!important' not in css
print('PASS: theme tokens, FSE block delimiters, dynamic public queries, plugin shortcodes, and responsive rules')
