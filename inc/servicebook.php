<?php
/**
 * Service book form (v6.6).
 *
 * The form is static HTML on /service-book/ (redesign/pages/service-book.html). This file receives it,
 * checks it, and hands it to inc/intake.php, which seals it and delivers it to our own server
 * (Anthropos Campaigns, form "service_book"). The server works out the country from the phone's
 * country code and emails the person their personal download link. The website keeps no copy.
 *
 * "Which service book?" (sb_for) is one of the six books by line of work in inc/book-families.php,
 * or empty for the full book. The family pages link here with ?for=<slug>, which picks it in the form.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

require_once __DIR__ . '/book-families.php';

/** The family the visitor chose, checked against the list; '' means the full service book. */
function anthropos_book_family() {
	$v = isset( $_POST['sb_for'] ) && is_string( $_POST['sb_for'] ) ? strtolower( trim( wp_unslash( $_POST['sb_for'] ) ) ) : '';
	return array_key_exists( $v, anthropos_book_families() ) ? $v : '';
}

/** The service book page, keeping the visitor's choice of book. */
function anthropos_book_url( $family ) {
	$url = home_url( '/service-book/' );
	return '' !== $family ? add_query_arg( 'for', $family, $url ) : $url;
}

/** Send the visitor back to the service book page with the result. */
function anthropos_book_back( $result ) {
	wp_safe_redirect( add_query_arg( 'book', $result, anthropos_book_url( anthropos_book_family() ) ) . '#form' );
	exit;
}

/** Receive a service book request. */
function anthropos_handle_book() {
	if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
		wp_safe_redirect( home_url( '/service-book/' ) );
		exit;
	}
	// Spam traps, as on the contact form: both answer "sent" so that an automated sender learns nothing.
	if ( ! empty( $_POST['sb_website'] ) ) {
		anthropos_book_back( 'sent' );
	}
	if ( isset( $_POST['sb_t'] ) && '' !== $_POST['sb_t'] && (int) $_POST['sb_t'] < 2 ) {
		anthropos_book_back( 'sent' );
	}

	$name    = anthropos_contact_field( 'sb_name', 120 );
	$company = anthropos_contact_field( 'sb_company', 160 );
	$phone   = anthropos_contact_field( 'sb_phone', 40 );
	$email   = isset( $_POST['sb_email'] ) && is_string( $_POST['sb_email'] ) ? sanitize_email( wp_unslash( $_POST['sb_email'] ) ) : '';
	$updates = ! empty( $_POST['sb_updates'] );
	$family  = anthropos_book_family();
	if ( '' === $name || ! is_email( $email ) ) {
		anthropos_book_back( 'error' );
	}
	// The phone number must carry its country code: that is how we know which country the request came from.
	$digits = preg_replace( '/\D/', '', $phone );
	$plus   = 0 === strpos( ltrim( $phone ), '+' ) || 0 === strpos( ltrim( $phone ), '00' );
	if ( ! $plus || strlen( $digits ) < 8 ) {
		anthropos_book_back( 'phone' );
	}

	// At most five requests an hour from one connection. Only a one-way code of the address is kept, for one hour.
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';
	$key   = 'aa_sb_' . substr( md5( wp_salt( 'nonce' ) . '|' . $ip ), 0, 24 );
	$count = (int) get_transient( $key );
	if ( $count >= 5 ) {
		anthropos_book_back( 'limit' );
	}
	set_transient( $key, $count + 1, HOUR_IN_SECONDS );

	$book    = '' !== $family ? 'service book for ' . strtolower( anthropos_book_families()[ $family ] ) : 'service book';
	$consent = 'I asked for the Anthropos Automation ' . $book . '. My details are used to send it to me.';
	if ( $updates ) {
		$consent .= ' I ticked: Send me occasional updates about AI and automation. I can unsubscribe at any time.';
	}
	$payload = anthropos_intake_payload(
		'service_book',
		array(
			'name'     => $name,
			'email'    => $email,
			'phone'    => $phone,
			'business' => $company,
			'updates'  => $updates ? 'yes' : 'no',
			'family'   => $family,
		),
		anthropos_book_url( $family ),
		$consent
	);
	$result = anthropos_intake_submit( $payload );
	anthropos_book_back( 'failed' !== $result ? 'sent' : 'error' );
}
add_action( 'admin_post_nopriv_anthropos_book', 'anthropos_handle_book' );
add_action( 'admin_post_anthropos_book', 'anthropos_handle_book' );
