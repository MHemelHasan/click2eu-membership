<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read-only Candidate membership dashboard for WooCommerce My Account and shortcodes.
 */
final class Click2EU_Dashboard {
	const ENDPOINT               = 'my-membership';
	const ENDPOINT_VERSION       = '1.0.0';
	const ENDPOINT_VERSION_OPTION = 'click2eu_membership_endpoint_version';
	const HISTORY_PER_PAGE       = 10;

	public function __construct() {
		add_action( 'init', array( __CLASS__, 'register_endpoint' ) );
		add_action( 'init', array( $this, 'maybe_flush_rewrite_rules' ), 20 );
		add_filter( 'woocommerce_account_menu_items', array( $this, 'account_menu_items' ) );
		add_action( 'woocommerce_account_' . self::ENDPOINT . '_endpoint', array( $this, 'account_content' ) );
		add_shortcode( 'click2eu_membership_dashboard', array( $this, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_endpoint_assets' ) );
	}

	public function enqueue_endpoint_assets() {
		if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( self::ENDPOINT ) ) {
			wp_enqueue_script(
				'click2eu-payment-instructions',
				plugin_dir_url( dirname( __DIR__ ) . '/click2eu-membership.php' ) . 'assets/payment-instructions.js',
				array(),
				Click2EU_Config::VERSION,
				true
			);
		}
	}

	public static function activate() {
		self::register_endpoint();
		flush_rewrite_rules();
		update_option( self::ENDPOINT_VERSION_OPTION, self::ENDPOINT_VERSION );
	}

	public static function register_endpoint() {
		add_rewrite_endpoint( self::ENDPOINT, EP_ROOT | EP_PAGES );
	}

	public function maybe_flush_rewrite_rules() {
		if ( self::ENDPOINT_VERSION === get_option( self::ENDPOINT_VERSION_OPTION ) ) {
			return;
		}

		flush_rewrite_rules( false );
		update_option( self::ENDPOINT_VERSION_OPTION, self::ENDPOINT_VERSION );
	}

	public function account_menu_items( $items ) {
		if ( ! Click2EU_Auth::is_candidate() ) {
			return $items;
		}

		$updated = array();
		foreach ( $items as $key => $label ) {
			$updated[ $key ] = $label;
			if ( 'dashboard' === $key ) {
				$updated[ self::ENDPOINT ] = __( 'My Membership', 'click2eu-membership' );
			}
		}

		if ( ! isset( $updated[ self::ENDPOINT ] ) ) {
			$updated[ self::ENDPOINT ] = __( 'My Membership', 'click2eu-membership' );
		}

		return $updated;
	}

	public function account_content() {
		$allowed_html = wp_kses_allowed_html( 'post' );
		$allowed_html['form'] = array(
			'action' => true,
			'class'  => true,
			'method' => true,
		);
		$allowed_html['input'] = array(
			'class' => true,
			'id'    => true,
			'name'  => true,
			'type'  => true,
			'value' => true,
		);
		$allowed_html['button'] = array(
			'aria-label' => true,
			'aria-live' => true,
			'class' => true,
			'data-copy-label' => true,
			'data-copy-value' => true,
			'name'  => true,
			'type'  => true,
			'value' => true,
		);
		echo wp_kses( $this->render_for_current_user( true ), $allowed_html );
	}

	public function shortcode() {
		return $this->render_for_current_user();
	}

	private function render_for_current_user( $include_endpoint_payment_instructions = false ) {
		if ( ! is_user_logged_in() ) {
			return '<div class="c2eu-notice">' . esc_html__( 'Please sign in to view your membership.', 'click2eu-membership' ) . '</div>';
		}

		if ( ! Click2EU_Auth::is_candidate() ) {
			return '<div class="c2eu-notice">' . esc_html__( 'Candidate membership is available only to Candidate accounts.', 'click2eu-membership' ) . '</div>';
		}

		$user_id    = get_current_user_id();
		$current    = Click2EU_Memberships::get_membership_for_user( $user_id );
		$renewal    = Click2EU_Memberships::get_renewal_for_user( $user_id );
		$page       = isset( $_GET['c2eu_membership_page'] ) ? max( 1, absint( wp_unslash( $_GET['c2eu_membership_page'] ) ) ) : 1;
		$total      = Click2EU_Memberships::count_memberships_for_user( $user_id );
		$total_pages = max( 1, (int) ceil( $total / self::HISTORY_PER_PAGE ) );
		$page       = min( $page, $total_pages );
		$history    = Click2EU_Memberships::get_memberships_for_user(
			$user_id,
			self::HISTORY_PER_PAGE,
			( $page - 1 ) * self::HISTORY_PER_PAGE
		);

		$html  = '<section class="c2eu-membership c2eu-membership-dashboard" aria-labelledby="c2eu-membership-heading">';
		$html .= '<header class="c2eu-dashboard__header"><p class="c2eu-dashboard__eyebrow">' . esc_html__( 'Candidate account', 'click2eu-membership' ) . '</p>';
		$html .= '<h2 id="c2eu-membership-heading">' . esc_html__( 'My Membership', 'click2eu-membership' ) . '</h2></header>';
		$html .= Click2EU_Payment_Notice::render_for_current_user();
		if ( $include_endpoint_payment_instructions ) {
			$payment_order = $this->eligible_payment_instruction_order( $user_id );
			if ( $payment_order ) {
				$html .= $this->render_payment_instructions( $payment_order );
			}
		}
		$html .= $this->render_current_membership( $current, $user_id );
		$html .= $this->render_renewal( $renewal, $user_id );
		$html .= Click2EU_Upgrades::render_for( $current );
		$html .= $this->render_history( $history, $user_id, $page, $total_pages );
		$html .= '</section>';

		return $html;
	}

	private function eligible_payment_instruction_order( $user_id ) {
		$user_id = absint( $user_id );
		if ( ! $user_id || $user_id !== get_current_user_id() || ! Click2EU_Auth::is_candidate() || ! function_exists( 'is_wc_endpoint_url' ) || ! is_wc_endpoint_url( self::ENDPOINT ) ) {
			return false;
		}
		$effective = Click2EU_Category_Access::effective_membership( $user_id );
		if ( ! is_wp_error( $effective ) || Click2EU_Memberships::has_active_membership( $user_id ) ) {
			return false;
		}

		foreach ( Click2EU_Memberships::get_pending_initial_memberships( $user_id ) as $membership ) {
			if ( 'pending' !== sanitize_key( $membership->status ) || ! empty( $membership->renewal_of_membership_id ) ) {
				continue;
			}
			$order = $this->validated_initial_payment_order( $membership, $user_id );
			if ( $order ) {
				return $order;
			}
		}
		return false;
	}

	private function validated_initial_payment_order( $membership, $user_id ) {
		if ( ! $membership || (int) $membership->candidate_user_id !== (int) $user_id || ! empty( $membership->renewal_of_membership_id ) || ! function_exists( 'wc_get_order' ) ) {
			return false;
		}
		$order = wc_get_order( absint( $membership->order_id ) );
		if ( ! $order instanceof WC_Order || (int) $order->get_user_id() !== (int) $user_id || 'pending' !== $order->get_status() || 'bacs' !== $order->get_payment_method() || Click2EU_Orders::has_activation_conflict( $order ) ) {
			return false;
		}
		$item = $order->get_item( absint( $membership->order_item_id ) );
		return $item instanceof WC_Order_Item_Product
			&& (int) $item->get_product_id() === (int) $membership->product_id
			&& Click2EU_Config::is_membership_product( $membership->product_id ) ? $order : false;
	}

	private function render_payment_instructions( $order ) {
		if ( ! $order instanceof WC_Order || (int) $order->get_user_id() !== get_current_user_id() || 'pending' !== $order->get_status() || 'bacs' !== $order->get_payment_method() ) {
			return '';
		}
		$membership = Click2EU_Memberships::get_membership_for_order( $order->get_id() );
		if ( ! $membership || 'pending' !== sanitize_key( $membership->status ) || ! empty( $membership->renewal_of_membership_id ) || (int) $membership->candidate_user_id !== get_current_user_id() || ! $this->validated_initial_payment_order( $membership, get_current_user_id() ) || Click2EU_Memberships::has_active_membership( get_current_user_id() ) ) {
			return '';
		}

		$gateway       = $this->bacs_gateway();
		$accounts      = $this->bacs_accounts( $gateway, $order->get_id() );
		$bacs_settings = (array) get_option( 'woocommerce_bacs_settings', array() );
		$instructions = $gateway && isset( $gateway->instructions ) ? (string) $gateway->instructions : (string) ( $bacs_settings['instructions'] ?? '' );
		$whatsapp     = Click2EU_Settings::payment_support_whatsapp();
		$order_number = (string) $order->get_order_number();
		$proof_url    = $whatsapp ? $this->whatsapp_url( $whatsapp, "Hello Click2EU Support,\nI need to confirm my membership payment.\nOrder: #{$order_number}\nI would like to send my bank transfer receipt." ) : '';
		$support_url  = $whatsapp ? $this->whatsapp_url( $whatsapp, 'Hello Click2EU Support, I need help with my membership payment.' ) : '';

		$html  = '<section class="c2eu-payment-instructions" aria-labelledby="c2eu-payment-instructions-heading">';
		$html .= '<header class="c2eu-payment-instructions__heading"><p class="c2eu-payment-instructions__eyebrow">' . esc_html__( 'Bank transfer', 'click2eu-membership' ) . '</p><h3 id="c2eu-payment-instructions-heading">' . esc_html__( 'Payment Instructions', 'click2eu-membership' ) . '</h3></header>';
		$html .= '<p class="c2eu-payment-instructions__intro">' . esc_html__( 'Your membership payment is still pending. Please complete your bank transfer using the details below and send us your payment confirmation.', 'click2eu-membership' ) . '</p>';
		$html .= '<div class="c2eu-payment-instructions__order"><h4>' . esc_html__( 'Order Information', 'click2eu-membership' ) . '</h4><dl class="c2eu-payment-instructions__details">';
		$html .= $this->payment_detail_row( __( 'Order Number', 'click2eu-membership' ), '#' . $order_number );
		$html .= '<div><dt>' . esc_html__( 'Exact Amount Due', 'click2eu-membership' ) . '</dt><dd>' . wp_kses_post( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ) . '</dd></div>';
		$html .= $this->payment_detail_row( __( 'Order Currency', 'click2eu-membership' ), $order->get_currency() );
		$html .= '</dl></div>';
		$html .= '<div class="c2eu-payment-instructions__step"><span class="c2eu-payment-instructions__step-number" aria-hidden="true">1</span><div><h4>' . esc_html__( 'Complete Bank Transfer', 'click2eu-membership' ) . '</h4>';
		if ( $accounts ) {
			foreach ( $accounts as $index => $account ) {
				$html .= $this->render_bacs_account( $account, $index, count( $accounts ) );
			}
		} else {
			$html .= '<p class="c2eu-payment-instructions__unavailable">' . esc_html__( 'Bank transfer details are temporarily unavailable. Please view your order or contact support before making a payment.', 'click2eu-membership' ) . '</p>';
		}
		if ( '' !== trim( wp_strip_all_tags( $instructions ) ) ) {
			$html .= '<div class="c2eu-payment-instructions__gateway-instructions">' . wp_kses_post( wpautop( wptexturize( $instructions ) ) ) . '</div>';
		}
		$html .= '<p class="c2eu-payment-instructions__reference">' . esc_html__( 'Please include your order number as the payment reference when making the transfer.', 'click2eu-membership' ) . '</p></div></div>';
		$html .= '<div class="c2eu-payment-instructions__step"><span class="c2eu-payment-instructions__step-number" aria-hidden="true">2</span><div><h4>' . esc_html__( 'Send Payment Confirmation', 'click2eu-membership' ) . '</h4><p>' . esc_html__( 'After completing the bank transfer, please send a screenshot or receipt of your transaction through WhatsApp so our team can verify your payment.', 'click2eu-membership' ) . '</p>';
		if ( $proof_url ) {
			$html .= '<a class="c2eu-payment-instructions__whatsapp" href="' . esc_url( $proof_url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Send Payment Proof via WhatsApp', 'click2eu-membership' ) . '</a>';
		}
		$html .= '</div></div><div class="c2eu-payment-instructions__support"><h4>' . esc_html__( 'Payment Support', 'click2eu-membership' ) . '</h4><p>' . esc_html__( 'Need help with your payment? Contact our support team on WhatsApp.', 'click2eu-membership' ) . '</p><div class="c2eu-payment-instructions__actions">';
		if ( $support_url ) {
			$html .= '<a class="c2eu-payment-instructions__support-link" href="' . esc_url( $support_url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Contact Payment Support', 'click2eu-membership' ) . '</a>';
		} else {
			$html .= '<span class="c2eu-payment-instructions__support-fallback">' . esc_html__( 'WhatsApp payment support is not currently configured.', 'click2eu-membership' ) . '</span>';
		}
		$html .= '<a class="c2eu-payment-instructions__order-link" href="' . esc_url( $order->get_view_order_url() ) . '">' . esc_html__( 'View Order', 'click2eu-membership' ) . '</a></div></div>';
		$html .= '<p class="c2eu-payment-instructions__final">' . esc_html__( 'Your membership will be activated only after our team verifies your payment.', 'click2eu-membership' ) . '</p></section>';
		return $html;
	}

	private function bacs_gateway() {
		if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
			return null;
		}
		$gateways = WC()->payment_gateways()->payment_gateways();
		return isset( $gateways['bacs'] ) && $gateways['bacs'] instanceof WC_Gateway_BACS ? $gateways['bacs'] : null;
	}

	private function bacs_accounts( $gateway, $order_id ) {
		$accounts = $gateway && isset( $gateway->account_details ) ? (array) $gateway->account_details : (array) get_option( 'woocommerce_bacs_accounts', array() );
		$accounts = apply_filters( 'woocommerce_bacs_accounts', $accounts, absint( $order_id ) );
		return array_values( array_filter( (array) $accounts, static function ( $account ) {
			$account = (array) $account;
			foreach ( array( 'bank_name', 'account_name', 'account_number', 'sort_code', 'iban', 'bic' ) as $key ) {
				if ( '' !== trim( (string) ( $account[ $key ] ?? '' ) ) ) {
					return true;
				}
			}
			return false;
		} ) );
	}

	private function render_bacs_account( $account, $index, $total ) {
		$account = (array) $account;
		$title   = $total > 1 ? sprintf( __( 'Bank Account %d', 'click2eu-membership' ), $index + 1 ) : __( 'Bank Account', 'click2eu-membership' );
		$fields  = array(
			'bank_name'     => __( 'Bank Name', 'click2eu-membership' ),
			'account_name'  => __( 'Account Holder Name', 'click2eu-membership' ),
			'account_number' => __( 'Account Number', 'click2eu-membership' ),
			'iban'          => __( 'IBAN', 'click2eu-membership' ),
			'bic'           => __( 'BIC / SWIFT', 'click2eu-membership' ),
			'sort_code'     => __( 'Sort Code', 'click2eu-membership' ),
		);
		$html = '<section class="c2eu-payment-instructions__account"><h5>' . esc_html( $title ) . '</h5><dl class="c2eu-payment-instructions__bank-details">';
		foreach ( $fields as $key => $label ) {
			$value = trim( (string) ( $account[ $key ] ?? '' ) );
			if ( '' === $value ) {
				continue;
			}
			$html .= '<div><dt>' . esc_html( $label ) . '</dt><dd><span>' . esc_html( wp_unslash( $value ) ) . '</span>';
			if ( in_array( $key, array( 'account_number', 'iban' ), true ) ) {
				$html .= '<button type="button" class="c2eu-payment-instructions__copy" data-copy-value="' . esc_attr( wp_unslash( $value ) ) . '" data-copy-label="' . esc_attr( $label ) . '" aria-label="' . esc_attr( sprintf( __( 'Copy %s', 'click2eu-membership' ), $label ) ) . '" aria-live="polite">' . esc_html__( 'Copy', 'click2eu-membership' ) . '</button>';
			}
			$html .= '</dd></div>';
		}
		return $html . '</dl></section>';
	}

	private function payment_detail_row( $label, $value ) {
		return '<div><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $value ) . '</dd></div>';
	}

	private function whatsapp_url( $number, $message ) {
		$number = Click2EU_Settings::normalize_whatsapp_number( $number );
		return $number ? 'https://wa.me/' . $number . '?text=' . rawurlencode( $message ) : '';
	}

	private function render_current_membership( $membership, $user_id ) {
		$html  = '<div class="c2eu-dashboard__section">';
		$html .= '<h3>' . esc_html__( 'Current Membership', 'click2eu-membership' ) . '</h3>';

		if ( ! $membership || (int) $membership->candidate_user_id !== (int) $user_id ) {
			$html .= '<div class="c2eu-dashboard__empty"><p>' . esc_html__( 'No membership found.', 'click2eu-membership' ) . '</p>';
			$html .= '<a class="c2eu-dashboard__button" href="' . esc_url( Click2EU_Config::join_url() ) . '">' . esc_html__( 'Join Us', 'click2eu-membership' ) . '</a></div></div>';
			return $html;
		}

		$order       = $this->owned_order( $membership, $user_id );
		$status      = sanitize_key( $membership->status );
		$conflict    = $order && 'pending' === $status && Click2EU_Orders::has_activation_conflict( $order );
		$status_copy = $this->status_message( $status, $conflict );

		$html .= '<article class="c2eu-dashboard__card">';
		$html .= '<div class="c2eu-dashboard__card-heading"><div><p class="c2eu-dashboard__message">' . esc_html( $status_copy ) . '</p>';
		$html .= '<h4>' . esc_html( $this->package_name( $membership ) ) . '</h4></div>';
		$html .= $this->status_badge( $status, $conflict ) . '</div>';
		$html .= '<dl class="c2eu-dashboard__details">';
		$html .= $this->detail_row( __( 'Job Categories', 'click2eu-membership' ), implode( ', ', Click2EU_Join_Selections::membership_category_labels( $membership ) ) );
		$html .= $this->detail_row( __( 'Order', 'click2eu-membership' ), $order ? '#' . $order->get_order_number() : __( 'Order unavailable', 'click2eu-membership' ) );
		$html .= $this->detail_row( __( 'Payment / Order Status', 'click2eu-membership' ), $order ? wc_get_order_status_name( $order->get_status() ) : __( 'Unavailable', 'click2eu-membership' ) );
		$html .= $this->detail_row( __( 'Activation Date', 'click2eu-membership' ), $this->activation_date( $membership ) );
		$html .= $this->detail_row( __( 'Expiration Date', 'click2eu-membership' ), $this->expiration_date( $membership ) );
		if ( 'active' === $status ) {
			$html .= $this->detail_row( __( 'Remaining', 'click2eu-membership' ), $this->remaining_days( $membership ) );
		}
		$html .= '</dl><div class="c2eu-dashboard__actions">';

		if ( $order ) {
			$html .= '<a class="c2eu-dashboard__button" href="' . esc_url( $order->get_view_order_url() ) . '">' . esc_html__( 'View Order', 'click2eu-membership' ) . '</a>';
		}
		if ( 'active' === $status && ! empty( $membership->expires_at ) && ! Click2EU_Memberships::has_pending_membership( $user_id ) && ! Click2EU_Memberships::has_scheduled_membership( $user_id ) ) {
			$renew_url = add_query_arg( 'renew_membership', absint( $membership->membership_id ), Click2EU_Config::join_url() ) . '#plans';
			$html .= '<a class="c2eu-dashboard__button" href="' . esc_url( $renew_url ) . '">' . esc_html__( 'Renew Membership', 'click2eu-membership' ) . '</a>';
		}
		if ( 'pending' === $status && ! $conflict ) {
			$html .= '<a class="c2eu-dashboard__link" href="' . esc_url( Click2EU_Auth::my_orders_url() ) . '">' . esc_html__( 'View My Orders', 'click2eu-membership' ) . '</a>';
		} elseif ( $conflict ) {
			$html .= '<span class="c2eu-dashboard__support">' . esc_html__( 'Payment is complete. Please contact customer support while an administrator reviews activation.', 'click2eu-membership' ) . '</span>';
		} elseif ( 'expired' === $status ) {
			$html .= '<a class="c2eu-dashboard__button" href="' . esc_url( Click2EU_Config::join_url() ) . '">' . esc_html__( 'Renew Membership', 'click2eu-membership' ) . '</a>';
		} elseif ( 'suspended' === $status && ! $order ) {
			$html .= '<span class="c2eu-dashboard__support">' . esc_html__( 'Please contact customer support for assistance.', 'click2eu-membership' ) . '</span>';
		}

		$html .= '</div></article></div>';
		return $html;
	}

	private function render_renewal( $renewal, $user_id ) {
		if ( ! $renewal || (int) $renewal->candidate_user_id !== (int) $user_id || ! in_array( $renewal->status, array( 'pending', 'scheduled' ), true ) ) {
			return '';
		}
		$order = $this->owned_order( $renewal, $user_id );
		$is_upgrade = 'upgrade' === $renewal->renewal_type;
		$needs_review = $is_upgrade && $order && ( $order->get_meta( Click2EU_Upgrades::REVIEW_META, true ) || Click2EU_Orders::has_activation_conflict( $order ) );
		$html  = '<div class="c2eu-dashboard__section c2eu-dashboard__renewal"><h3>' . esc_html( $is_upgrade ? __( 'Pending Upgrade', 'click2eu-membership' ) : __( 'Renewal', 'click2eu-membership' ) ) . '</h3><article class="c2eu-dashboard__card">';
		$message = $needs_review ? __( 'This upgrade requires administrator review. No upgrade access has been granted.', 'click2eu-membership' ) : ( $is_upgrade ? __( 'Upgrade payment is awaiting administrator verification. Your current membership remains active.', 'click2eu-membership' ) : ( 'scheduled' === $renewal->status ? __( 'Payment approved. Your renewal is scheduled.', 'click2eu-membership' ) : __( 'Renewal payment is awaiting verification.', 'click2eu-membership' ) ) );
		$html .= '<div class="c2eu-dashboard__card-heading"><div><p class="c2eu-dashboard__message">' . esc_html( $message ) . '</p>';
		$html .= '<h4>' . esc_html( $this->package_name( $renewal ) ) . '</h4></div>' . $this->status_badge( $renewal->status ) . '</div><dl class="c2eu-dashboard__details">';
		$html .= $this->detail_row( __( 'Job Categories', 'click2eu-membership' ), implode( ', ', Click2EU_Join_Selections::membership_category_labels( $renewal ) ) );
		$html .= $this->detail_row( __( 'Renewal Start Date', 'click2eu-membership' ), $this->start_date( $renewal ) );
		$html .= $this->detail_row( __( 'Expiration Date', 'click2eu-membership' ), $this->expiration_date( $renewal ) );
		$html .= $this->detail_row( __( 'Order', 'click2eu-membership' ), $order ? '#' . $order->get_order_number() : __( 'Order unavailable', 'click2eu-membership' ) );
		if ( $is_upgrade && $order ) {
			$source = Click2EU_Memberships::get_membership( $renewal->renewal_of_membership_id );
			$html .= $this->detail_row( __( 'Upgrade', 'click2eu-membership' ), ucfirst( $source ? $source->package_key : '' ) . ' → ' . ucfirst( $renewal->package_key ) );
			$html .= $this->detail_row( __( 'Unused-time Credit', 'click2eu-membership' ), wp_strip_all_tags( wc_price( $order->get_meta( '_click2eu_upgrade_credit_amount', true ), array( 'currency' => $order->get_currency() ) ) ) );
			$html .= $this->detail_row( __( 'Amount Due', 'click2eu-membership' ), wp_strip_all_tags( wc_price( $order->get_meta( '_click2eu_upgrade_final_charge', true ), array( 'currency' => $order->get_currency() ) ) ) );
		}
		$html .= '</dl>';
		if ( $order ) {
			$html .= '<div class="c2eu-dashboard__actions"><a class="c2eu-dashboard__link" href="' . esc_url( $order->get_view_order_url() ) . '">' . esc_html( $is_upgrade ? __( 'View Upgrade Order', 'click2eu-membership' ) : __( 'View Renewal Order', 'click2eu-membership' ) ) . '</a></div>';
		}
		return $html . '</article></div>';
	}

	private function render_history( $memberships, $user_id, $page, $total_pages ) {
		$html  = '<div class="c2eu-dashboard__section c2eu-dashboard__history">';
		$html .= '<h3>' . esc_html__( 'Membership History', 'click2eu-membership' ) . '</h3>';

		if ( empty( $memberships ) ) {
			return $html . '<div class="c2eu-dashboard__empty"><p>' . esc_html__( 'No membership history found.', 'click2eu-membership' ) . '</p></div></div>';
		}

		$html .= '<div class="c2eu-dashboard__table-wrap"><table><thead><tr>';
		$html .= '<th scope="col">' . esc_html__( 'Package', 'click2eu-membership' ) . '</th>';
		$html .= '<th scope="col">' . esc_html__( 'Job Category', 'click2eu-membership' ) . '</th>';
		$html .= '<th scope="col">' . esc_html__( 'Order', 'click2eu-membership' ) . '</th>';
		$html .= '<th scope="col">' . esc_html__( 'Status', 'click2eu-membership' ) . '</th>';
		$html .= '<th scope="col">' . esc_html__( 'Activated', 'click2eu-membership' ) . '</th>';
		$html .= '<th scope="col">' . esc_html__( 'Starts', 'click2eu-membership' ) . '</th>';
		$html .= '<th scope="col">' . esc_html__( 'Expires', 'click2eu-membership' ) . '</th>';
		$html .= '<th scope="col"><span class="screen-reader-text">' . esc_html__( 'Action', 'click2eu-membership' ) . '</span></th></tr></thead><tbody>';

		foreach ( $memberships as $membership ) {
			if ( (int) $membership->candidate_user_id !== (int) $user_id ) {
				continue;
			}
			$order = $this->owned_order( $membership, $user_id );
			$conflict = $order && 'pending' === sanitize_key( $membership->status ) && Click2EU_Orders::has_activation_conflict( $order );
			$html .= '<tr><td data-label="' . esc_attr__( 'Package', 'click2eu-membership' ) . '">' . esc_html( $this->package_name( $membership ) ) . '</td>';
			$html .= '<td data-label="' . esc_attr__( 'Job Categories', 'click2eu-membership' ) . '">' . esc_html( implode( ', ', Click2EU_Join_Selections::membership_category_labels( $membership ) ) ) . '</td>';
			$html .= '<td data-label="' . esc_attr__( 'Order', 'click2eu-membership' ) . '">' . esc_html( $order ? '#' . $order->get_order_number() : __( 'Unavailable', 'click2eu-membership' ) ) . '</td>';
			$html .= '<td data-label="' . esc_attr__( 'Status', 'click2eu-membership' ) . '">' . $this->status_badge( sanitize_key( $membership->status ), $conflict ) . '</td>';
			$html .= '<td data-label="' . esc_attr__( 'Activated', 'click2eu-membership' ) . '">' . esc_html( $this->activation_date( $membership ) ) . '</td>';
			$html .= '<td data-label="' . esc_attr__( 'Starts', 'click2eu-membership' ) . '">' . esc_html( $this->start_date( $membership ) ) . '</td>';
			$html .= '<td data-label="' . esc_attr__( 'Expires', 'click2eu-membership' ) . '">' . esc_html( $this->expiration_date( $membership ) ) . '</td>';
			$html .= '<td data-label="' . esc_attr__( 'Action', 'click2eu-membership' ) . '">';
			if ( $order ) {
				$html .= '<a class="c2eu-dashboard__table-link" href="' . esc_url( $order->get_view_order_url() ) . '">' . esc_html__( 'View Order', 'click2eu-membership' ) . '</a>';
			} else {
				$html .= '<span aria-label="' . esc_attr__( 'Order unavailable', 'click2eu-membership' ) . '">—</span>';
			}
			$html .= '</td></tr>';
		}

		$html .= '</tbody></table></div>';
		if ( $total_pages > 1 ) {
			$html .= $this->pagination( $page, $total_pages );
		}
		return $html . '</div>';
	}

	private function pagination( $page, $total_pages ) {
		$base = function_exists( 'wc_get_account_endpoint_url' ) && is_account_page()
			? wc_get_account_endpoint_url( self::ENDPOINT )
			: remove_query_arg( 'c2eu_membership_page' );
		$html = '<nav class="c2eu-dashboard__pagination" aria-label="' . esc_attr__( 'Membership history pages', 'click2eu-membership' ) . '">';

		if ( $page > 1 ) {
			$html .= '<a href="' . esc_url( add_query_arg( 'c2eu_membership_page', $page - 1, $base ) ) . '">' . esc_html__( 'Previous', 'click2eu-membership' ) . '</a>';
		}
		$html .= '<span>' . esc_html( sprintf( __( 'Page %1$d of %2$d', 'click2eu-membership' ), $page, $total_pages ) ) . '</span>';
		if ( $page < $total_pages ) {
			$html .= '<a href="' . esc_url( add_query_arg( 'c2eu_membership_page', $page + 1, $base ) ) . '">' . esc_html__( 'Next', 'click2eu-membership' ) . '</a>';
		}

		return $html . '</nav>';
	}

	private function owned_order( $membership, $user_id ) {
		if ( ! function_exists( 'wc_get_order' ) || (int) $membership->candidate_user_id !== (int) $user_id ) {
			return false;
		}
		$order = wc_get_order( absint( $membership->order_id ) );
		return $order && (int) $order->get_user_id() === (int) $user_id ? $order : false;
	}

	private function package_name( $membership ) {
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( absint( $membership->product_id ) ) : false;
		return $product ? $product->get_name() : ucfirst( sanitize_key( $membership->package_key ) );
	}

	private function activation_date( $membership ) {
		if ( empty( $membership->activated_at ) || '0000-00-00 00:00:00' === $membership->activated_at ) {
			return __( 'Not available', 'click2eu-membership' );
		}
		return get_date_from_gmt( $membership->activated_at, get_option( 'date_format' ) );
	}

	private function expiration_date( $membership ) {
		if ( empty( $membership->expires_at ) || '0000-00-00 00:00:00' === $membership->expires_at ) {
			return 'active' === $membership->status ? __( 'Expiration not configured', 'click2eu-membership' ) : __( 'Not started', 'click2eu-membership' );
		}
		return get_date_from_gmt( $membership->expires_at, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) );
	}

	private function start_date( $membership ) {
		if ( empty( $membership->starts_at ) ) {
			return __( 'Not scheduled', 'click2eu-membership' );
		}
		return get_date_from_gmt( $membership->starts_at, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) );
	}

	private function remaining_days( $membership ) {
		$days = Click2EU_Expiration::remaining_days( $membership );
		if ( null === $days ) {
			return __( 'Expiration not configured', 'click2eu-membership' );
		}
		return sprintf( _n( '%d day', '%d days', $days, 'click2eu-membership' ), $days );
	}

	private function status_message( $status, $conflict = false ) {
		if ( $conflict ) {
			return __( 'Payment is complete. Membership activation requires administrator review.', 'click2eu-membership' );
		}
		$messages = array(
			'pending'   => __( 'Awaiting payment verification.', 'click2eu-membership' ),
			'active'    => __( 'Your membership is active.', 'click2eu-membership' ),
			'suspended' => __( 'Your membership is suspended.', 'click2eu-membership' ),
			'cancelled' => __( 'This membership was cancelled.', 'click2eu-membership' ),
			'expired'   => __( 'This membership is no longer active.', 'click2eu-membership' ),
			'scheduled' => __( 'This renewal is scheduled.', 'click2eu-membership' ),
			'upgraded'  => __( 'This membership was replaced by an approved upgrade.', 'click2eu-membership' ),
		);
		return isset( $messages[ $status ] ) ? $messages[ $status ] : __( 'Membership status is unavailable.', 'click2eu-membership' );
	}

	private function status_badge( $status, $conflict = false ) {
		if ( $conflict ) {
			return '<span class="c2eu-dashboard__badge c2eu-dashboard__badge--review">' . esc_html__( 'Review required', 'click2eu-membership' ) . '</span>';
		}
		$labels = array(
			'pending'   => __( 'Pending', 'click2eu-membership' ),
			'active'    => __( 'Active', 'click2eu-membership' ),
			'suspended' => __( 'Suspended', 'click2eu-membership' ),
			'cancelled' => __( 'Cancelled', 'click2eu-membership' ),
			'expired'   => __( 'Expired', 'click2eu-membership' ),
			'scheduled' => __( 'Scheduled', 'click2eu-membership' ),
			'upgraded'  => __( 'Upgraded', 'click2eu-membership' ),
		);
		$label = isset( $labels[ $status ] ) ? $labels[ $status ] : __( 'Unknown', 'click2eu-membership' );
		return '<span class="c2eu-dashboard__badge c2eu-dashboard__badge--' . esc_attr( $status ) . '">' . esc_html( $label ) . '</span>';
	}

	private function detail_row( $label, $value ) {
		return '<div><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $value ) . '</dd></div>';
	}
}
