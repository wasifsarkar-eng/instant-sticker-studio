<?php
/**
 * Frontend shortcode output.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ISS_Shortcode {
	public static function init() {
		add_shortcode( 'instant_sticker_studio', array( __CLASS__, 'render_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
	}

	public static function register_assets() {
		wp_register_style( 'iss-frontend', ISS_PLUGIN_URL . 'assets/css/frontend.css', array(), ISS_VERSION );
		wp_register_script( 'iss-frontend', ISS_PLUGIN_URL . 'assets/js/frontend.js', array( 'jquery' ), ISS_VERSION, true );
	}

	public static function render_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'product_id'  => 0,
				'product_key' => '',
			),
			$atts,
			'instant_sticker_studio'
		);

		wp_enqueue_style( 'iss-frontend' );
		wp_enqueue_script( 'iss-frontend' );

		$resolved_product = ISS_Settings::resolve_product(
			array(
				'product_id'  => $atts['product_id'],
				'product_key' => $atts['product_key'],
			)
		);

		ob_start();

		if ( $resolved_product ) {
			self::render_single_studio( $resolved_product );
		} elseif ( ! empty( $atts['product_id'] ) || ! empty( $atts['product_key'] ) ) {
			echo '<div class="iss-shortcode-error">' . esc_html__( 'Instant Sticker Studio: no configured product matched this shortcode.', 'instant-sticker-studio' ) . '</div>';
		} else {
			$catalog = ISS_Settings::get_catalog_products();

			if ( empty( $catalog ) ) {
				echo '<div class="iss-shortcode-error">' . esc_html__( 'Instant Sticker Studio: assign WooCommerce product IDs in WooCommerce > Instant Sticker Studio first.', 'instant-sticker-studio' ) . '</div>';
			} else {
				self::render_selector_layout( $catalog );
			}
		}

		return ob_get_clean();
	}

	protected static function render_selector_layout( $catalog ) {
		?>
		<div class="iss-selector-shell" data-iss-selector>
			<div class="iss-selector-stage">
				<div class="iss-selector-card" data-iss-selector-screen>
					<div class="iss-selector-header">
						<h3 class="iss-selector-title"><?php echo esc_html__( 'Choose a Product', 'instant-sticker-studio' ); ?></h3>
						<p class="iss-selector-copy"><?php echo esc_html__( 'Select the product you want to configure. The relevant options will load in this same canvas.', 'instant-sticker-studio' ); ?></p>
					</div>
					<div class="iss-product-nav">
						<?php foreach ( $catalog as $product ) : ?>
							<button type="button" class="iss-product-link" data-iss-select-product="<?php echo esc_attr( $product['key'] ); ?>">
								<span class="iss-product-link-title"><?php echo esc_html( $product['label'] ); ?></span>
								<span class="iss-product-link-arrow"><?php echo esc_html__( 'Select product', 'instant-sticker-studio' ); ?></span>
							</button>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="iss-selector-panels">
					<?php foreach ( $catalog as $product ) : ?>
						<div class="iss-selector-panel" data-iss-product-panel="<?php echo esc_attr( $product['key'] ); ?>" hidden>
							<?php self::render_single_studio( $product, true ); ?>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<?php
	}

	protected static function render_single_studio( $product, $show_switch_button = false ) {
		$wc_product        = ! empty( $product['product_id'] ) ? wc_get_product( $product['product_id'] ) : false;
		$product_name      = $wc_product ? $wc_product->get_name() : $product['label'];
		$product_key       = $product['key'];
		$default_shape     = ISS_Settings::get_default_shape( $product );
		$default_size      = ISS_Settings::get_default_size( $product, $default_shape );
		$default_quantity  = ISS_Settings::get_default_quantity( $product );
		$default_price     = ISS_Settings::get_price( $product_key, $default_shape, $default_size, $default_quantity );
		$allowed_types     = ISS_Settings::get_settings()['allowed_types'];
		$frontend_config   = array(
			'ajaxUrl'            => admin_url( 'admin-ajax.php' ),
			'buttonText'         => ISS_Settings::get_settings()['button_text'],
			'currencySymbol'     => get_woocommerce_currency_symbol(),
			'allowedTypes'       => array_values( $allowed_types ),
			'maxUploadMb'        => (int) ISS_Settings::get_settings()['max_upload_size_mb'],
			'productKey'         => $product_key,
			'productMode'        => $product['mode'],
			'shapes'             => 'shape_size' === $product['mode'] ? $product['shapes'] : array(),
			'sizes'              => 'size_only' === $product['mode'] ? $product['sizes'] : array(),
			'quantities'         => $product['quantities'],
			'pricing'            => $product['pricing'],
			'allowsCustomSize'   => ! empty( $product['allows_custom_size'] ),
			'customSizeLabel'    => $product['custom_size_label'] ?? '',
			'i18n'               => array(
				'adding'         => __( 'Adding...', 'instant-sticker-studio' ),
				'uploadRequired' => __( 'Please upload artwork before adding to cart.', 'instant-sticker-studio' ),
				'addSuccess'     => __( 'Item added to cart.', 'instant-sticker-studio' ),
				'previewImage'   => __( 'Live preview is available for image uploads only.', 'instant-sticker-studio' ),
				'customSizeHint' => __( 'Enter your custom dimensions below.', 'instant-sticker-studio' ),
				'cropHint'       => __( 'Drag to reposition inside the crop area and use zoom to refine the preview.', 'instant-sticker-studio' ),
			),
		);
		?>
		<section id="iss-product-<?php echo esc_attr( $product_key ); ?>" class="iss-product-section">
			<div class="iss-studio" data-iss-config="<?php echo esc_attr( wp_json_encode( $frontend_config ) ); ?>" style="--iss-primary: <?php echo esc_attr( ISS_Settings::get_settings()['primary_color'] ); ?>;">
				<div class="iss-flip-scene">
					<div class="iss-card" data-product-id="<?php echo esc_attr( $product['product_id'] ); ?>">
						<div class="iss-card-face iss-card-front">
							<div class="iss-header">
								<div class="iss-brand">
									<span class="iss-brand-icon" aria-hidden="true">S</span>
									<div>
										<h3 class="iss-title"><?php echo esc_html( $product_name ); ?></h3>
										<p class="iss-subtitle"><?php echo esc_html( $product['label'] ); ?></p>
									</div>
								</div>
								<div class="iss-header-actions">
									<?php if ( $show_switch_button ) : ?>
										<button type="button" class="iss-switch-product"><?php echo esc_html__( 'Change Product', 'instant-sticker-studio' ); ?></button>
									<?php endif; ?>
									<button type="button" class="iss-preview-badge iss-live-preview-button"><?php echo esc_html__( 'Live Preview', 'instant-sticker-studio' ); ?></button>
								</div>
							</div>

							<form class="iss-form" enctype="multipart/form-data" novalidate>
								<input type="hidden" name="action" value="iss_add_to_cart">
								<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iss_add_to_cart' ) ); ?>">
								<input type="hidden" name="product_id" value="<?php echo esc_attr( $product['product_id'] ); ?>">
								<input type="hidden" name="product_key" value="<?php echo esc_attr( $product_key ); ?>">
								<input type="hidden" name="sticker_shape" value="<?php echo esc_attr( $default_shape ); ?>">
								<input type="hidden" name="sticker_size" value="<?php echo esc_attr( $default_size ); ?>">
								<input type="hidden" name="sticker_quantity" value="<?php echo esc_attr( $default_quantity ); ?>">
								<input type="hidden" name="preview_offset_x" value="0">
								<input type="hidden" name="preview_offset_y" value="0">
								<input type="hidden" name="preview_zoom" value="1">
								<input type="hidden" name="crop_x" value="0">
								<input type="hidden" name="crop_y" value="0">
								<input type="hidden" name="crop_w" value="1">
								<input type="hidden" name="crop_h" value="1">

								<label class="iss-upload-zone" for="iss-artwork-<?php echo esc_attr( $product_key ); ?>">
									<input
										id="iss-artwork-<?php echo esc_attr( $product_key ); ?>"
										class="iss-file-input"
										type="file"
										name="artwork"
										accept="<?php echo esc_attr( implode( ',', array_map( static function ( $ext ) { return '.' . $ext; }, $allowed_types ) ) ); ?>"
									>
									<div class="iss-upload-icon" aria-hidden="true">
										<img class="iss-upload-thumbnail" alt="">
										<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
											<rect x="3" y="4" width="18" height="16" rx="3"></rect>
											<circle cx="9" cy="10" r="2"></circle>
											<path d="M21 16l-5.5-5.5L7 19"></path>
										</svg>
									</div>
									<div class="iss-upload-copy">
										<h4><?php echo esc_html__( 'Drag & drop your artwork', 'instant-sticker-studio' ); ?></h4>
										<p><?php echo esc_html( strtoupper( implode( ', ', $allowed_types ) ) . ' - up to ' . ISS_Settings::get_settings()['max_upload_size_mb'] . 'MB' ); ?></p>
										<span class="iss-upload-button"><?php echo esc_html__( 'Choose file', 'instant-sticker-studio' ); ?></span>
										<div class="iss-upload-file-name" aria-live="polite"></div>
									</div>
								</label>

								<div class="iss-options-grid<?php echo 'size_only' === $product['mode'] ? ' iss-options-grid-two' : ''; ?>">
									<?php if ( 'shape_size' === $product['mode'] ) : ?>
										<div class="iss-option-group">
											<div class="iss-option-label"><?php echo esc_html__( 'Shape', 'instant-sticker-studio' ); ?></div>
											<div class="iss-pill-group" data-target="sticker_shape">
												<?php $shapes = array_keys( $product['shapes'] ); ?>
												<?php foreach ( $shapes as $index => $shape ) : ?>
													<button type="button" class="iss-pill<?php echo 0 === $index ? ' is-active' : ''; ?>" data-value="<?php echo esc_attr( $shape ); ?>">
														<?php echo esc_html( $shape ); ?>
													</button>
												<?php endforeach; ?>
											</div>
										</div>
									<?php endif; ?>

									<div class="iss-option-group">
										<div class="iss-option-label"><?php echo esc_html__( 'Size', 'instant-sticker-studio' ); ?></div>
										<div class="iss-pill-group iss-size-group" data-target="sticker_size"></div>
										<?php if ( ! empty( $product['allows_custom_size'] ) ) : ?>
											<div class="iss-custom-size-fields" hidden>
												<div class="iss-custom-size-grid">
													<label>
														<span><?php echo esc_html( $product['custom_width_label'] ); ?></span>
														<input type="number" min="0.1" step="0.1" name="custom_width" value="">
													</label>
													<label>
														<span><?php echo esc_html( $product['custom_height_label'] ); ?></span>
														<input type="number" min="0.1" step="0.1" name="custom_height" value="">
													</label>
												</div>
											</div>
										<?php endif; ?>
									</div>

									<div class="iss-option-group">
										<div class="iss-option-label"><?php echo esc_html__( 'Quantity', 'instant-sticker-studio' ); ?></div>
										<div class="iss-pill-group" data-target="sticker_quantity">
											<?php foreach ( $product['quantities'] as $index => $quantity ) : ?>
												<button type="button" class="iss-pill<?php echo 0 === $index ? ' is-active' : ''; ?>" data-value="<?php echo esc_attr( $quantity ); ?>">
													<?php echo esc_html( number_format_i18n( $quantity ) ); ?>
												</button>
											<?php endforeach; ?>
										</div>
									</div>
								</div>

								<div class="iss-footer">
									<div class="iss-price-wrap">
										<div class="iss-estimate-label"><?php echo esc_html__( 'Estimated total', 'instant-sticker-studio' ); ?></div>
										<div class="iss-estimate-price" data-price="<?php echo esc_attr( $default_price ); ?>"><?php echo wp_kses_post( wc_price( $default_price ) ); ?></div>
										<div class="iss-estimate-note"><?php echo esc_html__( 'Free online proof included', 'instant-sticker-studio' ); ?></div>
									</div>
									<div class="iss-actions">
										<div class="iss-message" aria-live="polite"></div>
										<button type="submit" class="iss-submit"><?php echo esc_html( ISS_Settings::get_settings()['button_text'] ); ?></button>
									</div>
								</div>
							</form>
						</div>

						<div class="iss-card-face iss-card-back" aria-hidden="true">
							<div class="iss-preview-header">
								<div>
									<h3 class="iss-title"><?php echo esc_html__( 'Live Preview', 'instant-sticker-studio' ); ?></h3>
									<p class="iss-preview-note"><?php echo esc_html__( 'Artwork starts centered. Drag and zoom to crop within the selected shape.', 'instant-sticker-studio' ); ?></p>
								</div>
								<button type="button" class="iss-preview-back"><?php echo esc_html__( 'Back', 'instant-sticker-studio' ); ?></button>
							</div>
							<div class="iss-preview-workspace">
								<div class="iss-preview-stage" data-shape="<?php echo esc_attr( strtolower( $default_shape ? $default_shape : 'rectangle' ) ); ?>">
									<div class="iss-preview-shape-label"><?php echo esc_html( $default_shape ? $default_shape : __( 'Rectangle', 'instant-sticker-studio' ) ); ?></div>
									<div class="iss-preview-crop-frame"></div>
									<img class="iss-preview-image" alt="">
								</div>
								<div class="iss-preview-controls">
									<label>
										<span><?php echo esc_html__( 'Zoom', 'instant-sticker-studio' ); ?></span>
										<input class="iss-preview-zoom" type="range" min="1" max="3" step="0.01" value="1">
									</label>
									<div class="iss-preview-control-row">
										<button type="button" class="iss-preview-reset"><?php echo esc_html__( 'Reset', 'instant-sticker-studio' ); ?></button>
										<button type="button" class="iss-preview-apply"><?php echo esc_html__( 'Apply Preview', 'instant-sticker-studio' ); ?></button>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</section>
		<?php
	}
}
