/*
 * `KsCartRenderer`: shared Store API JSON -> DOM renderer for both the Cart page (`<ks-cart>`) and
 * the Cart drawer (`<ks-cart-drawer>`).
 *
 * Mirrors the server-rendered markup of `inc/cart.php` 1-to-1 using safe DOM creation (no raw HTML
 * injection from Store API strings), so initial PHP paint on `/cart/`, live Store API updates, and
 * the Cart drawer share the exact same structure and CSS.
 *
 * Configuration and localized strings come from `window.ksOriginCartConfig` (inc/scripts.php).
 */

class KsCartRenderer {
	static SVG_NS = 'http://www.w3.org/2000/svg';

	/**
	 * Renders a Store API cart payload into a cart host element (`<ks-cart>` or `<ks-cart-drawer>`).
	 *
	 * @param {HTMLElement} host Cart container holding `[data-ks-cart-items]` and `[data-ks-cart-summary]`.
	 * @param {Object}      cart Store API cart response.
	 */
	static render( host, cart ) {
		if ( ! host || ! cart ) {
			return;
		}

		const context = host.dataset.context || 'page';
		const itemsContainer = host.querySelector( '[data-ks-cart-items]' );
		const summaryContainer = host.querySelector( '[data-ks-cart-summary]' );
		const summaryBody = host.querySelector( '[data-ks-cart-summary-body]' );
		const items = Array.isArray( cart.items ) ? cart.items : [];
		const isEmpty = 0 === items.length;

		if ( itemsContainer ) {
			itemsContainer.replaceChildren(
				isEmpty ? KsCartRenderer.buildEmpty() : KsCartRenderer.buildList( items, context )
			);
		}

		if ( summaryContainer ) {
			summaryContainer.hidden = isEmpty;
		}

		if ( summaryBody ) {
			if ( isEmpty ) {
				summaryBody.replaceChildren();
			} else {
				summaryBody.replaceChildren( KsCartRenderer.buildSummary( cart ) );
			}
		}

		KsCartRenderer.renderCoupons( host, cart, isEmpty );
	}

	/**
	 * Syncs the persistent coupon disclosure wrapper and its applied-coupon chips without replacing
	 * the `<details>` element (so its open state and input stay intact across updates).
	 *
	 * @param {HTMLElement} host    Cart host (`<ks-cart>` or `<ks-cart-drawer>`).
	 * @param {Object}      cart    Store API cart response.
	 * @param {boolean}     isEmpty Whether the cart has no items.
	 */
	static renderCoupons( host, cart, isEmpty ) {
		const wrap = host.querySelector( '[data-ks-cart-coupon-wrap]' );
		if ( ! wrap ) {
			return;
		}

		wrap.hidden = isEmpty;

		const list = wrap.querySelector( '[data-ks-cart-coupons]' );
		const details = wrap.querySelector( '[data-ks-cart-coupon]' );
		const coupons = Array.isArray( cart.coupons ) ? cart.coupons : [];

		if ( list ) {
			list.hidden = 0 === coupons.length;
			list.replaceChildren( ...coupons.map( ( coupon ) => KsCartRenderer.buildCouponChip( coupon ) ) );
		}

		// Auto-open once when the drawer first loads with a coupon already applied.
		if ( details && ! details.dataset.ksCouponInitialized ) {
			details.dataset.ksCouponInitialized = 'true';
			if ( coupons.length > 0 ) {
				details.open = true;
			}
		}
	}

	static buildCouponChip( coupon ) {
		const rawCode = String( coupon.code || '' );
		const displayCode = rawCode.toUpperCase();

		const li = document.createElement( 'li' );
		li.className = 'ks-cart-coupon-chip';
		li.dataset.couponCode = rawCode;

		const label = document.createElement( 'span' );
		label.textContent = displayCode;

		const remove = document.createElement( 'button' );
		remove.type = 'button';
		remove.className = 'ks-cart-coupon-remove';
		remove.dataset.ksCartCouponRemove = '';
		remove.dataset.couponCode = rawCode;
		remove.dataset.ksCartFocus = `coupon-remove-${ rawCode }`;
		remove.setAttribute(
			'aria-label',
			KsCartRenderer.formatLabel( 'removeCoupon', displayCode, `Remove coupon ${ displayCode }` )
		);
		remove.append(
			KsCartRenderer.createSvg( '0 0 24 24', 14, 14, '', [
				[
					'path',
					{
						d: 'M18 6 6 18M6 6l12 12',
						stroke: 'currentColor',
						'stroke-width': '1.75',
						'stroke-linecap': 'round',
						'stroke-linejoin': 'round',
					},
				],
			] )
		);

		const tagIcon = KsCartRenderer.buildTagIcon();
		tagIcon.setAttribute( 'class', 'ks-icon ks-cart-coupon-chip-icon' );

		li.append( tagIcon, label, remove );
		return li;
	}

	static getConfig() {
		return window.ksOriginCartConfig || {};
	}

	static t( key, fallback = '' ) {
		return KsCartRenderer.getConfig().i18n?.[ key ] || fallback;
	}

	static formatLabel( key, replacement, fallback = '' ) {
		return KsCartRenderer.t( key, fallback ).replace( '%s', replacement );
	}

	static createSvg( viewBox, width, height, className, children ) {
		const svg = document.createElementNS( KsCartRenderer.SVG_NS, 'svg' );
		svg.setAttribute( 'xmlns', KsCartRenderer.SVG_NS );
		svg.setAttribute( 'viewBox', viewBox );
		svg.setAttribute( 'fill', 'none' );
		svg.setAttribute( 'aria-hidden', 'true' );
		svg.setAttribute( 'focusable', 'false' );

		if ( width ) {
			svg.setAttribute( 'width', String( width ) );
		}
		if ( height ) {
			svg.setAttribute( 'height', String( height ) );
		}
		if ( className ) {
			svg.setAttribute( 'class', className );
		}

		for ( const [ tag, attrs ] of children ) {
			const node = document.createElementNS( KsCartRenderer.SVG_NS, tag );
			for ( const [ name, value ] of Object.entries( attrs ) ) {
				node.setAttribute( name, value );
			}
			svg.append( node );
		}

		return svg;
	}

	static buildBagIcon() {
		return KsCartRenderer.createSvg( '0 0 20 20', 28, 28, 'ks-cart-empty-icon', [
			[
				'path',
				{
					d: 'M3.392 6.875h13.216v8.016c0 .567-.224 1.112-.624 1.513-.4.402-.941.627-1.506.627H5.522a2.13 2.13 0 0 1-1.506-.627 2.15 2.15 0 0 1-.624-1.513zM8.818 2.969h2.333c.618 0 1.211.247 1.649.686a2.35 2.35 0 0 1 .683 1.658v1.562H6.486V5.313c0-.622.246-1.218.683-1.658a2.33 2.33 0 0 1 1.65-.686',
					stroke: 'currentColor',
					'stroke-linecap': 'round',
					'stroke-linejoin': 'round',
					'stroke-width': '1.5',
				},
			],
		] );
	}

	static buildTagIcon() {
		return KsCartRenderer.createSvg( '0 0 24 24', null, null, 'ks-icon ks-cart-summary-discount-icon', [
			[
				'path',
				{
					d: 'M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82Z',
					stroke: 'currentColor',
					'stroke-width': '1.5',
					'stroke-linecap': 'round',
					'stroke-linejoin': 'round',
				},
			],
			[
				'path',
				{
					d: 'M7 7h.01',
					stroke: 'currentColor',
					'stroke-width': '1.5',
					'stroke-linecap': 'round',
					'stroke-linejoin': 'round',
				},
			],
		] );
	}

	static buildEmpty() {
		const config = KsCartRenderer.getConfig();
		const wrapper = document.createElement( 'div' );
		wrapper.className = 'ks-cart-empty';

		const text = document.createElement( 'p' );
		text.className = 'ks-cart-empty-text';
		text.textContent = KsCartRenderer.t( 'empty', 'Your cart is currently empty.' );

		const link = document.createElement( 'a' );
		link.className = 'wp-element-button ks-button-text-outline ks-cart-continue';
		link.href = config.shopUrl || '/';
		link.dataset.ksCartFocus = 'empty';
		link.textContent = KsCartRenderer.t( 'continueShopping', 'Continue shopping' );

		wrapper.append( KsCartRenderer.buildBagIcon(), text, link );
		return wrapper;
	}

	static buildList( items, context ) {
		const ul = document.createElement( 'ul' );
		ul.className = 'ks-cart-list';
		ul.setAttribute( 'aria-label', KsCartRenderer.t( 'cartItems', 'Cart items' ) );

		const keys = new Set( items.map( ( item ) => item.key ) );

		for ( const item of items ) {
			const isChild = Boolean( item.parent_item_key && item.parent_item_key !== item.key && keys.has( item.parent_item_key ) );
			ul.append( KsCartRenderer.buildItem( item, context, isChild ) );
		}

		return ul;
	}

	static buildItem( item, context, isChild ) {
		const config = KsCartRenderer.getConfig();
		const inclTax = Boolean( config.displayPricesIncludingTax );
		const title = window.KsCart.decode( item.name || '' );
		const key = String( item.key || '' );
		const permalink = item.permalink || '';

		const li = document.createElement( 'li' );
		li.className = isChild ? 'ks-cart-item ks-cart-item-child' : 'ks-cart-item';
		li.dataset.cartItemKey = key;

		// Image
		const imageWrap = document.createElement( 'span' );
		imageWrap.className = 'ks-cart-item-image';
		const image = Array.isArray( item.images ) ? item.images[ 0 ] : null;

		if ( image && ( image.thumbnail || image.src ) ) {
			const img = document.createElement( 'img' );
			img.src = image.thumbnail || image.src;
			img.alt = window.KsCart.decode( image.alt || '' );
			img.loading = 'lazy';
			imageWrap.append( img );
		}

		if ( permalink ) {
			const imgLink = document.createElement( 'a' );
			imgLink.className = 'ks-cart-item-image-link';
			imgLink.href = permalink;
			imgLink.tabIndex = -1;
			imgLink.setAttribute( 'aria-hidden', 'true' );
			imgLink.append( imageWrap );
			li.append( imgLink );
		} else {
			li.append( imageWrap );
		}

		// Details
		const details = document.createElement( 'div' );
		details.className = 'ks-cart-item-details';

		const header = document.createElement( 'div' );
		header.className = 'ks-cart-item-header';

		const heading = document.createElement( 'drawer' === context ? 'h3' : 'h2' );
		heading.className = 'ks-cart-item-title';

		if ( permalink ) {
			const titleLink = document.createElement( 'a' );
			titleLink.href = permalink;
			titleLink.textContent = title;
			heading.append( titleLink );
		} else {
			heading.textContent = title;
		}

		const removeBtn = document.createElement( 'button' );
		removeBtn.type = 'button';
		removeBtn.className = 'ks-cart-item-remove';
		removeBtn.dataset.ksCartRemove = '';
		removeBtn.dataset.cartItemKey = key;
		removeBtn.dataset.ksCartFocus = `remove-${ key }`;
		removeBtn.setAttribute( 'aria-label', KsCartRenderer.formatLabel( 'removeItem', title, `Remove ${ title } from cart` ) );

		const trashIcon = document.createElement( 'span' );
		trashIcon.className = 'ks-cart-item-remove-icon';
		trashIcon.setAttribute( 'aria-hidden', 'true' );

		const lid = document.createElement( 'span' );
		lid.className = 'ks-cart-item-remove-icon-lid';
		const bin = document.createElement( 'span' );
		bin.className = 'ks-cart-item-remove-icon-bin';

		trashIcon.append( lid, bin );
		removeBtn.append( trashIcon );
		header.append( heading, removeBtn );
		details.append( header );

		// Variation options
		const variations = Array.isArray( item.variation ) ? item.variation : [];
		if ( variations.length > 0 ) {
			const optionsList = document.createElement( 'ul' );
			optionsList.className = 'ks-cart-item-options';

			for ( const opt of variations ) {
				const attr = window.KsCart.decode( opt.attribute || '' );
				const val = window.KsCart.decode( opt.value || '' );
				if ( ! attr && ! val ) {
					continue;
				}
				const optLi = document.createElement( 'li' );
				optLi.textContent = attr ? `${ attr }: ${ val }` : val;
				optionsList.append( optLi );
			}

			if ( optionsList.childElementCount > 0 ) {
				details.append( optionsList );
			}
		}

		// Plugin item_data
		const itemData = Array.isArray( item.item_data ) ? item.item_data.filter( ( entry ) => ! entry.hidden ) : [];
		if ( itemData.length > 0 ) {
			const dataList = document.createElement( 'ul' );
			dataList.className = 'ks-cart-item-data';

			for ( const entry of itemData ) {
				const label = window.KsCart.decode( entry.key || entry.name || '' );
				const value = window.KsCart.decode( entry.display || entry.value || '' );
				if ( ! label && ! value ) {
					continue;
				}
				const dataLi = document.createElement( 'li' );
				dataLi.textContent = label ? `${ label }: ${ value }` : value;
				dataList.append( dataLi );
			}

			if ( dataList.childElementCount > 0 ) {
				details.append( dataList );
			}
		}

		if ( item.show_backorder_badge ) {
			const backorder = document.createElement( 'p' );
			backorder.className = 'ks-cart-item-meta';
			backorder.textContent = KsCartRenderer.t( 'backorder', 'Available on backorder' );
			details.append( backorder );
		}

		// Actions row: quantity + line price
		const actions = document.createElement( 'div' );
		actions.className = 'ks-cart-item-actions';

		const limits = item.quantity_limits || {};
		const canEditQty = false !== limits.editable && ! item.sold_individually;

		if ( canEditQty ) {
			actions.append( KsCartRenderer.buildQuantityInput( item, title, context ) );
		} else {
			const staticQty = document.createElement( 'span' );
			staticQty.className = 'ks-cart-item-quantity-static';
			staticQty.textContent = KsCartRenderer.formatLabel( 'qtyStatic', String( item.quantity ), `Qty: ${ item.quantity }` );
			actions.append( staticQty );
		}

		actions.append( KsCartRenderer.buildItemPrice( item, inclTax ) );
		details.append( actions );

		li.append( details );
		return li;
	}

	static buildQuantityInput( item, title, context ) {
		const limits = item.quantity_limits || {};
		const key = String( item.key || '' );
		const min = Math.max( 1, Number( limits.minimum ) || 1 );
		const max = Number( limits.maximum ) || 0;
		const step = Math.max( 1, Number( limits.multiple_of ) || 1 );
		const safeKey = key.replace( /[^a-zA-Z0-9_-]/g, '' );

		const qtyEl = document.createElement( 'ks-quantity-input' );
		qtyEl.className = 'ks-quantity-input ks-cart-item-quantity ks-input-sm';
		qtyEl.setAttribute( 'role', 'group' );
		qtyEl.setAttribute( 'aria-label', KsCartRenderer.formatLabel( 'qtyLabel', title, `Quantity for ${ title }` ) );

		const decrease = document.createElement( 'button' );
		decrease.type = 'button';
		decrease.className = 'ks-quantity-input-button ks-quantity-input-decrease';
		decrease.dataset.ksQuantityDecrease = '';
		decrease.setAttribute( 'aria-label', KsCartRenderer.formatLabel( 'qtyDecrease', title, `Decrease quantity for ${ title }` ) );
		decrease.append(
			KsCartRenderer.createSvg( '0 0 16 16', 16, 16, '', [
				[ 'path', { d: 'M3.5 8h9', stroke: 'currentColor', 'stroke-width': '1.5', 'stroke-linecap': 'round' } ],
			] )
		);

		const input = document.createElement( 'input' );
		input.id = `ks-cart-qty-${ context }-${ safeKey }`;
		input.type = 'number';
		input.defaultValue = String( item.quantity );
		input.value = String( item.quantity );
		input.min = String( min );
		if ( max > 0 ) {
			input.max = String( max );
		}
		input.step = String( step );
		input.inputMode = 'numeric';
		input.autocomplete = 'off';
		input.setAttribute( 'aria-label', KsCartRenderer.formatLabel( 'qtyLabel', title, `Quantity for ${ title }` ) );
		input.dataset.ksCartQuantity = '';
		input.dataset.cartItemKey = key;
		input.dataset.ksCartFocus = `quantity-${ key }`;

		const increase = document.createElement( 'button' );
		increase.type = 'button';
		increase.className = 'ks-quantity-input-button ks-quantity-input-increase';
		increase.dataset.ksQuantityIncrease = '';
		increase.setAttribute( 'aria-label', KsCartRenderer.formatLabel( 'qtyIncrease', title, `Increase quantity for ${ title }` ) );
		increase.append(
			KsCartRenderer.createSvg( '0 0 16 16', 16, 16, '', [
				[ 'path', { d: 'M3.5 8h9M8 3.5v9', stroke: 'currentColor', 'stroke-width': '1.5', 'stroke-linecap': 'round' } ],
			] )
		);

		qtyEl.append( decrease, input, increase );
		return qtyEl;
	}

	static buildItemPrice( item, inclTax ) {
		const wrap = document.createElement( 'div' );
		wrap.className = 'ks-cart-item-prices';

		const p = document.createElement( 'p' );
		p.className = 'ks-cart-item-price';

		const totals = item.totals || {};
		const prices = item.prices || {};
		const currentLine = Number( totals.line_subtotal || 0 ) + ( inclTax ? Number( totals.line_subtotal_tax || 0 ) : 0 );
		const unitPrice = Number( prices.price || 0 );
		const unitRegular = Number( prices.regular_price || 0 );
		const regularLine = unitRegular > unitPrice ? unitRegular * Number( item.quantity || 1 ) : 0;
		const isDiscounted = regularLine > currentLine;

		if ( isDiscounted ) {
			const srSale = document.createElement( 'span' );
			srSale.className = 'screen-reader-text';
			srSale.textContent = KsCartRenderer.t( 'salePrice', 'Sale price' );

			const sale = document.createElement( 'span' );
			sale.className = 'ks-cart-item-price-current ks-cart-item-price-sale';
			sale.textContent = window.KsCart.formatMoney( currentLine, totals );

			const srRegular = document.createElement( 'span' );
			srRegular.className = 'screen-reader-text';
			srRegular.textContent = KsCartRenderer.t( 'regularPrice', 'Regular price' );

			const compare = document.createElement( 's' );
			compare.className = 'ks-cart-item-price-compare';
			compare.textContent = window.KsCart.formatMoney( regularLine, totals );

			p.append( srSale, sale, srRegular, compare );
		} else {
			const srPrice = document.createElement( 'span' );
			srPrice.className = 'screen-reader-text';
			srPrice.textContent = KsCartRenderer.t( 'price', 'Price' );

			const current = document.createElement( 'span' );
			current.className = 'ks-cart-item-price-current';
			current.textContent = window.KsCart.formatMoney( currentLine, totals );

			p.append( srPrice, current );
		}

		wrap.append( p );
		return wrap;
	}

	static buildSummary( cart ) {
		const config = KsCartRenderer.getConfig();
		const inclTax = Boolean( config.displayPricesIncludingTax );
		const totals = cart.totals || {};
		const coupons = Array.isArray( cart.coupons ) ? cart.coupons : [];
		const fees = Array.isArray( cart.fees ) ? cart.fees : [];

		const itemsSubtotal = Number( totals.total_items || 0 ) + ( inclTax ? Number( totals.total_items_tax || 0 ) : 0 );
		const totalDiscount = Number( totals.total_discount || 0 ) + ( inclTax ? Number( totals.total_discount_tax || 0 ) : 0 );
		const totalFees = Number( totals.total_fees || 0 ) + ( inclTax ? Number( totals.total_fees_tax || 0 ) : 0 );
		const finalSubtotal = Math.max( 0, itemsSubtotal - totalDiscount + totalFees );
		const hasDiscount = totalDiscount > 0 && itemsSubtotal > finalSubtotal;

		const fragment = document.createDocumentFragment();

		if ( coupons.length > 0 ) {
			const list = document.createElement( 'ul' );
			list.className = 'ks-cart-summary-discounts';
			list.setAttribute( 'aria-label', KsCartRenderer.t( 'appliedCoupons', 'Applied coupons' ) );

			for ( const coupon of coupons ) {
				const couponTotals = coupon.totals || totals;
				const amount = Number( couponTotals.total_discount || 0 ) + ( inclTax ? Number( couponTotals.total_discount_tax || 0 ) : 0 );

				const li = document.createElement( 'li' );
				li.className = 'ks-cart-summary-discount';

				const label = document.createElement( 'span' );
				label.className = 'ks-cart-summary-discount-label';
				const code = document.createElement( 'span' );
				code.textContent = String( coupon.code || '' ).toUpperCase();
				label.append( KsCartRenderer.buildTagIcon(), code );

				const value = document.createElement( 'span' );
				value.textContent = `-${ window.KsCart.formatMoney( amount, couponTotals ) }`;

				li.append( label, value );
				list.append( li );
			}

			fragment.append( list );
		}

		if ( fees.length > 0 ) {
			const list = document.createElement( 'ul' );
			list.className = 'ks-cart-summary-fees';
			list.setAttribute( 'aria-label', KsCartRenderer.t( 'fees', 'Fees' ) );

			for ( const fee of fees ) {
				const feeTotals = fee.totals || totals;
				const amount = Number( feeTotals.total || 0 ) + ( inclTax ? Number( feeTotals.total_tax || 0 ) : 0 );

				const li = document.createElement( 'li' );
				li.className = 'ks-cart-summary-fee';

				const name = document.createElement( 'span' );
				name.textContent = window.KsCart.decode( fee.name || '' );

				const value = document.createElement( 'span' );
				value.textContent = window.KsCart.formatMoney( amount, feeTotals );

				li.append( name, value );
				list.append( li );
			}

			fragment.append( list );
		}

		// Subtotal row
		const subtotalRow = document.createElement( 'div' );
		subtotalRow.className = 'ks-cart-summary-subtotal';

		const subtotalLabel = document.createElement( 'p' );
		subtotalLabel.className = 'ks-cart-summary-subtotal-label';
		subtotalLabel.textContent = KsCartRenderer.t( 'subtotal', 'Subtotal' );

		const subtotalPrice = document.createElement( 'p' );
		subtotalPrice.className = 'ks-cart-summary-subtotal-price';

		if ( hasDiscount ) {
			const srCurrent = document.createElement( 'span' );
			srCurrent.className = 'screen-reader-text';
			srCurrent.textContent = KsCartRenderer.t( 'discountedSubtotal', 'Discounted subtotal' );

			const current = document.createElement( 'span' );
			current.className = 'ks-cart-summary-subtotal-current';
			current.textContent = window.KsCart.formatMoney( finalSubtotal, totals );

			const srOriginal = document.createElement( 'span' );
			srOriginal.className = 'screen-reader-text';
			srOriginal.textContent = KsCartRenderer.t( 'originalSubtotal', 'Original subtotal' );

			const compare = document.createElement( 's' );
			compare.className = 'ks-cart-summary-subtotal-compare';
			compare.textContent = window.KsCart.formatMoney( itemsSubtotal, totals );

			subtotalPrice.append( srCurrent, current, srOriginal, compare );
		} else {
			const current = document.createElement( 'span' );
			current.textContent = window.KsCart.formatMoney( finalSubtotal, totals );
			subtotalPrice.append( current );
		}

		subtotalRow.append( subtotalLabel, subtotalPrice );
		fragment.append( subtotalRow );

		// Tax & shipping note
		const taxNote = KsCartRenderer.buildTaxNote( cart );
		if ( taxNote ) {
			fragment.append( taxNote );
		}

		return fragment;
	}

	static buildTaxNote( cart ) {
		const config = KsCartRenderer.getConfig();
		const taxesEnabled = Boolean( config.taxesEnabled );
		const inclTax = Boolean( config.displayPricesIncludingTax );
		const needsShipping = Boolean( config.shippingEnabled && cart.needs_shipping );
		const shippingUrl = config.shippingPolicyUrl || '';

		const p = document.createElement( 'p' );
		p.className = 'ks-cart-summary-tax-note';

		const appendShippingSentence = ( keyPlain, keyLink, linkWordKey, fallbackPlain, fallbackWord ) => {
			if ( shippingUrl ) {
				const template = KsCartRenderer.t( keyLink, fallbackPlain );
				const parts = template.split( '%s' );
				const link = document.createElement( 'a' );
				link.href = shippingUrl;
				link.textContent = KsCartRenderer.t( linkWordKey, fallbackWord );
				if ( 2 === parts.length ) {
					p.append( document.createTextNode( parts[ 0 ] ), link, document.createTextNode( parts[ 1 ] ) );
					return;
				}
			}
			p.append( document.createTextNode( KsCartRenderer.t( keyPlain, fallbackPlain ) ) );
		};

		if ( taxesEnabled && inclTax ) {
			p.append( document.createTextNode( KsCartRenderer.t( 'taxesIncluded', 'Taxes included.' ) ) );
			if ( needsShipping ) {
				p.append( document.createTextNode( ' ' ) );
				appendShippingSentence( 'shippingAtCheckout', 'shippingLinkAtCheckout', 'shippingLinkWord', 'Shipping calculated at checkout.', 'Shipping' );
			}
		} else if ( taxesEnabled && needsShipping ) {
			appendShippingSentence( 'taxesAndShippingAtCheckout', 'taxesAndShippingLinkAtCheckout', 'shippingLinkWordLower', 'Taxes and shipping calculated at checkout.', 'shipping' );
		} else if ( taxesEnabled ) {
			p.append( document.createTextNode( KsCartRenderer.t( 'taxesAtCheckout', 'Taxes calculated at checkout.' ) ) );
		} else if ( needsShipping ) {
			appendShippingSentence( 'shippingAtCheckout', 'shippingLinkAtCheckout', 'shippingLinkWord', 'Shipping calculated at checkout.', 'Shipping' );
		} else {
			return null;
		}

		return p;
	}
}

window.KsCartRenderer = KsCartRenderer;
