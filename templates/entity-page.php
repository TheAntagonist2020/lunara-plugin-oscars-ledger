<?php
/**
 * One film, person or company: /{base}/title/tt…/, /{base}/name/nm…/ and /{base}/company/co…/.
 *
 * The body is rendered and escaped by AAT_Entity_Page::render(). It runs before the
 * header, so a film that the ledger does not hold answers 404 in time.
 */

if (!defined('ABSPATH')) {
    exit;
}

$aat_entity_page = AAT_Entity_Page::render();
get_header();
echo $aat_entity_page; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in AAT_Entity_Page.
get_footer();
