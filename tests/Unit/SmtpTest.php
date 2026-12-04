<?php

declare( strict_types=1 );

it(
	'keeps WP Mail SMTP from sending while the log blocks',
	function () {
		$GLOBALS['mail_log_test']['filters']['trafficflow_mail_log_mode'] = fn() => 'block';

		expect( trafficflow_mail_log_smtp_do_not_send( false, 'general', 'do_not_send' ) )->toBeTrue()
			->and( trafficflow_mail_log_smtp_do_not_send( 'x', 'general', 'from_email' ) )->toBe( 'x' )
			->and( trafficflow_mail_log_smtp_queue( true ) )->toBeFalse()
			->and( trafficflow_mail_log_smtp_enqueue( true ) )->toBeFalse();
	}
);

it(
	'lets WP Mail SMTP send a forwarded mail',
	function () {
		$GLOBALS['mail_log_test']['filters']['trafficflow_mail_log_mode'] = fn() => 'block';
		$GLOBALS['trafficflow_mail_log_forwarding']                      = true;

		expect( trafficflow_mail_log_smtp_do_not_send( false, 'general', 'do_not_send' ) )->toBeFalse();
	}
);

it(
	'leaves WP Mail SMTP alone in log and off mode',
	function ( string $mode ) {
		$GLOBALS['mail_log_test']['filters']['trafficflow_mail_log_mode'] = fn() => $mode;

		expect( trafficflow_mail_log_smtp_do_not_send( false, 'general', 'do_not_send' ) )->toBeFalse()
			->and( trafficflow_mail_log_smtp_queue( true ) )->toBeTrue()
			->and( trafficflow_mail_log_smtp_enqueue( true ) )->toBeTrue();
	}
)->with( [ 'log', 'off' ] );

it(
	'shows plain text with line breaks and HTML as sent',
	function () {
		expect( trafficflow_mail_log_preview_body( "Hallo\n<Welt>" ) )->toBe( "Hallo\n<Welt>" )
			->and( trafficflow_mail_log_preview_body( "Hallo\nWelt" ) )->toBe( "Hallo<br />\nWelt" );
	}
);
