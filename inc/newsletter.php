<?php
/**
 * Newsletter subscription box (shown under the CTA on every blog/guide).
 * Submits to admin-post.php; the address is sealed and delivered to our own
 * server (inc/intake.php), where it waits for double opt-in. The website keeps no copy.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Where new-subscriber notifications are sent. */
function anthropos_newsletter_email() {
	return apply_filters( 'anthropos_newsletter_email', get_option( 'admin_email' ) );
}

/** Render the newsletter box. */
function anthropos_newsletter_form() {
	$ok  = isset( $_GET['nl'] ) && 'ok' === $_GET['nl'];
	$err = isset( $_GET['nl'] ) && 'error' === $_GET['nl'];
	?>
	<div class="art-news" id="news">
		<h4>Get the next guide in your inbox</h4>
		<?php if ( $ok ) : ?>
			<p class="art-news-ok"><b>Thank you, you are on the list.</b> Before the first guide we send one short email to confirm your address.</p>
		<?php else : ?>
			<p>Plain-language automation guides for busy business owners. No spam, unsubscribe any time.</p>
			<?php if ( $err ) : ?><p class="art-news-err">Please enter a valid email address and try again.</p><?php endif; ?>
			<form class="art-news-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="anthropos_newsletter">
				<?php wp_nonce_field( 'anthropos_newsletter', 'anthropos_nl_nonce' ); ?>
				<span class="cf-hp" aria-hidden="true"><label>Leave this empty<input type="text" name="nl_hp" tabindex="-1" autocomplete="off"></label></span>
				<input type="email" name="nl_email" placeholder="you@yourbusiness.com" aria-label="Your email address" required>
				<button class="btn btn-cta" type="submit">Subscribe</button>
			</form>
			<small>By subscribing you agree to our <a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>">privacy policy</a>. Unsubscribe any time.</small>
		<?php endif; ?>
	</div>
	<?php
}

/** Handle a subscription securely. */
function anthropos_handle_newsletter() {
	$back = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	if ( ! isset( $_POST['anthropos_nl_nonce'] ) || ! wp_verify_nonce( $_POST['anthropos_nl_nonce'], 'anthropos_newsletter' ) ) {
		wp_safe_redirect( add_query_arg( 'nl', 'error', $back ) . '#news' );
		exit;
	}
	// Honeypot: silently accept bots.
	if ( ! empty( $_POST['nl_hp'] ) ) {
		wp_safe_redirect( add_query_arg( 'nl', 'ok', $back ) . '#news' );
		exit;
	}
	$email = isset( $_POST['nl_email'] ) ? sanitize_email( wp_unslash( $_POST['nl_email'] ) ) : '';
	// At most five sign-ups an hour from one connection.
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';
	$key   = 'aa_nl_' . substr( md5( wp_salt( 'nonce' ) . '|' . $ip ), 0, 24 );
	$count = (int) get_transient( $key );
	if ( $count >= 5 ) {
		wp_safe_redirect( add_query_arg( 'nl', 'error', $back ) . '#news' );
		exit;
	}
	set_transient( $key, $count + 1, HOUR_IN_SECONDS );
	if ( ! is_email( $email ) ) {
		wp_safe_redirect( add_query_arg( 'nl', 'error', $back ) . '#news' );
		exit;
	}

	$payload = anthropos_intake_payload(
		'newsletter',
		array( 'email' => $email ),
		$back,
		'By subscribing you agree to our privacy policy. Unsubscribe any time.'
	);
	$result = anthropos_intake_submit( $payload );
	if ( 'failed' === $result ) {
		wp_safe_redirect( add_query_arg( 'nl', 'error', $back ) . '#news' );
		exit;
	}
	anthropos_intake_notify( 'Newsletter sign-up', $result );

	wp_safe_redirect( add_query_arg( 'nl', 'ok', $back ) . '#news' );
	exit;
}
add_action( 'admin_post_nopriv_anthropos_newsletter', 'anthropos_handle_newsletter' );
add_action( 'admin_post_anthropos_newsletter', 'anthropos_handle_newsletter' );
