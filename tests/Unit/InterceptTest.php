<?php

declare( strict_types=1 );

/**
 * A mail as wp_mail() hands it to pre_wp_mail.
 *
 * @return array
 */
function mail_log_test_mail(): array {
	return [
		'to'          => [ 'kundin@example.com', 'kunde@example.com' ],
		'subject'     => 'Ihre <b>Bestellung</b>',
		'message'     => '<html><head><style>p{color:red}</style></head><body><p>Danke</p></body></html>',
		'headers'     => [ 'From: Shop <shop@example.ch>', 'Cc: chef@example.com', 'BCC: archiv@example.com', 'Reply-To: hilfe@example.ch' ],
		'attachments' => [ '/tmp/uploads/rechnung-1001.pdf' ],
	];
}

/**
 * Force a mode through the filter.
 *
 * @param string $mode block, log or off.
 * @return void
 */
function mail_log_test_mode( string $mode ): void {
	$GLOBALS['mail_log_test']['filters']['trafficflow_mail_log_mode'] = fn() => $mode;
}

it(
	'stores a mail with its HTML, recipients, headers and attachment names',
	function () {
		$entry = trafficflow_mail_log_entry( mail_log_test_mail() );

		expect( $entry['post_type'] )->toBe( 'trafficflow_mail_log' )
			->and( $entry['post_status'] )->toBe( 'private' )
			->and( $entry['post_title'] )->toBe( 'Ihre Bestellung' )
			->and( $entry['post_content'] )->toBe( mail_log_test_mail()['message'] )
			->and( $entry['meta_input'] )->toBe(
				[
					'_trafficflow_mail_log_to'          => 'kundin@example.com, kunde@example.com',
					'_trafficflow_mail_log_headers'     => "From: Shop <shop@example.ch>\nCc: chef@example.com\nBCC: archiv@example.com\nReply-To: hilfe@example.ch",
					'_trafficflow_mail_log_attachments' => 'rechnung-1001.pdf',
				]
			);
	}
);

it(
	'blocks a mail and reports success when no inbox is set',
	function () {
		mail_log_test_mode( 'block' );

		expect( trafficflow_mail_log_intercept( null, mail_log_test_mail() ) )->toBeTrue()
			->and( $GLOBALS['mail_log_test']['posts'] )->toHaveCount( 1 )
			->and( $GLOBALS['mail_log_test']['sent'] ?? [] )->toBe( [] );
	}
);

it(
	'turns kses off while storing and back on afterwards',
	function () {
		mail_log_test_mode( 'block' );
		$GLOBALS['mail_log_test']['kses'] = 10;

		trafficflow_mail_log_intercept( null, mail_log_test_mail() );

		expect( $GLOBALS['mail_log_test']['calls'] )->toBe( [ 'kses_remove_filters', 'kses_init_filters' ] );
	}
);

it(
	'forwards a blocked mail to the one inbox, without Cc and Bcc, and stores it only once',
	function () {
		mail_log_test_mode( 'block' );
		$GLOBALS['mail_log_test']['filters']['trafficflow_mail_log_redirect_to'] = fn() => 'team@example.ch';

		$result = trafficflow_mail_log_intercept( null, mail_log_test_mail() );
		$sent   = $GLOBALS['mail_log_test']['sent'];

		expect( $result )->toBeTrue()
			->and( $sent )->toHaveCount( 1 )
			->and( $sent[0]['to'] )->toBe( 'team@example.ch' )
			->and( $sent[0]['subject'] )->toBe( '[kundin@example.com, kunde@example.com] Ihre <b>Bestellung</b>' )
			->and( $sent[0]['headers'] )->toBe( [ 'From: Shop <shop@example.ch>', 'Reply-To: hilfe@example.ch' ] )
			->and( $sent[0]['attachments'] )->toBe( [ '/tmp/uploads/rechnung-1001.pdf' ] )
			->and( $sent[0]['forwarding'] )->toBeTrue()
			->and( $sent[0]['pre'] )->toBeNull()
			->and( $GLOBALS['mail_log_test']['posts'] )->toHaveCount( 1 )
			->and( empty( $GLOBALS['trafficflow_mail_log_forwarding'] ) )->toBeTrue();
	}
);

it(
	'stores a copy and lets the mail go out in log mode',
	function () {
		mail_log_test_mode( 'log' );

		expect( trafficflow_mail_log_intercept( null, mail_log_test_mail() ) )->toBeNull()
			->and( $GLOBALS['mail_log_test']['posts'] )->toHaveCount( 1 );
	}
);

it(
	'does nothing in off mode and keeps the decision of earlier filters',
	function () {
		mail_log_test_mode( 'off' );

		expect( trafficflow_mail_log_intercept( false, mail_log_test_mail() ) )->toBeFalse()
			->and( $GLOBALS['mail_log_test']['posts'] ?? [] )->toBe( [] );
	}
);

it(
	'splits header strings and drops empty lines when forwarding',
	function () {
		expect( trafficflow_mail_log_forward_headers( "From: a@example.ch\r\ncc: b@example.ch\n\nX-Shop: 1" ) )
			->toBe( [ 'From: a@example.ch', 'X-Shop: 1' ] );
	}
);
