<?php
/**
 * Plugin Name: Click2EU Membership
 * Description: Candidate membership packages, manual-payment activation, access control and WooCommerce integration for Click2EU.
 * Version: 0.9.3
 * Requires Plugins: woocommerce
 * Requires PHP: 7.4
 * Author: HemelHasan
 * License: GPL-2.0-or-later
 * Text Domain: click2eu-membership
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once __DIR__ . '/includes/class-click2eu-config.php';
require_once __DIR__ . '/includes/class-click2eu-auth.php';
require_once __DIR__ . '/includes/class-click2eu-time.php';
require_once __DIR__ . '/includes/class-click2eu-memberships.php';
require_once __DIR__ . '/includes/class-click2eu-expiration.php';
require_once __DIR__ . '/includes/class-click2eu-orders.php';
require_once __DIR__ . '/includes/class-click2eu-upgrades.php';
require_once __DIR__ . '/includes/class-click2eu-category-access.php';
require_once __DIR__ . '/includes/class-click2eu-join-selections.php';
require_once __DIR__ . '/includes/class-click2eu-settings.php';
require_once __DIR__ . '/includes/class-click2eu-route-policy.php';
require_once __DIR__ . '/includes/class-click2eu-notification-templates.php';
require_once __DIR__ . '/includes/class-click2eu-notifications.php';
require_once __DIR__ . '/includes/class-click2eu-access.php';
require_once __DIR__ . '/includes/class-click2eu-cariera.php';
require_once __DIR__ . '/includes/class-click2eu-status.php';
require_once __DIR__ . '/includes/class-click2eu-dashboard.php';
require_once __DIR__ . '/includes/class-click2eu-payment-notice.php';
require_once __DIR__ . '/includes/class-click2eu-admin.php';
require_once __DIR__ . '/includes/class-click2eu-resume-directory.php';
require_once __DIR__ . '/includes/class-click2eu-employer-verification.php';
require_once __DIR__ . '/includes/class-click2eu-candidate-contact.php';

register_activation_hook( __FILE__, array( 'Click2EU_Memberships', 'install' ) );
register_activation_hook( __FILE__, array( 'Click2EU_Dashboard', 'activate' ) );
register_activation_hook( __FILE__, array( 'Click2EU_Expiration', 'activate' ) );
register_activation_hook( __FILE__, array( 'Click2EU_Notifications', 'install' ) );
register_deactivation_hook( __FILE__, array( 'Click2EU_Expiration', 'deactivate' ) );
register_deactivation_hook( __FILE__, array( 'Click2EU_Upgrades', 'deactivate' ) );
register_deactivation_hook( __FILE__, array( 'Click2EU_Notifications', 'deactivate' ) );

/**
 * Uses WooCommerce CRUD for order and order-item metadata (HPOS-friendly).
 */
add_action( 'before_woocommerce_init', function () {
    if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
    }
} );

final class Click2EU_Membership_Phase_One {
    private const VERSION = '0.9.2';

    /** Feature copy from the user's reference HTML. Product short descriptions override this. */
    private const DEFAULT_FEATURES = array(
        'basic' => array(
            'Profile visible to approved employers',
            'One trade category',
            'Support by chat and email',
        ),
        'pro' => array(
            'Everything in Basic',
            'See how many employers viewed you',
            'Faster support',
        ),
        'premium' => array(
            'Everything in Pro',
            'Video introduction on your profile',
            'Shown higher in employer searches',
        ),
        'elite' => array(
            'Everything in Premium',
            'A full year of visibility',
            'Priority support',
        ),
    );

    private $form_count = 0;
	private $join_context_loaded = false;
	private $join_context_state  = null;

    public function __construct() {
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ) );
        add_shortcode( 'click2eu_packages', array( $this, 'packages_shortcode' ) );
        add_shortcode( 'click2eu_packages_section', array( $this, 'packages_section_shortcode' ) );
        add_shortcode( 'click2eu_package', array( $this, 'package_shortcode' ) );
        add_shortcode( 'click2eu_join', array( $this, 'join_shortcode' ) );

        // The form POSTs to its current frontend page. No cart/product IDs in checkout URLs.
        add_action( 'template_redirect', array( $this, 'process_join' ), 5 );

        // This filter is used by both classic checkout and the Checkout Block's Store API.
        add_filter( 'woocommerce_get_item_data', array( $this, 'cart_item_data' ), 10, 2 );

        // Classic checkout: write order item metadata before the item is saved.
        add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'classic_order_item_meta' ), 10, 4 );
        add_action( 'woocommerce_checkout_create_order', array( $this, 'classic_order_meta' ), 10, 2 );

        // Checkout Block / Store API: the classic checkout order hooks do not necessarily fire.
        add_action( 'woocommerce_store_api_checkout_update_order_meta', array( $this, 'block_order_meta' ), 10, 1 );
        add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'block_order_meta' ), 10, 1 );
		add_filter( 'woocommerce_checkout_get_value', array( $this, 'prefill_checkout_country' ), 10, 2 );
    }

    private function product_map() {
		return Click2EU_Config::products();
    }

    public function enqueue_styles() {
        wp_enqueue_style(
            'click2eu-jakarta-font',
            'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap',
            array(),
            null
        );
        wp_enqueue_style(
            'click2eu-membership',
            plugin_dir_url( __FILE__ ) . 'assets/membership.css',
            array( 'click2eu-jakarta-font' ),
            self::VERSION
        );
		wp_enqueue_script(
			'click2eu-join-wizard',
			plugin_dir_url( __FILE__ ) . 'assets/join-wizard.js',
			array(),
			self::VERSION,
			true
		);
		wp_localize_script( 'click2eu-join-wizard', 'c2euWizardI18n', array(
			'workRequired' => __( 'Select at least one work country.', 'click2eu-membership' ),
			'categoryRequired' => __( 'Select between one and three job categories.', 'click2eu-membership' ),
			'categoryMaximum' => __( 'You can select up to three job categories.', 'click2eu-membership' ),
			'countryRequired' => __( 'Select your current country of residence.', 'click2eu-membership' ),
		) );
    }

    private function categories() {
        if ( ! taxonomy_exists( 'job_listing_category' ) ) {
            return new WP_Error( 'missing_taxonomy', 'Job categories are unavailable. Enable Job Categories in WP Job Manager.' );
        }

        return get_terms( array(
            'taxonomy'   => 'job_listing_category',
            'hide_empty' => false, // Include categories even if no jobs have been posted yet.
            'orderby'    => 'name',
            'order'      => 'ASC',
        ) );
    }

    /**
     * [click2eu_packages] renders ONLY the four cards.
     * [click2eu_packages section="yes"] is also supported for convenience.
     */
    public function packages_shortcode( $atts ) {
        $atts = $this->appearance_atts( $atts, 'click2eu_packages' );
        if ( 'yes' === strtolower( $atts['section'] ) ) {
            return $this->render_section( $atts );
        }
        return '<div class="c2eu-membership c2eu-cards-only">' . $this->render_grid( $atts ) . '</div>';
    }

    /** Entire reference HTML section: eyebrow, heading, intro, cards and disclaimer. */
    public function packages_section_shortcode( $atts ) {
        $atts = $this->appearance_atts( $atts, 'click2eu_packages_section' );
        return $this->render_section( $atts );
    }

    /** [click2eu_package package="basic"] renders a complete single card. */
    public function package_shortcode( $atts ) {
        $atts = $this->appearance_atts( $atts, 'click2eu_package' );
        $tier = sanitize_key( $atts['package'] );
        if ( ! isset( $this->product_map()[ $tier ] ) ) {
            return '<div class="c2eu-notice">Invalid package tier.</div>';
        }
        $categories = $this->get_ready_categories();
        if ( is_wp_error( $categories ) ) {
            return '<div class="c2eu-notice">' . esc_html( $categories->get_error_message() ) . '</div>';
        }
        return '<div class="c2eu-membership c2eu-single-card">' . $this->render_card( $tier, $this->product_map()[ $tier ], $categories, $atts ) . '</div>';
    }

    private function appearance_atts( $atts, $shortcode ) {
        return shortcode_atts( array(
            'package'        => 'basic',
            'show_duration'  => 'yes',  // DISPLAY ONLY; not membership entitlement.
            'show_day_rate'  => 'yes',
            'section'        => 'no',
            'id'             => 'plans',
            'eyebrow'        => 'PLANS',
            'title'          => 'Pick how long you want to be visible',
            'subtitle'       => 'One payment, no automatic renewal. Pay by bank transfer.',
            'disclaimer'     => 'We do not guarantee a job. Plans give you visibility to employers.',
        ), $atts, $shortcode );
    }

    private function get_ready_categories() {
        if ( ! function_exists( 'wc_get_product' ) ) {
            return new WP_Error( 'missing_wc', 'WooCommerce must be active to show packages.' );
        }
        $categories = $this->categories();
        if ( is_wp_error( $categories ) ) {
            return $categories;
        }
        if ( empty( $categories ) ) {
            return new WP_Error( 'missing_categories', 'No job categories found. Please add categories in WP Job Manager first.' );
        }
        return $categories;
    }

    private function render_section( $atts ) {
        $id = sanitize_html_class( $atts['id'] );
        $html = '<section' . ( $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . ' class="c2eu-membership c2eu-plans-section">';
        $html .= '<div class="c2eu-plans-container">';
		$html .= $this->access_notice();
        $html .= '<header class="c2eu-plans-header">';
        if ( '' !== trim( $atts['eyebrow'] ) ) {
            $html .= '<p class="c2eu-plans-eyebrow">' . esc_html( $atts['eyebrow'] ) . '</p>';
        }
        if ( '' !== trim( $atts['title'] ) ) {
            $html .= '<h2 class="c2eu-plans-title">' . esc_html( $atts['title'] ) . '</h2>';
        }
        if ( '' !== trim( $atts['subtitle'] ) ) {
            $html .= '<p class="c2eu-plans-subtitle">' . esc_html( $atts['subtitle'] ) . '</p>';
        }
        $html .= '</header>';
        $html .= $this->render_grid( $atts );
        if ( '' !== trim( $atts['disclaimer'] ) ) {
            $html .= '<p class="c2eu-plans-disclaimer">' . esc_html( $atts['disclaimer'] ) . '</p>';
        }
        $html .= '</div></section>';
        return $html;
    }

	private function access_notice() {
		$reason = isset( $_GET['membership'] ) ? sanitize_key( wp_unslash( $_GET['membership'] ) ) : '';
		if ( 'category' === $reason ) {
			return '<div class="c2eu-notice" role="status"><strong>' . esc_html__( 'Category Restricted', 'click2eu-membership' ) . '</strong><br>' . esc_html__( 'That job is outside the category covered by your membership.', 'click2eu-membership' ) . '</div>';
		}

		$state = $this->join_context_state();
		if ( $state && in_array( $state['type'], array( 'on-hold', 'pending' ), true ) ) {
			return $this->render_join_order_summary( $state );
		}
		if ( $state && 'expired' === $state['type'] ) {
			return '<div class="c2eu-join-context c2eu-join-context--expired"><h2>' . esc_html__( 'Your Membership Has Expired', 'click2eu-membership' ) . '</h2><p>' . esc_html__( 'Your membership has expired. Choose a plan below to restore access to protected Candidate features, including resume creation and management.', 'click2eu-membership' ) . '</p><a href="' . esc_url( wc_get_account_endpoint_url( Click2EU_Dashboard::ENDPOINT ) ) . '">' . esc_html__( 'View My Membership', 'click2eu-membership' ) . '</a></div>';
		}
		if ( 'required' === $reason ) {
			return '<div class="c2eu-notice" role="status"><strong>' . esc_html__( 'Membership Required', 'click2eu-membership' ) . '</strong><br>' . esc_html__( 'An active membership is required to access this feature. Please choose a membership plan to continue.', 'click2eu-membership' ) . '</div>';
		}
		return '';
	}

	private function join_context_state() {
		if ( ! $this->join_context_loaded ) {
			$this->join_context_loaded = true;
			$join_page_id = Click2EU_Settings::page_id( 'join' );
			if ( $join_page_id && is_page( $join_page_id ) ) {
				$this->join_context_state = Click2EU_Payment_Notice::handle_join_context_state();
			}
		}
		return $this->join_context_state;
	}

	private function render_join_order_summary( $state ) {
		$membership = $state['membership'];
		$order      = $state['order'];
		$on_hold    = 'on-hold' === $state['type'];
		$title      = $on_hold ? __( 'Payment Verification in Progress', 'click2eu-membership' ) : __( 'Payment Still Pending', 'click2eu-membership' );
		$message    = $on_hold
			? __( 'Your membership order has already been placed. We are awaiting verification of your bank transfer. Once your payment is confirmed, your membership will be activated and your resume access will be unlocked.', 'click2eu-membership' )
			: __( "We haven't received your membership payment yet. Please complete your bank transfer using the payment instructions provided with your order. Your membership will remain inactive until payment has been verified.", 'click2eu-membership' );
		$html  = '<section class="c2eu-join-context c2eu-join-context--' . esc_attr( $state['type'] ) . '" aria-labelledby="c2eu-join-context-title">';
		$html .= '<h2 id="c2eu-join-context-title">' . esc_html( $title ) . '</h2><p>' . esc_html( $message ) . '</p><dl>';
		$html .= '<div><dt>' . esc_html__( 'Purchased Plan', 'click2eu-membership' ) . '</dt><dd>' . esc_html( ucfirst( sanitize_key( $membership->package_key ) ) ) . '</dd></div>';
		$html .= '<div><dt>' . esc_html__( 'Job Categories', 'click2eu-membership' ) . '</dt><dd>' . esc_html( implode( ', ', Click2EU_Join_Selections::membership_category_labels( $membership ) ) ) . '</dd></div>';
		$html .= '<div><dt>' . esc_html__( 'Order', 'click2eu-membership' ) . '</dt><dd>' . esc_html( '#' . $order->get_order_number() ) . '</dd></div>';
		$html .= '<div><dt>' . esc_html__( 'Order Status', 'click2eu-membership' ) . '</dt><dd>' . esc_html( wc_get_order_status_name( $order->get_status() ) ) . '</dd></div>';
		$html .= '<div><dt>' . esc_html__( 'Membership Status', 'click2eu-membership' ) . '</dt><dd>' . esc_html( ucfirst( sanitize_key( $membership->status ) ) ) . '</dd></div></dl>';
		$html .= '<a href="' . esc_url( wc_get_account_endpoint_url( Click2EU_Dashboard::ENDPOINT ) ) . '">' . esc_html__( 'View My Membership', 'click2eu-membership' ) . '</a></section>';
		return $html;
	}

    private function render_grid( $atts ) {
        $categories = $this->get_ready_categories();
        if ( is_wp_error( $categories ) ) {
            return '<div class="c2eu-notice">' . esc_html( $categories->get_error_message() ) . '</div>';
        }
        $html = '<div class="c2eu-package-grid">';
		$map = $this->product_map();
		foreach ( array_keys( self::DEFAULT_FEATURES ) as $tier ) {
			$html .= $this->render_card( $tier, absint( $map[ $tier ] ?? 0 ), $categories, $atts );
        }
        return $html . '</div>';
    }

    private function render_card( $tier, $product_id, $categories, $atts ) {
        $product = wc_get_product( absint( $product_id ) );
        if ( ! $product || ! $product->is_type( 'simple' ) ) {
            return '<div class="c2eu-notice">The ' . esc_html( ucfirst( $tier ) ) . ' product is unavailable. Check product ID ' . esc_html( $product_id ) . '.</div>';
        }
        $elite = 'elite' === $tier;
        $html = '<article class="c2eu-package-card c2eu-package-card--' . esc_attr( $tier ) . '">';
        if ( $elite ) {
            $html .= '<span class="c2eu-package-card__badge">Best value</span>';
        }
        $html .= '<h3 class="c2eu-package-card__title">' . esc_html( ucfirst( $tier ) ) . '</h3>';
        $display_price = function_exists( 'wc_get_price_to_display' ) ? wc_get_price_to_display( $product ) : $product->get_price();
        $price_args = ( is_numeric( $display_price ) && abs( (float) $display_price - round( (float) $display_price ) ) < 0.00001 ) ? array( 'decimals' => 0 ) : array();
        $html .= '<div class="c2eu-package-card__price">' . wp_kses_post( wc_price( $display_price, $price_args ) ) . '</div>';

        // Display the trusted server-side term used for new membership snapshots.
        $days = Click2EU_Config::duration_for_package( $tier );
        if ( 'yes' === strtolower( $atts['show_duration'] ) && $days ) {
            $html .= '<p class="c2eu-package-card__duration">' . esc_html( $days ) . ' days';
            if ( 'yes' === strtolower( $atts['show_day_rate'] ) && function_exists( 'wc_get_price_to_display' ) && is_numeric( $product->get_price() ) ) {
                $daily = wc_get_price_to_display( $product ) / $days;
                $html .= ' <span aria-hidden="true">·</span> ≈ ' . wp_kses_post( wc_price( $daily, array( 'decimals' => 2 ) ) ) . ' / day';
            }
            $html .= '</p>';
        }

        $html .= $this->features_html( $tier, $product );
        $html .= $this->join_form( $tier, $categories );
        $html .= '</article>';
        return $html;
    }

    private function features_html( $tier, $product ) {
        $description = trim( $product->get_short_description() );
        if ( '' !== $description ) {
            // Existing WooCommerce product short descriptions take priority over default copy.
            return '<div class="c2eu-package-card__features">' . wp_kses_post( wpautop( $description ) ) . '</div>';
        }
        $html = '<div class="c2eu-package-card__features"><ul>';
        foreach ( self::DEFAULT_FEATURES[ $tier ] as $feature ) {
            $html .= '<li>' . esc_html( $feature ) . '</li>';
        }
        return $html . '</ul></div>';
    }

    /**
     * Use within existing Elementor card, e.g. [click2eu_join package="basic"].
     * Renders ONLY the dropdown and Join button; Elementor handles the surrounding card.
     */
    public function join_shortcode( $atts ) {
        $atts = shortcode_atts( array( 'package' => 'basic' ), $atts, 'click2eu_join' );
        $tier = sanitize_key( $atts['package'] );
        if ( ! isset( $this->product_map()[ $tier ] ) ) {
            return '<div class="c2eu-notice">Invalid package tier.</div>';
        }
        if ( ! function_exists( 'wc_get_product' ) ) {
            return '<div class="c2eu-notice">WooCommerce must be active.</div>';
        }
        $product = wc_get_product( absint( $this->product_map()[ $tier ] ) );
        if ( ! $product || ! $product->is_type( 'simple' ) ) {
            return '<div class="c2eu-notice">Package product not found.</div>';
        }
        $categories = $this->categories();
        if ( is_wp_error( $categories ) ) {
            return '<div class="c2eu-notice">' . esc_html( $categories->get_error_message() ) . '</div>';
        }
        if ( empty( $categories ) ) {
            return '<div class="c2eu-notice">Please add job categories first.</div>';
        }
        return '<div class="c2eu-membership c2eu-join-standalone">' . $this->join_form( $tier, $categories ) . '</div>';
    }

    private function join_form( $tier, $categories ) {
        $map = $this->product_map();
        if ( ! isset( $map[ $tier ] ) ) {
            return '';
        }

        $this->form_count++;
		$renewal_id = isset( $_GET['renew_membership'] ) ? absint( wp_unslash( $_GET['renew_membership'] ) ) : 0;
		$renewal    = $renewal_id ? Click2EU_Memberships::get_membership( $renewal_id ) : null;
		$is_renewal = $renewal && is_user_logged_in() && (int) $renewal->candidate_user_id === get_current_user_id() && 'active' === $renewal->status && $tier === $renewal->package_key;
		$join_state = $this->join_context_state();
		if ( ! $is_renewal && $join_state && in_array( $join_state['type'], array( 'active', 'on-hold', 'pending' ), true ) ) {
			$label = 'active' === $join_state['type'] ? __( 'Manage Membership', 'click2eu-membership' ) : __( 'Already Ordered — View My Membership', 'click2eu-membership' );
			return '<a class="c2eu-join-button c2eu-join-button--management" href="' . esc_url( wc_get_account_endpoint_url( Click2EU_Dashboard::ENDPOINT ) ) . '">' . esc_html( $label ) . '</a>';
		}
		$product = wc_get_product( absint( $map[ $tier ] ) );
		if ( ! $product ) { return ''; }
		$dialog_id = 'c2eu-join-wizard-' . sanitize_html_class( $tier ) . '-' . $this->form_count;
		$selected_categories = $is_renewal ? Click2EU_Join_Selections::membership_category_ids( $renewal ) : array();
		$source_order = $is_renewal ? wc_get_order( absint( $renewal->order_id ) ) : false;
		$source_snapshot = Click2EU_Join_Selections::order_snapshot( $source_order );
		$selected_work = array_values( array_intersect( array_keys( Click2EU_Join_Selections::work_countries() ), (array) ( $source_snapshot['work_country_codes'] ?? array() ) ) );
		$selected_residence = sanitize_text_field( $source_snapshot['candidate_country'] ?? '' );
		$candidate_countries = Click2EU_Join_Selections::candidate_countries();
		$price = wc_price( wc_get_price_to_display( $product ), array( 'currency' => get_woocommerce_currency() ) );
		$duration_days = Click2EU_Config::duration_for_package( $tier );
		$check_icon = '<svg class="c2eu-chip__check" viewBox="0 0 16 16" aria-hidden="true"><path d="m3.5 8.2 2.8 2.8 6.2-6.2"/></svg>';
		$arrow_right = '<svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3 8h9M8.5 4.5 12 8l-3.5 3.5"/></svg>';
		$arrow_left = '<svg viewBox="0 0 16 16" aria-hidden="true"><path d="M13 8H4m3.5-3.5L4 8l3.5 3.5"/></svg>';
		$html = '<form class="c2eu-join-form c2eu-join-wizard" method="post" action="">';
        $html .= '<input type="hidden" name="click2eu_join_submit" value="1">';
        $html .= '<input type="hidden" name="click2eu_package" value="' . esc_attr( $tier ) . '">';
		$html .= '<input type="hidden" name="click2eu_wizard_token" value="' . esc_attr( wp_generate_uuid4() ) . '">';
		if ( $is_renewal ) {
			$html .= '<input type="hidden" name="click2eu_renew_membership_id" value="' . esc_attr( $renewal->membership_id ) . '">';
		}
        $html .= wp_nonce_field( 'click2eu_join_' . $tier, 'click2eu_nonce', true, false );

        $error_code = isset( $_GET['c2eu_error'] ) ? sanitize_key( wp_unslash( $_GET['c2eu_error'] ) ) : '';
        $error_tier = isset( $_GET['c2eu_tier'] ) ? sanitize_key( wp_unslash( $_GET['c2eu_tier'] ) ) : '';
        if ( $error_code && $tier === $error_tier ) {
            $errors = array(
                'invalid_category' => 'Please select a valid job category.',
                'invalid_product'  => 'This package is unavailable. Please contact support.',
                'add_to_cart'      => 'Could not start checkout. Please try again.',
                'security'         => 'Your session expired. Please try again.',
                'woocommerce'      => 'The checkout service is currently unavailable.',
                'candidate_only'   => 'Candidate memberships require a Candidate account.',
                'already_active'   => 'Your Candidate membership is already active.',
				'invalid_work_countries' => 'Please select at least one valid work country.',
				'invalid_candidate_country' => 'Please select a valid country of residence.',
				'duplicate' => 'This wizard submission was already processed.',
				'upgrade_unavailable' => 'Mid-term upgrades are unavailable. Renewal must use the same package and job categories.',
				'renewal_unavailable' => 'This membership cannot be renewed yet. Please contact support.',
            );
            if ( isset( $errors[ $error_code ] ) ) {
                $html .= '<p class="c2eu-form-error" role="alert">' . esc_html( $errors[ $error_code ] ) . '</p>';
            }
        }
		$html .= '<button type="button" class="c2eu-join-button c2eu-wizard-open" data-dialog="' . esc_attr( $dialog_id ) . '">' . esc_html( $is_renewal ? __( 'Renew', 'click2eu-membership' ) : __( 'Join', 'click2eu-membership' ) ) . '</button>';
		$html .= '<dialog id="' . esc_attr( $dialog_id ) . '" class="c2eu-wizard-dialog" aria-labelledby="' . esc_attr( $dialog_id ) . '-title"><div class="c2eu-wizard-shell">';
		$html .= '<header class="c2eu-wizard-header"><span class="c2eu-wizard-brand">Click2EU</span><h2 class="screen-reader-text" id="' . esc_attr( $dialog_id ) . '-title">' . esc_html__( 'Build Your Route to Europe', 'click2eu-membership' ) . '</h2><button type="button" class="c2eu-wizard-close" aria-label="' . esc_attr__( 'Close selection wizard', 'click2eu-membership' ) . '"><svg viewBox="0 0 18 18" aria-hidden="true"><path d="m4.5 4.5 9 9m0-9-9 9"/></svg></button></header>';
		$html .= '<div class="c2eu-wizard-body"><p class="c2eu-wizard-error" role="alert" tabindex="-1" hidden></p>';
		$html .= '<section class="c2eu-wizard-step is-active" data-step="1"><div class="c2eu-wizard-step-heading"><div><h3>' . esc_html__( 'Where would you like to work?', 'click2eu-membership' ) . '</h3><p>' . esc_html__( 'Choose your preferred work destinations.', 'click2eu-membership' ) . '</p></div><span class="c2eu-wizard-count"><strong class="c2eu-work-count">' . count( $selected_work ) . '</strong> ' . esc_html__( 'selected', 'click2eu-membership' ) . '</span></div><div class="c2eu-chip-grid">';
		foreach ( Click2EU_Join_Selections::work_countries() as $code => $label ) {
			$html .= '<label class="c2eu-chip"><input type="checkbox" name="click2eu_work_countries[]" value="' . esc_attr( $code ) . '"' . checked( in_array( $code, $selected_work, true ), true, false ) . '><span class="c2eu-chip__surface"><span class="c2eu-chip__label">' . esc_html( $label ) . '</span>' . $check_icon . '</span></label>';
		}
		$html .= '</div></section>';
		$html .= '<section class="c2eu-wizard-step" data-step="2" hidden><div class="c2eu-wizard-step-heading"><div><h3>' . esc_html__( 'What kind of work are you looking for?', 'click2eu-membership' ) . '</h3><p>' . esc_html( $is_renewal ? __( 'Review the categories included in your current membership.', 'click2eu-membership' ) : __( 'Choose up to 3 categories that match your skills.', 'click2eu-membership' ) ) . '</p></div></div>';
		if ( ! $is_renewal ) {
			$html .= '<div class="c2eu-category-toolbar"><label class="c2eu-category-search-label"><span class="screen-reader-text">' . esc_html__( 'Search job categories', 'click2eu-membership' ) . '</span><svg viewBox="0 0 16 16" aria-hidden="true"><circle cx="7" cy="7" r="4.25"/><path d="m10.25 10.25 3 3"/></svg><input type="search" class="c2eu-category-search" autocomplete="off" placeholder="' . esc_attr__( 'Search job categories...', 'click2eu-membership' ) . '"><button type="button" class="c2eu-category-search-clear" aria-label="' . esc_attr__( 'Clear category search', 'click2eu-membership' ) . '" hidden>&times;</button></label><span class="c2eu-wizard-count"><strong class="c2eu-category-count">' . count( $selected_categories ) . '</strong>/3 ' . esc_html__( 'selected', 'click2eu-membership' ) . '</span></div>';
		} else {
			$html .= '<div class="c2eu-category-toolbar c2eu-category-toolbar--locked"><span class="c2eu-renewal-note">' . esc_html__( 'Categories are locked for renewal.', 'click2eu-membership' ) . '</span><span class="c2eu-wizard-count"><strong class="c2eu-category-count">' . count( $selected_categories ) . '</strong>/3 ' . esc_html__( 'selected', 'click2eu-membership' ) . '</span></div>';
		}
		$html .= '<div class="c2eu-chip-grid c2eu-category-grid">';
		foreach ( $categories as $category ) {
			$checked = in_array( absint( $category->term_id ), $selected_categories, true );
			if ( $is_renewal && ! $checked ) { continue; }
			$html .= '<label class="c2eu-chip" data-search="' . esc_attr( strtolower( $category->name ) ) . '"><input type="checkbox" name="click2eu_category_ids[]" value="' . esc_attr( $category->term_id ) . '"' . checked( $checked, true, false ) . ( $is_renewal ? ' data-locked="1"' : '' ) . '><span class="c2eu-chip__surface"><span class="c2eu-chip__label">' . esc_html( $category->name ) . '</span>' . $check_icon . '</span></label>';
		}
		$html .= '</div><p class="c2eu-category-empty" hidden>' . esc_html__( 'No job categories match your search.', 'click2eu-membership' ) . '</p></section>';
		$html .= '<section class="c2eu-wizard-step" data-step="3" hidden><div class="c2eu-wizard-step-heading"><div><h3>' . esc_html__( 'You’re almost there.', 'click2eu-membership' ) . '</h3><p>' . esc_html__( 'Confirm your residence and review your selections.', 'click2eu-membership' ) . '</p></div></div><label class="c2eu-residence-field"><span>' . esc_html__( 'Country of residence', 'click2eu-membership' ) . '</span><select name="click2eu_candidate_country" required><option value="">' . esc_html__( 'Select your country', 'click2eu-membership' ) . '</option>';
		foreach ( $candidate_countries as $code => $label ) {
			$html .= '<option value="' . esc_attr( $code ) . '"' . selected( $selected_residence, $code, false ) . '>' . esc_html( $label ) . '</option>';
		}
		$html .= '</select></label><div class="c2eu-wizard-summary"><div class="c2eu-summary-plan"><div><span>' . esc_html__( 'Selected membership', 'click2eu-membership' ) . '</span><strong>' . esc_html( ucfirst( $tier ) ) . '</strong><small>' . esc_html( sprintf( _n( '%d day access', '%d days access', $duration_days, 'click2eu-membership' ), $duration_days ) ) . '</small></div><div class="c2eu-summary-price">' . wp_kses_post( $price ) . '</div></div><div class="c2eu-summary-section"><div class="c2eu-summary-heading"><strong>' . esc_html__( 'Work destinations', 'click2eu-membership' ) . ' · <span data-summary-count="work">0</span></strong><button type="button" data-edit-step="1">' . esc_html__( 'Edit', 'click2eu-membership' ) . '</button></div><div class="c2eu-summary-chips" data-summary="work"></div></div><div class="c2eu-summary-section"><div class="c2eu-summary-heading"><strong>' . esc_html__( 'Job categories', 'click2eu-membership' ) . ' · <span data-summary-count="categories">0</span></strong>' . ( $is_renewal ? '' : '<button type="button" data-edit-step="2">' . esc_html__( 'Edit', 'click2eu-membership' ) . '</button>' ) . '</div><div class="c2eu-summary-chips" data-summary="categories"></div></div></div></section></div>';
		$html .= '<footer class="c2eu-wizard-footer"><div class="c2eu-wizard-footer__back"><button type="button" class="c2eu-wizard-button c2eu-wizard-button--secondary c2eu-wizard-button--icon c2eu-wizard-back" aria-label="' . esc_attr__( 'Go to previous step', 'click2eu-membership' ) . '" hidden>' . $arrow_left . '</button></div><div class="c2eu-wizard-progress" role="status" aria-live="polite"><span class="c2eu-wizard-progress__dot is-current" aria-hidden="true"></span><span class="c2eu-wizard-progress__dot is-upcoming" aria-hidden="true"></span><span class="c2eu-wizard-progress__dot is-upcoming" aria-hidden="true"></span><span class="c2eu-wizard-progress__status screen-reader-text">' . esc_html__( 'Step 1 of 3', 'click2eu-membership' ) . '</span></div><div class="c2eu-wizard-footer__action"><button type="button" class="c2eu-wizard-button c2eu-wizard-button--primary c2eu-wizard-next"><span>' . esc_html__( 'Continue', 'click2eu-membership' ) . '</span>' . $arrow_right . '</button><button type="submit" class="c2eu-wizard-button c2eu-wizard-button--primary c2eu-wizard-submit" hidden><span>' . esc_html__( 'Continue to Checkout', 'click2eu-membership' ) . '</span>' . $arrow_right . '</button></div></footer></div></dialog>';
        $html .= '</form>';
        return $html;
    }

    private function redirect_error( $code, $tier ) {
        $url = wp_get_referer();
        if ( ! $url ) {
            $url = home_url( '/' );
        }
        $url = remove_query_arg( array( 'c2eu_error', 'c2eu_tier' ), $url );
        wp_safe_redirect( add_query_arg( array(
            'c2eu_error' => $code,
            'c2eu_tier'  => $tier,
        ), $url ) );
        exit;
    }

    public function process_join() {
        if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_POST['click2eu_join_submit'] ) ) {
            return;
        }

        $tier = isset( $_POST['click2eu_package'] ) ? sanitize_key( wp_unslash( $_POST['click2eu_package'] ) ) : '';
        $map  = $this->product_map();
        if ( ! isset( $map[ $tier ] ) ) {
            $this->redirect_error( 'invalid_product', $tier );
        }

        $nonce = isset( $_POST['click2eu_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['click2eu_nonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'click2eu_join_' . $tier ) ) {
            $this->redirect_error( 'security', $tier );
        }

        // New Candidates register during Classic Checkout. Existing users must
        // authenticate there; a logged-in non-Candidate is never converted.
        if ( is_user_logged_in() && ! Click2EU_Auth::is_candidate() ) {
            $this->redirect_error( 'candidate_only', $tier );
        }

		$user_id = get_current_user_id();
		$unresolved_order = $user_id ? Click2EU_Orders::unresolved_initial_order_for_user( $user_id ) : false;
		if ( $unresolved_order ) {
			wp_safe_redirect( wc_get_account_endpoint_url( Click2EU_Dashboard::ENDPOINT ) );
            exit;
        }

        if ( ! function_exists( 'wc_get_product' ) || ! function_exists( 'WC' ) ) {
            $this->redirect_error( 'woocommerce', $tier );
        }

		$work = Click2EU_Join_Selections::validate_work_countries( wp_unslash( $_POST['click2eu_work_countries'] ?? array() ) );
		if ( is_wp_error( $work ) ) { $this->redirect_error( 'invalid_work_countries', $tier ); }
		$categories = Click2EU_Join_Selections::validate_categories( wp_unslash( $_POST['click2eu_category_ids'] ?? array() ) );
		if ( is_wp_error( $categories ) ) { $this->redirect_error( 'invalid_category', $tier ); }
		$residence = Click2EU_Join_Selections::validate_candidate_country( $_POST['click2eu_candidate_country'] ?? '' );
		if ( is_wp_error( $residence ) ) { $this->redirect_error( 'invalid_candidate_country', $tier ); }
		$category_id    = absint( $categories['ids'][0] );
		$category_label = sanitize_text_field( $categories['labels'][0] );

		$renewal_of = 0;
		if ( $user_id && Click2EU_Memberships::has_active_membership( $user_id ) ) {
			$active = Click2EU_Memberships::get_membership_for_user( $user_id );
			$requested_renewal = isset( $_POST['click2eu_renew_membership_id'] ) ? absint( wp_unslash( $_POST['click2eu_renew_membership_id'] ) ) : 0;
			if ( ! $active || empty( $active->expires_at ) ) {
				$this->redirect_error( 'renewal_unavailable', $tier );
			}
			if ( $requested_renewal !== absint( $active->membership_id ) ) {
				wp_safe_redirect( wc_get_account_endpoint_url( Click2EU_Dashboard::ENDPOINT ) );
				exit;
			}
			if ( Click2EU_Memberships::has_pending_membership( $user_id ) || Click2EU_Memberships::has_scheduled_membership( $user_id ) ) {
				wp_safe_redirect( wc_get_account_endpoint_url( Click2EU_Dashboard::ENDPOINT ) );
				exit;
			}
			if ( $active->package_key !== $tier || ! Click2EU_Join_Selections::category_sets_equal( Click2EU_Join_Selections::membership_category_ids( $active ), $categories['ids'] ) ) {
				$this->redirect_error( 'upgrade_unavailable', $tier );
			}
			$renewal_of = absint( $active->membership_id );
		}

        $product_id = absint( $map[ $tier ] );
        $product    = wc_get_product( $product_id );
        if ( ! $product || ! $product->is_type( 'simple' ) || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
            $this->redirect_error( 'invalid_product', $tier );
        }

        if ( ! WC()->cart && function_exists( 'wc_load_cart' ) ) {
            wc_load_cart();
        }
        if ( ! WC()->cart ) {
            $this->redirect_error( 'woocommerce', $tier );
        }

		$token = sanitize_key( wp_unslash( $_POST['click2eu_wizard_token'] ?? '' ) );
		$token_key = 'c2eu_join_' . md5( $token );
		if ( ! $token || get_transient( $token_key ) ) { $this->redirect_error( 'duplicate', $tier ); }
		$new_cart_key = WC()->cart->add_to_cart( $product_id, 1, 0, array(), array(
            'click2eu_package'       => $tier,
            'click2eu_category_id'   => $category_id,
			'click2eu_category_name' => $category_label,
			'click2eu_category_ids'  => $categories['ids'],
			'click2eu_category_names'=> $categories['labels'],
			'click2eu_work_country_codes' => $work['codes'],
			'click2eu_work_country_labels' => $work['labels'],
			'click2eu_candidate_country' => $residence['code'],
			'click2eu_candidate_country_label' => $residence['label'],
			'click2eu_renewal_of_membership_id' => $renewal_of,
			'click2eu_renewal_type' => $renewal_of ? 'early' : '',
        ) );
        if ( ! $new_cart_key ) {
            $this->redirect_error( 'add_to_cart', $tier );
        }
		set_transient( $token_key, 1, 10 * MINUTE_IN_SECONDS );

        // A candidate package checkout should contain exactly the selected membership item.
        // Only remove other cart items once add_to_cart succeeded, to avoid losing the cart on failure.
        foreach ( array_keys( WC()->cart->get_cart() ) as $cart_key ) {
            if ( $cart_key !== $new_cart_key ) {
                WC()->cart->remove_cart_item( $cart_key );
            }
        }
        WC()->cart->set_quantity( $new_cart_key, 1, false );
		if ( WC()->customer ) {
			WC()->customer->set_billing_country( $residence['code'] );
			WC()->customer->save();
		}
        WC()->cart->calculate_totals();
        WC()->cart->set_session();

        // URL is clean: /checkout/, with no product ID or category in its query string.
        wp_safe_redirect( wc_get_checkout_url() );
        exit;
    }

    private function readable_description( $product_id ) {
        if ( ! function_exists( 'wc_get_product' ) ) {
            return '';
        }
        $product = wc_get_product( absint( $product_id ) );
        if ( ! $product ) {
            return '';
        }
        $html = $product->get_short_description();
        if ( ! $html ) {
            $tier = array_search( absint( $product_id ), array_map( 'absint', $this->product_map() ), true );
            if ( false !== $tier && isset( self::DEFAULT_FEATURES[ $tier ] ) ) {
                return implode( '; ', self::DEFAULT_FEATURES[ $tier ] );
            }
            return '';
        }
        // WooCommerce short description overrides the source HTML's fallback feature copy.
        $html = preg_replace( '#</(?:li|p)>#i', '; ', $html );
        $plain = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $html ) ), " \t\n\r\0\x0B;" );
        return sanitize_text_field( $plain );
    }

	private function validated_cart_snapshot( $cart_item ) {
		$product_id = absint( $cart_item['product_id'] ?? 0 );
		$package = sanitize_key( $cart_item['click2eu_package'] ?? '' );
		$categories = Click2EU_Join_Selections::validate_categories( $cart_item['click2eu_category_ids'] ?? array( $cart_item['click2eu_category_id'] ?? 0 ) );
		$work = Click2EU_Join_Selections::validate_work_countries( $cart_item['click2eu_work_country_codes'] ?? array() );
		$residence = Click2EU_Join_Selections::validate_candidate_country( $cart_item['click2eu_candidate_country'] ?? '' );
		$legacy_upgrade = 'upgrade' === sanitize_key( $cart_item['click2eu_renewal_type'] ?? '' ) && absint( $cart_item['click2eu_renewal_of_membership_id'] ?? 0 ) && empty( $cart_item['click2eu_work_country_codes'] ) && empty( $cart_item['click2eu_candidate_country'] );
		if ( Click2EU_Config::package_for_product( $product_id ) !== $package || is_wp_error( $categories ) || ( ! $legacy_upgrade && ( is_wp_error( $work ) || is_wp_error( $residence ) ) ) ) { return false; }
		return array(
			'package' => $package,
			'category_ids' => $categories['ids'], 'category_labels' => $categories['labels'],
			'work_codes' => is_wp_error( $work ) ? array() : $work['codes'], 'work_labels' => is_wp_error( $work ) ? array() : $work['labels'],
			'candidate_country' => is_wp_error( $residence ) ? '' : $residence['code'], 'candidate_country_label' => is_wp_error( $residence ) ? '' : $residence['label'],
		);
	}

    public function cart_item_data( $item_data, $cart_item ) {
		$snapshot = $this->validated_cart_snapshot( $cart_item );
		if ( ! $snapshot ) {
            return $item_data;
        }
		$category = $snapshot['category_labels'][0];
        $item_data[] = array(
			'key'     => 'Job Categories',
			'name'    => 'Job Categories',
            'raw_key' => 'click2eu_job_category',
			'value'   => implode( ', ', $snapshot['category_labels'] ),
			'display' => implode( ', ', $snapshot['category_labels'] ),
        );
		foreach ( array( 'Work Countries' => $snapshot['work_labels'], 'Country of Residence' => $snapshot['candidate_country_label'] ) as $label => $raw ) {
			$value = is_array( $raw ) ? implode( ', ', $raw ) : $raw;
			if ( $value ) { $item_data[] = array( 'key' => $label, 'name' => $label, 'value' => $value, 'display' => $value ); }
		}
        $details = $this->readable_description( $cart_item['product_id'] ?? 0 );
        if ( $details ) {
            $item_data[] = array(
                'key'     => 'Package Includes',
                'name'    => 'Package Includes',
                'raw_key' => 'click2eu_package_includes',
                'value'   => $details,
                'display' => $details,
            );
        }
        return $item_data;
    }

    private function add_metadata_to_item( $item, $cart_item ) {
		$snapshot = $this->validated_cart_snapshot( $cart_item );
		if ( ! $snapshot || ! method_exists( $item, 'update_meta_data' ) ) {
            return;
        }
		$item->update_meta_data( 'Job Category', $snapshot['category_labels'][0] );
		$item->update_meta_data( 'Job Categories', implode( ', ', $snapshot['category_labels'] ) );
		$item->update_meta_data( '_click2eu_category_id', $snapshot['category_ids'][0] );
		$item->update_meta_data( '_click2eu_job_category_ids', $snapshot['category_ids'] );
		$item->update_meta_data( '_click2eu_job_category_labels', $snapshot['category_labels'] );
		$item->update_meta_data( '_click2eu_work_country_codes', $snapshot['work_codes'] );
		$item->update_meta_data( '_click2eu_work_country_labels', $snapshot['work_labels'] );
		$item->update_meta_data( '_click2eu_candidate_country', $snapshot['candidate_country'] );
		$item->update_meta_data( '_click2eu_candidate_country_label', $snapshot['candidate_country_label'] );
		$item->update_meta_data( '_click2eu_package_key', $snapshot['package'] );
        $item->update_meta_data( '_click2eu_package', sanitize_key( $cart_item['click2eu_package'] ?? '' ) );
        $item->update_meta_data( '_click2eu_duration_days', Click2EU_Config::duration_for_package( $cart_item['click2eu_package'] ?? '' ) );
		$item->update_meta_data( '_click2eu_renewal_of_membership_id', absint( $cart_item['click2eu_renewal_of_membership_id'] ?? 0 ) );
		$item->update_meta_data( '_click2eu_renewal_type', sanitize_key( $cart_item['click2eu_renewal_type'] ?? '' ) );
        $details = $this->readable_description( $cart_item['product_id'] ?? 0 );
        if ( $details ) {
            $item->update_meta_data( 'Package Includes', $details );
        }
    }

    public function classic_order_item_meta( $item, $cart_item_key, $cart_item, $order ) {
        $this->add_metadata_to_item( $item, $cart_item );
    }

    private function add_metadata_to_order( $order ) {
        if ( ! is_object( $order ) || ! method_exists( $order, 'get_items' ) || ! function_exists( 'WC' ) || ! WC()->cart ) {
            return;
        }

        $cart_items = WC()->cart->get_cart();
        $map        = $this->product_map();
        foreach ( $cart_items as $cart_item ) {
			$snapshot = $this->validated_cart_snapshot( $cart_item );
			if ( ! $snapshot ) {
                continue;
            }
            $product_id = absint( $cart_item['product_id'] ?? 0 );
            if ( ! in_array( $product_id, array_map( 'absint', array_values( $map ) ), true ) ) {
                continue;
            }
			$order->update_meta_data( '_click2eu_package', $snapshot['package'] );
			$order->update_meta_data( '_click2eu_category_id', $snapshot['category_ids'][0] );
			$order->update_meta_data( '_click2eu_category_name', $snapshot['category_labels'][0] );
			$order->update_meta_data( '_click2eu_job_category_ids', $snapshot['category_ids'] );
			$order->update_meta_data( '_click2eu_job_category_labels', $snapshot['category_labels'] );
			$order->update_meta_data( '_click2eu_work_country_codes', $snapshot['work_codes'] );
			$order->update_meta_data( '_click2eu_work_country_labels', $snapshot['work_labels'] );
			$order->update_meta_data( '_click2eu_candidate_country', $snapshot['candidate_country'] );
			$order->update_meta_data( '_click2eu_candidate_country_label', $snapshot['candidate_country_label'] );
			$order->update_meta_data( '_click2eu_package_key', $snapshot['package'] );
            $order->update_meta_data( '_click2eu_duration_days', Click2EU_Config::duration_for_package( $cart_item['click2eu_package'] ?? '' ) );
			$order->update_meta_data( '_click2eu_renewal_of_membership_id', absint( $cart_item['click2eu_renewal_of_membership_id'] ?? 0 ) );
			$order->update_meta_data( '_click2eu_renewal_type', sanitize_key( $cart_item['click2eu_renewal_type'] ?? '' ) );

            // Store API / block checkout needs a separate path for order LINE metadata.
            foreach ( $order->get_items( 'line_item' ) as $item ) {
                if ( absint( $item->get_product_id() ) === $product_id ) {
                    $this->add_metadata_to_item( $item, $cart_item );
                    $item->save();
                }
            }
            break; // Exactly one membership item per Phase 1 order.
        }
    }

    public function classic_order_meta( $order, $data ) {
        $this->add_metadata_to_order( $order );
        // Classic checkout will persist $order when WooCommerce saves it.
    }

    public function block_order_meta( $order ) {
        $this->add_metadata_to_order( $order );
        $order->save(); // Block hooks can run when the order already exists.
    }

	public function prefill_checkout_country( $value, $input ) {
		if ( 'billing_country' !== $input || ! function_exists( 'WC' ) || ! WC()->cart ) { return $value; }
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( Click2EU_Config::is_membership_product( $item['product_id'] ?? 0 ) && ! empty( $item['click2eu_candidate_country'] ) ) {
				$country = Click2EU_Join_Selections::validate_candidate_country( $item['click2eu_candidate_country'] );
				return is_wp_error( $country ) ? $value : $country['code'];
			}
		}
		return $value;
	}
}

add_action( 'plugins_loaded', array( 'Click2EU_Memberships', 'maybe_install' ), 20 );
add_action( 'plugins_loaded', array( 'Click2EU_Notifications', 'maybe_install' ), 21 );

new Click2EU_Membership_Phase_One();
new Click2EU_Orders();
new Click2EU_Upgrades();
new Click2EU_Category_Access();
new Click2EU_Access();
new Click2EU_Cariera();
new Click2EU_Status();
new Click2EU_Dashboard();
new Click2EU_Payment_Notice();
new Click2EU_Expiration();
new Click2EU_Admin();
new Click2EU_Settings();
new Click2EU_Notifications();
new Click2EU_Resume_Directory();
new Click2EU_Employer_Verification();
new Click2EU_Candidate_Contact();
