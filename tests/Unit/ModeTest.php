<?php

declare( strict_types=1 );

dataset(
	'modes',
	[
		'production without setting'  => [ '', 'production', 'off' ],
		'staging without setting'     => [ '', 'staging', 'block' ],
		'development without setting' => [ '', 'development', 'block' ],
		'local without setting'       => [ '', 'local', 'block' ],
		'log on production'           => [ 'log', 'production', 'log' ],
		'block on production'         => [ 'block', 'production', 'block' ],
		'off on staging'              => [ 'off', 'staging', 'off' ],
		'upper case and spaces'       => [ ' LOG ', 'staging', 'log' ],
		'unknown value'               => [ 'send', 'staging', 'block' ],
		'unknown value on production' => [ 'send', 'production', 'off' ],
	]
);

it( 'picks the mode from the setting and the environment', fn( string $configured, string $environment, string $mode ) => expect( trafficflow_mail_log_resolve_mode( $configured, $environment ) )->toBe( $mode ) )->with( 'modes' );

it(
	'lets a site change the mode through the filter',
	function () {
		$GLOBALS['mail_log_test']['environment']                         = 'production';
		$GLOBALS['mail_log_test']['filters']['trafficflow_mail_log_mode'] = fn( string $mode ) => 'off' === $mode ? 'block' : $mode;

		expect( trafficflow_mail_log_mode() )->toBe( 'block' );
	}
);

it(
	'blocks when the filter returns an unknown mode',
	function () {
		$GLOBALS['mail_log_test']['environment']                         = 'production';
		$GLOBALS['mail_log_test']['filters']['trafficflow_mail_log_mode'] = fn() => 'whatever';

		expect( trafficflow_mail_log_mode() )->toBe( 'block' );
	}
);

it(
	'forwards only to a valid address',
	function () {
		$GLOBALS['mail_log_test']['filters']['trafficflow_mail_log_redirect_to'] = fn() => 'team@example.ch';
		expect( trafficflow_mail_log_redirect_to() )->toBe( 'team@example.ch' );

		$GLOBALS['mail_log_test']['filters']['trafficflow_mail_log_redirect_to'] = fn() => 'not an address';
		expect( trafficflow_mail_log_redirect_to() )->toBe( '' );
	}
);
