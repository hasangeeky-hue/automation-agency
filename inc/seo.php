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
	$moved = anthropos_seo_moved() + anthropos_seo_moved_posts() + anthropos_seo_moved_price() + anthropos_seo_moved_p1() + anthropos_seo_moved_p2();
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

/* ---------- Approval batch 2 (19 Dec 2026): post audit, research/audit/post-audit-2026-12-19.md ---------- */

/** Posts that move for good: the weaker twin of each guide/blog pair, and the 9 story pages. Old slug => new address. */
function anthropos_seo_moved_posts() {
	return array(
		'blog-b2b-onboarding'               => 'guide-b2b-onboarding',
		'blog-b2b-proposal-follow-up'       => 'guide-b2b-proposal-follow-up',
		'blog-b2b-speed-to-lead'            => 'guide-b2b-speed-to-lead',
		'blog-b2b-stalled-deals'            => 'guide-b2b-stalled-deals',
		'blog-creator-audience-to-clients'  => 'guide-creator-audience-to-clients',
		'blog-creator-course-retention'     => 'guide-creator-course-retention',
		'blog-creator-launch-follow-up'     => 'guide-creator-launch-follow-up',
		'blog-creator-repetitive-dms'       => 'guide-creator-repetitive-dms',
		'blog-ecommerce-abandoned-carts'    => 'guide-ecommerce-abandoned-carts',
		'blog-ecommerce-back-office'        => 'guide-ecommerce-back-office',
		'blog-ecommerce-repeat-customers'   => 'guide-ecommerce-repeat-customers',
		'blog-ecommerce-support-speed'      => 'guide-ecommerce-support-speed',
		'blog-freelance-lead-qualification' => 'guide-freelance-lead-qualification',
		'blog-freelance-onboarding'         => 'guide-freelance-onboarding',
		'blog-freelance-proposal-follow-up' => 'guide-freelance-proposal-follow-up',
		'blog-launch-automation-day-one'    => 'guide-launch-automation-day-one',
		'blog-launch-bank-payments'         => 'guide-launch-bank-payments',
		'blog-launch-website-brand'         => 'guide-launch-website-brand',
		'blog-medical-after-hours-booking'  => 'guide-medical-after-hours-booking',
		'blog-medical-missed-calls'         => 'guide-medical-missed-calls',
		'blog-medical-no-shows'             => 'guide-medical-no-shows',
		'blog-medical-patient-recall'       => 'guide-medical-patient-recall',
		'blog-regulated-after-hours'        => 'guide-regulated-after-hours',
		'blog-regulated-chasing-paperwork'  => 'guide-regulated-chasing-paperwork',
		'blog-regulated-client-intake'      => 'guide-regulated-client-intake',
		'blog-regulated-client-no-shows'    => 'guide-regulated-client-no-shows',
		'blog-regulated-conflict-checks'    => 'guide-regulated-conflict-checks',
		'blog-regulated-data-rekeying'      => 'guide-regulated-data-rekeying',
		'blog-regulated-deadline-tracking'  => 'guide-regulated-deadline-tracking',
		'blog-regulated-document-drafting'  => 'guide-regulated-document-drafting',
		'blog-regulated-inbox-triage'       => 'guide-regulated-inbox-triage',
		'blog-regulated-invoicing-payment'  => 'guide-regulated-invoicing-payment',
		'blog-regulated-kyc-aml'            => 'guide-regulated-kyc-aml',
		'blog-regulated-missed-calls'       => 'guide-regulated-missed-calls',
		'blog-regulated-proposal-follow-up' => 'guide-regulated-proposal-follow-up',
		'blog-regulated-repeat-questions'   => 'guide-regulated-repeat-questions',
		'blog-regulated-reviews-referrals'  => 'guide-regulated-reviews-referrals',
		'blog-regulated-scheduling'         => 'guide-regulated-scheduling',
		'blog-regulated-secure-documents'   => 'guide-regulated-secure-documents',
		'blog-regulated-status-updates'     => 'guide-regulated-status-updates',
		'blog-regulated-time-capture'       => 'guide-regulated-time-capture',
		'blog-service-booking-reminders'    => 'guide-service-booking-reminders',
		'blog-service-missed-calls-onsite'  => 'guide-service-missed-calls-onsite',
		'blog-service-quote-follow-up'      => 'guide-service-quote-follow-up',
		'blog-service-reviews-repeat'       => 'guide-service-reviews-repeat',
		'guide-freelance-late-invoices'     => 'blog-freelance-late-invoices',
		'guide-launch-company-formation'    => 'blog-launch-company-formation',
		'story-course-creators'             => 'industries/content-creators',
		'story-designers-developers'        => 'industries/marketing-teams',
		'story-doctors'                     => 'industries/medical-practices',
		'story-home-services'               => 'services',
		'story-lawyers'                     => 'industries/law-firms',
		'story-saas-implementation'         => 'services',
		'story-shopify-stores'              => 'industries/online-shops',
		'story-tax-consultants'             => 'industries/tax-advisers',
		'story-therapists'                  => 'industries/medical-practices',
	);
}

/**
 * Exact text fixes inside post content: invented "estimated X-Y%" claims rewritten without the figure,
 * and diagram labels without arrows, middle dots or capitals. Slug => array( pattern => replacement ).
 * Patterns are regular expressions; "-" in a range may be stored as a hyphen, an en dash or an entity.
 */
function anthropos_seo_content_fixes() {
	$r = '(?:-|\x{2013}|&#8211;|&ndash;)';
	return array(
		'guide-reply-comments-dms-your-voice' => array(
			'/Fast, personal replies to inbound messages can lift conversion from those contacts by an estimated 20' . $r . '30%\./u'
				=> 'Fast, personal replies keep those contacts talking to you instead of moving on to someone else.',
		),
		'guide-lead-to-nurture-handoff' => array(
			'/Businesses that follow up in minutes instead of hours often convert leads at a rate that is estimated to be 20' . $r . '40% higher\./u'
				=> 'Research published in Harvard Business Review (2011) found that online leads contacted within an hour were about seven times more likely to qualify than leads contacted later.',
		),
		'guide-multistakeholder-deal-nurture' => array(
			'/ often shortens the sales cycle by an estimated 20' . $r . '30% by removing the silent gaps\./u'
				=> ' keeps the deal moving by removing the silent gaps.',
		),
		'guide-one-trigger-every-channel' => array(
			'/Teams that automate cross-channel sending often cut campaign setup time by an estimated 30' . $r . '50%\./u'
				=> 'Teams that automate cross-channel sending set a campaign up once instead of once per channel.',
		),
		'guide-quote-to-booking-engine' => array(
			'/ often lifts the close rate by an estimated 30' . $r . '50%, purely by rescuing deals that would have gone silent\./u'
				=> ' rescues deals that would otherwise have gone silent.',
		),
		'guide-law-firm-lead-generation-automation' => array(
			'/call (?:\x{00b7}|&middot;|&#183;) form (?:\x{00b7}|&middot;|&#183;) WhatsApp/u' => 'call, form or WhatsApp',
		),
		'guide-30-day-automation-rollout' => array(
			'/WEEK 1 (?:\x{00b7}|&middot;|&#183;) MAP/u'   => 'Week 1: map',
			'/WEEK 2 (?:\x{00b7}|&middot;|&#183;) BUILD/u' => 'Week 2: build',
			'/WEEK 3 (?:\x{00b7}|&middot;|&#183;) WIRE/u'  => 'Week 3: wire',
			'/WEEK 4/u'                                      => 'Week 4',
		),
		'guide-lead-qualification-routing' => array(
			'/ (?:\x{2192}|&rarr;|&#8594;) /u' => ': ',
		),
	);
}

/**
 * Runs once, in small steps: moves the redirected posts to draft and applies the content fixes.
 * Written straight to the database, because wp_update_post() on a visitor's request would run the
 * HTML filter and strip the diagrams. The old status and content are kept in post meta for undo.
 */
function anthropos_seo_batch2_apply() {
	if ( get_option( 'anthropos_seo_batch2' ) ) { return; }
	global $wpdb;
	$work = 0;
	foreach ( array_keys( anthropos_seo_moved_posts() ) as $slug ) {
		$post = get_page_by_path( $slug, OBJECT, 'post' );
		if ( ! $post || 'publish' !== $post->post_status ) { continue; }
		if ( $work >= 20 ) { return; }
		add_post_meta( $post->ID, '_anthropos_status_before_batch2', 'publish', true );
		$wpdb->update( $wpdb->posts, array( 'post_status' => 'draft' ), array( 'ID' => $post->ID ) );
		clean_post_cache( $post->ID );
		$work++;
	}
	foreach ( anthropos_seo_content_fixes() as $slug => $fixes ) {
		$post = get_page_by_path( $slug, OBJECT, 'post' );
		if ( ! $post || get_post_meta( $post->ID, '_anthropos_content_before_batch2', true ) ) { continue; }
		if ( $work >= 20 ) { return; }
		$new = preg_replace( array_keys( $fixes ), array_values( $fixes ), $post->post_content );
		if ( null === $new || $new === $post->post_content ) { continue; }
		add_post_meta( $post->ID, '_anthropos_content_before_batch2', wp_slash( $post->post_content ), true );
		$wpdb->update( $wpdb->posts, array( 'post_content' => $new ), array( 'ID' => $post->ID ) );
		clean_post_cache( $post->ID );
		$work++;
	}
	update_option( 'anthropos_seo_batch2', gmdate( 'c' ), true );
}
add_action( 'init', 'anthropos_seo_batch2_apply', 25 );

/** Long dashes out of what readers see: a range keeps a hyphen, any other dash becomes a comma. */
function anthropos_seo_undash( $s ) {
	$d = '(?:\x{2013}|\x{2014}|&#8211;|&#8212;|&ndash;|&mdash;)';
	$s = preg_replace( '/(\d)\s*' . $d . '\s*(\d)/u', '$1-$2', (string) $s );
	$s = preg_replace( '/\s*' . $d . '\s*/u', ', ', $s );
	return str_replace( array( ', ,', ' ,', ',,' ), array( ',', ',', ',' ), $s );
}

/** Post titles: no second "| Anthropos" (it is stored in the titles), no long dashes. */
function anthropos_seo_clean_title( $title, $id = 0 ) {
	if ( is_admin() ) { return $title; }
	if ( ! $id || 'post' !== get_post_type( $id ) ) { return $title; }
	$title = preg_replace( '/\s*\|\s*Anthropos\s*$/u', '', (string) $title );
	return anthropos_seo_undash( $title );
}
add_filter( 'the_title', 'anthropos_seo_clean_title', 20, 2 );
add_filter( 'single_post_title', function ( $title, $post = null ) {
	$post = get_post( $post );
	return ( $post && 'post' === $post->post_type ) ? anthropos_seo_clean_title( $title, $post->ID ) : $title;
}, 20, 2 );

/** Post text and excerpts: no long dashes. Runs after wptexturize, which turns " - " into a dash. */
function anthropos_seo_clean_text( $text ) {
	return ( ! is_admin() && 'post' === get_post_type() ) ? anthropos_seo_undash( $text ) : $text;
}
add_filter( 'the_content', 'anthropos_seo_clean_text', 20 );
add_filter( 'get_the_excerpt', 'anthropos_seo_clean_text', 20 );

/* ---------- Approval batch 3 (19 Dec 2026): one competitor price monitoring article ---------- */

define( 'ANTHROPOS_PRICE_MAIN', 'how-online-shops-automate-competitor-price-monitoring-without-a-full-time-analyst' );
define( 'ANTHROPOS_PRICE_PRICEFY', 'pricefy-alternative-done-for-you-competitor-price-monitoring-that-follows-up-for-you' );

/** The 9 price monitoring posts merged into the main article or the Pricefy comparison. */
function anthropos_seo_moved_price() {
	return array(
		'how-automated-competitor-price-monitoring-works-for-online-shops'          => ANTHROPOS_PRICE_MAIN,
		'ecommerce-competitor-sale-monitoring-a-starter-guide-for-online-shops'     => ANTHROPOS_PRICE_MAIN,
		'ecommerce-competitor-sale-monitoring-a-practical-starter-guide'            => ANTHROPOS_PRICE_MAIN,
		'ecommerce-competitor-promotions-monitoring-a-practical-starter-guide'      => ANTHROPOS_PRICE_MAIN,
		'ecommerce-competitor-promotions-tracking-a-starter-guide-for-online-shops' => ANTHROPOS_PRICE_MAIN,
		'guide-ecommerce-competitor-price-monitoring'                               => ANTHROPOS_PRICE_MAIN,
		'guide-competitor-price-screening-247'                                      => ANTHROPOS_PRICE_MAIN,
		'blog-competitor-price-monitoring-explained'                                => ANTHROPOS_PRICE_MAIN,
		'pricefy-alternative-done-for-you-competitor-price-monitoring-that-actually-follows-up' => ANTHROPOS_PRICE_PRICEFY,
	);
}

/**
 * Runs once: new text for the main article (from redesign/posts/competitor-price-monitoring.html),
 * Pricefy's prices and rating out of the comparison, the 9 merged posts to draft.
 * Written straight to the database (see batch 2); every old title, text and excerpt is kept in post meta.
 */
function anthropos_seo_batch3_apply() {
	if ( get_option( 'anthropos_seo_batch3' ) ) { return; }
	global $wpdb;
	$now = current_time( 'mysql' );
	$gmt = current_time( 'mysql', 1 );

	$main = get_page_by_path( ANTHROPOS_PRICE_MAIN, OBJECT, 'post' );
	$file = get_template_directory() . '/redesign/posts/competitor-price-monitoring.html';
	if ( $main && ! get_post_meta( $main->ID, '_anthropos_before_batch3', true ) && is_readable( $file ) ) {
		$html = (string) file_get_contents( $file );
		if ( strlen( $html ) > 2000 ) {
			add_post_meta( $main->ID, '_anthropos_before_batch3', wp_slash( wp_json_encode( array(
				'title' => $main->post_title, 'content' => $main->post_content, 'excerpt' => $main->post_excerpt,
			) ) ), true );
			$wpdb->update( $wpdb->posts, array(
				'post_title'        => 'How online shops automate competitor price monitoring without a full-time analyst',
				'post_content'      => $html,
				'post_excerpt'      => 'How a small online shop can watch competitor prices, sales and stock automatically, set safe rules, and act within minutes, without hiring an analyst.',
				'post_modified'     => $now,
				'post_modified_gmt' => $gmt,
			), array( 'ID' => $main->ID ) );
			clean_post_cache( $main->ID );
		}
	}

	$pricefy = get_page_by_path( ANTHROPOS_PRICE_PRICEFY, OBJECT, 'post' );
	if ( $pricefy && ! get_post_meta( $pricefy->ID, '_anthropos_before_batch3', true ) ) {
		$new = preg_replace( array(
			'/\s*Based on the pricing published on their own site,.*?across 4 reviews\./su',
			'/That is the honest picture\. A small number of public reviews.*?to lean on yet\.\s*/su',
			'/<li>\s*Published prices from \$37 up to \$189\.\s*<\/li>/u',
			'/<li>\s*Google rating of 3 across 4 reviews\.\s*<\/li>/u',
		), '', $pricefy->post_content );
		if ( null !== $new && $new !== $pricefy->post_content ) {
			add_post_meta( $pricefy->ID, '_anthropos_before_batch3', wp_slash( wp_json_encode( array( 'content' => $pricefy->post_content ) ) ), true );
			$wpdb->update( $wpdb->posts, array( 'post_content' => $new, 'post_modified' => $now, 'post_modified_gmt' => $gmt ), array( 'ID' => $pricefy->ID ) );
			clean_post_cache( $pricefy->ID );
		}
	}

	foreach ( array_keys( anthropos_seo_moved_price() ) as $slug ) {
		$post = get_page_by_path( $slug, OBJECT, 'post' );
		if ( ! $post || 'publish' !== $post->post_status ) { continue; }
		add_post_meta( $post->ID, '_anthropos_status_before_batch3', 'publish', true );
		$wpdb->update( $wpdb->posts, array( 'post_status' => 'draft' ), array( 'ID' => $post->ID ) );
		clean_post_cache( $post->ID );
	}
	update_option( 'anthropos_seo_batch3', gmdate( 'c' ), true );
}
add_action( 'init', 'anthropos_seo_batch3_apply', 26 );

/** A shorter browser-tab title for the main price article than its long heading. */
add_filter( 'pre_get_document_title', function ( $title ) {
	if ( is_single( ANTHROPOS_PRICE_MAIN ) ) {
		return 'Competitor price monitoring for online shops, automated | Anthropos Automation';
	}
	return $title;
}, 30 );

/**
 * Post batch P1 (approved 25 Dec 2026): 40 thin posts (under 450 words, at most 1 impression in 3 months,
 * not indexed) move for good to the closest live page. List and reasons: anthropos-seo/research/audit/post-plan-2026-12-25.csv
 */
function anthropos_seo_moved_p1() {
	return array(
		'blog-247-monitoring-problems'                      => 'services/marketing-reports',
		'blog-ai-bot-not-about-chatting'                    => 'services',
		'blog-automation-around-your-strategy'              => 'services',
		'blog-business-model-beats-tech'                    => 'services',
		'blog-developer-cost-every-change'                  => 'services/database-automation',
		'blog-ecommerce-agency-or-automate'                 => 'industries/online-shops',
		'blog-freelance-late-invoices'                      => 'industries/marketing-teams',
		'blog-how-ai-reduces-saas-dependency'               => 'services/database-automation',
		'blog-instant-solution-not-ticket'                  => 'services',
		'blog-is-automation-right-for-my-business'          => 'services',
		'blog-is-automation-too-expensive-small-business'   => 'services',
		'blog-is-your-data-safe-automated'                  => 'services',
		'blog-one-dashboard-whole-business'                 => 'services/marketing-reports',
		'blog-optimise-business-with-ai-meaning'            => 'services',
		'blog-real-problems-with-automation'                => 'services',
		'blog-saas-dashboard-caps-strategy'                 => 'services/database-automation',
		'blog-sales-gap-margins-lose-customers'             => 'services',
		'blog-seo-agent-vs-seo-saas-tool'                   => 'services/seo-automation',
		'blog-small-leaks-that-add-up'                      => 'services',
		'blog-train-model-then-scale'                       => 'services',
		'blog-vibe-coding-vs-programmatic'                  => 'services',
		'blog-why-owners-distrust-ai'                       => 'services',
		'blog-will-ai-take-your-job-or-boring-parts'        => 'services',
		'guide-30-day-automation-rollout'                   => 'services',
		'guide-appointment-reminders-no-shows'              => 'industries/medical-practices',
		'guide-automated-review-generation'                 => 'packs/get-found',
		'guide-automated-seo-how-it-works'                  => 'services/seo-automation',
		'guide-connecting-your-business-stack'              => 'services/database-automation',
		'guide-cut-automation-running-costs'                => 'services',
		'guide-freelancer-client-onboarding-automation'     => 'industries/marketing-teams',
		'guide-lead-qualification-routing'                  => 'services',
		'guide-marketing-manager-what-to-automate'          => 'industries/marketing-teams',
		'guide-operations-audit-precise-business'           => 'services',
		'guide-reading-your-automation-reports'             => 'services/marketing-reports',
		'guide-reducing-saas-dependency'                    => 'services/database-automation',
		'guide-scattered-customer-records-database'         => 'services/database-automation',
		'guide-self-hosting-n8n-vps-safely'                 => 'services/database-automation',
		'guide-social-ad-optimisation-ai-radar'             => 'services/ad-tracking-automation',
		'guide-tax-consultant-client-onboarding'            => 'industries/tax-advisers',
		'guide-win-back-re-engagement-automation'           => 'industries/online-shops',
	);
}

/** Runs once: the 40 posts to draft, written straight to the database (see batch 2). Old status kept in post meta for undo. */
function anthropos_seo_p1_apply() {
	if ( get_option( 'anthropos_seo_p1' ) ) { return; }
	global $wpdb;
	$work = 0;
	foreach ( array_keys( anthropos_seo_moved_p1() ) as $slug ) {
		$post = get_page_by_path( $slug, OBJECT, 'post' );
		if ( ! $post || 'publish' !== $post->post_status ) { continue; }
		if ( $work >= 20 ) { return; }
		add_post_meta( $post->ID, '_anthropos_status_before_p1', 'publish', true );
		$wpdb->update( $wpdb->posts, array( 'post_status' => 'draft' ), array( 'ID' => $post->ID ) );
		clean_post_cache( $post->ID );
		$work++;
	}
	update_option( 'anthropos_seo_p1', gmdate( 'c' ), true );
}
add_action( 'init', 'anthropos_seo_p1_apply', 27 );

/** Batch P2 (approved 25 Dec 2026): 56 thin posts merged into the page or guide that covers the topic. See anthropos-seo/content/batch-P2-posts-2026-12-25.md. */
function anthropos_seo_moved_p2() {
	return array(
		'blog-config-saves-api-cost'                                                                           => 'blog-n8n-cost-own-vps-explained',
		'blog-launch-company-formation'                                                                        => 'automated-company-formation-what-founders-should-know-before-they-start',
		'blog-regulated-first-reply-wins'                                                                      => 'guide-b2b-speed-to-lead',
		'guide-auditable-ai-replies-compliant'                                                                 => 'industries/professional-services',
		'guide-b2b-onboarding'                                                                                 => 'services/email-automation',
		'guide-b2b-proposal-follow-up'                                                                         => 'guide-service-quote-follow-up',
		'guide-cohort-reminder-system'                                                                         => 'industries/content-creators',
		'guide-creator-audience-to-clients'                                                                    => 'industries/content-creators',
		'guide-creator-course-retention'                                                                       => 'industries/content-creators',
		'guide-creator-launch-follow-up'                                                                       => 'industries/content-creators',
		'guide-creator-repetitive-dms'                                                                         => 'guide-reply-comments-dms-your-voice',
		'guide-day-one-systems-setup'                                                                          => 'automated-company-formation-what-founders-should-know-before-they-start',
		'guide-ecommerce-abandoned-carts'                                                                      => 'industries/online-shops',
		'guide-ecommerce-back-office'                                                                          => 'services/ecommerce-automation',
		'guide-ecommerce-support-speed'                                                                        => 'industries/online-shops',
		'guide-followers-into-booked-calls'                                                                    => 'industries/content-creators',
		'guide-freelance-lead-qualification'                                                                   => 'services/website-automation',
		'guide-freelance-onboarding'                                                                           => 'services/email-automation',
		'guide-freelance-proposal-follow-up'                                                                   => 'guide-service-quote-follow-up',
		'guide-idea-to-inbox-lead-capture'                                                                     => 'services/website-automation',
		'guide-intake-to-invoice-one-dashboard'                                                                => 'services/database-automation',
		'guide-launch-automation-day-one'                                                                      => 'automated-company-formation-what-founders-should-know-before-they-start',
		'guide-launch-bank-payments'                                                                           => 'automated-company-formation-what-founders-should-know-before-they-start',
		'guide-launch-website-brand'                                                                           => 'services/website-in-8-hours',
		'guide-lead-to-nurture-handoff'                                                                        => 'services/email-automation',
		'guide-medical-after-hours-booking'                                                                    => 'industries/medical-practices',
		'guide-medical-no-shows'                                                                               => 'industries/medical-practices',
		'guide-medical-patient-recall'                                                                         => 'industries/medical-practices',
		'guide-multistakeholder-deal-nurture'                                                                  => 'guide-b2b-stalled-deals',
		'guide-one-trigger-every-channel'                                                                      => 'services',
		'guide-quote-to-booking-engine'                                                                        => 'guide-service-quote-follow-up',
		'guide-reactivation-sequence-appointments'                                                             => 'industries/medical-practices',
		'guide-reengage-quiet-pipeline'                                                                        => 'guide-b2b-stalled-deals',
		'guide-regulated-chasing-paperwork'                                                                    => 'industries/tax-advisers',
		'guide-regulated-client-intake'                                                                        => 'industries/law-firms',
		'guide-regulated-client-no-shows'                                                                      => 'guide-service-booking-reminders',
		'guide-regulated-deadline-tracking'                                                                    => 'industries/professional-services',
		'guide-regulated-document-drafting'                                                                    => 'industries/professional-services',
		'guide-regulated-inbox-triage'                                                                         => 'services/email-automation',
		'guide-regulated-invoicing-payment'                                                                    => 'industries/professional-services',
		'guide-regulated-missed-calls'                                                                         => 'services/call-automation',
		'guide-regulated-proposal-follow-up'                                                                   => 'guide-service-quote-follow-up',
		'guide-regulated-repeat-questions'                                                                     => 'industries/professional-services',
		'guide-regulated-reviews-referrals'                                                                    => 'guide-automated-review-requests',
		'guide-regulated-scheduling'                                                                           => 'industries/professional-services',
		'guide-regulated-secure-documents'                                                                     => 'industries/tax-advisers',
		'guide-regulated-slow-first-reply'                                                                     => 'guide-b2b-speed-to-lead',
		'guide-regulated-status-updates'                                                                       => 'industries/professional-services',
		'guide-regulated-time-capture'                                                                         => 'industries/professional-services',
		'guide-replace-developer-dependency'                                                                   => 'blog-build-automation-yourself-or-hire',
		'guide-screen-route-regulated-inquiries'                                                               => 'industries/law-firms',
		'guide-service-missed-calls-onsite'                                                                    => 'services/call-automation',
		'guide-service-reviews-repeat'                                                                         => 'guide-automated-review-requests',
		'guide-winback-repeat-customers'                                                                       => 'guide-ecommerce-repeat-customers',
		'how-small-service-businesses-can-automate-the-repetitive-work-without-a-tech-team'                    => 'services',
		'stop-losing-leads-to-slow-replies-a-practical-guide-to-whole-business-automation-for-service-firms'   => 'guide-b2b-speed-to-lead',
	);
}

/** Runs once: the 56 posts to draft, 20 per request, old status kept in post meta for undo (same as P1). */
function anthropos_seo_p2_apply() {
	if ( get_option( 'anthropos_seo_p2' ) ) { return; }
	global $wpdb;
	$work = 0;
	foreach ( array_keys( anthropos_seo_moved_p2() ) as $slug ) {
		$post = get_page_by_path( $slug, OBJECT, 'post' );
		if ( ! $post || 'publish' !== $post->post_status ) { continue; }
		if ( $work >= 20 ) { return; }
		add_post_meta( $post->ID, '_anthropos_status_before_p2', 'publish', true );
		$wpdb->update( $wpdb->posts, array( 'post_status' => 'draft' ), array( 'ID' => $post->ID ) );
		clean_post_cache( $post->ID );
		$work++;
	}
	update_option( 'anthropos_seo_p2', gmdate( 'c' ), true );
}
add_action( 'init', 'anthropos_seo_p2_apply', 28 );

/** Post batch 3 (approved 25 Dec 2026): the 5 posts kept from P2, rewritten. Text in redesign/posts/<slug>.html. */
function anthropos_seo_postbatch3() {
	return array(
		'guide-automated-review-requests' => array(
			'title'   => 'How to ask customers for Google reviews (and automate it fairly)',
			'excerpt' => 'How to ask for Google reviews: when to ask, what to say, where to find your review link, and how to automate requests without breaking Google\'s rules.',
		),
		'guide-service-quote-follow-up' => array(
			'title'   => 'How to follow up on a quote or proposal (with email templates)',
			'excerpt' => 'When to follow up on a quote, what to write in each email, when to stop, and how to automate quote follow-up so no estimate goes quiet.',
		),
		'guide-service-booking-reminders' => array(
			'title'   => 'How to reduce no-shows: appointment reminders that work (with text examples)',
			'excerpt' => 'How to reduce no-shows and late cancellations: when to send appointment reminders, text message examples, easy rescheduling and a fair cancellation policy.',
		),
		'guide-regulated-after-hours' => array(
			'title'   => 'After-hours answering for law firms: answering service, voicemail or automation?',
			'excerpt' => 'How a law firm can answer calls after hours: answering service, voicemail, text back and instant form replies compared, and what must stay with a lawyer.',
		),
		'guide-regulated-conflict-checks' => array(
			'title'   => 'How law firms run conflict checks: a practical process for small firms',
			'excerpt' => 'How a small law firm runs a conflict check: which names to collect, when to run it, what to record, and how intake automation helps without deciding.',
		),
	);
}

/** Runs once: new title, text and excerpt for the 5 posts, written straight to the database (see batch 2). The old ones are kept in post meta for undo. */
function anthropos_seo_postbatch3_apply() {
	if ( get_option( 'anthropos_seo_postbatch3' ) ) { return; }
	global $wpdb;
	$now  = current_time( 'mysql' );
	$gmt  = current_time( 'mysql', 1 );
	$done = 0;
	foreach ( anthropos_seo_postbatch3() as $slug => $m ) {
		$post = get_page_by_path( $slug, OBJECT, 'post' );
		if ( ! $post ) { continue; }
		if ( get_post_meta( $post->ID, '_anthropos_before_postbatch3', true ) ) { $done++; continue; }
		$file = get_template_directory() . '/redesign/posts/' . $slug . '.html';
		if ( ! is_readable( $file ) ) { continue; }
		$html = (string) file_get_contents( $file );
		if ( strlen( $html ) < 1500 ) { continue; }
		add_post_meta( $post->ID, '_anthropos_before_postbatch3', wp_slash( wp_json_encode( array(
			'title' => $post->post_title, 'content' => $post->post_content, 'excerpt' => $post->post_excerpt,
		) ) ), true );
		$wpdb->update( $wpdb->posts, array(
			'post_title'        => $m['title'],
			'post_content'      => $html,
			'post_excerpt'      => $m['excerpt'],
			'post_modified'     => $now,
			'post_modified_gmt' => $gmt,
		), array( 'ID' => $post->ID ) );
		clean_post_cache( $post->ID );
		$done++;
	}
	if ( $done >= count( anthropos_seo_postbatch3() ) ) { update_option( 'anthropos_seo_postbatch3', gmdate( 'c' ), true ); }
}
add_action( 'init', 'anthropos_seo_postbatch3_apply', 29 );

/**
 * Where a site path finally lands after the theme's own redirects (routes.json and the moved lists),
 * so links can point at the final address instead of one that answers 301. Returns a full URL.
 */
function anthropos_seo_final_url( $url ) {
	$home = untrailingslashit( home_url() );
	if ( 0 !== strpos( $url, $home ) ) { return $url; }
	$path  = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
	$rd    = function_exists( 'anthropos_rd_data' ) ? anthropos_rd_data() : array( 'redirects' => array() );
	$rd    = isset( $rd['redirects'] ) && is_array( $rd['redirects'] ) ? $rd['redirects'] : array();
	$moved = anthropos_seo_moved() + anthropos_seo_moved_posts() + anthropos_seo_moved_price() + anthropos_seo_moved_p1() + anthropos_seo_moved_p2();
	$seen  = array();
	for ( $i = 0; $i < 5 && ! isset( $seen[ $path ] ); $i++ ) {
		$seen[ $path ] = true;
		if ( isset( $rd[ $path ] ) )         { $path = trim( (string) $rd[ $path ], '/' ); }
		elseif ( isset( $moved[ $path ] ) ) { $path = trim( (string) $moved[ $path ], '/' ); }
		else { break; }
	}
	return '' === $path ? home_url( '/' ) : home_url( '/' . $path . '/' );
}

/**
 * Runs once (approved 25 Dec 2026): each post category is named after the page its breadcrumb links to.
 * Slugs stay, so no address changes. Two regulated posts move to a new Tax advisers category (its page lists them),
 * and three multi-category posts get one category so the renames cannot reshuffle which one shows.
 * Old names and old post categories are kept in option anthropos_seo_cats1_before for undo.
 */
function anthropos_seo_cats1_apply() {
	if ( get_option( 'anthropos_seo_cats1' ) ) { return; }
	$names = array(
		'regulated-professionals' => 'Law firms',
		'medical-professionals'   => 'Medical practices',
		'ecommerce-retail'        => 'Online shops',
		'service-professionals'   => 'Services',
		'b2b-providers'           => 'Marketing teams',
	);
	$before = array( 'names' => array(), 'posts' => array() );
	foreach ( $names as $slug => $name ) {
		$t = get_term_by( 'slug', $slug, 'category' );
		if ( ! $t ) { continue; }
		$before['names'][ $slug ] = $t->name;
		if ( $t->name !== $name ) { wp_update_term( $t->term_id, 'category', array( 'name' => $name, 'slug' => $slug ) ); }
	}
	$tax = get_term_by( 'slug', 'tax-advisers', 'category' );
	if ( ! $tax ) {
		$new = wp_insert_term( 'Tax advisers', 'category', array( 'slug' => 'tax-advisers' ) );
		$tax = is_wp_error( $new ) ? null : get_term( $new['term_id'], 'category' );
	}
	$moves = array(
		'guide-regulated-kyc-aml'       => 'tax-advisers',
		'guide-regulated-data-rekeying' => 'tax-advisers',
		'how-online-shops-automate-competitor-price-monitoring-without-a-full-time-analyst' => 'ecommerce-retail',
		'pricefy-alternative-done-for-you-competitor-price-monitoring-that-follows-up-for-you' => 'ecommerce-retail',
		'automated-company-formation-what-founders-should-know-before-they-start' => 'blog',
	);
	foreach ( $moves as $post_slug => $cat_slug ) {
		$post = get_page_by_path( $post_slug, OBJECT, 'post' );
		$cat  = get_term_by( 'slug', $cat_slug, 'category' );
		if ( ! $post || ! $cat ) { continue; }
		$before['posts'][ $post_slug ] = wp_get_post_categories( $post->ID );
		wp_set_post_categories( $post->ID, array( (int) $cat->term_id ), false );
		clean_post_cache( $post->ID );
	}
	update_option( 'anthropos_seo_cats1_before', $before, false );
	update_option( 'anthropos_seo_cats1', gmdate( 'c' ), true );
}
add_action( 'init', 'anthropos_seo_cats1_apply', 30 );
