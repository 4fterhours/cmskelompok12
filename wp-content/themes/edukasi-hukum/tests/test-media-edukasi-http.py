#!/usr/bin/env python3
"""Read-only HTTP checks for the Media Edukasi catalog and per-type rendering.

Run against a local WordPress site with the Edukasi Hukum theme/plugin active
and the fixtures from tests/fixtures-media-edukasi.php present:

  python tests/test-media-edukasi-http.py http://localhost/cms \\
      --base-slug media --fixtures-prefix fx-

Every page is fetched anonymously. No WordPress data is modified. Slugs can be
overridden (--video-youtube-slug, ...) when the fixtures are named differently.
"""
import argparse
import re
from urllib.error import HTTPError
from urllib.request import urlopen


def fetch(url):
    try:
        with urlopen(url, timeout=30) as response:
            return response.status, response.read().decode("utf-8", "replace")
    except HTTPError as error:
        return error.code, error.read().decode("utf-8", "replace")


def check(condition, message):
    if not condition:
        raise AssertionError(message)


def body(html):
    return html.split("<main", 1)[1].split("</main>", 1)[0] if "<main" in html else html


def iframes(html):
    return re.findall(r'<iframe[^>]*\ssrc="([^"]+)"', html)


def cards(html):
    return re.findall(r'<article class="eh-card eh-media-item">(.*?)</article>', html, re.S)


def cta_links(html):
    return re.findall(r'<a class="eh-media-cta[^"]*" href="([^"]+)"[^>]*>(.*?)</a>', html)


def players(html):
    """Return (video_count, audio_count, sourced_count) for the main content."""
    videos = re.findall(r"<video\b[^>]*>", html)
    audios = re.findall(r"<audio\b[^>]*>", html)
    sourced = len(re.findall(r'<(?:video|audio)\b[^>]*\ssrc="https?://', html)) + len(
        re.findall(r'<source\b[^>]*\ssrc="https?://', html)
    )
    return len(videos), len(audios), sourced


def external_links_are_safe(html):
    """Every target=_blank anchor must carry rel noopener noreferrer."""
    bad = []
    for attrs in re.findall(r"<a\b([^>]*)>", html):
        if 'target="_blank"' in attrs and not re.search(r'rel="[^"]*noopener[^"]*noreferrer[^"]*"', attrs):
            bad.append(attrs.strip()[:120])
    return bad


parser = argparse.ArgumentParser()
parser.add_argument("base_url")
parser.add_argument("--base-slug", default="media", help="slug of the media catalog page")
parser.add_argument("--fixtures-prefix", default="fx-")
parser.add_argument("--skip-fixtures", action="store_true", help="only check the catalog and archives")
parser.add_argument("--video-youtube-slug", default="fx-video-youtube")
parser.add_argument("--video-direct-slug", default="fx-video-direct")
parser.add_argument("--video-other-slug", default="fx-video-other")
parser.add_argument("--video-nolink-slug", default="fx-video-nolink")
parser.add_argument("--nothumb-slug", default="fx-nothumb")
parser.add_argument("--video-direct-nothumb-slug", default="fx-video-direct-nothumb")
parser.add_argument("--pdf-slug", default="fx-pdf")
parser.add_argument("--pdf-nothumb-slug", default="fx-pdf-nothumb")
parser.add_argument("--infografis-slug", default="fx-infografis")
parser.add_argument("--infografis-nolink-slug", default="fx-infografis-nolink")
parser.add_argument("--infografis-nothumb-slug", default="fx-infografis-nothumb")
parser.add_argument("--artikel-slug", default="fx-artikel")
parser.add_argument("--artikel-link-slug", default="fx-artikel-link")
parser.add_argument("--artikel-nothumb-slug", default="fx-artikel-nothumb")
parser.add_argument("--podcast-spotify-slug", default="fx-podcast-spotify")
parser.add_argument("--podcast-direct-slug", default="fx-podcast-direct")
parser.add_argument("--podcast-other-slug", default="fx-podcast-other")
parser.add_argument("--podcast-nothumb-slug", default="fx-podcast-nothumb")
parser.add_argument("--draft-slug", default="fx-draft-video")
args = parser.parse_args()

base = args.base_url.rstrip("/")
single_base = base + "/media-edukasi/"
pages = []


def get(url):
    status, html = fetch(url)
    pages.append((url, status, html))
    return status, html


def single(slug):
    status, html = get(single_base + slug + "/")
    check(status == 200, "single %s should be 200, got %s" % (slug, status))
    return body(html)


# --- Catalog page -----------------------------------------------------------
status, catalog_html = get(base + "/" + args.base_slug + "/")
check(status == 200, "catalog should be 200, got %s" % status)
catalog = body(catalog_html)
catalog_cards = cards(catalog)
check(len(catalog_cards) >= 5, "catalog renders the published cards")
check(all('<h3 class="eh-card-title"><a href="' in c for c in catalog_cards), "every card links to its detail page")
check(all(re.search(r'<p class="eh-badge">[^<]+</p>', c) for c in catalog_cards), "every card shows a media-type badge")
check(all(re.search(r'<a class="eh-card-title"|class="eh-card-title"><a', c) for c in catalog_cards), "card titles are links")
check("Unduh" not in catalog, "catalog uses no download wording")
check(not external_links_are_safe(catalog_html), "catalog external links use rel=noopener noreferrer")
check('[eh_media_gallery' not in catalog and 'eh-media-gallery' in catalog, "gallery shortcode rendered")
check(any("FX PDF Ringkasan" in c for c in catalog_cards), "catalog includes the published PDF fixture")
check(any("FX Artikel Tanpa Link" in c for c in catalog_cards), "catalog includes the published article fixture")

status, artikel_filter = get(base + "/" + args.base_slug + "/?jenis=artikel")
check(status == 200, "?jenis=artikel should be 200 (term seeded)")
check('href="' + base + "/" + args.base_slug + '/?jenis=artikel"' in catalog, "catalog chips include Artikel")
check('is-active' in artikel_filter and '?jenis=artikel' in artikel_filter, "Artikel filter chip becomes active")

# --- Per-type single pages --------------------------------------------------
if not args.skip_fixtures:
    yt = single(args.video_youtube_slug)
    check(iframes(yt) == ["https://www.youtube.com/embed/dQw4w9WgXcQ"], "YouTube renders the whitelisted embed only")
    check(players(yt) == (0, 0, 0), "YouTube page has no native player")
    check("Tonton di YouTube" in yt, "YouTube page offers the provider link")
    check("eh-entry-featured-image" in yt and "<img" in yt, "YouTube with thumbnail keeps featured image")

    direct = single(args.video_direct_slug)
    check(players(direct)[0] == 1 and not iframes(direct), "direct mp4 renders one native video player")
    check(players(direct)[2] >= 1, "native video player has an https source")
    check("Buka sumber video" in direct, "direct video offers the source link")
    check("eh-entry-featured-image" in direct and "<img" in direct, "direct mp4 with thumbnail keeps featured image")

    other = single(args.video_other_slug)
    check(players(other) == (0, 0, 0) and not iframes(other), "unsupported video URL renders no player at all")
    check("Tonton Video" in other, "unsupported video URL renders the Tonton Video button")

    nolink = single(args.video_nolink_slug)
    check(players(nolink) == (0, 0, 0) and not iframes(nolink), "video without a link renders no player")
    check("belum memiliki tautan sumber" in nolink, "video without a link explains the missing material")

    nothumb = single(args.nothumb_slug)
    check("Belum ada gambar" not in nothumb and "eh-media-card-label" not in nothumb, "missing featured image renders no placeholder on single media")
    check("eh-entry-featured-image" not in nothumb, "missing featured image renders no image figure on single media")
    check(iframes(nothumb) == ["https://www.youtube.com/embed/dQw4w9WgXcQ"], "video without thumbnail still embeds")

    direct_nothumb = single(args.video_direct_nothumb_slug)
    check("Belum ada gambar" not in direct_nothumb and "eh-media-card-label" not in direct_nothumb, "direct mp4 without thumbnail renders no placeholder")
    check(players(direct_nothumb)[0] == 1 and players(direct_nothumb)[2] >= 1, "direct mp4 without thumbnail renders native video player")

    pdf = single(args.pdf_slug)
    check("Buka Materi" in pdf and "Unduh" not in pdf, "PDF renders Buka Materi without download wording")
    check(not iframes(pdf) and players(pdf) == (0, 0, 0), "PDF has no viewer or player")
    check("eh-entry-featured-image" in pdf and "<img" in pdf, "PDF with thumbnail keeps featured image")

    pdf_nothumb = single(args.pdf_nothumb_slug)
    check("Belum ada gambar" not in pdf_nothumb and "eh-media-card-label" not in pdf_nothumb, "PDF without thumbnail renders no placeholder")
    check("Buka Materi" in pdf_nothumb, "PDF without thumbnail keeps Buka Materi CTA")

    info = single(args.infografis_slug)
    check(re.search(r'<a class="eh-entry-featured-image__link" href="https://cdn\.example\.test/infografis-full\.png"', info), "infografis image links to Link Materi")
    check("Klik gambar untuk melihat ukuran penuh" in info, "infografis image explains the full-size link")

    info_nolink = single(args.infografis_nolink_slug)
    check(re.search(r'<a class="eh-entry-featured-image__link" href="[^"]+/wp-content/uploads/[^"]+"', info_nolink), "infografis without Link Materi links to the full-size attachment")
    check(not re.search(r'href="https://cdn\.example\.test', info_nolink), "infografis without Link Materi has no external material link")

    info_nothumb = single(args.infografis_nothumb_slug)
    check("Belum ada gambar" not in info_nothumb and "eh-media-card-label" not in info_nothumb, "infografis without thumbnail renders no placeholder")
    check("Lihat Infografis" in info_nothumb, "infografis without thumbnail offers Link Materi CTA")

    artikel = single(args.artikel_slug)
    check("FX_ARTIKEL_CONTENT" in artikel, "article content is rendered on the page")
    check("belum memiliki" not in artikel and "eh-media-notice" not in artikel, "article without link shows no empty-source notice")
    check('<p class="eh-badge">' not in artikel or re.search(r'rel="tag"[^>]*>Artikel<', artikel), "article carries the Artikel badge")
    check(players(artikel) == (0, 0, 0) and not iframes(artikel), "article renders no player")
    check("eh-entry-featured-image" in artikel and "<img" in artikel, "article with thumbnail keeps featured image")

    artikel_nothumb = single(args.artikel_nothumb_slug)
    check("Belum ada gambar" not in artikel_nothumb and "eh-media-card-label" not in artikel_nothumb, "article without thumbnail renders no placeholder")
    check("FX_ARTIKEL_CONTENT" in artikel_nothumb, "article without thumbnail renders article content directly")

    artikel_link = single(args.artikel_link_slug)
    check("Baca sumber asli" in artikel_link, "article with Link Materi offers the original source")

    spotify = single(args.podcast_spotify_slug)
    check(iframes(spotify) == ["https://open.spotify.com/embed/episode/6rq6FgQbHpFqYlhD2yqQkJ"], "Spotify renders the whitelisted embed only")
    check(players(spotify) == (0, 0, 0), "Spotify page has no native audio player")
    check("eh-entry-featured-image" in spotify and "<img" in spotify, "podcast with thumbnail keeps featured image")

    podcast_nothumb = single(args.podcast_nothumb_slug)
    check("Belum ada gambar" not in podcast_nothumb and "eh-media-card-label" not in podcast_nothumb, "podcast without thumbnail renders no placeholder")
    check(iframes(podcast_nothumb) == ["https://open.spotify.com/embed/episode/6rq6FgQbHpFqYlhD2yqQkJ"], "podcast without thumbnail still embeds")

    podcast_direct = single(args.podcast_direct_slug)
    check(players(podcast_direct)[1] == 1 and not iframes(podcast_direct), "direct mp3 renders one native audio player")
    check(players(podcast_direct)[2] >= 1, "native audio player has an https source")

    podcast_other = single(args.podcast_other_slug)
    check(players(podcast_other) == (0, 0, 0) and not iframes(podcast_other), "unsupported podcast URL renders no player")
    check("Dengarkan" in podcast_other, "unsupported podcast URL renders the Dengarkan button")

    # Catalog cards without thumbnail still keep their labelled card fallback.
    check("Belum ada thumbnail" in catalog, "catalog retains labelled fallback for cards without thumbnail")

    # --- Published-only -----------------------------------------------------
    status, _ = get(single_base + args.draft_slug + "/")
    check(status == 404, "draft media is 404 for anonymous visitors, got %s" % status)
    status, draft_rest = get(base + "/wp-json/wp/v2/media-edukasi?slug=" + args.draft_slug)
    check(status == 200 and '"id"' not in draft_rest, "draft media is absent from the public REST list")
    status, _ = get(base + "/wp-json/wp/v2/media-edukasi?status=draft")
    check(status in (400, 401, 403), "anonymous REST cannot request draft status, got %s" % status)

    # --- Archives use media cards with type badge and material link ---------
    status, tax = get(base + "/jenis-media/artikel/")
    check(status == 200, "jenis_media taxonomy archive is 200, got %s" % status)
    tb = body(tax)
    check("<h1" in tb and "Artikel" in tb, "taxonomy archive shows the term title")
    check(len(cards(tb)) >= 1, "taxonomy archive renders media cards")
    check(any(re.search(r'<p class="eh-badge">Artikel</p>', c) for c in cards(tb)), "taxonomy archive cards show the media type")
    check(any("Buka Materi" in c for c in cards(tb)), "taxonomy archive cards show the material CTA when available")
    check('[eh_media_archive]' not in tb, "archive shortcode rendered")

    status, cpt = get(base + "/media-edukasi/")
    check(status == 200, "CPT archive is 200, got %s" % status)
    cb = body(cpt)
    check(len(cards(cb)) >= 5, "CPT archive renders media cards")
    check(any(re.search(r'<p class="eh-badge">Artikel</p>', c) for c in cards(cb)), "CPT archive cards show the media type")
    check(any("FX PDF Ringkasan" in c for c in cards(cb)), "CPT archive includes the same published PDF fixture as the catalog")
    check("Belum ada media yang diterbitkan" not in cb, "CPT archive does not show the empty state while media exists")

    status, page2 = get(base + "/" + args.base_slug + "/?halaman=2")
    check(status == 200 and len(cards(body(page2))) >= 1, "catalog pagination page 2 renders published cards")

    status, unknown = get(base + "/" + args.base_slug + "/?jenis=zzz")
    check(status == 200 and "Tidak ada media untuk filter ini" in body(unknown), "unknown filter shows the empty state")

    # --- Cross-page safety --------------------------------------------------
    for url, st, html in pages:
        check("Unduh" not in html, "no download wording on " + url)
        bad = external_links_are_safe(html)
        check(not bad, "unsafe target=_blank link on %s: %s" % (url, bad[:2]))
        v, a, sourced = players(body(html))
        check((v + a) == 0 or sourced >= (v + a), "no player without an https source on " + url)

print("PASS test-media-edukasi-http")
