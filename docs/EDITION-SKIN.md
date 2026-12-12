# Edition 2027: the guide for the Ledger skin designers

This guide is for the five designers of the edition sheets of the Oscar
Ledger. The contract between the theme and the plugin is in
`docs/EDITION-2027.md`. Read section 1 to 4 of this guide before you write a
rule.

The method is "skin by replacement". On an edition response the classic layout
sheets do not print. The edition sheets style the same markup (`aat-*` and
`lle-*` classes) from zero, with the tokens of the theme sheet
`lunara-edition-base`.

## 1. The sheet plan and who owns each file

All files are in `assets/css/edition-2027/`.

| File and handle | Owner | Prints on |
| --- | --- | --- |
| `aat-edition-ledger.css` | the skin lead (shared sheet) | each Ledger response in the edition |
| `aat-edition-hub.css` | hub family | `/oscars/ceremonies/`, `/oscars/categories/`, `/oscars/about/`, the landing view of `[academy_awards]`, and the Oscars portal when the theme gives it an edition template |
| `aat-edition-ceremony.css` | ceremony family | `/oscars/ceremony/N/`, `/oscars/category/{slug}/` |
| `aat-edition-profile.css` | profile family | `/oscars/title/{tt}/`, `/oscars/name/{nm}/`, `/oscars/company/{co}/` |
| `aat-edition-table.css` | shortcode family | the sortable table (`?view=table`, `[academy_awards layout="embedded"]`, `[lunara_awards_tracker]`) and the tracker (`[lunara_awards_tracker_v2]`) |
| `aat-edition-ballot.css` | shortcode family | `[lunara_oscar_ballot]` |
| `aat-edition-explorer.css` | explorer family | `/oscars/explore/` |

- Print order: the kept classic sheets, `lunara-edition-base`,
  `aat-edition-ledger`, then the kind sheets (hub, ceremony, profile, table,
  ballot, explorer). A ceremony page in table view gets the ceremony sheet and
  the table sheet.
- The shared sheet alone gives each page a complete and correct layout. Your
  sheet adds the signature of your family. Start from a screenshot of the page
  with the shared sheet only.
- Edit your own file only. If the shared sheet must change, tell the skin
  lead. Do not copy a shared rule into your file to change one value: write the
  same selector with the one declaration that changes.
- The complete mapping (route or shortcode, classic sheets, edition sheets) is
  in `docs/EDITION-2027.md`, "The final mapping".

## 2. Tokens and aliases

Use a `var(--ed-*)` token of `lunara-edition-base` for each colour, face, size
step and space. Do not write a colour value, a font name or a new custom
property in a kind sheet. Read the token list in
`lunara-theme-blocks/assets/css/lunara-edition-base.css` (the first rule on
`body.lunara-edition-2027`).

Use the contextual tokens, not the raw colours: `--ed-fg` (text), `--ed-fg-2`
(quiet text), `--ed-accent` and `--ed-accent-2` (gold on navy), `--ed-line` and
`--ed-line-2` (rules), `--ed-b` and `--ed-b-2` (a complete border value),
`--ed-solid` and `--ed-on-solid` (a solid gold control and its text),
`--ed-ring` (focus). Then a block inside the gold-leaf band is correct with no
second rule, because the band changes these tokens.

The plugin aliases are in section 01 of the shared sheet, on
`body.aat-edition-2027`. A kind sheet reads them. It does not define one.

| Alias | Value | Use |
| --- | --- | --- |
| `--aat-ed-measure` | `38em` | the longest line of reading copy |
| `--aat-ed-fs-title` | `--ed-fs-section` | page title |
| `--aat-ed-fs-head` | `--ed-fs-h3` | section head |
| `--aat-ed-fs-name` | `--ed-fs-film` | film title or person name in a row |
| `--aat-ed-fs-cat` | `--ed-fs-news` | category name, in the label face |
| `--aat-ed-fs-stat` | `--ed-fs-section` | stat numeral |
| `--aat-ed-gap` | `--ed-s8`, `--ed-s9` from 900px | space above a section |
| `--aat-ed-row` | `--ed-s4` | block padding of a ruled row |
| `--aat-ed-hit` | `44px` | smallest control height |
| `--aat-ed-thumb`, `--aat-ed-thumb-l` | `56px`, `72px` | 2:3 thumbnail in a ruled row |
| `--aat-ed-poster` | `132px`, `148px` from 640px | smallest poster column of a grid |
| `--aat-ed-lead` | `150px`, `182px` from 640px | lead poster of a ceremony |
| `--aat-ed-hero` | `min(45vw,180px)`, `260px`, `340px` | film poster or portrait |
| `--aat-ed-flag-col` | `6.5rem` | the WINNER flag column of a ruled row |

The poster aliases are the measured `sizes` slots of the plugin
(`POSTER_SIZES`). If you paint a poster wider than its slot, the browser shows
a file that is too small. Keep the width, or ask the lead for a new slot
(filter `aat_poster_sizes`).

## 3. The shared components and the markup they dress

| Component | Classes (the markup of the templates) | Shared sheet section |
| --- | --- | --- |
| Page frame | `.aat-container`, `.aat-hub-page`, `.aat-entity-page`, `.aat-hub-section`, `.aat-entity-section` | 02 |
| Breadcrumbs | `.aat-hub-breadcrumbs`, `.aat-breadcrumbs` | 03 |
| Page head | `.aat-hub-header`, `.aat-hub-title`, `.aat-hub-subtitle`, `.aat-entity-hero`, `.aat-entity-title`, `.aat-entity-subtitle`, `.aat-entity-summary`, `.aat-entity-meta-line` | 03 |
| Section head | `.aat-hub-section > h2`, `.aat-section-head`, `.aat-section-title`, `.aat-section-description`, `.aat-hub-section-count` | 03 |
| Ledger title | `.aat-ledger-command-copy h2` (Canela, plain words) | 03 |
| Links | a link in copy, a title link with a 44px hit area, a data link in a record line (`.aat-history-line a`, `.aat-ballot-credit a`: Sectra) | 04 |
| Buttons | `.aat-btn`, `.aat-btn-primary`, `.aat-view-toggle .is-active`, `.aat-ballot__button` | 04 |
| Action link | `.aat-hub-card-action`, `.aat-winner-circle-action`, `.aat-nominee-trail-summary`; the review link `.is-kind-review`, `.aat-review-chip` is solid gold | 04 |
| WINNER flag, NOMINEE box | `.aat-winner-badge`, `.aat-nominee-badge`, `.aat-card-badge`, `.aat-ballot__choice-copy em`, Explorer `.lle-row.is-won .lle-row__result` | 05, 15 |
| Chips | `.aat-hub-chip`, `.aat-decade-pill`, `.aat-entity-status-tag`, `.aat-quick-filter`, `.aat-tracker-tab` | 05 |
| Poster frame, 2:3 | `.aat-filmography-poster-wrap`, `.aat-entity-poster-wrap`, `.aat-ceremony-dossier-poster-frame`, `.aat-major-race-media`, `.aat-history-media`, `.aat-index-poster`, `.aat-winner-circle-media`, `.aat-hub-spotlight-media`, `.aat-category-hero-poster`, `.aat-era-chapter-media`, `.aat-entity-status-media`, `.aat-tracker-poster` | 06 |
| Plate (no art) | `.aat-entity-poster-fallback`, `.aat-filmography-poster-placeholder`, `.aat-fallback-inner`, `.aat-fallback-title`, `.aat-fallback-meta`, `.aat-winner-circle-media.is-plaque`; edition markup `.aat-ed-plate`, `.aat-ed-plate-mark` | 06 |
| Stat tile | `.aat-stat`, `.aat-hub-metric-card`, `.aat-ceremony-command-card`, `.aat-dossier-command-card`, `.aat-profile-command-card` (label in Bebas, numeral in Canela, a title in Sectra) | 07 |
| Gold-leaf band | `.aat-hub-metric-grid`, `.aat-hub-page > .aat-stats-bar`, and the utility class `.aat-ed-leaf` for edition markup | 07 |
| Ruled rows | `.aat-ceremony-ballot-row`, `.aat-history-item`, `.aat-timeline-card`, `.aat-category-ceremony-row`, `.aat-nominee-trail-item`, `.aat-hub-card` (index rows), `.aat-winner-circle-card`, `.aat-related-review-card`, `.aat-major-race-card`, `.aat-hub-chip-rich` (leaders), `.aat-crossroad-pill` | 08 |
| Poster grid | `.aat-filmography-grid`, `.aat-filmography-card` | 09 |
| Navigation | `.aat-ceremony-neighbor-nav`, `.aat-ledger-header-actions` | 10 |
| Forms | `.aat-filters`, `.aat-filter-group`, `select`, `input`, `.aat-checkbox-group`, `.aat-filters-disclosure` | 11 |
| Tables | `.aat-table-wrapper`, `table`, `th`, `td`, `.winner-row`, the vendor controls `.dataTables_*`, `.paginate_button`, `.dtr-details` | 12 |
| Notes and states | `.aat-footer`, `.aat-no-results`, `.aat-loading`, `.aat-entity-compact-notice` | 13 |
| Shortcode basics | `.aat-tracker-*`, `.aat-ballot__*` | 14 |
| Kept sheets | the tokens of `.aat-ledger-motion` and the 16 tokens of `.lle` | 15 |
| Motion | the poster lift | 16 |

Parts that the shared sheet removes from the edition, on purpose:

- The ornaments `.aat-oscar-icon`, `.aat-ledger-command-symbol`,
  `.aat-winner-circle-plaque-mark` (a star), `.aat-fallback-dot`,
  `.aat-no-results-icon` (a pictograph), `.aat-loading-spinner`, and the star
  in `.lle-row__result`.
- `.aat-entity-page .aat-entity-stats`: the film and person pages print the
  same numbers in the stat band.
- `.aat-hub-card > .aat-hub-card-action` on the index pages: the title of the
  row is the link.
- `.aat-fallback-kicker` ("Oscar Profile") in a plate.

## 4. The rules

1. **Selectors.** Use the classes that the templates print (`aat-*`, `lle-*`),
   and `aat-ed-*` for edition markup. No id selector. No `!important` (one
   exception for the Explorer, section 8).
2. **Start each selector with your root class** when the rule is for a link, a
   heading, a list or a table cell: `.aat-container …`, `.aat-ballot …`,
   `.lle …`. The prose rules of the theme have a specificity of (0,1,1) and
   reach those elements when a shortcode prints inside a theme page. Inside
   `:is()` write single classes only, so that each match has the same
   specificity.
3. **Type roles.** Film titles and person names: `--ed-f-title` (GT Sectra
   Display). Numerals and the plain words of the Ledger title: `--ed-f-num`
   (Canela Deck). Its web cut has no quotes, dashes, parentheses or fractions,
   so do not set a title or a sentence in it. Labels, table heads, navigation,
   credits: `--ed-f-label` (Bebas Neue), 15px or 16px, in ink or gold, not
   grey. Reading copy and table body text: `--ed-f-text` (Tiempos Text), 17px
   or more for reading copy, tabular figures in number columns.
4. **Sizes.** No text under 13px. A control is 44px high or more
   (`--aat-ed-hit`). A link that stands alone on a line is a control. Text
   contrast is 4.5:1 or more.
5. **Shape.** `border-radius` is 0. No CSS `background-image` for a content
   picture. No star glyph, icon font or pictograph.
6. **Layout.** Mobile first. `min-width` queries at 640, 900 and 1200 only. No
   horizontal overflow from 320px to 1920px. Titles hang on the left line.
   Nothing is centred. No generic card grid.
7. **The Ledger language.** Tabular figures, hairline rules, Bebas heads,
   Sectra film titles. The winner state is the gold WINNER flag with the word,
   not colour alone. A table becomes ruled rows on a phone. One room-scale
   Canela numeral for the defining number of a page. The gold-leaf band (solid
   gold, navy type) at most one time on a page: the landing and the about page
   have it in the shared sheet already.
8. **Motion.** `transform` and `opacity` only, inside
   `@media (prefers-reduced-motion: no-preference)`.
9. **No script changes.** The scripts are the same in each design. All content
   is visible without script. Style each state class that a script sets
   (section 6).
10. **Words.** The visible name is "Lunara Film". No admin words ("Rows",
    "Profile File", "Premium Category", "Enter", "Updated"). Real data only.
11. **Classic is untouched.** With the switch on classic the HTML and the CSS
    of each page are byte-identical. A CSS file in `edition-2027/` cannot
    change classic. Markup can: see section 5.

## 5. Edition-only markup behind the reader

Use this only where CSS cannot do the work: a plate where the markup prints no
usable text, a reader word that is an admin word, an attribute for assistive
technology.

The reader and its helpers (`includes/class-aat-edition.php`):

- `AAT_Edition::is_edition()`: true on an edition response.
- `AAT_Edition::label( $classic, $edition )`: the reader word for the design.
- `AAT_Edition::repeat_link_attrs( $name )`: attributes for a picture link
  that repeats the title link beside it.
- `AAT_Edition::plate_mark( $label )`: two initials for a small plate.

### Worked example: the tracker pick with no poster

The classic template prints a pictograph in the placeholder. The edition
prints a typographic plate. `templates/tracker-v2.php`:

```php
                                    <?php else : ?>
<?php if ($aat_edition) : ?>
                                        <div class="aat-tracker-poster aat-tracker-poster-placeholder aat-ed-plate" aria-hidden="true">
                                            <span class="aat-ed-plate-mark"><?php echo esc_html(AAT_Edition::plate_mark($label)); ?></span>
                                        </div>
<?php else : ?>
                                        <div class="aat-tracker-poster aat-tracker-poster-placeholder">
                                            <span><?php echo esc_html($etype === 'name' ? '…' : '…'); ?></span>
                                        </div>
<?php endif; ?>
                                    <?php endif; ?>
```

(`$aat_edition` is `AAT_Edition::is_edition()`, read one time at the top of the
template. The two `'…'` stand for the classic pictographs.)

Why it is written this way:

- The control tags are at column 0. PHP removes the line break after a closing
  tag, and it prints the spaces before an opening tag. A tag at column 0
  prints nothing, so the classic branch has the same bytes as before.
- The plate is `aria-hidden`: the title stands beside it as a link. Nothing is
  said two times.
- The new classes start with `aat-ed-`. Their rules are in the shared sheet,
  section 06.

The classic proof for this example:

1. `tests/edition-tracker-markup-runtime.php` renders the template with the
   reader on `classic` and on `2027`. It checks the classic markup (no
   `aat-ed-` class, no `type` attribute, the ornament image, the exact bytes
   between the ornament and the title) and the edition markup.
2. The classic render of the changed template was compared with the render of
   the committed template (`git show HEAD:templates/tracker-v2.php`) in the
   same test harness, with three picks (a poster, no poster, a person):
   9,723 bytes, identical.
3. `/home/user/_rig/tools/classic-proof.sh` on the rig routes: identical (see
   the run in the report of the skin lead).

The other edition-only parts are listed in `docs/EDITION-2027.md`,
"Edition-only markup". Add yours to that table.

Limits:

- **Not inside the Explorer** (`div.lle`). The Explorer store keeps the
  rendered regions and does not know the edition.
- Not in a script.
- The page store is safe (its rows are for one edition).
- Candidates that were seen and not changed yet. Each is a PHP label:
  "Best Picture Dossier" and "… Dossier" (category `h1`), "A working … dossier
  with winners, craft credits, ceremony trails, and nominee history kept close
  to the surface." (category dek), "The 2025 file: winners first, ballot trails
  on demand, …" (ceremony dek), "Full Race Ballot", "Open Full Ledger", "Data
  Explorer" (it opens the sortable table, not the Explorer), "5 records" in a
  ceremony group count. The year form `193132` on `/oscars/title/tt0023517/`
  is data (also in classic).

## 6. State classes that scripts set

Each script is the same in classic and in the edition. Style these states.

| Script | State | On |
| --- | --- | --- |
| `academy-awards-table.js` | `.active` | `.aat-quick-filter` |
| | `.winner-row` | `tr` of the sortable table |
| | `.aat-animate-in` | table rows after a draw (leave it with no motion, or use opacity under the motion query) |
| | the error block `.aat-no-results` with `button.aat-btn.aat-btn-primary` | inside `.aat-table-wrapper` when the table engine cannot load |
| | vendor: `.sorting`, `.sorting_asc`, `.sorting_desc`, `.paginate_button.current`, `.paginate_button.disabled`, `tr.parent`, `tr.child`, `.dtr-details`, `.dtr-control` | DataTables 1.13 and Responsive 2.5 |
| `tracker-v2.js` | `.active` | `.aat-tracker-tab`, `.aat-tracker-panel` (without script each panel is visible) |
| `ceremony-dossier.js` | `.aat-dossier-reveal`, `.aat-inview` | sections of the ceremony page (content must be visible without them) |
| `ledger-motion.js` | `.is-armed`, `.is-playing`, `.is-selected`, `.has-pick`, `.has-more`, `.is-win`, `.aat-motion-caption*` | `.aat-ledger-motion` (kept sheet) |
| `ledger-explorer.js` | `.is-suggesting` on `.lle`; `[aria-busy="true"]` on `.lle-results`; `[aria-expanded]`, `[aria-selected="true"]`, `[hidden]`; `.lle-suggest__item`, `.lle-suggest__thumb.is-plate`, `.lle-suggest__empty` | the Explorer |
| `ballot.js` | no state class found; the state is `:checked` on the radio inputs | `.aat-ballot` |

The rig cannot load DataTables: its files come from `cdn.datatables.net`, and
the rig blocks other hosts. On the rig the sortable table shows the error
block. The table rules in section 12 of the shared sheet follow the vendor
class names of 1.13.7. They are not proven in a browser. The vendor sheets use
`!important` on the pager colours. See section 8, shortcode family.

## 7. Rig URLs for each family

Send the header `X-Rig-Edition: 2027`. Base: `http://127.0.0.1:8881`.

**Hub**

| State | URL |
| --- | --- |
| Ceremonies index (98 rows, posters) | `/oscars/ceremonies/` |
| Categories index (groups with counts) | `/oscars/categories/` |
| About (the gold-leaf band) | `/oscars/about/` |
| Landing view (the Ledger title, the gold-leaf band, the marquee, poster highlights, winner circle) | no public page: make a private page with `[academy_awards]` (recipe below) |
| Oscars portal | `/oscars/` prints classic today (the theme has no edition template) |

**Ceremony**

| State | URL |
| --- | --- |
| Newest ceremony | `/oscars/ceremony/98/` |
| First ceremony (1929, 13 categories, joint winners) | `/oscars/ceremony/1/` |
| A ceremony of the 1940s | `/oscars/ceremony/16/` |
| Full ledger (the long page) | `/oscars/ceremony/98/?ledger=full` |
| Table view inside a ceremony | `/oscars/ceremony/98/?view=table` |
| A ceremony that is not on file (HTTP 404, "Pending" tiles) | `/oscars/ceremony/999/` |
| Category with a lead poster | `/oscars/category/best-picture/` |
| Full history (the longest page, about 80,000px in classic) | `/oscars/category/best-picture/?history=full` |
| Generic category | `/oscars/category/animated-feature-film/` |
| Long category name | `/oscars/category/music-original-song-score-or-adaptation-score/` |
| Retired category | `/oscars/category/cinematography-black-and-white/`, `/oscars/category/writing-title-writing/` |

**Profile**

| State | URL |
| --- | --- |
| Film with 14 nominations | `/oscars/title/tt0120338/` (also `tt0042192`, `tt3783958`) |
| Film with 1 nomination | `/oscars/title/tt13651794/` |
| Film with no poster (the plate) | `/oscars/title/tt0023517/` |
| Film with a Lunara Film review (the review module must stand out) | `/oscars/title/tt30144839/` |
| Person with 54 nominations (the ring has 54 marks) | `/oscars/name/nm0002354/` (64: `nm0000370`) |
| Person with 1 nomination | `/oscars/name/nm0001745/`, `/oscars/name/nm0002274/` |
| Company | `/oscars/company/co0000756/` |
| Company, full filmography with plates | `/oscars/company/co0041421/?filmography=full` |

**Shortcodes**

| State | URL |
| --- | --- |
| Tracker (block `academy-awards/tracker-v2`), empty state "No picks yet" | `/awards-tracker/` |
| Sortable table inside a ceremony | `/oscars/ceremony/98/?view=table` |
| Ballot, `[lunara_awards_tracker]`, `[academy_awards]`, table view of the shortcode | no public page: make a private page |

The rig has no tracker picks. The pick rows (poster, plate, rank, note, review
link) are proven by `tests/edition-tracker-markup-runtime.php` only.

Recipe for a private test page (delete it when you finish):

```sh
W=/home/user/_rig/bin/wp
$W post create --post_type=page --post_status=private --post_title='Edition skin test ballot' \
  --post_name='zz-ed-skin-ballot' --post_content='[lunara_oscar_ballot]' --porcelain > id.txt
$W eval 'echo wp_generate_auth_cookie(1, time()+7200, "logged_in"), "\n", LOGGED_IN_COOKIE, "\n";' > cookie.txt
# Playwright: context.addCookies([{ name: <line 2>, value: <line 1>, domain: '127.0.0.1', path: '/' }])
#             and extraHTTPHeaders: { 'X-Rig-Edition': '2027' }; hide #wpadminbar for the picture.
$W post delete "$(cat id.txt)" --force
```

Do not pipe WP-CLI output into `head`. Write it to a file. The rig tools
`edition-shots.cjs` and `edition-audit.cjs` send no cookie, so they cannot open
a private page.

**Explorer**

| State | URL |
| --- | --- |
| Default list | `/oscars/explore/` |
| One ceremony | `/oscars/explore/?ceremony=69` |
| Winners of a category | `/oscars/explore/?category=best-picture&winner=1` |
| Entity panel (`aside.lle-debrief`) | `/oscars/explore/?entity=nm0000658` |
| Ranked lists (`ol.lle-groups`) | `/oscars/explore/?winner=1&by=person`, `/oscars/explore/?by=film` |
| Empty result ("No nominations match these filters.") | `/oscars/explore/?entity=nm0000658&ceremony=1` |
| Page 2 (the pager) | `/oscars/explore/?pg=2` |
| Suggestions (script state `.is-suggesting`) | type in the search field |

## 8. Checklist of hooks for each family

Source: `/home/user/_rig/maps/ledger-plugin.md`, section 9.4. "S" means the
shared sheet has a baseline rule for the hook. "F" means the hook has no rule
in the shared sheet: it is a wrapper or a variant, and the family owns it. "K"
means a kept classic sheet styles it.

### All hub and entity routes (the skin lead, shared sheet)

- [x] S: page frame `.aat-container.aat-hub-page`, `.aat-container.aat-entity-page`. F: the body classes `aat-shell-page`, `aat-shell-hub`, `aat-shell-entity` and `.aat-profile-file.is-title-file|.is-person-file|.is-company-file` (no rule is necessary).
- [x] S: breadcrumbs `p.aat-hub-breadcrumbs`, `nav.aat-breadcrumbs`, `.aat-footer-sep`, `.aat-sep`.
- [x] S: section head `.aat-hub-section > h2`, `.aat-section-head`, `.aat-section-title`, `.aat-section-description`, `.aat-entity-section`.
- [x] S: buttons and links `.aat-btn`, `.aat-btn-primary`, `.is-active`, `.aat-hub-card-action`, `.aat-winner-circle-action`, `.is-kind-*`. `.aat-btn-secondary`, `a.aat-entity-link` and `a.aat-hub-link` take the base button rule and the link rules of their line.
- [x] S: badges `.aat-winner-badge`, `.aat-nominee-badge`, `.aat-card-badge`, `.aat-category-pill`.
- [x] S: chips `.aat-hub-chips`, `.aat-hub-chip`, `.aat-hub-chip-rich`. F: `.aat-hub-chip-stack` (wrapper).
- [x] S: film card `.aat-filmography-grid`, `.aat-filmography-card`, `.is-winner`, `.aat-filmography-link`, `.aat-filmography-poster-wrap`, `.aat-filmography-poster-placeholder`, `.aat-filmography-title`, `.aat-filmography-meta`, `.aat-filmography-trail`.
- [x] S: plate `.aat-entity-poster-fallback`, `.aat-fallback-inner`, `.aat-fallback-kicker` (not shown), `.aat-fallback-title`, `.aat-fallback-meta`, `.aat-fallback-dot` (not shown).
- [x] S: related reviews `.aat-related-reviews-grid`, `.aat-related-review-card`, `.has-media`, `.has-no-media`. F: the treatment classes `.aat-related-treatment-standard-grid|compact-rail|feature-strip` (one row form today).
- [x] S: view toggle `.aat-explorer-shell`, `.aat-explorer-copy`, `.aat-hub-actions.aat-view-toggle`. F: `.aat-explorer-callout` (wrapper).
- [x] S: empty state `.aat-no-results`.

### Hub family (`aat-edition-hub.css`)

- [ ] Masthead: S `.aat-hub-header`, `.aat-hub-title`, `.aat-hub-subtitle`, `.aat-hub-wp-content`, `.aat-hub-actions`. Yours: the door of each index, with its total.
- [ ] Stat row on About: S `.aat-stats-bar`, `.aat-stat`, `.aat-stat-number`, `.aat-stat-label` (the gold-leaf band).
- [ ] Record rows: S `.aat-hub-grid`, `.aat-hub-card`, `.has-index-poster`, `.aat-index-poster`, `.aat-hub-card-title`, `.aat-hub-card-meta`, `.aat-index-winnerline`, `.aat-hub-card-action`. F: `.aat-hub-page-index-grid`, `a.aat-hub-card-link`. Yours: the catalogue form, and the decade table on the ceremonies index (the markup has no decade group: 98 rows print in one grid, so a decade head needs CSS on the row order, or edition markup behind the reader).
- [ ] Groups on the categories index: S `div.aat-hub-section > h2`, `.aat-hub-section-count`.
- [ ] Landing view: S `.aat-ledger-command`, `.aat-ledger-command-copy`, `.aat-ledger-header-actions`, `.aat-ledger-header-action`, `.aat-hub-metric-grid` (the gold-leaf band; the span tile takes two columns from 640px), `.aat-ceremony-marquee`, `.aat-filmography-grid`, `.aat-winner-circle-grid`. Yours: the room-scale numeral and the door totals.
- [ ] Audit state today: all checks pass on `/oscars/about/`. `lead-image` fails on the two indexes because the theme logo also has `fetchpriority="high"` (a request to the theme is open).

### Ceremony family (`aat-edition-ceremony.css`)

- [ ] Masthead: S `.aat-ceremony-dossier-hero`, `.has-dossier-poster`, `.aat-ceremony-dossier-lead`, `.aat-ceremony-dossier-poster-frame`, `.aat-ceremony-dossier-poster-tag`, `.aat-ceremony-dossier-copy`. F: `.aat-ceremony-dossier-poster`, `.aat-ceremony-dossier-actions`. Yours: the room-scale Canela ceremony number and the Best Picture lead poster with the WINNER flag.
- [ ] Stat row: S `.aat-ceremony-command-band`, `.aat-ceremony-command-card`, `.is-primary` (4 or 5 tiles; "Top Winner" and "Best Picture" are titles in Sectra by position).
- [ ] Navigator: S `.aat-ceremony-neighbor-nav`, `.has-no-older`, `.has-no-newer`, `.aat-ceremony-neighbor-slot`, `.aat-ceremony-neighbor-card`, `.aat-ceremony-neighbor-index`, jump chips.
- [ ] Lead story: S `.aat-ceremony-marquee`, `.aat-ceremony-marquee-copy`, `.aat-ceremony-marquee-stack`, `li.aat-hub-chip-rich`. F: `ol.aat-ceremony-leaders`, `.aat-ceremony-editorial-writeup`, `.aat-ceremony-editorial-heading`, `.aat-ceremony-editorial-body` (no rig ceremony has a write-up: it prints as plain reading copy).
- [ ] Major races: S `.aat-major-race-grid`, `.aat-major-race-card`, `.is-best-picture`, `.aat-major-race-top`, `.aat-major-race-feature`, `.is-text-only`, `.aat-major-race-actions`, `.aat-major-race-nominee-list`, `.aat-major-race-nominee-primary`, `.aat-major-race-nominee-secondary`. F: `.aat-major-race-nominees` (wrapper).
- [ ] Record rows: S `.aat-ceremony-ballot-group`, `.aat-ceremony-ballot-group-head`, `.aat-ceremony-ballot-group-count`, `.aat-ceremony-nominee-summary`, `.aat-ceremony-ballot-rows`, `.aat-ceremony-ballot-row`, `.is-winner`, `.aat-ceremony-ballot-copy`, `.aat-ballot-credit`, `.aat-ballot-detail`, `.aat-ballot-note`, `.aat-ceremony-ballot-actions`. F: `.aat-ceremony-ballot-groups`, `.aat-ceremony-ballot-status`. Yours: the categories as ruled tables from 900px.
- [ ] Best Picture grid: F `.aat-best-picture-grid`, `.aat-best-picture-card` (they carry the film card classes too).
- [ ] Winner cards: S `.aat-winner-circle-grid`, `.aat-winner-circle-card`, `.has-hero-media`, `.has-no-media`, `.aat-winner-circle-top`, `.aat-winner-circle-media`, `.is-portrait`, `.is-poster`, `.is-plaque`, `.aat-winner-circle-title`, `.aat-winner-circle-meta`, `.aat-winner-circle-actions`.
- [ ] Mode links: S `p.aat-ceremony-ledger-mode`, `.aat-view-toggle`.
- [ ] Category masthead: S `.aat-dossier-hero`, `.aat-hub-title`, `.aat-hub-subtitle`. F: `.aat-category-dossier`, `.aat-premium-category-dossier`, `.aat-generic-category-dossier`, `.aat-dossier-hero-copy`, `.aat-dossier-actions`.
- [ ] Category stat row: S `.aat-dossier-command-band`, `.aat-dossier-command-card`, `.is-latest`, `.has-hero-poster`, `.aat-category-hero-poster` (the span tile is wider and does not wrap).
- [ ] Decade navigator: S `.aat-decade-nav`, `.aat-decade-pill`, `.aat-decade-pill-label`, `.aat-decade-pill-count`.
- [ ] Category lead: S `.aat-category-latest-winner`, `.aat-hub-spotlight-card`, `.aat-hub-spotlight-media`. F: `.aat-hub-spotlight-body`.
- [ ] Category record rows: S `.aat-decade-group`, `.aat-decade-head`, `.has-era-poster`, `.aat-era-chapter-media`, `.aat-decade-heading`, `.aat-decade-ceremonies`, `.aat-category-ceremony-row`, `.aat-category-ceremony-meta`, `.aat-category-ceremony-year`, `.aat-timeline-link`, `.aat-category-history-winner`, `.aat-category-history-title`, `.aat-category-history-meta`, `.aat-category-person-strip`, `.aat-category-person-chip`, `.aat-category-history-actions`. F: `.aat-era-chapter`, `.aat-ledger-card`, `.is-premium-ledger-card`, `.aat-category-history-detail`.
- [ ] Nominee lists: S `details.aat-nominee-trail`, `.aat-nominee-trail-summary` (the marker is a plus or a minus sign), `.aat-nominee-trail-item`, `.aat-nominee-primary`, `.aat-nominee-secondary`, `.aat-nominee-trail-actions`, `.aat-nominee-trail-compact`, `.aat-nominee-trail-count`. F: `.aat-nominee-trail-list`, `.aat-nominee-detail`.
- [ ] Mode link: S `.aat-category-history-mode`.
- [ ] Audit state today: all checks pass on `/oscars/category/best-picture/`. On the ceremony pages only `lead-image` fails (the theme logo). Warning: the category hero thumbnail is `loading="lazy"` in the first viewport.

### Profile family (`aat-edition-profile.css`)

- [ ] Masthead: S `.aat-entity-hero`, `.is-no-poster`, `.is-meta-only`, `.aat-entity-poster-wrap`, `.is-person`, `.is-company`, `.is-person-fallback`, `.aat-entity-hero-copy`, `.aat-entity-title`, `.aat-entity-subtitle`, `.aat-entity-summary`, `.aat-entity-meta-line`, `.aat-entity-overview`, `.aat-entity-actions`. Yours: the one-sheet or the plate, the Sectra title, the Canela tally.
- [ ] Stat row: S `.aat-profile-command-band`, `.aat-profile-command-card`. The legacy `.aat-stats-bar.aat-entity-stats` is not shown.
- [ ] Status: S `.aat-entity-status-banner`, `.is-winner`, `.has-status-media`, `.aat-entity-status-media`, `.aat-entity-status-copy`, `.aat-entity-status-tags`, `.aat-entity-status-tag`.
- [ ] Record rows: S `.aat-timeline-card`, `.aat-timeline-meta`, `.aat-timeline-ceremony`, `.aat-timeline-year`, `.aat-timeline-body`, `.aat-history-item`, `.is-winner`, `.has-history-media`, `.aat-history-media`, `.aat-history-main`, `.aat-history-category`, `.aat-history-line`, `.aat-history-line-muted`, `.aat-history-status`. F: `.aat-timeline-list`, `.aat-history-detail`. A linked name or title in `.aat-history-line` is Sectra and 44px high.
- [ ] Nominated films: S `.aat-filmography-grid`, `.aat-filmography-card`, `p.aat-entity-mode-link`, `.aat-entity-compact-notice`.
- [ ] Review tie-in: S `.aat-lunara-review-module`, `.has-review-media`, `.aat-lunara-review-inner`, `.aat-lunara-review-content`, `.aat-lunara-review-kicker`, `.aat-lunara-review-title`, `.aat-lunara-review-actions` (a gold bar and a solid button). F: `a.aat-lunara-review-poster`. Yours: keep it the strongest block after the masthead.
- [ ] Diagram: K `section.aat-ledger-motion`, `.aat-motion-stage`, `svg.aat-motion-svg`, `ol.aat-motion-record`. S: the tokens of the motion sheet, `.aat-motion-tally`, `.aat-motion-caption` (left).
- [ ] Navigator: S `.aat-crossroads-grid`, `.aat-crossroads-card`, `.aat-crossroad-pill`. F: `section.aat-entity-crossroads`.
- [ ] Open audit item: the ring marks `a.aat-motion-link` are 18px circles in the SVG (54 on `/oscars/name/nm0002354/`). The check `tap-target` fails for them. The record list under the ring has each link at full size. A 44px mark is not possible on a ring with 54 marks.
- [ ] Open audit item: `lead-image` fails (the theme logo). Warning: the status poster of a company is `loading="lazy"` in the first viewport at 768px.

### Shortcode family (`aat-edition-table.css`, `aat-edition-ballot.css`)

- [ ] Sortable table: S `.aat-filters-disclosure`, `.aat-filters`, `.aat-filter-group`, `.aat-checkbox-group`, `.aat-filter-actions`, `.aat-btn-reset`, `.aat-table-wrapper`, `table`, `thead th`, `.sorting_asc`, `.sorting_desc`, `tr.winner-row`, `.aat-film-title`, `.aat-nominee-name`, `.aat-col-ceremony`, `.aat-col-year`, the vendor controls, `.dtr-details`, `.aat-loading`, `.aat-no-results`, `.aat-footer`, `.aat-quick-filters`, `.aat-quick-filter.active`. Yours: prove the table with the vendor files (a browser that can reach `cdn.datatables.net`, not the rig), the phone form as ruled rows, the sorted and hover states. The vendor sheet `jquery.dataTables.min.css` sets the pager colours with `!important`; do not answer with `!important`: change the border, the bar and the face, which it does not lock.
- [ ] Tracker: S `.aat-tracker-header`, `.aat-header`, `.aat-subtitle`, `.aat-tracker-season-selector`, `.aat-tracker-mini-stats`, `.aat-tracker-tabs`, `.aat-tracker-tab.active`, `.aat-tracker-panel.active`, `.aat-tracker-panel-head`, `.aat-tracker-category`, `.aat-tracker-category-title`, `.aat-tracker-pick`, `.aat-tracker-poster`, `.aat-tracker-poster-placeholder`, `.aat-ed-plate`, `.aat-ed-plate-mark`, `.aat-tracker-pick-title`, `.aat-tracker-rank`, `.aat-tracker-pick-links`, `.aat-review-chip`, `.aat-tracker-imdb`, `.aat-tracker-note`, `.aat-no-results`. Yours: the pick rows (no rig data: use the test fixture), and the block title. On a theme page the theme prints the page title as `h1` and the block prints "Awards Tracker" as `h2`: set the `h2` as a label.
- [ ] Ballot: S `.aat-ballot`, `.aat-ballot__header`, `.aat-ballot__kicker`, `.aat-ballot__selector`, `.aat-ballot__categories`, `.aat-ballot__category`, `.aat-ballot__choice`, `.aat-ballot__choice-copy` (`strong`, `em` is the WINNER flag), `.aat-ballot__choice-actions`, `.aat-ballot__button`, `.aat-ballot__button--ghost`, `.aat-ballot__footer`. Yours: the two choices "Will" and "Should" as clear 44px controls with a visible checked state, and the saved state.
- [ ] Inside a theme page your block sits in `article.ed-wrap.ed-sheet > div.ed-prose`. The shared sheet has a guard against the prose rules and makes the column wide (two temporary rules; a request to the theme is open). Start each selector with `.aat-container` or `.aat-ballot`.
- [ ] Open audit items: `names` fails on the table view when the engine cannot load, because the script prints the "Try Again" button with no `type` (a script: no change). `console` fails on the rig because the vendor files are blocked. `reading-size` warns on the tracker: its labels are 15px inside `.ed-prose` (they are labels, not reading copy).

### Explorer family (`aat-edition-explorer.css`)

Your sheet prints after the kept classic sheet `aat-ledger-explorer`
(`assets/css/ledger-explorer.css`, 36 `!important`). The 16 `--lle-*` tokens
are already set to edition values in the shared sheet, section 15
(`--lle-ground`, `--lle-ground-2`, `--lle-deep`, `--lle-gold`,
`--lle-gold-light`, `--lle-text`, `--lle-muted`, `--lle-line`,
`--lle-line-soft`, `--lle-radius`, `--lle-display`, `--lle-body`,
`--lle-label`, `--lle-ease`, `--lle-gutter`, `--lle-measure`). Change a token
in your sheet first (`.lle{--lle-…}`), then write rules.

You have leave for one `!important`, documented in your file, and only to
replace an `!important` of the kept sheet. The best use: the focus ring of the
search field. The kept sheet sets `outline: none !important` and
`box-shadow: none !important` on `.lle .lle-combobox .lle-search__input`, and
shows the focus on the frame (`.lle-combobox:focus-within`). The audit check
`focus` measures the field and fails:
`.lle .lle-combobox .lle-search__input:focus-visible{outline:2px solid var(--ed-ring) !important}`.

- [ ] Masthead: K `section.lle-hero`, `h1.lle-title`, `p.lle-dek`, `form.lle-search`, `.lle-combobox`, `.lle-search__icon`, `.lle-search__input`, `.lle-search__go`, `ul.lle-suggest`, `p.lle-try`. S: the head is left, the field and the suggestions take the edition form. Yours: the measure and the hang line (the filter bar and the results sit on another left line than the head).
- [ ] Stat row: K `p.lle-stats`, `h2.lle-context`, `p.lle-status`.
- [ ] Filters: K `div.lle-bar`, `form.lle-filters`, `.lle-filters__row`, `label.lle-field`, `.lle-field__label`, `select.lle-select`, `label.lle-toggle`, `button.lle-apply`, `.lle-chips`, `.lle-chip`, `.lle-chip__kind`, `a.lle-chip__x`, `a.lle-clear`, `p.lle-notice`. Yours: labels in Bebas, 44px controls, nothing centred.
- [ ] Record rows: K `section.lle-ceremony`, `h2.lle-ceremony__title`, `h3.lle-category`, `article.lle-row`, `.lle-media--row`, `.is-portrait`, `.is-poster`, `.is-plate`, `.lle-row__main`, `p.lle-row__lead`, `p.lle-row__sub`, `details.lle-record`. S: `.lle-row__result` is a Bebas label and "Won" is the gold flag (the star does not print); the links in a row are 44px high.
- [ ] Ranked lists: K `ol.lle-groups`, `li.lle-group`, `.lle-group__rank`, `.lle-media--group`, `.lle-group__body`, `a.lle-group__name`, `.lle-group__counts`, `a.lle-group__explore`. Yours: the rank as a Canela numeral.
- [ ] Entity panel: K `aside.lle-debrief` and its parts. It is centred in the kept sheet (`justify-items:center; text-align:center`). Yours: put it on the left line.
- [ ] Navigator: K `nav.lle-pager`, `.lle-pager__side`, `.lle-pager__at`, `footer.lle-attrib`.
- [ ] The media mark: `.lle-media__mark` holds initials, or a star when a record has no name. A star glyph is not permitted. CSS cannot read the text. The fix is markup, and markup inside `div.lle` must be the same in each design (the Explorer store). Report it; do not change it alone.
- [ ] Open audit items: `names` fails (25 picture links `a.lle-media` with no name: the picture has an empty `alt` and the same page is linked beside it). It is the classic markup, inside the stored regions. `focus` fails on the search field (see above).

## 9. Before you report

1. Screenshots at 1440px and 390px for each state in section 7:
   `NODE_PATH=$(npm root -g) node /home/user/_rig/tools/edition-shots.cjs <path> <name> --out DIR`.
   Look at them. Do three rounds of critique and fixes.
2. The audit on one URL of each route of your family:
   `NODE_PATH=$(npm root -g) node /home/user/_rig/tools/edition-audit.cjs <path>`.
   It runs 20 checks at 7 widths. The items in section 8 are known.
3. The plugin tests, as CI runs them (`.github/workflows/lint.yml`): each
   `tests/*.php`, `php -l`, `node --test --test-concurrency=2 tests/*.js`,
   `node --check`, and the CSS brace balance.
4. The classic proof: `/home/user/_rig/tools/classic-proof.sh` (and with your
   Ledger paths as arguments).
5. Read `/home/user/_rig/logs/php-error.log` after your renders.
6. Check the token names against the base sheet again. The theme lead can
   still change values and `ed-*` classes. Depend on tokens only.
