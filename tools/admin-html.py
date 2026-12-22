#!/usr/bin/env python3
"""Mechanical HTML clean-up of www/vicidial/admin.php.

admin.php is 55,000 lines of echo statements, so its markup is improved by
rule instead of by hand. The script is idempotent: run it again after pulling
a new upstream revision and it converts only what is not converted yet.

  1. Form rows  <td align=right>Label: </td><td align=left><input name=x ...>
     get a real <label for=x> and the control gets id=x. A row is skipped when
     the control already has an id, when the label holds a link or a control,
     when the name is built from a PHP variable, or when the id is already
     used somewhere else in the file.
     A control that already has a plain id only gets the label.
  2. List heading rows (<tr bgcolor=black>, on one line or as a run of
     echo "<td>...</td>" lines) use <th scope=col> cells instead of <td>.
     align=left is added where the cell had no align, so the cells keep
     their place without any stylesheet.
  3. Rows that hold nothing but hidden fields (<tr ...><td ...>, empty or with
     <input type=hidden> only) get class=adm-hid, so a stylesheet can take
     them out of the layout; the fields are still submitted.

Usage: python3 tools/admin-html.py [--check]   (--check only reports)
"""
import re
import sys

PATH = 'www/vicidial/admin.php'
check = '--check' in sys.argv
src = open(PATH, encoding='latin-1', newline='').read()
lines = src.split('\n')

Q = r'(?:\\?["\'])?'
ROW = re.compile(
    r'<td align=right>(?P<lab>(?:(?!</td>|<label).)+?)</td>'
    r'(?P<mid><td align=left(?: [^>]*)?>\s*)'
    r'(?P<ctl><(?:input|select|textarea)\b(?P<attrs>[^>]*?)\bname=' + Q + r'(?P<name>[A-Za-z_][A-Za-z0-9_]*)' + Q + r'(?=[\s>])[^>]*>)',
    re.I)
existing_ids = set(re.findall(r'\bid=' + Q + r'([A-Za-z_][A-Za-z0-9_]*)', src, flags=re.I))
js_ids = set(re.findall(r'getElementById\(\\?[\'"]([A-Za-z_][A-Za-z0-9_]*)', src))

stats = {'labels': 0, 'skip_id': 0, 'skip_link': 0, 'skip_type': 0, 'skip_used': 0, 'th_rows': 0, 'hid_rows': 0}   # th_rows counts lines

def fix_row(m):
    lab, ctl, name = m.group('lab'), m.group('ctl'), m.group('name')
    has_id = re.search(r'\bid=' + Q + r'([A-Za-z_][A-Za-z0-9_]*)' + Q + r'(?=[\s>])', ctl, re.I)
    if re.search(r'\bid=', ctl, re.I) and not has_id:
        stats['skip_id'] += 1; return m.group(0)
    if re.search(r'<a\b|<input|<select|<textarea', lab, re.I) or not re.search(r'[A-Za-z]', lab):
        stats['skip_link'] += 1; return m.group(0)
    t = re.search(r'\btype=' + Q + r'(\w+)', ctl, re.I)
    if ctl.lower().startswith('<input') and t and t.group(1).lower() not in ('text', 'password', 'number'):
        stats['skip_type'] += 1; return m.group(0)
    if has_id:
        stats['labels'] += 1
        return '<td align=right><label for=' + has_id.group(1) + '>' + lab + '</label></td>' + m.group('mid') + ctl
    if name in existing_ids or name in js_ids:
        stats['skip_used'] += 1; return m.group(0)
    stats['labels'] += 1
    new_ctl = re.sub(r'(\bname=' + Q + re.escape(name) + Q + r')(?=[\s>])', r'\1 id=' + name, ctl, count=1)
    return '<td align=right><label for=' + name + '>' + lab + '</label></td>' + m.group('mid') + new_ctl

HEAD = re.compile(r'(<tr bgcolor=black>)(.*?)(</tr>)', re.I)
def fix_head(m):
    body = m.group(2)
    if '<th' in body.lower() or '<tr' in body.lower() or '<table' in body.lower() or '<td' not in body.lower():
        return m.group(0)
    stats['th_rows'] += 1
    return m.group(1) + cells(body) + m.group(3)

def cells(text):
    def one(c):
        return '<th scope=col' + ('' if re.search(r'\balign=', c.group(1), re.I) else ' align=left') + c.group(1) + '>'
    text = re.sub(r'<td\b([^>]*)>', one, text, flags=re.I)
    return re.sub(r'</td>', '</th>', text, flags=re.I)

TR_OPEN = re.compile(r'<tr bgcolor=black>(?!.*</tr>)', re.I)
TD_LINE = re.compile(r'^\s*(?:if \([^{]*\)\s*\{\s*)?echo "<td\b', re.I)

HID = re.compile(r'<tr(?P<a>(?: bgcolor=[^\s>]+)?)>(?P<b>(?:<td[^>]*>(?:\s|&nbsp;|<input type=hidden\b[^>]*>)*</td>)+</tr>)', re.I)
def fix_hid(m):
    if 'type=hidden' not in m.group('b').lower():
        return m.group(0)
    stats['hid_rows'] += 1
    return '<tr class=adm-hid' + m.group('a') + '>' + m.group('b')

out = []
in_head = False
for line in lines:
    if '<td align=right>' in line:
        line = ROW.sub(fix_row, line)
    if 'type=hidden' in line.lower() and '<tr' in line.lower():
        line = HID.sub(fix_hid, line)
    if in_head:
        if TD_LINE.search(line) and '<table' not in line.lower():
            ended = '</tr>' in line.lower()
            stats['th_rows'] += 1 if re.search(r'<td\b', line, re.I) else 0
            line = cells(line)
            if ended:
                in_head = False
        else:
            in_head = False
    if 'bgcolor=black' in line.lower():
        line = HEAD.sub(fix_head, line)
        if TR_OPEN.search(line) and line.rstrip().lower().endswith('<tr bgcolor=black>";'):
            in_head = True
    out.append(line)
new = '\n'.join(out)
print(stats, 'changed' if new != src else 'no change')
if not check and new != src:
    open(PATH, 'w', encoding='latin-1', newline='').write(new)
