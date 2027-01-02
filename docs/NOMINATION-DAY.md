# The day of the nominations

The nominees of the 99th Academy Awards come on January 21, 2027. This page has the steps of that day.
The same steps are right for each later year: change the number of the ceremony and the year.

## Before the day (done in 2.26.0)

- `data/posters-by-eye.php` has an English poster for 38 likely films.
- `data/film-stills.php` has a scene for 33 likely films. Somebody chose each one by eye.
- `data/picture-choices.txt` has a line for 75 more likely films. The site asks TMDB for their stills as soon as 2.26.0 is live.
- The list of all 125 likely films: the shortlists of the Academy of December 15, 2026, and the ballot of the Theme (`inc/ballot-2027.php`).

None of these films is in the ledger before the day. A row for a film that gets no nomination does no harm.

## On the day, without a release (from 2.27.0 on, with the Oscar Desk of the Theme)

An administrator does this in the WordPress admin: **Oscar Picks**, **Oscar Desk**, **Nominees**.

1. Take the list from the Academy, not from a newspaper: the press list at `press.oscars.org`, with its headings.
2. Paste the complete list, and press **Read the list**. The screen shows each race with its number of nominees, and names a race that is not full.
3. Answer the names that are open: a film that TMDB does not find, and a person with more than one answer. Look at the IMDb page when you are not sure.
   A person whom TMDB does not know can stay as words. Nobody has to add a number.
4. Press **Publish the nominees** after the yes of the editor, and keep the page open until it says "The nominees are live".
   This runs the import of the plugin. The ledger, the ballot of the readers, the picks and Oscar night then have the same names.
5. Open **My picks**. It says which picks are not nominated.
6. Read the page of the 99th ceremony, one new film and one new person.

A correction goes the same way: change the answer on the screen, and publish again.
The way back: `POST /wp-json/lunara-ledger/v1/nominees/withdraw`, and then **Import Bundled oscars.csv** on the page of the Oscars ledger.

Without the Oscar Desk the old way is still right: the rows in `data/oscars.csv` (see below), the names in `inc/ballot-2027.php` of the Theme
(`nominees` to `true`, `letter` to `'b'`), a release of both, and **Import Bundled oscars.csv**.

## What comes by itself after step 4

- The import starts `AAT_Picture_Import` again. All posters and portraits that TMDB or OMDb has come in about 15 to 20 minutes.
  The pages are drawn again after that.
- A nominee without a picture is asked for again each day until the night. Nobody has to start that.
- A film without a scene that somebody chose shows its poster. A still that nobody saw never stands there as a scene.
- Until a picture comes, the name stands there in words. There is no empty field and there are no initials.

## A release, one or two days later

First the lines for the new films, because TMDB gives their stills to the site and not to us:

1. Add a line to the end of `data/picture-choices.txt` for each film that has no line yet and no scene in `data/film-stills.php`.
   Raise `MOST_RUNS` in `includes/class-aat-picture-choices.php` by 10. Without that the site does not ask.
2. Put the nominees into the data of the plugin, so that they no longer live only on the site: the rows at the end of `data/oscars.csv`
   (ceremony `99`, year `2026`, no winner, in the form of ceremony 98), each new film in `data/ledger/titles.tsv`, and each new person and
   company in `data/ledger/entities.tsv` (`reference_name` as it stands at IMDb). As soon as the file has the nominees of a ceremony, the
   import reads the file alone, and the list from the screen rests.
3. Run the tests, put the release live after the yes of the editor, and press **Import Bundled oscars.csv**.

Then the scenes:

1. Read `before_the_night` at `/wp-json/lunara-ledger/v1/pictures`:
   - `picture`: nominees without a picture. Search for an official one and put it into the media library.
   - `frame`: films without a scene that somebody chose by eye.
2. Read the stills of these films at `/wp-json/lunara-ledger/v1/pictures?part=N` (`parts` says how many parts there are; new lines are in the last ones).
3. Choose the boldest real frame of each film by eye. No poster art, no photo from the set, no end of a film. Add a row to `data/film-stills.php`.
   A film without a good frame gets an empty row: then it shows its poster, and it leaves the list.
4. A review of the same film shows this scene at its top when the editor gave it no picture. So look at the review too.
5. Look at each new poster. It must be the English one. A row in `data/posters-by-eye.php` brings another one.
6. Run `python3 tests/tools/still-colors/mix.py`, so that the new scenes have their colors before they are there.
   When the main thing of a scene does not stand in the middle, add its place to `data/scene-points.php`. A phone shows that part first.

## After the night

The winners go into `data/oscars.csv`, and **Import Bundled oscars.csv** again. The new Best Picture needs a scene in `data/scenes.php`, and another
nominee needs one in `data/year-scenes.php`. Then run `python3 tools/build-scenes.py`. `tests/ledger-info-pages-runtime.php` says so when a line is missing.
