<?php
/**
 * Text sent to sudemi is text, not OpenCart's HTML-escaped storage: OpenCart's Request class runs
 * htmlspecialchars over everything typed in the admin, so names arrive as "Salt &amp; Pepper" and
 * descriptions as "&lt;p&gt;...". Catalogue::text() and Catalogue::plain() turn them back.
 *
 * Runs without OpenCart.
 */

declare(strict_types=1);

define( 'DB_PREFIX', 'oc_' );
foreach ( array( 'store', 'logger', 'keys', 'client', 'shipping', 'withdrawal', 'catalogue' ) as $file ) {
	require_once __DIR__ . '/../system/library/sudemi/' . $file . '.php';
}

use Sudemi\Catalogue;

$failures = 0;

function check( string $what, bool $passed, $got = null ): void {
	global $failures;
	echo ( $passed ? 'ok   ' : 'FAIL ' ), $what, $passed ? '' : ' got ' . var_export( $got, true ), "\n";
	if ( ! $passed ) {
		$failures++;
	}
}

// What OpenCart stores for a name typed as: Salt & Pepper "Mill" 'n' <Co>
$stored = htmlspecialchars( 'Salt & Pepper "Mill" \'n\' <Co>', ENT_COMPAT, 'UTF-8' );
check( 'a name typed in the admin arrives as typed', 'Salt & Pepper "Mill" \'n\' <Co>' === Catalogue::text( $stored ), Catalogue::text( $stored ) );
check( 'a name with a numeric entity (&#039;) is decoded', "Rock 'n' Roll" === Catalogue::text( 'Rock &#039;n&#039; Roll' ) );
check( 'a name is trimmed', 'Kettle' === Catalogue::text( '  Kettle ' ) );
check( 'an empty name stays empty (brand null check)', '' === Catalogue::text( null ) );

// The description editor's HTML, escaped once more by OpenCart on save.
$html   = '<p>Salt &amp; Pepper <b>bold</b>&nbsp;mill</p><p>2 &lt; 3</p>';
$stored = htmlspecialchars( $html, ENT_COMPAT, 'UTF-8' );
check( 'a stored description: no tags, no entities', 'Salt & Pepper bold mill2 < 3' === Catalogue::plain( $stored ), Catalogue::plain( $stored ) );
check( 'a description stored unescaped (by an import) gives the same text', 'Salt & Pepper bold mill2 < 3' === Catalogue::plain( $html ), Catalogue::plain( $html ) );
check( 'plain text stays as it is', 'Just text.' === Catalogue::plain( 'Just text.' ) );

// 1.4.10 (sudemi owner decision 2026-11-26): product descriptions go as HTML; sudemi keeps the
// paragraphs, lists and headings and removes everything else itself.
$rich   = '<h2>Care</h2><p>Salt &amp; Pepper <strong>mill</strong>&nbsp;set</p><ul><li>Steel</li><li>2 &lt; 3</li></ul>';
$stored = htmlspecialchars( $rich, ENT_COMPAT, 'UTF-8' );
check( 'a stored description is sent as the editor\'s HTML (escaping undone once)', $rich === Catalogue::html( $stored ), Catalogue::html( $stored ) );
check( 'a description stored unescaped (by an import) is sent as it is', $rich === Catalogue::html( ' ' . $rich . "\n" ), Catalogue::html( $rich ) );
check( 'an escaped plain text keeps its entities (sudemi reads them as HTML)', 'Salt &amp; Pepper' === Catalogue::html( 'Salt &amp; Pepper' ) );
check( 'an empty description stays empty', '' === Catalogue::html( null ) );
$source = (string) file_get_contents( __DIR__ . '/../system/library/sudemi/catalogue.php' );
check( 'the listing sends html(), category descriptions stay plain()',
	1 === substr_count( $source, "\$description = self::html(\$row['description']);" )
	&& 1 === substr_count( $source, "'description' => \$description," )
	&& 1 === substr_count( $source, "'description' => self::plain(\$row['description'])" ) );

// R11 (owner's consumer test 2026-11-29): the demo shop's description, three paragraphs stored the
// way OpenCart's admin form stores them (escaped once), must arrive as three paragraphs. 1.4.9 sent
// plain(), which glued them ("...hiking socks.This is a sudemi demo product: ...").
$paras = array(
	'Waterproof nubuck leather hiking boots with a padded collar and a grippy rubber sole for trails and wet city streets. Hooks at the top make lacing quick and tight around the ankle.',
	'Size true to EU sizes; choose a half size up if you wear thick hiking socks.',
	'This is a sudemi demo product: orders are test orders paid with a test card, and nothing is shipped.',
);
$demo   = '<p>' . implode( '</p><p>', $paras ) . '</p>';
$stored = htmlspecialchars( $demo, ENT_QUOTES, 'UTF-8' ); // setup-demo.php's html() helper
check( 'R11: the demo shop\'s escaped description is sent as its three paragraphs', $demo === Catalogue::html( $stored ), Catalogue::html( $stored ) );
check( 'R11: three <p> in the payload', 3 === substr_count( Catalogue::html( $stored ), '<p>' ) && 3 === substr_count( Catalogue::html( $stored ), '</p>' ) );
check( 'R11: the same description stored unescaped (an import) keeps its three paragraphs', $demo === Catalogue::html( $demo ) );
$twice = htmlspecialchars( $stored, ENT_QUOTES, 'UTF-8' );
check( 'R11: escaped twice (&amp;lt;p&amp;gt;) is undone to the three paragraphs', $demo === Catalogue::html( $twice ), Catalogue::html( $twice ) );
check( 'R11: escaped three times too', $demo === Catalogue::html( htmlspecialchars( $twice, ENT_QUOTES, 'UTF-8' ) ) );
$nbsp = '<p>Salt &amp; Pepper&nbsp;mill</p><p>Second</p>';
check( 'R11: &nbsp; and &amp; stay entities of the HTML, paragraphs kept', $nbsp === Catalogue::html( htmlspecialchars( $nbsp, ENT_QUOTES, 'UTF-8' ) ) );
check( 'R11: &amp;nbsp; escaped twice ends as &nbsp; in the HTML', $nbsp === Catalogue::html( htmlspecialchars( htmlspecialchars( $nbsp, ENT_QUOTES, 'UTF-8' ), ENT_QUOTES, 'UTF-8' ) ) );
$br = 'First line<br>Second line<br /><br>Third';
check( 'R11: <br> breaks are kept (escaped by the admin form)', $br === Catalogue::html( htmlspecialchars( $br, ENT_QUOTES, 'UTF-8' ) ) );
$lines = "First paragraph.\n\nSecond paragraph,\nline two.";
check( 'R11: a text with only line breaks keeps them (sudemi turns a blank line into a paragraph)', $lines === Catalogue::html( $lines ) );
check( 'R11: escaped text with line breaks keeps them', "Salt &amp; Pepper\n\nMill" === Catalogue::html( htmlspecialchars( "Salt & Pepper\n\nMill", ENT_QUOTES, 'UTF-8' ) ) );
$div = '<div>One</div><div>Two</div>';
check( 'R11: div blocks are sent as they are (sudemi makes each a paragraph)', $div === Catalogue::html( htmlspecialchars( $div, ENT_QUOTES, 'UTF-8' ) ) );
check( 'R11: a literal "&lt;" in an HTML text is not decoded further', '<p>2 &lt; 3</p>' === Catalogue::html( htmlspecialchars( '<p>2 &lt; 3</p>', ENT_QUOTES, 'UTF-8' ) ) );

// The version, everywhere it is said.
$install = json_decode( (string) file_get_contents( __DIR__ . '/../install.json' ), true );
check( 'install.json: version 1.4.14', '1.4.14' === $install['version'], $install['version'] );
check( 'Client::VERSION 1.4.14', '1.4.14' === \Sudemi\Client::VERSION, \Sudemi\Client::VERSION );
check( 'CHANGELOG.md starts with 1.4.14', 1 === preg_match( '/^# Changelog\s+## 1\.4\.14\n/', (string) file_get_contents( __DIR__ . '/../CHANGELOG.md' ) ) );
// 1.4.12/1.4.13: a held catalogue sync sends the shop owner to the seller portal, not to support,
// and says the left-out products are temporarily unavailable until removed or kept (tests/held-test.php).
$syncSource = (string) file_get_contents( __DIR__ . '/../system/library/sudemi/sync.php' );
check( 'held sync: the log points to Selling > Shops & connections > Held catalogue updates', false !== strpos( $syncSource, "'them in the sudemi seller portal (Selling > Shops & connections > Held catalogue updates): '" ) );
check( 'held sync: the log no longer sends the owner to support', false === strpos( $syncSource, 'contact sudemi support (support@sudemi.com)' ) );

// The upgrade to 1.4.11 sends the whole catalogue once more (parentTitle); a first install does not ask.
final class FakeDb {
	public $queries = array();
	public function query( $sql ) { $this->queries[] = $sql; return (object) array( 'row' => array( 'event_id' => 1 ), 'rows' => array() ); }
	public function escape( $value ) { return addslashes( (string) $value ); }
}
final class FakeStore {
	public $values = array();
	public function read( $key ) { return isset( $this->values[ $key ] ) ? $this->values[ $key ] : null; }
	public function write( $key, $value ) { $this->values[ $key ] = $value; }
}
$upgraded = new FakeStore();
$upgraded->values[ \Sudemi\Withdrawal::SETTING_SCHEMA ] = '1.4.7-1';
( new \Sudemi\Withdrawal( new FakeDb() ) )->ensureSchema( $upgraded );
check( 'upgrade from 1.4.9: a full sync is asked for and the schema is current',
	1 === $upgraded->read( \Sudemi\Withdrawal::SETTING_RESYNC_DUE ) && '1.4.11-1' === $upgraded->read( \Sudemi\Withdrawal::SETTING_SCHEMA ), $upgraded->values );
$from10 = new FakeStore();
$from10->values[ \Sudemi\Withdrawal::SETTING_SCHEMA ] = '1.4.10-1';
( new \Sudemi\Withdrawal( new FakeDb() ) )->ensureSchema( $from10 );
check( 'upgrade from 1.4.10: a full sync is asked for (parentTitle for every product)',
	1 === $from10->read( \Sudemi\Withdrawal::SETTING_RESYNC_DUE ) && '1.4.11-1' === $from10->read( \Sudemi\Withdrawal::SETTING_SCHEMA ), $from10->values );
$fresh = new FakeStore();
( new \Sudemi\Withdrawal( new FakeDb() ) )->ensureSchema( $fresh, true );
check( 'a first install asks for no extra sync', null === $fresh->read( \Sudemi\Withdrawal::SETTING_RESYNC_DUE ), $fresh->values );
$current = new FakeStore();
$current->values[ \Sudemi\Withdrawal::SETTING_SCHEMA ] = '1.4.11-1';
( new \Sudemi\Withdrawal( new FakeDb() ) )->ensureSchema( $current );
check( 'already on 1.4.11: nothing again', null === $current->read( \Sudemi\Withdrawal::SETTING_RESYNC_DUE ), $current->values );

// 1.4.14: no language key is defined twice (a second text_waiting_title once hid the banner's count),
// and the waiting banner carries the order count in every language.
foreach ( glob( __DIR__ . '/../admin/language/*/module/sudemi.php' ) as $file ) {
	$lang = basename( dirname( dirname( $file ) ) );
	preg_match_all( '/^\$_\[\'([a-z0-9_]+)\'\]\s*=/m', (string) file_get_contents( $file ), $keys );
	$twice = array_keys( array_filter( array_count_values( $keys[1] ), function ( $n ) { return $n > 1; } ) );
	check( "$lang: no key defined twice", array() === $twice, $twice );
	$_ = array();
	include $file;
	check( "$lang: waiting banner has the count", isset( $_['text_waiting_banner'] ) && false !== strpos( $_['text_waiting_banner'], '%d' ) );
	check( "$lang: waiting card title has no placeholder", isset( $_['text_waiting_title'] ) && false === strpos( $_['text_waiting_title'], '%' ) );
}

if ( $failures > 0 ) {
	echo "\n", $failures, " check(s) failed\n";
	exit( 1 );
}
echo "\nall text checks passed\n";
