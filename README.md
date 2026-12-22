# vici-wind

The [VICIdial](https://www.vicidial.org/) agent screen with a new visual layer built with
[Tailwind CSS](https://tailwindcss.com/) v4.

- **Base:** VICIdial SVN trunk, revision 4073 (`svn://svn.eflo.net/agc_2-X/trunk`),
  agent screen version 2.14-733c, build 261213-2305.
- **Scope:** only the agent interface (`www/agc`). The rest of the tree is the original VICIdial,
  unchanged.
- **License:** AGPLv2, the same as VICIdial (see `docs/LICENSE.txt`).

The first commit of the repository is the original VICIdial and the following ones are the
changes, so `git diff <first-commit> HEAD -- www/agc` shows exactly what was touched.

## Screenshots

Taken in a local test environment with sample data.

| Agent screen (dialing) | Login |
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
  while the agents view is open). The parts of the mock-up that need new JavaScript (a call
  timer, the customer name as a headline, call controls as one bar) and its web font are not
  included.
  Call buttons are 30 px tall and customer fields use 13 px type at every size.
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
`agc-app` class on the form and the `agcDock` wrapper around the bottom action layers.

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
   | `agc_ui.php` | **new, required** |
   | `css/tailwind.css` | **new, required** |

   `agc_ui.php` is loaded by `vicidial.php` and `vdc_chat_display.php`; if it is missing, both
   fail.
3. Open the agent screen as usual (`/agc/vicidial.php`). The CSS link carries the file's
   modification time, so the browser picks up the new version without clearing the cache.

Node is not needed on the server: `css/tailwind.css` is already compiled.

To roll back, restore the backup from step 1.

## Development

Requires Node.js 18 or later.

```sh
npm install
npm run build:css   # compiles www/agc/css/tailwind.src.css -> www/agc/css/tailwind.css
npm run watch:css   # recompiles on save
```

Edit `www/agc/css/tailwind.src.css`, never `tailwind.css` (it is generated).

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
- `agc_state(name, state)` in the JavaScript of `vicidial.php`: switches the header indicators
  (`livecall`, `InternalChatImg`, `CustomerChatImg`).
- `agc_cust_field()` / `agc_cust_cells()` in `vicidial.php`: generate the customer form fields,
  honouring `---HIDE---`, `---READONLY---` and `---REQUIRED---`.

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

## Status and limits

- Tested in Firefox on macOS, without Asterisk: no connected call, park or three-way call.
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
- Not rendered with the new layout: the `LEFT_EDGE` script frame option, a second script tab,
  and a connected call (the test setup has no Asterisk).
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
- The new page colour, the login page background and the box action buttons use `:has()` and
  `:not()` with a complex selector. Browsers without them fall back to the previous look.
  The second design pass also uses `:has()` for the highlighted tab and the side transfer
  panel, and a container query (`@container`) for the denser customer form.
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
- Behaviours that also occur in the original VICIdial in the test environment: the
  `RClookID is undefined` error when recording, the "Calling..." status that stays after
  dispositioning, and "0" on the history button, `calendar_db.js` errors on mouse events
  in the login pages, and login forms that post to `http://:` under `php -S` (it leaves
  `getenv("SERVER_NAME")` empty). There, pass the login fields in the URL instead:
  `vicidial.php?phone_login=...&phone_pass=...&VD_login=...&VD_pass=...&VD_campaign=...`.

## Disclaimer

VICIdial is a registered trademark of the Vicidial Group, which I am not related to in any way.

VICIDIAL is a software suite that is designed to interact with the Asterisk Open-Source PBX Phone
system to act as a complete inbound/outbound contact center suite with inbound email support as
well.

http://www.vicidial.org/vicidial.php
