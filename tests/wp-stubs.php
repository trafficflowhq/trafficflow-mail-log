<?php
/**
 * The WordPress functions the plugin calls, as plain stubs. Tests set values in
 * $GLOBALS['mail_log_test'] and tests/Pest.php resets them after each test.
 *
 * @package TrafficFlowMailLog\Tests
 */

declare( strict_types=1 );

if ( ! function_exists( 'add_action' ) ) {
	function add_action( ...$args ) {
		return true;
	}
}

if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( ...$args ) {
		return true;
	}
}

if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $hook_name, $value, ...$args ) {
		$callback = $GLOBALS['mail_log_test']['filters'][ $hook_name ] ?? null;
		return null === $callback ? $value : $callback( $value, ...$args );
	}
}

if ( ! function_exists( 'wp_get_environment_type' ) ) {
	function wp_get_environment_type() {
		return $GLOBALS['mail_log_test']['environment'] ?? 'staging';
	}
}

if ( ! function_exists( 'is_email' ) ) {
	function is_email( $email ) {
		return false !== filter_var( $email, FILTER_VALIDATE_EMAIL ) ? $email : false;
	}
}

if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	function wp_strip_all_tags( $text ) {
		return trim( strip_tags( $text ) );
	}
}

if ( ! function_exists( 'has_filter' ) ) {
	function has_filter( $hook_name, $callback = false ) {
		return $GLOBALS['mail_log_test']['kses'] ?? false;
	}
}

if ( ! function_exists( 'kses_remove_filters' ) ) {
	function kses_remove_filters() {
		$GLOBALS['mail_log_test']['calls'][] = 'kses_remove_filters';
	}
}

if ( ! function_exists( 'kses_init_filters' ) ) {
	function kses_init_filters() {
		$GLOBALS['mail_log_test']['calls'][] = 'kses_init_filters';
	}
}

if ( ! function_exists( 'wp_insert_post' ) ) {
	function wp_insert_post( $postarr ) {
		$GLOBALS['mail_log_test']['posts'][] = $postarr;
		return count( $GLOBALS['mail_log_test']['posts'] );
	}
}

if ( ! function_exists( 'wp_mail' ) ) {
	function wp_mail( $to, $subject, $message, $headers = '', $attachments = [] ) {
		$GLOBALS['mail_log_test']['sent'][] = [
			'to'          => $to,
			'subject'     => $subject,
			'message'     => $message,
			'headers'     => $headers,
			'attachments' => $attachments,
			'forwarding'  => ! empty( $GLOBALS['trafficflow_mail_log_forwarding'] ),
			'pre'         => trafficflow_mail_log_intercept( null, compact( 'to', 'subject', 'message', 'headers', 'attachments' ) ),
		];
		return true;
	}
}

if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES );
	}
}
