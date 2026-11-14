#!/usr/bin/env python3
"""Check the serialized WordPress Query Loop integration for standard posts.

Static mode validates the source patterns. Optional HTTP mode verifies rendered
published test content in a disposable/local WordPress site:

  python test-dynamic-posts.py
  python test-dynamic-posts.py http://localhost/cms --expect-title 'Uji Integrasi Dinamis'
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
    queries = []
    for raw in QUERY_RE.findall(text):
        block = json.loads(raw)
        query = block.get('query', {})
        if query.get('postType') == 'post' and query.get('perPage') == per_page:
            queries.append(query)
    assert len(queries) == 1, f'Expected one standard-post query perPage={per_page}, found {len(queries)}'
    query = queries[0]
    assert query.get('order') == 'desc' and query.get('orderBy') == 'date', 'Posts must be newest first'
    assert query.get('inherit') is False, 'Explicit query must not inherit static page context'
    return query


home = HOME_PATTERN.read_text(encoding='utf-8')
learn = LEARN_PATTERN.read_text(encoding='utf-8')
home_query = query_attributes(home, 3)
learn_query = query_attributes(learn, 9)
assert home_query['postType'] == learn_query['postType'] == 'post'
for field in ('post-featured-image', 'post-terms', 'post-title', 'post-date', 'post-excerpt'):
    assert f'wp:{field}' in home, f'Home card is missing {field}'
    assert f'wp:{field}' in learn, f'Learning page card is missing {field}'
assert '"term":"topik"' in home and '"term":"topik"' in learn, 'Article cards use the registered topik taxonomy'
assert '"isLink":true' in home and '"isLink":true' in learn
assert '"moreText":"Baca analisis"' in home and '"moreText":"Baca Selengkapnya"' in learn
for pagination in ('query-pagination-previous', 'query-pagination-numbers', 'query-pagination-next'):
    assert f'wp:{pagination}' in learn, f'Learning page is missing {pagination}'
assert 'wp:query-pagination' not in home, 'Home preview should stay limited to three posts'

# Homepage uses real WordPress content, never editorial/demo sample cards.
assert '"postType":"kasus"' in (THEME / 'patterns' / 'kasus-terbaru.php').read_text(encoding='utf-8')
for sample_pattern in ('hero.php', 'belajar.php', 'kasus-terbaru.php', 'kategori.php', 'kasus-pilihan.php', 'kasus-trending.php', 'media.php'):
    text = (THEME / 'patterns' / sample_pattern).read_text(encoding='utf-8')
    assert 'Contoh' not in text and 'contoh' not in text, f'FigCraft sample content leaked into {sample_pattern}'
for text in ('Pasal, dengan bahasa sederhana', 'Glosarium kecil', 'Pertanyaan yang sering muncul', 'Tips praktis sebelum berkonsultasi', 'Uji pemahaman'):
    assert text in learn, f'Existing static learning content was removed: {text}'


class RenderedPosts(HTMLParser):
    """Capture public post-card content and destinations from frontend HTML."""
    def __init__(self):
        super().__init__()
        self._in_card = False
        self._card_depth = 0
        self.cards = []
        self._current = None

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        classes = attrs.get('class', '').split()
        is_void = tag in {'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'param', 'source', 'track', 'wbr'}
        if 'eh-article-card' in classes:
            self._in_card = True
            self._card_depth = 1
            self._current = {'text': [], 'links': []}
            self.cards.append(self._current)
        elif self._in_card and not is_void:
            self._card_depth += 1
        if self._in_card and tag == 'a' and attrs.get('href'):
            self._current['links'].append(attrs['href'])

    def handle_startendtag(self, tag, attrs):
        self.handle_starttag(tag, attrs)
        if tag not in {'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'param', 'source', 'track', 'wbr'}:
            self.handle_endtag(tag)

    def handle_endtag(self, tag):
        if self._in_card:
            self._card_depth -= 1
            if self._card_depth <= 0:
                self._in_card = False
                self._current = None

    def handle_data(self, data):
        if self._in_card and self._current is not None:
            self._current['text'].append(data.strip())


parser = argparse.ArgumentParser()
parser.add_argument('base_url', nargs='?', help='Optional base URL of an active local WordPress site')
parser.add_argument('--expect-title', help='Published test post title that must appear on both pages')
parser.add_argument('--hidden-title', action='append', default=[], help='Draft/private/pending/trash title that must not be present; may be repeated')
args = parser.parse_args()
if args.base_url:
    assert args.expect_title, '--expect-title is required when checking a live site'
    base_url = args.base_url.rstrip('/')
    pages = (
        (base_url + '/', 3),
        (base_url + '/belajar-dari-kasus/', 9),
    )
    for url, maximum in pages:
        with urlopen(url, timeout=30) as response:
            assert response.status == 200, f'{url}: expected HTTP 200'
            html = response.read().decode('utf-8')
        rendered = RenderedPosts()
        rendered.feed(html)
        assert args.expect_title in html, f'{args.expect_title!r} not rendered at {url}'
        for hidden_title in args.hidden_title:
            assert hidden_title not in html, f'Non-published post leaked at {url}: {hidden_title!r}'
        assert len(rendered.cards) <= maximum, f'{url}: more than {maximum} post cards rendered'
        matching_cards = [card for card in rendered.cards if args.expect_title in ' '.join(card['text'])]
        assert matching_cards, f'Test post is not inside an article card on {url}'
        assert matching_cards[0]['links'], f'Test post has no permalink link on {url}'
        permalink = urljoin(url, matching_cards[0]['links'][0])
        with urlopen(permalink, timeout=30) as response:
            assert response.status == 200, f'Post permalink failed: {permalink}'
            article_html = response.read().decode('utf-8')
        assert args.expect_title in article_html, f'Post permalink did not open the expected article: {permalink}'
    print('PASS: published test post renders on Home and Belajar, and its permalink opens the article')
else:
    print('PASS: standard post Query Loops, newest-first order, card fields, pagination, and preserved static sections')
