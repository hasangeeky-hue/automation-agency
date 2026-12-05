<?php
/**
 * A redrawn page (services hub, service page, industry page).
 * Loaded by anthropos_rd_route() in inc/redesign.php, never picked by WordPress itself.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$anthropos_rd_cur = function_exists( 'anthropos_rd_current' ) ? anthropos_rd_current() : false;
get_header();
if ( $anthropos_rd_cur && ! empty( $anthropos_rd_cur['file'] ) ) {
	anthropos_rd_page( $anthropos_rd_cur['file'] );
}
get_footer();
