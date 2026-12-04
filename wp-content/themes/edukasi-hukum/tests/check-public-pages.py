#!/usr/bin/env python3
"""Static public-page checks; EH_PHP points to a PHP CLI (native or wasm)."""
import json
import os
import re
import subprocess
from html.parser import HTMLParser
from pathlib import Path
from urllib.parse import urlparse

THEME = Path(__file__).resolve().parents[1]
SLUGS = ('bedah-kasus', 'belajar-dari-kasus', 'media', 'diskusi-agenda', 'kontak-kirim-kasus')
PHP = os.environ.get('EH_PHP', 'php')
BLOCK = re.compile(r'<!--\s*(/?)wp:([a-z0-9-]+)(?:\s+(\{.*?\}))?\s*(/?)-->')

class Links(HTMLParser):
    def __init__(self):
        super().__init__()
        self.ids, self.links = set(), []
    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if 'id' in attrs:
            assert attrs['id'] not in self.ids, f'duplicate id: {attrs["id"]}'
            self.ids.add(attrs['id'])
        if tag == 'a' and 'href' in attrs:
            self.links.append(attrs['href'])

def blocks(text, name):
    stack = []
    for match in BLOCK.finditer(text):
        closing, block, attrs, selfclosing = match.groups()
        if attrs:
            json.loads(attrs)
        if closing:
            assert stack and stack.pop() == block, f'{name}: incorrect block closing {block}'
        elif not selfclosing:
            stack.append(block)
    assert not stack, f'{name}: unclosed blocks {stack}'

def render(path):
    code = ('function home_url($p){return "https://example.test/cms".$p;}'
            'function esc_url($u){return $u;} include ' + json.dumps(str(path)) + ';')
    return subprocess.check_output([PHP, '-r', code], text=True)

config = json.loads((THEME / 'theme.json').read_text(encoding='utf-8'))
assert {x['name'] for x in config['customTemplates']} >= {'page-' + s for s in SLUGS}
patterns = {p.stem: render(p) for p in (THEME / 'patterns').glob('*.php')}
for name, content in patterns.items():
    blocks(content, name)
for path in list((THEME / 'templates').glob('*.html')) + list((THEME / 'parts').glob('*.html')):
    blocks(path.read_text(encoding='utf-8'), path.name)
    if path.parent.name == 'templates':
        assert '"slug":"header"' in path.read_text(encoding='utf-8')
        assert '"slug":"footer"' in path.read_text(encoding='utf-8')

header = patterns['header-bar']
nav_urls = re.findall(r'<!-- wp:navigation-link (\{.*?\}) /-->', header)
nav = [json.loads(x)['url'] for x in nav_urls]
assert nav == ['https://example.test/cms/'] + ['https://example.test/cms/' + s + '/' for s in SLUGS]
all_ids = {}
for slug in SLUGS:
    template = (THEME / 'templates' / ('page-' + slug + '.html')).read_text(encoding='utf-8')
    assert '"slug":"header"' in template and '"slug":"footer"' in template
    assert 'edukasi-hukum/halaman-' + slug in template
    assert 'post-content' not in template
    parser = Links()
    parser.feed(patterns['halaman-' + slug])
    assert len(parser.ids) >= 3
    all_ids[slug] = parser.ids | {'eh-main'}

# Validate links and fragments in patterns against the intended page path. Home
# pattern anchors are resolved in the front-page; skip-link exists in templates.
for name, content in patterns.items():
    parser = Links(); parser.feed(content)
    current = name.removeprefix('halaman-') if name.startswith('halaman-') else ''
    for url in parser.links:
        assert url != '#' and not url.startswith('/'), f'{name}: placeholder/root link {url}'
        parsed = urlparse(url)
        if parsed.netloc:
            assert parsed.netloc == 'example.test' and parsed.path.startswith('/cms/'), (name, url)
            target = parsed.path.removeprefix('/cms/').strip('/')
            assert not target or target in SLUGS, (name, url)
        else:
            target = current
        if parsed.fragment and parsed.fragment != 'eh-main':
            assert target in all_ids and parsed.fragment in all_ids[target], (name, url)
print('PASS: 5 templates, 5 patterns, block delimiters/JSON, header/footer and subdirectory links/anchors')

# Presentation-specific safety, content and navigation checks.
nav_blocks = [json.loads(x) for x in nav_urls]
assert [item['label'] for item in nav_blocks] == [
    'Beranda', 'Bedah Kasus', 'Belajar dari Kasus', 'Media',
    'Diskusi & Agenda', 'Kontak & Kirim Kasus',
]
assert 'Kirim Kasus</a>' in header
assert '>Kontak &amp; Kirim Kasus</a>' in patterns['footer-columns']
case = patterns['halaman-bedah-kasus']
assert case.count('SIMULASI ·') >= 1, 'static simulation must stay clearly labelled'
assert '[eh_kasus_archive' in case, 'case archive must be a live CPT query'
assert '[eh_bidang_hukum_links' in case, 'bidang hukum chips must be dynamic'
assert 'Contoh ini bukan laporan peristiwa nyata' not in case
steps = ['>Kronologi</h3>', '>Dasar Hukum &amp; Pasal</h3>',
         '>Proses Penyelesaian</h3>', '>Analisis</h3>', '>Pelajaran Praktis</h3>']
assert [case.index(step) for step in steps] == sorted(case.index(step) for step in steps)
learn = patterns['halaman-belajar-dari-kasus']
for term in ['Wanprestasi', 'Perjanjian', 'Somasi', 'Legalitas', 'Mediasi']:
    assert f'>{term}</h3>' in learn
assert 'Pasal 28D ayat (1)' in learn and 'tidak otomatis menunjukkan pelanggaran' in learn
# Uji Pemahaman: kuis interaktif dirender oleh shortcode, bukan kartu statis.
assert '[eh_quiz]' in learn, 'quiz must be rendered by the interactive shortcode'
assert 'id="kuis"' in learn and '>Uji pemahaman</h2>' in learn
assert 'HANYA TAMPILAN' not in learn, 'quiz is no longer display-only'
assert 'Jawaban contoh' not in learn and 'Kuis interaktif belum tersedia' not in learn
media = patterns['halaman-media']
assert '[eh_media_gallery' in media, 'gallery must use the live media query'
assert '[eh_media_categories]' in media, 'media categories must be dynamic'
assert 'href="#foto"' not in media
assert 'href="#alur-infografis"' in media
assert media.count('class="wp-block-group eh-infographic-step"') == 4
assert all(text not in media for text in ['Video belum tersedia', 'Rekaman audio belum tersedia', 'Berkas belum tersedia', 'Video · CONTOH'])
discussion = patterns['halaman-diskusi-agenda']
# Agenda must be a live Query Loop over the CPT, not hardcoded example cards.
assert 'CONTOH AGENDA' not in discussion
assert 'TOPIK CONTOH' not in discussion
assert '[eh_sedang_dibahas' in discussion, 'discussion topics must use real comment data'
assert '"postType":"agenda"' in discussion
for field in ('wp:post-title', 'wp:post-date', 'wp:post-excerpt'):
    assert field in discussion, f'Diskusi agenda card is missing {field}'
assert 'Belum ada agenda yang diterbitkan.' in discussion
assert 'DEMONSTRASI · PILIHAN LOKAL' in discussion
assert discussion.count('class="eh-poll-option"') == 3
assert 'tidak dihitung sebagai hasil polling seluruh pengunjung' in discussion
assert 'aria-live="polite"' in discussion
assert 'class="eh-poll-submit wp-element-button" type="button" disabled' in discussion

class DemoFields(HTMLParser):
    """Check mock controls and the progressive-enhancement fallback are disabled."""
    def __init__(self):
        super().__init__()
        self.fieldsets = []
        self.controls = []
        self.label_targets = []
        self.forms = 0

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == 'form':
            self.forms += 1
        if tag == 'fieldset':
            self.fieldsets.append('disabled' in attrs)
        if tag == 'label' and 'for' in attrs:
            self.label_targets.append(attrs['for'])
        if tag in ('input', 'select', 'textarea', 'button'):
            assert any(self.fieldsets) or 'disabled' in attrs, f'enabled {tag}: {attrs}'
            self.controls.append((tag, attrs))
            if tag == 'button':
                assert attrs.get('type') == 'button' and 'disabled' in attrs

    def handle_endtag(self, tag):
        if tag == 'fieldset':
            self.fieldsets.pop()

assert '[eh_question_form]' in discussion
parser = DemoFields()
parser.feed(patterns['halaman-diskusi-agenda'])
assert not parser.forms and parser.controls and not parser.fieldsets
ids = {attrs.get('id') for _, attrs in parser.controls}
assert all(target in ids for target in parser.label_targets)
contact = patterns['halaman-kontak-kirim-kasus']
assert '[eh_case_form]' in contact
assert 'type="file"' not in contact and 'eh-demo-fields' not in contact
assert 'Jangan cantumkan data pribadi pihak lain' in contact
assert 'bukan konsultasi hukum' in contact
assert 'tidak menjamin publikasi' in contact
assert 'Fitur pengiriman belum aktif' not in contact
assert 'tidak langsung terbit' in contact
assert 'bukan izin publikasi' in contact
assert 'persetujuan publikasi yang terpisah' in contact
css = (THEME / 'assets/css/eh-styles.css').read_text(encoding='utf-8')
assert '.eh-demo-fields__field' in css and '.eh-poll-options' in css
assert '@media (max-width: 1024px)' in css and '@media (max-width: 640px)' in css
# Kuis interaktif: gaya dan skrip tersendiri, dimuat hanya saat kuis dirender.
quiz_css = (THEME / 'assets/css/eh-quiz.css').read_text(encoding='utf-8')
for selector in ('.eh-quiz__option.is-selected', '.eh-quiz__option.is-correct', '.eh-quiz__option.is-wrong', '.eh-quiz__check:disabled'):
    assert selector in quiz_css, f'quiz stylesheet is missing {selector}'
assert '@media (max-width: 640px)' in quiz_css and 'prefers-reduced-motion' in quiz_css
quiz_js = (THEME / 'assets/js/eh-quiz.js').read_text(encoding='utf-8')
assert 'data-eh-quiz' in quiz_js and 'window.ehQuiz' in quiz_js
print('PASS: labels, simulations, demo control fallbacks, infographics, navigation and responsive CSS rules')
