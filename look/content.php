<?php
/** Temporary: posts of every kind for the whole-site test. Run with wp eval-file. */
$text = str_repeat("<!-- wp:paragraph -->\n<p>Michael Mann films a city at night, and every light in it belongs to somebody who cannot sleep. The camera waits, and the men wait with it.</p>\n<!-- /wp:paragraph -->\n\n", 14);
$made = array();
foreach (array('review' => 34, 'journal' => 34, 'lunara_oscar_pick' => 6, 'movie' => 4, 'person' => 4) as $type => $count) {
    if (!post_type_exists($type)) { echo "No type $type\n"; continue; }
    for ($n = 1; $n <= $count; $n++) {
        $id = wp_insert_post(array('post_type' => $type, 'post_status' => 'publish', 'post_title' => ucfirst($type) . " number $n", 'post_content' => $text, 'post_excerpt' => 'A short text.', 'post_date' => gmdate('Y-m-d H:i:s', time() - $n * 86400)), true);
        if (is_wp_error($id)) { echo $type, ': ', $id->get_error_message(), "\n"; continue; }
        if ($type === 'review') { update_post_meta($id, '_lunara_score', '4.5'); update_post_meta($id, '_lunara_imdb_title_id', $n === 1 ? 'tt0120338' : 'tt000000' . $n); }
        if ($n === 1) { $made[] = get_permalink($id); }
    }
    $link = get_post_type_archive_link($type);
    if ($link) { $made[] = $link; }
}
foreach (get_taxonomies(array('public' => true), 'objects') as $taxonomy) {
    if (in_array($taxonomy->name, array('post_format', 'category', 'post_tag'), true) || !array_intersect($taxonomy->object_type, array('review', 'journal', 'lunara_oscar_pick', 'movie', 'person'))) { continue; }
    $term = wp_insert_term('Test term', $taxonomy->name, array('slug' => 'test-term'));
    $term = is_wp_error($term) ? array('term_id' => (int) $term->get_error_data('term_exists')) : $term;
    foreach ($taxonomy->object_type as $type) {
        foreach (get_posts(array('post_type' => $type, 'posts_per_page' => 5)) as $post) { wp_set_object_terms($post->ID, array((int) $term['term_id']), $taxonomy->name, true); }
    }
    $made[] = get_term_link((int) $term['term_id'], $taxonomy->name);
}
foreach (array('about', 'debrief', 'editorial-policy', 'contact', 'journal', 'reviews', 'search', 'awards-tracker') as $slug) {
    wp_insert_post(array('post_type' => 'page', 'post_status' => 'publish', 'post_title' => ucfirst($slug), 'post_name' => $slug, 'post_content' => $text));
    $made[] = home_url("/$slug/");
}
$made[] = home_url('/reviews/page/2/');
flush_rewrite_rules();
file_put_contents('/tmp/aat-site/paths.json', json_encode(array_values(array_unique(array_map(static function ($url) { return is_string($url) ? (string) wp_parse_url($url, PHP_URL_PATH) : ''; }, $made)))));
echo count($made), " addresses\n";
