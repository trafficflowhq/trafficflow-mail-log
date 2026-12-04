<?php

declare( strict_types=1 );

uses()->afterEach(
	function () {
		unset( $GLOBALS['mail_log_test'], $GLOBALS['trafficflow_mail_log_forwarding'] );
	}
)->in( 'Unit' );
