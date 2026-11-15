#!/usr/bin/env python3
"""Read-only HTTP check of a real WordPress frontend, with plugin active or inactive.

Usage: python test-fse-frontend.py URL --expect active|inactive
Run against a published page using page-diskusi-agenda; no WordPress data is modified.
"""
import argparse
from html.parser import HTMLParser
from urllib.request import urlopen


class Markup(HTMLParser):
    def __init__(self):
        super().__init__()
        self.forms = []
        self.inputs = {}
        self.text = []

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == 'form' and 'eh-question-form' in attrs.get('class', '').split():
            self.forms.append(attrs)
        if tag in ('input', 'textarea') and attrs.get('name'):
            self.inputs[attrs['name']] = attrs

    def handle_data(self, data):
        self.text.append(data)


parser = argparse.ArgumentParser()
parser.add_argument('url', help='Published Diskusi & Agenda page URL')
parser.add_argument('--expect', required=True, choices=('active', 'inactive'))
args = parser.parse_args()
with urlopen(args.url, timeout=30) as response:
    assert response.status == 200, f'Unexpected HTTP status: {response.status}'
    html = response.read().decode('utf-8')
markup = Markup()
markup.feed(html)
text = ' '.join(markup.text)
assert 'Bertanya, mendengar, lalu membaca ulang.' in text, 'Diskusi pattern not rendered'
assert '[eh_question_form]' not in html, 'Raw shortcode leaked into the page'
if args.expect == 'active':
    assert len(markup.forms) == 1, 'Expected one question form'
    assert markup.forms[0].get('method', '').lower() == 'post'
    assert 'admin-post.php' in markup.forms[0].get('action', '')
    assert markup.inputs.get('action', {}).get('value') == 'eh_submit_question'
    assert markup.inputs.get('eh_question_nonce', {}).get('value'), 'Nonce missing'
    assert markup.inputs.get('eh_page_id', {}).get('value', '0') != '0', 'Page ID missing'
    assert 'eh_website' in markup.inputs and 'eh_question' in markup.inputs
    assert 'Formulir pertanyaan belum tersedia' not in text
else:
    assert not markup.forms, 'Form should not be active without the plugin'
    assert 'Formulir pertanyaan belum tersedia' in text, 'Fallback missing'
print(f'PASS: WordPress frontend Diskusi template, plugin {args.expect}, no raw shortcode')
