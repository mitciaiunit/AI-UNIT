"""Apply a returned AI4AI text review (.docx) to pages/ai4ai-content.json.

The review document is generated from the page text (one table row per line,
with a grey "Reference" code). The reviewer edits the English, French and
Kreol columns with Track Changes on. This script reads the returned file as if
every tracked change were accepted (struck-through text counts as deleted), compares each line with the text it was
sent with (review-source-strings.json, beside this file), and reports or
applies the differences.

  python tools/ai4ai-review/import_review.py returned.docx            # report only
  python tools/ai4ai-review/import_review.py returned.docx --apply    # also write the JSON

Bold text becomes <strong> only in the two lines that allow markup (context,
fair); everywhere else it is plain text. Lines whose {placeholders} no longer
match the English are reported and NOT applied, because the page fills those in.
Word comments, the Notes column and anything typed outside the tables (for
example a note under a screenshot) are listed for a person to read.
"""
import html
import json
import re
import sys
import zipfile
import xml.etree.ElementTree as ET
from pathlib import Path

W = '{http://schemas.openxmlformats.org/wordprocessingml/2006/main}'
SKIP = {W + 'del', W + 'moveFrom', W + 'delText'}
HTML_KEYS = {'context', 'fair'}
NOT_IN_EN = '(not shown in English)'
HERE = Path(__file__).resolve().parent
CONTENT = HERE.parents[1] / 'pages' / 'ai4ai-content.json'


def bold(run):
    rpr = run.find(W + 'rPr')
    b = rpr.find(W + 'b') if rpr is not None else None
    return b is not None and b.get(W + 'val', 'true') not in ('0', 'false')


def struck(run):
    """Reviewers sometimes strike text through instead of deleting it."""
    rpr = run.find(W + 'rPr')
    if rpr is None:
        return False
    return any(s is not None and s.get(W + 'val', 'true') not in ('0', 'false') for s in (rpr.find(W + 'strike'), rpr.find(W + 'dstrike')))


def runs_of(el, out):
    """(text, bold) pairs in document order, with deleted and struck-through text left out."""
    for child in el:
        if child.tag in SKIP:
            continue
        if child.tag == W + 'r':
            if struck(child):
                continue
            text = ''.join((t.text or '') if t.tag == W + 't' else ' ' for t in child if t.tag in (W + 't', W + 'tab', W + 'br', W + 'cr'))
            if text:
                out.append((text, bold(child)))
        else:
            runs_of(child, out)


def cell_runs(tc):
    out = []
    for i, p in enumerate(tc.iter(W + 'p')):
        if i:
            out.append((' ', False))
        runs_of(p, out)
    return out


def as_plain(runs):
    return re.sub(r'\s+', ' ', ''.join(t for t, _ in runs)).strip()


def as_html(runs):
    merged = []
    for text, b in runs:
        if merged and merged[-1][1] == b:
            merged[-1][0] += text
        else:
            merged.append([text, b])
    out = ''.join(f'<strong>{html.escape(t, quote=False)}</strong>' if b and t.strip() else html.escape(t, quote=False) for t, b in merged)
    return re.sub(r'\s+', ' ', out).strip()


def target(content, ref, lang):
    """The dict that holds this line, and its key: content[...][lang]."""
    kind, _, key = ref.partition(':')
    if kind == 'str':
        return content['strings'][key]
    if kind == 'meta':
        return content['strings']['meta_' + key]
    if kind == 'group-label':
        return content['groups'][key]['label']
    if kind == 'group-who':
        return content['groups'][key]['who']
    if kind == 'blurb':
        return content['programs'][key]['blurb']
    raise KeyError(ref)


def main():
    sys.stdout.reconfigure(encoding='utf-8')
    args = [a for a in sys.argv[1:] if not a.startswith('--')]
    apply = '--apply' in sys.argv
    if not args:
        print(__doc__)
        return 2
    source = {r['ref']: r for r in json.loads((HERE / 'review-source-strings.json').read_text(encoding='utf-8'))}
    z = zipfile.ZipFile(args[0])
    root = ET.fromstring(z.read('word/document.xml'))

    found, changes, notes, held, unknown = set(), [], [], [], []
    for tr in root.iter(W + 'tr'):
        cells = tr.findall(W + 'tc')
        if len(cells) != 5:
            continue
        ref = as_plain(cell_runs(cells[0]))
        if ref.startswith('Reference'):
            continue
        if ref not in source:
            unknown.append(ref)
            continue
        found.add(ref)
        key = ref.partition(':')[2]
        for col, lang in ((1, 'en'), (2, 'fr'), (3, 'km')):
            runs = cell_runs(cells[col])
            new = as_html(runs) if (ref.startswith('str:') and key in HTML_KEYS) else html.unescape(as_plain(runs))
            old = (source[ref][lang] or '').strip()
            if lang == 'en' and new == NOT_IN_EN:
                continue
            if new == old:
                continue
            item = {'ref': ref, 'lang': lang, 'before': old, 'after': new, 'section': source[ref]['section']}
            want = sorted(set(re.findall(r'\{\w+\}', source[ref]['en'] or '')))
            have = sorted(set(re.findall(r'\{\w+\}', new)))
            if want != have and new != '':
                item['problem'] = f'placeholders {want} expected, found {have}'
                held.append(item)
            else:
                changes.append(item)
        note = as_plain(cell_runs(cells[4]))
        if note != (source[ref]['note'] or '').strip():
            notes.append({'ref': ref, 'note': note})

    # Notes typed anywhere else (under a screenshot, on the cover page) are
    # tracked insertions outside the tables. They are instructions for a
    # person, so they are listed, never applied.
    parent = {c: p for p in root.iter() for c in p}
    def in_table(el):
        while el in parent:
            el = parent[el]
            if el.tag == W + 'tbl':
                return True
        return False
    outside = {}
    for ins in root.iter(W + 'ins'):
        if in_table(ins):
            continue
        p = ins
        while p in parent and p.tag != W + 'p':
            p = parent[p]
        text = ''.join(t.text or '' for t in ins.iter(W + 't'))
        if text.strip():
            outside[p] = outside.get(p, '') + text
    added = [re.sub(r'\s+', ' ', t).strip() for t in outside.values()]

    comments = []
    if 'word/comments.xml' in z.namelist():
        for c in ET.fromstring(z.read('word/comments.xml')).iter(W + 'comment'):
            comments.append(f"{c.get(W + 'author')}: " + ' '.join((t.text or '') for t in c.iter(W + 't')))

    missing = sorted(set(source) - found)
    print(f'Rows read: {len(found)} of {len(source)}. Changes: {len(changes)}. Held back: {len(held)}. Notes: {len(notes)}. Comments: {len(comments)}. Added outside the tables: {len(added)}.')
    for a in added:
        print(f'\nADDED OUTSIDE THE TABLES (read and act on it by hand): {a}')
    for label, items in (('MISSING ROWS (reference edited or row deleted)', missing), ('UNRECOGNISED REFERENCES', unknown)):
        if items:
            print(f'\n{label}: ' + ', '.join(items))
    for c in changes:
        dash = '  [contains an em dash]' if '—' in c['after'] else ''
        print(f"\n[{c['section']}] {c['ref']} ({c['lang']}){dash}\n  was: {c['before']}\n  now: {c['after']}")
    for c in held:
        print(f"\nHELD BACK {c['ref']} ({c['lang']}): {c['problem']}\n  now: {c['after']}")
    for n in notes:
        print(f"\nNOTE {n['ref']}: {n['note']}")
    for c in comments:
        print(f'\nCOMMENT {c}')

    if apply and changes:
        content = json.loads(CONTENT.read_text(encoding='utf-8'))
        for c in changes:
            target(content, c['ref'], c['lang'])[c['lang']] = c['after']
        CONTENT.write_text(json.dumps(content, ensure_ascii=False, indent=2) + '\n', encoding='utf-8')
        print(f'\nApplied {len(changes)} changes to {CONTENT}.')
    return 0


if __name__ == '__main__':
    sys.exit(main())
