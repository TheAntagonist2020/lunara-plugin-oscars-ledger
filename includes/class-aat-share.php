<?php
/**
 * An Oscars page in a message: its picture, its name and its address.
 *
 * Jetpack knows no film and no person of the ledger. So a shared page showed the logo of the
 * site, and the page of a film, a person or a category also had the name and the address of
 * the homepage.
 */

if (!defined('ABSPATH')) {
    exit;
}

class AAT_Share {

    public static function init() {
        add_filter('jetpack_open_graph_tags', array(__CLASS__, 'tags'), 45); // After the pages with their own words (40).
    }

    /**
     * The picture of a film, a person or a company, 1200 by 630 pixels. A film has a frame of
     * its own, never a photo from the set. Without one its poster stands whole on black, and so
     * does a portrait: a poster keeps its title and a portrait the whole face. Somebody without a
     * portrait has the frame from the top of their own page.
     *
     * @param string $race Slug of a race: then the film has its scene for that race, the one that its page opens with.
     * @return array array('src' => string, 'alt' => string, 'width' => int, 'height' => int), or array() without one.
     */
    public static function card($id, $race = '') {
        $plugin = self::plugin();
        $media = AAT_Ledger_Media::shown($id) ?: AAT_Ledger_Media::nominee($id);
        $film = $media['film'] ?? (($media['kind'] ?? '') === 'poster' ? $id : '');
        /* translators: %s: film title. */
        $alt = __('Poster of %s', 'academy-awards-table');
        $film_page = strpos($id, 'tt') === 0;
        $own = $film_page || ($media && $film === '') ? array() : AAT_Film_Stills::of($id);
        $still = $own && !AAT_Film_Stills::is_photo($own) ? $own : AAT_Film_Stills::for_race($film_page ? $id : $film, $race);
        if ($still) {
            list($media, $film) = array($still, $still['film']);
            /* translators: %s: film title. */
            $alt = __('Still from %s', 'academy-awards-table');
        }
        $url = empty($media['attachment']) ? preg_replace('#/t/p/[^/]+/#', $still ? '/t/p/w1280/' : '/t/p/w780/', $media['url'] ?? '') : (string) wp_get_attachment_url($media['attachment']);
        $src = $url !== '' ? $plugin->image_cdn_url($url, array($still ? 'resize' : 'lb' => '1200,630')) : '';
        if ($src === '') {
            return array();
        }
        return array(
            'src' => $src,
            'alt' => $film !== '' ? sprintf($alt, $plugin->lookup_title_label($film)) : $plugin->get_entity_display_name('name', $media['person'] ?? $id),
            'width' => 1200,
            'height' => 630,
        );
    }

    /** The picture for a page about all Oscars: the last film that won Best Picture. */
    public static function latest() {
        return self::card(AAT_Read_API::lead_film('category', 'best-picture'), 'best-picture');
    }

    /** The picture of the Oscars page that is open. array() on another page of the site. */
    public static function picture() {
        $plugin = self::plugin();
        if ($plugin->is_entity_request()) {
            return self::card(get_query_var('aat_entity_id'));
        }
        if ($plugin->is_hub_request()) {
            $hub = get_query_var('aat_hub');
            $key = $hub === 'category' ? sanitize_title($plugin->resolve_category_slug(get_query_var('aat_hub_id'))) : (int) get_query_var('aat_hub_id');
            $film = in_array($hub, array('ceremony', 'category'), true) ? AAT_Read_API::lead_film($hub, $key) : '';
            return $film !== '' ? self::card($film, $hub === 'category' ? $key : 'best-picture') : self::latest();
        }
        return AAT_Explorer::is_request() || AAT_Ledger_Live::view() !== '' ? self::latest() : array();
    }

    /** @return string[] The name and the address of the open page. Empty where the page has them already. */
    private static function words() {
        $plugin = self::plugin();
        /* translators: %s: a film, a person, a company or a category. */
        $name = __('%s at the Oscars', 'academy-awards-table');
        $hub = (string) get_query_var('aat_hub');
        if ($plugin->is_entity_request()) {
            $id = get_query_var('aat_entity_id');
            return array(sprintf($name, $plugin->get_entity_display_name(get_query_var('aat_entity'), $id)), $plugin->get_entity_url($id));
        }
        if ($hub === 'category') {
            $category = $plugin->resolve_category_slug(get_query_var('aat_hub_id'));
            return array(sprintf($name, $plugin->format_category_display($category)), $plugin->get_category_url($category));
        }
        if ($hub !== '' && $hub !== 'ceremony') {
            return array(strtok($plugin->filter_hub_document_title(''), '-'), $plugin->get_entity_base_url() . $hub . '/');
        }
        return AAT_Explorer::is_request() ? array(AAT_Explorer::document_title(''), AAT_Explorer::page()['url']) : array();
    }

    public static function tags($tags) {
        if (!is_array($tags)) {
            return $tags;
        }
        list($name, $url) = self::words() + array('', '');
        if ($name !== '' && $url !== '') {
            $tags['og:title'] = trim($name);
            $tags['og:url'] = $url;
        }
        $picture = self::picture();
        if ($picture) {
            unset($tags['og:image:secure_url']); // Jetpack names a picture two times.
            $tags = array_merge($tags, array(
                'og:image' => $picture['src'],
                'og:image:width' => $picture['width'],
                'og:image:height' => $picture['height'],
                'og:image:alt' => $picture['alt'],
                'twitter:card' => 'summary_large_image',
                'twitter:image' => $picture['src'],
                'twitter:image:alt' => $picture['alt'],
            ));
        }
        return $tags;
    }

    private static function plugin() {
        return Academy_Awards_Table::get_instance();
    }
}
