<?php
/**
 * Settings and shared helpers.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ISS_Settings {
	const OPTION_KEY = 'iss_settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 99 );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	public static function maybe_seed_defaults() {
		if ( get_option( self::OPTION_KEY ) ) {
			return;
		}

		add_option( self::OPTION_KEY, self::get_defaults() );
	}

	public static function get_defaults() {
		$products = self::get_default_products();

		return array(
			'allowed_types'      => array( 'png', 'jpg', 'jpeg', 'svg', 'pdf' ),
			'max_upload_size_mb' => 25,
			'button_text'        => 'Add to cart',
			'redirect_after'     => 'stay',
			'primary_color'      => '#ff8f1f',
			'products'           => $products,
		);
	}

	public static function get_default_products() {
		return array(
			'custom_vinyl_stickers' => array(
				'label'            => 'Custom Vinyl Stickers',
				'mode'             => 'shape_size',
				'product_id'       => 0,
				'shapes'           => array(
					'Circle'    => array( '1"', '2"', '3"', '4"', '5"' ),
					'Square'    => array( '1x1', '2x2', '3x3', '4x4', '5x5' ),
					'Rectangle' => array( '2x3', '3x4', '4x5' ),
				),
				'quantities'       => array( 1, 5, 10, 20, 50, 75, 100, 250, 500, 1000 ),
				'pricing'          => self::build_default_pricing(
					array(
						'Circle'    => array( '1"', '2"', '3"', '4"', '5"' ),
						'Square'    => array( '1x1', '2x2', '3x3', '4x4', '5x5' ),
						'Rectangle' => array( '2x3', '3x4', '4x5' ),
					),
					array( 1, 5, 10, 20, 50, 75, 100, 250, 500, 1000 )
				),
			),
			'roll_labels' => array(
				'label'            => 'Roll Labels',
				'mode'             => 'shape_size',
				'product_id'       => 0,
				'shapes'           => array(
					'Circle'    => array( '1"', '2"', '3"', '4"', '5"' ),
					'Square'    => array( '1x1', '2x2', '3x3', '4x4', '5x5' ),
					'Rectangle' => array( '2x3', '3x4', '4x5' ),
				),
				'quantities'       => array( 1000, 2000, 3000, 4000, 5000, 10000, 25000, 50000, 75000, 100000 ),
				'pricing'          => self::build_default_pricing(
					array(
						'Circle'    => array( '1"', '2"', '3"', '4"', '5"' ),
						'Square'    => array( '1x1', '2x2', '3x3', '4x4', '5x5' ),
						'Rectangle' => array( '2x3', '3x4', '4x5' ),
					),
					array( 1000, 2000, 3000, 4000, 5000, 10000, 25000, 50000, 75000, 100000 )
				),
			),
			'custom_banners' => array(
				'label'               => 'Custom Banners',
				'mode'                => 'size_only',
				'product_id'          => 0,
				'sizes'               => array( '2x2', '3x3', '4x4', '3x5', '4x6', 'Custom size' ),
				'quantities'          => array( 1, 2, 3, 4, 5, 6, 7, 8, 9, 10 ),
				'allows_custom_size'  => true,
				'custom_size_label'   => 'Custom size',
				'custom_width_label'  => 'Width (ft)',
				'custom_height_label' => 'Height (ft)',
				'pricing'             => self::build_default_pricing(
					array(
						'default' => array( '2x2', '3x3', '4x4', '3x5', '4x6', 'Custom size' ),
					),
					array( 1, 2, 3, 4, 5, 6, 7, 8, 9, 10 )
				),
			),
			'bumper_stickers' => array(
				'label'               => 'Bumper Stickers',
				'mode'                => 'size_only',
				'product_id'          => 0,
				'sizes'               => array( '4"', '5"', '6"', '7"', '8"' ),
				'quantities'          => array( 1, 2, 3, 4, 5, 6, 7, 8, 9, 10 ),
				'allows_custom_size'  => false,
				'custom_size_label'   => '',
				'custom_width_label'  => '',
				'custom_height_label' => '',
				'pricing'             => self::build_default_pricing(
					array(
						'default' => array( '4"', '5"', '6"', '7"', '8"' ),
					),
					array( 1, 2, 3, 4, 5, 6, 7, 8, 9, 10 )
				),
			),
		);
	}

	public static function build_default_pricing( $groups, $quantities ) {
		$pricing = array();

		foreach ( $groups as $group => $sizes ) {
			$pricing[ $group ] = array();

			foreach ( $sizes as $size ) {
				$pricing[ $group ][ $size ] = array();

				foreach ( $quantities as $quantity ) {
					$pricing[ $group ][ $size ][ $quantity ] = 0;
				}
			}
		}

		return $pricing;
	}

	public static function get_settings() {
		$settings = wp_parse_args( (array) get_option( self::OPTION_KEY, array() ), self::get_defaults() );

		$settings['allowed_types']      = self::sanitize_allowed_types( $settings['allowed_types'] );
		$settings['max_upload_size_mb'] = max( 1, (int) $settings['max_upload_size_mb'] );
		$settings['button_text']        = sanitize_text_field( $settings['button_text'] );
		$settings['redirect_after']     = in_array( $settings['redirect_after'], array( 'stay', 'cart', 'checkout' ), true ) ? $settings['redirect_after'] : 'stay';
		$settings['primary_color']      = sanitize_hex_color( $settings['primary_color'] ) ? sanitize_hex_color( $settings['primary_color'] ) : self::get_defaults()['primary_color'];
		$settings['products']           = self::sanitize_products( $settings['products'] ?? array() );

		return $settings;
	}

	public static function register_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Instant Sticker Studio', 'instant-sticker-studio' ),
			__( 'Instant Sticker Studio', 'instant-sticker-studio' ),
			'manage_woocommerce',
			'instant-sticker-studio',
			array( __CLASS__, 'render_page' )
		);
	}

	public static function register_settings() {
		register_setting(
			'iss_settings_group',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => self::get_defaults(),
			)
		);
	}

	public static function enqueue_assets( $hook ) {
		if ( 'woocommerce_page_instant-sticker-studio' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'iss-admin',
			ISS_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			ISS_VERSION
		);
	}

	public static function sanitize_settings( $input ) {
		$defaults = self::get_defaults();

		return array(
			'allowed_types'      => self::sanitize_allowed_types( $input['allowed_types'] ?? $defaults['allowed_types'] ),
			'max_upload_size_mb' => max( 1, absint( $input['max_upload_size_mb'] ?? $defaults['max_upload_size_mb'] ) ),
			'button_text'        => sanitize_text_field( $input['button_text'] ?? $defaults['button_text'] ),
			'redirect_after'     => in_array( $input['redirect_after'] ?? '', array( 'stay', 'cart', 'checkout' ), true ) ? $input['redirect_after'] : $defaults['redirect_after'],
			'primary_color'      => sanitize_hex_color( $input['primary_color'] ?? '' ) ? sanitize_hex_color( $input['primary_color'] ) : $defaults['primary_color'],
			'products'           => self::sanitize_products( $input['products'] ?? $defaults['products'] ),
		);
	}

	public static function sanitize_products( $products ) {
		$defaults  = self::get_default_products();
		$sanitized = array();

		foreach ( $defaults as $product_key => $default_product ) {
			$input_product = isset( $products[ $product_key ] ) && is_array( $products[ $product_key ] ) ? $products[ $product_key ] : array();
			$product       = $default_product;

			$product['product_id'] = absint( $input_product['product_id'] ?? $default_product['product_id'] );
			$product['quantities'] = self::sanitize_quantities( $input_product['quantities'] ?? null, $default_product['quantities'] );

			if ( 'shape_size' === $product['mode'] ) {
				$product['shapes'] = self::sanitize_shapes( $input_product['shapes'] ?? null, $default_product['shapes'] );
			} else {
				$product['sizes'] = self::sanitize_sizes_list( $input_product['sizes'] ?? null, $default_product['sizes'] );
			}

			$product['pricing'] = self::normalize_product_pricing( $input_product['pricing'] ?? array(), $product );

			$sanitized[ $product_key ] = $product;
		}

		return $sanitized;
	}

	/**
	 * Accepts either an already-split array or a comma-separated string
	 * (from the settings form) and returns a de-duped list of positive ints.
	 * Falls back to $fallback when nothing usable was supplied, so a product
	 * can never end up with an empty quantity list.
	 */
	public static function sanitize_quantities( $raw, $fallback ) {
		if ( null === $raw ) {
			return $fallback;
		}

		$raw   = is_array( $raw ) ? implode( ',', $raw ) : (string) $raw;
		$items = array_filter( array_map( 'absint', explode( ',', $raw ) ) );
		$items = array_values( array_unique( $items ) );

		return $items ? $items : $fallback;
	}

	/**
	 * Same as sanitize_quantities() but for free-text size labels (e.g. 5" x 3").
	 */
	public static function sanitize_sizes_list( $raw, $fallback ) {
		if ( null === $raw ) {
			return $fallback;
		}

		$raw   = is_array( $raw ) ? implode( ',', $raw ) : (string) $raw;
		$items = array_filter( array_map( 'sanitize_text_field', array_map( 'trim', explode( ',', $raw ) ) ) );
		$items = array_values( array_unique( $items ) );

		return $items ? $items : $fallback;
	}

	/**
	 * Sanitizes the shapes for a shape_size product, letting an admin add
	 * or remove whole shapes (not just sizes within an existing shape).
	 *
	 * Accepts two input forms because this runs both on a raw form
	 * submission and on the already-saved option value read back by
	 * get_settings():
	 *  - array (shape name => sizes): the stored/previously-sanitized form.
	 *  - string: the settings-page textarea, one shape per line formatted
	 *    as "Shape Name: size1, size2, size3".
	 * Falls back to $fallback when nothing valid parses, so a product can
	 * never end up with zero shapes.
	 */
	public static function sanitize_shapes( $raw, $fallback ) {
		if ( null === $raw ) {
			return $fallback;
		}

		$shapes = array();

		if ( is_array( $raw ) ) {
			foreach ( $raw as $shape_name => $sizes ) {
				$shape_name = sanitize_text_field( trim( (string) $shape_name ) );

				if ( '' === $shape_name ) {
					continue;
				}

				$sizes = self::sanitize_sizes_list( $sizes, array() );

				if ( $sizes ) {
					$shapes[ $shape_name ] = $sizes;
				}
			}

			return $shapes ? $shapes : $fallback;
		}

		foreach ( preg_split( '/\r\n|\r|\n/', (string) $raw ) as $line ) {
			if ( '' === trim( $line ) || false === strpos( $line, ':' ) ) {
				continue;
			}

			list( $shape_name, $sizes_raw ) = explode( ':', $line, 2 );
			$shape_name                     = sanitize_text_field( trim( $shape_name ) );

			if ( '' === $shape_name ) {
				continue;
			}

			$sizes = self::sanitize_sizes_list( $sizes_raw, array() );

			if ( $sizes ) {
				$shapes[ $shape_name ] = $sizes;
			}
		}

		return $shapes ? $shapes : $fallback;
	}

	public static function normalize_product_pricing( $pricing, $product ) {
		$normalized = array();
		$groups     = self::get_product_groups( $product );
		$quantities = $product['quantities'];

		foreach ( $groups as $group => $sizes ) {
			$normalized[ $group ] = array();

			foreach ( $sizes as $size ) {
				$normalized[ $group ][ $size ] = array();

				foreach ( $quantities as $quantity ) {
					$value = 0;

					if ( isset( $pricing[ $group ][ $size ][ $quantity ] ) ) {
						$value = wc_format_decimal( wp_unslash( $pricing[ $group ][ $size ][ $quantity ] ) );
					}

					$normalized[ $group ][ $size ][ $quantity ] = max( 0, (float) $value );
				}
			}
		}

		return $normalized;
	}

	public static function get_product_groups( $product ) {
		if ( 'shape_size' === $product['mode'] ) {
			return $product['shapes'];
		}

		return array(
			'default' => $product['sizes'],
		);
	}

	public static function get_product_by_key( $product_key ) {
		$settings = self::get_settings();
		return $settings['products'][ $product_key ] ?? null;
	}

	public static function get_product_by_product_id( $product_id ) {
		$settings = self::get_settings();

		foreach ( $settings['products'] as $product_key => $product ) {
			if ( absint( $product['product_id'] ) === absint( $product_id ) && $product['product_id'] > 0 ) {
				$product['key'] = $product_key;
				return $product;
			}
		}

		return null;
	}

	public static function resolve_product( $args = array() ) {
		$product_id   = absint( $args['product_id'] ?? 0 );
		$product_key  = sanitize_key( $args['product_key'] ?? '' );
		$settings     = self::get_settings();

		if ( $product_key && isset( $settings['products'][ $product_key ] ) ) {
			$product        = $settings['products'][ $product_key ];
			$product['key'] = $product_key;

			if ( $product_id && absint( $product['product_id'] ) !== $product_id ) {
				return null;
			}

			return $product;
		}

		if ( $product_id ) {
			return self::get_product_by_product_id( $product_id );
		}

		return null;
	}

	public static function get_catalog_products() {
		$settings = self::get_settings();
		$catalog  = array();

		foreach ( $settings['products'] as $product_key => $product ) {
			if ( empty( $product['product_id'] ) ) {
				continue;
			}

			$wc_product = wc_get_product( $product['product_id'] );
			if ( ! $wc_product ) {
				continue;
			}

			$product['key']          = $product_key;
			$product['product_name'] = $wc_product->get_name();
			$catalog[]               = $product;
		}

		return $catalog;
	}

	public static function get_default_shape( $product ) {
		if ( 'shape_size' !== $product['mode'] ) {
			return '';
		}

		$shapes = array_keys( $product['shapes'] );
		return $shapes[0] ?? '';
	}

	public static function get_default_size( $product, $shape = '' ) {
		if ( 'shape_size' === $product['mode'] ) {
			$shape = self::find_matching_shape( $shape ? $shape : self::get_default_shape( $product ), $product );
			if ( ! $shape || empty( $product['shapes'][ $shape ] ) ) {
				return '';
			}

			return $product['shapes'][ $shape ][0];
		}

		return $product['sizes'][0] ?? '';
	}

	public static function get_default_quantity( $product ) {
		return $product['quantities'][0] ?? 0;
	}

	public static function find_matching_shape( $shape, $product ) {
		if ( 'shape_size' !== $product['mode'] ) {
			return '';
		}

		$shape = sanitize_text_field( (string) $shape );

		foreach ( array_keys( $product['shapes'] ) as $allowed_shape ) {
			if ( strtolower( $allowed_shape ) === strtolower( $shape ) ) {
				return $allowed_shape;
			}
		}

		return '';
	}

	public static function find_matching_size( $size, $product, $shape = '' ) {
		$size = sanitize_text_field( (string) $size );

		if ( 'shape_size' === $product['mode'] ) {
			$shape = self::find_matching_shape( $shape, $product );
			if ( ! $shape ) {
				return '';
			}

			foreach ( $product['shapes'][ $shape ] as $allowed_size ) {
				if ( strtolower( $allowed_size ) === strtolower( $size ) ) {
					return $allowed_size;
				}
			}

			return '';
		}

		foreach ( $product['sizes'] as $allowed_size ) {
			if ( strtolower( $allowed_size ) === strtolower( $size ) ) {
				return $allowed_size;
			}
		}

		return '';
	}

	public static function find_matching_quantity( $quantity, $product ) {
		$quantity = absint( $quantity );
		return in_array( $quantity, $product['quantities'], true ) ? $quantity : 0;
	}

	public static function get_price( $product_key, $shape, $size, $quantity ) {
		$product = self::get_product_by_key( $product_key );

		if ( ! $product ) {
			return null;
		}

		$quantity = self::find_matching_quantity( $quantity, $product );
		$size     = self::find_matching_size( $size, $product, $shape );
		$group    = 'shape_size' === $product['mode'] ? self::find_matching_shape( $shape, $product ) : 'default';

		if ( ! $quantity || ! $size || ! $group ) {
			return null;
		}

		if ( ! isset( $product['pricing'][ $group ][ $size ][ $quantity ] ) ) {
			return null;
		}

		return (float) $product['pricing'][ $group ][ $size ][ $quantity ];
	}

	public static function render_page() {
		$settings = self::get_settings();
		?>
		<div class="wrap iss-admin-wrap">
			<h1><?php echo esc_html__( 'Instant Sticker Studio', 'instant-sticker-studio' ); ?></h1>
			<p><?php echo esc_html__( 'Assign WooCommerce products to each studio type and maintain pricing per size and quantity.', 'instant-sticker-studio' ); ?></p>

			<form method="post" action="options.php">
				<?php settings_fields( 'iss_settings_group' ); ?>

				<div class="iss-admin-grid">
					<div class="iss-admin-card">
						<h2><?php echo esc_html__( 'General Settings', 'instant-sticker-studio' ); ?></h2>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><label for="iss-button-text"><?php echo esc_html__( 'Button text', 'instant-sticker-studio' ); ?></label></th>
								<td><input id="iss-button-text" type="text" class="regular-text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[button_text]" value="<?php echo esc_attr( $settings['button_text'] ); ?>"></td>
							</tr>
							<tr>
								<th scope="row"><label for="iss-primary-color"><?php echo esc_html__( 'Primary color', 'instant-sticker-studio' ); ?></label></th>
								<td><input id="iss-primary-color" type="text" class="regular-text iss-color-field" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[primary_color]" value="<?php echo esc_attr( $settings['primary_color'] ); ?>"></td>
							</tr>
							<tr>
								<th scope="row"><label for="iss-redirect-after"><?php echo esc_html__( 'Redirect after add-to-cart', 'instant-sticker-studio' ); ?></label></th>
								<td>
									<select id="iss-redirect-after" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[redirect_after]">
										<?php foreach ( array( 'stay' => 'Stay on page', 'cart' => 'Go to cart', 'checkout' => 'Go to checkout' ) as $value => $label ) : ?>
											<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings['redirect_after'], $value ); ?>><?php echo esc_html( $label ); ?></option>
										<?php endforeach; ?>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="iss-allowed-types"><?php echo esc_html__( 'Allowed file types', 'instant-sticker-studio' ); ?></label></th>
								<td>
									<input id="iss-allowed-types" type="text" class="regular-text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[allowed_types]" value="<?php echo esc_attr( implode( ', ', $settings['allowed_types'] ) ); ?>">
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="iss-max-upload-size"><?php echo esc_html__( 'Max upload size (MB)', 'instant-sticker-studio' ); ?></label></th>
								<td><input id="iss-max-upload-size" type="number" min="1" step="1" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[max_upload_size_mb]" value="<?php echo esc_attr( $settings['max_upload_size_mb'] ); ?>"></td>
							</tr>
						</table>
					</div>
				</div>

				<?php foreach ( $settings['products'] as $product_key => $product ) : ?>
					<div class="iss-admin-card iss-admin-pricing-card">
						<h2><?php echo esc_html( $product['label'] ); ?></h2>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><label for="iss-<?php echo esc_attr( $product_key ); ?>-product-id"><?php echo esc_html__( 'WooCommerce product ID', 'instant-sticker-studio' ); ?></label></th>
								<td>
									<input id="iss-<?php echo esc_attr( $product_key ); ?>-product-id" type="number" min="0" step="1" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[products][<?php echo esc_attr( $product_key ); ?>][product_id]" value="<?php echo esc_attr( $product['product_id'] ); ?>">
									<p class="description"><?php echo esc_html__( 'Use this product ID with the shortcode or leave the shortcode without a product_id to render a catalog of assigned products.', 'instant-sticker-studio' ); ?></p>
								</td>
							</tr>
						</table>

						<table class="form-table iss-admin-options-table" role="presentation">
							<?php if ( 'shape_size' === $product['mode'] ) : ?>
								<?php
								$shapes_lines = array();
								foreach ( $product['shapes'] as $shape => $sizes ) {
									$shapes_lines[] = $shape . ': ' . implode( ', ', $sizes );
								}
								?>
								<tr>
									<th scope="row"><label for="iss-<?php echo esc_attr( $product_key ); ?>-shapes"><?php echo esc_html__( 'Shapes & sizes', 'instant-sticker-studio' ); ?></label></th>
									<td>
										<textarea
											id="iss-<?php echo esc_attr( $product_key ); ?>-shapes"
											class="large-text code"
											rows="<?php echo esc_attr( max( 3, count( $shapes_lines ) + 1 ) ); ?>"
											name="<?php echo esc_attr( self::OPTION_KEY ); ?>[products][<?php echo esc_attr( $product_key ); ?>][shapes]"
										><?php echo esc_textarea( implode( "\n", $shapes_lines ) ); ?></textarea>
										<p class="description"><?php echo esc_html__( 'One shape per line: "Shape Name: size1, size2, size3". Add a new line to add a shape, delete a line to remove it, edit the sizes after the colon to change what\'s offered.', 'instant-sticker-studio' ); ?></p>
										<p class="description"><strong><?php echo esc_html__( 'Save this on its own first.', 'instant-sticker-studio' ); ?></strong> <?php echo esc_html__( 'Changing shapes or sizes here resets pricing for any new/renamed cells to $0 (there is no way to know which old price should carry over to a renamed size) — it also discards anything typed into the pricing table below in this same save, since that table was rendered for the old size list. Save this field alone, let the page reload, then fill in prices in a second save.', 'instant-sticker-studio' ); ?></p>
									</td>
								</tr>
							<?php else : ?>
								<tr>
									<th scope="row"><label for="iss-<?php echo esc_attr( $product_key ); ?>-sizes"><?php echo esc_html__( 'Sizes', 'instant-sticker-studio' ); ?></label></th>
									<td>
										<input
											id="iss-<?php echo esc_attr( $product_key ); ?>-sizes"
											type="text"
											class="regular-text"
											name="<?php echo esc_attr( self::OPTION_KEY ); ?>[products][<?php echo esc_attr( $product_key ); ?>][sizes]"
											value="<?php echo esc_attr( implode( ', ', $product['sizes'] ) ); ?>"
										>
										<p class="description"><?php echo esc_html__( 'Comma-separated. Add or remove sizes here.', 'instant-sticker-studio' ); ?></p>
										<p class="description"><strong><?php echo esc_html__( 'Save this on its own first.', 'instant-sticker-studio' ); ?></strong> <?php echo esc_html__( 'Changing sizes here resets pricing for any new/renamed cells to $0 and discards anything typed into the pricing table below in this same save. Save this field alone, let the page reload, then fill in prices in a second save.', 'instant-sticker-studio' ); ?></p>
									</td>
								</tr>
							<?php endif; ?>
							<tr>
								<th scope="row"><label for="iss-<?php echo esc_attr( $product_key ); ?>-quantities"><?php echo esc_html__( 'Quantities', 'instant-sticker-studio' ); ?></label></th>
								<td>
									<input
										id="iss-<?php echo esc_attr( $product_key ); ?>-quantities"
										type="text"
										class="regular-text"
										name="<?php echo esc_attr( self::OPTION_KEY ); ?>[products][<?php echo esc_attr( $product_key ); ?>][quantities]"
										value="<?php echo esc_attr( implode( ', ', $product['quantities'] ) ); ?>"
									>
									<p class="description"><?php echo esc_html__( 'Comma-separated whole numbers. Add or remove quantity tiers here.', 'instant-sticker-studio' ); ?></p>
									<p class="description"><strong><?php echo esc_html__( 'Save this on its own first.', 'instant-sticker-studio' ); ?></strong> <?php echo esc_html__( 'Changing quantities here resets pricing for any new/removed columns to $0 and discards anything typed into the pricing table below in this same save. Save this field alone, let the page reload, then fill in prices in a second save.', 'instant-sticker-studio' ); ?></p>
								</td>
							</tr>
						</table>

						<?php foreach ( self::get_product_groups( $product ) as $group => $sizes ) : ?>
							<h3 class="iss-admin-pricing-title"><?php echo esc_html( 'shape_size' === $product['mode'] ? $group : __( 'Sizes', 'instant-sticker-studio' ) ); ?></h3>
							<div class="iss-admin-pricing-wrap">
								<table class="widefat striped iss-admin-pricing-table">
									<thead>
										<tr>
											<th><?php echo esc_html__( 'Size', 'instant-sticker-studio' ); ?></th>
											<?php foreach ( $product['quantities'] as $quantity ) : ?>
												<th><?php echo esc_html( number_format_i18n( $quantity ) ); ?></th>
											<?php endforeach; ?>
										</tr>
									</thead>
									<tbody>
										<?php foreach ( $sizes as $size ) : ?>
											<tr>
												<th scope="row"><?php echo esc_html( $size ); ?></th>
												<?php foreach ( $product['quantities'] as $quantity ) : ?>
													<td>
														<input
															type="number"
															step="0.01"
															min="0"
															name="<?php echo esc_attr( self::OPTION_KEY ); ?>[products][<?php echo esc_attr( $product_key ); ?>][pricing][<?php echo esc_attr( $group ); ?>][<?php echo esc_attr( $size ); ?>][<?php echo esc_attr( $quantity ); ?>]"
															value="<?php echo esc_attr( number_format( (float) ( $product['pricing'][ $group ][ $size ][ $quantity ] ?? 0 ), 2, '.', '' ) ); ?>"
														>
													</td>
												<?php endforeach; ?>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endforeach; ?>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	public static function sanitize_allowed_types( $value ) {
		$items = is_array( $value ) ? $value : explode( ',', (string) $value );
		$items = array_filter(
			array_map(
				static function ( $item ) {
					$item = strtolower( sanitize_key( trim( (string) $item ) ) );
					return '' !== $item ? $item : null;
				},
				$items
			)
		);

		return array_values( array_unique( $items ) );
	}
}
