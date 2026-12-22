<?php
/**
 * Analytics: Consent Mode v2 + Google Analytics 4 and Google Ads conversion
 * measurement (both loaded directly) + Google Tag Manager, all consent-gated for GDPR.
 *
 * Google Ads (AW-18347411898, account anthropos-automation.com) gets one conversion,
 * "Consultation request", sent when a consultation or the contact form is sent.
 * Consent covers ad measurement (ad_storage, ad_user_data) only: ad_personalization
 * stays denied, so no remarketing audiences are built from this site.
 *
 * GA4 (G-4EVZC2JPF4) is loaded directly here via gtag so it works with no
 * action needed inside the GTM dashboard. GTM (GTM-KC7T4325) is also present
 * for future tag management. IMPORTANT: because GA4 is loaded here directly,
 * do NOT also add a GA4 tag inside GTM, that would double-count.
 *
 * Nothing is loaded from Google until the visitor accepts the cookie banner
 * (v6.1): Consent Mode defaults to 'denied', and the GA4 and GTM scripts are
 * only added to the page by aaLoadTags(), which runs on Accept or when an
 * earlier Accept is remembered. A visitor who declines sends Google nothing.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** GTM container ID (filterable; '' to disable GTM). */
function anthropos_gtm_id() {
	return apply_filters( 'anthropos_gtm_id', 'GTM-KC7T4325' );
}

/** Google Ads tag ID (filterable; '' to disable Ads conversion measurement). */
function anthropos_ads_id() {
	return apply_filters( 'anthropos_ads_id', 'AW-18347411898' );
}

/** Label of the Google Ads conversion "Consultation request". */
function anthropos_ads_lead_label() {
	return apply_filters( 'anthropos_ads_lead_label', 'mXf3CKWsgtAdELqT3axE' );
}

/** GA4 measurement ID (filterable; '' to disable GA4). */
function anthropos_ga4_id() {
	return apply_filters( 'anthropos_ga4_id', 'G-4EVZC2JPF4' );
}

/** True if any tracking is configured. */
function anthropos_tracking_on() {
	return '' !== trim( (string) anthropos_gtm_id() ) || '' !== trim( (string) anthropos_ga4_id() );
}

/** Consent Mode default + GA4 + GTM loaders, printed high in <head>. */
function anthropos_gtm_head() {
	$gtm = trim( (string) anthropos_gtm_id() );
	$ga4 = trim( (string) anthropos_ga4_id() );
	$ads = trim( (string) anthropos_ads_id() );
	$lab = trim( (string) anthropos_ads_lead_label() );
	if ( '' === $gtm && '' === $ga4 ) { return; }
	?>
<!-- Consent Mode v2: deny analytics/ads until the visitor consents (GDPR) -->
<script>
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('consent','default',{
  ad_storage:'denied', ad_user_data:'denied', ad_personalization:'denied',
  analytics_storage:'denied', wait_for_update:500
});
// Google Analytics 4, Google Ads and Google Tag Manager: added to the page only after consent.
// The consent covers measurement; ad_personalization stays denied (no remarketing).
window.aaLoadTags = function(){
  gtag('consent','update',{analytics_storage:'granted', ad_storage:'granted', ad_user_data:'granted'});
  if (window.aaTagsOn) { return; }
  window.aaTagsOn = true;
  var ga4 = '<?php echo esc_js( $ga4 ); ?>', ads = '<?php echo esc_js( $ads ); ?>', gtm = '<?php echo esc_js( $gtm ); ?>', s;
  if (ga4 || ads) {
    s = document.createElement('script'); s.async = true;
    s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(ga4 || ads);
    document.head.appendChild(s);
    gtag('js', new Date());
    if (ga4) { gtag('config', ga4); }
    if (ads) { gtag('config', ads); }
  }
  if (gtm) {
    window.dataLayer.push({'gtm.start': new Date().getTime(), event: 'gtm.js'});
    s = document.createElement('script'); s.async = true;
    s.src = 'https://www.googletagmanager.com/gtm.js?id=' + encodeURIComponent(gtm);
    document.head.appendChild(s);
  }
};
// 'all' = analytics and ad measurement (v6.5). An older 'granted' covered analytics only,
// so it loads nothing and the banner asks again.
try{ if(localStorage.getItem('aa_consent')==='all'){ window.aaLoadTags(); } }catch(e){}
// One way to send an event, sent straight to GA4 and only after consent. Nothing is
// queued before consent, so a visitor who declines sends Google nothing at all.
window.aaTrack = function(name, params){
  if (!window.aaTagsOn) { return; }
  try{ gtag('event', name, params || {}); }catch(e){}
};
// The Google Ads conversion "Consultation request" (counted once per ad click in Google Ads).
window.aaAdsLead = function(){
  var ads = '<?php echo esc_js( $ads ); ?>', lab = '<?php echo esc_js( $lab ); ?>';
  if (!window.aaTagsOn || !ads || !lab) { return; }
  try{ gtag('event', 'conversion', { send_to: ads + '/' + lab }); }catch(e){}
};
</script>
	<?php
}
add_action( 'wp_head', 'anthropos_gtm_head', 1 );

/** GTM <noscript> fallback, printed immediately after <body>. */
function anthropos_gtm_body() {
	$id = trim( (string) anthropos_gtm_id() );
	if ( '' === $id ) { return; }
	?>
<!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?php echo esc_attr( $id ); ?>"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->
	<?php
}
// Not hooked since v6.1: this frame would load Google Tag Manager for visitors without
// JavaScript, who cannot be asked for consent.

/**
 * Conversion events, sent to GA4 by aaTrack() (consent first, see the head script).
 * Mark generate_lead as a key event in GA4. Do not add GA4 tags for these events
 * inside Tag Manager: GA4 already receives them here and would count them twice.
 *
 * Each generate_lead also sends the Google Ads conversion "Consultation request" (aaAdsLead).
 *
 *   generate_lead       a consultation was sent (form: consultation, with pack and problem),
 *                       or the contact form was sent (form: contact), or the service book was requested
 *                       (form: service_book; GA4 only, no Google Ads conversion until the owner decides)
 *   sign_up             the newsletter form was sent (method: newsletter)
 *   consultation_opened the consultation pop-up opened (source: where it was opened from)
 *   consultation_step   a step of the pop-up was reached (step: 1 to 4)
 *   whatsapp_click, phone_click, email_click   a contact link was clicked (location: header, footer, page)
 */
function anthropos_gtm_events() {
	if ( ! anthropos_tracking_on() ) { return; }
	?>
<script>
(function(){
  var T = function(n,p){ if(window.aaTrack){ window.aaTrack(n,p); } };
  var q; try{ q = new URLSearchParams(location.search); }catch(e){ q = null; }
  if (q && q.get('consult') === 'sent') {
    var lead = {}; try{ lead = JSON.parse(sessionStorage.getItem('aa_lead') || '{}'); sessionStorage.removeItem('aa_lead'); }catch(e){}
    T('generate_lead', { form: 'consultation', pack: lead.pack || 'none', problem: lead.problem || 'none' });
    if (window.aaAdsLead) { window.aaAdsLead(); }
  }
  if (q && q.get('sent') === '1' && /\/contact\/?$/.test(location.pathname)) {
    T('generate_lead', { form: 'contact' });
    if (window.aaAdsLead) { window.aaAdsLead(); }
  }
  if (q && q.get('book') === 'sent' && /\/service-book\/?$/.test(location.pathname)) {
    T('generate_lead', { form: 'service_book' });
  }
  if (q && q.get('nl') === 'ok') { T('sign_up', { method: 'newsletter' }); }
  document.addEventListener('click', function(e){
    var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
    if (!a) { return; }
    var h = a.getAttribute('href') || '', name = '';
    if (/^https:\/\/(wa\.me|api\.whatsapp\.com)\//i.test(h)) { name = 'whatsapp_click'; }
    else if (/^tel:/i.test(h)) { name = 'phone_click'; }
    else if (/^mailto:/i.test(h)) { name = 'email_click'; }
    if (!name) { return; }
    var where = a.closest('.aa-hd, header') ? 'header' : (a.closest('.aa-ft, footer') ? 'footer' : 'page');
    T(name, { location: where });
  });
})();
</script>
	<?php
}
add_action( 'wp_footer', 'anthropos_gtm_events', 20 );

/**
 * GDPR cookie-consent banner. Shows until the visitor accepts or declines; on
 * accept it grants Consent Mode analytics_storage so GA4/GTM may run. A "Cookie
 * settings" link (anywhere, via [data-cc-open]) re-opens it so consent can be
 * withdrawn as easily as it was given.
 */
function anthropos_consent_banner() {
	if ( is_admin() || ! anthropos_tracking_on() ) { return; }
	$privacy = home_url( '/privacy-policy/' );
	?>
	<div class="cc-banner" id="ccBanner" hidden role="dialog" aria-live="polite" aria-label="Cookie consent">
		<div class="cc-in">
			<p>We use cookies to run this site and, <b>only with your consent</b>, Google Analytics and Google Ads measurement, to see how the site is used and which of our ads bring enquiries. We do not use them to show you personalised ads. You can change your mind any time. See our <a href="<?php echo esc_url( $privacy ); ?>">Privacy Policy</a>.</p>
			<div class="cc-btns">
				<button type="button" class="btn btn-glass" data-cc="decline">Decline</button>
				<button type="button" class="btn btn-cta" data-cc="accept">Accept</button>
			</div>
		</div>
	</div>
	<script>
	(function(){
		var b=document.getElementById('ccBanner'); if(!b) return;
		function get(){ try{ return localStorage.getItem('aa_consent'); }catch(e){ return null; } }
		function set(v){ try{ localStorage.setItem('aa_consent',v); }catch(e){} }
		var c=get(); if(c!=='all' && c!=='denied'){ b.hidden=false; }
		document.addEventListener('click', function(e){
			var t=e.target.closest('[data-cc]');
			if(t){
				var v=t.getAttribute('data-cc');
				if(v==='accept'){ set('all'); try{ if(window.aaLoadTags){ window.aaLoadTags(); } }catch(err){} }
				else {
					set('denied');
					try{ if(window.gtag){ gtag('consent','update',{analytics_storage:'denied', ad_storage:'denied', ad_user_data:'denied'}); } }catch(err){}
					// Withdrawn consent: remove the Analytics and Google Ads cookies an earlier "accept" left behind.
					try{
						var host=location.hostname.replace(/^www\./,'');
						document.cookie.split(';').forEach(function(c){
							var n=c.split('=')[0].trim();
							if(/^_ga(_|$)|^_gid$|^_gat|^_gcl_/.test(n)){
								['', '; domain=.'+host, '; domain='+host].forEach(function(d){ document.cookie=n+'=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/'+d; });
							}
						});
					}catch(err){}
				}
				b.hidden=true;
			}
			if(e.target.closest('[data-cc-open]')){ e.preventDefault(); b.hidden=false; }
		});
	})();
	</script>
	<?php
}
add_action( 'wp_footer', 'anthropos_consent_banner', 7 );
