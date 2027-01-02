# The day of the nominations

The nominees of the 99th Academy Awards come on January 21, 2027. This page has the steps of that day.
The same steps are right for each later year: change the number of the ceremony and the year.

## Before the day (done in 2.26.0 and 2.26.1)

- `data/posters-by-eye.php` has an English poster for 38 likely films.
- `data/film-stills.php` has a scene for 89 likely films. Somebody chose each one by eye.
  TMDB has no sure and fitting frame of 11 more films, so they show their poster: Rehearsals for a Revolution, Being Heumann, Ben'Imana, Birds of War, By Any Means, Elsinore,
  14th, Gregg Allman, Linda Perry, Once upon a Time in the Middle East, Steal This Story, Please!
- `data/picture-choices.txt` has a line for 75 more likely films. The site has the answers of TMDB since January 2, 2027: parts 63 and 64.
- The list of all 125 likely films: the shortlists of the Academy of December 15, 2026, and the ballot of the Theme (`inc/ballot-2027.php`).

None of these films is in the ledger before the day. A row for a film that gets no nomination does no harm.

## Release 1, on the day

1. Take the list from the Academy, not from a newspaper.
2. Add the nominees to the end of `data/oscars.csv`: ceremony `99`, year `2026`, no winner. Copy the form of the rows of ceremony 98.
   Names and IMDb numbers stand in the same order, with `|` between them. Each person has a number. The country stands for an international film, as in 98.
3. Add each new film to `data/ledger/titles.tsv`, and each new person and company to `data/ledger/entities.tsv`. Use `reference_name` as it stands at IMDb.
4. Add a line to the end of `data/picture-choices.txt` for each film that has no line yet and no scene in `data/film-stills.php`.
   Raise `MOST_RUNS` in `includes/class-aat-picture-choices.php` by 10. Without that the site does not ask.
5. Put the nominees into the ballot of the Theme: `inc/ballot-2027.php`, `nominees` to `true` and `letter` to `'b'`. This is a release of its own.
6. Run the tests, and put the release live after the yes of the editor.
7. In the WordPress admin, open the page of the Oscars ledger and press **Import Bundled oscars.csv**. A release alone does not put the rows into the tables.

## What comes by itself after step 7

- The import starts `AAT_Picture_Import` again. All posters and portraits that TMDB or OMDb has come in about 15 to 20 minutes.
  The pages are drawn again after that.
- A nominee without a picture is asked for again each day until the night. Nobody has to start that.
- A film without a scene that somebody chose shows its poster. A still that nobody saw never stands there as a scene.
- Until a picture comes, the name stands there in words. There is no empty field and there are no initials.

## Release 2, one or two days later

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
