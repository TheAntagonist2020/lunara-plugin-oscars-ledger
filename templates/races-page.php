<?php
/**
 * All races of the Academy Awards: /{base}/categories/.
 *
 * The body is rendered and escaped by AAT_Races_Page::render(). Words that an editor wrote on
 * the WordPress page of the same name stand below the strips.
 */

if (!defined('ABSPATH')) {
    exit;
}

$aat_races_page = AAT_Races_Page::render(Academy_Awards_Table::get_instance()->get_hub_page_note('categories'));
get_header();
echo $aat_races_page; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in AAT_Races_Page, and the_content output.
get_footer();
