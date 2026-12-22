#!/usr/bin/env python3
"""Give the admin pages that print no header the look of the reports.

These pages (old stand-alone reports, the closer page, the help page) print their own <BODY> and never load admin_header.php, so
the skin does not reach them. This script adds two things to each, and nothing else:

  - <link rel=stylesheet href=admin_skin.css> right before the <BODY> tag
  - class=adm-plain on that tag, which is what the report rules of the skin match

No attribute is quoted, because some of the tags sit inside PHP strings. The script
can be run again: a page that has the class already is left alone.

    python3 tools/admin-plain.py            # apply
    python3 tools/admin-plain.py --check    # report only
"""
import re
import sys

# Left out on purpose, because they could not be opened in a working state on the test
# system and so were never looked at with the skin: qc_modify_lead, vdremote, sph_report,
# closer_dispo, closer_popup, remote_dispo.
PAGES = """AST_agent_disposition AST_agent_time_sheet_archive AST_email_log_display
AST_inboundEXTstats AST_inboundEXTstats_department AST_timeonVDADallREC phone_stats help
voice_lab closer send_CID_call""".split()

BODY = re.compile(r'<BODY\b', re.I)
check = '--check' in sys.argv
done = skipped = 0
for name in PAGES:
    path = 'www/vicidial/%s.php' % name
    with open(path, encoding='latin-1', newline='') as f:
        src = f.read()
    if 'adm-plain' in src:
        skipped += 1
        continue
    hits = BODY.findall(src)
    if len(hits) != 1:
        print('%s: %d <BODY> tags, left alone' % (path, len(hits)))
        continue
    new = BODY.sub(lambda m: '<link rel=stylesheet href=admin_skin.css>' + m.group(0) + ' class=adm-plain', src, count=1)
    done += 1
    if not check:
        with open(path, 'w', encoding='latin-1', newline='') as f:
            f.write(new)
print('%d page(s) %s, %d already done' % (done, 'would change' if check else 'changed', skipped))
