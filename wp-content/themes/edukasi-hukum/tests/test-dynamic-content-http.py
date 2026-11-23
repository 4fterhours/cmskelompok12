#!/usr/bin/env python3
"""Read-only HTTP checks for the dynamic CMS integration.

Run against a local WordPress site with the Edukasi Hukum theme/plugin active:

  python test-dynamic-content-http.py http://localhost/cms \
      --case-title 'Sengketa Kontrak Sewa Kios' \
      --media-title 'Video: Membaca Kronologi Kasus' \
      --post-title 'Cara Membaca Putusan Pengadilan' \
      --agenda-title 'Kelas Hukum Online' \
      --draft-title 'DRAFT Kasus Belum Terbit' \
      --private-title 'PRIVATE Kasus Internal'

No WordPress data is modified. Expected titles are supplied by the caller so the
same script can run against a fresh site without hard-coded demo content.
"""
import argparse
import re
from html.parser import HTMLParser
from urllib.error import HTTPError
from urllib.request import urlopen
from urllib.parse import urljoin


class Page:
    def __init__(self, url, status, html):
        self.url = url
        self.status = status
        self.html = html

    def text(self):
        return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", self.html))

    def count(self, needle):
        return self.html.count(needle)


class Cards(HTMLParser):
    """Collect article cards with their badges, titles, links and image sources."""

    def __init__(self):
        super().__init__()
        self.cards = []
        self._current = None

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        classes = attrs.get("class", "").split()
        if tag == "article" and "eh-card" in classes:
            self._current = {"classes": classes, "text": [], "links": [], "images": [], "badges": []}
            self.cards.append(self._current)
        if self._current is not None:
            if tag == "a" and attrs.get("href"):
                self._current["links"].append(attrs["href"])
            if tag == "img" and attrs.get("src"):
                self._current["images"].append(attrs["src"])

    def handle_endtag(self, tag):
        if tag == "article" and self._current is not None:
            self._current = None

    def handle_data(self, data):
        if self._current is not None:
            value = data.strip()
            if value:
                self._current["text"].append(value)


def fetch(url):
    try:
        with urlopen(url, timeout=30) as response:
            return Page(url, response.status, response.read().decode("utf-8", "replace"))
    except HTTPError as error:
        return Page(url, error.code, error.read().decode("utf-8", "replace"))


def check(condition, message):
    if not condition:
        raise AssertionError(message)


parser = argparse.ArgumentParser()
parser.add_argument("base_url")
parser.add_argument("--case-title", default="")
parser.add_argument("--media-title", default="")
parser.add_argument("--post-title", default="")
parser.add_argument("--agenda-title", default="")
parser.add_argument("--draft-title", default="")
parser.add_argument("--private-title", default="")
parser.add_argument("--case-bidang", default="")
parser.add_argument("--case-status", default="")
parser.add_argument("--media-type", default="")
parser.add_argument("--new-case-title", default="")
parser.add_argument("--new-media-title", default="")
parser.add_argument("--new-post-title", default="")
args = parser.parse_args()
base = args.base_url.rstrip("/")

pages = {
    "home": fetch(base + "/"),
    "kasus": fetch(base + "/bedah-kasus/"),
    "media": fetch(base + "/media/"),
    "diskusi": fetch(base + "/diskusi-agenda/"),
    "belajar": fetch(base + "/belajar-dari-kasus/"),
}
for name, page in pages.items():
    check(page.status == 200, f"{name}: HTTP {page.status}")
    check("[eh_" not in page.html, f"{name}: raw shortcode leaked into public HTML")

# 1. Media published appears in the gallery.
media_cards = Cards()
media_cards.feed(pages["media"].html)
check(media_cards.cards, "Media page: no media cards rendered")
if args.media_title:
    check(any(args.media_title in " ".join(c["text"]) for c in media_cards.cards),
          f"Media page: published media {args.media_title!r} missing")
    media_card = next(c for c in media_cards.cards if args.media_title in " ".join(c["text"]))
    check(media_card["images"], "Media card: featured image missing")
    check(any("/media-edukasi/" in link for link in media_card["links"]),
          "Media card: permalink missing")

# 2. Featured image is rendered from the Dashboard.
check("eh-media-card--image" in pages["media"].html or "Belum ada thumbnail" in pages["media"].html,
      "Media page: neither featured image nor labelled fallback rendered")
check("wp-content/uploads/" in pages["media"].html, "Media page: uploaded featured image URL not found")

# 3. Media type filter really filters.
if args.media_type:
    filtered = fetch(base + "/media/?jenis=" + args.media_type)
    check(filtered.status == 200, f"Media filter: HTTP {filtered.status}")
    check("eh-media-item" in filtered.html, f"Media filter {args.media_type}: no cards")
    check(f'eh-media-card--{args.media_type}' in filtered.html,
          f"Media filter {args.media_type}: card media type class missing")
    check(f'aria-current="page"' in filtered.html, "Media filter: active chip not marked")

# 4. Published cases appear on Bedah Kasus.
case_cards = Cards()
case_cards.feed(pages["kasus"].html)
check(case_cards.cards, "Bedah Kasus: no case cards rendered")
if args.case_title:
    check(any(args.case_title in " ".join(c["text"]) for c in case_cards.cards),
          f"Bedah Kasus: published case {args.case_title!r} missing")
    case_card = next(c for c in case_cards.cards if args.case_title in " ".join(c["text"]))
    check(case_card["images"], "Bedah Kasus: featured image missing")
    check(any("/kasus/" in link for link in case_card["links"]), "Bedah Kasus: permalink missing")
check("eh-filter-form" in pages["kasus"].html, "Bedah Kasus: filter form missing")
check('name="bidang"' in pages["kasus"].html and 'name="status"' in pages["kasus"].html,
      "Bedah Kasus: bidang/status filter fields missing")
check('name="cari"' in pages["kasus"].html, "Bedah Kasus: search field missing")

# 5. Bidang and status filters work.
if args.case_bidang:
    filtered = fetch(base + "/bedah-kasus/?bidang=" + args.case_bidang)
    check(filtered.status == 200, f"Bidang filter: HTTP {filtered.status}")
    check("eh-case-card" in filtered.html, f"Bidang filter {args.case_bidang}: no case cards")
if args.case_status:
    filtered = fetch(base + "/bedah-kasus/?status=" + args.case_status)
    check(filtered.status == 200, f"Status filter: HTTP {filtered.status}")
    check("eh-case-card" in filtered.html, f"Status filter {args.case_status}: no case cards")

# 6. Sedang Dibahas uses real comment data and never fake demo counts.
check("Sedang Dibahas" in pages["home"].html, "Home: Sedang Dibahas missing")
check("komentar demo" not in pages["home"].html, "Home: fake demo comment count found")
check("Contoh: Batas Tanggung Jawab Penjual" not in pages["home"].html,
      "Home: hardcoded Sedang Dibahas title found")
if args.post_title:
    check(args.post_title in pages["home"].html, "Home: discussed post missing")

# 7. Agenda still appears.
check("eh-agenda-card" in pages["diskusi"].html, "Diskusi & Agenda: agenda cards missing")
if args.agenda_title:
    check(args.agenda_title in pages["diskusi"].html, "Diskusi & Agenda: published agenda missing")

# 8. Draft/private content never leaks.
for page in pages.values():
    for hidden in (args.draft_title, args.private_title):
        if hidden:
            check(hidden not in page.html, f"Non-published content leaked at {page.url}: {hidden!r}")
for hidden in (args.draft_title, args.private_title):
    if hidden:
        response = fetch(base + "/?s=" + hidden.replace(" ", "+"))
        result_cards = Cards()
        result_cards.feed(response.html)
        check(not any(hidden in " ".join(card["text"]) for card in result_cards.cards),
              f"Search leaked non-published content: {hidden!r}")

# 9. Detail pages open.
if args.case_title:
    link = next((link for link in case_card["links"] if "/kasus/" in link), "")
    check(link, "Bedah Kasus: no case permalink to open")
    single = fetch(link)
    check(single.status == 200, f"Case single: HTTP {single.status}")
    check(args.case_title in single.html, "Case single: expected content missing")
    check("eh-entry-featured-image" in single.html, "Case single: featured image/fallback missing")
if args.media_title:
    link = next((link for link in media_card["links"] if "/media-edukasi/" in link), "")
    check(link, "Media page: no media permalink to open")
    single = fetch(link)
    check(single.status == 200, f"Media single: HTTP {single.status}")
    check(args.media_title in single.html, "Media single: expected content missing")
    check("eh-media-download" in single.html or "eh-media-player" in single.html,
          "Media single: source/download/player missing")

# 10. No regression for polling, forms, or Motion V2.
check(pages["diskusi"].html.count('class="eh-poll-option"') == 3, "Polling: expected three options")
check('class="eh-poll-submit wp-element-button" type="button" disabled' in pages["diskusi"].html,
      "Polling: submit control is not gated/disabled")
check('name="eh_question_nonce"' in pages["diskusi"].html, "Question form: nonce missing")
check('name="eh_question"' in pages["diskusi"].html, "Question form: textarea missing")
check('name="eh_case_nonce"' in fetch(base + "/kontak-kirim-kasus/").html, "Case form: nonce missing")
css_url = None
for match in re.finditer(r"<link[^>]+href=['\"]([^'\"]*eh-styles\.css[^'\"]*)['\"]", pages["home"].html):
    css_url = match.group(1).replace("&amp;", "&")
check(css_url, "Theme CSS: stylesheet link not found")
css = fetch(urljoin(base + "/", css_url)).html
for marker in ("eh-motion-rise-in", "prefers-reduced-motion", "eh-media-card--image", "eh-filter-chip"):
    check(marker in css, f"Theme CSS: {marker} missing")

# 12. Unknown filter values are reported instead of silently widening the query.
invalid_media = fetch(base + "/media/?jenis=zzz-tidak-terdaftar")
check(invalid_media.status == 200, f"Unknown media filter: HTTP {invalid_media.status}")
check("Filter tidak dikenal" in invalid_media.html, "Unknown media filter: notice missing")
check("Tidak ada media untuk filter ini." in invalid_media.html,
      "Unknown media filter: honest empty state missing")
check("eh-media-item" not in invalid_media.html,
      "Unknown media filter: full gallery rendered instead of an empty state")
check("eh-filter-chip is-active" not in invalid_media.html,
      "Unknown media filter: a chip is marked active although the filter is unknown")
for key in ("bidang", "status"):
    invalid_case = fetch(base + "/bedah-kasus/?" + key + "=zzz-tidak-terdaftar")
    check(invalid_case.status == 200, f"Unknown case filter {key}: HTTP {invalid_case.status}")
    check("Filter tidak dikenal" in invalid_case.html,
          f"Unknown case filter {key}: notice missing")
    check("Tidak ada kasus untuk filter ini." in invalid_case.html,
          f"Unknown case filter {key}: honest empty state missing")
    check("eh-case-card" not in invalid_case.html,
          f"Unknown case filter {key}: every case rendered instead of an empty state")

# 11. New dashboard content appears without code/pattern changes.
if args.new_case_title:
    check(args.new_case_title in pages["kasus"].html, "New published case did not appear automatically")
if args.new_media_title:
    check(args.new_media_title in pages["media"].html, "New published media did not appear automatically")
if args.new_post_title:
    check(args.new_post_title in pages["home"].html, "New published post did not appear automatically")

print("PASS: published media/cases, featured images, real filters, real comment counts, agenda, no draft leak, detail pages, polling/forms and Motion V2")
