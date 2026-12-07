<?php
/**
 * 2.8.30: the entity graph builder stores its fields as plain post meta.
 *
 * Run: php tests/entity-graph-native-meta-runtime.php
 *
 * The real builder runs whole builds (movies, people, ledger entries, verify)
 * against an in-memory WordPress: a post table, a post meta table and the
 * Oscars tables the builder reads. A field plugin's functions are defined as
 * tripwires. Each one counts its calls and hands back a wrong value, so a
 * build that used one would be counted and would also store the wrong data.
 *
 * Measured:
 *   - every field is one meta row under its name, plus its key under "_name";
 *   - a relationship list is stored as string IDs, the shape the theme's person page query can find;
 *   - a list an older build stored as strings or as integers is read as data, kept in order and left as strings;
 *   - a person is never listed twice, and a craft credit joins no list;
 *   - a second build creates no post and rebuilds the lists from the record;
 *   - no field-plugin function is called and no field-plugin hook is added.
 */

define('ABSPATH', __DIR__ . '/');
define('ARRAY_A', 'ARRAY_A');
define('HOUR_IN_SECONDS', 3600);

$GLOBALS['eg'] = array(
    'posts' => array(),
    'meta' => array(),
    'options' => array(),
    'transients' => array(),
    'hooks' => array(),
    'field_plugin_calls' => array(),
    'next_id' => 100,
);

$checks = 0;
function eg_assert($ok, $message) {
    global $checks;
    ++$checks;
    if (!$ok) {
        fwrite(STDERR, "Entity graph native meta: $message\n");
        exit(1);
    }
}

// ---- Field-plugin tripwires ---------------------------------------------------------------------------------
function eg_tripwire($name) {
    $GLOBALS['eg']['field_plugin_calls'][] = $name;
}
function get_field() { eg_tripwire(__FUNCTION__); return array(999999); }
function get_field_object() { eg_tripwire(__FUNCTION__); return array('value' => array(999999)); }
function update_field() { eg_tripwire(__FUNCTION__); return true; }
function update_sub_field() { eg_tripwire(__FUNCTION__); return true; }
function delete_field() { eg_tripwire(__FUNCTION__); return true; }
function have_rows() { eg_tripwire(__FUNCTION__); return false; }
function get_sub_field() { eg_tripwire(__FUNCTION__); return 999999; }
function the_row() { eg_tripwire(__FUNCTION__); return array(); }
function acf_get_field() { eg_tripwire(__FUNCTION__); return array(); }
function acf_update_value() { eg_tripwire(__FUNCTION__); return true; }
function acf_add_local_field_group() { eg_tripwire(__FUNCTION__); return true; }

// ---- WordPress, in memory ------------------------------------------------------------------------------------
function add_action($hook) { $GLOBALS['eg']['hooks'][] = (string) $hook; }
function add_filter($hook) { $GLOBALS['eg']['hooks'][] = (string) $hook; }
function apply_filters($hook, $value) { return $value; }
function get_option($key, $default = false) { return array_key_exists($key, $GLOBALS['eg']['options']) ? $GLOBALS['eg']['options'][$key] : $default; }
function update_option($key, $value, $autoload = null) { $GLOBALS['eg']['options'][$key] = $value; return true; }
function get_transient($key) { return isset($GLOBALS['eg']['transients'][$key]) ? $GLOBALS['eg']['transients'][$key] : false; }
function set_transient($key, $value, $ttl = 0) { $GLOBALS['eg']['transients'][$key] = $value; return true; }
function delete_transient($key) { unset($GLOBALS['eg']['transients'][$key]); return true; }
function wp_next_scheduled($hook) { return false; }
function wp_schedule_single_event($time, $hook) { return true; }
function wp_schedule_event($time, $recurrence, $hook) { return true; }
function post_type_exists($type) { return in_array($type, array('movie', 'person', 'ledger_entry'), true); }
function taxonomy_exists($taxonomy) { return false; }
function is_wp_error($thing) { return false; }
function wp_list_pluck($list, $field) { return array_column($list, $field); }
function wp_strip_all_tags($text) { return trim(strip_tags((string) $text)); }
function has_post_thumbnail($post_id) { return false; }
function set_post_thumbnail($post_id, $attachment_id) { return true; }
function get_post_field($field, $post_id) { return isset($GLOBALS['eg']['posts'][$post_id][$field]) ? $GLOBALS['eg']['posts'][$post_id][$field] : ''; }
function wp_insert_post($post, $wp_error = false) {
    $id = $GLOBALS['eg']['next_id']++;
    $GLOBALS['eg']['posts'][$id] = $post;
    return $id;
}
function wp_update_post($post) {
    $id = (int) $post['ID'];
    unset($post['ID']);
    $GLOBALS['eg']['posts'][$id] = array_merge($GLOBALS['eg']['posts'][$id], $post);
    return $id;
}
// The database hands a scalar back as a string and a list back with its own member types.
function update_post_meta($post_id, $key, $value) {
    $GLOBALS['eg']['meta'][(int) $post_id][$key] = is_array($value) ? unserialize(serialize($value)) : (string) $value;
    return true;
}
function get_post_meta($post_id, $key = '', $single = false) {
    return isset($GLOBALS['eg']['meta'][(int) $post_id][$key]) ? $GLOBALS['eg']['meta'][(int) $post_id][$key] : '';
}

// ---- The Oscars tables the builder reads ------------------------------------------------------------------
$GLOBALS['eg_tables'] = array(
    'entities' => array(
        array('entity_id' => 'tt0000001', 'entity_type' => 'title', 'label' => 'Hamnet'),
        array('entity_id' => 'tt0000002', 'entity_type' => 'title', 'label' => 'The Second Film'),
        array('entity_id' => 'nm0000001', 'entity_type' => 'name', 'label' => 'Director One'),
        array('entity_id' => 'nm0000002', 'entity_type' => 'name', 'label' => 'Actor Two'),
        array('entity_id' => 'nm0000003', 'entity_type' => 'name', 'label' => 'Designer Three'),
        array('entity_id' => 'nm0000004', 'entity_type' => 'name', 'label' => 'Actress Four'),
    ),
    'categories' => array(
        array('category_slug' => 'directing', 'canonical_category' => 'DIRECTING', 'display_category' => 'Directing', 'award_class' => 'Directing'),
        array('category_slug' => 'actor-leading', 'canonical_category' => 'ACTOR IN A LEADING ROLE', 'display_category' => 'Actor in a Leading Role', 'award_class' => 'Acting'),
        array('category_slug' => 'actor-supporting', 'canonical_category' => 'ACTOR IN A SUPPORTING ROLE', 'display_category' => 'Actor in a Supporting Role', 'award_class' => 'Acting'),
        array('category_slug' => 'actress-supporting', 'canonical_category' => 'ACTRESS IN A SUPPORTING ROLE', 'display_category' => 'Actress in a Supporting Role', 'award_class' => 'Acting'),
        array('category_slug' => 'art-direction', 'canonical_category' => 'ART DIRECTION', 'display_category' => 'Art Direction', 'award_class' => 'Production Design'),
        array('category_slug' => 'best-picture', 'canonical_category' => 'BEST PICTURE', 'display_category' => 'Best Picture', 'award_class' => 'Title'),
    ),
    'ceremonies' => array(
        array('ceremony' => 98, 'year_label' => '2025', 'ceremony_label' => '98th', 'sort_year' => 2025),
    ),
    'award_facts' => array(
        array('id' => 1, 'source_award_id' => '9001', 'ceremony' => 98, 'year_label' => '2025', 'category_slug' => 'directing', 'winner' => 1, 'film_entity_id' => 'tt0000001', 'primary_entity_id' => 'nm0000001', 'primary_label' => 'Director One'),
        array('id' => 2, 'source_award_id' => '9002', 'ceremony' => 98, 'year_label' => '2025', 'category_slug' => 'actor-leading', 'winner' => 0, 'film_entity_id' => 'tt0000001', 'primary_entity_id' => 'nm0000002', 'primary_label' => 'Actor Two'),
        array('id' => 3, 'source_award_id' => '9003', 'ceremony' => 98, 'year_label' => '2025', 'category_slug' => 'art-direction', 'winner' => 1, 'film_entity_id' => 'tt0000001', 'primary_entity_id' => 'nm0000003', 'primary_label' => 'Designer Three'),
        array('id' => 4, 'source_award_id' => '9004', 'ceremony' => 98, 'year_label' => '2025', 'category_slug' => 'actress-supporting', 'winner' => 1, 'film_entity_id' => 'tt0000001', 'primary_entity_id' => 'nm0000004', 'primary_label' => 'Actress Four'),
        array('id' => 5, 'source_award_id' => '9005', 'ceremony' => 98, 'year_label' => '2025', 'category_slug' => 'best-picture', 'winner' => 0, 'film_entity_id' => 'tt0000002', 'primary_entity_id' => 'tt0000002', 'primary_label' => 'The Second Film'),
        // The same actor again for the same film: the cast list must not repeat him.
        array('id' => 6, 'source_award_id' => '9006', 'ceremony' => 98, 'year_label' => '2025', 'category_slug' => 'actor-supporting', 'winner' => 0, 'film_entity_id' => 'tt0000001', 'primary_entity_id' => 'nm0000002', 'primary_label' => 'Actor Two'),
    ),
);

/** Answers exactly the queries the builder sends. An unknown query throws, which the build reports as last_error. */
class Entity_Graph_WPDB {
    public $prefix = 'wp_';
    public $posts = 'wp_posts';
    public $postmeta = 'wp_postmeta';
    public $relationship_purges = 0;

    public function prepare($sql, ...$args) {
        if (count($args) === 1 && is_array($args[0])) {
            $args = $args[0];
        }
        return preg_replace_callback('/%[sd]/', static function ($match) use (&$args) {
            $value = array_shift($args);
            return $match[0] === '%d' ? (string) (int) $value : "'" . addslashes((string) $value) . "'";
        }, $sql);
    }

    private static function in_list($sql) {
        if (!preg_match('/IN \(([^)]*)\)/', $sql, $match)) {
            return array();
        }
        preg_match_all("/'([^']*)'/", $match[1], $values);
        return $values[1];
    }

    private static function posts_with_meta($key, $type = '') {
        $found = array();
        foreach ($GLOBALS['eg']['posts'] as $id => $post) {
            if (isset($GLOBALS['eg']['meta'][$id][$key]) && ($type === '' || $post['post_type'] === $type)) {
                $found[$id] = $GLOBALS['eg']['meta'][$id][$key];
            }
        }
        return $found;
    }

    public function get_results($sql, $output = null) {
        $tables = $GLOBALS['eg_tables'];
        if (strpos($sql, 'pm.meta_value AS k') !== false && preg_match("/pm\.meta_key = '([^']+)'/", $sql, $match)) {
            $wanted = self::in_list($sql);
            $rows = array();
            foreach (self::posts_with_meta($match[1]) as $id => $value) {
                if (in_array((string) $value, $wanted, true)) {
                    $rows[] = array('k' => (string) $value, 'post_id' => (string) $id);
                }
            }
            return $rows;
        }
        if (strpos($sql, 'MIN(c.sort_year)') !== false) {
            $rows = array();
            foreach (self::in_list($sql) as $film) {
                foreach ($tables['award_facts'] as $fact) {
                    if ($fact['film_entity_id'] === $film) {
                        $rows[$film] = array('k' => $film, 'y' => '2025');
                    }
                }
            }
            return array_values($rows);
        }
        if (strpos($sql, 'wp_aat_posters') !== false) {
            return array();
        }
        if (preg_match("/FROM wp_aat_entities e\s+WHERE e\.entity_type = '(\w+)' AND e\.entity_id > '([^']*)'/", $sql, $match)) {
            $rows = array();
            foreach ($tables['entities'] as $entity) {
                if ($entity['entity_type'] === $match[1] && strcmp($entity['entity_id'], $match[2]) > 0) {
                    $rows[] = array('entity_id' => $entity['entity_id'], 'label' => $entity['label']);
                }
            }
            return $rows;
        }
        if (preg_match('/FROM wp_aat_award_facts f WHERE f\.id > (\d+)/', $sql, $match)) {
            $rows = array();
            foreach ($tables['award_facts'] as $fact) {
                if ($fact['id'] > (int) $match[1]) {
                    $rows[] = array_map('strval', $fact);
                }
            }
            return $rows;
        }
        if (strpos($sql, 'FROM wp_aat_categories') !== false) {
            return $tables['categories'];
        }
        if (strpos($sql, 'FROM wp_aat_ceremonies') !== false) {
            return $tables['ceremonies'];
        }
        throw new RuntimeException('The fixture does not know this query: ' . preg_replace('/\s+/', ' ', $sql));
    }

    public function get_var($sql) {
        $tables = $GLOBALS['eg_tables'];
        if (preg_match("/COUNT\(\*\) FROM wp_aat_entities WHERE entity_type = '(\w+)'/", $sql, $match)) {
            return count(array_filter($tables['entities'], static function ($entity) use ($match) { return $entity['entity_type'] === $match[1]; }));
        }
        if (strpos($sql, 'COUNT(*) FROM wp_aat_award_facts') !== false) {
            return count($tables['award_facts']);
        }
        if (strpos($sql, 'COUNT(DISTINCT p.ID)') !== false && preg_match("/pm\.meta_key = '([^']+)'\s+WHERE p\.post_type = '([^']+)'/", $sql, $match)) {
            return count(self::posts_with_meta($match[1], $match[2]));
        }
        throw new RuntimeException('The fixture does not know this count: ' . preg_replace('/\s+/', ' ', $sql));
    }

    // A fresh build clears the two relationship lists of every graph movie.
    public function query($sql) {
        if (strpos($sql, 'DELETE pm FROM') === false || strpos($sql, "'directors', 'principal_cast'") === false) {
            throw new RuntimeException('The fixture does not know this statement: ' . preg_replace('/\s+/', ' ', $sql));
        }
        ++$this->relationship_purges;
        foreach (array_keys(self::posts_with_meta('_lunara_entity_id', 'movie')) as $id) {
            unset($GLOBALS['eg']['meta'][$id]['directors'], $GLOBALS['eg']['meta'][$id]['principal_cast']);
        }
        return true;
    }
}
$GLOBALS['wpdb'] = new Entity_Graph_WPDB();

require dirname(__DIR__) . '/includes/class-aat-entity-graph-builder.php';

function eg_post_for($meta_key, $value) {
    foreach ($GLOBALS['eg']['meta'] as $id => $meta) {
        if (isset($meta[$meta_key]) && $meta[$meta_key] === $value) {
            return (int) $id;
        }
    }
    return 0;
}
function eg_count_posts($type) {
    return count(array_filter($GLOBALS['eg']['posts'], static function ($post) use ($type) { return $post['post_type'] === $type; }));
}
/** Run the build to its end. $between runs once, after the people exist and before the ledger step. */
function eg_build($between = null) {
    $state = AAT_Entity_Graph_Builder::start_run(0);
    for ($steps = 0; $state['running'] && $steps < 30; $steps++) {
        if ($between && $state['stage'] === 'ledger') {
            $between();
            $between = null;
        }
        $state = AAT_Entity_Graph_Builder::run_step();
    }
    return $state;
}
/** The stored IDs of a list, as integers, for checks that ask who is in it. */
function eg_list_ids($post_id, $name) {
    $stored = get_post_meta($post_id, $name, true);
    return is_array($stored) ? array_map('intval', $stored) : array();
}
/**
 * The theme's question on a person page: does this movie's list name this person?
 * It asks the database for meta_value LIKE '%"<id>"%' on the serialized list.
 */
function eg_theme_finds($movie_id, $name, $person_id) {
    $stored = get_post_meta($movie_id, $name, true);
    return is_array($stored) && strpos(serialize($stored), '"' . (int) $person_id . '"') !== false;
}
/** One field, as stored: the value under its name and the field's key under "_name". */
function eg_field($post_id, $name, $expected, $key, $label) {
    eg_assert(get_post_meta($post_id, $name, true) === $expected, "$label: \"$name\" should hold " . json_encode($expected) . ', holds ' . json_encode(get_post_meta($post_id, $name, true)));
    eg_assert(get_post_meta($post_id, '_' . $name, true) === $key, "$label: \"_$name\" should hold the field's key $key, holds " . json_encode(get_post_meta($post_id, '_' . $name, true)));
}

// ---- No field-plugin hook ---------------------------------------------------------------------------------
AAT_Entity_Graph_Builder::init();
eg_assert(count($GLOBALS['eg']['hooks']) > 5, 'init() registers the builder\'s hooks');
foreach ($GLOBALS['eg']['hooks'] as $hook) {
    eg_assert(stripos($hook, 'acf') !== 0, "init() should add no field-plugin hook, added $hook");
}

// ---- A movie an older build left behind --------------------------------------------------------------------
// Its lists were stored by a field plugin, as strings, for people who are not in the award record.
$GLOBALS['eg']['posts'][50] = array('post_type' => 'movie', 'post_status' => 'publish', 'post_title' => 'Hamnet');
update_post_meta(50, '_lunara_entity_id', 'tt0000001');
update_post_meta(50, 'directors', array('7002'));
update_post_meta(50, 'principal_cast', array('7003'));

// ---- First build -------------------------------------------------------------------------------------------
// Between the people step and the ledger step two lists appear, the two ways older builds stored them.
// The cast list holds strings, as a field plugin wrote it. The director list holds an integer, as 2.8.29
// wrote it with no field plugin active, and it already names the film's director.
$state = eg_build(static function () {
    update_post_meta(50, 'principal_cast', array('7001'));
    update_post_meta(50, 'directors', array(eg_post_for('_lunara_entity_id', 'nm0000001')));
});
eg_assert($state['last_error'] === '', 'the build ends without an error, got: ' . $state['last_error']);
eg_assert($state['stage'] === 'done' && $state['running'] === false, 'the build reaches its end, stopped at ' . $state['stage']);
eg_assert($GLOBALS['wpdb']->relationship_purges === 1, 'a fresh build clears the relationship lists once');
foreach (array('movies' => 2, 'people' => 4, 'ledger' => 6) as $kind => $expected) {
    eg_assert($state['report'][$kind] === array('source' => $expected, 'built' => $expected), "the report counts $expected $kind in the record and in the graph, got " . json_encode($state['report'][$kind]));
}
eg_assert($GLOBALS['eg']['field_plugin_calls'] === array(), 'the build calls no field-plugin function, called: ' . implode(', ', $GLOBALS['eg']['field_plugin_calls']));

$hamnet = eg_post_for('_lunara_entity_id', 'tt0000001');
$second = eg_post_for('_lunara_entity_id', 'tt0000002');
$director = eg_post_for('_lunara_entity_id', 'nm0000001');
$actor = eg_post_for('_lunara_entity_id', 'nm0000002');
$designer = eg_post_for('_lunara_entity_id', 'nm0000003');
$actress = eg_post_for('_lunara_entity_id', 'nm0000004');
eg_assert($hamnet === 50, 'the movie an older build left is reused, not copied');
eg_assert($second > 0 && $director > 0 && $actor > 0 && $designer > 0 && $actress > 0, 'every title and person in the record has a post');
eg_assert(eg_count_posts('movie') === 2 && eg_count_posts('person') === 4 && eg_count_posts('ledger_entry') === 6, 'the graph holds 2 movies, 4 people and 6 ledger entries');

// Movie fields.
eg_field($hamnet, 'imdb_title_id', 'tt0000001', 'field_lunara_movie_imdb_title_id', 'reused movie');
eg_field($hamnet, 'release_year', '2025', 'field_lunara_movie_release_year', 'reused movie');
eg_field($second, 'imdb_title_id', 'tt0000002', 'field_lunara_movie_imdb_title_id', 'new movie');
eg_field($second, 'release_year', '2025', 'field_lunara_movie_release_year', 'new movie');
eg_assert(get_post_meta($director, '_lunara_imdb_name_id', true) === 'nm0000001', 'a person keeps the IMDb name id');

// Ledger entry fields.
$win = eg_post_for('_aat_source_award_id', '9001');
eg_field($win, 'movie', (string) $hamnet, 'field_lunara_ledger_movie', 'directing win');
eg_field($win, 'person', (string) $director, 'field_lunara_ledger_person', 'directing win');
eg_field($win, 'category', 'Directing', 'field_lunara_ledger_category', 'directing win');
eg_field($win, 'ceremony_number', '98', 'field_lunara_ledger_ceremony', 'directing win');
eg_field($win, 'ceremony_year', '2025', 'field_lunara_ledger_year', 'directing win');
eg_field($win, 'won', '1', 'field_lunara_ledger_won', 'directing win');
$nomination = eg_post_for('_aat_source_award_id', '9002');
eg_field($nomination, 'won', '0', 'field_lunara_ledger_won', 'acting nomination');
eg_field($nomination, 'person', (string) $actor, 'field_lunara_ledger_person', 'acting nomination');
$picture = eg_post_for('_aat_source_award_id', '9005');
eg_field($picture, 'movie', (string) $second, 'field_lunara_ledger_movie', 'best picture nomination');
eg_assert(get_post_meta($picture, 'person', true) === '' && get_post_meta($picture, '_person', true) === '', 'a film-only nomination stores no person');

// Relationship lists.
eg_field($hamnet, 'directors', array((string) $director), 'field_lunara_movie_directors', 'director list that began as an integer');
eg_field($hamnet, 'principal_cast', array('7001', (string) $actor, (string) $actress), 'field_lunara_movie_principal_cast', 'cast list that began as strings');
eg_assert(eg_theme_finds($hamnet, 'directors', $director), 'the theme\'s person page query finds the film for its director, stored: ' . serialize(get_post_meta($hamnet, 'directors', true)));
foreach (array(7001, $actor, $actress) as $cast_member) {
    eg_assert(eg_theme_finds($hamnet, 'principal_cast', $cast_member), "the theme's person page query finds the film for cast member $cast_member, stored: " . serialize(get_post_meta($hamnet, 'principal_cast', true)));
}
eg_assert(!eg_theme_finds($hamnet, 'directors', $designer) && !eg_theme_finds($hamnet, 'principal_cast', $designer), 'the person page query does not find the film for its art director');
eg_assert(!in_array($designer, eg_list_ids($hamnet, 'directors'), true), 'an art direction credit is not a director');
eg_assert(!in_array(999999, eg_list_ids($hamnet, 'principal_cast'), true) && !in_array(999999, eg_list_ids($hamnet, 'directors'), true), 'no list holds a value a field plugin handed back');
eg_assert(get_post_meta($second, 'directors', true) === '' && get_post_meta($second, 'principal_cast', true) === '', 'a film with no directing or acting credit gets no list');

// ---- Second build: nothing new, lists rebuilt from the record ----------------------------------------------
/** Every stored value, post by post, with the keys in one order. */
function eg_meta_snapshot() {
    $meta = $GLOBALS['eg']['meta'];
    foreach ($meta as $id => $rows) {
        ksort($meta[$id]);
    }
    return $meta;
}
$meta_before = eg_meta_snapshot();
$state = eg_build();
eg_assert($state['last_error'] === '' && $state['stage'] === 'done', 'the second build ends without an error');
eg_assert($state['created'] === 0 && $state['updated'] === 12, 'the second build creates no post and visits all 12, got created ' . $state['created'] . ', updated ' . $state['updated']);
eg_assert(eg_count_posts('movie') === 2 && eg_count_posts('person') === 4 && eg_count_posts('ledger_entry') === 6, 'the second build leaves the same posts');
eg_field($hamnet, 'directors', array((string) $director), 'field_lunara_movie_directors', 'directors after a second build');
eg_field($hamnet, 'principal_cast', array((string) $actor, (string) $actress), 'field_lunara_movie_principal_cast', 'cast after a second build');
eg_assert(eg_theme_finds($hamnet, 'directors', $director) && eg_theme_finds($hamnet, 'principal_cast', $actor) && eg_theme_finds($hamnet, 'principal_cast', $actress), 'the person page query still finds the film after a second build');
$meta_after = eg_meta_snapshot();
unset($meta_before[$hamnet]['principal_cast'], $meta_after[$hamnet]['principal_cast']);
eg_assert($meta_before === $meta_after, 'apart from the rebuilt cast list, the second build changes no stored value');
eg_assert($GLOBALS['eg']['field_plugin_calls'] === array(), 'the second build calls no field-plugin function either');

echo "Entity graph native meta passed: $checks checks.\n";
