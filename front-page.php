<?php
/**
 * Homepage (v6). The page itself is generated from the redesign sources.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
if ( function_exists( 'anthropos_rd_page' ) ) {
	anthropos_rd_page( 'home' );
}
get_footer();
