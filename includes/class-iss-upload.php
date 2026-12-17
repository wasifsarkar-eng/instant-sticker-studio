<?php
/**
 * Upload handling.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ISS_Upload {
	public static function init() {
		add_action( 'wp_ajax_iss_add_to_cart', array( __CLASS__, 'ajax_add_to_cart' ) );
		add_action( 'wp_ajax_nopriv_iss_add_to_cart', array( __CLASS__, 'ajax_add_to_cart' ) );
	}

	public static function ajax_add_to_cart() {
		check_ajax_referer( 'iss_add_to_cart', 'nonce' );

		if ( ! class_exists( 'WooCommerce' ) || ! WC()->cart ) {
			wp_send_json_error( array( 'message' => __( 'WooCommerce cart is not available.', 'instant-sticker-studio' ) ), 400 );
		}

		$product_id  = absint( $_POST['product_id'] ?? 0 );
		$product_key = sanitize_key( wp_unslash( $_POST['product_key'] ?? '' ) );
		$product     = ISS_Settings::resolve_product(
			array(
				'product_id'  => $product_id,
				'product_key' => $product_key,
			)
		);

		if ( ! $product || ! $product_id || 'product' !== get_post_type( $product_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid WooCommerce product.', 'instant-sticker-studio' ) ), 400 );
		}

		$wc_product = wc_get_product( $product_id );
		if ( ! $wc_product || ! $wc_product->is_purchasable() ) {
			wp_send_json_error( array( 'message' => __( 'This product cannot be purchased right now.', 'instant-sticker-studio' ) ), 400 );
		}

		$shape    = ISS_Settings::find_matching_shape( wp_unslash( $_POST['sticker_shape'] ?? '' ), $product );
		$size     = ISS_Settings::find_matching_size( wp_unslash( $_POST['sticker_size'] ?? '' ), $product, $shape );
		$quantity = ISS_Settings::find_matching_quantity( $_POST['sticker_quantity'] ?? 0, $product );
		$price    = ISS_Settings::get_price( $product['key'], $shape, $size, $quantity );

		if ( ! $quantity || ! $size || null === $price ) {
			wp_send_json_error( array( 'message' => __( 'Please choose a valid size and quantity.', 'instant-sticker-studio' ) ), 400 );
		}

		$custom_width  = isset( $_POST['custom_width'] ) ? (float) sanitize_text_field( wp_unslash( $_POST['custom_width'] ) ) : 0;
		$custom_height = isset( $_POST['custom_height'] ) ? (float) sanitize_text_field( wp_unslash( $_POST['custom_height'] ) ) : 0;
		$custom_size   = array();

		if ( ! empty( $product['allows_custom_size'] ) && ! empty( $product['custom_size_label'] ) && $size === $product['custom_size_label'] ) {
			if ( $custom_width <= 0 || $custom_height <= 0 ) {
				wp_send_json_error( array( 'message' => __( 'Enter valid custom banner dimensions.', 'instant-sticker-studio' ) ), 400 );
			}

			$custom_size = array(
				'width'  => $custom_width,
				'height' => $custom_height,
				'unit'   => 'ft',
			);
		}

		if ( empty( $_FILES['artwork'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Please upload your artwork before adding to cart.', 'instant-sticker-studio' ) ), 400 );
		}

		$upload = self::handle_artwork_upload( $_FILES['artwork'] );
		if ( is_wp_error( $upload ) ) {
			wp_send_json_error( array( 'message' => $upload->get_error_message() ), 400 );
		}

		$preview = array(
			'offset_x' => isset( $_POST['preview_offset_x'] ) ? (int) sanitize_text_field( wp_unslash( $_POST['preview_offset_x'] ) ) : 0,
			'offset_y' => isset( $_POST['preview_offset_y'] ) ? (int) sanitize_text_field( wp_unslash( $_POST['preview_offset_y'] ) ) : 0,
			'zoom'     => isset( $_POST['preview_zoom'] ) ? max( 1, min( 3, (float) sanitize_text_field( wp_unslash( $_POST['preview_zoom'] ) ) ) ) : 1,
		);

		$crop = array(
			'x' => isset( $_POST['crop_x'] ) ? (float) sanitize_text_field( wp_unslash( $_POST['crop_x'] ) ) : 0,
			'y' => isset( $_POST['crop_y'] ) ? (float) sanitize_text_field( wp_unslash( $_POST['crop_y'] ) ) : 0,
			'w' => isset( $_POST['crop_w'] ) ? (float) sanitize_text_field( wp_unslash( $_POST['crop_w'] ) ) : 1,
			'h' => isset( $_POST['crop_h'] ) ? (float) sanitize_text_field( wp_unslash( $_POST['crop_h'] ) ) : 1,
		);

		self::maybe_crop_artwork( $upload['file'], $upload['type'], $crop );

		$cart_item_data = array(
			'iss_config' => array(
				'product_key'    => $product['key'],
				'product_label'  => $product['label'],
				'shape'          => $shape,
				'size'           => $size,
				'sticker_qty'    => $quantity,
				'price'          => $price,
				'custom_size'    => $custom_size,
				'artwork_url'    => esc_url_raw( $upload['url'] ),
				'artwork_path'   => sanitize_text_field( $upload['file'] ),
				'artwork_name'   => sanitize_file_name( $upload['name'] ),
				'artwork_type'   => sanitize_text_field( $upload['type'] ),
				'preview'        => $preview,
				'uploaded_at'    => time(),
			),
			'unique_key' => md5( wp_json_encode( array( $product['key'], $shape, $size, $quantity, $upload['url'], microtime( true ) ) ) ),
		);

		$cart_key = WC()->cart->add_to_cart( $product_id, 1, 0, array(), $cart_item_data );

		if ( ! $cart_key ) {
			wp_send_json_error( array( 'message' => __( 'The item could not be added to your cart.', 'instant-sticker-studio' ) ), 400 );
		}

		wp_send_json_success(
			array(
				'message'      => __( 'Item added to cart.', 'instant-sticker-studio' ),
				'cart_url'     => wc_get_cart_url(),
				'checkout_url' => wc_get_checkout_url(),
				'redirect_url' => self::get_redirect_url(),
			)
		);
	}

	public static function handle_artwork_upload( $file ) {
		$settings = ISS_Settings::get_settings();

		if ( empty( $file['name'] ) || empty( $file['tmp_name'] ) ) {
			return new WP_Error( 'iss_missing_file', __( 'The uploaded file is missing.', 'instant-sticker-studio' ) );
		}

		if ( ! empty( $file['error'] ) ) {
			return new WP_Error( 'iss_upload_error', __( 'There was an upload error. Please try again.', 'instant-sticker-studio' ) );
		}

		$max_bytes = (int) $settings['max_upload_size_mb'] * 1024 * 1024;
		if ( ! empty( $file['size'] ) && (int) $file['size'] > $max_bytes ) {
			return new WP_Error( 'iss_file_too_large', sprintf( __( 'Please upload a file smaller than %dMB.', 'instant-sticker-studio' ), (int) $settings['max_upload_size_mb'] ) );
		}

		$extension = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
		if ( ! in_array( $extension, $settings['allowed_types'], true ) ) {
			return new WP_Error( 'iss_invalid_extension', __( 'That file type is not allowed.', 'instant-sticker-studio' ) );
		}

		$allowed_mimes = self::build_allowed_mimes( $settings['allowed_types'] );
		$file_check    = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], $allowed_mimes );

		if ( empty( $file_check['ext'] ) || empty( $file_check['type'] ) ) {
			return new WP_Error( 'iss_invalid_file', __( 'The uploaded file failed validation.', 'instant-sticker-studio' ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';

		$upload = wp_handle_upload(
			$file,
			array(
				'test_form' => false,
				'mimes'     => $allowed_mimes,
			)
		);

		if ( isset( $upload['error'] ) ) {
			return new WP_Error( 'iss_upload_failed', sanitize_text_field( $upload['error'] ) );
		}

		return array(
			'url'  => $upload['url'],
			'file' => $upload['file'],
			'type' => $upload['type'],
			'name' => $file['name'],
		);
	}

	/**
	 * Crops the uploaded artwork file in place to the rectangle the
	 * customer selected in the live preview (fractions of the full
	 * image, 0-1). Silently leaves the original file untouched if the
	 * type can't be cropped, the crop is effectively the full image,
	 * or the site's image editor (GD/Imagick) can't process it.
	 */
	public static function maybe_crop_artwork( $file_path, $mime_type, $crop ) {
		$croppable_types = array( 'image/jpeg', 'image/png' );

		if ( ! in_array( $mime_type, $croppable_types, true ) ) {
			return;
		}

		$x = max( 0, min( 1, (float) ( $crop['x'] ?? 0 ) ) );
		$y = max( 0, min( 1, (float) ( $crop['y'] ?? 0 ) ) );
		$w = max( 0, min( 1, (float) ( $crop['w'] ?? 1 ) ) );
		$h = max( 0, min( 1, (float) ( $crop['h'] ?? 1 ) ) );

		if ( $w <= 0 || $h <= 0 ) {
			return;
		}

		// Effectively the full image already; nothing to crop.
		if ( $x <= 0.001 && $y <= 0.001 && $w >= 0.999 && $h >= 0.999 ) {
			return;
		}

		$editor = wp_get_image_editor( $file_path );

		if ( is_wp_error( $editor ) ) {
			return;
		}

		$size = $editor->get_size();

		if ( empty( $size['width'] ) || empty( $size['height'] ) ) {
			return;
		}

		$src_x = (int) round( $x * $size['width'] );
		$src_y = (int) round( $y * $size['height'] );
		$src_w = (int) round( $w * $size['width'] );
		$src_h = (int) round( $h * $size['height'] );

		$src_w = min( $src_w, $size['width'] - $src_x );
		$src_h = min( $src_h, $size['height'] - $src_y );

		if ( $src_w <= 0 || $src_h <= 0 ) {
			return;
		}

		$cropped = $editor->crop( $src_x, $src_y, $src_w, $src_h );

		if ( is_wp_error( $cropped ) ) {
			return;
		}

		$editor->save( $file_path );
	}

	public static function build_allowed_mimes( $allowed_types = null ) {
		$allowed_types = is_array( $allowed_types ) ? $allowed_types : ISS_Settings::get_settings()['allowed_types'];
		$map           = array(
			'png'  => 'image/png',
			'jpg'  => 'image/jpeg',
			'jpeg' => 'image/jpeg',
			'svg'  => 'image/svg+xml',
			'pdf'  => 'application/pdf',
		);
		$mimes         = array();

		foreach ( $allowed_types as $ext ) {
			if ( isset( $map[ $ext ] ) ) {
				$mimes[ $ext ] = $map[ $ext ];
			}
		}

		return $mimes;
	}

	protected static function get_redirect_url() {
		$redirect = ISS_Settings::get_settings()['redirect_after'];

		if ( 'cart' === $redirect ) {
			return wc_get_cart_url();
		}

		if ( 'checkout' === $redirect ) {
			return wc_get_checkout_url();
		}

		return '';
	}
}
