<?php
/**
 * The live ledger views: /{base}/wall/, /connect/, /race/ and /play/.
 *
 * The body is rendered and escaped by AAT_Ledger_Live::render_page().
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();
echo AAT_Ledger_Live::render_page(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in AAT_Ledger_Live.
get_footer();
