<?php
/**
 * SEO sprint, approval batch 1 (19 Dec 2026): old v5 pages answer with a 301 to their v6 page,
 * "Hello world!" goes to the bin, feeds stop being advertised and are noindex,
 * and every page reports one cookie-free visit to the Campaigns app (privacy policy, section 2).
 * Source of the map: anthropos-seo/research/redirect-map.csv. /about/ goes home (founder's call, 19 Dec 2026).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Old address (no slashes) => new address. Permanent: these pages are gone for good. */
function anthropos_seo_moved() {
	return array(
		'what-we-do'                                => 'services',
		'what-we-do/website-layer'                  => 'services/website-automation',
		'what-we-do/automation-layer'               => 'services',
		'what-we-do/lead-tracking'                  => 'services/live-google-tracking',
		'how-it-works'                              => 'services',
		'results'                                   => '',
		'about'                                     => '',
		'free-audit'                                => 'contact',
		'stories'                                   => 'blog',
		'regulated-professionals'                   => 'industries/law-firms',
		'regulated-professionals/lawyers'           => 'industries/law-firms',
		'regulated-professionals/financial-advisors' => 'industries/tax-advisers',
		'regulated-professionals/tax-consultants'   => 'industries/tax-advisers',
		'medical-professionals'                     => 'industries/medical-practices',
		'medical-professionals/doctors'             => 'industries/medical-practices',
		'medical-professionals/dentists'            => 'industries/medical-practices',
		'medical-professionals/therapists'          => 'industries/medical-practices',
		'ecommerce-retail'                          => 'industries/online-shops',
		'ecommerce-retail/shopify-stores'           => 'industries/online-shops',
		'ecommerce-retail/multichannel-sellers'     => 'industries/online-shops',
		'service-professionals'                     => 'services',
		'service-professionals/home-services'       => 'services',
		'service-professionals/personal-trainers'   => 'services',
		'service-professionals/business-consultants' => 'services',
		'freelancers-agencies'                      => 'industries/marketing-teams',
		'freelancers-agencies/designers-developers' => 'industries/marketing-teams',
		'freelancers-agencies/marketing-agencies'   => 'industries/marketing-teams',
		'creators-coaches'                          => 'industries/content-creators',
		'creators-coaches/course-creators'          => 'industries/content-creators',
		'creators-coaches/newsletter-writers'       => 'industries/content-creators',
		'b2b-providers'                             => 'services',
		'b2b-providers/saas-implementation'         => 'services',
	);
}

function anthropos_seo_redirect() {
	if ( is_admin() || ! function_exists( 'anthropos_rd_path' ) ) { return; }
	$moved = anthropos_seo_moved();
	$path  = anthropos_rd_path();
	if ( '' !== $path && isset( $moved[ $path ] ) ) {
		$to = '' === $moved[ $path ] ? home_url( '/' ) : home_url( '/' . $moved[ $path ] . '/' );
		wp_safe_redirect( $to, 301, 'Anthropos' );
		exit;
	}
}
add_action( 'template_redirect', 'anthropos_seo_redirect', 0 );

/** Moved pages leave the sitemap. */
function anthropos_seo_sitemap_skip( $args, $post_type ) {
	if ( 'page' !== $post_type ) { return $args; }
	$skip = array();
	foreach ( array_keys( anthropos_seo_moved() ) as $path ) {
		$found = get_page_by_path( $path );
		if ( $found ) { $skip[] = (int) $found->ID; }
	}
	if ( $skip ) {
		$args['post__not_in'] = isset( $args['post__not_in'] ) ? array_merge( (array) $args['post__not_in'], $skip ) : $skip;
	}
	return $args;
}
add_filter( 'wp_sitemaps_posts_query_args', 'anthropos_seo_sitemap_skip', 11, 2 );

/** "Hello world!" to the bin, once. The bin keeps it for 30 days, so it can be restored. */
function anthropos_seo_bin_hello() {
	if ( get_option( 'anthropos_hello_binned' ) ) { return; }
	$post = get_page_by_path( 'hello-world', OBJECT, 'post' );
	if ( $post && 'publish' === $post->post_status ) {
		wp_trash_post( $post->ID );
	}
	update_option( 'anthropos_hello_binned', gmdate( 'c' ), true );
}
add_action( 'init', 'anthropos_seo_bin_hello', 20 );

/** Feeds: not advertised in the page head, and never indexed. */
remove_action( 'wp_head', 'feed_links', 2 );
remove_action( 'wp_head', 'feed_links_extra', 3 );
function anthropos_seo_feed_noindex() {
	if ( is_feed() && ! headers_sent() ) {
		header( 'X-Robots-Tag: noindex, follow', true );
	}
}
add_action( 'template_redirect', 'anthropos_seo_feed_noindex', 0 );

/** One cookie-free visit report per page view, to our own Campaigns app. Logged-in editors are not counted. */
function anthropos_seo_counter() {
	if ( is_user_logged_in() || is_preview() || is_feed() ) { return; }
	?>
<script>(function(){try{if(navigator.webdriver)return;var q=new URLSearchParams(location.search),b=JSON.stringify({p:location.pathname,r:document.referrer,u:q.get('utm_source')||''}),e='https://campaigns.anthropos-automation.com/hit';if(navigator.sendBeacon){navigator.sendBeacon(e,new Blob([b],{type:'text/plain'}));}else{fetch(e,{method:'POST',body:b,keepalive:true,mode:'no-cors'});}}catch(x){}})();</script>
	<?php
}
add_action( 'wp_footer', 'anthropos_seo_counter', 30 );
