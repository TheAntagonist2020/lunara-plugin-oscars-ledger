# Lunara Oscar Ledger Plugin

Private WordPress plugin source for the Lunara Film Academy Awards Database / Oscar Ledger.

## Role

This plugin owns the server-side Oscars database, public Oscars routes, title/person/category/ceremony views, ballot/tracker utilities, and related data assets used by the Lunara site.

## Source Locations

- Local source: `G:\lunara-backups\work\academy-awards-table-optimized-ceremony-depth`
- Live plugin: `/srv/htdocs/wp-content/plugins/academy-awards-table-optimized`
- Continuity workspace: `C:\Users\silve_i21do49\OneDrive\Desktop\New folder`

## Version

Current baseline: `2.8.29`.

## Oscar Ledger Explorer (2.8.1)

`/oscars/explore/` (`includes/class-aat-explorer.php`, `templates/explorer-page.php`, `assets/css/ledger-explorer.css`, `assets/js/ledger-explorer.js`) is a server-rendered browser over the read API, called in-process through `rest_do_request()`. The hero search is an ARIA combobox over `/search`. Filters, chips, the pager and Explore links fetch the same URL with `fragment=1` and swap in the re-rendered regions, so PHP is the only renderer. URL state: `ceremony`, `decade`, `class`, `category`, `winner`, `entity`, `by`, `sort`, `pg` and `q`. Only the bare page is indexable.

## Live ledger (2.12.0)

Four public pages that run in the browser over one file with the whole record (`includes/class-aat-atlas.php`, `includes/class-aat-ledger-live.php`, `assets/css/ledger-live.css`):

| Page | What it does | Script |
| --- | --- | --- |
| `/oscars/wall/` | Every nomination as one square, by year or by race, with search, filters and spotlights | `ledger-wall.js` |
| `/oscars/connect/?from=nm…&to=nm…` | The shortest chain of films between two nominees | `ledger-connect.js` |
| `/oscars/race/?who=&measure=&family=` | The standings after every ceremony, played from the first to the last | `ledger-race.js` |
| `/oscars/play/`, `/oscars/play/{n}/` | Beat the Academy: seven races each day, or the ballot of one ceremony | `ledger-play.js` |

- `ledger-atlas.js` decodes the file and holds the search, the combobox and the pictures. `ledger-engine.js` holds the calculations and touches no page. `tests/ledger-engine-runtime.js` compares every answer with a slower, independent calculation.
- The atlas address carries a key that changes on every import and rebuild, so browsers keep the file for a year. `AAT_Atlas::invalidate()` retires it by hand.
- The theme's Oscars front page prints `AAT_Ledger_Live::wall()` and `AAT_Ledger_Live::doors()`; `AAT_Ledger_Live::enqueue_view('wall')` and `('doors')` load their files.
- The day's answers and the streak stay in the visitor's browser. No answer is sent to the site.
- Safari on an iPhone gives up a tap when a link or a picture comes into view during that tap. So nothing does that by itself: the names in The Race are links only while it rests, and a spotlight or a pair from "Surprise me" waits until the finger has left the glass (`touched()` in `ledger-atlas.js`). What arrives starts at 1% opacity, because for Safari a step up from 0 is what "comes into view" means. The browsers in CI do not do this; the iPhone check of the theme does (`tests/tools/lunara-iphone.cjs` there).

## Scenes and walls on the other Oscars pages (2.23.0)

| Page | First view | Code |
| --- | --- | --- |
| All ceremonies | One scene of each Best Picture, and a strip with a narrow cut of all of them to move through the years. A tap shows who won that night | `includes/class-aat-ceremonies-page.php`, `ledger-ceremonies.js` |
| Explorer | A wall of the 100 films or people with the most Oscars of the present filters. The list stands below it, and a touch on a picture opens a closer look | `includes/class-aat-explorer-wall.php`, `ledger-mosaic.js`, `ledger-look.js` |
| About the ledger | The wall of all scenes breaks into one piece for each nomination (WebGL), and each number of the page counts its pieces | `includes/class-aat-about-page.php`, `ledger-about.js` |
| Beat the Academy | One scene for each year, one row for each decade. The film lost Best Picture that night, so no scene tells the answer | `AAT_Ledger_Live::year_wall()` |
| Connect | Each example shows the faces of its two people | `AAT_Ledger_Live` |

- `data/scenes.php` holds the scene of each Best Picture and `data/year-scenes.php` the scene of each year of the game. Every one was chosen by eye. `tools/build-scenes.py` makes the picture files from the first list: the strip, the sheet with 14 scenes in a row and as many rows as it needs, and the newest scene in three sizes. `AAT_Scenes` reads all of them.
- A scene is a frame of the film, never the art of a poster and never a photo that somebody took on the set. In the Explorer the scene of a chosen film hangs beside its poster. Beside a chosen person hangs the scene of the film with the most Oscars. A wall with few pictures and the doors of the records show scenes, too. For all of these `AAT_Film_Stills::frame()` asks `data/film-stills.php`, the list of the film pages, and takes no row with the word `photo`. `data/film-frames.php` comes before it. It has an empty row for each other film of which TMDB has no sure frame, and another frame where these pages need one. A film without a frame shows no scene. Then its people and other films of the same Oscar night fill the wall. No picture of a new nominee comes by itself: the questions to TMDB for a still have ended (`AAT_Film_Stills::MOST_RUNS`). So give each new film a line in `data/film-stills.php`, and look at the picture in full size before you add it. A phone shows only a part of a scene at first (a fifth to a third of its width), and `data/scene-points.php` says where its main thing stands. A scene without a line there shows its middle. A scene that hangs alone can be as wide as a cinema screen, so it loses a quarter of its height. `data/scene-heights.php` says which part stays when a person or a face stands near the upper or the lower edge.
- A ceremony counts from its night on. `AAT_Atlas::last_night()` is the newest one whose Best Picture is known. Between the nominations and the night, the list of ceremonies and the game end with the last night. The about page counts the new nominations and not yet the ceremony. The Explorer and Connect show the new nominees, and the Explorer says "no Oscar yet" about a film or a person that can still win.
- On the night the new Best Picture takes the first scene as soon as the ledger knows it. Its picture comes from `data/scenes.php`. So the release that brings the winners also adds one line to each of the two lists, and `python3 tools/build-scenes.py` (it needs Pillow) gives the film its place in the strip and in the sheet. Without that line the film shows a still only when the media library has one.
- A phone shows only the start of a wide scene. So its picture hangs with the main thing in the middle of the part that is on the screen. While the reader slides the wall, the picture stands still and the poster goes away from it. Then it goes along (`position: sticky` in `ledger-mosaic.css`). Do not use a scroll timeline for this: in Safari on an iPhone it does not follow a finger in a row that slides, and the picture leaves an empty place.
- What moves by itself waits for its pictures, on a slow line for up to 20 seconds. The wall of the Explorer goes to the next decade when the pictures of that wall are there. Without a connection it stops, and the page stays. The list of ceremonies leaves a year when its scene has been there for 1.5 seconds.
- On a slow line the first look comes first. The pictures below the wall of the Explorer, below the game and below Connect wait until the wall, or the file with the whole record, is there (`is-complete`, `Atlas.first()`). A scroll brings them at once. A visitor who starts below the first look, on the way back, gets them at once too. After 12 seconds they come by themselves, also when a script fails.
- After the way back or a new load, the game and Connect stand at the place that the visitor left. `Atlas.memory(name)` notes where a part stood, and `stand()` holds it there until the page has its full size.
- `tests/ledger-info-pages-runtime.php` and `tests/explorer-page-runtime.php` check the words and numbers against the ledger, and `tests/ledger-next-night-runtime.php` checks the weeks before a night and the night itself. `tests/ledger-info-pages-browser.js` and `tests/ledger-explorer-browser.js` use the pages in Chrome and WebKit.

## Read API (2.8.0)

Public, read-only JSON at `/wp-json/lunara-ledger/v1/` over the live Oscars tables: the master awards table plus the reporting tables every import rebuilds. There are no keys and no writes. Every answer is keyed on the dataset stamp, which changes on each completed import.

| Route | What it returns |
| --- | --- |
| `/status` | plugin version, dataset stamp, nomination, win, ceremony, category and entity counts, source and licence |
| `/ceremonies`, `/categories` | the lists, with nominations and wins |
| `/nominations` | records, 25 per page (up to 50), `sort=newest` or `oldest` |
| `/facets` | disjunctive counts for class, category, decade and ceremony |
| `/groups?by=ceremony\|category\|film\|person\|company` | grouped counts, paged |
| `/search?q=` | typeahead: people, films, companies, categories and ceremony years |
| `/entities/{tt\|nm\|co id}` | one film, person or company: totals, span, categories |
| `/atlas?v={key}` | the whole ledger as one compact file; the format is documented in `includes/class-aat-atlas.php` |
| `/faces?ids=` | posters and portraits the site holds, for up to 24 IDs |

The shared filters are `ceremony`, `decade` (for example `1970`), `class`, `category` (a slug), `winner=1` and `entity` (up to four IMDb IDs, comma-separated; all of them must appear on a record). An invalid value returns 400, naming the parameter.

## The page of one ceremony (2.13.0)

`/oscars/ceremony/{n}/` (`includes/class-aat-ceremony-page.php`, `templates/ceremony-page.php`, `assets/css/ledger-ceremony.css`, `assets/js/ledger-ceremony.js`) goes through the night race by race.

- The stage shows one race at a time. The nominees stand side by side, then the winner comes forward. It plays once by itself, and stops at the first use. Arrow keys, a swipe and the row of pictures go to a race.
- Every race is a `<template>` that the server printed, so PHP is the only renderer. The script moves the pictures (transform and opacity only) and loads the pictures of the next race while the winner stands. By itself the night goes on only when they are there.
- Between the nominations and the night a race has no winner. Then its nominees stay side by side, and the page says "No winner yet".
- The full record stands below: one line for each race and for the honors, which opens in place, and the same nominations by film. `#ceremony-category-{slug}` opens a race or an honor; film and person pages link there. `?ledger=full` opens all, `?view=table` adds the sortable table.
- On the way back from another page, this page shows the race, the view and the open lines that the visitor left (`sessionStorage`). No browser keeps the page of a person who is logged in, so without this the night starts again after each visit to a film or a person.
- The rows come from `AAT_Read_API::ceremony_records()`, with the names that the Academy printed in that year. A write-in candidate, or a nomination that was taken back, is named as not official, and no count holds it. A Special Achievement Award counts as an Oscar of its film, and not as a nomination.
- `tests/ledger-ceremony-runtime.php` checks all ceremonies against the ledger, and `tests/ledger-ceremony-browser.js` checks the stage in Chrome and WebKit.

## The pages of the races (2.24.0)

`/oscars/category/{slug}/` (`includes/class-aat-category-page.php`, `templates/hub-page.php`, `assets/css/ledger-category.css`, `assets/js/ledger-category.js`) goes through one race year by year.

- The stage shows one year at a time: a scene of the film that won, the winner, and the other nominees. A row with a picture of every winner leads to each year. The page plays 7 years by itself, and stops at the first use.
- Below it a wall shows the scene of every winner, one block for each decade. "All nominees" opens the full record of a decade in place. `?history=full` opens all of them, `?view=table` adds the sortable table.
- A year has one renderer, `AAT_Category_Page::year()`. It stands in the record of its decade, and the script puts a copy of it on the stage.
- The rows come from `AAT_Read_API::category_records()`. A page counts official nominations only.
- A scene is a frame of the film, never its poster and never a photo from the set. `data/film-scenes.php` has the frame for one race of a film, or for one person in it. For every other race the frame of the film counts (`data/film-stills.php`). `data/film-frames.php` has an empty line for a film without one. `data/film-photos.php` names the stills that are no frames, and so does the word `photo` in `data/film-stills.php`: no race shows them. Look at a picture in full size before you add it. TMDB can hold a scene of another film with the same title, or a copy without its colors. A black and white scene of a film in color is a sign of both.
- An award that names no film shows a film that the person made before it. `data/award-scenes.php` has the ones that somebody chose. The page names the film of such a scene.
- A year without a frame shows a whole poster on its own colors: the poster of the film beside the face of the winner, or in the other races the picture of the winner itself (`is-bare`). On the wall the same picture stands as a whole too, never cut to the shape of a scene.
- `data/still-colors.php` holds the light and the colors of each scene, 58 letters for each. The page draws them in place of a scene that is still on its way, like a camera that is out of focus. After a new scene run `python3 tests/tools/still-colors/mix.py` (it needs pillow and numpy). With `--stills https://lunarafilm.com/wp-json/lunara-ledger/v1/stills` it adds the stills that the site took for all other films, for the pages of films and people. A scene without colors comes out of the dark.
- `data/scene-places.php` holds the main point of a scene, in percent from the left. A stage that is narrower than the scene stands there. `cut.py` (below) writes it with `--races` and a folder with the saved pages of the races, and `tests/tools/race-strips/places.txt` holds the places that somebody chose by eye.

`/oscars/categories/` (`includes/class-aat-races-page.php`, `templates/hub-page.php`, `assets/css/ledger-races.css`, `assets/js/ledger-races.js`) shows each race as a strip of film, with one cut from a scene of every winner.

- The strips are files (`assets/races/`, listed in `data/race-strips.php`). A winner that came later, or whose still changed, gets a small picture of its own over its place, so a strip never shows a wrong scene.
- `python3 tests/tools/race-strips/cut.py https://lunarafilm.com/oscars/categories/ --sheet new.jpg` cuts the strips again (it needs pillow, numpy and mediapipe). Run it after new Oscars, or when many stills changed. It reads the winners and their pictures from the live page. So the new stills go live first, with small pictures over the strips, and the new strips come with the next release. Look at the sheets before you commit. `tests/tools/race-strips/middles.txt` holds the cuts that somebody chose by eye.

`tests/ledger-category-runtime.php` and `tests/ledger-races-runtime.php` check every race against the ledger. `tests/ledger-category-browser.js` and `tests/ledger-races-browser.js` check the pages in Chrome and WebKit.

## The nominees of a new year (2.27.0)

The editor pastes the list that the Academy gives to the press, one time, on the Oscar Desk of the Theme. `AAT_Nominee_List` reads it, `AAT_Nominees` finds the films and the people at TMDB, and one button publishes them.

- A name is sure only with a second sign: the person stands in the credits of the film, or the film in the work of the person. `data/nominee-films.tsv` has the IMDb numbers of 108 likely films of 2027. For any other name the editor chooses. A person without a number stands in the ledger as words, with `?` as the number.
- To publish, the rows join the bundled `data/oscars.csv` in a copy (`AAT_Nominees::source()`), and the import that builds a second table and changes the two in one step reads that copy. So **Import Bundled oscars.csv** keeps the nominees too. As soon as a release brings them in `data/oscars.csv` itself, the copy rests.
- The answers stand at `/wp-json/lunara-ledger/v1/nominees` (`read`, `look`, `fix`, `drop`, `publish`, `withdraw`), for an administrator only. After `publish` and `withdraw` the import must run. `AAT_Nominees::live()` gives the published list to the ballot of the Theme.
- `tests/nominee-list-runtime.php` makes the press list of 2 real years from the ledger and reads it again. `tests/nominees-runtime.php` goes the whole way with a stand-in for TMDB, and `tests/wordpress/nominees.php` runs the import, and the way back, in a real WordPress.

## The page of one film, person or company (2.25.0)

`/oscars/title/{tt}/`, `/oscars/name/{nm}/` and `/oscars/company/{co}/` (`includes/class-aat-entity-page.php`, `templates/entity-page.php`, `assets/css/ledger-entity.css`, `assets/js/ledger-entity.js`) show one large scene, and below it a strip with one slice for each nomination.

- A won nomination stands on the strip in color, a lost one in grey. A tap, the arrow keys, a finger along the strip or a finger over the scene goes to another one. By itself the page turns to the next one every 5 seconds, and stops at the first use. It never does so when the visitor asks for less motion.
- A film opens with Best Picture, a person or a company with the first win. A person gets the scene of each film. A film with many stills gets a scene for each race: `data/film-scenes.php` holds the choice, made by eye (the key is the race, or the race and the person where a race has 2 nominees of one film). A film with 1 still keeps it, the camera goes to another part of it, and the slices show the people.
- The race page and the page of the film can show different scenes for one race. The race page has the best one. On the page of the film that scene can already stand for another race, so `directing own-page` holds a second one for this page alone. A race without a scene of its own takes the scene of the page that stands farthest away on the strip (`spread()`), so the picture changes with nearly every nomination. Best Picture and the races for acting keep the frame of the film.
- A slice of the strip and a card of a race show a third of a wide scene. `data/scene-points.php` says where the main thing of each scene stands, and `AAT_Film_Stills::card()` puts it into the middle of the card. So a new scene needs a line there when its face or its thing is not in the middle.
- On its side a phone (from 600px wide, up to 460px high) has the wide stage of a computer: the words stand on the left part of the scene. A low stage cuts the height of a scene, so it hangs at 20 % (`object-position`): there it cuts the fewest faces. The line stands in `ledger-entity.css`, in `ledger-entity.js` and in `sizes()`.
- Between the nominations and the night nobody has won or lost. So these nominations and their rivals keep their colors, the page opens with one of them, and it says that the winner is not known yet (`open` in `nomination()`). No setting turns this on: a race without a winner is open.
- The server prints every nomination, with the race it stood in. Without the script all of them stand on the page, and the strip leads to them. `#oscar-{race}` (a person or a company: `#oscar-{film}`) opens one.
- Below the stage: the other people of the film, "Face to face" (2 people who met in more than one race), the people of the same films, a fact or an Oscar pick that names this page, the reviews of Lunara Film, and a chain of nominations to somebody far away (`/oscars/connect/`). A part without content is not there.
- A fact belongs to a page only when its text names the film or the person as whole words. A title of 1 word, or one that 2 films share, needs its year behind it. An Oscar pick belongs to the film of its field and its ceremony. Until 2.25.0 a search for the letters put facts on 78 pages of films they do not name.
- A picture is a real one of this film or person, or there is none: the words stand alone then. A film without a still shows its own poster, whole and upright. When the film of a nomination has no picture at all, the scene of the film before it goes away.
- A text of the Academy with up to 200 letters stands beside the scene. Of a longer citation only the start stands there, and "Read the full citation" opens all of it. No words stand on a nomination two times.
- An address that the ledger does not hold is a real 404, and it leads on with pictures: 12 scenes of the last Best Picture winners, or for a person the 12 last winners of the acting races. The page of an unknown ceremony shows the last 12 nights in the same way, with posters.
- A name is never divided, because the engine of Safari would write "Alexan-der". The column of a nominee gets as wide as the longest word of the name.
- The scene, the strip and the race load first. Until a scene has arrived, the picture of its slice or its colors out of focus (`data/still-colors.php`) stand there, so the scene of another film never stands under the words. A picture that did not arrive has no frame, and is asked for again when its nomination comes back, when the phone is online again, or when the visitor comes back to the page. On the way back Safari shows the page as it was, but drops each picture that was still on its way, and tells nobody: `pageshow` with `persisted` asks for them again. By itself the page only goes on to a scene that is here. The pictures below the race wait until the first look is complete and the visitor comes near (`.llv-later`, `Atlas.later()`). The next nomination loads its scene, its faces and its race before it comes.
- `AAT_Read_API::entity_records()` and `race_records()` give the rows. The posters and faces of all of them come in one step (`AAT_Record_Page::prime()`). `tests/ledger-entity-runtime.php` compares the pages with the ledger (every 40th page; `4 0` to `4 3` draw all 13,760 in 4 parts), and `tests/ledger-entity-browser.js` checks the stage in Chrome and WebKit.

## Current Public Surface

- Stylesheets (2.8.29): `assets/css/ledger-base.css` holds the shared rules of the older pages: the sortable ledger, the Awards Trackers and embedded tables, which add `ledger-table.css` (`route_stylesheets()` in `academy-awards-table.php`). A rule lives outside the base sheet only when every selector carries a class that its own template prints and no other template prints; `tests/stylesheet-split-runtime.php` measures that. Every page of the ledger itself (a ceremony, a race, a film, a person, a company, the 2 lists, the about page) loads `ledger-live.css` and a sheet of its own instead, and the older sheets only with a sortable table.
- A credit without an IMDb number in the source stays without a person page. Only `PROVEN_CREDITS` in `academy-awards-table.php` can add a number, with the proof beside it. A category page links such a name only to a person who has an award of the same kind. Until 2.14.2 a rebuild took the number of a portrait with the same name (`PERSON_PROFILE` titles), and that joined different people.
- Person profile route queries now hydrate joined nominee-projection rows with fully qualified source columns, so recovered person links render real profile pages instead of falling through to 404.
- The private `wp aat profile-images person-credit-audit` command generates a read-only unresolved person credit reconciliation queue, with optional private CSV output, before any source-row correction or portrait adoption work.
- `Academy Awards > Person Portrait Queue` includes a private person-credit review lane for unresolved audit rows, storing one-row states, proposed IMDb person IDs, and notes as deferred correction metadata without mutating Oscar rows or media.
- The private `wp aat profile-images person-credit-stage` command validates Dalton-reviewed Batch CSVs, dry-runs by default, and writes only `wp_aat_person_credit_reviews` annotations when rerun with `--commit`.
- Reviewed single-credit person rows can now be corrected one at a time from the private Person Portrait Queue after an exact IMDb ID confirmation, updating only that award row's `nominee_ids` and rebuilding Oscars reporting tables.
- Multi-credit person rows now have a private full-row resolver inside the Person Portrait Queue, storing ordered source-row review proposals in `wp_aat_person_credit_row_reviews` and applying only after label/count validation plus exact source-row confirmation.
- The company/studio credit resolver now starts with a private `wp_aat_company_credit_row_reviews` storage contract, read-only `wp aat profile-images company-credit-audit` classifier, `Company / Studio Credits` admin review lane, and preview-only validation gate for Sound Mixing company, department, mixed, source-gap, and slot-pairing rows before any source mutation.
- Company/studio preview validation re-fetches the source row, checks stale category/labels, rejects non-`co...` or non-route-backed company IDs, enforces visible-label/proposed-ID slot parity, requires typed source-row confirmation, and still leaves source `nominee_ids` unchanged.
- A dry-run nominee portrait batch audit can use Dalton's nominee CSV roster to review all person image states safely before any import or Media Library mutation.
- `Academy Awards > Person Portrait Queue` imports one verified TMDb person profile image at a time, marks the attachment with plugin-owned person portrait metadata, and keeps title/backdrop art barred from person portraits.
- A private WP-CLI manual batch importer can dry-run and import Dalton-supplied `oscars-profile-images` JPEGs against `tmdb_profile_results.csv` and `profiles_missing.csv`, marking approved portraits as `manual-batch-upload`.
- The private profile-image coverage audit compares `tmdb_profile_results.csv` `Status=OK` IDs against live `people`, `wp_aat_entities`, and imported attachment metadata so route-backed, approved-source/no-people-row, and imported-media/no-route buckets are visible before scaling.
- The private existing media reconciliation audit scans the current `PEOPLE` Media Library folder before new imports, reporting already route-backed portraits, reusable `nm...` filename matches, likely name matches, duplicates, and manual-review rows without mutating attachments.
- `Academy Awards > Person Portrait Queue` includes an Existing PEOPLE adoption lane that lets admins adopt one reusable `nm...` filename portrait at a time as `existing-media-adoption` without fetching, importing, renaming, or moving media.
- Existing PEOPLE ready adoption now requires typed `nm...` confirmation before the admin POST can write portrait metadata, matching the duplicate resolver's defensive rhythm.
- Existing PEOPLE non-duplicate candidates now require a private hold review saved as `Approved To Adopt` before the exact typed IMDb confirmation can unlock adoption.
- Existing PEOPLE hold review now has private state filters for initial review, source-needed rows, and wrong-label rows so suspect portraits can be triaged without bulk adoption.
- The Existing PEOPLE lane now includes a duplicate-review view with competing attachment thumbnails for duplicate `nm...` filename matches, plus a one-by-one typed-confirmation resolver for choosing the correct attachment without enabling bulk duplicate adoption.
- The Existing PEOPLE lane now includes a grouped duplicate-review view so duplicate candidates can be judged one person at a time while keeping typed-confirmation resolver writes per attachment.
- The Existing PEOPLE lane includes a read-only Manual review lane for `needs_manual_review` rows so unresolved PEOPLE images can be inspected without rendering adoption or duplicate resolver actions.
- `Academy Awards > Ceremony Write-Ups` privately previews Dalton-authored DOCX ceremony guides, stages 98 draft rows, reviews one ceremony at a time, and renders only approved write-ups, below the record of that ceremony.
- Ceremony Write-Ups includes private status filters, text search across staged copy/notes, and status counts so the 98-row editorial queue can be reviewed efficiently.
- Approved ceremony write-up fields are normalized to valid UTF-8 before public escaping so WordPress DB charset conversions cannot blank smart punctuation in public modules.
- Oscars related-review cards collapse label-only visual fallbacks into intentional text-led cards instead of public empty media chambers.
- Oscars related-review lanes now obey Theme Studio count and visual-treatment controls, including profile image focus support from the active theme.
- Oscars reporting tables now declare route-oriented composite indexes for category, ceremony, winner, and entity lookups.
- The private source validator distinguishes the raw SQL/workbook dimension delta from the header-adjusted data-row delta, reports ID-shape and duplicate-key checks, previews mojibake repair, and documents the safe external-SQL-to-`wp_aat_*` mapping path.
- Public Oscars hub summary reads now use projection-aware helpers before falling back to the legacy awards table.

## Verification

- Run PHP lint on `academy-awards-table.php` and template/include PHP files after edits.
- Run `php tests\source-data-validation-contract.php` when validating the repaired workbook and normalized SQL candidates.
- Run `php tests\sql-performance-contract.php` after schema/index changes.
- Run `php tests\public-query-path-contract.php` after public hub/category/ceremony query-path changes.
- Confirm representative Oscars routes return `200`.
- Confirm `/oscars/category/best-picture/` and `?history=full` preserve expected Ledger data and links.
- Confirm `/oscars/ceremony/{N}/` shows the stage and the full record, and `?ledger=full` opens every race.
- Confirm public ceremony HTML never exposes write-up source notes, source hashes, statuses, source paths, or reviewer user IDs.
- Flush WordPress cache after deploys and capture visual evidence only under the Desktop `10_VISUAL_EVIDENCE` folder.
