/* Site Editor preview for the Review summary block: a sample average rating. */
( function ( wp ) {
	const { createElement: el } = wp.element;
	const { __, sprintf } = wp.i18n;

	wp.blocks.registerBlockType( 'ks-origin/review-summary', {
		apiVersion: 3,
		title: __( 'Review summary (KS Origin)', 'ks-origin' ),
		category: 'theme',
		icon: 'star-half',
		edit: () => el( 'div', wp.blockEditor.useBlockProps(),
			el( 'span', { className: 'ks-review-summary-stars', 'aria-hidden': true }, el( 'span', { style: { width: '90%' } } ) ),
			/* translators: %s: average rating, such as 4.3. */
			el( 'span', { className: 'ks-review-summary-average' }, sprintf( __( '%s out of 5', 'ks-origin' ), '4.5' ) )
		),
		save: () => null,
	} );
} )( window.wp );
