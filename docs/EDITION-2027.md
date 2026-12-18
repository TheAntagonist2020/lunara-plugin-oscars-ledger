# Edition 2027: the plugin side

The Lunara Film theme can print the site in a second design, an "edition". The
first edition is `2027`. The data, the templates and the scripts of the Oscar
Ledger stay the same. The stylesheets change. A template can also print a small
part that only an edition has, behind the template reader (see "Edition-only
markup").

The guide for the designers of the edition sheets is `docs/EDITION-SKIN.md`.

All plugin code for this is in `includes/class-aat-edition.php` (`AAT_Edition`).
The theme guide is `docs/EDITION-2027.md` in `lunara-theme-blocks`.

While the theme answers `classic`, or does not answer, the plugin prints what it
printed before.

## The two filters

1. **`aat_public_edition`** (the plugin asks, the theme answers).
   `AAT_Edition::answer()` calls `apply_filters( 'aat_public_edition', 'classic' )`.
   - Before the theme router (`template_include` 99) the answer is the edition
     the request resolved to.
   - After the router the answer is `2027` only when this response uses the
     edition shell. After a fallback to the classic shell it is `classic`.
   - The reader keeps no memo. Every print-time decision asks again.
   - `AAT_Edition::current()` is the same answer for the styles. Only a name in
     `AAT_Edition::SUPPORTED` counts there. If the file
     `assets/css/edition-<name>/aat-edition-ledger.css` is missing, `current()`
     is `classic`. The page store uses `answer()`, so it knows the edition of
     the page also when the Ledger has no styles for it.
   - `AAT_Edition::theme_answers()` is true when a listener is on the filter.
     A theme without edition code has none.
2. **`lunara_edition_plugin_template`** (the theme asks, the plugin answers).
   The router calls
   `apply_filters( 'lunara_edition_plugin_template', false, $template, $edition )`.
   `AAT_Edition::plugin_template()` returns the string `ledger` when both of
   these are true:
   - `$edition` is supported and its shared stylesheet is on disk;
   - `realpath( $template )` is `templates/entity-page.php`,
     `templates/hub-page.php` or `templates/explorer-page.php` of this plugin.

   The plugin owns these templates. The answer is `ledger` also when another
   listener answered before. In every other case the plugin returns the value
   that came in. On `ledger` the theme prints its edition shell and
   `lunara-edition-base`, adds the body class `lunara-edition-route-ledger`, and
   removes its classic Oscars styles.

## Stylesheets

The rule is replacement. On an edition response the classic Ledger sheets do
not print, and the edition sheets print in their place. There is one shared
sheet, and one sheet for each route kind. A route loads the stylesheet it uses
(AGENTS.md, Unison checklist 6).

| Handle | File in `assets/css/edition-2027/` | Prints where |
| --- | --- | --- |
| `aat-edition-ledger` (shared) | `aat-edition-ledger.css` | any classic Ledger sheet is on the page |
| `aat-edition-hub` | `aat-edition-hub.css` | `aat-hub-styles` is on the page and the route is not a ceremony or a category (the index and about routes); or `aat-styles` is on the page with no kind sheet (the landing view of `[academy_awards]`, the Oscars portal) |
| `aat-edition-ceremony` | `aat-edition-ceremony.css` | `aat-hub-styles` is on the page and the route is `ceremony` or `category` |
| `aat-edition-profile` | `aat-edition-profile.css` | `aat-profile-styles` (title, name and company routes) |
| `aat-edition-table` | `aat-edition-table.css` | `aat-table-styles` (the sortable table and the trackers) |
| `aat-edition-ballot` | `aat-edition-ballot.css` | `aat-ballot-styles` (the ballot shortcode) |
| `aat-edition-explorer` | `aat-edition-explorer.css` | `aat-ledger-explorer` (the Explorer route) |

- **The plan in code.** `AAT_Edition::kind_sheets( $classic, $route )` is the
  whole plan: it takes the classic Ledger handles on the page and the route,
  and it returns the edition kind sheets.
  - `KIND_SHEETS` maps a classic kind sheet to its edition sheet.
  - `ROUTE_SHEETS` changes that answer for a route: `aat-hub-styles` gives
    `aat-edition-ceremony` on the routes `ceremony` and `category`.
  - `LANDING_SHEET` (`aat-edition-hub`) is the answer when the base sheet
    `aat-styles` (`BASE_CLASSIC`) is on the page and no kind sheet is.
  - `AAT_Edition::route()` reads the route from the query vars `aat_hub`
    (`ceremony`, `category`, `ceremonies`, `categories`, `about`), `aat_entity`
    (`title`, `name`, `company`) and `aat_explore` (`explore`). On a theme page
    with a shortcode it is `''`.
  - `SHEET_ORDER` is the print order of the kind sheets. `sync_styles()`
    enqueues the sheets of the plan in that order and dequeues the others.
- **Files today:** all seven files exist. `aat-edition-ledger.css` is complete:
  with it alone each Ledger page is laid out. The six kind files hold a header
  comment for their designer and no rule yet. A kind sheet prints only when its
  file exists.

### The final mapping (verified on the rig, 2026-12-12)

Each row is one request with `X-Rig-Edition: 2027` and one without. "Theme
sheets" are the classic Oscars sheets of the theme (`lunara-oscars-theme`,
`lunara-oscars-ledger`, `lunara-oscars-late-guardrails`, `lunara-oscars-portal`).
The theme drops them on an edition response. `lunara-edition-base` prints
before the Ledger sheets on each edition response. "Family" is the designer
group of `docs/EDITION-SKIN.md`.

| Route or shortcode | Rig URL | Classic Ledger sheets | Edition Ledger sheets | Family |
| --- | --- | --- | --- | --- |
| Ceremony | `/oscars/ceremony/98/` | `aat-styles`, `aat-hub-styles`, `aat-ceremony-dossier`, `aat-hub-polish` | `aat-edition-ledger`, `aat-edition-ceremony` | ceremony |
| Ceremony, table view | `/oscars/ceremony/98/?view=table` | `datatables-css`, `datatables-responsive-css`, `aat-styles`, `aat-hub-styles`, `aat-table-styles`, `aat-ceremony-dossier`, `aat-hub-polish` | `datatables-css`, `datatables-responsive-css` (kept vendor sheets), `aat-edition-ledger`, `aat-edition-ceremony`, `aat-edition-table` | ceremony, shortcodes |
| Category | `/oscars/category/best-picture/` | `aat-styles`, `aat-hub-styles`, `aat-hub-polish` | `aat-edition-ledger`, `aat-edition-ceremony` | ceremony |
| Ceremonies index | `/oscars/ceremonies/` (also `/oscars/ceremonies-page/`) | `aat-styles`, `aat-hub-styles`, `aat-hub-polish` | `aat-edition-ledger`, `aat-edition-hub` | hub |
| Categories index | `/oscars/categories/` (also `/oscars/categories-page/`) | `aat-styles`, `aat-hub-styles`, `aat-hub-polish` | `aat-edition-ledger`, `aat-edition-hub` | hub |
| About | `/oscars/about/` (also `/oscars/about-this-database-page/`) | `aat-styles`, `aat-hub-styles`, `aat-hub-polish` | `aat-edition-ledger`, `aat-edition-hub` | hub |
| Film | `/oscars/title/tt0120338/` | `aat-styles`, `aat-profile-styles`, `aat-ledger-motion` | `aat-ledger-motion` (kept), `aat-edition-ledger`, `aat-edition-profile` | profile |
| Person | `/oscars/name/nm0002354/` | `aat-styles`, `aat-profile-styles`, `aat-ledger-motion` | `aat-ledger-motion` (kept), `aat-edition-ledger`, `aat-edition-profile` | profile |
| Company | `/oscars/company/co0000756/` | `aat-styles`, `aat-profile-styles` | `aat-edition-ledger`, `aat-edition-profile` | profile |
| Explorer | `/oscars/explore/` | `aat-ledger-explorer` | `aat-ledger-explorer` (kept), `aat-edition-ledger`, `aat-edition-explorer` | explorer |
| `[academy_awards]`, landing view | a page with the shortcode | `aat-styles` | `aat-edition-ledger`, `aat-edition-hub` | hub |
| `[academy_awards]`, table view (`?view=table`, or `layout="embedded"`) | a page with the shortcode | `datatables-css`, `datatables-responsive-css`, `aat-styles`, `aat-table-styles` | the two vendor sheets, `aat-edition-ledger`, `aat-edition-table` | shortcodes |
| `[lunara_awards_tracker]` | a page with the shortcode | `datatables-css`, `datatables-responsive-css`, `aat-styles`, `aat-table-styles` | the two vendor sheets, `aat-edition-ledger`, `aat-edition-table` | shortcodes |
| `[lunara_awards_tracker_v2]`, `[academy_awards_tracker_v2]`, block `academy-awards/tracker-v2` | `/awards-tracker/` | `aat-styles`, `aat-table-styles` | `aat-edition-ledger`, `aat-edition-table` | shortcodes |
| `[lunara_oscar_ballot]`, `[academy_awards_ballot]` | a page with the shortcode | `aat-styles`, `aat-ballot-styles` | `aat-edition-ledger`, `aat-edition-ballot` | shortcodes |
| Oscars portal | `/oscars/` | `aat-styles` (and the theme portal sheets) | none today: the theme has no edition template for the portal, so the page prints classic. With an edition template the plan gives `aat-edition-ledger`, `aat-edition-hub`. | hub (theme) |

The rig has no public page for the ballot, for `[lunara_awards_tracker]` and
for the `[academy_awards]` landing. The rows for them come from four private
test pages. They were deleted after the check.

- **A classic sheet is "on the page"** when it is in the queue, or when a
  queued sheet depends on it.
- **Dropped:** every stylesheet served from the plugin folder outside
  `assets/css/edition-*/` (today `aat-styles`, `aat-hub-styles`,
  `aat-profile-styles`, `aat-table-styles`, `aat-ceremony-dossier`,
  `aat-hub-polish`, `aat-ballot-styles`), the theme sheet `lunara-oscars-theme`,
  and each sheet that depends on a dropped sheet.
- **Kept:** `aat-ledger-motion` and `aat-ledger-explorer`.
- **Not touched:** the vendor sheets `datatables-css` and
  `datatables-responsive-css`, and every script.
- **Order:** the kept classic sheets, `lunara-edition-base`,
  `aat-edition-ledger`, then the kind sheets in the order of `SHEET_ORDER`
  (hub, ceremony, profile, table, ballot, explorer). The
  edition sheets join the queue at print time. `aat-edition-ledger` depends on
  `lunara-edition-base`, and each kind sheet depends on `aat-edition-ledger`.
  A theme sheet that must print last names a plugin edition sheet as a
  dependency.
- **`!important`:** an edition sheet prints after the kept classic sheets, so a
  rule with the same selector wins over a normal declaration. It does not win
  over an `!important` declaration of a kept sheet (`ledger-explorer.css` has
  36, `ledger-motion.css` has 3). To replace one of those, the edition rule
  needs `!important` too. That is the only permitted use, and only the Explorer
  sheet has leave for one. The shared sheet has none.
- **Body class:** `aat-edition-2027`, present exactly when `aat-edition-ledger`
  is in the queue.
- **Inline styles:** the plugin prints one `<style>` block, the `<noscript>`
  rule that hides `.aat-loading` in `templates/table-display.php`. It stays. The
  `style="--…"` attributes of the Nomination Ring and the Career Arc carry data
  for the kept motion sheet. They stay too.

The decision is made at print time. `AAT_Edition::print_styles()` filters
`print_styles_array`, so the classic sheets stay in the queue and are only left
out of the print. If the theme falls back to its classic shell, the second
`wp_head()` prints the classic sheets in their classic order.
`AAT_Edition::sync_styles()` runs on `wp_print_styles` and
`wp_print_footer_scripts`. It enqueues the edition sheets, and it dequeues them
on a classic response.

## Edition-only markup

A template prints the same markup in each design. Where an edition needs a part
that classic does not have, the part sits behind the template reader. On a
classic response the classic part prints, byte for byte.

- **`AAT_Edition::is_edition()`** is true when this response prints a supported
  edition and the shared sheet is on disk. It is false on a classic response,
  in the admin, and before `template_redirect`. After the theme fell back to
  its classic shell it is false.
- **`AAT_Edition::label( $classic, $edition )`** returns the reader word for the
  design. Pass translated text. Escape the answer.
- **`AAT_Edition::repeat_link_attrs( $name )`** returns
  ` tabindex="-1" aria-hidden="true" aria-label="…"` in an edition and `''` in
  classic. Use it on a picture link that repeats the title link beside it. A
  screen reader then says the link one time.
- **`AAT_Edition::plate_mark( $label )`** returns the first letter of the first
  two words, in capitals, for a small typographic plate.
- New classes for edition-only markup start with `aat-ed-`.

Every edition-only part today:

| Where | Classic | Edition |
| --- | --- | --- |
| `templates/hub-page.php`, major race card, link to the category | `Category File` | `Category history` |
| `templates/table-display.php`, landing header, line under "Data Explorer" | `Search every row` | `Search every nomination` |
| `templates/hub-page.php` (two places) and `templates/entity-page.php`, `a.aat-related-review-media` | no attribute | `tabindex="-1" aria-hidden="true" aria-label="<review title>"` |
| `templates/tracker-v2.php`, `img.aat-oscar-icon` | prints | does not print (the edition hides the ornament) |
| `templates/tracker-v2.php`, the four `button.aat-tracker-tab` | no `type` | `type="button"` |
| `templates/tracker-v2.php`, a pick with no poster | `div.aat-tracker-poster-placeholder` with a pictograph | the same `div` with the class `aat-ed-plate`, `aria-hidden="true"` and `span.aat-ed-plate-mark` (two initials) |

Rules for a new part:

1. Put it inside `if ( AAT_Edition::is_edition() )` with the classic part in the
   `else` branch. A PHP tag that ends a line removes the line break after it,
   and the spaces before a PHP tag print. So put a control tag at column 0, or
   on the same line as the markup, and compare the classic bytes.
2. Prove classic with `/home/user/_rig/tools/classic-proof.sh`. For a part that
   no rig page prints, render the template in a test with the reader on
   `classic`, and compare it with the committed template
   (`git show HEAD:templates/<file>`).
3. The page store is safe: a row holds the page of the saved switch, and its
   generation holds the edition (see "Cache rule").
4. **Not in the Explorer regions.** The Explorer store keeps the rendered
   regions and does not know the edition. Markup inside `div.lle` that differs
   between designs needs a change of the Explorer store key first.
5. Not in a script. The scripts are the same in each design.
6. Add the part to the table above.

## Data for the theme

`AAT_Read_API::ceremony_strip()` gives the rows of the theme's ceremony strip
(the home Ledger block of edition 2027). One row for each ceremony, oldest
first:

```php
array(
	'ceremony'     => 98,                          // int
	'name'         => '98th Academy Awards',
	'year_label'   => '2025',                      // the Academy's form, also "1927/28"
	'nominations'  => 144,                         // int
	'best_picture' => 'One Battle after Another', // '' when no winner is on file
	'url'          => 'https://…/oscars/ceremony/98/',
)
```

- The values are plain text. The caller escapes them.
- Cache rule: one transient, through `AAT_Read_API::cached()`. The key holds the
  dataset stamp, the label rules and the snapshot revision. A warm call makes
  no query. A new dataset stops the old answer. Nothing is cleared.
- When the Ledger tables are not there, the answer is `array()` and nothing is
  stored.
- Theme call: `class_exists( 'AAT_Read_API' ) ? AAT_Read_API::ceremony_strip() : array()`.
- On the rig: 98 rows, the largest count is 190, ceremony 98 has 144.

## Requests from the theme

- **Tracker helper guard** (`PLUGIN-REQUESTS.md`, 2026-12-12).
  `templates/tracker-v2.php` declared `aat_tracker_tier_label()` and
  `aat_tracker_tier_kicker()` with no guard. A second render of the tracker in
  one request stopped PHP. Each declaration now sits in
  `if ( ! function_exists( … ) )`. The classic output is the same.

## The kept-list filter

`aat_edition_keep_classic_styles` receives the kept handles and the edition
name. The list is exact: a kept sheet prints alone, without its classic
dependencies. The edition sheet of its kind still prints after it.

```php
add_filter( 'aat_edition_keep_classic_styles', function ( $kept, $edition ) {
	if ( '2027' === $edition ) {
		$kept[] = 'aat-table-styles';
	}
	return $kept;
}, 10, 2 );
```

## Poster sizes

`poster_sizes_for( $slot )` applies
`apply_filters( 'aat_poster_sizes', $sizes, $edition, $slot )`. `$sizes` is the
measured classic value. An edition that paints a slot at another width returns
its own measured value. A return value that is not a non-empty string is
ignored. The Explorer does not use this function: its `sizes` values are fixed
in `AAT_Explorer::media_box()`.

## Cache rule

- **Page store generation.** `AAT_Page_Store::generation()` adds
  `edition=<name>` when the saved switch is a supported edition. The saved
  switch is the key `lunara_edition` in the raw option `theme_mods_<stylesheet>`
  (`AAT_Edition::saved()`). For `classic`, a missing value or an unknown value
  the generation is the same string as before this code. No stored page is
  retired by the release.
- **What is stored.** A row is the page that the saved switch gives every
  anonymous visitor. `maybe_capture()` runs at `template_redirect` 99, before
  the theme router. It starts a capture in two cases:
  1. No theme answers `aat_public_edition`. Every page is then the classic
     page, whatever the switch says. This is the state before the theme ships,
     and after a theme rollback.
  2. The theme answers the saved switch (`AAT_Edition::answer()` equals
     `AAT_Edition::saved()`).

  A request that the theme resolved to another edition is not captured: an
  administrator preview, the rig header, an edition forced by the theme filter
  `lunara_edition`.
- **A route that stays classic is stored.** With `2027` saved, some routes
  print in the classic shell by design: a theme route without an edition
  template, and a Ledger route when the plugin has no styles for the edition.
  Each visitor gets the same page, so the row is stored under the `2027`
  generation. This holds for the editorial scope too (option
  `aat_page_store_scope` = `site`), and for the whole-site warmer.
- **A failed edition shell is not stored.** At the end of the page the store
  refuses the row in these cases:
  - `AAT_Edition::shell_failed()` is true: the theme fired
    `lunara_edition_fail_open` (it put the classic design back after a failed
    header or template) or `lunara_edition_degraded`;
  - the page ended in another edition than the one the request resolved to.
- **Footer failure on a Ledger route.** The theme keeps the edition route, so
  it fires no `lunara_edition_fail_open`. It marks the response as degraded:
  it sends `Cache-Control: private, no-store` when the headers are not sent
  yet. The page store then refuses the row, because it never stores a response
  with `no-store` or `private`. The page store holds the page in a buffer, so
  the headers are not sent at that moment. The action `lunara_edition_degraded`
  is the direct signal for this case. The theme does not fire it yet: one line
  in `lunara_edition_mark_degraded()` is necessary
  (`do_action( 'lunara_edition_degraded' );`).
- **A page that fails on each render** is never stored. Each request then
  renders the page, and the whole-site warmer requests it again on each walk.
  The theme writes one line to the PHP error log for each failure.
- **Limit: an edition name that the plugin does not list.** `saved()` reads a
  name that is not in `AAT_Edition::SUPPORTED` as `classic`. If the theme
  answers such a name as the saved edition, no page is stored. Add the name to
  `SUPPORTED` in the plugin before the theme can switch to it (the plugin ships
  first).
- **Limit: the serve path.** The store serves before the theme loads. It cannot
  see an edition that code forces through `lunara_edition`. Such a request gets
  the stored page of the saved edition.
- **Explorer store.** No change. A fragment is `{url,title,regions}`. The
  regions have no stylesheet link, no body class and no value from
  `poster_sizes_for()`. Its generation already moves when the theme mods option
  changes.
- **Other caches.** The read API cache, the Ledger media cache and the data
  transients hold arrays and JSON. They hold no markup. No change.
- Never clear a cache to make a flip look right.

## Release order

1. Ship the plugin first. Without the theme side it is inert: no theme answers
   `aat_public_edition`, so every page is classic and the page store works as
   before.
2. Ship the theme with the switch on `classic`.
3. Fill the edition stylesheets: the shared sheet, and a kind sheet for each
   route kind that needs rules. Until then an edition Ledger page has the theme
   shell and almost no Ledger styles.
4. Flip the switch last.

The release step bumps the version in one file, `academy-awards-table.php`: the
header line `Version:` and the constant `AAT_VERSION`.

## Preview on the local rig

The saved switch on the rig stays `classic`. Ask for the edition for one
request with a header:

```sh
curl -s -H 'X-Rig-Edition: 2027' http://127.0.0.1:8881/oscars/title/tt30144839/
curl -s -H 'X-Rig-Edition: 2027' http://127.0.0.1:8881/oscars/explore/
```

In Playwright: `browser.newContext({ extraHTTPHeaders: { 'X-Rig-Edition': '2027' } })`.
The page store is off on the rig, so the cache rule is proven by the tests.

## Tests

- `tests/edition-contract-runtime.php`: the reader, the router answer, the
  style plan on classic and edition responses (shared sheet and kind sheets),
  the fallback, the body class, the shell failure signal. Also the sheet plan
  by route (`route()`, `kind_sheets()`, the print order: ceremony and category
  take `aat-edition-ceremony`, the index, about and landing pages take
  `aat-edition-hub`), and the template reader with its helpers
  (`is_edition()`, `label()`, `repeat_link_attrs()`, `plate_mark()`).
- `tests/edition-tracker-markup-runtime.php`: the tracker template prints two
  times in one request; the classic markup has no edition part; the edition
  markup has the tab types, no ornament, and the plate.
- `tests/read-api-ceremony-strip-runtime.php`: the rows of
  `AAT_Read_API::ceremony_strip()`, no query on a warm call, a new build on a
  new dataset stamp, no stored answer when the Ledger is not available.
- `tests/edition-page-store-runtime.php`: the generation rule, which requests
  are stored (end to end through `maybe_capture()`), serve.
- `tests/poster-img-sizes-runtime.php`: the `aat_poster_sizes` filter.
- `tests/public-geometry-policy-browser.js`: square corners, edition
  stylesheets included.
