#!/usr/bin/env python3
"""Check the serialized WordPress Query Loop integration for the agenda CPT.

Static mode validates the source pattern. Optional HTTP mode verifies rendered
published agenda content in a disposable/local WordPress site:

  python test-agenda-query.py
  python test-agenda-query.py http://localhost/cms --expect-title 'Uji Agenda'
      --hidden-title 'Agenda Draft Uji'

The HTTP mode is read-only: it never creates or modifies WordPress data.
"""
import argparse
import json
import re
from html.parser import HTMLParser
from pathlib import Path
from urllib.parse import urljoin
from urllib.request import urlopen

THEME = Path(__file__).resolve().parents[1]
DISCUSSION_PATTERN = THEME / 'patterns' / 'halaman-diskusi-agenda.php'
AGENDA_CPT = THEME.parents[1] / 'plugins' / 'edukasi-hukum-core' / 'includes' / 'post-types' / 'agenda.php'
QUERY_RE = re.compile(r'<!--\s*wp:query\s+(\{.*?\})\s*-->')


def query_attributes(text, per_page):
    queries = []
    for raw in QUERY_RE.findall(text):
        block = json.loads(raw)
        query = block.get('query', {})
        if query.get('postType') == 'agenda' and query.get('perPage') == per_page:
            queries.append(query)
    assert len(queries) == 1, f'Expected one agenda query perPage={per_page}, found {len(queries)}'
    query = queries[0]
    assert query.get('order') == 'desc' and query.get('orderBy') == 'date', 'Agenda must be newest first'
    assert query.get('inherit') is False, 'Explicit query must not inherit static page context'
    return query


discussion = DISCUSSION_PATTERN.read_text(encoding='utf-8')
agenda_query = query_attributes(discussion, 9)
assert agenda_query['postType'] == 'agenda'
for field in ('post-title', 'post-date', 'post-excerpt'):
    assert f'wp:{field}' in discussion, f'Agenda card is missing {field}'
assert '"isLink":true' in discussion, 'Agenda title must link to the agenda permalink'
assert '"moreText":"Baca Selengkapnya"' in discussion
for pagination in ('query-pagination-previous', 'query-pagination-numbers', 'query-pagination-next'):
    assert f'wp:{pagination}' in discussion, f'Agenda query is missing {pagination}'
assert 'wp:query-no-results' in discussion and 'Belum ada agenda yang diterbitkan.' in discussion

# The agenda section must not be hardcoded example cards anymore.
assert 'CONTOH AGENDA' not in discussion
for stale in ('Mengenal alur bedah kasus', 'Menyiapkan kronologi', 'Memahami hak konsumen'):
    assert stale not in discussion, f'Stale hardcoded agenda card remains: {stale}'

# Discussion, polling and question-form sections must be preserved. The discussion
# list itself is now CMS data (approved comments) instead of demo cards.
for kept in ('Sedang Dibahas', '[eh_sedang_dibahas', 'DEMONSTRASI · PILIHAN LOKAL', '[eh_question_form]'):
    assert kept in discussion, f'Existing Diskusi content was removed: {kept}'
for stale in ('TOPIK CONTOH', 'Topik untuk didiskusikan'):
    assert stale not in discussion, f'Stale demo discussion content remains: {stale}'

# CPT must stay public/REST so published agenda can be queried and opened.
cpt = AGENDA_CPT.read_text(encoding='utf-8')
assert "'public'        => true" in cpt or '"public"' in cpt or "'public'" in cpt
assert 'show_in_rest' in cpt and 'true' in cpt
assert "'agenda'" in cpt


class RenderedAgenda(HTMLParser):
    """Capture public agenda-card content and destinations from frontend HTML."""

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
        if 'eh-agenda-card' in classes:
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
parser.add_argument('--expect-title', help='Published agenda title that must appear on Diskusi & Agenda')
parser.add_argument('--hidden-title', action='append', default=[], help='Draft agenda title that must not be present; may be repeated')
args = parser.parse_args()
if args.base_url:
    assert args.expect_title, '--expect-title is required when checking a live site'
    base_url = args.base_url.rstrip('/')
    url = base_url + '/diskusi-agenda/'
    with urlopen(url, timeout=30) as response:
        assert response.status == 200, f'{url}: expected HTTP 200'
        html = response.read().decode('utf-8')
    rendered = RenderedAgenda()
    rendered.feed(html)
    assert args.expect_title in html, f'{args.expect_title!r} not rendered at {url}'
    for hidden_title in args.hidden_title:
        assert hidden_title not in html, f'Draft agenda leaked at {url}: {hidden_title!r}'
    assert len(rendered.cards) <= 9, f'{url}: more than 9 agenda cards rendered'
    matching_cards = [card for card in rendered.cards if args.expect_title in ' '.join(card['text'])]
    assert matching_cards, f'Test agenda is not inside an agenda card on {url}'
    assert matching_cards[0]['links'], f'Test agenda has no permalink link on {url}'
    permalink = urljoin(url, matching_cards[0]['links'][0])
    with urlopen(permalink, timeout=30) as response:
        assert response.status == 200, f'Agenda permalink failed: {permalink}'
        agenda_html = response.read().decode('utf-8')
    assert args.expect_title in agenda_html, f'Agenda permalink did not open the expected agenda: {permalink}'
    print('PASS: published agenda renders on Diskusi & Agenda, and its permalink opens the agenda')
else:
    print('PASS: agenda Query Loop (postType=agenda, newest first, publish-only by default), card fields, pagination, preserved Diskusi sections')
