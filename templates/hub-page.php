<?php
/**
 * The pages below /{base}/ that one class draws and escapes: /ceremonies/, /categories/, /category/{slug}/ and /about/.
 * A page of one ceremony has its own template, ceremony-page.php.
 *
 * The body is drawn before the header, so a race that does not exist answers 404 in time. Words that an editor wrote on
 * the WordPress page of the same name stand in the body.
 *
 * The Theme finds the small stylesheets of a page by the name of its template (lunara_css_page_types() in its
 * inc/css-delivery.php). A page with a new template needs a line there, or it loads the wide ones.
 */

if (!defined('ABSPATH')) {
    exit;
}

$aat_hub = (string) get_query_var('aat_hub');
$aat_drawn_by = array('ceremonies' => 'AAT_Ceremonies_Page', 'categories' => 'AAT_Races_Page', 'about' => 'AAT_About_Page');
$aat_hub_page = $aat_hub === 'category' ? AAT_Category_Page::render() : $aat_drawn_by[$aat_hub]::render(Academy_Awards_Table::get_instance()->get_hub_page_note($aat_hub));
get_header();
echo $aat_hub_page; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in these classes, and the_content output.
get_footer();
