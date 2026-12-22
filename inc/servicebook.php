<?php
/**
 * Price list form (v6.7).
 *
 * The form is static HTML on /service-book/ (redesign/pages/service-book.html). This file receives it,
 * checks it, and hands it to inc/intake.php, which seals it and delivers it to our own server
 * (Anthropos Campaigns, form "service_book"). The server works out the country from the phone's
 * country code when none is chosen, and emails the person their personal download link. The website keeps no copy.
 *
 * "Your line of work" (sb_for) is one of the 54 groups in inc/book-families.php (its own price list), one of the
 * six families ("Something else in this group": the family's price list) or "other" (the full price list).
 * Pages link here with ?for=<slug>, which picks it in the form.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

require_once __DIR__ . '/book-families.php';

/** The line of work the visitor chose: a group slug, a family slug or 'other'; '' when it is not on the lists. */
function anthropos_book_family() {
	$v = isset( $_POST['sb_for'] ) && is_string( $_POST['sb_for'] ) ? strtolower( trim( wp_unslash( $_POST['sb_for'] ) ) ) : '';
	if ( 'other' === $v || array_key_exists( $v, anthropos_book_groups() ) || array_key_exists( $v, anthropos_book_families() ) ) {
		return $v;
	}
	return '';
}

/** The country the visitor chose, checked against the list; '' when it is not on it. */
function anthropos_book_country() {
	$v = isset( $_POST['sb_country'] ) && is_string( $_POST['sb_country'] ) ? trim( wp_unslash( $_POST['sb_country'] ) ) : '';
	return in_array( $v, anthropos_book_countries(), true ) ? $v : '';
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

	$first   = anthropos_contact_field( 'sb_first', 60 );
	$last    = anthropos_contact_field( 'sb_last', 60 );
	$city    = anthropos_contact_field( 'sb_city', 80 );
	$country = anthropos_book_country();
	$company = anthropos_contact_field( 'sb_company', 160 );
	$phone   = anthropos_contact_field( 'sb_phone', 40 );
	$email   = isset( $_POST['sb_email'] ) && is_string( $_POST['sb_email'] ) ? sanitize_email( wp_unslash( $_POST['sb_email'] ) ) : '';
	$updates = ! empty( $_POST['sb_updates'] );
	$work    = anthropos_book_family();
	if ( '' === $first || '' === $last || ! is_email( $email ) || '' === $country || '' === $work ) {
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

	$groups = anthropos_book_groups();
	$fams   = anthropos_book_families();
	$group  = isset( $groups[ $work ] ) ? $work : '';
	$family = '' !== $group ? $groups[ $work ][1] : ( isset( $fams[ $work ] ) ? $work : '' );
	if ( '' !== $group ) {
		$book = 'price list for ' . strtolower( $groups[ $work ][0] );
	} elseif ( '' !== $family ) {
		$book = 'price list for ' . strtolower( $fams[ $family ] );
	} else {
		$book = 'full price list';
	}
	$consent = 'I asked for the Anthropos Automation ' . $book . '. My details are used to send it to me.';
	if ( $updates ) {
		$consent .= ' I ticked: Send me occasional updates about AI and automation. I can unsubscribe at any time.';
	}
	$payload = anthropos_intake_payload(
		'service_book',
		array(
			'name'       => $first . ' ' . $last,
			'first_name' => $first,
			'last_name'  => $last,
			'country'    => 'Other' !== $country ? $country : '',
			'city'       => $city,
			'group'      => $group,
			'email'      => $email,
			'phone'      => $phone,
			'business'   => $company,
			'updates'    => $updates ? 'yes' : 'no',
			'family'     => $family,
		),
		anthropos_book_url( $work ),
		$consent
	);
	$result = anthropos_intake_submit( $payload );
	anthropos_book_back( 'failed' !== $result ? 'sent' : 'error' );
}
add_action( 'admin_post_nopriv_anthropos_book', 'anthropos_handle_book' );
add_action( 'admin_post_anthropos_book', 'anthropos_handle_book' );
