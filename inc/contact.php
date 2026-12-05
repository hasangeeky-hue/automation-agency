<?php
/**
 * Contact form (v6.1).
 *
 * The form itself is static HTML on /contact/ (redesign/pages/contact.html).
 * This file receives it: it checks the message, saves it as a private
 * "Contact message" in WordPress, emails it, and fires a hook so later
 * automation (a Twilio or n8n step) can react without touching this file.
 * Saved messages are deleted automatically after 12 months, as the privacy
 * policy says.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Where contact messages are emailed. */
function anthropos_contact_email() {
	return apply_filters( 'anthropos_contact_email', 'contact@anthropos-automation.com' );
}

/** Optional address that receives every message as JSON ('' = off). */
function anthropos_contact_webhook_url() {
	return apply_filters( 'anthropos_contact_webhook_url', '' );
}

/** How many months a saved message is kept. */
function anthropos_contact_keep_months() {
	return max( 1, (int) apply_filters( 'anthropos_contact_keep_months', 12 ) );
}

/** The private list "Contact messages" in the WordPress admin. */
function anthropos_contact_register() {
	register_post_type( 'aa_contact', array(
		'labels'              => array(
			'name'          => 'Contact messages',
			'singular_name' => 'Contact message',
			'menu_name'     => 'Contact messages',
			'edit_item'     => 'Contact message',
			'search_items'  => 'Search messages',
			'not_found'     => 'No messages yet',
		),
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => true,
		'show_in_rest'        => false,
		'exclude_from_search' => true,
		'publicly_queryable'  => false,
		'has_archive'         => false,
		'rewrite'             => false,
		'query_var'           => false,
		'menu_icon'           => 'dashicons-email-alt',
		'menu_position'       => 26,
		'supports'            => array( 'title', 'editor' ),
		'capability_type'     => 'page',
		'map_meta_cap'        => true,
		'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
	) );
	if ( ! wp_next_scheduled( 'anthropos_contact_purge' ) ) {
		wp_schedule_event( time() + 3600, 'daily', 'anthropos_contact_purge' );
	}
}
add_action( 'init', 'anthropos_contact_register' );

/** A text field from the form, cleaned and cut to a sane length. */
function anthropos_contact_field( $key, $max ) {
	if ( ! isset( $_POST[ $key ] ) || ! is_string( $_POST[ $key ] ) ) { return ''; }
	$value = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
	return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $max ) : substr( $value, 0, $max );
}

/** Send the visitor back to the contact page with the result. */
function anthropos_contact_back( $result ) {
	wp_safe_redirect( add_query_arg( 'sent', $result, home_url( '/contact/' ) ) . '#form' );
	exit;
}

/** Receive a message from the contact form. */
function anthropos_handle_contact() {
	if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
		wp_safe_redirect( home_url( '/contact/' ) );
		exit;
	}
	// Spam traps: the hidden field stays empty for people, and nobody sends a form within two seconds.
	// Both answer "sent" so that an automated sender learns nothing.
	if ( ! empty( $_POST['ct_website'] ) ) {
		anthropos_contact_back( '1' );
	}
	if ( isset( $_POST['ct_t'] ) && '' !== $_POST['ct_t'] && (int) $_POST['ct_t'] < 2 ) {
		anthropos_contact_back( '1' );
	}

	$name    = anthropos_contact_field( 'ct_name', 120 );
	$biz     = anthropos_contact_field( 'ct_biz', 160 );
	$phone   = anthropos_contact_field( 'ct_phone', 40 );
	$topic   = anthropos_contact_field( 'ct_topic', 80 );
	$email   = isset( $_POST['ct_email'] ) && is_string( $_POST['ct_email'] ) ? sanitize_email( wp_unslash( $_POST['ct_email'] ) ) : '';
	$message = isset( $_POST['ct_message'] ) && is_string( $_POST['ct_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ct_message'] ) ) : '';
	if ( strlen( $message ) > 20000 ) {
		$message = substr( $message, 0, 20000 );
	}
	if ( '' === $name || '' === $message || ! is_email( $email ) || empty( $_POST['ct_consent'] ) ) {
		anthropos_contact_back( '0' );
	}

	// At most five messages an hour from one connection. Only a one-way code of the address is kept, for one hour.
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';
	$key   = 'aa_ct_' . substr( md5( wp_salt( 'nonce' ) . '|' . $ip ), 0, 24 );
	$count = (int) get_transient( $key );
	if ( $count >= 5 ) {
		anthropos_contact_back( 'limit' );
	}
	set_transient( $key, $count + 1, HOUR_IN_SECONDS );

	$lines = array(
		'Name:     ' . $name,
		'Business: ' . ( '' !== $biz ? $biz : '-' ),
		'Email:    ' . $email,
		'Phone:    ' . ( '' !== $phone ? $phone : '-' ),
		'Topic:    ' . ( '' !== $topic ? $topic : '-' ),
		'',
		'Message:',
		$message,
	);
	$body = implode( "\n", $lines );

	$post_id = wp_insert_post( array(
		'post_type'    => 'aa_contact',
		'post_status'  => 'private',
		'post_title'   => $name . ( '' !== $biz ? ', ' . $biz : '' ),
		'post_content' => $body,
	) );
	if ( $post_id && ! is_wp_error( $post_id ) ) {
		update_post_meta( $post_id, 'ct_name', $name );
		update_post_meta( $post_id, 'ct_email', $email );
		update_post_meta( $post_id, 'ct_phone', $phone );
		update_post_meta( $post_id, 'ct_business', $biz );
		update_post_meta( $post_id, 'ct_topic', $topic );
		update_post_meta( $post_id, 'ct_consent_at', gmdate( 'c' ) );
	} else {
		$post_id = 0;
	}

	$mailed = wp_mail(
		anthropos_contact_email(),
		'Contact form: ' . $name . ( '' !== $topic ? ' (' . $topic . ')' : '' ),
		$body . "\n\nSent from " . home_url( '/contact/' ) . "\n",
		array( 'Reply-To: ' . $email )
	);

	$entry = array(
		'id'       => (int) $post_id,
		'received' => gmdate( 'c' ),
		'name'     => $name,
		'business' => $biz,
		'email'    => $email,
		'phone'    => $phone,
		'topic'    => $topic,
		'message'  => $message,
		'source'   => home_url( '/contact/' ),
	);
	/** For later automation: fires once for every accepted contact message. */
	do_action( 'anthropos_contact_received', $entry );

	$hook = trim( (string) anthropos_contact_webhook_url() );
	if ( '' !== $hook ) {
		wp_remote_post( $hook, array(
			'timeout'  => 8,
			'blocking' => false,
			'headers'  => array( 'Content-Type' => 'application/json' ),
			'body'     => wp_json_encode( $entry ),
		) );
	}

	// "Sent" only if the message is safe somewhere: saved, or emailed.
	anthropos_contact_back( ( $post_id || $mailed ) ? '1' : '0' );
}
add_action( 'admin_post_nopriv_anthropos_contact', 'anthropos_handle_contact' );
add_action( 'admin_post_anthropos_contact', 'anthropos_handle_contact' );

/** Daily: delete saved messages that are older than the storage period. */
function anthropos_contact_purge() {
	$old = get_posts( array(
		'post_type'      => 'aa_contact',
		'post_status'    => 'any',
		'posts_per_page' => 50,
		'fields'         => 'ids',
		'date_query'     => array( array( 'before' => anthropos_contact_keep_months() . ' months ago' ) ),
	) );
	foreach ( $old as $old_id ) {
		wp_delete_post( (int) $old_id, true );
	}
}
add_action( 'anthropos_contact_purge', 'anthropos_contact_purge' );
