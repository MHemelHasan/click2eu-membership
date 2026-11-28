<?php

define( 'ABSPATH', __DIR__ );
class WP_Error { private $code; public function __construct( $code ) { $this->code = $code; } public function get_error_code() { return $this->code; } }
class Click2EU_Category_Access { const JOB_TAXONOMY = 'job_listing_category'; }
class WC_Countries {
	public function get_allowed_countries() { return array( 'BD' => 'Bangladesh', 'IN' => 'India', 'NP' => 'Nepal', 'BT' => 'Bhutan', 'PK' => 'Pakistan', 'DE' => 'Germany' ); }
}
function __( $value ) { return $value; }
function sanitize_text_field( $value ) { return trim( preg_replace( '/[^\pL\pN _-]/u', '', (string) $value ) ); }
function sanitize_key( $value ) { return strtolower( preg_replace( '/[^a-z0-9_-]/', '', (string) $value ) ); }
function wp_unslash( $value ) { return $value; }
function absint( $value ) { return abs( (int) $value ); }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function taxonomy_exists( $taxonomy ) { return 'job_listing_category' === $taxonomy; }
function get_term( $id, $taxonomy ) {
	$terms = array( 10 => 'Healthcare', 20 => 'Manufacturing', 30 => 'Metalwork' );
	return isset( $terms[ $id ] ) ? (object) array( 'term_id' => $id, 'name' => $terms[ $id ], 'taxonomy' => $taxonomy ) : new WP_Error( 'missing' );
}
function apply_filters( $hook, $value ) { return $value; }
function get_option() { return 0; }

require_once dirname( __DIR__ ) . '/includes/class-click2eu-config.php';
require_once dirname( __DIR__ ) . '/includes/class-click2eu-join-selections.php';

$pass = 0; $fail = 0;
function wizard_check( $condition, $label ) { global $pass, $fail; if ( $condition ) { ++$pass; echo "[PASS] $label\n"; } else { ++$fail; echo "[FAIL] $label\n"; } }

$products = Click2EU_Config::products();
wizard_check( 11868 === $products['basic'] && 11869 === $products['pro'] && 11870 === $products['premium'] && 11871 === $products['elite'], 'Existing package product mapping is unchanged' );
wizard_check( false === Click2EU_Config::package_for_product( 99999 ), 'Invalid product does not map to a package' );

$work = Click2EU_Join_Selections::work_countries();
wizard_check( 24 === count( $work ), 'Exact approved work-country list has 24 entries' );
wizard_check( ! isset( $work['AU'] ) && ! in_array( 'Australia', $work, true ), 'Australia is excluded' );
$valid_work = Click2EU_Join_Selections::validate_work_countries( array( 'DE', 'FR', 'PT' ) );
wizard_check( ! is_wp_error( $valid_work ) && 3 === count( $valid_work['codes'] ), 'Multiple work countries validate' );
wizard_check( is_wp_error( Click2EU_Join_Selections::validate_work_countries( array() ) ), 'Empty work countries are rejected' );
wizard_check( is_wp_error( Click2EU_Join_Selections::validate_work_countries( array( 'AU' ) ) ), 'Australia submission is rejected' );
wizard_check( is_wp_error( Click2EU_Join_Selections::validate_work_countries( array( 'DE', 'XX' ) ) ), 'Invalid work-country code is rejected' );
wizard_check( 1 === count( Click2EU_Join_Selections::validate_work_countries( array( 'DE', 'DE' ) )['codes'] ), 'Duplicate work countries normalize safely' );

$one = Click2EU_Join_Selections::validate_categories( array( 10 ) );
$three = Click2EU_Join_Selections::validate_categories( array( 10, 20, 30 ) );
wizard_check( ! is_wp_error( $one ) && array( 10 ) === $one['ids'], 'One category is accepted' );
wizard_check( ! is_wp_error( $three ) && 3 === count( $three['ids'] ), 'Three categories are accepted' );
wizard_check( is_wp_error( Click2EU_Join_Selections::validate_categories( array( 10, 20, 30, 40 ) ) ), 'Four categories are rejected' );
wizard_check( array( 10, 20 ) === Click2EU_Join_Selections::validate_categories( array( 10, 10, 20 ) )['ids'], 'Duplicate categories normalize safely' );
wizard_check( is_wp_error( Click2EU_Join_Selections::validate_categories( array( 999 ) ) ), 'Invalid taxonomy term is rejected' );

$country = Click2EU_Join_Selections::validate_candidate_country( 'BD' );
wizard_check( ! is_wp_error( $country ) && 'Bangladesh' === $country['label'], 'WooCommerce-supported Candidate country validates' );
wizard_check( is_wp_error( Click2EU_Join_Selections::validate_candidate_country( 'ZZ' ) ), 'Unsupported Candidate country is rejected' );

$legacy = (object) array( 'category_term_id' => 10, 'category_label' => 'Healthcare' );
$multi = (object) array( 'category_term_id' => 10, 'category_label' => 'Healthcare', 'category_term_ids' => '[10,20,30]', 'category_labels' => '["Healthcare","Manufacturing","Metalwork"]' );
wizard_check( array( 10 ) === Click2EU_Join_Selections::membership_category_ids( $legacy ), 'Legacy membership resolves to one category' );
wizard_check( array( 10, 20, 30 ) === Click2EU_Join_Selections::membership_category_ids( $multi ), 'Multi-category membership JSON resolves' );
wizard_check( 3 === count( Click2EU_Join_Selections::membership_category_labels( $multi ) ), 'Multi-category labels resolve' );
wizard_check( Click2EU_Join_Selections::category_sets_equal( array( 30, 10, 20 ), array( 10, 20, 30 ) ), 'Category-set comparison is deterministic' );
wizard_check( ! Click2EU_Join_Selections::category_sets_equal( array( 10, 20 ), array( 10, 30 ) ), 'Different category sets are rejected' );

$root = dirname( __DIR__ );
$bootstrap = file_get_contents( $root . '/click2eu-membership.php' );
$memberships = file_get_contents( $root . '/includes/class-click2eu-memberships.php' );
$orders = file_get_contents( $root . '/includes/class-click2eu-orders.php' );
$access = file_get_contents( $root . '/includes/class-click2eu-category-access.php' );
$admin = file_get_contents( $root . '/includes/class-click2eu-admin.php' );
$upgrades = file_get_contents( $root . '/includes/class-click2eu-upgrades.php' );
$js = file_get_contents( $root . '/assets/join-wizard.js' );
$css = file_get_contents( $root . '/assets/membership.css' );
wizard_check( false !== strpos( $bootstrap, 'click2eu_work_countries[]' ) && false !== strpos( $bootstrap, 'click2eu_category_ids[]' ), 'Wizard submits work and category arrays' );
wizard_check( false !== strpos( $bootstrap, '! isset( $map[ $tier ] )' ), 'Tampered package key is rejected server-side' );
wizard_check( false !== strpos( $bootstrap, 'WC()->cart->remove_cart_item' ) && false !== strpos( $bootstrap, 'set_quantity( $new_cart_key, 1' ), 'Cart is reduced to exactly one membership product' );
wizard_check( false !== strpos( $bootstrap, '_click2eu_work_country_codes' ) && false !== strpos( $bootstrap, '_click2eu_candidate_country' ), 'Order and line metadata keys are implemented' );
wizard_check( false !== strpos( $bootstrap, 'woocommerce_store_api_checkout_update_order_meta' ) && false !== strpos( $bootstrap, 'woocommerce_checkout_create_order' ), 'Classic and Block order hooks remain supported' );
wizard_check( false !== strpos( $memberships, 'category_term_ids longtext' ) && false !== strpos( $memberships, 'wp_json_encode( $category_ids )' ), 'Ledger stores normalized category arrays' );
wizard_check( false !== strpos( $access, 'array_intersect( $category_ids' ), 'Authorization grants only selected job categories' );
wizard_check( false !== strpos( $upgrades, 'category_sets_equal' ), 'Upgrade activation compares full category sets' );
wizard_check( false !== strpos( $orders, 'selection_context_is_valid' ) && false !== strpos( $orders, 'Click2EU_Auth::is_candidate' ), 'Checkout validation and Candidate-role protection remain' );
wizard_check( false !== strpos( $orders, 'handle_status_change' ) && false !== strpos( $orders, 'activate_membership' ), 'Existing payment-status activation path remains in use' );
wizard_check( false !== strpos( $admin, '_click2eu_work_country_labels' ) && false !== strpos( $admin, '_click2eu_candidate_country_label' ), 'Admin membership row displays selection snapshot' );
wizard_check( false !== strpos( $js, 'submit.disabled = true' ), 'Client prevents duplicate submit clicks' );
wizard_check( false !== strpos( $bootstrap, 'get_price_to_display( $product )' ), 'Wizard price is derived from WooCommerce product' );
wizard_check( false !== strpos( $bootstrap, 'c2eu-wizard-button--primary' ) && false === strpos( $bootstrap, 'c2eu-wizard-next c2eu-join-button' ), 'Wizard navigation is isolated from pricing-card buttons' );
wizard_check( false !== strpos( $bootstrap, 'c2eu-wizard-progress__dot is-current' ) && false !== strpos( $js, "is-completed" ), 'Progress distinguishes current, completed and upcoming states' );
wizard_check( false !== strpos( $bootstrap, 'data-edit-step="1"' ) && false !== strpos( $bootstrap, 'data-edit-step="2"' ), 'Summary provides destination and category edit controls' );
wizard_check( false !== strpos( $js, 'document.createElement') && false !== strpos( $js, 'chip.textContent = value' ) && false === strpos( $js, 'innerHTML' ), 'Summary chips use safe DOM text rendering' );
wizard_check( false !== strpos( $js, 'c2eu-category-empty' ) && false !== strpos( $js, 'searchClear' ), 'Category search includes clear and empty-result behavior' );
wizard_check( false !== strpos( $css, 'width:min(800px,calc(100vw - 32px))' ) && false !== strpos( $css, 'grid-template-columns:repeat(4,minmax(0,1fr))' ), 'Desktop modal and four-column grid use the approved dimensions' );
wizard_check( false !== strpos( $css, '@media (prefers-reduced-motion:reduce)' ), 'Reduced-motion presentation is supported' );
wizard_check( false !== strpos( $bootstrap, 'Click2EU_Config::duration_for_package( $tier )' ), 'Summary duration comes from trusted package configuration' );

echo "PASS: $pass\nFAIL: $fail\nTOTAL: " . ( $pass + $fail ) . "\n";
exit( $fail ? 1 : 0 );
