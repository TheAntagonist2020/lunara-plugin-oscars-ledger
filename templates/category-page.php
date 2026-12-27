<?php
/**
 * One race through all its years: /{base}/category/{slug}/.
 *
 * The body is rendered and escaped by AAT_Category_Page::render(). It runs before the
 * header, so a race that does not exist answers 404 in time.
 */

if (!defined('ABSPATH')) {
    exit;
}

$aat_category_page = AAT_Category_Page::render();
get_header();
echo $aat_category_page; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in AAT_Category_Page.
get_footer();
