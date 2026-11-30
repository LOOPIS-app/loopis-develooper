<?php
/**
 * Run from loopis-develooper with: php tests/loopis-webmaster/qr-download.php
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'ARRAY_A', 'ARRAY_A' );

function add_action( ...$args ) {}
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES ); }
function esc_attr( $value ) { return esc_html( $value ); }
function disabled( $condition ) { if ( $condition ) { echo 'disabled="disabled"'; } }
function network_site_url( $path ) { return 'https://example.test' . $path; }
function add_query_arg( $key, $value, $url ) { return $url . '?' . $key . '=' . $value; }
function wp_die( $message ) { throw new RuntimeException( $message ); }

function qr_download_assert( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

$wpdb = new class {
	public $base_prefix = 'custom_';
	public $last_error = '';
	public $rows = array();
	public $query;

	public function get_results( $query, $format ) {
		$this->query = $query;
		return $this->rows;
	}
};

$root = dirname( __DIR__, 3 ) . '/loopis-webmaster';
require $root . '/includes/qr-codes/functions.php';
require $root . '/includes/qr-codes/page.php';

$wpdb->rows = array(
	array( 'id' => 17, 'name' => '<Example>', 'uid' => 'a&b c' ),
	array( 'id' => 18, 'name' => 'No UID', 'uid' => '' ),
);
ob_start();
loopis_qr_codes_render_download();
$html = ob_get_clean();
qr_download_assert( str_contains( $wpdb->query, 'FROM `custom_loopis_qr_codes` ORDER BY `id` ASC' ), 'Download options must include all QR codes.' );
qr_download_assert( str_contains( $html, 'https://example.test/qr/?x=a%26b%20c' ), 'The tracking URL must contain the encoded UID.' );
qr_download_assert( str_contains( $html, '&lt;Example&gt; (ID 17)' ), 'Names must be escaped and records distinguishable.' );
qr_download_assert( str_contains( $html, 'data-name="&lt;Example&gt;"' ), 'Names must be escaped in the filename attribute.' );
qr_download_assert( str_contains( $html, 'data-id="18" data-name="No UID" disabled="disabled"' ) && str_contains( $html, 'missing UID' ), 'Records without a UID must not be selectable.' );
qr_download_assert( str_contains( $html, 'id="loopis-qr-download-button"' ), 'The download button is missing.' );
qr_download_assert( str_contains( $html, 'value="png">Download PNG</button>' ), 'The PNG download button is missing.' );

$wpdb->rows = array();
ob_start();
loopis_qr_codes_render_download();
$html = ob_get_clean();
qr_download_assert( str_contains( $html, 'No QR codes found.' ) && ! str_contains( $html, '<form' ), 'Empty tables should not display a selector.' );

$wpdb->last_error = 'Database error';
try {
	loopis_qr_codes_download_options();
	throw new RuntimeException( 'A failed query was treated as an empty table.' );
} catch ( RuntimeException $error ) {
	qr_download_assert( 'Could not load QR codes for download.' === $error->getMessage(), 'Database errors must be reported.' );
}

echo "QR download test passed.\n";
