<?php
/**
 * The redrawn site (v6): homepage, services hub, service pages and industry pages.
 *
 * The page HTML is static and generated from the redesign sources into
 * /redesign/pages/. This file only decides which request gets which page:
 * it reads /redesign/routes.json, serves the matching page, and sends the
 * old service URLs to their new place. It never writes to the database.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Routes and redirects from /redesign/routes.json (generated, read once per request). */
function anthropos_rd_data() {
	static $data = null;
	if ( null === $data ) {
		$data = array( 'routes' => array(), 'redirects' => array(), 'home' => array() );
		$file = get_template_directory() . '/redesign/routes.json';
		if ( is_readable( $file ) ) {
			$json = json_decode( (string) file_get_contents( $file ), true );
			if ( is_array( $json ) ) {
				if ( isset( $json['routes'] ) && is_array( $json['routes'] ) ) { $data['routes'] = $json['routes']; }
				if ( isset( $json['redirects'] ) && is_array( $json['redirects'] ) ) { $data['redirects'] = $json['redirects']; }
				if ( isset( $json['home'] ) && is_array( $json['home'] ) ) { $data['home'] = $json['home']; }
			}
		}
	}
	return $data;
}

/** The request path, without the site's base folder and without slashes at the ends. */
function anthropos_rd_path() {
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
	$base = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	if ( strlen( $base ) > 1 && 0 === strpos( $path, $base ) ) {
		$path = (string) substr( $path, strlen( $base ) );
	}
	return strtolower( trim( $path, '/' ) );
}

/** The redrawn page for this request (array with file, tpl, title, desc, path), or false. */
function anthropos_rd_current() {
	static $cur = null;
	if ( null === $cur ) {
		$cur  = false;
		$data = anthropos_rd_data();
		$path = anthropos_rd_path();
		if ( '' !== $path && isset( $data['routes'][ $path ] ) && is_array( $data['routes'][ $path ] ) ) {
			$cur         = $data['routes'][ $path ];
			$cur['path'] = $path;
		}
	}
	return $cur;
}

/** Title and description for this request: a redrawn page, or the homepage. False on every other page. */
function anthropos_rd_head() {
	$cur = anthropos_rd_current();
	if ( $cur ) { return $cur; }
	if ( is_front_page() && ! is_paged() ) {
		$data = anthropos_rd_data();
		if ( ! empty( $data['home']['title'] ) ) {
			$home         = $data['home'];
			$home['path'] = '';
			return $home;
		}
	}
	return false;
}

/** True on the pages that bring their own header and footer: the homepage and every redrawn page. */
function anthropos_rd_is_new() {
	return is_front_page() || (bool) anthropos_rd_current();
}

/** Which page script this request needs: main, services, servicepage or industrypage. */
function anthropos_rd_template() {
	$cur = anthropos_rd_current();
	if ( $cur && ! empty( $cur['tpl'] ) ) {
		return (string) preg_replace( '/[^a-z]/', '', strtolower( (string) $cur['tpl'] ) );
	}
	return 'main';
}

/** Print a generated page from /redesign/pages/. */
function anthropos_rd_page( $name ) {
	$file = get_template_directory() . '/redesign/pages/' . basename( (string) $name ) . '.html';
	if ( is_readable( $file ) ) {
		readfile( $file );
	}
}

/** Print a generated block (header, closing section) from /redesign/parts/. */
function anthropos_rd_part( $name ) {
	$file = get_template_directory() . '/redesign/parts/' . basename( (string) $name ) . '.html';
	if ( is_readable( $file ) ) {
		readfile( $file );
	}
}

/** Serve redrawn pages and redirect the old service URLs. */
function anthropos_rd_route() {
	if ( is_admin() ) { return; }
	$data = anthropos_rd_data();
	$path = anthropos_rd_path();
	if ( '' !== $path && isset( $data['redirects'][ $path ] ) ) {
		// 302 on purpose: these targets may still change while the new site settles.
		wp_safe_redirect( home_url( '/' . trim( (string) $data['redirects'][ $path ], '/' ) . '/' ), 302 );
		exit;
	}
	$cur = anthropos_rd_current();
	if ( ! $cur ) { return; }
	global $wp_query;
	if ( is_object( $wp_query ) ) {
		$wp_query->is_404 = false;
	}
	status_header( 200 );
	include get_template_directory() . '/template-redesign.php';
	exit;
}
add_action( 'template_redirect', 'anthropos_rd_route', 1 );

/** A redrawn address is a real page, so WordPress must not answer it as "not found". */
function anthropos_rd_not_404( $handled ) {
	if ( ! is_admin() && anthropos_rd_current() ) { return true; }
	return $handled;
}
add_filter( 'pre_handle_404', 'anthropos_rd_not_404' );

/** Browser-tab title of a redrawn page. */
function anthropos_rd_title( $title ) {
	$cur = anthropos_rd_head();
	if ( $cur && ! empty( $cur['title'] ) ) {
		return (string) $cur['title'];
	}
	return $title;
}
add_filter( 'pre_get_document_title', 'anthropos_rd_title', 20 );

/** Description, canonical address and sharing tags of a redrawn page. */
function anthropos_rd_meta() {
	$cur = anthropos_rd_head();
	if ( ! $cur ) { return; }
	$url   = '' === $cur['path'] ? home_url( '/' ) : home_url( '/' . $cur['path'] . '/' );
	$title = isset( $cur['title'] ) ? (string) $cur['title'] : '';
	$desc  = isset( $cur['desc'] ) ? (string) $cur['desc'] : '';
	echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
	echo '<meta property="og:type" content="website">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
	echo '<meta name="twitter:card" content="summary">' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta name="twitter:description" content="' . esc_attr( $desc ) . '">' . "\n";
}

/** On a redrawn page, replace the old templates' meta tags with the page's own. */
function anthropos_rd_head_setup() {
	if ( ! anthropos_rd_head() ) { return; }
	remove_action( 'wp_head', 'anthropos_seo_head', 2 );
	remove_action( 'wp_head', 'anthropos_document_meta', 1 );
	remove_action( 'wp_head', 'rel_canonical' );
	add_action( 'wp_head', 'anthropos_rd_meta', 1 );
}
add_action( 'wp', 'anthropos_rd_head_setup' );
