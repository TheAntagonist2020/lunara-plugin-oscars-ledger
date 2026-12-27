<?php
/**
 * About the Oscar Ledger: /{base}/about/.
 *
 * The body is rendered and escaped by AAT_About_Page::render(). Words that an editor wrote on
 * the WordPress page of the same name stand below the numbers.
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();
echo AAT_About_Page::render(Academy_Awards_Table::get_instance()->get_hub_page_note('about')); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in AAT_About_Page, and the_content output.
get_footer();
