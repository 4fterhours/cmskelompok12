#!/usr/bin/env python3
"""Static and optional HTTP checks for the dynamic Bedah Kasus experience.

Static: python tests/test-bedah-kasus.py
HTTP:   python tests/test-bedah-kasus.py http://localhost/cms/bedah-kasus/
        --expect-title "Published case" --hidden-title "Draft case"
"""
from __future__ import annotations

import argparse
import json
import re
from html.parser import HTMLParser
from pathlib import Path
from urllib.request import Request, urlopen


THEME = Path(__file__).resolve().parents[1]
PATTERN = THEME / "patterns" / "halaman-bedah-kasus.php"
FUNCTIONS = THEME / "functions.php"
RENDERER = THEME / "inc" / "bedah-kasus.php"
STYLE = THEME / "assets" / "css" / "eh-bedah-kasus.css"
SCRIPT = THEME / "assets" / "js" / "eh-bedah-kasus.js"
SINGLE = THEME / "templates" / "single-kasus.html"


class PageMarkup(HTMLParser):
    def __init__(self) -> None:
        super().__init__()
        self.classes: set[str] = set()
        self.names: set[str] = set()
        self.text: list[str] = []

    def handle_starttag(self, tag: str, attrs: list[tuple[str, str | None]]) -> None:
        values = dict(attrs)
        self.classes.update((values.get("class") or "").split())
        if values.get("name"):
            self.names.add(values["name"])

    def handle_data(self, data: str) -> None:
        self.text.append(data)


parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument("url", nargs="?", help="Optional published Bedah Kasus page URL")
parser.add_argument("--expect-title", help="A Published case title that must appear in server HTML")
parser.add_argument("--hidden-title", help="A Draft case title that must not appear in public HTML")
args = parser.parse_args()

pattern = PATTERN.read_text(encoding="utf-8")
functions = FUNCTIONS.read_text(encoding="utf-8")
renderer = RENDERER.read_text(encoding="utf-8")
style = STYLE.read_text(encoding="utf-8")
script = SCRIPT.read_text(encoding="utf-8")
single = SINGLE.read_text(encoding="utf-8")

assert "[eh_case_explorer]" in pattern, "Bedah Kasus pattern must render the explorer shortcode"
assert "eh-case-hero__visual" in pattern and "eh-case-guide-grid" in pattern
assert "CONTOH BEDAH" not in pattern and "SIMULASI" not in pattern, "Old static demo cards remain"

# Validate block attributes and opening/closing delimiters in the FSE pattern.
stack: list[str] = []
for match in re.finditer(r"<!--\s*(/?)wp:([a-z0-9-]+)(?:\s+(\{.*?\}))?\s*(/?)-->", pattern, re.S):
    closing, block_name, attributes, self_closing = match.groups()
    if attributes:
        json.loads(attributes)
    if closing:
        assert stack, f"Unexpected closing block: {block_name}"
        expected = stack.pop()
        assert expected == block_name, f"Block nesting mismatch: expected {expected}, got {block_name}"
    elif not self_closing:
        stack.append(block_name)
assert not stack, f"Unclosed blocks: {stack}"

assert "inc/bedah-kasus.php" in functions
assert "eh_enqueue_case_explorer_assets" in functions
assert "eh-case-explorer" in functions and "wp/v2/kasus" in functions
assert "is_singular( 'kasus' )" in functions, "Single-case template must enqueue its stylesheet"
assert "[eh_case_explorer]" in functions
assert "post_type'           => 'kasus'" in renderer
assert "post_status'         => 'publish'" in renderer
assert "'taxonomy' => 'bidang_hukum'" in renderer
assert "'taxonomy' => 'status_kasus'" in renderer
assert "'s' = $search" in renderer or "$query_args['s'] = $search" in renderer
assert "eh_case_explorer_render_card" in renderer
assert "wp_get_attachment_image" in renderer
assert 'aria-current="true"' in renderer
assert "aria-pressed" not in renderer, "Filter links should use aria-current, not aria-pressed"

assert "fetch( url.href" in script
assert "url.searchParams.set( 'search'" in script
assert "url.searchParams.set( 'bidang_hukum'" in script
assert "url.searchParams.set( 'status_kasus'" in script
assert "textContent" in script
assert "innerHTML" not in script, "Do not insert REST response markup as HTML"
assert "prefers-reduced-motion" in script
assert "aria-current" in script and "aria-pressed" not in script

# The single CPT template must use native post blocks and balanced serialization.
stack = []
for match in re.finditer(r"<!--\s*(/?)wp:([a-z0-9-]+)(?:\s+(\{.*?\}))?\s*(/?)-->", single, re.S):
    closing, block_name, attributes, self_closing = match.groups()
    if attributes:
        json.loads(attributes)
    if closing:
        assert stack and stack.pop() == block_name, f"Single case template: incorrect closing {block_name}"
    elif not self_closing:
        stack.append(block_name)
assert not stack, f"Unclosed single-case blocks: {stack}"
for block in ("wp:post-title", "wp:post-excerpt", "wp:post-content", '"term":"bidang_hukum"', '"term":"status_kasus"'):
    assert block in single, f"Single case template is missing {block}"

assert "@media (max-width: 1024px)" in style
assert "@media (max-width: 680px)" in style
assert "@media (prefers-reduced-motion: reduce)" in style
assert ".eh-case-card--featured" in style
assert ".eh-case-explorer__filters" in style

print("PASS: Bedah Kasus pattern and single template blocks, dynamic CPT query, taxonomy filters, search, REST enhancement, accessible filter state, responsive CSS, and reduced-motion checks")

if args.url:
    request = Request(args.url, headers={"User-Agent": "Edukasi-Hukum-Bedah-Kasus-Test/1.0"})
    with urlopen(request, timeout=30) as response:
        assert response.status == 200, f"Unexpected HTTP status: {response.status}"
        html = response.read().decode("utf-8", errors="replace")

    page = PageMarkup()
    page.feed(html)
    text = " ".join(page.text)
    assert "eh-case-explorer" in page.classes, "Case explorer shortcode did not render"
    assert "eh-case-hero" in page.classes, "Bedah Kasus hero missing"
    assert "eh-case-guide-grid" in page.classes, "Case reading guide missing"
    assert "eh_case_search" in page.names, "Search field missing"
    if args.expect_title:
        assert args.expect_title in text, f"Published case title not found: {args.expect_title}"
    if args.hidden_title:
        assert args.hidden_title not in text, f"Draft title leaked into public page: {args.hidden_title}"
    print("PASS: HTTP Bedah Kasus page renders the explorer and requested Published/Draft visibility checks")
