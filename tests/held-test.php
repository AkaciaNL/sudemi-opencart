<?php
/**
 * A held catalogue sync (1.4.13, core 2026-11-30).
 *
 * 1. The heartbeat's held_sync is stored (well-formed values only, at most 10 example titles) and
 *    replaced on every successful beat; a beat without it clears it, a beat that is not 200 keeps
 *    it, and disconnecting forgets it.
 * 2. A commit answered "held" stores the notice at once (removed_products, listed_products).
 * 3. The seller portal link follows the sudemi the shop is connected to.
 * 4. The admin texts in all twelve languages: the alert's title takes the two numbers, the held
 *    message says the products are temporarily unavailable until removed or kept in the portal.
 * 5. The alert is on every sudemi page (sudemi_nav.twig, escaped) and marked in the admin menu.
 * 6. The small step after an admin page never waits out a 429 (the page took 61 s in the OC e2e).
 *
 * Runs without OpenCart: the database, the config and sudemi are faked here.
 */

declare(strict_types=1);

define( 'DB_PREFIX', 'oc_' );
foreach ( array( 'store', 'logger', 'keys', 'client', 'pairing', 'sync', 'queue', 'orders', 'heartbeat', 'held' ) as $file ) {
	require_once __DIR__ . '/../system/library/sudemi/' . $file . '.php';
}

$failures = 0;

function check( string $what, bool $passed ): void {
	global $failures;
	echo ( $passed ? 'ok   ' : 'FAIL ' ), $what, "\n";
	if ( ! $passed ) {
		$failures++;
	}
}

/** OpenCart's setting rows, in memory. */
class ArrayStore {
	public $values = array();
	public function read( $key ) {
		return isset( $this->values[ $key ] ) ? $this->values[ $key ] : null;
	}
	public function write( $key, $value ) {
		$this->values[ $key ] = $value;
	}
	public function delete( $key ) {
		unset( $this->values[ $key ] );
	}
}

class FakeKeys extends \Sudemi\Keys {
	public function __construct() {}
	public function hasKey() {
		return true;
	}
	public function sign( $message ) {
		return 'sig';
	}
}

/** sudemi: records every call and answers with whatever the test queued. */
class FakeClient extends \Sudemi\Client {
	public $calls   = array();
	public $answers = array();
	public function __construct( $store ) {
		parent::__construct( new FakeKeys(), $store, new \Sudemi\Logger( $store ) );
	}
	public function isConnected() {
		return true;
	}
	public function sendSigned( $method, $path, array $body = array(), array $headers = array() ) {
		$this->calls[] = array( $method, $path, $body );
		return array_shift( $this->answers );
	}
	public function postSigned( $path, array $body ) {
		return $this->sendSigned( 'POST', $path, $body );
	}
}

class FakeCatalogue {
	public function revision( $changes ) {
		return 'rev';
	}
	public function productCount() {
		return 1;
	}
}

const SYNC = '0b6c2f3e-1d2a-4b5c-8d9e-0f1a2b3c4d5e';

function heldSync( array $over = array() ) {
	return array_merge( array(
		'sync_id'           => SYNC,
		'held_since'        => '2026-11-30T21:05:00.123Z',
		'removed_products'  => 8,
		'listed_products'   => 10,
		'unavailable_items' => 12,
		'unavailable_now'   => true,
		'examples'          => array( 'Blue mug', '<script>alert(1)</script>', "  Tee \n (Size: S) ", 'p4', 'p5', 'p6', 'p7', 'p8', 'p9', 'p10', 'p11', 'p12' ),
		'decide_at'         => 'sudemi seller portal: Selling > Shops & connections > Held catalogue updates',
		'message'           => 'Your last full catalogue sync left out 8 of 10 listed products.',
	), $over );
}

// ---- 1. the heartbeat stores held_sync ------------------------------------------------------------
$store  = new ArrayStore();
$store->values = array( 'sudemi_install_id' => 'inst-1' );
$client = new FakeClient( $store );
$logger = new \Sudemi\Logger( $store );
$queue  = new \Sudemi\Queue( $store, $client );
$beat   = new \Sudemi\Heartbeat( $store, $client, $logger, $queue, new FakeCatalogue(),
	new \Sudemi\Pairing( $client, new FakeKeys(), $store, $logger ), new \Sudemi\Sync( $client, $logger, new FakeCatalogue() ) );

check( 'no notice before any beat', null === \Sudemi\HeldSync::read( $store ) );

$client->answers[] = array( 'status' => 200, 'body' => array( 'catalogue_listed' => true, 'held_sync' => heldSync() ) );
$beat->run();
$held = \Sudemi\HeldSync::read( $store );
check( 'heartbeat with held_sync: the notice is stored', is_array( $held ) && SYNC === $held['sync_id'] );
check( 'notice: X of Y products, unavailable now', 8 === $held['removed_products'] && 10 === $held['listed_products'] && true === $held['unavailable_now'] );
check( 'notice: at most 10 example titles', 10 === count( $held['examples'] ) && 'Blue mug' === $held['examples'][0] && 'p10' === $held['examples'][9] );
check( 'notice: a title is kept as plain text (escaped on output), whitespace folded',
	'<script>alert(1)</script>' === $held['examples'][1] && 'Tee (Size: S)' === $held['examples'][2] );
check( 'notice: held_since kept', '2026-11-30T21:05:00.123Z' === $held['held_since'] );

$client->answers[] = array( 'status' => 200, 'body' => array( 'catalogue_listed' => true, 'held_sync' => heldSync( array( 'removed_products' => 6, 'examples' => array( 'Only one' ) ) ) ) );
$beat->run();
$held = \Sudemi\HeldSync::read( $store );
check( 'next beat: the notice is replaced, not merged', 6 === $held['removed_products'] && array( 'Only one' ) === $held['examples'] );

$client->answers[] = array( 'status' => 503, 'body' => array() );
$beat->run();
check( 'a beat that is not 200 keeps the notice', null !== \Sudemi\HeldSync::read( $store ) );
$client->answers[] = null;
$beat->run();
check( 'sudemi unreachable keeps the notice', null !== \Sudemi\HeldSync::read( $store ) );

$client->answers[] = array( 'status' => 200, 'body' => array( 'catalogue_listed' => true ) );
$beat->run();
check( 'heartbeat without held_sync (decided): the notice is cleared', null === \Sudemi\HeldSync::read( $store )
	&& ! isset( $store->values[ \Sudemi\HeldSync::SETTING ] ) );

$client->answers[] = array( 'status' => 200, 'body' => array( 'catalogue_listed' => true, 'held_sync' => array(
	'sync_id' => '"><img src=x>', 'held_since' => '<b>', 'removed_products' => '7', 'listed_products' => 'many', 'examples' => array( array( 'x' ), 5, '' ) ) ) );
$beat->run();
$held = \Sudemi\HeldSync::read( $store );
check( 'malformed fields: dropped or made safe (id and date empty, numbers numbers)', is_array( $held ) && '' === $held['sync_id']
	&& '' === $held['held_since'] && 7 === $held['removed_products'] && 7 === $held['listed_products'] && array( '5' ) === $held['examples'] );

foreach ( array( 'not a block', array(), array( 'removed_products' => 0, 'listed_products' => 10 ) ) as $i => $bad ) {
	$client->answers[] = array( 'status' => 200, 'body' => array( 'catalogue_listed' => true, 'held_sync' => $bad ) );
	$beat->run();
	check( "held_sync that says nothing ($i): no notice", null === \Sudemi\HeldSync::read( $store ) );
}

$client->answers[] = array( 'status' => 200, 'body' => array( 'catalogue_listed' => true, 'held_sync' => heldSync() ) );
$beat->run();
$beat->forget();
check( 'disconnect forgets the notice', null === \Sudemi\HeldSync::read( $store ) );

// ---- 2. a commit answered "held" --------------------------------------------------------------------
$s2 = new ArrayStore();
\Sudemi\HeldSync::rememberCommit( $s2, SYNC, array( 'status' => 'held', 'removed_products' => 9, 'listed_products' => 20, 'would_delist' => 14, 'message' => 'x' ) );
$held = \Sudemi\HeldSync::read( $s2 );
check( 'commit held: the notice is stored at once (products, not offers)', is_array( $held ) && SYNC === $held['sync_id']
	&& 9 === $held['removed_products'] && 20 === $held['listed_products'] && array() === $held['examples'] );
\Sudemi\HeldSync::rememberCommit( $s2, SYNC, array( 'status' => 'held', 'would_delist' => 4, 'live_products' => 5 ) );
$held = \Sudemi\HeldSync::read( $s2 );
check( 'commit held from an older sudemi: would_delist / live_products', 4 === $held['removed_products'] && 5 === $held['listed_products'] );
$syncSource = (string) file_get_contents( __DIR__ . '/../system/library/sudemi/sync.php' );
check( 'sync.php: a held commit is remembered for the alert', false !== strpos( $syncSource, 'HeldSync::rememberCommit($this->store' ) );
check( 'sync.php: the log says the products are temporarily unavailable, with the portal link',
	false !== strpos( $syncSource, "' listed products. They are temporarily unavailable on sudemi until you remove them or keep '" )
	&& false !== strpos( $syncSource, 'HeldSync::portalUrl($this->client->apiBase())' ) );
check( 'sync.php: the log no longer says nothing was changed', false === strpos( $syncSource, 'so nothing was changed' ) );

// ---- 3. the seller portal link ---------------------------------------------------------------------
check( 'portal: api.sudemi.com -> sudemi.com', 'https://sudemi.com/seller/integrations' === \Sudemi\HeldSync::portalUrl( 'https://api.sudemi.com' ) );
check( 'portal: <origin>/api -> <origin>', 'https://e2e.sudemi.com/seller/integrations' === \Sudemi\HeldSync::portalUrl( 'https://e2e.sudemi.com/api' ) );
check( 'portal: a port is kept', 'http://localhost:8080/seller/integrations' === \Sudemi\HeldSync::portalUrl( 'http://localhost:8080/api' ) );
check( 'portal: anything odd -> sudemi.com', 'https://sudemi.com/seller/integrations' === \Sudemi\HeldSync::portalUrl( 'javascript:alert(1)' )
	&& 'https://sudemi.com/seller/integrations' === \Sudemi\HeldSync::portalUrl( '' ) && 'https://sudemi.com/seller/integrations' === \Sudemi\HeldSync::portalUrl( null ) );

// ---- 4. the texts, in all twelve languages ---------------------------------------------------------
foreach ( array( 'en-gb', 'nl-nl', 'tr-tr', 'de-de', 'fr-fr', 'es-es', 'it-it', 'pl-pl', 'ru-ru', 'zh-cn', 'ar', 'he-il' ) as $lang ) {
	$_ = array();
	include __DIR__ . '/../admin/language/' . $lang . '/module/sudemi.php';
	$ok = true;
	foreach ( array( 'text_held_title', 'text_held_text', 'text_held_examples', 'button_held_portal', 'text_held_badge', 'text_sync_held' ) as $key ) {
		$ok = $ok && isset( $_[ $key ] ) && '' !== trim( $_[ $key ] );
	}
	check( "$lang: the held texts are there", $ok );
	$title = sprintf( $_['text_held_title'], 8, 10 );
	check( "$lang: the title takes X and Y", false !== strpos( $title, '8' ) && false !== strpos( $title, '10' ) && false === strpos( $title, '%' ) );
	check( "$lang: the held message links to the seller portal", false !== strpos( $_['text_sync_held'], 'https://sudemi.com/seller/integrations' ) );
	check( "$lang: no long dash", false === strpos( implode( '', $_ ), "\u{2014}" ) );
}
$_ = array();
include __DIR__ . '/../admin/language/en-gb/module/sudemi.php';
check( 'en-gb: the held message says temporarily unavailable, not that nothing changed',
	false !== strpos( $_['text_sync_held'], 'temporarily unavailable on sudemi' ) && false === strpos( $_['text_sync_held'], 'nothing was changed' ) );
check( 'en-gb: X of Y products are temporarily unavailable on sudemi',
	'8 of 10 products are temporarily unavailable on sudemi' === sprintf( $_['text_held_title'], 8, 10 ) );

// ---- 5. the alert on every sudemi page, the mark in the menu ---------------------------------------
$nav = (string) file_get_contents( __DIR__ . '/../admin/view/template/module/sudemi_nav.twig' );
$alertAt = strpos( $nav, 'id="sudemi-held-sync"' );
check( 'sudemi_nav.twig: the alert, inside the escaped block', false !== $alertAt
	&& $alertAt > strpos( $nav, "{% autoescape 'html' %}" ) && $alertAt < strpos( $nav, '{% endautoescape %}' ) );
check( 'sudemi_nav.twig: examples and the portal link, nothing printed raw', false !== strpos( $nav, '{% for title in held.examples %}<li>{{ title }}</li>' )
	&& false !== strpos( $nav, 'href="{{ held.href }}"' ) && false === strpos( substr( $nav, $alertAt, 1200 ), '|raw' ) );
$controller = (string) file_get_contents( __DIR__ . '/../admin/controller/module/sudemi.php' );
check( 'controller: the header reads the stored notice', false !== strpos( $controller, '\Sudemi\HeldSync::read($sudemi[\'store\'])' )
	&& false !== strpos( $controller, "'held' => \$held," ) );
$event = (string) file_get_contents( __DIR__ . '/../admin/controller/event.php' );
check( 'menu: a mark next to sudemi while a held sync waits, its label escaped', false !== strpos( $event, 'id="sudemi-held-badge"' )
	&& false !== strpos( $event, "read('sudemi_held_sync')" ) && false !== strpos( $event, "\$label('text_held_badge')" ) );

// ---- 6. no 429 waits in the step after an admin page ------------------------------------------------
$s6 = new ArrayStore();
$real = new \Sudemi\Client( new FakeKeys(), $s6, new \Sudemi\Logger( $s6 ) );
$tries = 0;
\Sudemi\Client::$interceptor = function ( $method, $path, $body, $send ) use ( &$tries ) {
	$tries++;
	return array( 'status' => 429, 'body' => array( 'error' => 'too_many_requests' ), 'retry_after' => 60 );
};
$real->noRateLimitWait();
$t0 = microtime( true );
$answer = $real->postSigned( '/integration/v1/products', array() );
\Sudemi\Client::$interceptor = null;
check( 'after-page step: a 429 is answered at once, sent once, not waited out', is_array( $answer ) && 429 === $answer['status']
	&& 1 === $tries && microtime( true ) - $t0 < 5 );
$controller = (string) file_get_contents( __DIR__ . '/../admin/controller/module/sudemi.php' );
$step = strpos( $controller, "\$sudemi['sync']->work(\Sudemi\Sync::STEP_PRODUCTS" );
$nowait = strpos( $controller, "\$sudemi['client']->noRateLimitWait();" );
check( 'controller: the after-page step switches the waits off before the beat and the sync step', false !== $nowait && false !== $step && $nowait < $step );

echo $failures ? "\n$failures check(s) failed\n" : "\nall checks passed\n";
exit( $failures ? 1 : 0 );
