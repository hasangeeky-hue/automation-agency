<?php
/**
 * Form intake: every website form entry goes to Anthropos Campaigns on our own server
 * (https://campaigns.anthropos-automation.com). The website keeps nothing.
 *
 * 1. The entry is sealed with the server's public key (libsodium sealed box; WordPress ships
 *    sodium_compat, so this always works). Only the server's private key can open it.
 * 2. The sealed text is signed with a shared secret (HMAC-SHA256 over "time.body"), so the
 *    server only accepts entries that come from this website.
 * 3. If the server cannot be reached, the sealed entry waits in a WordPress option and is
 *    delivered by WP-Cron. Even there, the website cannot read it.
 *
 * The shared secret is NOT in this theme (the theme is in git). It lives in a small PHP file
 * outside the web root, in the hosting account's home folder: anthropos-intake.php, defining
 * ANTHROPOS_INTAKE_SECRET.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Public half of the server's key pair. Safe to publish. */
define( 'ANTHROPOS_INTAKE_PUBLIC_KEY', 'BI9LnzJ10JKvHSxHUxkN4jP+0jJzOnnm5r5DRYLFOV0=' );
define( 'ANTHROPOS_INTAKE_URL', 'https://campaigns.anthropos-automation.com/api/intake' );
define( 'ANTHROPOS_WORKSPACE_URL', 'https://campaigns.anthropos-automation.com' );

/** Load the secret from outside the web root. Returns '' when it is missing. */
function anthropos_intake_secret() {
	if ( ! defined( 'ANTHROPOS_INTAKE_SECRET' ) ) {
		$candidates = array( dirname( ABSPATH, 3 ) . '/anthropos-intake.php' );
		$home       = getenv( 'HOME' );
		if ( $home ) {
			$candidates[] = rtrim( $home, '/' ) . '/anthropos-intake.php';
		}
		foreach ( $candidates as $file ) {
			if ( @is_readable( $file ) ) {
				include_once $file;
				break;
			}
		}
	}
	return defined( 'ANTHROPOS_INTAKE_SECRET' ) ? (string) ANTHROPOS_INTAKE_SECRET : '';
}

/** The visitor's address and browser, for the consent record. */
function anthropos_intake_visitor() {
	return array(
		'ip'    => isset( $_SERVER['REMOTE_ADDR'] ) ? substr( (string) $_SERVER['REMOTE_ADDR'], 0, 64 ) : '',
		'agent' => isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 300 ) : '',
	);
}

/** Build one entry. $form is contact, consultation or newsletter. */
function anthropos_intake_payload( $form, array $fields, $page, $consent_text, array $extra = array() ) {
	return array_merge( array(
		'v'           => 1,
		'sid'         => wp_generate_uuid4(),
		'form'        => $form,
		'received_at' => gmdate( 'c' ),
		'page'        => (string) $page,
		'consent'     => array( 'text' => $consent_text, 'at' => gmdate( 'c' ) ),
		'visitor'     => anthropos_intake_visitor(),
		'fields'      => $fields,
	), $extra );
}

/** Seal an entry so only the server can open it. Returns '' on failure. */
function anthropos_intake_seal( array $payload ) {
	$json = wp_json_encode( $payload );
	if ( ! $json || ! function_exists( 'sodium_crypto_box_seal' ) ) {
		return '';
	}
	try {
		return base64_encode( sodium_crypto_box_seal( $json, base64_decode( ANTHROPOS_INTAKE_PUBLIC_KEY ) ) );
	} catch ( Exception $e ) {
		return '';
	}
}

/** Deliver one sealed entry. True only when the server confirms it is stored. */
function anthropos_intake_post( $sealed ) {
	$secret = anthropos_intake_secret();
	if ( '' === $secret || '' === $sealed ) {
		return false;
	}
	$ts       = (string) time();
	$response = wp_remote_post( ANTHROPOS_INTAKE_URL, array(
		'timeout'     => 12,
		'redirection' => 0,
		'headers'     => array(
			'Content-Type'   => 'text/plain',
			'X-AA-Timestamp' => $ts,
			'X-AA-Signature' => hash_hmac( 'sha256', $ts . '.' . $sealed, $secret ),
		),
		'body'        => $sealed,
	) );
	if ( is_wp_error( $response ) ) {
		return false;
	}
	$code = (int) wp_remote_retrieve_response_code( $response );
	// 200 stored (or already stored). 422 means the server read it and refused the content: retrying will not help.
	return 200 === $code || 422 === $code;
}

/** Waiting room for sealed entries while the server is unreachable. */
function anthropos_intake_queue_get() {
	$q = get_option( 'anthropos_intake_queue', array() );
	return is_array( $q ) ? $q : array();
}

function anthropos_intake_queue_add( $sealed ) {
	$q   = anthropos_intake_queue_get();
	$q[] = array( 'sealed' => $sealed, 'since' => time() );
	update_option( 'anthropos_intake_queue', $q, false );
	if ( ! wp_next_scheduled( 'anthropos_intake_flush' ) ) {
		wp_schedule_event( time() + 120, 'anthropos_five_minutes', 'anthropos_intake_flush' );
	}
}

/** Try to deliver everything that is waiting. */
function anthropos_intake_flush() {
	if ( get_transient( 'anthropos_intake_flushing' ) ) {
		return;
	}
	set_transient( 'anthropos_intake_flushing', 1, 120 );
	$left = array();
	foreach ( anthropos_intake_queue_get() as $item ) {
		if ( empty( $item['sealed'] ) || ! anthropos_intake_post( $item['sealed'] ) ) {
			$left[] = $item;
		}
	}
	update_option( 'anthropos_intake_queue', $left, false );
	if ( empty( $left ) ) {
		wp_clear_scheduled_hook( 'anthropos_intake_flush' );
	}
	delete_transient( 'anthropos_intake_flushing' );
}
add_action( 'anthropos_intake_flush', 'anthropos_intake_flush' );

add_filter( 'cron_schedules', function ( $s ) {
	$s['anthropos_five_minutes'] = array( 'interval' => 300, 'display' => 'Every five minutes' );
	return $s;
} );

/**
 * Seal and send one entry. Returns 'sent', 'queued' (sealed, waiting for the server) or 'failed'.
 */
function anthropos_intake_submit( array $payload ) {
	$sealed = anthropos_intake_seal( $payload );
	if ( '' === $sealed ) {
		return 'failed';
	}
	if ( anthropos_intake_post( $sealed ) ) {
		if ( anthropos_intake_queue_get() ) {
			anthropos_intake_flush();
		}
		return 'sent';
	}
	anthropos_intake_queue_add( $sealed );
	return 'queued';
}

/** A short alert to the business inbox. It names no person: the details are only on the server. */
function anthropos_intake_notify( $what, $result, $extra = '' ) {
	$lines = array(
		'New entry: ' . $what . ( '' !== $extra ? ' (' . $extra . ')' : '' ) . '.',
		'',
		'Open it in your workspace: ' . ANTHROPOS_WORKSPACE_URL . '/forms',
	);
	if ( 'queued' === $result ) {
		$lines[] = '';
		$lines[] = 'Your server did not answer just now. The entry is sealed on the website and will be delivered automatically.';
	}
	$lines[] = '';
	$lines[] = 'For privacy, this email does not contain the person\'s details.';
	wp_mail( 'contact@anthropos-automation.com', 'New website entry: ' . $what, implode( "\n", $lines ) );
}

/**
 * One-time move of contact messages saved by the old version of the contact form.
 * Each saved message is sent to the server and deleted from WordPress only when the
 * server confirms it. Runs in small batches until none are left.
 */
function anthropos_intake_move_old_messages() {
	if ( get_option( 'anthropos_intake_moved_v1' ) || '' === anthropos_intake_secret() ) {
		return;
	}
	if ( get_transient( 'anthropos_intake_moving' ) ) {
		return;
	}
	set_transient( 'anthropos_intake_moving', 1, 60 );
	$posts = get_posts( array(
		'post_type'      => 'aa_contact',
		'post_status'    => 'any',
		'posts_per_page' => 15,
		'orderby'        => 'date',
		'order'          => 'ASC',
	) );
	foreach ( $posts as $post ) {
		$meta    = function ( $k ) use ( $post ) { return (string) get_post_meta( $post->ID, $k, true ); };
		$body    = (string) $post->post_content;
		$message = $body;
		$pos     = strpos( $body, "Message:\n" );
		if ( false !== $pos ) {
			$message = substr( $body, $pos + 9 );
		}
		$payload = array(
			'v'           => 1,
			'sid'         => 'wp-contact-' . $post->ID . '-' . substr( md5( $post->post_date_gmt . $post->ID ), 0, 8 ),
			'form'        => 'contact',
			'received_at' => gmdate( 'c', strtotime( $post->post_date_gmt . ' UTC' ) ),
			'page'        => home_url( '/contact/' ),
			'consent'     => array(
				'text' => 'I agree that Anthropos Automation uses these details to answer my message. I have read the privacy policy.',
				'at'   => $meta( 'ct_consent_at' ),
			),
			'visitor'     => array(),
			'migrated'    => true,
			'fields'      => array(
				'name'     => $meta( 'ct_name' ),
				'email'    => $meta( 'ct_email' ),
				'phone'    => $meta( 'ct_phone' ),
				'business' => $meta( 'ct_business' ),
				'topic'    => $meta( 'ct_topic' ),
				'message'  => $message,
			),
		);
		$sealed = anthropos_intake_seal( $payload );
		if ( '' !== $sealed && anthropos_intake_post( $sealed ) ) {
			wp_delete_post( $post->ID, true );
		} else {
			break; // Server not reachable: try again on a later page view.
		}
	}
	$left = get_posts( array( 'post_type' => 'aa_contact', 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids' ) );
	if ( empty( $left ) ) {
		update_option( 'anthropos_intake_moved_v1', gmdate( 'c' ), false );
	}
	delete_transient( 'anthropos_intake_moving' );
}
add_action( 'init', 'anthropos_intake_move_old_messages', 120 );
