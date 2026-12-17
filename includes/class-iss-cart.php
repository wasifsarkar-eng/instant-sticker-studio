<?php
/**
 * Cart and order item handling.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ISS_Cart {
	public static function init() {
		add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'display_item_data' ), 10, 2 );
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'override_cart_item_price' ) );
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'add_order_item_meta' ), 10, 4 );
	}

	public static function display_item_data( $item_data, $cart_item ) {
		if ( empty( $cart_item['iss_config'] ) || ! is_array( $cart_item['iss_config'] ) ) {
			return $item_data;
		}

		$config = $cart_item['iss_config'];

		if ( ! empty( $config['product_label'] ) ) {
			$item_data[] = array(
				'key'   => __( 'Studio Product', 'instant-sticker-studio' ),
				'value' => esc_html( $config['product_label'] ),
			);
		}

		if ( ! empty( $config['shape'] ) ) {
			$item_data[] = array(
				'key'   => __( 'Shape', 'instant-sticker-studio' ),
				'value' => esc_html( $config['shape'] ),
			);
		}

		if ( ! empty( $config['size'] ) ) {
			$item_data[] = array(
				'key'   => __( 'Size', 'instant-sticker-studio' ),
				'value' => esc_html( $config['size'] ),
			);
		}

		if ( ! empty( $config['custom_size'] ) && is_array( $config['custom_size'] ) ) {
			$item_data[] = array(
				'key'   => __( 'Custom Size', 'instant-sticker-studio' ),
				'value' => esc_html( $config['custom_size']['width'] . $config['custom_size']['unit'] . ' x ' . $config['custom_size']['height'] . $config['custom_size']['unit'] ),
			);
		}

		$item_data[] = array(
			'key'   => __( 'Quantity', 'instant-sticker-studio' ),
			'value' => esc_html( number_format_i18n( (int) ( $config['sticker_qty'] ?? 0 ) ) ),
		);
		$item_data[] = array(
			'key'   => __( 'Estimated total', 'instant-sticker-studio' ),
			'value' => wp_kses_post( wc_price( (float) ( $config['price'] ?? 0 ) ) ),
		);

		if ( ! empty( $config['artwork_url'] ) ) {
			$item_data[] = array(
				'key'   => __( 'Artwork', 'instant-sticker-studio' ),
				'value' => sprintf(
					'<a href="%1$s" target="_blank" rel="noopener">%2$s</a>',
					esc_url( $config['artwork_url'] ),
					esc_html( $config['artwork_name'] ?? basename( $config['artwork_url'] ) )
				),
			);
		}

		return $item_data;
	}

	public static function override_cart_item_price( $cart ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}

		if ( ! $cart instanceof WC_Cart ) {
			return;
		}

		foreach ( $cart->get_cart() as $cart_item ) {
			if ( empty( $cart_item['iss_config']['product_key'] ) || empty( $cart_item['iss_config']['size'] ) || empty( $cart_item['iss_config']['sticker_qty'] ) ) {
				continue;
			}

			$price = ISS_Settings::get_price(
				$cart_item['iss_config']['product_key'],
				$cart_item['iss_config']['shape'] ?? '',
				$cart_item['iss_config']['size'],
				$cart_item['iss_config']['sticker_qty']
			);

			if ( null === $price ) {
				$price = isset( $cart_item['iss_config']['price'] ) ? (float) $cart_item['iss_config']['price'] : null;
			}

			if ( null !== $price ) {
				$cart_item['data']->set_price( $price );
			}
		}
	}

	public static function add_order_item_meta( $item, $cart_item_key, $values, $order ) {
		if ( empty( $values['iss_config'] ) || ! is_array( $values['iss_config'] ) ) {
			return;
		}

		$config = $values['iss_config'];

		if ( ! empty( $config['product_label'] ) ) {
			$item->add_meta_data( __( 'Studio Product', 'instant-sticker-studio' ), sanitize_text_field( $config['product_label'] ), true );
		}

		if ( ! empty( $config['shape'] ) ) {
			$item->add_meta_data( __( 'Shape', 'instant-sticker-studio' ), sanitize_text_field( $config['shape'] ), true );
		}

		if ( ! empty( $config['size'] ) ) {
			$item->add_meta_data( __( 'Size', 'instant-sticker-studio' ), sanitize_text_field( $config['size'] ), true );
		}

		if ( ! empty( $config['custom_size'] ) && is_array( $config['custom_size'] ) ) {
			$item->add_meta_data( __( 'Custom Size', 'instant-sticker-studio' ), sanitize_text_field( $config['custom_size']['width'] . $config['custom_size']['unit'] . ' x ' . $config['custom_size']['height'] . $config['custom_size']['unit'] ), true );
		}

		$item->add_meta_data( __( 'Quantity', 'instant-sticker-studio' ), absint( $config['sticker_qty'] ?? 0 ), true );
		$item->add_meta_data( __( 'Studio Price', 'instant-sticker-studio' ), wp_strip_all_tags( wc_price( (float) ( $config['price'] ?? 0 ) ) ), true );

		if ( ! empty( $config['artwork_url'] ) ) {
			$item->add_meta_data( __( 'Artwork URL', 'instant-sticker-studio' ), esc_url_raw( $config['artwork_url'] ), true );
		}

		if ( ! empty( $config['artwork_name'] ) ) {
			$item->add_meta_data( __( 'Artwork File', 'instant-sticker-studio' ), sanitize_file_name( $config['artwork_name'] ), true );
		}
	}
}
