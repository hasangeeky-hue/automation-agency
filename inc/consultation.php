<?php
/**
 * Consultation questionnaire (multiple-choice, segmentation-first) + secure
 * handler + booking step + WhatsApp button. Rendered as a POPUP MODAL so it is
 * hidden until a "Book a consultation" button is clicked. Self-contained module.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * WhatsApp number in INTERNATIONAL format, digits only (no +, spaces or dashes).
 * e.g. Germany 491701234567 . US 15551234567. Leave '' to hide the button.
 * >>> SET YOUR WHATSAPP NUMBER ON THE LINE BELOW <<<
 */
function anthropos_whatsapp_number() {
	return apply_filters( 'anthropos_whatsapp_number', '' );
}

/** Business email that consultation requests are sent to (defaults to the WP admin email). */
function anthropos_consult_email() {
	return apply_filters( 'anthropos_consult_email', get_option( 'admin_email' ) );
}

/**
 * Your online booking / scheduling link (Calendly, Cal.com, Google Appointment
 * Schedule, etc.). Customers reach it AFTER answering the questionnaire. The
 * scheduler auto-detects each visitor's timezone, so the customer books in
 * their own local time and the slot lands in YOUR Koeln calendar. Leave '' and
 * customers are told you will email them time options instead.
 * >>> PASTE YOUR BOOKING LINK BETWEEN THE QUOTES BELOW <<<
 */
function anthropos_booking_url() {
	return apply_filters( 'anthropos_booking_url', 'https://cal.com/murtuja-hasan-isbyey/30min' );
}

/** Your business timezone label, shown next to the customer's own timezone. */
function anthropos_business_tz() {
	return apply_filters( 'anthropos_business_tz', 'Koeln, Central European Time' );
}

/**
 * Optional automation webhook. Paste an n8n (or Make / Zapier) Webhook URL and
 * every lead is also sent there as clean JSON, already scored HOT/WARM/COOL,
 * so n8n can drop it straight into a Google Sheet, CRM, etc. Leave '' for
 * email only. >>> PASTE YOUR n8n WEBHOOK URL BETWEEN THE QUOTES BELOW <<<
 */
function anthropos_lead_webhook_url() {
	return apply_filters( 'anthropos_lead_webhook_url', '' );
}

/** Simple, transparent lead priority from urgency + budget-readiness. */
function anthropos_lead_score( $urgency, $budget ) {
	$u = strtolower( (string) $urgency );
	$b = strtolower( (string) $budget );
	$urgent = ( false !== strpos( $u, 'as soon' ) );
	$funded = ( false !== strpos( $b, 'real budget' ) || false !== strpos( $b, 'complete system' ) );
	if ( $urgent && $funded ) { return 'HOT'; }
	if ( false !== strpos( $u, 'just exploring' ) && ! $funded ) { return 'COOL'; }
	if ( $urgent || $funded ) { return 'WARM'; }
	return 'WARM';
}

/**
 * The questions, in four short steps. All multiple-choice, so every answer is a clean value
 * we can segment on. 'step' places a question (1 to 3, or 'more' for the optional ones on the
 * last step); 'keys' are short codes for the options, used to suggest a pack and sent to GA4
 * instead of the wording. 'type' is radio or checkbox; 'req' marks a required question.
 */
function anthropos_consultation_fields() {
	return array(
		array( 'key' => 'pain', 'type' => 'radio', 'req' => true, 'step' => 1,
			'label' => 'What is getting in your way?',
			'opts'  => array(
				'Nobody finds my business',
				'I pay for ads and cannot see what they bring',
				'I cannot answer everyone in time',
				'The back office eats my evenings',
				'I am starting out and need a website',
				'Something else',
			),
			'keys'  => array( 'found', 'ads', 'answer', 'office', 'start', 'other' ),
		),
		array( 'key' => 'goal', 'type' => 'radio', 'req' => true, 'step' => 2,
			'label' => 'What would help most?',
			'opts'  => array(
				'Quick Website: a website live in 8 hours',
				'Growth Website: a page for every service, built to be found',
				'AI Website: a website that works for you every day',
				'Get Found: on Google and in AI answers',
				'See What Your Ads Bring: tracking and plain reports',
				'Answer Every Customer: email, WhatsApp and calls',
				'Run Your Shop: orders, stock and customers',
				'Put Your AI to Work: your own AI set up for you',
				'Not sure yet, please advise me',
			),
			'keys'  => array( 'quick', 'growth', 'aiweb', 'found', 'ads', 'answer', 'shop', 'ai', 'unsure' ),
		),
		array( 'key' => 'segment', 'type' => 'radio', 'req' => true, 'step' => 3,
			'label' => 'Which best describes your business?',
			'opts'  => array(
				'Law, finance or tax practice',
				'Medical, dental or therapy practice',
				'E-commerce or retail store',
				'Home service, trade or studio',
				'Freelancer or small agency',
				'Creator, coach or course business',
				'B2B service or software provider',
				'Just starting out / something else',
			),
		),
		array( 'key' => 'size', 'type' => 'radio', 'step' => 3,
			'label' => 'How big is your business today?',
			'opts'  => array( 'Just me', '2 to 5 people', '6 to 20 people', 'More than 20 people' ),
		),
		array( 'key' => 'urgency', 'type' => 'radio', 'req' => true, 'step' => 3,
			'label' => 'How soon do you want this solved?',
			'opts'  => array( 'As soon as possible, it is costing me now', 'In the next 1 to 3 months', 'Just exploring for now' ),
		),
		array( 'key' => 'leads', 'type' => 'radio', 'step' => 'more',
			'label' => 'How many new enquiries do you get in a typical week?',
			'opts'  => array( '0 to 5', '6 to 20', '21 to 50', 'More than 50', 'Not sure' ),
		),
		array( 'key' => 'reply', 'type' => 'radio', 'step' => 'more',
			'label' => 'How fast does a new enquiry usually get a first reply?',
			'opts'  => array( 'Within minutes', 'Within a few hours', 'Same or next day', 'Sometimes days, or they slip through' ),
		),
		array( 'key' => 'website', 'type' => 'radio', 'step' => 'more',
			'label' => 'Do you already have a website?',
			'opts'  => array( 'Yes, and it works well', 'Yes, but it needs work', 'Yes, but it brings me no customers', 'No website yet' ),
		),
		array( 'key' => 'tools', 'type' => 'checkbox', 'step' => 'more',
			'label' => 'Which tools do you already use? (tick any that apply)',
			'opts'  => array(
				'Google / Gmail',
				'Microsoft / Outlook',
				'A CRM (HubSpot, Salesforce, etc.)',
				'An online store (Shopify, WooCommerce, etc.)',
				'A booking or calendar tool',
				'Mostly WhatsApp, phone or paper',
			),
		),
		array( 'key' => 'budget', 'type' => 'radio', 'step' => 'more',
			'label' => 'What kind of investment are you ready to make to fix this?',
			'opts'  => array(
				'I want the smallest first step that works',
				'I have a real budget for the right solution',
				'I want the complete system, whatever it takes',
				'I need to understand the options first',
			),
		),
		array( 'key' => 'market', 'type' => 'radio', 'step' => 'more',
			'label' => 'Which market do you serve?',
			'opts'  => array( 'United States', 'Canada', 'United Kingdom', 'Germany / EU', 'Global / multiple' ),
		),
	);
}

/** One question as a fieldset of option cards. */
function anthropos_consultation_fieldset( $f ) {
	$name = 'cf_q_' . $f['key'];
	$req  = ! empty( $f['req'] );
	$keys = isset( $f['keys'] ) ? $f['keys'] : array();
	?>
	<fieldset class="cf-mc<?php echo $req ? ' is-req' : ''; ?>" data-q="<?php echo esc_attr( $f['key'] ); ?>">
		<legend><?php echo esc_html( $f['label'] ); ?><?php echo $req ? ' <span class="cf-star">*</span>' : ''; ?></legend>
		<div class="cf-opts">
			<?php foreach ( $f['opts'] as $oi => $opt ) :
				$id  = $name . '_' . $oi;
				$key = isset( $keys[ $oi ] ) ? $keys[ $oi ] : '';
				if ( 'checkbox' === $f['type'] ) { ?>
					<label class="cf-opt" for="<?php echo esc_attr( $id ); ?>"><input id="<?php echo esc_attr( $id ); ?>" type="checkbox" name="<?php echo esc_attr( $name ); ?>[]" value="<?php echo esc_attr( $opt ); ?>"><span><?php echo esc_html( $opt ); ?></span></label>
				<?php } else { ?>
					<label class="cf-opt" for="<?php echo esc_attr( $id ); ?>"><input id="<?php echo esc_attr( $id ); ?>" type="radio" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $opt ); ?>"<?php echo $key ? ' data-key="' . esc_attr( $key ) . '"' : ''; ?><?php echo $req ? ' required' : ''; ?>><span><?php echo esc_html( $opt ); ?><?php if ( 'goal' === $f['key'] ) : ?> <em class="cw-sug" hidden>Suggested for you</em><?php endif; ?></span></label>
				<?php } ?>
			<?php endforeach; ?>
		</div>
	</fieldset>
	<?php
}

/**
 * Render the consultation form OR, once submitted, the timezone-aware booking
 * step. Called inside the modal dialog.
 */
function anthropos_consultation_form() {
	$fields = anthropos_consultation_fields();
	$sent   = isset( $_GET['consult'] ) && 'sent' === $_GET['consult'];
	$err    = isset( $_GET['consult'] ) && 'error' === $_GET['consult'];
	?>
	<div class="consult">
		<?php if ( $sent ) : ?>
			<?php $book = trim( (string) anthropos_booking_url() ); ?>
			<div class="cf-note cf-ok"><b>Got it, your answers are on their way to us.</b> Now pick a time that suits you and we will be ready with everything you have told us. No pitch, no obligation.</div>
			<div class="cf-book">
				<div class="cf-tz" data-biz-tz="<?php echo esc_attr( anthropos_business_tz() ); ?>">Times are shown in <b class="cf-yourtz">your local timezone</b>. We are based in <b><?php echo esc_html( anthropos_business_tz() ); ?></b> and will see your slot in your time too.</div>
				<?php if ( '' !== $book ) : ?>
					<div class="cf-embed">
						<iframe src="<?php echo esc_url( $book ); ?>" title="Book a consultation" loading="lazy" width="100%" height="720" frameborder="0" style="border:0;min-width:100%"></iframe>
					</div>
					<p class="cf-book-alt">Trouble with the calendar above? <a href="<?php echo esc_url( $book ); ?>" target="_blank" rel="noopener">Open the booking page in a new tab.</a></p>
				<?php else : ?>
					<div class="cf-note cf-soft">We will email you within one business day with a couple of time options in your timezone, so you can pick whatever works.</div>
				<?php endif; ?>
			</div>
		<?php else : ?>
			<div class="cf-intro">
				<h3>Book a free consultation</h3>
				<p>Four quick steps, about a minute. Then you pick a time for your free 30-minute call, in your own timezone.</p>
			</div>
			<?php if ( $err ) : ?><div class="cf-note cf-err">Something was missing. Please check your name, email, the required questions and consent, then try again.</div><?php endif; ?>
			<form class="consult-form" data-cw method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
				<input type="hidden" name="action" value="anthropos_consult">
				<?php wp_nonce_field( 'anthropos_consult', 'anthropos_consult_nonce' ); ?>
				<div class="cf-hp" aria-hidden="true"><label>Leave this empty<input type="text" name="cf_website" tabindex="-1" autocomplete="off"></label></div>

				<div class="cw-top" data-cw-top hidden>
					<span class="cw-count" data-cw-count aria-live="polite">Step 1 of 4</span>
					<span class="cw-bar" aria-hidden="true"><i data-cw-fill></i></span>
				</div>

				<?php foreach ( array( 1, 2, 3 ) as $step ) : ?>
				<div class="cw-step" data-step="<?php echo (int) $step; ?>">
					<?php foreach ( $fields as $f ) { if ( $step === $f['step'] ) { anthropos_consultation_fieldset( $f ); } } ?>
					<div class="cw-nav">
						<?php if ( $step > 1 ) : ?><button type="button" class="btn btn-glass" data-cw-back>Back</button><?php endif; ?>
						<button type="button" class="btn btn-cta" data-cw-next>Next</button>
					</div>
				</div>
				<?php endforeach; ?>

				<div class="cw-step" data-step="4">
					<p class="cw-lede">Last step: where can we reach you?</p>
					<div class="cf-grid">
						<div class="cf-field"><label for="cf_name">Your name <span>*</span></label><input id="cf_name" type="text" name="cf_name" autocomplete="name" required></div>
						<div class="cf-field"><label for="cf_email">Email <span>*</span></label><input id="cf_email" type="email" name="cf_email" autocomplete="email" required></div>
						<div class="cf-field"><label for="cf_phone">Phone / WhatsApp</label><input id="cf_phone" type="text" name="cf_phone" autocomplete="tel"></div>
						<div class="cf-field"><label for="cf_biz">Business name or website</label><input id="cf_biz" type="text" name="cf_biz" autocomplete="organization"></div>
					</div>

					<details class="cw-more">
						<summary>A few more answers, if you like (helps us prepare)</summary>
						<?php foreach ( $fields as $f ) { if ( 'more' === $f['step'] ) { anthropos_consultation_fieldset( $f ); } } ?>
						<div class="cf-field cf-file">
							<label for="cf_file">Attach a file if it helps (JPEG or PDF, max 2 MB) <span class="cf-opt-tag">optional</span></label>
							<input id="cf_file" type="file" name="cf_file" accept=".jpg,.jpeg,.pdf,image/jpeg,application/pdf">
							<small>For example a screenshot of your site or a short brief.</small>
						</div>
					</details>

					<div class="cf-field cf-note-field">
						<label for="cf_notes">Anything else we should know? <span class="cf-opt-tag">optional</span></label>
						<textarea id="cf_notes" name="cf_notes" rows="3" placeholder="A link, a goal, a deadline, whatever helps us prepare."></textarea>
					</div>

					<label class="cf-consent"><input type="checkbox" name="cf_consent" value="1" required> <span>I agree to be contacted about my enquiry, and I have read the <a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>" target="_blank" rel="noopener">privacy policy</a>. <span class="cf-star">*</span></span></label>

					<div class="cw-nav">
						<button type="button" class="btn btn-glass" data-cw-back>Back</button>
						<button class="btn btn-cta cf-submit" type="submit">Send and pick a time</button>
					</div>
					<p class="cf-book-hint">Next you choose a time slot, shown in your own timezone.</p>
				</div>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * The modal shell. Rendered once in the footer; hidden until a "Book a
 * consultation" button (any link to #cta, or [data-open-consult]) is clicked.
 * Auto-opens on the booking step after a submission.
 */
function anthropos_consultation_modal() {
	if ( is_admin() ) { return; }
	?>
	<div class="consult-modal" id="consultModal" hidden>
		<div class="cm-overlay" data-close-consult></div>
		<div class="cm-dialog" role="dialog" aria-modal="true" aria-label="Book a free consultation">
			<button type="button" class="cm-x" data-close-consult aria-label="Close">&times;</button>
			<?php anthropos_consultation_form(); ?>
		</div>
	</div>
	<script>
	(function(){
		var modal=document.getElementById('consultModal');
		if(!modal) return;
		var T=function(n,p){ if(window.aaTrack){ window.aaTrack(n,p); } };
		var form=modal.querySelector('[data-cw]'), steps=form?form.querySelectorAll('.cw-step'):[], cur=1, N=steps.length;
		// Which pack a page is about, so the pop-up opens with it already chosen.
		var PAGE_PACK={'website-in-8-hours':'quick','get-found':'found','ad-tracking':'ads','seo-automation':'found','website-automation':'answer','ad-tracking-automation':'ads','live-google-tracking':'ads','email-automation':'answer','whatsapp-automation':'answer','ecommerce-automation':'shop','ecommerce-auto-setup':'shop','database-automation':'shop','online-shops':'shop','ai-search-visibility':'found','website-rebuild':'found','marketing-reports':'ads','call-automation':'answer','ai-assistant-setup':'ai'};
		// The pack that fits each problem, marked "Suggested for you" on step 2.
		var SUGGEST={found:'found',ads:'ads',answer:'answer',office:'ai',start:'quick',other:'unsure'};
		function pagePack(){
			try{ var q=new URLSearchParams(location.search).get('pack'); if(q) return q; }catch(e){}
			var parts=location.pathname.replace(/\/+$/,'').split('/'); return PAGE_PACK[parts[parts.length-1]]||'';
		}
		function pick(q,key){
			if(!form||!key) return;
			var r=form.querySelector('[data-q="'+q+'"] input[data-key="'+key+'"]'); if(r){ r.checked=true; }
		}
		function suggest(key){
			if(!form) return;
			var tags=form.querySelectorAll('[data-q="goal"] .cw-sug');
			for(var i=0;i<tags.length;i++){ tags[i].hidden=true; }
			var r=form.querySelector('[data-q="goal"] input[data-key="'+(SUGGEST[key]||'')+'"]');
			if(r){ var t=r.parentNode.querySelector('.cw-sug'); if(t){ t.hidden=false; } }
		}
		function show(n){
			if(!form) return;
			cur=Math.max(1,Math.min(N,n));
			for(var i=0;i<steps.length;i++){ steps[i].classList.toggle('is-on', i===cur-1); }
			var c=form.querySelector('[data-cw-count]'); if(c){ c.textContent='Step '+cur+' of '+N; }
			var f=form.querySelector('[data-cw-fill]'); if(f){ f.style.width=(cur/N*100)+'%'; }
			var d=modal.querySelector('.cm-dialog'); if(d){ d.scrollTop=0; }
			var first=steps[cur-1].querySelector('input:checked')||steps[cur-1].querySelector('input:not([type=hidden]),textarea');
			if(first){ try{ first.focus({preventScroll:true}); }catch(e){} }
			T('consultation_step',{step:cur});
		}
		function stepOk(){
			var req=steps[cur-1].querySelectorAll('input[required]');
			for(var i=0;i<req.length;i++){ if(!req[i].checkValidity()){ req[i].reportValidity(); return false; } }
			return true;
		}
		if(form && N){
			form.classList.add('cw-on');
			var top=form.querySelector('[data-cw-top]'); if(top){ top.hidden=false; }
			form.addEventListener('click',function(e){
				if(e.target.closest('[data-cw-next]')){ e.preventDefault(); if(stepOk()){ show(cur+1); } }
				if(e.target.closest('[data-cw-back]')){ e.preventDefault(); show(cur-1); }
			});
			// Steps 1 and 2 are one question each: a choice moves on by itself.
			form.addEventListener('change',function(e){
				var r=e.target; if(!r||r.type!=='radio') return;
				var q=r.closest('[data-q]'); q=q?q.getAttribute('data-q'):'';
				if(q==='pain'){ suggest(r.getAttribute('data-key')); }
				if((q==='pain'&&cur===1)||(q==='goal'&&cur===2)){ setTimeout(function(){ show(cur+1); },260); }
			});
			// Enter in a field moves on instead of sending the form early.
			form.addEventListener('keydown',function(e){
				if(e.key==='Enter' && cur<N && e.target.tagName==='INPUT'){ e.preventDefault(); if(stepOk()){ show(cur+1); } }
			});
			form.addEventListener('submit',function(){
				var p=form.querySelector('[data-q="goal"] input:checked'), k=form.querySelector('[data-q="pain"] input:checked');
				try{ sessionStorage.setItem('aa_lead',JSON.stringify({pack:p?p.getAttribute('data-key'):'',problem:k?k.getAttribute('data-key'):''})); }catch(e){}
			});
		}
		function open(opts){
			opts=opts||{};
			var was=modal.hidden;
			modal.hidden=false; document.body.style.overflow='hidden';
			if(was){ T('consultation_opened',{source:opts.source||'page'}); }
			if(form && was){ pick('goal', opts.pack||pagePack()); show(1); }
		}
		function close(){ modal.hidden=true; document.body.style.overflow=''; }
		window.aaOpenConsult=open;
		// Every "Book a free consultation" opens the pop-up straight away: [data-open-consult],
		// links to #consult or #cta. data-pack="..." on the link chooses the pack.
		document.addEventListener('click', function(e){
			var t=e.target.closest('[data-open-consult], a[href="#cta"], a[href$="#cta"], a[href="#consult"], a[href$="/#consult"]');
			if(t){
				e.preventDefault();
				var src=t.getAttribute('data-src')||(t.closest('.aa-hd, header')?'header':(t.closest('#consult')?'closing':(t.closest('.aa-ft, footer')?'footer':'page')));
				open({source:src, pack:t.getAttribute('data-pack')||''});
			}
			if(e.target.closest('[data-close-consult]')){ e.preventDefault(); close(); }
		});
		document.addEventListener('keydown', function(e){ if(e.key==='Escape' && !modal.hidden){ close(); } });
		// After a submission we land on ?consult=sent (or error): open straight away. A booking link
		// sent to someone (?consult=open or #book) opens it too.
		try{
			var p=new URLSearchParams(window.location.search).get('consult');
			if(p==='sent'||p==='error'||p==='open'||window.location.hash==='#book'){ open({source:'link'}); }
		}catch(e){}
		// Show the visitor their own timezone on the booking step.
		var tzEl=modal.querySelector('.cf-yourtz');
		if(tzEl){ try{ var tz=Intl.DateTimeFormat().resolvedOptions().timeZone; if(tz){ tzEl.textContent='your timezone ('+tz.replace(/_/g,' ')+')'; } }catch(e){} }
		// Client-side 2 MB file guard.
		var file=modal.querySelector('#cf_file');
		if(file){ file.addEventListener('change', function(){
			if(file.files[0] && file.files[0].size > 2*1024*1024){ alert('That file is over 2 MB. Please choose a smaller JPEG or PDF.'); file.value=''; }
		}); }
	})();
	</script>
	<?php
}
add_action( 'wp_footer', 'anthropos_consultation_modal', 6 );

/**
 * The floating "Book a free consultation" button. It appears once the visitor has scrolled
 * past the first screen, and steps aside while the closing form at the bottom of the page is
 * in view (that form already asks the same) or while the cookie banner is showing.
 */
function anthropos_consult_float() {
	if ( is_admin() ) { return; }
	?>
	<a class="cw-float" href="#consult" data-src="floating button"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/></svg>Book a free consultation</a>
	<script>
	(function(){
		var b=document.querySelector('.cw-float'); if(!b) return;
		var closing=false, modal=document.getElementById('consultModal');
		function upd(){ b.classList.toggle('is-on', window.scrollY>window.innerHeight*0.6 && !closing && (!modal||modal.hidden)); }
		var sec=document.getElementById('consult');
		if(sec && 'IntersectionObserver' in window){
			new IntersectionObserver(function(en){ closing=en[0].isIntersecting; upd(); }).observe(sec);
		}
		if(modal && 'MutationObserver' in window){ new MutationObserver(upd).observe(modal,{attributes:true,attributeFilter:['hidden']}); }
		window.addEventListener('scroll', upd, {passive:true}); upd();
	})();
	</script>
	<?php
}
add_action( 'wp_footer', 'anthropos_consult_float', 8 );

/** Handle the consultation submission securely, then email it to the business. */
function anthropos_handle_consultation() {
	$back = wp_get_referer() ? wp_get_referer() : home_url( '/' );

	if ( ! isset( $_POST['anthropos_consult_nonce'] ) || ! wp_verify_nonce( $_POST['anthropos_consult_nonce'], 'anthropos_consult' ) ) {
		wp_safe_redirect( add_query_arg( 'consult', 'error', $back ) . '#cta' );
		exit;
	}
	// Honeypot: silently accept bots without sending.
	if ( ! empty( $_POST['cf_website'] ) ) {
		wp_safe_redirect( add_query_arg( 'consult', 'sent', $back ) . '#cta' );
		exit;
	}
	$name  = isset( $_POST['cf_name'] ) ? sanitize_text_field( wp_unslash( $_POST['cf_name'] ) ) : '';
	$email = isset( $_POST['cf_email'] ) ? sanitize_email( wp_unslash( $_POST['cf_email'] ) ) : '';
	$phone = isset( $_POST['cf_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['cf_phone'] ) ) : '';
	$biz   = isset( $_POST['cf_biz'] ) ? sanitize_text_field( wp_unslash( $_POST['cf_biz'] ) ) : '';
	$notes = isset( $_POST['cf_notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['cf_notes'] ) ) : '';
	if ( '' === $name || ! is_email( $email ) || empty( $_POST['cf_consent'] ) ) {
		wp_safe_redirect( add_query_arg( 'consult', 'error', $back ) . '#cta' );
		exit;
	}

	$pick = function( $key ) {
		$v = isset( $_POST[ 'cf_q_' . $key ] ) ? wp_unslash( $_POST[ 'cf_q_' . $key ] ) : '';
		if ( is_array( $v ) ) { $v = implode( ', ', array_map( 'sanitize_text_field', $v ) ); }
		else { $v = sanitize_text_field( $v ); }
		return substr( $v, 0, 300 );
	};
	$answers = array();
	foreach ( anthropos_consultation_fields() as $f ) {
		$answers[] = array( $f['label'], '' !== $pick( $f['key'] ) ? $pick( $f['key'] ) : '-' );
	}
	$score = anthropos_lead_score( $pick( 'urgency' ), $pick( 'budget' ) );

	// Optional JPEG or PDF, at most 2 MB. It is read straight from PHP's temporary upload and
	// sealed with the entry; it is never saved in the website's folders.
	$file = null;
	if ( ! empty( $_FILES['cf_file']['tmp_name'] ) && empty( $_FILES['cf_file']['error'] )
		&& is_uploaded_file( $_FILES['cf_file']['tmp_name'] ) && (int) $_FILES['cf_file']['size'] <= 2 * 1024 * 1024 ) {
		$check = wp_check_filetype_and_ext( $_FILES['cf_file']['tmp_name'], $_FILES['cf_file']['name'],
			array( 'jpg|jpeg' => 'image/jpeg', 'pdf' => 'application/pdf' ) );
		if ( ! empty( $check['type'] ) ) {
			$bytes = file_get_contents( $_FILES['cf_file']['tmp_name'] );
			if ( false !== $bytes ) {
				$file = array(
					'name' => sanitize_file_name( $_FILES['cf_file']['name'] ),
					'type' => $check['type'],
					'b64'  => base64_encode( $bytes ),
				);
			}
		}
	}

	$payload = anthropos_intake_payload(
		'consultation',
		array(
			'name'     => substr( $name, 0, 120 ),
			'email'    => $email,
			'phone'    => substr( $phone, 0, 40 ),
			'business' => substr( $biz, 0, 160 ),
			'segment'  => $pick( 'segment' ),
			'answers'  => $answers,
			'notes'    => substr( $notes, 0, 5000 ),
		),
		$back,
		'I agree to be contacted about my enquiry, and I have read the privacy policy.',
		array_filter( array( 'priority' => $score, 'file' => $file ) )
	);
	$result = anthropos_intake_submit( $payload );
	if ( 'failed' === $result ) {
		wp_safe_redirect( add_query_arg( 'consult', 'error', $back ) . '#cta' );
		exit;
	}
	wp_safe_redirect( add_query_arg( 'consult', 'sent', $back ) . '#cta' );
	exit;
}
add_action( 'admin_post_nopriv_anthropos_consult', 'anthropos_handle_consultation' );
add_action( 'admin_post_anthropos_consult', 'anthropos_handle_consultation' );

/** Floating WhatsApp button (only shown once a number is configured). */
function anthropos_whatsapp_float() {
	$num = preg_replace( '/\D/', '', (string) anthropos_whatsapp_number() );
	if ( '' === $num ) { return; }
	$text = rawurlencode( 'Hi Anthropos, I would like to talk about automating my business.' );
	?>
	<a class="wa-float" href="https://wa.me/<?php echo esc_attr( $num ); ?>?text=<?php echo esc_attr( $text ); ?>" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp">
		<svg viewBox="0 0 32 32" width="28" height="28" aria-hidden="true"><path fill="#fff" d="M16 3C9.4 3 4 8.4 4 15c0 2.1.6 4.1 1.6 5.9L4 29l8.3-1.6c1.7.9 3.6 1.4 5.7 1.4 6.6 0 12-5.4 12-12S22.6 3 16 3zm0 21.8c-1.8 0-3.5-.5-5-1.4l-.4-.2-3.7.7.7-3.6-.2-.4c-1-1.6-1.5-3.4-1.5-5.3 0-5.4 4.4-9.8 9.8-9.8s9.8 4.4 9.8 9.8-4.4 9.8-9.8 9.8zm5.4-7.3c-.3-.1-1.7-.9-2-1-.3-.1-.5-.1-.7.1s-.8 1-.9 1.2c-.2.2-.3.2-.6.1-.3-.1-1.2-.5-2.4-1.5-.9-.8-1.5-1.8-1.7-2.1-.2-.3 0-.5.1-.6l.4-.5c.1-.2.2-.3.3-.5.1-.2 0-.4 0-.5s-.7-1.6-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.1.2 2.1 3.3 5.2 4.6 2.9 1.1 2.9.8 3.5.7.5-.1 1.7-.7 1.9-1.4.2-.7.2-1.2.2-1.4-.1-.1-.3-.2-.5-.3z"/></svg>
		<span>Chat on WhatsApp</span>
	</a>
	<?php
}
add_action( 'wp_footer', 'anthropos_whatsapp_float', 5 );
