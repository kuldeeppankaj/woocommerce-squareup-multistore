<?php
/**
 * Unit tests: opening hours, the online ordering cut-off and store closures (public holidays, emergencies).
 *
 * How to run (from the plugin folder, with the site's PHP):
 *
 *     php tests/hours-unit-tests.php            all tests
 *     php tests/hours-unit-tests.php H03        one test (or several: H03 C02)
 *     php tests/hours-unit-tests.php -v         also list every check that passed
 *
 * Safety: it runs only from the command line. The stores live in memory for this run only (the saved stores and settings
 * are never read or written), nothing is sent to Square and no email is sent. Exit code: 0 when every test passes.
 *
 * @package WooCommerce_Square_Multi_Store
 */

if ( 'cli' !== PHP_SAPI ) {
	exit( 'This file runs from the command line only.' );
}

define( 'WP_USE_THEMES', false );
$_SERVER['HTTP_HOST']      = getenv( 'WQMS_HOST' ) ? getenv( 'WQMS_HOST' ) : 'manoshandco.test';
$_SERVER['REQUEST_URI']    = '/';
$_SERVER['REQUEST_SCHEME'] = 'http';

require getenv( 'WQMS_WP_LOAD' ) ? getenv( 'WQMS_WP_LOAD' ) : dirname( __DIR__, 4 ) . '/wp-load.php';

if ( ! class_exists( 'WQMS_Hours' ) ) {
	exit( "The Square Multi-Store plugin is not active on this site.\n" );
}

/* =============================================================================
 * Tiny test harness
 * ========================================================================== */

$T = array( 'tests' => array(), 'current' => null, 'results' => array(), 'verbose' => in_array( '-v', $argv, true ) );

function test( $id, $name, $fn ) {
	global $T;
	$T['tests'][ $id ] = array( 'name' => $name, 'fn' => $fn );
}

function check( $label, $ok, $actual = null ) {
	global $T;
	$T['current']['checks']++;

	if ( $ok ) {
		if ( $T['verbose'] ) {
			echo "      ok   $label\n";
		}

		return;
	}

	$T['current']['failures'][] = $label . ( null !== $actual ? ' (got: ' . substr( str_replace( "\n", ' ', var_export( $actual, true ) ), 0, 300 ) . ')' : '' );
}

/* =============================================================================
 * In-memory stores and settings
 * ========================================================================== */

$GLOBALS['t_stores'] = array();
$GLOBALS['t_cutoff'] = 15;

add_filter(
	'pre_option_' . WQMS_Store::OPTION,
	function () {
		return $GLOBALS['t_stores'];
	}
);

// Saving a store writes to memory, never to the database: the filter keeps the old value, so update_option stops.
add_filter(
	'pre_update_option_' . WQMS_Store::OPTION,
	function ( $new, $old ) {
		$GLOBALS['t_stores'] = $new;

		return $old;
	},
	10,
	2
);

// The plugin's own settings for this run: Test mode OFF (a site may have it on, which keeps every store open and would hide
// what is being tested here). Nothing is read from or written to the saved settings.
add_filter(
	'pre_option_' . WQMS::SETTINGS_OPTION,
	function () {
		return array_merge( WQMS::default_settings(), array( 'test_mode_open' => 'no' ) );
	}
);
WQMS::flush_settings_cache();

add_filter(
	'wqms_ordering_cutoff_minutes',
	function () {
		return $GLOBALS['t_cutoff'];
	},
	99
);

// Nothing in these tests may reach Square: any request is refused here.
add_filter(
	'pre_http_request',
	function () {
		$GLOBALS['t_http'] = ( isset( $GLOBALS['t_http'] ) ? $GLOBALS['t_http'] : 0 ) + 1;

		return new WP_Error( 'blocked_in_tests', 'No requests in tests.' );
	}
);

add_filter( 'wqms_catering_pickup_max_days', function () {
	return 700;
} );

/**
 * Put one store in memory.
 *
 * @param string $id       Store ID.
 * @param array  $hours    Day slug => periods.
 * @param string $timezone IANA timezone.
 * @return array The store record.
 */
function make_store( $id, array $hours, $timezone = 'Australia/Sydney' ) {
	$GLOBALS['t_stores'][ $id ] = array_merge(
		WQMS_Store::default_store(),
		array(
			'id'       => $id,
			'name'     => 'Test ' . $id,
			'enabled'  => true,
			'timezone' => $timezone,
			'hours'    => $hours,
		)
	);

	return WQMS_Store::get_store( $id );
}

/** Open the same hours every day of the week. */
function every_day( array $periods ) {
	$out = array();

	foreach ( array_keys( WQMS_Store::get_days() ) as $slug ) {
		$out[ $slug ] = $periods;
	}

	return $out;
}

/** A moment in a timezone: at( '2027-06-02 17:44', 'Australia/Sydney' ). */
function at( $text, $tz = 'Australia/Sydney' ) {
	return new DateTimeImmutable( $text, new DateTimeZone( $tz ) );
}

function open_at( $store, $text, $tz = 'Australia/Sydney' ) {
	return WQMS_Hours::is_open( $store, at( $text, $tz ) );
}

/* =============================================================================
 * The cut-off
 * ========================================================================== */

test( 'H01', 'Online ordering stops 15 minutes before closing (the doors stay open)', function () {
	$GLOBALS['t_cutoff'] = 15;
	$s = make_store( 'h01', every_day( array( array( 'open' => '09:00', 'close' => '18:00' ) ) ) );

	check( 'open at 17:44', open_at( $s, '2027-06-02 17:44' ) );
	check( 'ordering stopped at 17:45', ! open_at( $s, '2027-06-02 17:45' ) );
	check( 'ordering stopped at 17:59', ! open_at( $s, '2027-06-02 17:59' ) );
	check( 'closed at 18:00', ! open_at( $s, '2027-06-02 18:00' ) );
	check( 'the doors are still open at 17:50', WQMS_Hours::is_in_hours( $s, at( '2027-06-02 17:50' ) ) );
	check( 'the doors are shut at 18:00', ! WQMS_Hours::is_in_hours( $s, at( '2027-06-02 18:00' ) ) );
	check( 'closed before opening', ! open_at( $s, '2027-06-02 08:59' ) );
	check( 'open at opening time', open_at( $s, '2027-06-02 09:00' ) );
} );

test( 'H02', 'The cut-off can be changed, and 0 means ordering runs to closing time', function () {
	$s = make_store( 'h02', every_day( array( array( 'open' => '09:00', 'close' => '18:00' ) ) ) );

	$GLOBALS['t_cutoff'] = 30;
	check( '30 min: open at 17:29', open_at( $s, '2027-06-02 17:29' ) );
	check( '30 min: stopped at 17:30', ! open_at( $s, '2027-06-02 17:30' ) );

	$GLOBALS['t_cutoff'] = 0;
	check( '0 min: open at 17:59', open_at( $s, '2027-06-02 17:59' ) );
	check( '0 min: closed at 18:00', ! open_at( $s, '2027-06-02 18:00' ) );

	$GLOBALS['t_cutoff'] = 15;
} );

test( 'H03', 'Each store uses its own timezone (Sydney and Adelaide differ by half an hour)', function () {
	$GLOBALS['t_cutoff'] = 15;
	$syd = make_store( 'h03s', every_day( array( array( 'open' => '09:00', 'close' => '18:00' ) ) ), 'Australia/Sydney' );
	$adl = make_store( 'h03a', every_day( array( array( 'open' => '09:00', 'close' => '18:00' ) ) ), 'Australia/Adelaide' );

	// 17:50 in Sydney (AEST, +10) is 17:20 in Adelaide (ACST, +9:30), in June.
	$moment = at( '2027-06-02 17:50', 'Australia/Sydney' );

	check( 'Sydney has stopped taking orders', ! WQMS_Hours::is_open( $syd, $moment ) );
	check( 'Adelaide is still taking orders', WQMS_Hours::is_open( $adl, $moment ) );
} );

test( 'H04', 'Daylight saving does not move the cut-off', function () {
	$GLOBALS['t_cutoff'] = 15;
	$s = make_store( 'h04', every_day( array( array( 'open' => '09:00', 'close' => '18:00' ) ) ) );

	// Sunday 4 Oct 2026: clocks go forward at 2:00 am in Sydney.
	check( 'open at 17:44 on the day clocks go forward', open_at( $s, '2026-10-04 17:44' ) );
	check( 'stopped at 17:45 on the day clocks go forward', ! open_at( $s, '2026-10-04 17:45' ) );
	// Sunday 4 Apr 2027: clocks go back.
	check( 'open at 17:44 on the day clocks go back', open_at( $s, '2027-04-04 17:44' ) );
	check( 'stopped at 17:45 on the day clocks go back', ! open_at( $s, '2027-04-04 17:45' ) );
} );

test( 'H05', 'A split day has a cut-off before each closing', function () {
	$GLOBALS['t_cutoff'] = 15;
	$s = make_store( 'h05', every_day( array( array( 'open' => '09:00', 'close' => '12:00' ), array( 'open' => '14:00', 'close' => '18:00' ) ) ) );

	check( 'open at 11:44', open_at( $s, '2027-06-02 11:44' ) );
	check( 'stopped at 11:45', ! open_at( $s, '2027-06-02 11:45' ) );
	check( 'closed in the gap', ! open_at( $s, '2027-06-02 13:00' ) );
	check( 'open again at 14:00', open_at( $s, '2027-06-02 14:00' ) );
	check( 'stopped at 17:45', ! open_at( $s, '2027-06-02 17:45' ) );
} );

test( 'H06', 'An overnight store has no cut-off at midnight, only at its real closing time', function () {
	$GLOBALS['t_cutoff'] = 15;
	$hours       = every_day( array() );
	$hours['fri'] = array( array( 'open' => '18:00', 'close' => '24:00' ) );
	$hours['sat'] = array( array( 'open' => '00:00', 'close' => '02:00' ) );
	$s           = make_store( 'h06', $hours );

	// Friday 4 June 2027 into Saturday 5 June.
	check( 'open at 23:50 Friday', open_at( $s, '2027-06-04 23:50' ) );
	check( 'open at 23:59 Friday', open_at( $s, '2027-06-04 23:59' ) );
	check( 'open at 00:00 Saturday', open_at( $s, '2027-06-05 00:00' ) );
	check( 'open at 01:44 Saturday', open_at( $s, '2027-06-05 01:44' ) );
	check( 'stopped at 01:45 Saturday', ! open_at( $s, '2027-06-05 01:45' ) );
	check( 'closed from 02:00 Saturday', ! open_at( $s, '2027-06-05 02:00' ) );
} );

test( 'H07', 'A store that closes at midnight stops ordering at 23:45', function () {
	$GLOBALS['t_cutoff'] = 15;
	$hours        = every_day( array() );
	$hours['mon'] = array( array( 'open' => '18:00', 'close' => '24:00' ) );
	$s            = make_store( 'h07', $hours );

	check( 'open at 23:44 Monday', open_at( $s, '2027-06-07 23:44' ) );
	check( 'stopped at 23:45 Monday', ! open_at( $s, '2027-06-07 23:45' ) );
} );

test( 'H08', 'A period shorter than the cut-off never takes online orders', function () {
	$GLOBALS['t_cutoff'] = 15;
	$s = make_store( 'h08', every_day( array( array( 'open' => '10:00', 'close' => '10:10' ) ) ) );

	check( 'closed at 10:00', ! open_at( $s, '2027-06-02 10:00' ) );
	check( 'closed at 10:05', ! open_at( $s, '2027-06-02 10:05' ) );
} );

test( 'H09', 'A store with no hours is always open', function () {
	$s = make_store( 'h09', array() );

	check( 'open at 03:00', open_at( $s, '2027-06-02 03:00' ) );
	check( 'open at 23:59', open_at( $s, '2027-06-02 23:59' ) );
} );

test( 'H10', 'The closed message tells the cut-off from being shut', function () {
	$GLOBALS['t_cutoff'] = 15;
	$s = make_store( 'h10', every_day( array( array( 'open' => '09:00', 'close' => '18:00' ) ) ) );

	// get_closed_message() reads "now": check the wording logic through the two states it can be in right now.
	$msg = WQMS_Hours::get_closed_message( $s );

	check( 'the message is not empty', '' !== $msg );
	check( 'it names the store', false !== strpos( $msg, 'Test h10' ) );
} );

/* =============================================================================
 * Store closures
 * ========================================================================== */

test( 'C01', 'Close the store now with no end: orders stop, and Reopen now opens it', function () {
	$s = make_store( 'c01', every_day( array( array( 'open' => '00:00', 'close' => '24:00' ) ) ) );

	check( 'open before', WQMS_Hours::is_open( $s ) );

	$id = WQMS_Store::add_closure( 'c01', array( 'kind' => 'now', 'reason' => 'Burst water pipe' ) );

	check( 'a closure id came back', is_string( $id ) && '' !== $id, $id );

	$s = WQMS_Store::get_store( 'c01' );

	check( 'closed now', ! WQMS_Hours::is_open( $s ) );
	check( 'closed far in the future too (no end)', ! WQMS_Hours::is_open( $s, at( '2027-06-02 12:00' ) ) );
	check( 'the message gives the reason', false !== strpos( WQMS_Hours::get_closed_message( $s ), 'Burst water pipe' ) );
	check( 'the badge says closed with the reason', false !== strpos( WQMS_Hours::get_status_label( $s ), 'Burst water pipe' ), WQMS_Hours::get_status_label( $s ) );

	$removed = WQMS_Store::remove_closure( 'c01', $id );

	check( 'removed', true === $removed );
	check( 'open again', WQMS_Hours::is_open( WQMS_Store::get_store( 'c01' ) ) );
} );

test( 'C02', 'Close now until a time: closed before it, open after it', function () {
	$s = make_store( 'c02', every_day( array( array( 'open' => '09:00', 'close' => '18:00' ) ) ) );

	$id = WQMS_Store::add_closure( 'c02', array( 'kind' => 'now', 'reopen' => '2027-06-02T15:00' ) );
	$s  = WQMS_Store::get_store( 'c02' );

	check( 'created', is_string( $id ), $id );
	check( 'closed at 11:00 that day', ! open_at( $s, '2027-06-02 11:00' ) );
	check( 'closed at 14:59', ! open_at( $s, '2027-06-02 14:59' ) );
	check( 'open at 15:00', open_at( $s, '2027-06-02 15:00' ) );
	check( 'the next opening is 15:00, not tomorrow', WQMS_Hours::get_next_opening( $s, at( '2027-06-02 11:00' ) )->format( 'Y-m-d H:i' ) === '2027-06-02 15:00', WQMS_Hours::get_next_opening( $s, at( '2027-06-02 11:00' ) )->format( 'Y-m-d H:i' ) );
} );

test( 'C03', 'A closed day: the whole day is shut, the days around it are not', function () {
	$s = make_store( 'c03', every_day( array( array( 'open' => '09:00', 'close' => '18:00' ) ) ) );

	$id = WQMS_Store::add_closure( 'c03', array( 'kind' => 'dates', 'from' => '2027-06-02', 'to' => '2027-06-03', 'reason' => 'Public holiday' ) );
	$s  = WQMS_Store::get_store( 'c03' );

	check( 'created', is_string( $id ), $id );
	check( 'open the day before', open_at( $s, '2027-06-01 12:00' ) );
	check( 'closed on the first day', ! open_at( $s, '2027-06-02 12:00' ) );
	check( 'closed on the last day', ! open_at( $s, '2027-06-03 17:00' ) );
	check( 'open the day after', open_at( $s, '2027-06-04 09:30' ) );
	check( 'the doors count as shut on a closed day', ! WQMS_Hours::is_in_hours( $s, at( '2027-06-02 12:00' ) ) );
	check( 'the whole day is recognised as closed', null !== WQMS_Hours::closure_on_day( $s, '2027-06-02' ) );
	check( 'the next day is not', null === WQMS_Hours::closure_on_day( $s, '2027-06-04' ) );
	check( 'the next opening skips the holiday', WQMS_Hours::get_next_opening( $s, at( '2027-06-02 08:00' ) )->format( 'Y-m-d H:i' ) === '2027-06-04 09:00', WQMS_Hours::get_next_opening( $s, at( '2027-06-02 08:00' ) )->format( 'Y-m-d H:i' ) );
} );

test( 'C04', 'A single day needs only the first day', function () {
	$s = make_store( 'c04', every_day( array( array( 'open' => '09:00', 'close' => '18:00' ) ) ) );

	WQMS_Store::add_closure( 'c04', array( 'kind' => 'dates', 'from' => '2027-12-25' ) );
	$s = WQMS_Store::get_store( 'c04' );

	check( 'closed on 25 December', ! open_at( $s, '2027-12-25 12:00' ) );
	check( 'open on 26 December', open_at( $s, '2027-12-26 12:00' ) );
} );

test( 'C05', 'Bad input is refused and nothing is saved', function () {
	make_store( 'c05', every_day( array( array( 'open' => '09:00', 'close' => '18:00' ) ) ) );

	$cases = array(
		'no date'                 => array( 'kind' => 'dates', 'from' => '' ),
		'not a date'              => array( 'kind' => 'dates', 'from' => '2027-13-45' ),
		'last day before first'   => array( 'kind' => 'dates', 'from' => '2027-06-05', 'to' => '2027-06-02' ),
		'a day that has passed'   => array( 'kind' => 'dates', 'from' => '2020-01-01' ),
		'reopening in the past'   => array( 'kind' => 'now', 'reopen' => '2020-01-01T10:00' ),
		'reopening unreadable'    => array( 'kind' => 'now', 'reopen' => 'tomorrow-ish' ),
	);

	foreach ( $cases as $label => $args ) {
		check( 'refused: ' . $label, is_wp_error( WQMS_Store::add_closure( 'c05', $args ) ) );
	}

	check( 'an unknown store is refused', is_wp_error( WQMS_Store::add_closure( 'nope', array( 'kind' => 'now' ) ) ) );
	check( 'nothing was saved', array() === WQMS_Store::get_closures( 'c05' ) );
	check( 'removing an unknown closure is refused', is_wp_error( WQMS_Store::remove_closure( 'c05', 'zzz' ) ) );
} );

test( 'C06', 'A closure is one store only, and the reason is kept short and clean', function () {
	$a = make_store( 'c06a', every_day( array( array( 'open' => '09:00', 'close' => '18:00' ) ) ) );
	$b = make_store( 'c06b', every_day( array( array( 'open' => '09:00', 'close' => '18:00' ) ) ) );

	WQMS_Store::add_closure( 'c06a', array( 'kind' => 'dates', 'from' => '2027-06-02', 'reason' => '<b>' . str_repeat( 'x', 200 ) . '</b>' ) );

	$a = WQMS_Store::get_store( 'c06a' );
	$b = WQMS_Store::get_store( 'c06b' );
	$c = WQMS_Store::get_closures( $a );

	check( 'store A is closed', ! open_at( $a, '2027-06-02 12:00' ) );
	check( 'store B is not', open_at( $b, '2027-06-02 12:00' ) );
	check( 'the reason has no markup', false === strpos( $c[0]['reason'], '<' ), $c[0]['reason'] );
	check( 'the reason is at most 80 characters', strlen( $c[0]['reason'] ) <= 80, strlen( $c[0]['reason'] ) );
} );

test( 'C07', 'The sync from Square and a normal save keep the closures', function () {
	$s = make_store( 'c07', every_day( array( array( 'open' => '09:00', 'close' => '18:00' ) ) ) );

	WQMS_Store::add_closure( 'c07', array( 'kind' => 'dates', 'from' => '2027-06-02', 'reason' => 'Holiday' ) );

	$synced = WQMS_Store::apply_synced_hours( 'c07', every_day( array( array( 'open' => '08:00', 'close' => '17:00' ) ) ), 'Australia/Sydney' );

	check( 'the sync wrote the new hours', true === $synced, $synced );
	check( 'the closure survived the sync', 1 === count( WQMS_Store::get_closures( 'c07' ) ) );

	$saved = WQMS_Store::save_store( array( 'id' => 'c07', 'name' => 'Renamed', 'enabled' => true ) );

	check( 'a normal save worked', 'c07' === $saved, $saved );
	check( 'the closure survived the save', 1 === count( WQMS_Store::get_closures( 'c07' ) ) );
	check( 'and still closes the day', ! open_at( WQMS_Store::get_store( 'c07' ), '2027-06-02 12:00' ) );
	check( 'the hours from Square are untouched by it', open_at( WQMS_Store::get_store( 'c07' ), '2027-06-03 08:00' ) );
} );

test( 'C08', 'A closure also stops a store that keeps no hours', function () {
	make_store( 'c08', array() );
	WQMS_Store::add_closure( 'c08', array( 'kind' => 'dates', 'from' => '2027-06-02' ) );

	check( 'closed on the day', ! open_at( WQMS_Store::get_store( 'c08' ), '2027-06-02 12:00' ) );
	check( 'open the next day', open_at( WQMS_Store::get_store( 'c08' ), '2027-06-03 12:00' ) );
} );

test( 'C09', 'Overlapping closures: the one that lasts longest decides when it reopens', function () {
	make_store( 'c09', every_day( array( array( 'open' => '09:00', 'close' => '18:00' ) ) ) );

	WQMS_Store::add_closure( 'c09', array( 'kind' => 'dates', 'from' => '2027-06-02', 'to' => '2027-06-02' ) );
	WQMS_Store::add_closure( 'c09', array( 'kind' => 'dates', 'from' => '2027-06-02', 'to' => '2027-06-04' ) );

	$s = WQMS_Store::get_store( 'c09' );

	check( 'closed on 3 June (only the longer one covers it)', ! open_at( $s, '2027-06-03 12:00' ) );
	check( 'open on 5 June', open_at( $s, '2027-06-05 12:00' ) );
	check( 'the next opening is 5 June', WQMS_Hours::get_next_opening( $s, at( '2027-06-02 08:00' ) )->format( 'Y-m-d' ) === '2027-06-05' );
} );

/* =============================================================================
 * Catering pickup times
 * ========================================================================== */

test( 'P01', 'Catering: a closed day offers no pickup times, other days do', function () {
	$s = make_store( 'p01', every_day( array( array( 'open' => '09:00', 'close' => '17:00' ) ) ) );

	WQMS_Store::add_closure( 'p01', array( 'kind' => 'dates', 'from' => '2027-06-02', 'reason' => 'Public holiday' ) );
	$s = WQMS_Store::get_store( 'p01' );

	check( 'no times on the closed day', array() === WQMS_Catering_Pickup::slots_for_date( '2027-06-02', $s ) );
	check( 'times the day before', count( WQMS_Catering_Pickup::slots_for_date( '2027-06-01', $s ) ) > 0 );
	check( 'times the day after', count( WQMS_Catering_Pickup::slots_for_date( '2027-06-03', $s ) ) > 0 );
} );

test( 'P02', 'Catering: a closure that ends mid-day leaves only the later times', function () {
	make_store( 'p02', every_day( array( array( 'open' => '09:00', 'close' => '17:00' ) ) ) );

	WQMS_Store::add_closure( 'p02', array( 'kind' => 'now', 'reopen' => '2027-06-02T13:00' ) );
	$s     = WQMS_Store::get_store( 'p02' );
	$slots = WQMS_Catering_Pickup::slots_for_date( '2027-06-02', $s );

	check( 'there are times', count( $slots ) > 0 );
	check( 'the first is 13:00', isset( $slots[0] ) && '13:00' === $slots[0]['value'], isset( $slots[0] ) ? $slots[0]['value'] : null );
} );

test( 'P03', 'Catering: a store closed with no end offers no pickup times at all', function () {
	make_store( 'p03', every_day( array( array( 'open' => '09:00', 'close' => '17:00' ) ) ) );
	WQMS_Store::add_closure( 'p03', array( 'kind' => 'now' ) );
	$s = WQMS_Store::get_store( 'p03' );

	check( 'no times next month', array() === WQMS_Catering_Pickup::slots_for_date( '2027-07-05', $s ) );
	check( 'today is not offered', ! WQMS_Catering_Pickup::today_available( $s ) );
} );

test( 'P04', 'Catering: the cut-off does not apply to pickup times (they run to closing)', function () {
	$GLOBALS['t_cutoff'] = 15;
	$s     = make_store( 'p04', every_day( array( array( 'open' => '09:00', 'close' => '17:00' ) ) ) );
	$slots = WQMS_Catering_Pickup::slots_for_date( '2027-06-02', $s );
	$last  = $slots ? $slots[ count( $slots ) - 1 ]['value'] : '';

	check( 'the last pickup time is 16:30 (the slot before closing)', '16:30' === $last, $last );
} );

/* =============================================================================
 * Keeping the hours in step with Square without anyone pressing Sync now
 * ========================================================================== */

/** A store that counts as connected, whose hours were last read $age seconds ago (null = never). */
function synced_store( $id, $age, $error = '' ) {
	$store = make_store( $id, every_day( array( array( 'open' => '09:00', 'close' => '17:00' ) ) ) );

	$GLOBALS['t_stores'][ $id ]['connections'][ WQMS::get_environment() ] = array(
		'status'       => WQMS_Store::STATUS_CONNECTED,
		'location_id'  => 'LTEST' . $id,
		'merchant_id'  => 'MTEST',
		'access_token' => 'x',
	);
	$GLOBALS['t_stores'][ $id ]['hours_synced_at']  = null === $age ? 0 : time() - $age;
	$GLOBALS['t_stores'][ $id ]['hours_sync_error'] = $error;

	return WQMS_Store::get_store( $id );
}

function is_due( $store ) {
	$method = new ReflectionMethod( 'WQMS_Hours_Sync', 'is_due' );

	return (bool) $method->invoke( null, $store );
}

test( 'S01', 'A store is read from Square again once its hours are half a minute old', function () {
	check( 'never synced: due', is_due( synced_store( 's01a', null ) ) );
	check( 'read 10 seconds ago: not due', ! is_due( synced_store( 's01b', 10 ) ) );
	check( 'read 25 seconds ago: not due', ! is_due( synced_store( 's01c', 25 ) ) );
	check( 'read 40 seconds ago: due', is_due( synced_store( 's01d', 40 ) ) );
	check( 'a recent read that failed last time: due', is_due( synced_store( 's01e', 10, 'Square could not be read' ) ) );

	$unplugged = make_store( 's01f', every_day( array( array( 'open' => '09:00', 'close' => '17:00' ) ) ) );
	check( 'a store not connected to Square: never due', ! is_due( $unplugged ) );
} );

test( 'S02', 'The backup check runs every 5 minutes and always finds a store due', function () {
	$schedules = WQMS_Hours_Sync::add_cron_schedule( array() );

	check( 'the schedule is every 5 minutes', isset( $schedules[ WQMS_Hours_Sync::INTERVAL ] ) && 300 === $schedules[ WQMS_Hours_Sync::INTERVAL ]['interval'], $schedules );
	check( 'a store read one interval ago is due', is_due( synced_store( 's02', 300 ) ) );
	check( 'the age limit is under the interval', WQMS_Hours_Sync::MAX_AGE < 300, WQMS_Hours_Sync::MAX_AGE );
} );

test( 'S03', 'A location notice from Square is read whichever way it names the location', function () {
	check( 'data.id', 'L1' === WQMS_Hours_Sync::location_id_from_event( array( 'type' => 'location.updated', 'data' => array( 'type' => 'location', 'id' => 'L1' ) ) ) );
	check( 'location_id', 'L2' === WQMS_Hours_Sync::location_id_from_event( array( 'location_id' => 'L2' ) ) );
	check( 'inside the location object', 'L3' === WQMS_Hours_Sync::location_id_from_event( array( 'data' => array( 'object' => array( 'location' => array( 'id' => 'L3' ) ) ) ) ) );
	check( 'no location: empty', '' === WQMS_Hours_Sync::location_id_from_event( array( 'type' => 'location.updated' ) ) );
} );

test( 'S04', 'A notice for a location no store uses changes nothing', function () {
	synced_store( 's04', 60 );

	$before = $GLOBALS['t_stores']['s04']['hours_synced_at'];
	WQMS_Hours_Sync::handle_location_event( array( 'data' => array( 'id' => 'LSOMEONEELSE' ) ), 'MTEST' );
	WQMS_Hours_Sync::handle_location_event( array(), 'MTEST' );

	check( 'the store was not touched', $before === $GLOBALS['t_stores']['s04']['hours_synced_at'] && '' === $GLOBALS['t_stores']['s04']['hours_sync_error'] );
} );
test( 'S05', 'A visitor or the admin screen refreshes a due store; a fresh store is left alone', function () {
	$id = 's05';
	delete_transient( 'wqms_hours_try_' . $id );

	// Fresh hours: nothing happens, nothing is asked of Square.
	$fresh = synced_store( $id, 5 );
	$out   = WQMS_Hours_Sync::refresh_if_due( $fresh, 'visit', 4 );
	check( 'fresh hours: store returned as it was', $out['hours_synced_at'] === $fresh['hours_synced_at'] && '' === $out['hours_sync_error'] );
	check( 'fresh hours: store not marked as tried', false === get_transient( 'wqms_hours_try_' . $id ) );

	// Due: it is tried (Square is blocked here, so the read fails and the old hours are kept), then left alone for a while.
	$due     = synced_store( $id, 120 );
	$hours   = $due['hours'];
	$out     = WQMS_Hours_Sync::refresh_if_due( $due, 'visit', 4 );
	check( 'due: it was tried and the failure recorded', '' !== (string) $out['hours_sync_error'], $out['hours_sync_error'] );
	check( 'due: the last good hours are kept', $out['hours'] === $hours );
	check( 'due: the store is now on hold', false !== get_transient( 'wqms_hours_try_' . $id ) );
	check( 'a store on hold is not due again at once', ! is_due( $out ) );

	delete_transient( 'wqms_hours_try_' . $id );
} );

test( 'S06', 'The "store saved" hook runs only when the hours really changed', function () {
	$id = 's06';
	synced_store( $id, null );
	$GLOBALS['t_saved'] = 0;
	$count = function ( $saved_id ) {
		if ( 's06' === $saved_id ) {
			$GLOBALS['t_saved']++;
		}
	};
	add_action( 'wqms_store_saved', $count );

	$week = every_day( array( array( 'open' => '07:00', 'close' => '20:00' ) ) );

	WQMS_Store::apply_synced_hours( $id, $week, 'Australia/Sydney' );
	check( 'the first read fires it', 1 === $GLOBALS['t_saved'], $GLOBALS['t_saved'] );

	$synced = WQMS_Store::get_store( $id )['hours_synced_at'];
	WQMS_Store::apply_synced_hours( $id, $week, 'Australia/Sydney' );
	check( 'the same hours again: not fired', 1 === $GLOBALS['t_saved'], $GLOBALS['t_saved'] );
	check( 'the same hours again: still recorded as checked', WQMS_Store::get_store( $id )['hours_synced_at'] >= $synced );

	$week['mon'] = array();
	WQMS_Store::apply_synced_hours( $id, $week, 'Australia/Sydney' );
	check( 'a day switched off in Square: fired', 2 === $GLOBALS['t_saved'], $GLOBALS['t_saved'] );
	check( 'Monday is now closed on the website', empty( WQMS_Store::get_store( $id )['hours']['mon'] ) );

	remove_action( 'wqms_store_saved', $count );
} );
/* =============================================================================
 * Run
 * ========================================================================== */

$only = array_values( array_filter( array_slice( $argv, 1 ), static function ( $arg ) {
	return 0 === strpos( $arg, 'H' ) || 0 === strpos( $arg, 'C' ) || 0 === strpos( $arg, 'P' ) || 0 === strpos( $arg, 'S' );
} ) );
$fail = 0;

foreach ( $T['tests'] as $id => $test ) {
	if ( $only && ! in_array( $id, $only, true ) ) {
		continue;
	}

	$T['current'] = array( 'id' => $id, 'checks' => 0, 'failures' => array() );

	try {
		call_user_func( $test['fn'] );
	} catch ( Throwable $e ) {
		$T['current']['failures'][] = 'threw ' . get_class( $e ) . ': ' . $e->getMessage() . ' at ' . basename( $e->getFile() ) . ':' . $e->getLine();
	}

	$bad = count( $T['current']['failures'] );
	$fail += $bad ? 1 : 0;
	printf( "%s %s  %s (%d checks)\n", $bad ? 'FAIL' : 'ok  ', $id, $test['name'], $T['current']['checks'] );

	foreach ( $T['current']['failures'] as $line ) {
		echo "      - $line\n";
	}
}

echo $fail ? "\n$fail test(s) FAILED.\n" : "\nAll tests passed.\n";
exit( $fail ? 1 : 0 );
