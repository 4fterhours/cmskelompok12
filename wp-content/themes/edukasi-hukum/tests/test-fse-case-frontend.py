#!/usr/bin/env python3
"""Read-only HTTP check of a real WordPress frontend, with plugin active or inactive.

Usage: python test-fse-case-frontend.py URL --expect active|inactive
Run against a published page using page-kontak-kirim-kasus; no WordPress data is modified.
"""
import argparse
from html.parser import HTMLParser
from urllib.request import urlopen


class Markup(HTMLParser):
    def __init__(self):
        super().__init__()
        self.forms = []
        self.inputs = {}
        self.selects = {}
        self.text = []

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == 'form' and 'eh-case-form' in attrs.get('class', '').split():
            self.forms.append(attrs)
        if tag in ('input', 'textarea', 'select') and attrs.get('name'):
            self.inputs[attrs['name']] = attrs
            if tag == 'select':
                self.selects[attrs['name']] = []

    def handle_data(self, data):
        self.text.append(data)


parser = argparse.ArgumentParser()
parser.add_argument('url', help='Published Kontak & Kirim Kasus page URL')
parser.add_argument('--expect', required=True, choices=('active', 'inactive'))
args = parser.parse_args()
with urlopen(args.url, timeout=30) as response:
    assert response.status == 200, f'Unexpected HTTP status: {response.status}'
    html = response.read().decode('utf-8')
markup = Markup()
markup.feed(html)
text = ' '.join(markup.text)
assert 'Ceritakan yang terjadi, tanpa data berlebih.' in text, 'Kontak pattern not rendered'
assert '[eh_case_form]' not in html, 'Raw shortcode leaked into the page'
assert 'type="file"' not in html, 'Attachment field must not be present'
if args.expect == 'active':
    assert len(markup.forms) == 1, 'Expected one case form'
    assert markup.forms[0].get('method', '').lower() == 'post'
    assert 'admin-post.php' in markup.forms[0].get('action', '')
    assert markup.inputs.get('action', {}).get('value') == 'eh_submit_case'
    assert markup.inputs.get('eh_case_nonce', {}).get('value'), 'Nonce missing'
    assert markup.inputs.get('eh_page_id', {}).get('value', '0') != '0', 'Page ID missing'
    for field in ('eh_case_name', 'eh_case_email', 'eh_case_title', 'eh_case_field',
                  'eh_case_chronology', 'eh_case_consent', 'eh_website'):
        assert field in markup.inputs, f'Field missing: {field}'
    assert 'Formulir kirim kasus belum tersedia' not in text
else:
    assert not markup.forms, 'Form should not be active without the plugin'
    assert 'Formulir kirim kasus belum tersedia' in text, 'Fallback missing'
print(f'PASS: WordPress frontend Kontak template, plugin {args.expect}, no raw shortcode')
