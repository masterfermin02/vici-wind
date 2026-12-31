# vici-wind

The [VICIdial](https://www.vicidial.org/) agent screen with a new visual layer built with
[Tailwind CSS](https://tailwindcss.com/) v4.

- **Base:** VICIdial SVN trunk, revision 4073 (`svn://svn.eflo.net/agc_2-X/trunk`),
  agent screen version 2.14-733c, build 261213-2305.
- **Scope:** the agent interface (`www/agc`), plus the admin: a board for the real-time
  report (`www/vicidial/realtime_report.php` and `AST_timeonVDADall.php`), a search page
  (`www/vicidial/admin_find.php`, new), and the shared
  admin header (`www/vicidial/admin_header.php`) rewritten as semantic HTML with its own
  stylesheet, with `www/vicidial/admin.php` cleaned by a script (`tools/admin-html.py`). The
  rest of the tree is the original VICIdial, unchanged.

The first commit of the repository is the original VICIdial and the following ones are the
changes, so `git diff <first-commit> HEAD -- www/agc` shows exactly what was touched.

> Want help installing or adapting it? [See my VICIdial services](https://fperdomo.dev/vicidial).

## Screenshots

Taken in a local test environment with sample data.

| Agent screen (on a call) | Login |
| --- | --- |
| ![Agent screen](docs/screenshots/agent-screen.png) | ![Login](docs/screenshots/login.png) |

| Call disposition | Callback date picker |
| --- | --- |
| ![Call disposition](docs/screenshots/disposition.png) | ![Callback calendar](docs/screenshots/callback-calendar.png) |

| Manual dial | Callbacks list |
| --- | --- |
| ![Manual dial](docs/screenshots/manual-dial.png) | ![Callbacks list](docs/screenshots/callbacks-list.png) |

| Script tab | Custom fields form |
| --- | --- |
| ![Script tab](docs/screenshots/script.png) | ![Custom fields form](docs/screenshots/custom-form.png) |

| Inbound email | Customer chat |
| --- | --- |
| ![Inbound email](docs/screenshots/email.png) | ![Customer chat](docs/screenshots/customer-chat.png) |

The same agent screen in a 400 px wide window:

| Transfer panel beside the customer form (1280 px and wider) |
| --- |
| ![Transfer panel](docs/screenshots/transfer.png) |

<img src="docs/screenshots/agent-screen-narrow.png" alt="Agent screen in a narrow window" width="320" />

| Dark mode | Real-time report |
| --- | --- |
| ![Agent screen in dark mode](docs/screenshots/agent-screen-dark.png) | ![Real-time report](docs/screenshots/realtime-report.png) |

| Admin: campaign | Admin: reports |
| --- | --- |
| ![Admin campaign page](docs/screenshots/admin-campaign.png) | ![Admin reports page](docs/screenshots/admin-reports.png) |

| Admin: campaign list | Real-time report in dark mode |
| --- | --- |
| ![Admin campaign list](docs/screenshots/admin-campaign-list.png) | ![Real-time report in dark mode](docs/screenshots/admin-dark.png) |

| Admin: a report | Admin: narrow window |
| --- | --- |
| ![Agent performance report](docs/screenshots/admin-report-page.png) | <img src="docs/screenshots/admin-narrow.png" alt="Admin in a narrow window" width="320" /> |

| Web phone in the agent screen | The same in dark mode |
| --- | --- |
| ![Web phone](docs/screenshots/softphone.png) | ![Web phone in dark mode](docs/screenshots/softphone-dark.png) |

The optional [AI call review](#optional-ai-call-review-vici-qa), with invented calls:

| Admin: AI call review | Admin: one reviewed call |
| --- | --- |
| ![List of reviewed calls](docs/screenshots/ai-call-review.png) | ![Scorecard and transcript of a call](docs/screenshots/ai-call-review-call.png) |

The custom fields form, email and customer chat pictures were taken before the third pass
(they do not show the call rail or the new colours).

## What changes

- Buttons, state indicators (live call, chat), volume and MUTE are CSS instead of GIF images.
- Header, tabs, main panel and customer form with clean markup (no layout tables).
- Full-screen boxes (disposition, pause codes, callbacks, manual dial, lead search, notices),
  agent alert, hot keys, calls in queue, agents view and callback calendar restyled.
- Login screens, including the error screens and two-factor authentication (2FA).
- Light skin for the custom fields, email, internal chat and customer chat iframes.
- No `<font>` tags in `vicidial.php` or `vdc_script_display.php`.
- The three "you cannot log out" notices use the on-screen alert box instead of `alert()`.
- Login screens redrawn as a centred card on a tinted page: 36 px fields, a submit button as
  wide as the fields and aligned with them, the Timeclock link as a button in the corner and the
  cursor already in the first field of the phone login.
- Readability: call buttons use 11 px type (MUTE stays at 10 px), disabled buttons are readable
  (they were 3.2:1), the contrast check finds no text under 4.5:1 on the idle screen, there is
  one visible focus ring for keyboard users, and the page behind the panels is slate instead of
  white (it matches the default panel colour, not a custom `$MAIN_COLOR`).
- Responsive layout: the agent screen is a CSS grid that follows the real window instead of the
  width and height measured at login. Header and tabs on top, call controls in a fixed left
  column, the customer form (or the script, form, email and chat panels) filling the rest, the
  transfer and comments panels opening under it (the hot keys list is a popover), and a dock at the bottom with volume,
  mute, status and the action links. The full-screen boxes (disposition, pause codes, manual
  dial, callbacks, lead search...) are dialog cards centred on an opaque backdrop, the agents
  view is a drawer on the right, and the customer form shows two fields per row under 900 px
  and one under 640 px.
- Second design pass, after a mock-up of the agent screen: a light header where the tabs are
  pills and the one in front is highlighted (with a new "Customer" tab that calls the same
  `MainPanelToFront()` as the logo), the call status as a dark band across the screen, the
  customer form with each label above a 36 px field on a 12 column grid that packs more fields
  per row when there is room, 36 px call buttons, and the transfer panel as a side column next
  to the form in windows 1280 px wide or more (it opens under the form in narrower windows or
  while the agents view is open).
- Third pass, the rest of the mock-up and what goes with it:
  - **Call timer and customer name** in the status band (the name is hidden under 641 px). They are filled once a second by
    `agc_call_head_refresh()` from the counter VICIdial already keeps (`VD_live_call_secondS`)
    and from the first and last name fields; a name field hidden by the campaign is not shown.
  - **Call controls as one bar** under the status band, from 641 px wide; narrower windows keep
    the left column. The bar wraps, so `agc_bar_height()` measures it into the CSS variable
    `--agc-bar-h`, which the tab panels and the transfer side panel add to their top margin.
  - **Typeface:** IBM Plex Sans and IBM Plex Mono (SIL Open Font License), served from
    `www/agc/fonts`. Nothing is requested from other sites.
  - **Dark mode:** a switch in the header, next to LOGOUT. The choice is kept in the browser
    (`localStorage`), starts as light, and also applies to the login pages, the tab frames and
    the chat window. Every colour of the skin is a theme variable, so dark mode only swaps
    them (`css/tailwind.theme.css`, generated): the neutral scale becomes a dark ramp and each
    colour scale is mirrored.
  - **Accent colour:** when the system setting "Agent Screen Colors" points to a screen
    colours entry, its menu background becomes the accent of the skin (tabs, links, primary
    and transfer buttons), darkened if needed until white text on it reaches 4.5:1. With
    `default` nothing changes.
  - **Accessibility:** a full-screen box is marked `role="dialog"` when it opens, takes the
    focus, keeps the Tab key inside and gives the focus back when it closes (only Tab is
    handled, hot keys are untouched); a hidden live region announces "Call connected" and
    "Call ended" to screen readers; the volume arrows have a text label.
  - **Browsers without `:has()`** (Firefox before 121, which includes ESR 115): the rules the
    screen cannot work without are copied at build time with a class in place of `:has()`
    (`tools/agc-css-fallback.js`), and a small script keeps those classes up to date. The
    denser customer form, the transfer side panel and the login submit cell fall back to
    their simpler layout there.
  - **Other pages:** `timeclock.php` and `phone_only.php` use the login card.
  - **Real-time report** (`www/vicidial/realtime_report.php`): a stylesheet of its own
    (`realtime_skin.css`) with the same typeface, a heading with the options as buttons, the
    view switches under "Columns and figures" and a dark mode switch. The HTML display is a
    board, described under "The call rail in the admin"; the TEXT, WALL and LIMITED displays
    keep the output and the status colours of upstream.
  - **Admin pages**, for the pages that use the long admin header (`admin.php` and about 30
    pages built on it, such as user stats, lead search and list custom fields):
    - **The call rail in the admin** (last pass; where it differs from the notes below, this
      is what the code does now):
        - *Colours and type* are the ones of the agent screen: the same neutrals, indigo as
          the only accent, and one colour per state of the call.
        - *Menu* (`admin_header.php`): the entries are in four groups (Operation, Dialing,
          People, System) with one set of line icons, and "Real-Time" is an entry of its own.
          Every link and permission check is the one of before; Users now comes before User
          Groups. The reports show the same menu at the left from 1101 px; under that it is a
          bar on top.
        - *Top bar*: a search box that opens `admin_find.php`. It looks for campaigns, users,
          lists and in-groups by id or name, and offers the lead search for a phone number.
          It only reads, asks for user level 8 or 9 like the listings, and leaves out what
          the user may not modify, the campaigns outside the allowed ones and the user
          groups that are not viewable. The name of the page is a heading under the bar, with
          the links of the section beside it as buttons.
        - *Long forms* (`admin_ui.js`): the titled parts are a list at the left and one part
          shows at a time, with "All settings" and a box that finds a setting by its label.
          Rows are only hidden: the same fields and values are sent. The part is kept in the
          tab, so the form comes back to it after a save. Printing takes the whole form.
        - *Admin* (`ADD=999998`) and *Reports* (`ADD=999999`): the links in groups, with a
          search. The links are moved, not copied, so what a user may not see is not there.
        - *Real-time board*: printed by `AST_timeonVDADall.php` for the HTML display inside
          `realtime_report.php`. A strip with the agents in each state (a click shows only
          that state, and it stays through the refresh), the table of agents with the state
          in words, and a column with the calls now, the calls waiting and the dialing
          settings. The time turns amber or red with the limits upstream uses for its row
          colours (`$rt_report_times`). The long colour legend is left out there. The menu
          link asks for `report_display_type=HTML`; other links still follow the default of
          the system settings.
    - **Shell** (`admin_header.php`): the outer layout table and `<center>` are gone. The
      page is a CSS grid with a skip link, a `<nav>` holding the menu as a `<ul>` (it was 107
      table rows with unclosed `<font>` tags), a `<header>` with the top bar and the section
      links, `<main>` for the page and a `<footer>` for the version (`admin.php` prints it).
      No `<table>` or `<font>` is left in the menu or the top bar. Under 900 px the menu
      moves above the page and its entries wrap; a wide table scrolls inside `<main>`
      instead of moving the whole page.
    - **Page bodies** (`admin.php`, by `tools/admin-html.py`): 1,647 form rows have a real
      `<label for>` bound to their field (click the label to focus it; screen readers
      announce it), and the black heading rows of the lists use `<th scope=col>` cells. The script is idempotent, so it can be run again on a newer upstream
      `admin.php`. It skips a row when the label holds a link (93), when the id is already
      used elsewhere in the file (39) and for a few input types (8). The `<font>` tags,
      `bgcolor` attributes and layout tables inside the page bodies are still there.
    - **Components** (`admin_skin.src.css`, built with Tailwind like the agent screen): the
      admin stylesheet is compiled from a Tailwind source with the same `tw:` prefix, theme
      colours and typeface as the agent screen, and its rules are named components.
      `tools/admin-html.py` puts the classes on upstream's markup: `adm-form` on 165 form
      tables (one card, one ruled row per field, label in a quieter colour), `adm-list` on
      66 listing tables, `adm-btn` on the 154 submit buttons, `adm-title-icon` on 141 page
      titles, and `adm-msg-ok` / `adm-msg-err` on 103 and 350 lines that report the result
      of a save (a green or red notice instead of loose bold text). The sections of a
      campaign (Basic, Detail, Statuses ...) are tabs with the open one underlined. Text
      fields and selects are matched by type (`adm-input`), with no class in the markup.
    - **Look** (the "look" section of `admin_skin.src.css`; it replaced the dark console
      of the first redesign): a light workspace. The sidebar is a white surface with a
      hairline edge, the open section is a tinted pill and its sub-sections hang from a
      rail; upstream's white and black icon sets are both drawn in the ink of the bar. A
      white top bar stays in view and names the open page (`admin_header.php` prints it);
      its links are quiet buttons without the bars between them and the signed-in user is
      a chip. The links of a section are a row of chips. Pages sit on a pale canvas as
      flat cards (a hairline, no shadow). Listings take the width of the page (up to
      1120 px) with 13 px rows under a small-caps heading, where upstream's 700 to 900 px
      and size-1 type wrapped the cells; grids of fifteen columns or more stay dense.
      Forms read label on the left and field on the right. The main action (SUBMIT) is
      an ink button and a button repeated on every row of a grid is a quiet one; the
      accent is kept for links, the open item and focus. The cyan and green bands
      upstream paints (statuses grid, after-hours rows) are tints. The bar and the
      options panel of the reports are white like the sidebar. The menu colour of
      Admin > Screen Colors now only tints the icons of the home page tiles. Dark mode
      follows through the theme variables. In the listings a Y or N cell shows a dot
      (green for Y) before the letter, and a link that stands alone under a heading of
      the same name (MODIFY, STATS ...) is a small button: `admin_ui.js` only puts a
      class on the cell or the link, so without scripts they are the plain text and
      links of before. Logout sits apart at the end of the top bar, and the date is
      hidden between 901 and 1180 px. A page name upstream writes all in capitals
      (MODIFY SYSTEM SETTINGS) is shown as a title in the top bar, with a short list
      of initials (DID, QC, IVR ...) kept in capitals; only names in plain ASCII are
      changed. Form section headings are small-caps labels. Checked by eye in Chromium at 1440 px (light
      and dark) on the home page, the campaign, user, list, in-group and system settings
      forms, the campaign, user, list, phone and screen colours listings, system
      statuses, the reports page and three reports, and at 760 px on the home page and
      the campaign list and form; 29 pages loaded without JavaScript errors or sideways
      scroll of the window. Not opened in Firefox or Safari this time.
    - **AI Call Review** (`vici_qa.php`) appears under Quality Control only if that file is in
      the folder. It belongs to [vici-qa](#optional-ai-call-review-vici-qa), a separate program that
      puts it there when it is installed; without it the menu is the same as before.
    - **Behaviours** (`admin_ui.js`, new, loaded by `admin_header.php`; plain JavaScript, no
      dependencies). They sit on top of the pages as upstream prints them: no form control
      is added, moved or renamed, and with scripts off every page works as before.
        - The heading shows the section and the page, and the name of the page is the `h1` (it is
          the text upstream prints in `<title>`; `tools/admin-html.py` adds two lines that
          capture it).
        - Under 900 px the menu folds behind a "Menu" button.
        - On a form taller than the window, the row of the main SUBMIT stays at the bottom
          of the window. Only when the page fits the window: at 760 px the campaign and
          user forms are wider than it, so there the row stays where it was.
        - A link that deletes or removes opens a dialog first; Confirm follows the same
          URL. The links are recognised by their address: every `ADD=6...` of `admin.php`
          (they delete, remove, clear or log agents out; 660 and 661 are searches and are
          left alone), an `action` with DELETE in it, and a `stage` of `DELETE`,
          `FILEDELETE`, `PHRASEDELETE`, `DELMIX` or `REMOVE`. A delete that upstream writes
          some other way is not caught. This is a guard against a slip of the hand, not a
          security measure: the links are still GET requests.
        - The result of a save also shows as a floating notice; a success closes after six
          seconds, an error stays.
        - The help of a field opens in a panel on the side, and the "?" icons take the
          focus and answer to Enter and Space.
        - Listings with two or more rows get a filter box. Headings sort the rows where
          upstream has no sort link of its own and the rows hold no fields (the order of
          the fields is the order in which they are sent).
        - A delete link opened with Ctrl, Cmd, Shift or the middle button asks first and
          then opens in a new tab, as it would have without the dialog. A row of totals
          is left out of the filter and the sort (not yet seen on a real list).
        - A row that opens a record on click and holds no link of its own can be reached
          with Tab and opened with Enter. No row in the test data needed it: the rows
          seen already hold a link to the same place, and the tiles of the snapshot page
          (a row that cannot take focus) stay mouse-only, with the same destination in
          the link of the row under them. The key handling itself was run only on a
          simulated key press.
        - The home page shows its four figures as tiles, and the voicemail and QC blocks
          as cards of their own.
        - A form with titled parts gets an index of them (see above). The user form has its seven parts from upstream. The three longest
          forms (campaign detail `ADD=31`, in-group `ADD=3111` and system settings
          `ADD=311111111111111`) had none: `tools/admin-html.py` adds 58 heading rows to
          them (18, 18 and 22), in the markup upstream uses for the user form, so they
          also show without JavaScript. The headings are new English strings inside
          `_QXZ()`; a translated system shows them in English until they are added to
          its language. The basic campaign view and the email and chat in-groups have
          no headings.
    - **Narrow windows and pop-ups** (CSS only): under 760 px a form row puts the label
      over the field, so the user, campaign, in-group and system settings forms fit the
      window (the table of lists under the campaign form scrolls on its own); the choosers (audio, music on hold, voicemail, colours) open in
      the middle of the window, above the top bar, instead of at the height of the click;
      in dark mode the rows that upstream colours to mean something (after-hours, codecs,
      QueueMetrics, default labels) keep a tint. These were looked at in Firefox on the
      user and campaign forms; the content of a chooser is upstream's own page and stays
      light.
    - **Look** (`admin_skin.css`, generated, scoped to `body.adm-skin`): dark sidebar with the
      selected section and sub-section marked, a light top bar, list headings and hover,
      and form rows, inputs, selects and buttons with the typeface of the agent screen. The
      menu colour and the row colours still come from Admin > Screen Colors:
      `admin_header.php` writes the selectors for them from the same values. The new header
      markup depends on this stylesheet; the two files go together.
    - **Long forms and titles:** the menu stays in view while a long form scrolls (it
      scrolls on its own when it is taller than the window), the page title is larger and
      semibold beside a small icon (it is still loose text, not a heading element), the help icons sit on the line of their field, and the rows
      that only carry hidden fields (70, marked `class=adm-hid` by the script) no longer
      draw empty stripes.
    - **Reports** (the 95 pages with the short header, such as the outbound calling report
      and agent performance): the bar on top is a `<nav>` with a list of links instead of a
      table with `<font>` tags, and it loads the same stylesheet. The reports get the page
      background, the typeface, the form controls and the buttons of the admin; text
      reports stay on one monospace grid (IBM Plex Mono) so their columns line up. No
      report file is edited: the rules hang on the bar that `admin_header.php` prints
      (`body:has(nav.adm-bar)`). The real-time report keeps its own stylesheet and only
      takes the bar.
    - **Dark mode on the reports:** the pages with the short header follow the choice
      made with the switch of the admin pages (they have no switch of their own, but for the
      real-time report, whose stylesheet has its own dark colours). The page, the controls and the buttons take
      the dark palette, and the row colours of Admin > Screen Colors are let go. A colour
      a report writes itself (a bar, a status cell, the paper of a graph) stays, and a
      short script in the header then compares each piece of text with what is behind
      it and, where the two are too close, gives the text the ink that suits. This runs
      once the page has loaded and in batches, so a long report stays responsive (50,000
      cells: no pause over 70 ms in Firefox); content a report loads later is not mended. Checked
      on 86 report pages as they open and on five with data; the others were not opened.
    - **Pages without a header** (`tools/admin-plain.py`): eleven pages print their own
      `<BODY>` and never load `admin_header.php` (the help page, the phone stats, the voice
      lab, the closer page, the caller ID call page and six old stand-alone reports). The
      script adds the stylesheet link and `class=adm-plain` to that tag, and the report
      rules match that class too, so they get the same background, typeface, form controls
      and buttons. They have no theme switch and stay light. Six more pages of this kind
      (`qc_modify_lead.php`, `vdremote.php`, `sph_report.php`, `closer_dispo.php`,
      `closer_popup.php`, `remote_dispo.php`) are left as upstream, because they could not
      be opened in a working state on the test system. The pages have no doctype, as
      upstream.
- Fourth pass of the agent screen, the **call rail**. It replaces the status band, the bar of
  call controls and the bottom dock of links of the passes above:
  - **Rail:** a column on the left, as tall as the window, in the colour of what the agent is
    doing: available (indigo), dialing (blue), on a call (green), customer on hold (brown),
    the customer hung up (red), call result (purple), paused (yellow). It shows the state in
    words, a large timer, the customer, the call controls as tiles (Hangup is the large white
    one), the pause code, the volume and the session data. Controls that cannot be used at
    that moment are not shown. `agc_rail_refresh()` works out the state once a second from the
    variables VICIdial already keeps (`agc_call_state()`) and writes it to `data-agc-state` on
    the form; the stylesheet does the rest. On a call the timer is VICIdial's own counter; in
    any other state it is the time in that state, counted by the browser. In a manual dial
    campaign an idle agent shows as paused, as in the real-time report.
  - **Header:** the tabs, then callbacks, manual dial, call log, agents view, theme and logout.
  - **Customer form:** the same fields in three groups (Contact, Address, Account and notes)
    with 44 px controls. The order of the fields changed, so the Tab key follows the new one.
  - **Script beside the form** from 1280 px wide, while there is a lead with a script on
    screen; the transfer panel takes that place while it is open. The Script tab is still there.
  - **Call result and pause codes:** large buttons. The results are grouped as Sale, Call again,
    Spoke with the customer and No contact, from the flags of each status
    (`agc_status_group()` in `agc_ui.php`); the statuses of an in-group status group carry no
    flags, so they go under Call again (callbacks) or Other results.
  - **Boxes** open beside the rail instead of over it. While one is open `agc_rail_lock()`
    makes the rail inert, so its buttons take neither clicks nor focus, as when they were
    covered.
  - **Palette and login:** new neutral and accent colours, light and dark, and login screens
    with the title on a coloured half (they stack under 720 px).
  - Under 641 px the rail is a band on top of the page.
  - Browsers without `:has()` keep the rail and its colours, but not the script beside the
    form, and they show the controls that are off. Not opened in such a browser.
- The actions of the full-screen boxes (Submit, Clear form, Go back, Dial now...) are drawn as
  buttons, one filled main action per box. They are still the same links, matched by their
  `onclick` handler in the stylesheet.

It also includes a fix for an upstream bug: since revision 4061, `vdc_email_display.php`
returned an empty page whenever there was an email to show (the page ended up inside the
"no email" branch). Here it is shown again. As a side effect, when there is no email for the
lead the page responds empty instead of with an empty form.

The logic does not change: the `id`s, `name`s, JavaScript functions and server calls are the
same. `vicidial.php` still prints every layer with the pixel coordinates it computes at login;
the stylesheet places the layers in the grid by `id` and overrides those coordinates (see the
"Responsive shell" section of `css/tailwind.src.css`). The only markup added for it is the
`agc-app` class on the form, the `agcRail` column with the call controls, and the `agcDock`
wrapper around the bottom layers.

## Installing on a VICIdial server

Requires a VICIdial on the same base version (trunk r4073 / agent 2.14-733c). On another
version, `vicidial.php` may not match `vdc_db_query.php` and the rest of the server.

1. Back up the agent folder on the server (usually `/srv/www/htdocs/agc` or
   `/var/www/html/agc`).
2. Copy these files from `www/agc/` into that folder:

   | File | Type |
   | --- | --- |
   | `vicidial.php` | modified |
   | `vdc_chat_display.php` | modified |
   | `vdc_form_display.php` | modified |
   | `agc_agent_manager_chat_interface.php` | modified |
   | `vdc_email_display.php` | modified |
   | `vdc_script_display.php` | modified |
   | `timeclock.php` | modified |
   | `phone_only.php` | modified |
   | `agc_ui.php` | **new, required** |
   | `css/tailwind.css` | **new, required** |
   | `softphone/` (whole folder) | new; the [web phone](#web-phone). Without it the system Webphone URL is used |
   | `fonts/` (12 files) | new; without it the screen uses the system font |

   `agc_ui.php` is loaded by every modified page; if it is missing, they fail.

   Optional, for the real-time report: copy `www/vicidial/realtime_report.php` and
   `www/vicidial/AST_timeonVDADall.php` (modified) and `www/vicidial/realtime_skin.css` (new) into the admin folder (usually `vicidial/`). The
   stylesheet reads the fonts from `../agc/fonts`.

   Optional, for the admin pages: copy `www/vicidial/admin_header.php` and
   `www/vicidial/admin.php` (modified) and `www/vicidial/admin_skin.css` and
   `www/vicidial/admin_ui.js` and `www/vicidial/admin_find.php` (new) into the same folder. The header, the stylesheet and the
   script must go together (without the script the pages still work, the menu included); `admin.php` must match the
   VICIdial revision of the server (on another revision, run `tools/admin-html.py` on that
   server's own `admin.php` instead and change its footer by hand, or keep its `admin.php`:
   the version line then shows at the end of the page). The stylesheet reads the fonts from
   `../agc/fonts`.
   The eleven pages without a header are separate and optional: copy them from
   `www/vicidial/` as well (or run `tools/admin-plain.py` on the server's own copies);
   they only need `admin_skin.css` beside them.
3. Open the agent screen as usual (`/agc/vicidial.php`). The CSS link carries the file's
   modification time, so the browser picks up the new version without clearing the cache.

Node is not needed on the server: `css/tailwind.css` and `admin_skin.css` are already
compiled (the `.src.css` files are not needed there).

To roll back, restore the backup from step 1.

### Web phone

`www/agc/softphone` is [vici-softphone](https://github.com/masterfermin02/vici-softphone), a
browser phone that takes the place of ViciPhone. Phones with **Set As Webphone** `Y` use it when
**Admin > System Settings > Webphone URL** is empty or is a ViciPhone address. Nothing has to be
changed in the admin, and the phone reads the same phone settings and settings container.

- A URL of another web phone in the system settings is respected, and so is any URL in
  **Admin > User Groups > Webphone URL Override**. To keep ViciPhone for one group, put its
  address there.
- To go back to the system URL for everyone, set `$agc_softphone = '0';` in `options.php`.
- In the side drawer the phone is 280 px wide when `$webphone_width` has its default (460).
- Browsers only give the microphone to pages on `https://` (or `localhost`). The server must
  already be set up for web phones: see the
  [requirements](https://github.com/masterfermin02/vici-softphone#install).

The folder holds built files. To update it: `tools/update-softphone.sh ../vici-softphone`.

### Optional: AI call review (vici-qa)

vici-qa is a separate program that adds a page to the admin, under **Quality Control > AI Call
Review**. It turns the recordings of the campaigns you choose into text, suggests the points of
your own QC scorecards with the sentence that supports each one, and lists first the calls that
need attention. A supervisor always decides.

> **Prototype.** It has not been tried on a production VICIdial or with real calls. Do not use
> it to evaluate agents yet. vici-wind works the same without it.

vici-qa is not in this repository and its own is private: [ask for access](https://fperdomo.dev/vicidial).

It needs a 64-bit Linux server with systemd, about 1.5 GB of free memory while it works, 1 GB of
disk, QC turned on in VICIdial with a scorecard in the campaign, and a
[Claude API key](https://platform.claude.com/settings/keys), which is paid by use.

1. Copy `admin_header.php` and the other admin files of step 2 above: that header has the menu
   entry. Without them the page still works, at `/vicidial/vici_qa.php`.
2. Copy the package you received to the VICIdial web server, and as root:

   ```sh
   tar xzf vici-qa-linux.tar.gz
   cd vici-qa-linux
   ./vici-qa install     # ./vici-qa-compat install on a processor without AVX2
   ```

   If the admin is not in the folder that `/etc/astguiclient.conf` says, add
   `--web-folder /path/to/vicidial`.
3. In the admin, open **Quality Control > AI Call Review > Settings** and complete the four
   steps: the connection to VICIdial, the Claude key, the download of the speech recognition
   (874 MB, once), and the campaigns and dispositions to review.

   <img src="docs/screenshots/ai-call-review-settings.png" alt="Settings of the AI call review" width="640" />
4. In **Analyze**, start with five calls when nobody is calling: it uses the processor of the
   server, one to two minutes for each minute of a call with two cores.
5. In **Calls**, open each one to see the suggested points and listen from any sentence.

It uses VICIdial's own users. To see calls, a user needs QC enabled, and only gets the campaigns
of their user group. Settings and analysis also need user level 9 and "Modify Servers".

The audio stays on the server. The text of each call goes to the Claude API, so make sure that
your customers' consent allows it.

To remove it, run `/opt/vici-qa/vici-qa uninstall` as root. The menu entry goes away, and the
settings and reviews stay in `/opt/vici-qa`.

The calls in the pictures are invented and read by synthetic voices, and their points and
comments are samples, not the work of Claude.

## Development

Requires Node.js 18 or later.

```sh
npm install
npm run build:css   # both stylesheets: build:agent and build:admin
npm run build:agent # www/agc/css/tailwind.src.css -> www/agc/css/tailwind.css
npm run build:admin # www/vicidial/admin_skin.src.css -> www/vicidial/admin_skin.css
npm run watch:css   # recompiles on save
```

Edit `www/agc/css/tailwind.src.css` and `www/vicidial/admin_skin.src.css`, never
`tailwind.css` or `admin_skin.css` (they are generated). The admin rules are written with
`@apply` outside any `@layer`, because upstream's own stylesheet is unlayered and would win
over layered rules; the list of `adm-*` components is at the top of the source file.

`build:agent` runs two steps: Tailwind, then `tools/agc-css-fallback.js`, which appends the
rules for browsers without `:has()`. `watch:css` only runs the first, so run `build:css`
before committing. `node tools/agc-css-fallback.js --list` prints the `:has()` selectors that
have no fallback. `css/tailwind.theme.css` (dark palette and accent scale) is imported by
`tailwind.src.css`. Its neutral (slate) and accent (sky) ramps are written by hand, next to the
light ones in the `@theme` block of `tailwind.src.css`; the other colour lists are generated by
mirroring Tailwind's palette.

### Conventions

- **`tw:` prefix** on every Tailwind utility (`tw:flex`, `tw:hover:underline`), to avoid
  clashing with the classes of the original CSS.
- **No Preflight:** Tailwind's reset is not loaded, because it would break the legacy markup.
- **`agc-*` components** (`agc-btn`, `agc-modal`, `agc-input`, `agc-cal`, `agc-login`...) are
  defined in `tailwind.src.css` inside `@layer components`.
- The original `css/style.css` and `css/custom.css` are not layered, so they win over Tailwind's
  rules unless `!` is used (for example `tw:bg-white!`).
- Tailwind only scans the files listed with `@source` at the top of `tailwind.src.css`. If you
  use `tw:` utilities in another PHP file, add it there.
- The screen's layers are positioned in pixels: a new button or field must keep the size of the
  element it replaces.

### Helpers

- `agc_btn($gif, $alt)` in `www/agc/agc_ui.php`: returns the HTML of a button. It takes the name
  of the GIF it replaces (`vdc_LB_dialnextnumber.gif`, `vdc_XB_blindtransfer.gif`...) and derives
  the label, colour and size from it. It only uses single quotes, so it can be inserted inside
  JavaScript strings. To add or change a button, edit the `$buttons` array.
- `agc_theme_head($accent)` and `agc_accent($hex)` in `agc_ui.php`: the `<script>` every page
  of the skin prints in its `<head>` (dark mode class, accent colour, `agc_theme_toggle()`,
  and the class mirror for browsers without `:has()`).
- `agc_state(name, state)` in the JavaScript of `vicidial.php`: switches the header indicators
  (`livecall`, `InternalChatImg`, `CustomerChatImg`).
- `agc_cust_field()` / `agc_cust_cells()` in `vicidial.php`: generate the customer form fields,
  honouring `---HIDE---`, `---READONLY---` and `---REQUIRED---`.
- `agc_rail_refresh()`, `agc_call_state()` and `agc_rail_lock()` in the JavaScript of
  `vicidial.php`: the call rail. To change the colour of a state, edit the
  `[data-agc-state=...]` rules in the "Call rail" section of `tailwind.src.css`.

### Background colours

The defaults were changed in `vicidial.php`; set them back if you prefer the originals:

| Variable | New | Original |
| --- | --- | --- |
| `$MAIN_COLOR` | `#E2E8F0` | `#CCCCCC` |
| `$SCRIPT_COLOR` | `#F1F5F9` | `#E6E6E6` |
| `$FORM_COLOR` | `#F1F5F9` | `#EFEFEF` |

The header and login frame colours still come from the system settings.

### Translations

The buttons used to be GIFs translated by file name; now they are texts that go through
`_QXZ()`. Without a translation they show in English, and a long text is cut at the button's
fixed width. The `agc_btn()` labels reach `_QXZ()` through a variable, so a tool that looks for
literal `_QXZ("...")` calls will not find them: they have to be added by hand.

The texts added by the skin are literal `_QXZ()` calls: "CUSTOMER" (tab), "Light or dark
screen", "Time in this state", "Call connected", "Call ended", the states of the rail
("Available", "Paused", "Dialing", "On a call", "Customer on hold", "The customer hung up",
"Call result"), the groups of the form ("Contact", "Address", "Account and notes") and of the
results ("Sale", "Call again", "Spoke with the customer", "No contact", "Other results"), "How
did the call end?", and the empty-state texts of the tab frames.

In the admin: "Operation", "Dialing", "People", "System", "Real-Time", the texts of the search
("Search the admin", "Find a campaign, user, list or phone number", "Type an id, a name or a
phone number in the box above.", "Search the leads with the phone number", "No campaign, user,
list or in-group matches", "inactive", "Only the first results are shown"), of the long forms
("General", "All settings", "Find a setting", "No setting matches"), of the grouped pages
("Phones and servers", "Hours and shifts", "Audio", "Agent screen", "Statuses and numbers",
"Find a report", "No report matches") and of the board (the states of the rail, "3-way call",
"Phone ringing", "Calls now", "Only for the agent", "Columns and figures", "Show only the agents
in one state", "The time is marked when the agent has been in the state for long.", "No agent is
logged in with these options.").

## Testing locally without Asterisk

Useful for reviewing the interface (login, dial, hang up, disposition, pauses, transfer); calls
never connect.

1. MariaDB 10.6 database (MySQL 8 does not work: VICIdial uses `rank` and `function` as column
   names):

   ```sh
   docker run -d --name vicidial_testdb -p 127.0.0.1:33999:3306 \
     -e MARIADB_ROOT_PASSWORD=root mariadb:10.6 --sql-mode=""
   ```

   Create the database `1234` and the user `cron` with password `1234` (the values
   `dbconnect_mysqli.php` uses when `/etc/astguiclient.conf` does not exist) and load
   `extras/MySQL_AST_CREATE_tables.sql` and `extras/first_server_install.sql`.
2. Minimum data: a manual campaign with `no_hopper_leads_logins='Y'`, a list with leads, a phone
   and a user; an event that updates `server_updater.last_update` and `db_time` every second
   (otherwise "time synchronization problem" appears); and a row in `live_sip_channels` for the
   agent's conference extension (otherwise "No one is in your session" appears).
3. `mysqli` with host `localhost` uses a unix socket, so a unix-socket forwarder to
   `127.0.0.1:33999` is needed, and then:

   ```sh
   php -d mysqli.default_socket=/path/to/db.sock -S 127.0.0.1:18770 -t www
   ```

4. Open `http://127.0.0.1:18770/agc/vicidial.php`.
5. Before logging in again with the same user:
   `DELETE FROM vicidial_live_agents; UPDATE vicidial_conferences SET extension='';`
   (otherwise "session disabled" appears).

A useful check after touching JavaScript strings generated by PHP: save the `<script>` blocks
of the logged-in page and run them through `node --check`. It catches broken quotes that
`php -l` cannot see.

## Testing connected calls without a carrier

The same database can be driven by a real Asterisk that cannot reach anything outside:

1. A container from `ubuntu:22.04` with `asterisk`, `asterisk-modules`,
   `asterisk-core-sounds-en-gsm`, `screen`, `mariadb-client` and the Perl modules
   `libdbi-perl libdbd-mysql-perl libnet-telnet-perl libnet-server-perl libswitch-perl
   libasterisk-agi-perl`, started in the network namespace of the database container
   (`--network container:vicidial_testdb`) and with no published ports.
2. Copy `bin agi extras docs libs sounds install.pl version` into it and run
   `perl install.pl --no-prompt --without-web --copy_sample_conf_files --asterisk_version=18.X
   --server_ip=<servers.server_ip> --DB_server=127.0.0.1 --DB_database=... --active_keepalives=126C`.
3. In the database: `servers.asterisk_version='18.10.0'`, `conf_engine='CONFBRIDGE'`, rows in
   `vicidial_confbridges` (9600051...), and a phone with protocol `EXTERNAL` whose dialplan
   number is an extension that does `Answer()` and `Wait()`.
4. Asterisk: `noload` for `chan_iax2` and `chan_dahdi`; `sip.conf` bound to `127.0.0.1:5060`
   with one peer pointing at `127.0.0.1:5080`; `pjsip.conf` with a transport on
   `127.0.0.1:5080` and an `anonymous` endpoint whose context answers and waits; and the
   campaign's dial pattern sent to that peer (`Dial(SIP/looptrunk/${EXTEN:1},,To)`). The
   customer leg must not be a `Local` channel: VICIdial ignores those and the call never
   shows as connected.
5. Ubuntu's Asterisk 18.10 does not know `hear_own_join_sound`: delete those lines from
   `confbridge-vicidial.conf` or `app_confbridge` will not load.
6. Run `ADMIN_keepalive_ALL.pl` every 30-60 seconds (it starts the screen sessions) and log
   in with the `EXTERNAL` phone.
7. For the web phone: a certificate and `tlsbindaddr` in `http.conf`, `transport=udp,ws,wss` in
   `sip.conf`, `noload` for `res_pjsip_transport_websocket`, and a phone with Set As Webphone `Y`
   and the template of the [phone's README](https://github.com/masterfermin02/vici-softphone#install).
   Leave `bindaddr=0.0.0.0` in `sip.conf`: bound to `127.0.0.1`, Firefox gets no audio.

On Ubuntu 24.04 `ps -o "%p %a"` cuts the command at 27 characters and the VICIdial processes
believe the others are dead: in the test copy, change it to `ps -ww -o "pid args"`.

## Status and limits

- Web phone: tested with a full VICIdial backend (Asterisk 20 with `chan_sip`, ConfBridge, the
  keepalive processes and the SIP account VICIdial generates) and a simulated customer, in
  Chromium, Firefox and WebKit on Linux (WebKit with a synthetic microphone). It enters the
  session, by itself or with "Call Agent Webphone"; the agent and the customer hear each other;
  mute silences the agent for the customer; hang up, call result, leaving and joining the session
  and logout work. Not tested: a production server, a real carrier, a real headset, Safari on a Mac.
- Tested in Firefox on macOS. Connected calls were tested against a local Asterisk 18.10
  with the VICIdial backend (ConfBridge, the `AST_update`, `AST_manager_send` / `listen`,
  `FastAGI_log` and `AST_conf_update_screen` processes) in a container with no outside
  channels: the agent phone is a `Local` extension that answers and waits, and the customer
  is a SIP call from Asterisk to itself that does the same. So the signalling is real and
  there is no audio to listen to. Checked on connected manual-dial calls: live call
  indicator, call timer, customer name, the "Call connected" / "Call ended" announcements,
  start and stop recording (the file is written), park and grab, a three-way call
  to a second number and hanging up its line, hang up, disposition, and three calls in a row.
  Send DTMF ran without an error but was not verified on the Asterisk side.
  No JavaScript errors; no horizontal scroll at 1440, 1100, 760 and 420 px during the call.
  The server side agrees (`vicidial_log`, `recording_log`, `park_log`).
- Not tested with a call: inbound and auto-dial calls, blind transfer, transfer to an
  in-group, leave 3-way, hot keys, callbacks dialled from the list, a real SIP phone or the
  web phone, MeetMe conferences, and anything that needs listening (volume, mute).
- The removal of the `<font>` tags was compared against the previous version by measuring every
  text on the screen (size, font, weight, colour, background and position) with the boxes opened
  one by one. The rest (calendar, login, 2FA, iframes) was checked by function and screenshot.
- Not tested: sending an email reply, downloading an attachment, sending or transferring a chat.
- The responsive layout was rendered at 720x900, 1280x800 and 1440x900 after logging in with a
  deliberately wrong window size (640x480, 800x600, 1920x1080), and a logged-in session was
  resized live from 1440 to 720 px and back. Checked: idle, dialing, transfer panel, script and
  form tabs, agents view, web phone on the side, calls in queue, hot keys list, disposition
  (also minimised), callback calendar, and every full-screen box opened one by one. No
  JavaScript errors, no horizontal scroll, no text under 4.5:1 contrast on the idle screen.
- Also rendered: `$webphone_location = 'bar'` (the web phone becomes a strip at the top of the
  dock, as tall as `$webphone_height`), the state descriptions banner (injected by hand, as a
  line under the tabs), and a 400 px wide window, where the full-screen boxes, the disposition
  list and the callback calendar fit without horizontal scroll.
- The second design pass was rendered while dialing at 1440, 1280, 1100, 760, 420 and 400 px:
  main panel, script tab, transfer panel (side column and under the form, with and without the
  agents view) and the state descriptions banner (injected by hand); the script, form, email
  and customer chat tabs at 1280 px; the disposition box (unchanged, and minimised: it now
  parks under the customer form instead of at 340 px) and the manual dial box. The red state
  of the chat tabs was checked by computed style only. No JavaScript errors and no horizontal
  scroll. At
  1280x800 the version line at the very bottom is below the fold. Not rendered again: the bar
  web phone, the form with hidden fields, single-line comments or without call notes, and the
  read-only lead fields row.
- The third pass was rendered at 1440, 1280, 1100, 760 and 420 px while dialing, in light and
  dark mode: no JavaScript errors, no horizontal scroll, and the contrast check (every text
  against its background, under 3.5:1) finds nothing in dark mode on the main screen or in
  the 38 boxes opened one by one. Also rendered: the script tab and the transfer panel with
  the controls bar, an accent colour (a green screen colours entry in the test database), the
  timeclock and phone-only logins, and the real-time report with one paused agent.
  - The "Call connected" / "Call ended" announcements were not heard with a screen reader;
    only the text of the live region was checked.
  - The focus handling was checked on the disposition box (focus moves in, Tab stays inside,
    focus returns to the field it came from; with hot keys active it is not put back into a
    text field, so a hot key is not typed into the form). The other boxes share the code but were not
    stepped through one by one.
  - The `:has()` fallback was rendered in a current Firefox with every `:has()` rule disabled
    and the fallback block forced on (main screen, disposition box, script tab, transfer
    panel). It was not run in a real Firefox ESR 115.
  - Dark mode does not restyle campaign scripts or web forms (their HTML is written by the
    administrator) or the web phone.
  - Not rendered in the third pass: the form, email and chat tabs with content, the agents
    view, the bar web phone, the state descriptions banner with the controls bar, and the
    real-time report with calls waiting or agents on calls.
- The call rail in the admin was checked in Chromium only, with a local PHP and MariaDB and
  made-up agents and calls written straight to the tables (no Asterisk). Looked at: at
  1440 px light and dark and at 390 px, the home page, the campaign, list and user listings,
  the campaign and user forms, the settings and reports pages, the search and an agent
  report; at 1440 px light, five more reports, the lead search, user stats and the list
  loader; and the board with ten agents, with none, with extra columns and at 390 px. The
  campaign, user, in-group, system settings and list forms send the same fields and values
  with and without `admin_ui.js`, and a campaign was saved with one part showing. The search
  was tried with odd input, with a user limited to one campaign and with users of a level
  too low. Not checked: Firefox, Safari, a telephone system, the LISTEN / BARGE / WHISPER
  buttons and the web phone over the board, chats and emails in progress, many agents at
  once, a translated system. `AST_timeonVDADall.php` opened on its own (not through
  `realtime_report.php`) has the JavaScript error it has upstream.
  The rest of this list was written for the earlier passes.
- Admin: checked in Firefox on 113 pages (80 `admin.php` pages reached from the menu, the
  section links and the first MODIFY link of each list, plus 33 other pages that load the
  long header). A snapshot of every page was taken before the HTML changes and compared
  after them: the forms (name, type, value and options of each control), the controls
  outside a form, the inline event handlers and the number of duplicate ids are identical
  on all 113; the links and the visible text differ only by the added skip link and the
  version footer. No JavaScript errors. Saving the campaign, user and list forms unchanged
  leaves the same database rows as saving them with the original files. The help pop-up
  opens. At 1280 px the page never scrolls sideways; three wide tables scroll inside the
  content area (called counts of a list 78 px, system statuses 7 px, KHOMP 1 px). At
  760 px the fixed-width form tables scroll inside the content area (180 to 260 px).
  After the component pass the same 113 pages were compared again (same forms, fields and
  handlers, no JavaScript errors); a user form was saved to see the green notice and an
  empty one sent to see the red one. The other notices were not triggered one by one.
  After the behaviours were added the 113 pages were compared with a snapshot taken just
  before (same forms, fields, values, handlers and ids on all of them, no JavaScript
  errors), and Enter in the first field of the campaign form sends the same button as
  before (`ADD`, upstream's first submit). Tried by hand in Firefox, light and dark: the
  title on five pages, the menu button at 760 px, the save row on the campaign form, the
  dialog on a delete confirmation page (Cancel, Esc, Tab, and Confirm on a harmless test
  link; the dialog also opens on the REMOVE of a dial status and on the 56 DELETE links
  of the system statuses), the notices (an error, and a success after saving a user
  through the stuck SUBMIT, gone six seconds later), the help panel with mouse and
  keyboard, filter and sort on the users list, the home page with voicemail and QC on.
  The save row, the help panel and the dialog were also tried in Chromium 151. With
  scripts off, five pages show the whole menu, every row and the messages in the page.
  Not tried: Safari, Confirm on a real delete link, the delete links of the other admin
  files (matched by their address only), lists with many rows (the
  test database has one to four per list), a translated system.
  The generated stylesheet was compared with the hand-written one it replaces on 30 pages
  that carry none of the new classes (reports, the real-time report, tools): sizes,
  typefaces and positions of 4,814 elements are the same; links, buttons and red text take
  Tailwind's sky and red, a few units away from the former hex values.
  Reports: 88 of the 95 short-header pages were loaded before and after (the 7 that update
  or load data were left out); forms and links are the same, the visible text differs by
  one space (the bar), the two JavaScript errors found (`AST_latency_gaps_report.php`,
  `AST_timeonVDADall.php`) were there before, and two pages with changing content
  (`cid_603_report.php`, `shared_debug.php`) differ on every load, with or without the
  change. Four pages print a message instead of the bar on this test system (feature
  disabled or missing parameter), as before. The bar was also rendered for the logo-only
  settings and for a reports-only user; "Load New Leads" was loaded and looked at. Three reports were
  submitted with data (outbound calling in text and HTML, agent performance, agent time
  detail) and looked at; the rest were only loaded empty. Ten reports draw their content in
  layers placed 30 px from the top: there the bar is 28 px high and scrolls sideways in a
  narrow window. Text reports are about a fifth wider than before: upstream drew them
  in 10 px Courier and they are now 12 px IBM Plex Mono, so a wide one scrolls sideways
  sooner (the IVR filter report at 1280 px: 26 px before, 299 px now). That the columns
  line up was checked by eye on the three submitted reports, not measured.
  Not checked: custom screen colours, saving the other forms, pages with a lot of data,
  other browsers, a custom logo, a screen reader, and the pages the crawl does not reach
  (add, copy and delete confirmations); duplicate ids were only counted on the crawled
  pages, and a form row printed inside a loop would repeat its id. The menu no longer
  uses the header font size and font colour settings (`$header_font_size`,
  `$subheader_font_size`, `$subcamp_font_size` and the menu font colours of
  `options.php`): the stylesheet sets them. The admin pages with the long header have a dark mode (the "Dark mode" link in the top bar; same switch as the agent screen, kept in the browser): cells with colours that are not in the Screen Colors setting lose them there, and the reports, the help pop-up and the choosers stay light. It was looked at on the campaign form, the campaign list and system statuses only. The
  `:has()` rules need Firefox 121 or a current Chrome or Safari.
- Not rendered with the new layout: the `LEFT_EDGE` script frame option and a second script tab.
- Under 900 px the agents view and the side web phone cover the right part of the screen instead
  of pushing it; close them with their "View -" link in the dock.
- The pages loaded in the tab frames (`vdc_form_display.php`, `vdc_email_display.php`,
  `vdc_chat_display.php`, `agc_agent_manager_chat_interface.php`) are restyled from the
  stylesheet: label and field columns, the email as message plus reply, chat messages as
  bubbles, and an empty-state page instead of the bare "FORM" / "EMAIL" text. They were
  rendered at 1280 and 420 px with a sample email and a sample chat inserted in the test
  database; sending a reply, attachments and chat transfer were not exercised. Script text is
  written by the administrator, so only its container and default type were changed.
- Click targets still under 24 px: the D1-D5 links, LEAD SEARCH, commit / refresh, and the
  links in the dock.
- The stylesheet needs a browser with cascade layers, `color-mix()` and `oklch()` colours
  (Firefox 113, Chrome 111, Safari 16.2); Tailwind v4 itself is aimed at Firefox 128, Chrome
  111 and Safari 16.4. `:has()` is covered by the fallback described above; the container
  query of the denser customer form needs Firefox 110.
- Left untouched on purpose:
  - The pixel geometry computed in PHP and the `showDiv` / `hideDiv` logic: the grid is applied
    from the stylesheet, so the upstream file keeps merging cleanly.
  - The XHTML 1.0 Transitional doctype. With `<!DOCTYPE html>` 193 elements move: the button
    column drops about 5 px, the main panel grows 11 px and the content of several boxes drops
    up to 31 px.
  - The two "Incoming:" `alert()` calls enabled by the incoming call alert option: their purpose
    is to interrupt the agent.
  - The `<font>` tags in other files: `vdc_db_query.php` (call log, queue and agents view
    responses), `functions.php`, `chat_db_query.php` and the two chat files.
- Seen once during the call test: after a dial on an empty hopper, the next dial stopped with
  `form_custom_fields[...] is undefined` (the screen still had `FORM_LOADED` at 1 while the
  form frame held no form). The code involved is unchanged from upstream, but the cause was
  not isolated and it was not reproduced on the original files. As a guard, the empty page
  of the form tab now sets `FORM_LOADED` back to 0; the failing sequence itself was not
  re-run after that.
- Behaviours that also occur in the original VICIdial in the test environment: the
  `RClookID is undefined` error when recording (only without Asterisk), the "Calling..." status that stays after
  dispositioning, and "0" on the history button, `calendar_db.js` errors on mouse events
  in the login pages, and login forms that post to `http://:` under `php -S` (it leaves
  `getenv("SERVER_NAME")` empty). There, pass the login fields in the URL instead:
  `vicidial.php?phone_login=...&phone_pass=...&VD_login=...&VD_pass=...&VD_campaign=...`.

## Support this project

If this project helps you, you can **[sponsor it on GitHub](https://github.com/sponsors/masterfermin02)**. Need help with VICIdial or Asterisk? See my **[integration and support services](https://fperdomo.dev/vicidial)**.

## Disclaimer

VICIdial is a registered trademark of the Vicidial Group, which I am not related to in any way.

VICIDIAL is a software suite that is designed to interact with the Asterisk Open-Source PBX Phone
system to act as a complete inbound/outbound contact center suite with inbound email support as
well.

http://www.vicidial.org/vicidial.php
