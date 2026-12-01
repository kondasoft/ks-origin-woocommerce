<?php
/**
 * Payment icons block (`ks-origin/payment-icons`): displays merchant-selected payment method
 * badges with an optional caption, modeled after Shopify KS Origin's `payment-icons` snippet.
 */

/**
 * Returns the supported payment icon definitions keyed by slug.
 *
 * @return array<string, array{label: string, url: string}>
 */
function ks_origin_get_payment_icons() {
	$base_uri = trailingslashit( get_theme_file_uri( 'assets/images/payment-icons' ) );

	$icons = array(
		'visa'       => array(
			'label' => __( 'Visa', 'ks-origin' ),
			'url'   => $base_uri . 'visa.svg',
		),
		'mastercard' => array(
			'label' => __( 'Mastercard', 'ks-origin' ),
			'url'   => $base_uri . 'mastercard.svg',
		),
		'amex'       => array(
			'label' => __( 'American Express', 'ks-origin' ),
			'url'   => $base_uri . 'amex.svg',
		),
		'paypal'     => array(
			'label' => __( 'PayPal', 'ks-origin' ),
			'url'   => $base_uri . 'paypal.svg',
		),
		'applepay'   => array(
			'label' => __( 'Apple Pay', 'ks-origin' ),
			'url'   => $base_uri . 'applepay.svg',
		),
		'googlepay'  => array(
			'label' => __( 'Google Pay', 'ks-origin' ),
			'url'   => $base_uri . 'googlepay.svg',
		),
		'discover'   => array(
			'label' => __( 'Discover', 'ks-origin' ),
			'url'   => $base_uri . 'discover.svg',
		),
		'maestro'    => array(
			'label' => __( 'Maestro', 'ks-origin' ),
			'url'   => $base_uri . 'maestro.svg',
		),
		'jcb'        => array(
			'label' => __( 'JCB', 'ks-origin' ),
			'url'   => $base_uri . 'jcb.svg',
		),
		'diners'     => array(
			'label' => __( 'Diners Club', 'ks-origin' ),
			'url'   => $base_uri . 'diners.svg',
		),
	);

	/**
	 * Filters the payment icons available to the `ks-origin/payment-icons` block.
	 *
	 * @param array $icons Associative array of slug => [ 'label' => string, 'url' => string ].
	 */
	return apply_filters( 'ks_origin_payment_icons', $icons );
}

/**
 * Registers the `ks-origin/payment-icons` dynamic block.
 */
function ks_origin_register_payment_icons_block() {
	register_block_type(
		'ks-origin/payment-icons',
		array(
			'api_version'     => 3,
			'title'           => __( 'Payment icons (KS Origin)', 'ks-origin' ),
			'category'        => 'design',
			'supports'        => array(
				'html'    => false,
				'spacing' => array(
					'margin' => array( 'top', 'bottom' ),
				),
			),
			'attributes'      => array(
				'methods'     => array(
					'type'    => 'array',
					'default' => array( 'visa', 'mastercard', 'amex', 'paypal', 'applepay', 'googlepay' ),
					'items'   => array( 'type' => 'string' ),
				),
				'iconHeight'  => array(
					'type'    => 'number',
					'default' => 18,
				),
				'align'       => array(
					'type'    => 'string',
					'default' => 'center',
					'enum'    => array( 'start', 'center', 'end' ),
				),
				'showMessage' => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'message'     => array(
					'type'    => 'string',
					'default' => '',
				),
			),
			'render_callback' => 'ks_origin_render_payment_icons_block',
		)
	);
}
add_action( 'init', 'ks_origin_register_payment_icons_block' );

/**
 * Renders the `ks-origin/payment-icons` block on the storefront.
 *
 * @param array $attributes Block attributes.
 * @return string Rendered HTML.
 */
function ks_origin_render_payment_icons_block( $attributes ) {
	$catalog  = ks_origin_get_payment_icons();
	$selected = is_array( $attributes['methods'] ?? null ) ? $attributes['methods'] : array();
	$items    = array();

	foreach ( $selected as $slug ) {
		if ( isset( $catalog[ $slug ] ) ) {
			$items[ $slug ] = $catalog[ $slug ];
		}
	}

	if ( empty( $items ) ) {
		return '';
	}

	$height_px = max( 16, min( 32, (float) ( $attributes['iconHeight'] ?? 18 ) ) );
	$height    = $height_px / 16;
	$align     = in_array( $attributes['align'] ?? 'center', array( 'start', 'center', 'end' ), true )
		? $attributes['align']
		: 'center';

	$list_items = '';
	foreach ( $items as $icon ) {
		$list_items .= sprintf(
			'<li><img src="%1$s" alt="%2$s" width="38" height="24" loading="lazy" decoding="async" /></li>',
			esc_url( $icon['url'] ),
			esc_attr( $icon['label'] )
		);
	}

	$caption_html = '';
	if ( ! empty( $attributes['showMessage'] ) ) {
		$message = trim( (string) ( $attributes['message'] ?? '' ) );
		if ( '' === $message ) {
			$message = __( 'Pay securely with trusted payment methods', 'ks-origin' );
		}
		$caption_html = '<p class="ks-payment-icons-message">' . esc_html( $message ) . '</p>';
	}

	return sprintf(
		'<div %1$s><ul class="ks-payment-icons-list" role="list" aria-label="%2$s">%3$s</ul>%4$s</div>',
		get_block_wrapper_attributes(
			array(
				'data-align' => $align,
				'style'      => '--ks-payment-icon-height:' . $height . 'rem',
			)
		),
		esc_attr__( 'Payment methods', 'ks-origin' ),
		$list_items,
		$caption_html
	);
}
