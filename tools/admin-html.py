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

4. Component classes, styled in www/vicidial/admin_skin.src.css: adm-form on the
   form tables and adm-list on the listing tables (told apart by the cellspacing
   upstream gives them), adm-btn on the submit buttons, adm-title-icon on the icon
   that opens a page title, adm-msg-ok on the bold line that reports a saved change
   and a span.adm-msg-err around the line that reports a refused one.

5. Two lines around the title map capture the name of the page (it is printed inside
   <title>) in $adm_page_name; admin_header.php prints it as the h1 of the top bar.

6. Home page (ADD=999990): class adm-kpis on the table of the four figures, adm-kpi-icon
   on their icons, and the two padding rows of the summary become a new table each.
7. Named sections in the campaign detail, in-group and system settings forms: a
   heading row before the first field of each part (see SECTIONS below).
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

stats = {'labels': 0, 'skip_id': 0, 'skip_link': 0, 'skip_type': 0, 'skip_used': 0, 'th_rows': 0, 'hid_rows': 0,
         'forms': 0, 'lists': 0, 'btns': 0, 'titles': 0, 'msg_ok': 0, 'msg_err': 0,
         'page_name': 0, 'home': 0}   # th_rows counts lines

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

# 4. component classes (styled in www/vicidial/admin_skin.src.css). Every rule only
#    matches markup that has no class yet, so a second run changes nothing.
FORM_T = re.compile(r'<TABLE width=\$?\w+ cellspacing=[235](?: cellpadding=[02])?>', re.I)
LIST_T = re.compile(r'<TABLE width=\$?\w+ cellspacing=0 cellpadding=1>', re.I)
BTN = re.compile(r'<input (?![^>]*\bclass=)(?=[^>]*\btype=submit\b)', re.I)
TITLE = re.compile(r'<img (?![^>]*\bclass=)(?=[^>]*\bwidth=42 height=42)', re.I)
WORDS = r'(?:ADDED|MODIFIED|DELETED|COPIED|RESET|CLEARED|UPDATED|REMOVED|CHANGED)'
MSG_OK = re.compile(r'(echo "<br>)<B>((?:"\._QXZ\(")?[^"\n<]*\b' + WORDS + r'\b)')
MSG_ERR = re.compile(r'^(\s*(?:[^"\n]*\{)?\s*echo "<br>)((?:"\._QXZ\(")?[^"<\n]*\bNOT ' + WORDS + r'\b.*?)((?:<br>)?\\n";\}?\s*)$')
def klass(rx, name, key, line):
    def f(m):
        stats[key] += 1
        return m.group(0)[:m.group(0).index(' ')] + ' class=' + name + m.group(0)[m.group(0).index(' '):]
    return rx.sub(f, line)
def components(line):
    low = line.lower()
    if '<table width=' in low:
        line = klass(FORM_T, 'adm-form', 'forms', line)
        line = klass(LIST_T, 'adm-list', 'lists', line)
    if 'type=submit' in low:
        line = klass(BTN, 'adm-btn', 'btns', line)
    if 'width=42 height=42' in low:
        line = klass(TITLE, 'adm-title-icon', 'titles', line)
    if 'echo "<br>' in line:
        m = MSG_ERR.match(line)
        if m and '<' not in m.group(2).replace('<br>', ''):
            stats['msg_err'] += 1
            line = m.group(1) + '<span class=adm-msg-err>' + m.group(2) + '</span>' + m.group(3)
        elif ' NOT ' not in line and '</B>' in line.upper():
            n = MSG_OK.search(line)
            if n:
                stats['msg_ok'] += 1
                line = line[:n.start()] + n.group(1) + '<B class=adm-msg-ok>' + n.group(2) + line[n.end():]
    return line

out = []
in_head = False
for line in lines:
    if '<td align=right>' in line:
        line = ROW.sub(fix_row, line)
    line = components(line)
    if 'type=hidden' in line.lower() and '<tr' in line.lower():
        line = HID.sub(fix_hid, line)
    if in_head:
        if TD_LINE.search(line) and '<table' not in line.lower():
            ended = '</tr>' in line.lower()
            stats['th_rows'] += 1 if re.search(r'<td\b', line, re.I) else 0
            line = cells(line)
            if ended:
                in_head = False
        elif not line.strip().startswith('#'):
            # a commented-out line inside the heading does not end it
            in_head = False
    if 'bgcolor=black' in line.lower():
        line = HEAD.sub(fix_head, line)
        if TR_OPEN.search(line) and re.search(r'<tr bgcolor=black>(\\n)?";$', line.rstrip(), re.I):
            in_head = True
    out.append(line)
new = '\n'.join(out)

# 5. The name of the page: upstream prints it inside <title>. Two lines capture it in
#    $adm_page_name so that admin_header.php can print it as the h1 of the top bar.
MARK = '# adm: page name'
if MARK not in new:
    t_open = 'echo "<title>"._QXZ("ADMINISTRATION").": ";\n'
    t_close = 'echo "</title>\\n";\n'
    i = new.find(t_open)
    j = new.find(t_close, i) if i >= 0 else -1
    if i >= 0 and j > i:
        new = new[:j] + '$adm_page_name = trim(ob_get_contents()); ob_end_flush();  ' + MARK + '\n' + new[j:]
        new = new[:i + len(t_open)] + 'ob_start();  ' + MARK + '\n' + new[i + len(t_open):]
        stats['page_name'] += 1

# 6. The home page (ADD=999990): the four figures on top are tiles, not page titles,
#    and the voicemail and QC rows become tables (cards) of their own.
KPI_T = 'echo "<center>";\n\t\techo "<TABLE width=$section_width cellpadding=6 cellspacing=0>\\n";'
if KPI_T in new:
    new = new.replace(KPI_T, 'echo "<center>";\n\t\techo "<TABLE class=adm-kpis width=$section_width cellpadding=6 cellspacing=0>\\n";', 1)
    stats['home'] += 1
def kpi_icon(m):
    stats['home'] += 1
    return m.group(0).replace('class=adm-title-icon', 'class=adm-kpi-icon')
new = re.sub(r'rowspan=2><a href=[^\n]*?<img class=adm-title-icon src=\\"images/icon_(?:users|agentsincalls|calls|ringing)\.png\\"', kpi_icon, new)
def pad(m):
    stats['home'] += 1
    return m.group(1) + 'echo "</TABLE>\\n<TABLE class=\\"adm-form adm-card\\" width=$section_width cellspacing=2>\\n";  # adm: card'
PAD = re.compile(r"(\t+)echo \"<tr>\";\n\t+echo \"<td align='left' colspan='4'>&nbsp;</td>\";  # Padding\n\t+echo \"</tr>\";")
new = PAD.sub(pad, new)

# 7. Named sections in the three longest forms (campaign detail ADD=31, in-group
#    ADD=3111, system settings ADD=311111111111111). A heading row, in the markup
#    upstream uses for the sections of the user form, goes before the row of the field
#    named here. Each field must be found exactly once inside the block of its page,
#    or the script stops. "up" moves the heading above the line with that text, when
#    the field itself sits inside a condition that the rest of its section does not.
SECTIONS = {
    '31': [
        ('allow_closers', 'Inbound, email and chat', None),
        ('Dial Status', 'Lists and hopper', '$o=0;'),
        ('dial_method', 'Dialing', None),
        ('campaign_cid', 'Caller ID', None),
        ('campaign_rec_exten', 'Recording', None),
        ('per_call_notes', 'Notes, lead search and script', None),
        ('Answering Machine Message', 'Answering machines', None),
        ('xferconf_a_dtmf', 'Transfers and 3-way calls', None),
        ('timer_action', 'Timer action', None),
        ('scheduled_callbacks', 'Scheduled callbacks', None),
        ('drop_call_seconds', 'Drops and hangup', 'if ($SSoutbound_autodial_active > 0)'),
        ('disable_dispo_screen', 'Dispositions, wrap-up and time limits', None),
        ('use_internal_dnc', 'Do not call and pauses', None),
        ('campaign_stats_refresh', 'Agent screen', None),
        ('manual_dial_override', 'Manual dialing', None),
        ('crm_popup_login', 'URLs and monitoring', None),
        ('custom_one', 'Custom fields', None),
        ('max_inbound_calls', 'Inbound and transfer groups', "if ($campaign_allow_inbound == 'Y')"),
    ],
    '3111': [
        ('next_agent_call', 'Agent selection and script', None),
        ('xferconf_a_dtmf', 'Transfer presets and timer', None),
        ('drop_call_seconds', 'Drops', None),
        ('Call Time', 'After hours', None),
        ('no_agent_no_queue', 'No agents', None),
        ('areacode_filter', 'Filters and call limits', None),
        ('welcome_message_filename', 'Prompts and music on hold', None),
        ('wait_time_option', 'Wait time options', None),
        ('hold_time_option', 'Hold time options', None),
        ('icbq_expiration_hours', 'Callback queue', None),
        ('closing_time_action', 'Closing time', None),
        ('agent_search_list', 'Agent alerts', None),
        ('default_xfer_group', 'Transfers', None),
        ('ingroup_recording_override', 'Recording', None),
        ('answer_sec_pct_rt_stat_one', 'Stats and URLs', None),
        ('uniqueid_status_display', 'Lead data', None),
        ('inbound_survey', 'Survey', None),
        ('custom_one', 'Custom fields', None),
    ],
    '311111111111111': [
        ('use_non_latin', 'Languages and system', None),
        ('admin_modify_refresh', 'Admin screens', None),
        ('timeclock_end_of_day', 'Time and date formats', None),
        ('vdc_agent_api_active', 'Agent screen', None),
        ('sounds_central_control_active', 'Sounds and web paths', None),
        ('auto_dial_limit', 'Dialing', None),
        ('user_territories_active', 'Features', None),
        ('inbound_answer_config', 'Inbound and call limits', None),
        ('custom_fields_enabled', 'Lists', None),
        ('allow_web_debug', 'Logging and monitoring', None),
        ('allow_ip_lists', 'Access', None),
        ('allow_emails', 'Email, chat and push events', None),
        ('log_recording_access', 'Recording', None),
        ('require_password_length', 'Passwords and phones', None),
        ('enable_auto_reports', 'Reports', None),
        ('label_hide_field_logs', 'Field labels', None),
        ('Admin Screen Colors', 'Screen colors', None),
        ('qc_features_active', 'Quality control', None),
        ('default_codecs', 'Webphone and codecs', None),
        ('noanswer_log', 'Logs and storage', None),
        ('enable_queuemetrics_logging', 'QueueMetrics', None),
        ('enable_vtiger_integration', 'Vtiger', None),
    ],
}
stats['sections'] = 0
lines = new.split('\n')
for add, rules in SECTIONS.items():
    starts = [i for i, l in enumerate(lines) if i > 20000 and re.match(r'if \(\$ADD==%s\)\s*$' % add, l)]
    if len(starts) != 1:
        sys.exit('sections: the block of ADD=%s was found %d times' % (add, len(starts)))
    for key, title, up in rules:
        mark = '# adm: section %s %s' % (add, key.replace(' ', '_'))
        if any(mark in l for l in lines):
            continue
        a = starts[0]
        b = next(i for i in range(a + 1, len(lines)) if re.match(r'if \(\$ADD==\d+\)', lines[i]))
        rx = re.compile(r'<label for=%s>' % key if re.match(r'^[a-z_0-9]+$', key) else r'_QXZ\("%s"\)' % re.escape(key))
        hits = [i for i in range(a, b) if rx.search(lines[i]) and '<tr' in lines[i].lower()]
        if len(hits) != 1:
            sys.exit('sections: %s in ADD=%s matches %d rows' % (key, add, len(hits)))
        i = hits[0]
        if up:
            while i > a and lines[i].strip() != up:
                i -= 1
            if i == a or hits[0] - i > 12:
                sys.exit('sections: no line "%s" right above %s in ADD=%s' % (up, key, add))
        tabs = lines[i][:len(lines[i]) - len(lines[i].lstrip('\t'))]
        lines.insert(i, tabs + 'echo "<tr class=adm-section bgcolor=#$SSmenu_background><td colspan=2 align=center><font color=white><B>"._QXZ("%s")."</B></td></tr>\\n";  %s' % (title, mark))
        stats['sections'] += 1
new = '\n'.join(lines)

print(stats, 'changed' if new != src else 'no change')
if not check and new != src:
    open(PATH, 'w', encoding='latin-1', newline='').write(new)
