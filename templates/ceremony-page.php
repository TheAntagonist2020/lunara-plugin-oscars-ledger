<?php
/**
 * One ceremony: /{base}/ceremony/{n}/.
 *
 * The body is rendered and escaped by AAT_Ceremony_Page::render(). It runs before the
 * header, so a ceremony that does not exist answers 404 in time.
 */

if (!defined('ABSPATH')) {
    exit;
}

$aat_ceremony_page = AAT_Ceremony_Page::render();
get_header();
echo $aat_ceremony_page; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in AAT_Ceremony_Page.
get_footer();
