<?php
/**
 * Theme header (v6). The redrawn pages bring their own header inside the page
 * HTML; every other template gets the shared header block.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php
if ( function_exists( 'anthropos_rd_is_new' ) && ! anthropos_rd_is_new() ) {
	anthropos_rd_part( 'site-header' );
}
