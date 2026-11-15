#!/usr/bin/env python3
"""Check standard WordPress Posts Query Loops and optional live rendering.

Static mode is read-only. Optional HTTP mode needs a local WordPress instance
with a published disposable test post and checks the homepage and learning archive.
"""
import argparse
import json
import re
from html.parser import HTMLParser
from pathlib import Path
from urllib.parse import urljoin
from urllib.request import urlopen

THEME = Path(__file__).resolve().parents[1]
HOME_PATTERN = THEME / 'patterns' / 'belajar.php'
LEARN_PATTERN = THEME / 'patterns' / 'halaman-belajar-dari-kasus.php'
QUERY_RE = re.compile(r'<!--\s*wp:query\s+(\{.*?\})\s*-->')


def query_attributes(text, per_page):
    matches = []
    for raw in QUERY_RE.findall(text):
        query = json.loads(raw).get('query', {})
        if query.get('postType') == 'post' and query.get('perPage') == per_page:
            matches.append(query)
    assert len(matches) == 1, f'Expected one post query perPage={per_page}; found {len(matches)}'
    query = matches[0]
    assert query.get('order') == 'desc' and query.get('orderBy') == 'date'
    assert query.get('inherit') is False
    return query


home = HOME_PATTERN.read_text(encoding='utf-8')
learn = LEARN_PATTERN.read_text(encoding='utf-8')
query_attributes(home, 3)
query_attributes(learn, 9)
for field in ('post-featured-image', 'post-terms', 'post-title', 'post-date', 'post-excerpt'):
    assert f'wp:{field}' in home, f'Home card is missing {field}'
    assert f'wp:{field}' in learn, f'Learning card is missing {field}'
assert '"term":"category"' in home and '"term":"category"' in learn
assert '"isLink":true' in home and '"isLink":true' in learn
assert '"moreText":"Baca Selengkapnya"' in home
assert '"moreText":"Baca tulisan →"' in learn
for pagination in ('query-pagination-previous', 'query-pagination-numbers', 'query-pagination-next'):
    assert f'wp:{pagination}' in learn, f'Learning archive is missing {pagination}'
assert 'wp:query-pagination' not in home
for example in ('Contoh Panduan: Cara Membaca Putusan', 'Contoh Artikel: Membedakan', 'Contoh Checklist: Dokumen'):
    assert example not in home and example not in learn, f'Hard-coded sample content found: {example}'
assert 'Tulisan terbaru' in home and 'wp:query' in home


class RenderedPosts(HTMLParser):
    """Capture rendered WordPress post cards and permalink destinations."""
    def __init__(self):
        super().__init__()
        self.in_card = False
        self.depth = 0
        self.cards = []
        self.current = None

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        classes = attrs.get('class', '').split()
        void = tag in {'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'param', 'source', 'track', 'wbr'}
        if 'eh-article-card' in classes:
            self.in_card, self.depth = True, 1
            self.current = {'text': [], 'links': []}
            self.cards.append(self.current)
        elif self.in_card and not void:
            self.depth += 1
        if self.in_card and tag == 'a' and attrs.get('href'):
            self.current['links'].append(attrs['href'])

    def handle_endtag(self, tag):
        if self.in_card:
            self.depth -= 1
            if self.depth <= 0:
                self.in_card, self.current = False, None

    def handle_data(self, data):
        if self.in_card and self.current is not None:
            self.current['text'].append(data.strip())


parser = argparse.ArgumentParser()
parser.add_argument('base_url', nargs='?', help='Optional local WordPress base URL')
parser.add_argument('--expect-title', help='Published disposable test post title')
parser.add_argument('--hidden-title', action='append', default=[], help='Unpublished post title that must stay hidden')
args = parser.parse_args()
if args.base_url:
    assert args.expect_title, '--expect-title is required for HTTP mode'
    base = args.base_url.rstrip('/')
    for url, limit in ((base + '/', 3), (base + '/belajar-dari-kasus/', 9)):
        with urlopen(url, timeout=30) as response:
            assert response.status == 200
            html = response.read().decode('utf-8')
        rendered = RenderedPosts()
        rendered.feed(html)
        assert args.expect_title in html
        assert len(rendered.cards) <= limit
        assert not any(title in html for title in args.hidden_title)
        cards = [card for card in rendered.cards if args.expect_title in ' '.join(card['text'])]
        assert cards and cards[0]['links'], f'Test post is not linked inside an article card at {url}'
        permalink = urljoin(url, cards[0]['links'][0])
        with urlopen(permalink, timeout=30) as response:
            assert response.status == 200
            assert args.expect_title in response.read().decode('utf-8')
    print('PASS: published post is on Home and Belajar, no unpublished titles leak, permalink opens')
else:
    print('PASS: homepage has newest three Posts; Belajar uses nine Posts per page with dynamic cards and pagination')
