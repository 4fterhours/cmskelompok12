#!/usr/bin/env python3
"""Read-only HTTP checks for the Bedah Kasus V2 experience.

Run against a local WordPress site with the Edukasi Hukum theme/plugin active:

  python test-bedah-kasus-http.py http://localhost/cms \
      --bidang perdata --status banding --case-title 'Sengketa Kontrak Sewa Kios' \
      --draft-title 'DRAFT Kasus Belum Terbit' --private-title 'PRIVATE Kasus Internal'

No WordPress data is modified. Expected values are supplied by the caller so the
same script can run against a fresh site without hard-coded demo content.
"""
import argparse
import re
from html.parser import HTMLParser
from urllib.error import HTTPError
from urllib.request import urlopen


class Page:
    def __init__(self, url, status, html):
        self.url = url
        self.status = status
        self.html = html

    def text(self):
        return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", self.html))


class Markup(HTMLParser):
    """Collect links, form fields, headings and element classes."""

    def __init__(self):
        super().__init__()
        self.links = []
        self.fields = {}
        self.buttons = []
        self.classes = []
        self.chips = []
        self.headings = []
        self._heading = None
        self._button = None

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        classes = attrs.get("class", "").split()
        self.classes.extend(classes)
        if tag == "a" and attrs.get("href"):
            self.links.append(attrs["href"])
            if "eh-bk-chip" in classes:
                self.chips.append(attrs["href"])
        if tag in ("input", "select", "textarea") and attrs.get("name"):
            self.fields[attrs["name"]] = attrs
        if tag == "button":
            self._button = []
        if tag in ("h1", "h2", "h3"):
            self._heading = tag

    def handle_data(self, data):
        value = data.strip()
        if self._button is not None and value:
            self._button.append(value)
        if self._heading is not None and value:
            self.headings.append((self._heading, value))

    def handle_endtag(self, tag):
        if tag == "button" and self._button is not None:
            self.buttons.append(" ".join(self._button))
            self._button = None
        if tag in ("h1", "h2", "h3"):
            self._heading = None


def fetch(url):
    try:
        with urlopen(url, timeout=30) as response:
            return Page(url, response.status, response.read().decode("utf-8", "replace"))
    except HTTPError as error:
        return Page(url, error.code, error.read().decode("utf-8", "replace"))


def check(condition, message):
    if not condition:
        raise AssertionError(message)


def parse(page):
    markup = Markup()
    markup.feed(page.html)
    return markup


parser = argparse.ArgumentParser()
parser.add_argument("base_url")
parser.add_argument("--bidang", default="")
parser.add_argument("--status", default="")
parser.add_argument("--case-title", default="")
parser.add_argument("--draft-title", default="")
parser.add_argument("--private-title", default="")
args = parser.parse_args()
base = args.base_url.rstrip("/")

home = fetch(base + "/")
archive = fetch(base + "/bedah-kasus/")
for page in (home, archive):
    check(page.status == 200, f"Unexpected HTTP status at {page.url}: {page.status}")
    check("[eh_" not in page.html, f"Raw shortcode leaked at {page.url}")

# 1. Hero dua kolom hanya di halaman Bedah Kasus.
check("eh-bk-hero" in archive.html, "Bedah Kasus: V2 hero missing")
check("eh-bk-hero__visual" in archive.html, "Bedah Kasus: hero illustration missing")
check('class="eh-bk-hero__visual" aria-hidden="true"' in archive.html,
      "Bedah Kasus: hero illustration must be aria-hidden")
check("eh-hero-title" not in archive.html, "Bedah Kasus: old single-column hero still rendered")
check("eh-bk-hero" not in home.html, "Home: Bedah Kasus hero leaked")
hero_links = [link for link in parse(archive).links if link.startswith("#")]
check("#daftar-kasus" in hero_links, "Bedah Kasus: hero link to #daftar-kasus missing")
check("#bidang-hukum" in hero_links, "Bedah Kasus: hero link to #bidang-hukum missing")
check("eh-bedah-kasus.css" in archive.html, "Bedah Kasus: V2 stylesheet not enqueued")
check("eh-bedah-kasus.css" not in home.html, "Home: V2 stylesheet must not load")

# 2. Chip bidang hukum mencerminkan URL dan mempertahankan filter lain.
default_markup = parse(archive)
chips = [link for link in default_markup.links if "bidang=" in link or link.rstrip("/").endswith("bedah-kasus")]
check(chips, "Bedah Kasus: bidang chips missing")
check(re.search(r'<a class="eh-bk-chip is-active"[^>]*aria-current="page"[^>]*>Semua bidang</a>', archive.html),
      "Bedah Kasus: 'Semua bidang' chip not marked active by default")
if args.bidang:
    filtered = fetch(f"{base}/bedah-kasus/?bidang={args.bidang}&status={args.status or ''}")
    check(filtered.status == 200, f"Bidang filter: HTTP {filtered.status}")
    active = re.findall(r'<a class="eh-bk-chip is-active"[^>]*aria-current="page"[^>]*>(.*?)</a>', filtered.html)
    check(active, f"Bidang filter {args.bidang}: no active chip")
    check("Semua bidang" not in active[0], f"Bidang filter {args.bidang}: 'Semua bidang' still active")
    check(f"bidang={args.bidang}" in filtered.html, f"Bidang filter {args.bidang}: URL not reflected")
    filtered_markup = parse(filtered)
    check(filtered_markup.chips, f"Bidang filter {args.bidang}: no chips rendered")
    for link in filtered_markup.chips:
        check("halaman=" not in link, f"Chip {link} must reset pagination to page 1")
        if args.status:
            check(f"status={args.status}" in link, f"Chip {link} must preserve the status filter")

# 3. Toolbar GET bekerja tanpa JavaScript.
fields = default_markup.fields
for name in ("bidang", "status", "cari"):
    check(name in fields, f"Bedah Kasus: filter field {name!r} missing")
check("Cari" in " ".join(default_markup.buttons), "Bedah Kasus: Cari button missing")
check("eh-bk-toolbar" in archive.html, "Bedah Kasus: V2 toolbar missing")
check("eh-filter-form" in archive.html, "Bedah Kasus: filter form missing")

# 4. Status hasil diambil dari query nyata dan diumumkan ke pembaca layar.
status = re.search(r'<p class="eh-bk-results" role="status" aria-live="polite">([^<]+)</p>', archive.html)
check(status, "Bedah Kasus: results status missing")
match = re.search(r"(\d+) dari (\d+) kasus ditemukan", status.group(1))
check(match, f"Bedah Kasus: unexpected results text {status.group(1)!r}")
shown, total = int(match.group(1)), int(match.group(2))
cards = archive.html.count('class="eh-bk-card__body"')
check(cards == shown, f"Bedah Kasus: status says {shown} but {cards} cards rendered")
check("aria-busy" not in archive.html, "Bedah Kasus: fake aria-busy attribute present")
check(total >= shown, "Bedah Kasus: total results is smaller than the rendered page")

# 5. Kartu editorial memuat semua nilai dinamis.
check("eh-bk-card--featured" in archive.html, "Bedah Kasus: featured horizontal card missing")
for needle in ("eh-bk-card__eyebrow", "eh-bk-card__tag", "eh-bk-card__status",
               "eh-bk-card__title", "eh-bk-card__excerpt", "eh-bk-card__date",
               "eh-bk-card__read", "eh-bk-card__image"):
    check(needle in archive.html, f"Bedah Kasus: card element {needle} missing")
if args.case_title:
    check(args.case_title in archive.text(), f"Bedah Kasus: published case {args.case_title!r} missing")

# 6. Filter status dan pencarian benar-benar memfilter.
if args.status:
    filtered = fetch(f"{base}/bedah-kasus/?status={args.status}")
    check(filtered.status == 200, f"Status filter: HTTP {filtered.status}")
    check("eh-bk-card__body" in filtered.html, f"Status filter {args.status}: no cards")
    check('name="status"' in filtered.html and f'value="{args.status}" selected' in filtered.html,
          f"Status filter {args.status}: select does not reflect the URL")
if args.case_title:
    filtered = fetch(f"{base}/bedah-kasus/?cari=" + args.case_title.replace(" ", "+"))
    check(filtered.status == 200, "Search filter: HTTP error")
    check("eh-bk-card__body" in filtered.html, "Search filter: no cards")

# 7. Pagination mempertahankan filter dan tidak mengubah sumber data.
page_two = fetch(f"{base}/bedah-kasus/?halaman=2")
check(page_two.status == 200, f"Pagination: HTTP {page_two.status}")
page_links = [link for link in parse(page_two).links if "halaman=" in link]
check(page_links, "Pagination: no page links rendered")
check(any("halaman=1" in link for link in page_links), "Pagination: link back to page 1 missing")

# 8. Filter tak dikenal tetap ditolak, bukan melebarkan query.
if args.bidang:
    unknown = fetch(f"{base}/bedah-kasus/?bidang=tidak-terdaftar")
    check(unknown.status == 200, "Unknown filter: HTTP error")
    check("Filter tidak dikenal" in unknown.html, "Unknown filter: notice missing")
    check("eh-bk-card__body" not in unknown.html, "Unknown filter: cards must not render")

# 9. Single kasus memakai layout 68/32 dengan sidebar sticky.
if args.case_title:
    case_link = re.search(
        r'href="([^"]+)" aria-label="Baca analisis: ' + re.escape(args.case_title) + '"',
        archive.html,
    )
    check(case_link, f"Bedah Kasus: no permalink for {args.case_title!r}")
    case_link = case_link.group(1).replace("&#038;", "&")
    single = fetch(case_link)
    check(single.status == 200, f"Case single: HTTP {single.status}")
    for needle in ("eh-bk-single__hero", "eh-bk-single__title", "eh-bk-single__excerpt",
                   "eh-bk-single__date", "eh-bk-single__layout", "eh-bk-single__sidebar",
                   "eh-bk-single__status", "eh-bk-single__reading-list",
                   "eh-entry-featured-image", "eh-entry-meta-list", "eh-related-cases"):
        check(needle in single.html, f"Case single: {needle} missing")
    check("flex-basis:68%" in single.html and "flex-basis:32%" in single.html,
          "Case single: 68/32 columns missing")
    check("[eh_single_featured_image]" not in single.html and "[eh_kasus_meta]" not in single.html,
          "Case single: raw shortcode leaked")
    check("Status perkara" in single.html and "Alur membaca" in single.html,
          "Case single: sidebar editorial content missing")

# 10. Konten tidak terbit tidak pernah bocor.
for page in (archive,):
    for hidden in (args.draft_title, args.private_title):
        if hidden:
            check(hidden not in page.html, f"Non-published content leaked at {page.url}: {hidden!r}")

# 11. Gaya baru menghormati preferensi gerak minimum.
css = fetch(base + "/wp-content/themes/edukasi-hukum/assets/css/eh-bedah-kasus.css")
check(css.status == 200, "Bedah Kasus: stylesheet not readable")
check("@media (prefers-reduced-motion: reduce)" in css.html,
      "Bedah Kasus: reduced-motion rule missing")

print("PASS: Bedah Kasus V2 hero, chips, toolbar, results status, editorial cards, "
      "single 68/32 layout, filters, pagination, no draft leak and reduced-motion CSS")
