<?php
/**
 * Run from loopis-develooper with: php tests/loopis-webmaster/table-menu.php
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'ARRAY_A', 'ARRAY_A' );

function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES ); }
function esc_attr( $value ) { return esc_html( $value ); }
function wp_die( $message ) { throw new RuntimeException( $message ); }

$wpdb = new class {
	public $base_prefix = 'wp_';
	public $query;
	public function get_results( $query, $format ) {
		$this->query = $query;
		return array();
	}
};

require dirname( __DIR__, 3 ) . '/loopis-webmaster/includes/loopis-db-tools/functions.php';

ob_start();
loopis_db_output_table( 'wp_example_records', array( 'record_id' => '%d' ), array( 'label' => '%s' ), 'example-records' );
$output = ob_get_clean();

if ( $wpdb->query !== 'SELECT * FROM `wp_example_records` ORDER BY `record_id` ASC'
	|| ! str_contains( $output, 'All records of <code>example_records</code>' )
	|| ! str_contains( $output, 'No records found.' )
) {
	throw new RuntimeException( 'The reusable table output did not use the configured table and key.' );
}

echo "Reusable database tools test passed.\n";
