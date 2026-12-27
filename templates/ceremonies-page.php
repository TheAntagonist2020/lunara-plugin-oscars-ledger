<?php
/**
 * All ceremonies: /{base}/ceremonies/.
 *
 * The body is rendered and escaped by AAT_Ceremonies_Page::render(). Words that an editor
 * wrote on the WordPress page of the same name stand below the stage.
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();
echo AAT_Ceremonies_Page::render(Academy_Awards_Table::get_instance()->get_hub_page_note('ceremonies')); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in AAT_Ceremonies_Page, and the_content output.
get_footer();
