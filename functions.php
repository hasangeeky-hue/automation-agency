<?php
/**
 * Anthropos Automation OS, theme setup (v4).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'ANTHROPOS_VERSION', '6.6.1' );

/**
 * Never serve a STALE full-page cache for the homepage.
 * The front page rarely changes, but it must never go stale, it once got stuck
 * on the default WordPress "Hello world!" copy in Hostinger's page cache. We
 * signal every cache layer (generic CDN + LiteSpeed) to skip caching the front
 * page for logged-out visitors, so a deploy or config change is always live.
 */
add_action( 'template_redirect', function () {
	if ( is_front_page() && ! is_user_logged_in() ) {
		if ( ! headers_sent() ) {
			header( 'Cache-Control: no-cache, max-age=0, must-revalidate', true );
			header( 'X-LiteSpeed-Cache-Control: no-cache', true );
		}
		do_action( 'litespeed_control_set_nocache', 'anthropos front page must stay fresh' );
	}
}, 0 );

require_once get_template_directory() . '/inc/segments.php';
require_once get_template_directory() . '/inc/content-seed.php';
require_once get_template_directory() . '/inc/content-seed-batch2.php';
require_once get_template_directory() . '/inc/content-seed-batch3.php';
require_once get_template_directory() . '/inc/content-seed-batch4.php';
require_once get_template_directory() . '/inc/content-seed-batch5.php';
require_once get_template_directory() . '/inc/content-seed-batch6.php';
require_once get_template_directory() . '/inc/content-seed-batch7.php';
require_once get_template_directory() . '/inc/content-seed-batch8.php';
require_once get_template_directory() . '/inc/content-seed-batch9.php';
 require_once get_template_directory() . '/inc/content-seed-batch10.php';
require_once get_template_directory() . '/inc/content-seed-batch11.php';
require_once get_template_directory() . '/inc/content-seed-batch12.php';
require_once get_template_directory() . '/inc/content-seed-batch13.php';
require_once get_template_directory() . '/inc/content-seed-batch14.php';
require_once get_template_directory() . '/inc/content-seed-batch15.php';
require_once get_template_directory() . '/inc/content-seed-batch16.php';
require_once get_template_directory() . '/inc/content-seed-batch17.php';
require_once get_template_directory() . '/inc/content-seed-batch18.php';
require_once get_template_directory() . '/inc/content-seed-batch19.php';
require_once get_template_directory() . '/inc/content-seed-batch20.php';
require_once get_template_directory() . '/inc/content-seed-batch21.php';
require_once get_template_directory() . '/inc/content-seed-batch22.php';
require_once get_template_directory() . '/inc/content-seed-batch23.php';
require_once get_template_directory() . '/inc/intake.php';
require_once get_template_directory() . '/inc/consultation.php';
require_once get_template_directory() . '/inc/servicebook.php';
require_once get_template_directory() . '/inc/diagrams.php';
require_once get_template_directory() . '/inc/analytics.php';
require_once get_template_directory() . '/inc/newsletter.php';
require_once get_template_directory() . '/inc/redesign.php';
require_once get_template_directory() . '/inc/contact.php';
require_once get_template_directory() . '/inc/seo.php';

/**
 * Stop WordPress from silently switching to the default theme if it ever thinks
 * this theme is momentarily "broken", which happens during a Git Updater file
 * swap and was falling the live site back to twentytwentyfive / "Hello world".
 * Our theme is valid; this prevents the false-positive auto-switch.
 */
add_filter( 'validate_current_theme', '__return_false' );

/** Service tags (short code => label), used as WP tags + filter buttons. */
function anthropos_service_tags() {
	return array(
		'web'   => 'Web Design',
		'aeo'   => 'AEO / GEO',
		'lead'  => 'Lead',
		'mkt'   => 'Marketing',
		'soc'   => 'Social',
		'whole' => 'Whole-Business',
	);
}

/** Register the ao_type taxonomy (Guide vs Blog) on posts. */
function anthropos_register_taxonomy() {
	register_taxonomy( 'ao_type', 'post', array(
		'label'        => 'Content Type',
		'public'       => true,
		'hierarchical' => false,
		'show_ui'      => true,
		'rewrite'      => false,
		// show_in_rest is what lets the REST API set this taxonomy at all.
		// Without it WordPress SILENTLY DROPS an ao_type sent by the engine —
		// no error, no warning, the field is simply ignored. That is why every
		// engine-published post had an empty Content Type and never appeared in
		// the blog index or the guides listing, both of which filter on it.
		'show_in_rest' => true,
		'rest_base'    => 'ao_type',
	) );
}
add_action( 'init', 'anthropos_register_taxonomy' );

/**
 * Social profile URLs. Empty for now, paste the real links here (or via the
 * anthropos_social_links filter) and the icons point to them automatically.
 * >>> ADD YOUR SOCIAL LINKS BETWEEN THE QUOTES BELOW <<<
 */
function anthropos_social_links() {
	return apply_filters( 'anthropos_social_links', array(
		'linkedin'  => '',
		'facebook'  => '',
		'instagram' => '',
		'tiktok'    => '',
	) );
}

/** Render the row of social icons (used in the header). */
function anthropos_social_icons( $class = 'social' ) {
	$links = anthropos_social_links();
	$paths = array(
		'linkedin'  => '<path d="M4.98 3.5C4.98 4.88 3.87 6 2.5 6S0 4.88 0 3.5 1.12 1 2.5 1 4.98 2.12 4.98 3.5zM.5 8h4V24h-4V8zm7.5 0h3.8v2.2h.05c.53-1 1.83-2.2 3.77-2.2 4.03 0 4.78 2.65 4.78 6.1V24h-4v-7.1c0-1.7-.03-3.9-2.37-3.9-2.37 0-2.73 1.85-2.73 3.77V24h-4V8z"/>',
	);
	$labels = array( 'linkedin' => 'LinkedIn' );
	$out = '<div class="' . esc_attr( $class ) . '">';
	foreach ( $paths as $key => $path ) {
		$url  = ! empty( $links[ $key ] ) ? $links[ $key ] : '#';
		$attr = ( '#' === $url ) ? '' : ' target="_blank" rel="noopener"';
		$out .= '<a class="soc soc-' . $key . '" href="' . esc_url( $url ) . '"' . $attr . ' aria-label="' . esc_attr( $labels[ $key ] ) . '"><svg viewBox="0 0 24 24" width="17" height="17" fill="currentColor" aria-hidden="true">' . $path . '</svg></a>';
	}
	return $out . '</div>';
}

/** Small LinkedIn icon-link for a team member (empty string if no URL). */
function anthropos_linkedin( $url, $name = '' ) {
	if ( empty( $url ) ) { return ''; }
	return ' <a class="tm-li" href="' . esc_url( $url ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( trim( $name . ' on LinkedIn' ) ) . '"><svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor" aria-hidden="true"><path d="M4.98 3.5C4.98 4.88 3.87 6 2.5 6S0 4.88 0 3.5 1.12 1 2.5 1 4.98 2.12 4.98 3.5zM.5 8h4V24h-4V8zm7.5 0h3.8v2.2h.05c.53-1 1.83-2.2 3.77-2.2 4.03 0 4.78 2.65 4.78 6.1V24h-4v-7.1c0-1.7-.03-3.9-2.37-3.9-2.37 0-2.73 1.85-2.73 3.77V24h-4V8z"/></svg></a>';
}

/** URL of a segment's service page (child of /services/). */
function anthropos_seg_url( $slug ) {
	$p = get_page_by_path( 'services/' . $slug );
	return $p ? get_permalink( $p ) : home_url( '/services/' . $slug . '/' );
}

/** Localize root-relative internal links (href="/...") to full site URLs, so
 *  seeded article copy survives a domain or subdirectory move intact. */
function anthropos_localize_links( $html ) {
	return str_replace( 'href="/', 'href="' . home_url() . '/', $html );
}

/**
 * Brand mark, the "Network A" logo (an A drawn as a three-node agent network)
 * as inline SVG. $uid keeps the gradient id unique when the mark is rendered
 * more than once on a page (header + footer).
 */
function anthropos_logo_mark( $size = 34, $uid = 'a' ) {
	$s   = (int) $size;
	$uid = preg_replace( '/[^a-z0-9]/i', '', $uid );
	return '<svg class="brandmark" width="' . $s . '" height="' . $s . '" viewBox="0 0 100 100" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">'
		. '<defs><linearGradient id="bm' . $uid . '" x1="26" y1="80" x2="74" y2="26" gradientUnits="userSpaceOnUse"><stop offset="0" stop-color="#2FE3D2"/><stop offset="1" stop-color="#8B7CFF"/></linearGradient></defs>'
		. '<g class="bm-strokes" fill="none" stroke="url(#bm' . $uid . ')" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"><path d="M50 28 L28 76"/><path d="M50 28 L72 76"/><path d="M38 53 L62 53"/></g>'
		. '<g class="bm-nodes"><circle cx="27" cy="77" r="6.6" fill="#2FE3D2"/><circle cx="73" cy="77" r="6.6" fill="#2FE3D2"/><circle cx="50" cy="53" r="4.6" fill="#8B7CFF"/></g>'
		. '<g class="bm-human"><path d="M41 29 Q41 20.5 50 20.5 Q59 20.5 59 29 Z" fill="#FF5C8A"/><circle cx="50" cy="15.4" r="4.8" fill="#FF5C8A"/></g>'
		. '</svg>';
}

/** SVG favicon (data URI), the mark on a rounded dark tile so it reads on any browser tab. */
function anthropos_favicon() {
	// the uploaded site icon still shows the previous logo, so the theme prints its own mark instead
	remove_action( 'wp_head', 'wp_site_icon', 99 );
	$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><rect width="100" height="100" rx="22" fill="#0E1B3D"/><circle cx="50" cy="50" r="34" fill="none" stroke="#C9A24B" stroke-width="4"/><text x="50" y="67" text-anchor="middle" font-family="Georgia, serif" font-size="48" fill="#F7F4EC">A</text></svg>';
	echo '<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,' . rawurlencode( $svg ) . '">' . "\n";
}
add_action( 'wp_head', 'anthropos_favicon', 1 );

/** Google Search Console (and other) site-verification meta tags. Filterable so
 *  more tokens (e.g. Bing) can be added later; the "google-site-verification="
 *  prefix is stripped if present so only the token goes in the content attr. */
function anthropos_site_verification() {
	$google = apply_filters( 'anthropos_google_site_verification', 'AHz1p-CZ4FsdMqC3UKtNVrJoZQaGn9D1FmS5RLEQOk0' );
	$google = trim( preg_replace( '/^google-site-verification=/', '', (string) $google ) );
	if ( '' !== $google ) {
		echo '<meta name="google-site-verification" content="' . esc_attr( $google ) . '">' . "\n";
	}
	$facebook = trim( (string) apply_filters( 'anthropos_facebook_domain_verification', 'ex98smesad88wxz5i41w16jccfcr04' ) );
	if ( '' !== $facebook ) {
		echo '<meta name="facebook-domain-verification" content="' . esc_attr( $facebook ) . '">' . "\n";
	}
}
add_action( 'wp_head', 'anthropos_site_verification', 1 );

/** A clean ~155-char meta description, prefers the manual excerpt, else the
 *  article's opening (which is the quick-answer paragraph, ideal for AEO/GEO). */
function anthropos_meta_description( $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) { return get_bloginfo( 'description' ); }
	if ( has_excerpt( $post ) ) {
		$d = get_the_excerpt( $post );
	} else {
		$d = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
	}
	$d = trim( preg_replace( '/\s+/', ' ', $d ) );
	if ( 'post' === $post->post_type && function_exists( 'anthropos_seo_undash' ) ) { $d = anthropos_seo_undash( $d ); }
	if ( function_exists( 'mb_strlen' ) && mb_strlen( $d ) > 158 ) {
		$d = rtrim( mb_substr( $d, 0, 155 ) ) . '…';
	}
	return $d;
}

/** Meta description, canonical, Open Graph & Twitter tags for AEO/SEO/GEO. */
function anthropos_seo_head() {
	if ( is_singular() ) {
		$post  = get_queried_object();
		$desc  = anthropos_meta_description( $post );
		$url   = get_permalink( $post );
		$title = wp_strip_all_tags( get_the_title( $post ) );
		$type  = is_singular( 'post' ) ? 'article' : 'website';
	} elseif ( is_front_page() || is_home() ) {
		$desc  = get_bloginfo( 'description' );
		$url   = home_url( '/' );
		$title = wp_strip_all_tags( get_bloginfo( 'name' ) );
		$type  = 'website';
	} else {
		return;
	}
	$site = wp_strip_all_tags( get_bloginfo( 'name' ) );
	// Open Graph image: post's featured image, else a filterable brand default.
	$img = '';
	if ( is_singular() && has_post_thumbnail( $post ) ) {
		$img = get_the_post_thumbnail_url( $post, 'large' );
	}
	$img = apply_filters( 'anthropos_og_image', $img );
	echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
	echo '<meta property="og:type" content="' . esc_attr( $type ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
	echo '<meta property="og:site_name" content="' . esc_attr( $site ) . '">' . "\n";
	if ( $img ) { echo '<meta property="og:image" content="' . esc_url( $img ) . '">' . "\n"; }
	echo '<meta name="twitter:card" content="' . ( $img ? 'summary_large_image' : 'summary' ) . '">' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta name="twitter:description" content="' . esc_attr( $desc ) . '">' . "\n";
	if ( $img ) { echo '<meta name="twitter:image" content="' . esc_url( $img ) . '">' . "\n"; }
}
add_action( 'wp_head', 'anthropos_seo_head', 2 );

/**
 * Organization + WebSite structured data on the home page, gives Google and AI
 * answer engines a clear brand entity (name, founders, area served, contact) to
 * attribute all the content to. Strong for E-E-A-T and GEO.
 */
function anthropos_org_schema() {
	if ( ! ( is_front_page() || is_home() ) ) { return; }
	$home = home_url( '/' );
	$org  = array(
		'@type'       => 'Organization',
		'@id'         => $home . '#org',
		'name'        => 'Anthropos Automation',
		'legalName'   => 'Anthropos Automation Service LLC',
		'url'         => $home,
		'email'       => 'contact@anthropos-automation.com',
		'description' => get_bloginfo( 'description' ),
		'areaServed'  => array( 'US', 'GB', 'DE', 'EU' ),
		'founder'     => array(
			array( '@type' => 'Person', 'name' => 'Murtuja Hasan' ),
			array( '@type' => 'Person', 'name' => 'Ahasanul Haque' ),
		),
	);
	if ( has_site_icon() ) { $org['logo'] = get_site_icon_url( 512 ); }
	$site = array(
		'@type'     => 'WebSite',
		'@id'       => $home . '#website',
		'name'      => 'Anthropos Automation',
		'url'       => $home,
		'publisher' => array( '@id' => $home . '#org' ),
	);
	echo '<script type="application/ld+json">' . wp_json_encode( array(
		'@context' => 'https://schema.org',
		'@graph'   => array( $org, $site ),
	) ) . '</script>' . "\n";
}
add_action( 'wp_head', 'anthropos_org_schema', 3 );

/**
 * Google Search Console ownership file. Served by the theme so it survives every
 * deploy. Removing it can make Search Console drop the site's verification.
 */
function anthropos_gsc_verify_file() {
	$req = isset( $_SERVER['REQUEST_URI'] ) ? strtok( $_SERVER['REQUEST_URI'], '?' ) : '';
	if ( '/google66c282b880c914ae.html' !== $req ) { return; }
	nocache_headers();
	header( 'Content-Type: text/html; charset=utf-8' );
	echo 'google-site-verification: google66c282b880c914ae.html';
	exit;
}
add_action( 'init', 'anthropos_gsc_verify_file', 0 );

/**
 * Serve /llms.txt, the emerging standard (llmstxt.org) that gives AI answer
 * engines a clean, curated map of the site: what we do, our services and our
 * guides. Generated live from the real service pages + published guides.
 */
function anthropos_llms_txt() {
	$req = isset( $_SERVER['REQUEST_URI'] ) ? strtok( $_SERVER['REQUEST_URI'], '?' ) : '';
	if ( '/llms.txt' !== $req && '/llms.txt/' !== $req ) { return; }

	nocache_headers();
	header( 'Content-Type: text/plain; charset=utf-8' );
	$home = home_url( '/' );
	$name = wp_strip_all_tags( get_bloginfo( 'name' ) );

	// A title as a reader sees it: entities decoded, the "| Anthropos" suffix gone.
	$clean = function ( $t ) {
		$t = html_entity_decode( wp_strip_all_tags( (string) $t ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$t = preg_replace( '/\s*\|\s*Anthropos( Automation)?\s*$/u', '', $t );
		return trim( str_replace( array( '[', ']' ), array( '(', ')' ), $t ) );
	};

	$out  = "# Anthropos Automation\n\n";
	$out .= "> Anthropos Automation builds small businesses and online shops a control room: one dashboard, AI agents and a database that take on the repeat work, while the owner stays in charge. Serving the United States, Canada, the United Kingdom and Europe.\n\n";
	$out .= "Anthropos Automation (Anthropos Automation Service LLC) offers fifteen services that all report to the same dashboard, grouped by the problem they solve:\n\n";
	$out .= "- Nobody finds my business: website in under 8 hours, website rebuild and speed, SEO automation, AI search visibility (AEO and GEO).\n";
	$out .= "- I pay for ads and cannot see what they bring: ad tracking automation, live Google tracking, marketing reports (CPA, ROAS and ROI explained in plain words).\n";
	$out .= "- I cannot answer everyone in time: website automation, email automation, WhatsApp automation, call automation.\n";
	$out .= "- The back office eats my evenings: e-commerce automation, e-commerce auto-setup, database automation, AI assistant setup (ChatGPT or Claude set up for the business).\n\n";
	$out .= "Everything is built inside the client's own accounts; the dashboard, the data and the accounts belong to the client. Agents only do what the owner allows, anything sensitive waits for the owner's yes, and agents never give medical, legal, tax or financial advice. In medical practices the agents do not book appointments or touch patient records. The first step is a free consultation.\n\n";
	$out .= "Prices are open. Starting prices: Website in 8 hours from $500 (3, 9 or 18 pages, Standard or Pro); mini services from $350; add ons from $250; n8n on your own server $2,000; business development pack from $2,000; custom workflows priced after a free consultation. Prices are one time, in US dollars, payable in euros; 50% at the start and 50% at handover. Running costs are paid by the client directly to the providers. The full price list is in the free service book: " . home_url( '/service-book/' ) . "\n\n";

	$rd       = anthropos_rd_data();
	$services = '';
	$inds     = '';
	$other    = '';
	foreach ( $rd['routes'] as $rd_path => $rd_page ) {
		$rd_title = $clean( isset( $rd_page['title'] ) ? $rd_page['title'] : $rd_path );
		$rd_desc  = isset( $rd_page['desc'] ) ? $clean( $rd_page['desc'] ) : '';
		$line     = '- [' . $rd_title . '](' . home_url( '/' . $rd_path . '/' ) . ')' . ( '' !== $rd_desc ? ': ' . $rd_desc : '' ) . "\n";
		if ( 0 === strpos( $rd_path, 'services' ) ) { $services .= $line; }
		elseif ( 0 === strpos( $rd_path, 'industries/' ) ) { $inds .= $line; }
		else { $other .= '- [' . $rd_title . '](' . home_url( '/' . $rd_path . '/' ) . ")\n"; }
	}
	$out .= "## Services\n" . $services;
	if ( '' !== $inds ) { $out .= "\n## Industries\n" . $inds; }

	$list = function ( $type ) use ( $clean ) {
		$posts = get_posts( array(
			'post_type'        => 'post',
			'post_status'      => 'publish',
			'posts_per_page'   => -1,
			'orderby'          => 'title',
			'order'            => 'ASC',
			'suppress_filters' => false,
			'tax_query'        => array( array( 'taxonomy' => 'ao_type', 'field' => 'slug', 'terms' => $type ) ),
		) );
		$s = '';
		foreach ( $posts as $p ) { $s .= '- [' . $clean( get_the_title( $p ) ) . '](' . get_permalink( $p ) . ")\n"; }
		return $s;
	};
	$guides = $list( 'guide' );
	if ( '' !== $guides ) { $out .= "\n## Guides\n" . $guides; }

	$out .= "\n## Key pages\n";
	$out .= '- [Book a free consultation](' . home_url( '/contact/' ) . ")\n";
	$out .= '- [Prices and service book](' . home_url( '/service-book/' ) . "): every price, what it includes and what it does not\n";
	$faq   = get_page_by_path( 'faq' );
	$about = get_page_by_path( 'about' );
	if ( $faq ) { $out .= '- [FAQ](' . get_permalink( $faq ) . ")\n"; }
	if ( $about ) { $out .= '- [About Anthropos](' . get_permalink( $about ) . ")\n"; }
	$out .= '- [Guides library](' . home_url( '/guides/' ) . ")\n";
	$out .= '- [Blog](' . home_url( '/blog/' ) . ")\n";

	$blogs = $list( 'blog' );
	$out  .= "\n## Optional\n" . $blogs . $other;
	$out  .= "\n## Contact\n- Email: contact@anthropos-automation.com\n- Website: " . home_url( '/' ) . "\n";

	echo $out; // phpcs:ignore WordPress.Security.EscapeOutput -- plain-text llms.txt
	exit;
}
add_action( 'init', 'anthropos_llms_txt' );

/**
 * Canonical FAQ data, server-rendered as real <details> markup (not
 * JS-injected), so both search engines and AI answer engines can read the
 * actual Q&amp;A text without executing JavaScript.
 */
function anthropos_faq_data() {
	return array(
		'general' => array(
			array( 'What do you actually build for my business?', 'A control room: one dashboard, AI agents and a database that take bookings, answer customers, track your ads and keep your records in order. It is built inside your own accounts and connected to the tools you already use. You stay in charge, and the repeat work runs itself.' ),
			array( 'Do I need to understand AI or code?', 'No. You use one dashboard. We build and look after everything behind it.' ),
			array( 'Will AI talk to my customers without me knowing?', 'No. You decide what the agents may answer. Everything else is passed to you, and every message is on your dashboard.' ),
			array( 'Do I own everything?', 'Yes. The dashboard, the data and the accounts are yours. Everything is built inside your own accounts, and if we ever part ways, you keep everything.' ),
			array( 'How fast can you build it?', 'A website is live in under 8 hours. A single automation can be running in one to two weeks. Most complete systems go live in about four weeks.' ),
			array( 'Is my data safe?', 'Everything is built on EU-hosted, consent-based tools, inside your own accounts. We only move the data a job actually needs, and sensitive information such as patient records stays in the systems you already use.' ),
			array( 'What happens after it is live?', 'You keep everything: the accounts, the data and the system are yours. We show you how it works, and we are there if you need us.' ),
			array( 'What does it cost?', 'Our prices are open. A website in 8 hours starts at $500, and mini services, such as an AI tracking fix, start at $350. Every price, with what it includes, is in our free service book. Your own running costs, such as hosting and AI usage, are paid by you directly to the provider.' ),
		),
		'gettingStarted' => array(
			array( 'How do we start?', 'With a free 30-minute consultation. You tell us how your day runs and where it hurts. We tell you honestly what can be automated and what should stay with people.' ),
			array( 'How long until it is running?', 'A website is live in under 8 hours. A single automation can be running in one to two weeks. Most complete systems go live in about four weeks.' ),
			array( 'What do you need from me?', 'Access to the tools and accounts you already use, the material that shows you are good at what you do (credentials, past results, service details) and quick approvals as we go. You do not need to write the texts or a design brief.' ),
			array( 'Can you work with my current website?', 'In most cases, yes. The automation is wired to the tools you already use, and we look at your site in the consultation. If you have no website yet, we start with a new one, live in under 8 hours.' ),
			array( 'Do I see it before my customers do?', 'Yes. We connect your tools and show you everything on your dashboard before it touches a customer.' ),
		),
		'servicesScope' => array(
			array( 'Which automations do you offer?', 'Fifteen, and all of them report to the same dashboard: website in under 8 hours, website rebuild and speed, SEO automation, AI search visibility, website automation, ad tracking automation, live Google tracking, marketing reports, email automation, WhatsApp automation, call automation, e-commerce automation, e-commerce auto-setup, database automation and AI assistant setup.' ),
			array( 'Do I have to take all fifteen?', 'No. Start with the one that hurts most. Each one plugs into the same dashboard, so adding the next is easy. Most clients start with two or three.' ),
			array( 'Which kinds of business do you work with?', 'Restaurants, medical practices, law firms, online shops, tax advisers and accountants, content creators and marketing teams. The system is the same. The agents, the words and the dashboard are made for your trade.' ),
			array( 'Do you also run my ads?', 'Yes, if you want that. Our team plans and runs Google and Meta campaigns. The tracking works whether we run them or you do.' ),
			array( 'Can you build my online shop?', 'Yes, on Shopify. It is built and connected inside your own accounts, tested with a real order, and most complete shops go live in about four weeks.' ),
		),
		'automationTools' => array(
			array( 'What is an AI agent?', 'Software that does one job inside the rules you set: answering common questions, taking bookings, sending reminders, sorting emails or preparing a report. It works from answers you approved and passes everything else to a person.' ),
			array( 'Which tools can you connect?', 'The ones you already use: Shopify, HubSpot, Klaviyo, Google Calendar, Google Analytics, Google and Meta ads, WhatsApp and the common inboxes. If yours is not on the list, tell us in the consultation.' ),
			array( 'What will the agents never do?', 'They never give medical, legal, tax or financial advice, never pretend to be a person, never change your ad budget, and never send anything sensitive without your yes.' ),
			array( 'What if something stops working?', 'You are told the moment something stops working, and we fix it. Every action an agent takes is listed on your dashboard, with the time and the reason.' ),
			array( 'Will my customers know they are talking to an agent?', 'We do not pretend a bot is a person when it matters, and anyone who asks for a person gets one.' ),
		),
		'trustPricing' => array(
			array( 'Is there a price list?', 'Yes. Every price, with what it includes and what it does not, is in our free service book at anthropos-automation.com/service-book/. A website in 8 hours starts at $500, and mini services start at $350.' ),
			array( 'Am I locked in?', 'No. You own the dashboard, the data and the accounts. If you ever move to another provider, everything goes with you.' ),
			array( 'Can you promise results, such as page one on Google?', 'No, and nobody can. We promise that the work is done and that you can see it on your dashboard.' ),
			array( 'How do I know what the agents did?', 'Every action an agent takes is listed on your dashboard, with the time and the reason. Anything sensitive waits for your yes.' ),
			array( 'What if this is not right for my business?', 'We tell you in the free consultation. If an automation is not the right first step for you, we say so.' ),
		),
	);
}

/** Render a group's Q&amp;A as real, server-side &lt;details&gt; markup, no JS required to read it. */
function anthropos_faq_render( $group = 'general' ) {
	$data  = anthropos_faq_data();
	$items = isset( $data[ $group ] ) ? $data[ $group ] : $data['general'];
	foreach ( $items as $i => $item ) {
		echo '<details' . ( 0 === $i ? ' open' : '' ) . '><summary>' . wp_kses_post( $item[0] ) . '</summary><p>' . wp_kses_post( $item[1] ) . '</p></details>';
	}
}

/** Emit FAQPage JSON-LD for a group, generated from the same data anthropos_faq_render() uses. */
function anthropos_faq_schema( $group = 'general' ) {
	$data  = anthropos_faq_data();
	$items = isset( $data[ $group ] ) ? $data[ $group ] : $data['general'];
	$entities = array();
	foreach ( $items as $item ) {
		$entities[] = array(
			'@type'          => 'Question',
			'name'           => wp_strip_all_tags( $item[0] ),
			'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_strip_all_tags( $item[1] ) ),
		);
	}
	echo '<script type="application/ld+json">' . wp_json_encode( array(
		'@context'   => 'https://schema.org',
		'@type'      => 'FAQPage',
		'mainEntity' => $entities,
	) ) . '</script>' . "\n";
}

/** Reusable FAQ section: server-rendered Q&amp;A + matching FAQPage schema. */
function anthropos_faq_section( $group = 'general' ) {
	$faq_pg = get_page_by_path( 'faq' );
	$faq_url = $faq_pg ? get_permalink( $faq_pg ) : home_url( '/faq/' );
	?>
	<section id="faq">
		<div class="wrap band reveal"><h2>Questions owners ask us first</h2><p class="soft">Straight answers before you book. Want more? See the <a href="<?php echo esc_url( $faq_url ); ?>" style="color:var(--flow)">full FAQ</a>.</p></div>
		<div class="wrap"><div class="faqwrap"><?php anthropos_faq_render( $group ); ?></div></div>
	</section>
	<?php anthropos_faq_schema( $group );
}

/** Meta description, canonical URL, and Open Graph / Twitter Card tags. */
function anthropos_document_meta() {
	$post_obj = get_queried_object();
	$desc = get_bloginfo( 'description' );
	if ( is_singular( 'post' ) ) {
		$excerpt = get_the_excerpt();
		$desc = $excerpt ? $excerpt : wp_trim_words( wp_strip_all_tags( get_the_content() ), 30 );
	} elseif ( is_page() && $post_obj instanceof WP_Post ) {
		$tmpl = get_page_template_slug( $post_obj );
		$pslug = $post_obj->post_name;
		if ( 'template-service.php' === $tmpl ) {
			$segs = function_exists( 'anthropos_segments' ) ? anthropos_segments() : array();
			$sps  = function_exists( 'anthropos_service_pages' ) ? anthropos_service_pages() : array();
			if ( isset( $segs[ $pslug ] ) ) {
				$desc = wp_strip_all_tags( $segs[ $pslug ]['sub'] );
			} elseif ( isset( $sps[ $pslug ] ) ) {
				$desc = wp_strip_all_tags( $sps[ $pslug ]['sub'] );
			} else {
				$desc = 'Automation service pages for seven customer segments plus marketing and social media automation, pick the page built for your business.';
			}
		} elseif ( 'template-about.php' === $tmpl ) {
			$desc = 'Why Anthropos Automation builds small businesses a control room of AI agents, and how the work is done.';
		} elseif ( 'template-faq.php' === $tmpl ) {
			$desc = 'Straight answers on timelines, tools and what we actually automate, before you book a free consultation.';
		} elseif ( 'template-guides.php' === $tmpl ) {
			$desc = 'Free, practical guides on AI agents and automation for small businesses. Filter by your kind of business or the service you need.';
		}
	} elseif ( is_home() || is_front_page() ) {
		$tagline = get_bloginfo( 'description' );
		$desc = $tagline ? $tagline : 'We build small businesses a private control room: a dashboard, AI agents and a database that run the repeat work while the owner stays in charge.';
	} elseif ( is_category() || is_tag() ) {
		$desc = single_term_title( '', false ) . ', automation guides and field notes from Anthropos Automation.';
	}
	$desc = wp_trim_words( wp_strip_all_tags( $desc ), 30, '…' );
	$url  = is_singular() ? get_permalink() : ( is_front_page() ? home_url( '/' ) : home_url( add_query_arg( array() ) ) );
	$title = wp_get_document_title();
	?>
<meta name="description" content="<?php echo esc_attr( $desc ); ?>">
<link rel="canonical" href="<?php echo esc_url( $url ); ?>">
<meta property="og:type" content="<?php echo is_singular( 'post' ) ? 'article' : 'website'; ?>">
<meta property="og:title" content="<?php echo esc_attr( $title ); ?>">
<meta property="og:description" content="<?php echo esc_attr( $desc ); ?>">
<meta property="og:url" content="<?php echo esc_url( $url ); ?>">
<meta property="og:site_name" content="<?php bloginfo( 'name' ); ?>">
<meta name="twitter:card" content="summary">
<meta name="twitter:title" content="<?php echo esc_attr( $title ); ?>">
<meta name="twitter:description" content="<?php echo esc_attr( $desc ); ?>">
	<?php
}
add_action( 'wp_head', 'anthropos_document_meta', 1 );

/** Sitewide Organization schema, one JSON-LD block per page. */
function anthropos_schema_organization() {
	// The homepage prints the full Organization entity (anthropos_org_schema); every other page names the same one.
	if ( is_front_page() || is_home() ) { return; }
	$data = array(
		'@context'    => 'https://schema.org',
		'@type'       => 'Organization',
		'@id'         => home_url( '/' ) . '#org',
		'name'        => 'Anthropos Automation',
		'legalName'   => 'Anthropos Automation Service LLC',
		'url'         => home_url( '/' ),
		'description' => 'We build small businesses a private control room: a dashboard, AI agents and a database that run the repeat work while the owner stays in charge.',
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $data ) . '</script>' . "\n";
}
add_action( 'wp_head', 'anthropos_schema_organization', 2 );

/**
 * robots.txt, written in full (it replaces core's default, so there is exactly
 * one Sitemap line). Every crawler is welcome, search engines and AI answer
 * engines alike (GPTBot, OAI-SearchBot, ClaudeBot, PerplexityBot,
 * Google-Extended...), because being found and quoted is the goal (SEO, AEO,
 * GEO). Only the admin area, the login page and internal search results, which
 * are endless and thin, stay out. CSS, JS and images stay crawlable so Google
 * can render the pages.
 */
function anthropos_robots_txt( $output, $public ) {
	if ( ! $public ) { return $output; } // "Discourage search engines" is on: keep core's block.
	$home = untrailingslashit( home_url() );
	$out  = "# Anthropos Automation\n";
	$out .= "# Search engines and AI answer engines are welcome.\n";
	$out .= "# A plain map of the site for AI tools: " . $home . "/llms.txt\n\n";
	$out .= "User-agent: *\n";
	$out .= "Disallow: /wp-admin/\n";
	$out .= "Allow: /wp-admin/admin-ajax.php\n";
	$out .= "Disallow: /wp-login.php\n";
	$out .= "Disallow: /?s=\n";
	$out .= "Disallow: /search/\n";
	$out .= "Disallow: /*?replytocom=\n\n";
	$out .= "Sitemap: " . $home . "/wp-sitemap.xml\n";
	return $out;
}
add_filter( 'robots_txt', 'anthropos_robots_txt', 999, 2 );

/** The users sitemap only lists login names: no value to search, and it shows who can sign in. */
function anthropos_sitemap_no_users( $provider, $name ) {
	return 'users' === $name ? false : $provider;
}
add_filter( 'wp_sitemaps_add_provider', 'anthropos_sitemap_no_users', 10, 2 );

/**
 * The typefaces are served from this website since v6.2 (assets/fonts/), so no
 * visitor's address goes to Google for them. The text face is loaded early.
 */
function anthropos_font_preload() {
	echo '<link rel="preload" as="font" type="font/woff2" crossorigin href="' . esc_url( get_template_directory_uri() . '/assets/fonts/mona-sans-latin.woff2' ) . '">' . "\n";
}
add_action( 'wp_head', 'anthropos_font_preload', 2 );

/**
 * One-time migration: strip em-dashes (and en-dashes) from ALREADY-PUBLISHED
 * posts in the DB — the source batch files were cleaned, but seeded posts keep
 * their original content, so they need updating in place. Admin-only, chunked
 * to 25 posts per admin load (self-continues), then sets its flag and stops.
 */
function anthropos_dedash_posts() {
	if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) { return; }
	if ( get_option( 'anthropos_dedash_v1' ) ) { return; }
	global $wpdb;
	$ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_status IN ('publish','draft','pending','private') AND ( post_content LIKE '%&mdash;%' OR post_content LIKE '%&ndash;%' ) LIMIT 25" );
	if ( empty( $ids ) ) { update_option( 'anthropos_dedash_v1', 1 ); return; }
	foreach ( $ids as $id ) {
		$p = get_post( $id );
		if ( ! $p ) { continue; }
		$c = $p->post_content;
		$c = str_replace( array( ' &mdash; ', '&mdash; ', ' &mdash;', '&mdash;' ), array( ', ', ', ', ',', ',' ), $c );
		$c = str_replace( '&ndash;', '-', $c );
		$c = str_replace( array( ', ,', ',,', ' ,' ), array( ',', ',', ',' ), $c );
		wp_update_post( array( 'ID' => $id, 'post_content' => $c ) );
	}
}
add_action( 'admin_init', 'anthropos_dedash_posts' );

function anthropos_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	register_nav_menus( array( 'primary' => __( 'Primary Menu', 'anthropos' ) ) );
}
add_action( 'after_setup_theme', 'anthropos_setup' );

function anthropos_assets() {
	$dir = get_template_directory_uri();
	wp_enqueue_style(
		'anthropos-fonts',
		$dir . '/assets/css/aa-fonts.css',
		array(), ANTHROPOS_VERSION
	);
	// every page: the menu, the consultation pop-up hand-over and the contact form
	wp_enqueue_script( 'anthropos-site', $dir . '/assets/js/aa-site.js', array(), ANTHROPOS_VERSION, true );
	if ( anthropos_rd_is_new() ) {
		// pages generated by the redesign build: their own stylesheet, and for the redrawn ones
		// the page runtime and the script of that page type (plain pages need neither)
		wp_enqueue_style( 'anthropos-kit', $dir . '/assets/css/aa-kit.css', array( 'anthropos-fonts' ), ANTHROPOS_VERSION );
		wp_enqueue_style( 'anthropos-modal', $dir . '/assets/css/aa-modal.css', array( 'anthropos-kit' ), ANTHROPOS_VERSION );
		if ( ! anthropos_rd_is_plain() ) {
			wp_enqueue_script( 'anthropos-runtime', $dir . '/assets/js/aa-runtime.js', array(), ANTHROPOS_VERSION, true );
			wp_enqueue_script( 'anthropos-page', $dir . '/assets/js/aa-tpl-' . anthropos_rd_template() . '.js', array( 'anthropos-runtime' ), ANTHROPOS_VERSION, true );
		}
	} else {
		// blog, guides, FAQ, about and legal pages: the theme stylesheet and its small script
		wp_enqueue_style( 'anthropos-style', get_stylesheet_uri(), array( 'anthropos-fonts' ), ANTHROPOS_VERSION );
		wp_enqueue_script( 'anthropos-main', $dir . '/assets/js/main.js', array(), ANTHROPOS_VERSION, true );
	}
	// the header and the footer, the same on every page; loaded last so it has the final word
	wp_enqueue_style( 'anthropos-chrome', $dir . '/assets/css/aa-chrome.css', array( 'anthropos-fonts' ), ANTHROPOS_VERSION );
}
add_action( 'wp_enqueue_scripts', 'anthropos_assets' );

/**
 * One-time bootstrap: create the Services / Guides / Blog pages the menu links to,
 * and set a static front page. Runs once in admin; guarded by an option flag so it
 * fires the first time an admin loads the dashboard after this version deploys.
 */
function anthropos_bootstrap_pages() {
	if ( get_option( 'anthropos_bootstrapped_v59' ) ) { return; }
	if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) { return; }

	// Parent "Services" page (overview listing) using the service template.
	$svc = get_page_by_path( 'services' );
	if ( ! $svc ) {
		$svc_id = wp_insert_post( array(
			'post_title'  => 'Services',
			'post_name'   => 'services',
			'post_status' => 'publish',
			'post_type'   => 'page',
			'post_content'=> '',
		) );
		if ( $svc_id && ! is_wp_error( $svc_id ) ) { update_post_meta( $svc_id, '_wp_page_template', 'template-service.php' ); }
	} else {
		$svc_id = $svc->ID;
	}
	// One child page per segment: /services/{slug}/ named "Automation Service for {Segment}".
	if ( $svc_id && ! is_wp_error( $svc_id ) && function_exists( 'anthropos_segments' ) ) {
		foreach ( anthropos_segments() as $slug => $seg ) {
			if ( get_page_by_path( 'services/' . $slug ) ) { continue; }
			$cid = wp_insert_post( array(
				'post_title'  => wp_specialchars_decode( $seg['title'] ),
				'post_name'   => $slug,
				'post_status' => 'publish',
				'post_type'   => 'page',
				'post_parent' => $svc_id,
				'post_content'=> '',
			) );
			if ( $cid && ! is_wp_error( $cid ) ) { update_post_meta( $cid, '_wp_page_template', 'template-service.php' ); }
		}
	}
	// Standalone service pages: Marketing Automation &amp; Social Media Automation.
	if ( function_exists( 'anthropos_service_pages' ) ) {
		foreach ( anthropos_service_pages() as $sslug => $sp ) {
			if ( get_page_by_path( $sslug ) ) { continue; }
			$spid = wp_insert_post( array(
				'post_title'  => wp_specialchars_decode( $sp['title'] ),
				'post_name'   => $sslug,
				'post_status' => 'publish',
				'post_type'   => 'page',
				'post_content'=> '',
			) );
			if ( $spid && ! is_wp_error( $spid ) ) { update_post_meta( $spid, '_wp_page_template', 'template-service.php' ); }
		}
	}
	// About page (Our Company / Vision / Team, designed with 3D).
	if ( ! get_page_by_path( 'about' ) ) {
		$aid = wp_insert_post( array( 'post_title' => 'About Us', 'post_name' => 'about', 'post_status' => 'publish', 'post_type' => 'page', 'post_content' => '' ) );
		if ( $aid && ! is_wp_error( $aid ) ) { update_post_meta( $aid, '_wp_page_template', 'template-about.php' ); }
	}
	// FAQ page (segmented master FAQ).
	if ( ! get_page_by_path( 'faq' ) ) {
		$fid = wp_insert_post( array( 'post_title' => 'FAQ', 'post_name' => 'faq', 'post_status' => 'publish', 'post_type' => 'page', 'post_content' => '' ) );
		if ( $fid && ! is_wp_error( $fid ) ) { update_post_meta( $fid, '_wp_page_template', 'template-faq.php' ); }
	}
	// Legal / policy pages. Launch-quality copy; only the bracketed [ ] legal-identity
	// fields need completing by the founder. Existing pages are UPDATED, not skipped.
	$legal = array(
		'privacy-policy' => array(
			'Privacy Policy',
			'<p><i>Last updated: July 2026.</i></p>'
			. '<p>Anthropos Automation Service LLC ("we", "us", "our") is committed to protecting your personal data. This policy explains what we collect, why, how we keep it safe, and the rights you have under the EU General Data Protection Regulation (GDPR).</p>'
			. '<h2>1. Who is responsible</h2><p>The controller responsible for your data is:<br>Anthropos Automation Service LLC<br>1309 Coffeen Avenue STE 1200<br>Sheridan, Wyoming 82801<br>United States<br>Email: contact@anthropos-automation.com</p><p>Full legal and contact details are in our <a href="/imprint/">Imprint</a>.</p>'
			. '<h2>2. What we collect and why</h2>'
			. '<p><b>Consultation form.</b> When you book a consultation you give us your name, email address, phone number (optional), business name (optional), your multiple-choice answers, any notes you add, and an optional file (JPEG or PDF, up to 2&nbsp;MB). We use this only to understand your enquiry, prepare for our conversation and reply to you.</p>'
			. '<p><b>Booking &amp; scheduling.</b> When you choose a time slot, our scheduling provider processes your name, email and timezone to create the appointment and send confirmations. It detects your timezone automatically so times appear in your own local time.</p>'
			. '<p><b>Server logs.</b> Our hosting provider automatically records technical data such as your IP address, browser type and the time of your visit, to keep the site secure and running.</p>'
			. '<p><b>WhatsApp.</b> If you choose to message us on WhatsApp, your message and number are processed by WhatsApp / Meta under their own terms.</p>'
			. '<h2>3. Legal basis</h2><p>We process consultation data on the basis of your consent and to take steps at your request before entering into a contract (Art. 6(1)(a) and (b) GDPR). We process server logs on the basis of our legitimate interest in a secure, functioning website (Art. 6(1)(f) GDPR).</p>'
			. '<h2>4. Cookies &amp; analytics</h2><p>This website uses cookies that are necessary for it to function, and, where you consent, Google Analytics (loaded through Google Tag Manager) to understand how visitors use the site so we can improve it. Analytics cookies are only set with your consent, which you can decline or withdraw at any time. We do not use advertising cookies. For the full list of the specific cookies we use and how to change your choice, see our <a href="/cookie-policy/">Cookie Policy</a>.</p>'
			. '<h2>5. Who we share it with</h2><p>We never sell your data. We share it only with the providers that help us operate, our hosting provider, our email provider and our scheduling provider, and only as far as needed to reply to you. Where a provider is based outside the EU, the transfer is covered by appropriate safeguards such as the EU Standard Contractual Clauses.</p>'
			. '<h2>6. How long we keep it</h2><p>We keep your enquiry only as long as we need it to deal with your request and for any period required by law, after which it is deleted. You can ask us to delete it sooner at any time.</p>'
			. '<h2>7. Your rights</h2><p>You have the right to access, correct, delete, restrict or port your data, to object to processing, and to withdraw consent at any time. To exercise any of these, email contact@anthropos-automation.com. You also have the right to lodge a complaint with a data-protection supervisory authority.</p>'
			. '<h2>8. Changes</h2><p>We may update this policy as our services grow. The current version always appears on this page.</p>',
		),
		'terms' => array(
			'Terms of Service',
			'<p><i>Last updated: July 2026. Please complete the bracketed [ ] details before public launch.</i></p>'
			. '<p>These terms govern your use of this website and any free consultation you book with Anthropos Automation Service. By using this site, you agree to them.</p>'
			. '<h2>1. The consultation</h2><p>Booking a consultation is free and places you under no obligation. It is a conversation about your business, not a binding order. Any work we go on to do for you is agreed separately, in writing, before it begins.</p>'
			. '<h2>2. Engagements and ownership</h2><p>If you decide to work with us, the scope, timeline and terms are set out in a separate written agreement. Any website, workflow or automation we build for you is built on your own accounts and handed over to you, so you own it in full.</p>'
			. '<h2>3. No professional advice</h2><p>The articles, guides and other information on this website are provided for general guidance only. They are not legal, financial, medical or other professional advice, and should not be relied on as a substitute for advice from a qualified professional.</p>'
			. '<h2>4. Intellectual property</h2><p>The content, design and code of this website belong to Anthropos Automation Service unless stated otherwise. You may not copy or reuse them without our permission.</p>'
			. '<h2>5. External links</h2><p>Where we link to other websites, we are not responsible for their content or their privacy practices.</p>'
			. '<h2>6. Liability</h2><p>To the extent permitted by law, we are not liable for any loss arising from your use of this website. Nothing in these terms limits any liability that cannot be limited by law.</p>'
			. '<h2>7. Governing law</h2><p>These terms are governed by the laws of the State of Wyoming, United States, without regard to its conflict-of-law rules, unless mandatory consumer law in your country of residence provides otherwise.</p>'
			. '<h2>8. Contact</h2><p>Questions about these terms? Email contact@anthropos-automation.com.</p>',
		),
		'imprint' => array(
			'Imprint',
			'<p><i>Last updated: July 2026.</i></p>'
			. '<h2>Business</h2><p>Anthropos Automation Service LLC<br>1309 Coffeen Avenue STE 1200<br>Sheridan, Wyoming 82801<br>United States</p>'
			. '<h2>Represented by</h2><p>Murtuja Hasan, Managing Member</p>'
			. '<h2>Contact</h2><p>Email: contact@anthropos-automation.com</p>'
			. '<h2>US tax identification (EIN)</h2><p>Employer Identification Number (EIN): pending &mdash; to be added here once issued by the IRS.</p>'
			. '<h2>Company form &amp; registration</h2><p>Anthropos Automation Service LLC is a Limited Liability Company (LLC) formed under the laws of the State of Wyoming, United States.</p>'
			. '<h2>Responsible for content</h2><p>Murtuja Hasan, at the address above.</p>'
			. '<h2>EU dispute resolution</h2><p>The European Commission provides a platform for online dispute resolution: <a href="https://ec.europa.eu/consumers/odr/" target="_blank" rel="noopener">https://ec.europa.eu/consumers/odr/</a>. We are not obliged, and not willing, to take part in dispute-resolution proceedings before a consumer arbitration board.</p>'
			. '<h2>Liability for content and links</h2><p>We take great care with the content of this website but cannot guarantee it is always accurate or complete. We are not responsible for the content of external websites we link to; responsibility lies with their operators.</p>',
		),
		'cookie-policy' => array(
			'Cookie Policy',
			'<p><i>Last updated: July 2026.</i></p>'
			. '<p>This Cookie Policy explains how Anthropos Automation Service LLC uses cookies and similar technologies on this website, and how you can control them. For how we handle personal data more broadly, see our <a href="/privacy-policy/">Privacy Policy</a>.</p>'
			. '<h2>What are cookies?</h2><p>Cookies are small text files a website stores in your browser. Some are needed for the site to work; others help us understand how it is used. We also use your browser&rsquo;s local storage to remember your cookie choice.</p>'
			. '<h2>Cookies we use</h2>'
			. '<p><b>Strictly necessary.</b> We store your cookie choice in your browser under the name <code>aa_consent</code> so we can respect it and not ask again on every visit. This is not used for tracking.</p>'
			. '<p><b>Analytics and ad measurement (only with your consent).</b> When you click &ldquo;Accept&rdquo;, Google Analytics 4 is loaded and sets cookies such as <code>_ga</code> and <code>_ga_&lt;id&gt;</code> to measure how visitors use the site, and Google Ads measurement sets <code>_gcl_au</code> (and <code>_gcl_aw</code> if you came from one of our ads) to tell us whether an ad click led to an enquiry. Google Tag Manager is loaded at the same moment and sets no cookies of its own. Until you consent, none of them is loaded. If you later click &ldquo;Decline&rdquo;, these cookies are removed. We do not use cookies to show you personalised ads.</p>'
			. '<h2>How we ask for consent</h2><p>On your first visit a banner asks whether you accept analytics and ad measurement cookies. Nothing beyond the strictly necessary is set unless you click Accept, and declining does not affect how the site works.</p>'
			. '<h2>How to change your choice</h2><p>You can reopen the banner any time with the &ldquo;Cookie Settings&rdquo; link in the footer and choose again, or clear cookies and site data in your browser settings.</p>'
			. '<h2>Third-party information</h2><p>Google Analytics, Google Ads and Google Tag Manager are provided by Google. See how Google uses data at <a href="https://policies.google.com/privacy" target="_blank" rel="noopener">policies.google.com/privacy</a>.</p>',
		),
	);
	foreach ( $legal as $lslug => $ldata ) {
		$existing = get_page_by_path( $lslug );
		if ( $existing ) {
			wp_update_post( array( 'ID' => $existing->ID, 'post_title' => $ldata[0], 'post_content' => $ldata[1] ) );
		} else {
			wp_insert_post( array( 'post_title' => $ldata[0], 'post_name' => $lslug, 'post_status' => 'publish', 'post_type' => 'page', 'post_content' => $ldata[1] ) );
		}
	}
	// Guides library landing (linked from inside service pages, not the header).
	$gpg = get_page_by_path( 'guides' );
	if ( ! $gpg ) {
		$gid = wp_insert_post( array( 'post_title' => 'Guides', 'post_name' => 'guides', 'post_status' => 'publish', 'post_type' => 'page', 'post_content' => '' ) );
	} else {
		$gid = $gpg->ID;
	}
	if ( $gid && ! is_wp_error( $gid ) ) { update_post_meta( $gid, '_wp_page_template', 'template-guides.php' ); }
	// Blog page (posts page).
	$blog = get_page_by_path( 'blog' );
	if ( ! $blog ) {
		$blog_id = wp_insert_post( array( 'post_title' => 'Blog', 'post_name' => 'blog', 'post_status' => 'publish', 'post_type' => 'page', 'post_content' => '' ) );
	} else {
		$blog_id = $blog->ID;
	}
	// Home page + static front.
	$home = get_page_by_path( 'home' );
	if ( ! $home ) {
		$home_id = wp_insert_post( array( 'post_title' => 'Home', 'post_name' => 'home', 'post_status' => 'publish', 'post_type' => 'page', 'post_content' => '' ) );
	} else {
		$home_id = $home->ID;
	}
	if ( $home_id && ! is_wp_error( $home_id ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $home_id );
	}
	if ( $blog_id && ! is_wp_error( $blog_id ) ) {
		update_option( 'page_for_posts', $blog_id );
	}
	// Flush permalinks so the new /services/{slug}/ URLs resolve.
	flush_rewrite_rules();
	update_option( 'anthropos_bootstrapped_v59', 1 );
}
add_action( 'admin_init', 'anthropos_bootstrap_pages' );

/**
 * Seed real content: 7 segment categories + 6 service tags + ao_type terms
 * (guide/blog), then 18 real posts (9 guides + 9 blog articles) from
 * inc/content-seed.php. Guarded independently of page bootstrap so future
 * content batches can bump this flag without re-running page creation.
 */
function anthropos_seed_content() {
	if ( get_option( 'anthropos_content_seeded_v23' ) ) { return; }
	if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) { return; }
	if ( ! function_exists( 'anthropos_seed_posts' ) ) { return; }

	// Segment categories, slugs match anthropos_segments() keys exactly.
	if ( function_exists( 'anthropos_segments' ) ) {
		foreach ( anthropos_segments() as $slug => $seg ) {
			if ( ! term_exists( $slug, 'category' ) ) {
				wp_insert_term( wp_specialchars_decode( $seg['label'] ), 'category', array( 'slug' => $slug ) );
			}
		}
	}
	// Business Launch is a standalone service (not one of the 7 segments) but still
	// needs a category so its guides/blogs file and filter correctly.
	if ( ! term_exists( 'business-launch', 'category' ) ) {
		wp_insert_term( 'Business Launch', 'category', array( 'slug' => 'business-launch' ) );
	}
	// Service tags, slugs match anthropos_service_tags() keys exactly.
	foreach ( anthropos_service_tags() as $slug => $label ) {
		if ( ! term_exists( $slug, 'post_tag' ) ) {
			wp_insert_term( $label, 'post_tag', array( 'slug' => $slug ) );
		}
	}
	// ao_type terms.
	foreach ( array( 'guide' => 'Guide', 'blog' => 'Blog' ) as $slug => $label ) {
		if ( ! term_exists( $slug, 'ao_type' ) ) {
			wp_insert_term( $label, 'ao_type', array( 'slug' => $slug ) );
		}
	}

	$seed_posts = anthropos_seed_posts();
	if ( function_exists( 'anthropos_seed_posts_batch2' ) ) {
		$seed_posts = array_merge( $seed_posts, anthropos_seed_posts_batch2() );
	}
	if ( function_exists( 'anthropos_seed_posts_batch3' ) ) {
		$seed_posts = array_merge( $seed_posts, anthropos_seed_posts_batch3() );
	}
	if ( function_exists( 'anthropos_seed_posts_batch4' ) ) {
		$seed_posts = array_merge( $seed_posts, anthropos_seed_posts_batch4() );
	}
	if ( function_exists( 'anthropos_seed_posts_batch5' ) ) {
		$seed_posts = array_merge( $seed_posts, anthropos_seed_posts_batch5() );
	}
	if ( function_exists( 'anthropos_seed_posts_batch6' ) ) {
		$seed_posts = array_merge( $seed_posts, anthropos_seed_posts_batch6() );
	}
	if ( function_exists( 'anthropos_seed_posts_batch7' ) ) {
		$seed_posts = array_merge( $seed_posts, anthropos_seed_posts_batch7() );
	}
	if ( function_exists( 'anthropos_seed_posts_batch8' ) ) {
		$seed_posts = array_merge( $seed_posts, anthropos_seed_posts_batch8() );
	}
	if ( function_exists( 'anthropos_seed_posts_batch9' ) ) {
		$seed_posts = array_merge( $seed_posts, anthropos_seed_posts_batch9() );
	}
	if ( function_exists( 'anthropos_seed_posts_batch10' ) ) {
		$seed_posts = array_merge( $seed_posts, anthropos_seed_posts_batch10() );
	}
	if ( function_exists( 'anthropos_seed_posts_batch11' ) ) {
		$seed_posts = array_merge( $seed_posts, anthropos_seed_posts_batch11() );
	}
	if ( function_exists( 'anthropos_seed_posts_batch12' ) ) {
		$seed_posts = array_merge( $seed_posts, anthropos_seed_posts_batch12() );
	}
	if ( function_exists( 'anthropos_seed_posts_batch13' ) ) {
		$seed_posts = array_merge( $seed_posts, anthropos_seed_posts_batch13() );
	}
	if ( function_exists( 'anthropos_seed_posts_batch14' ) ) {
		$seed_posts = array_merge( $seed_posts, anthropos_seed_posts_batch14() );
	}
	if ( function_exists( 'anthropos_seed_posts_batch15' ) ) {
		$seed_posts = array_merge( $seed_posts, anthropos_seed_posts_batch15() );
	}
	if ( function_exists( 'anthropos_seed_posts_batch16' ) ) {
		$seed_posts = array_merge( $seed_posts, anthropos_seed_posts_batch16() );
	}
	if ( function_exists( 'anthropos_seed_posts_batch17' ) ) {
		$seed_posts = array_merge( $seed_posts, anthropos_seed_posts_batch17() );
	}
	if ( function_exists( 'anthropos_seed_posts_batch18' ) ) {
		$seed_posts = array_merge( $seed_posts, anthropos_seed_posts_batch18() );
	}
	if ( function_exists( 'anthropos_seed_posts_batch19' ) ) {
		$seed_posts = array_merge( $seed_posts, anthropos_seed_posts_batch19() );
	}
	if ( function_exists( 'anthropos_seed_posts_batch20' ) ) {
		$seed_posts = array_merge( $seed_posts, anthropos_seed_posts_batch20() );
	}
	if ( function_exists( 'anthropos_seed_posts_batch21' ) ) {
		$seed_posts = array_merge( $seed_posts, anthropos_seed_posts_batch21() );
	}
	if ( function_exists( 'anthropos_seed_posts_batch22' ) ) {
		$seed_posts = array_merge( $seed_posts, anthropos_seed_posts_batch22() );
	}
	if ( function_exists( 'anthropos_seed_posts_batch23' ) ) {
		$seed_posts = array_merge( $seed_posts, anthropos_seed_posts_batch23() );
	}
	$inserted = 0;
	foreach ( $seed_posts as $p ) {
		if ( $inserted >= 25 ) { return; } // chunk: continue on the next admin load so no single request is too heavy
		if ( get_page_by_path( $p['slug'], OBJECT, 'post' ) ) { continue; }
		$pid = wp_insert_post( array(
			'post_title'   => $p['title'],
			'post_name'    => $p['slug'],
			'post_status'  => 'publish',
			'post_type'    => 'post',
			'post_content' => anthropos_localize_links( $p['content'] ),
		) );
		if ( ! $pid || is_wp_error( $pid ) ) { continue; }
		$inserted++;
		if ( ! empty( $p['cat'] ) ) {
			$cat_term = get_term_by( 'slug', $p['cat'], 'category' );
			if ( $cat_term ) { wp_set_post_categories( $pid, array( $cat_term->term_id ) ); }
		}
		if ( ! empty( $p['tags'] ) ) {
			$tag_ids = array();
			foreach ( $p['tags'] as $tag_slug ) {
				$tag_term = get_term_by( 'slug', $tag_slug, 'post_tag' );
				if ( $tag_term ) { $tag_ids[] = $tag_term->term_id; }
			}
			if ( $tag_ids ) { wp_set_post_terms( $pid, $tag_ids, 'post_tag' ); }
		}
		wp_set_object_terms( $pid, $p['type'], 'ao_type' );
	}
	update_option( 'anthropos_content_seeded_v23', 1 );
}
add_action( 'admin_init', 'anthropos_seed_content', 20 );

/**
 * One-time: retire the old generic guide/blog library (batches 1-3) by moving
 * those posts to draft, so only the new-style content (batches 4-9) is shown.
 * Reversible, nothing is deleted. Service-page guide cards fall back to the
 * guides library automatically for any slug that is no longer published.
 */
function anthropos_retire_old_content() {
	if ( get_option( 'anthropos_old_retired_v1' ) ) { return; }
	if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) { return; }
	$old = array();
	if ( function_exists( 'anthropos_seed_posts' ) )        { $old = array_merge( $old, anthropos_seed_posts() ); }
	if ( function_exists( 'anthropos_seed_posts_batch2' ) ) { $old = array_merge( $old, anthropos_seed_posts_batch2() ); }
	if ( function_exists( 'anthropos_seed_posts_batch3' ) ) { $old = array_merge( $old, anthropos_seed_posts_batch3() ); }
	if ( ! $old ) { return; }
	$done = 0;
	foreach ( $old as $p ) {
		if ( $done >= 25 ) { return; } // chunk: continue on the next admin load so no single request is too heavy
		if ( empty( $p['slug'] ) ) { continue; }
		$post = get_page_by_path( $p['slug'], OBJECT, 'post' );
		if ( $post && 'publish' === $post->post_status ) {
			wp_update_post( array( 'ID' => $post->ID, 'post_status' => 'draft' ) );
			$done++;
		}
	}
	update_option( 'anthropos_old_retired_v1', 1 );
}
add_action( 'admin_init', 'anthropos_retire_old_content', 22 );

/**
 * One-time migration: localize root-relative links in posts seeded before
 * anthropos_localize_links() existed, so already-published articles get the
 * same fix as newly-seeded ones without re-running the whole seed process.
 */
function anthropos_migrate_localize_links() {
	if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) { return; }
	if ( get_option( 'anthropos_links_localized_v1' ) ) { return; }
	$posts = get_posts( array( 'post_type' => 'post', 'posts_per_page' => -1, 'post_status' => 'publish' ) );
	foreach ( $posts as $post ) {
		if ( false === strpos( $post->post_content, 'href="/' ) ) { continue; }
		wp_update_post( array( 'ID' => $post->ID, 'post_content' => anthropos_localize_links( $post->post_content ) ) );
	}
	update_option( 'anthropos_links_localized_v1', 1 );
}
add_action( 'admin_init', 'anthropos_migrate_localize_links', 21 );

/**
 * One-time site settings for v6.3.0, approved by the owner on 2026-12-17:
 * 1. Turn off the Hostinger Tools llms.txt generator and remove the file it wrote,
 *    so the theme's own /llms.txt answers.
 * 2. Set the WordPress site title to "Anthropos Automation".
 * Runs once (flag option), after plugins have registered their hooks.
 */
function anthropos_once_630_settings() {
	if ( get_option( 'anthropos_once_630' ) ) {
		return;
	}
	update_option( 'anthropos_once_630', gmdate( 'c' ), false );

	$tools = get_option( 'hostinger_tools', null );
	if ( is_array( $tools ) && ! empty( $tools['enable_llms_txt'] ) ) {
		$tools['enable_llms_txt'] = false;
		update_option( 'hostinger_tools', $tools, false );
		do_action( 'hostinger_tools_settings_saved', $tools );
	}
	$file = ABSPATH . 'llms.txt';
	if ( file_exists( $file ) ) {
		$body = (string) file_get_contents( $file );
		if ( false !== strpos( $body, 'Generated by Hostinger Tools Plugin' ) ) {
			wp_delete_file( $file );
		}
	}

	if ( 'Anthropos Automation' !== get_option( 'blogname' ) ) {
		update_option( 'blogname', 'Anthropos Automation' );
	}
}
add_action( 'init', 'anthropos_once_630_settings', 99 );

/** Title separator "|" like the redrawn pages (no long dash in tab titles). */
add_filter( 'document_title_separator', function () { return '|'; } );
