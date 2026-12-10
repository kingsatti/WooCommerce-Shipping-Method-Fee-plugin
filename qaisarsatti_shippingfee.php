<?php
/**
 * Plugin Name: Qaisar Satti Shipping Method Fee
 * Plugin URI: https://store.qaisarsatti.com/download/free-woocommerce-shipping-method-fee-plugin/
 * Description: Adds a shipping method with a fixed fee that you can add to any WooCommerce shipping zone.
 * Version: 1.0.1
 * Requires Plugins: woocommerce
 * Text Domain: qaisarsatti-shippingfee
 * Author: Qaisar Satti
 * Author URI: https://store.qaisarsatti.com
 * License: GPLv2 or later
 */

defined( 'ABSPATH' ) || exit;

// Works with WooCommerce High-Performance Order Storage.
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

add_action( 'admin_notices', 'qaisarsatti_shippingfee_admin_notice' );
function qaisarsatti_shippingfee_admin_notice() {
	if ( ! class_exists( 'WooCommerce' ) && current_user_can( 'activate_plugins' ) ) {
		echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'Shipping Method Fee is inactive.', 'qaisarsatti-shippingfee' ) . '</strong> ' . esc_html__( 'Please install and activate WooCommerce.', 'qaisarsatti-shippingfee' ) . '</p></div>';
	}
}

add_action( 'woocommerce_shipping_init', 'qaisarsatti_shippingfee_init' );
function qaisarsatti_shippingfee_init() {

	class Qaisarsatti_Shipping_Fee_Method extends WC_Shipping_Method {

		public $fee;

		public function __construct( $instance_id = 0 ) {
			$this->id                 = 'qaisarsatti_shipping_fee';
			$this->instance_id        = absint( $instance_id );
			$this->method_title       = __( 'Shipping with Fee', 'qaisarsatti-shippingfee' );
			$this->method_description = __( 'A shipping method that charges a fixed fee.', 'qaisarsatti-shippingfee' );
			$this->supports           = array( 'shipping-zones', 'instance-settings', 'instance-settings-modal' );

			$this->instance_form_fields = array(
				'title'      => array(
					'title'   => __( 'Title', 'qaisarsatti-shippingfee' ),
					'type'    => 'text',
					'default' => __( 'Shipping', 'qaisarsatti-shippingfee' ),
				),
				'fee'        => array(
					'title'       => __( 'Fee', 'qaisarsatti-shippingfee' ),
					'type'        => 'price',
					'description' => __( 'The fixed shipping fee for each order. Use 0 for free shipping.', 'qaisarsatti-shippingfee' ),
					'default'     => '0',
					'desc_tip'    => true,
				),
				'tax_status' => array(
					'title'   => __( 'Tax status', 'qaisarsatti-shippingfee' ),
					'type'    => 'select',
					'class'   => 'wc-enhanced-select',
					'default' => 'taxable',
					'options' => array(
						'taxable' => __( 'Taxable', 'qaisarsatti-shippingfee' ),
						'none'    => _x( 'None', 'Tax status', 'qaisarsatti-shippingfee' ),
					),
				),
			);

			$this->init_settings();
			$this->title      = $this->get_option( 'title' );
			$this->fee        = $this->get_option( 'fee' );
			$this->tax_status = $this->get_option( 'tax_status' );

			add_action( 'woocommerce_update_options_shipping_' . $this->id, array( $this, 'process_admin_options' ) );
		}

		public function calculate_shipping( $package = array() ) {
			$this->add_rate(
				array(
					'label'   => $this->title,
					'cost'    => max( 0, (float) wc_format_decimal( $this->fee ) ),
					'package' => $package,
				)
			);
		}
	}
}

add_filter( 'woocommerce_shipping_methods', 'qaisarsatti_shippingfee_register' );
function qaisarsatti_shippingfee_register( $methods ) {
	$methods['qaisarsatti_shipping_fee'] = 'Qaisarsatti_Shipping_Fee_Method';
	return $methods;
}
