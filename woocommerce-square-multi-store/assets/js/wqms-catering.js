/* Catering request form: live total, quantity limits, review step, submit. */
( function () {
	'use strict';

	var cfg = window.wqmsCatering;
	var root = document.querySelector( '[data-wqms-catering]' );

	if ( ! cfg || ! root ) {
		return;
	}

	var form = root.querySelector( 'form' );
	var modal = root.querySelector( '[data-modal]' );
	var dialog = modal.querySelector( '[role="dialog"]' );
	var totalEl = root.querySelector( '[data-total]' );
	var errorEl = root.querySelector( '[data-error]' );
	var modalError = root.querySelector( '[data-modal-error]' );
	var submitBtn = root.querySelector( '[data-submit]' );
	var reviewBtn = root.querySelector( '[data-review]' );
	var lastFocus = null;
	var timer = null;
	var seq = 0;
	var quote = null;
	var steppers = [];
	// The prepay journey (store choice, upfront payment) is on only when the plugin says so.
	var prepay = !! cfg.prepay;
	// The pickup date and time (every catering order).
	var pickupAt = root.querySelector( '[data-pickup-at]' );
	var pickupHint = root.querySelector( '[data-pickup-hint]' );
	var pickupSeq = 0;

	function post( action, data ) {
		var body = new URLSearchParams();
		body.append( 'action', action );
		body.append( 'nonce', cfg.nonce );
		Object.keys( data ).forEach( function ( key ) {
			if ( key === 'items' ) {
				Object.keys( data.items ).forEach( function ( id ) {
					body.append( 'items[' + id + ']', data.items[ id ] );
				} );
			} else {
				body.append( key, data[ key ] );
			}
		} );

		return fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } ).then( function ( r ) {
			return r.json();
		} );
	}

	function items() {
		var out = {};
		root.querySelectorAll( '.wqms-catering__stepper' ).forEach( function ( box ) {
			var qty = parseInt( box.querySelector( 'input' ).value, 10 ) || 0;
			if ( qty > 0 ) {
				out[ box.getAttribute( 'data-product' ) ] = qty;
			}
		} );
		return out;
	}

	function show( el, message ) {
		el.textContent = message || '';
		el.hidden = ! message;
	}

	function text( tag, value, cls ) {
		var node = document.createElement( tag );
		node.textContent = value;
		if ( cls ) {
			node.className = cls;
		}
		return node;
	}

	/* ---- live total ---- */

	// The minimum-order note: only while the basket is under the minimum. Calm when nothing is chosen yet,
	// a warning with a progress bar once items are in, gone once the minimum is reached.
	var minEl = root.querySelector( '[data-minimum]' );

	function updateMinimum( q ) {
		if ( ! minEl || ! q || ! q.minimum ) {
			return;
		}

		var m = q.minimum;
		var hasItems = q.lines.length > 0;
		var under = hasItems && ! m.met;

		// Nothing is shown before items are chosen: the note only appears once the basket is under the minimum (and when
		// the customer tries to continue under it).
		minEl.hidden = m.met || ! hasItems;
		minEl.classList.toggle( 'is-short', under );

		if ( m.met ) {
			return;
		}

		minEl.querySelector( '[data-minimum-text]' ).textContent = under
			? cfg.i18n.minShort.replace( '%1$s', m.amount_fmt ).replace( '%2$s', m.short_fmt )
			: cfg.i18n.minNote.replace( '%s', m.amount_fmt );
		minEl.querySelector( '[data-minimum-fill]' ).style.width = ( under ? m.percent : 0 ) + '%';
	}

	// Draw the eye to the note when the customer tries to continue under the minimum.
	function flashMinimum() {
		if ( ! minEl ) {
			return;
		}

		minEl.classList.remove( 'is-flash' );
		void minEl.offsetWidth;
		minEl.classList.add( 'is-flash' );
		minEl.scrollIntoView( { behavior: 'smooth', block: 'center' } );
		minEl.focus( { preventScroll: true } );
	}

	// A price written the way the shop writes it (symbol, separators, decimals).
	function formatMoney( n ) {
		var m = cfg.money || { symbol: '$', decimals: 2, decimal: '.', thousand: ',', format: '%1$s%2$s' };
		var parts = Math.abs( n ).toFixed( m.decimals ).split( '.' );

		parts[ 0 ] = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, m.thousand );

		return ( n < 0 ? '-' : '' ) + m.format.replace( '%1$s', m.symbol ).replace( '%2$s', parts.join( m.decimal ) );
	}

	// The basket totalled on the page, at once, from each item's unit price. The server still prices the real order:
	// on Review and when the order is placed. This is only what the customer sees while choosing.
	function estimate() {
		var total = 0;
		var lines = [];

		root.querySelectorAll( '.wqms-catering__stepper' ).forEach( function ( box ) {
			var qty = parseInt( box.querySelector( 'input' ).value, 10 ) || 0;

			if ( qty > 0 ) {
				total += qty * ( parseFloat( box.getAttribute( 'data-unit-inc' ) ) || 0 );
				lines.push( box.getAttribute( 'data-product' ) );
			}
		} );

		var places = cfg.money ? cfg.money.decimals : 2;
		var scale = Math.pow( 10, places );
		var min = parseFloat( cfg.minOrder ) || 0;

		total = Math.round( total * scale ) / scale;

		var short = min > 0 ? Math.max( 0, Math.round( ( min - total ) * scale ) / scale ) : 0;

		return {
			lines: lines,
			total: total,
			minimum: {
				amount: min,
				amount_fmt: formatMoney( min ),
				short: short,
				short_fmt: formatMoney( short ),
				met: short <= 0,
				percent: min > 0 ? Math.max( 0, Math.min( 100, Math.floor( total / min * 100 ) ) ) : 100,
				message: ''
			}
		};
	}

	function showEstimate() {
		var est = estimate();

		totalEl.textContent = formatMoney( est.total );
		updateMinimum( est );

		return est;
	}

	// The server's own total, fetched quietly after the customer stops changing quantities (and on Review).
	function refresh() {
		var mine = ++seq;
		return post( 'wqms_catering_quote', { items: items() } ).then( function ( res ) {
			if ( mine !== seq || ! res || ! res.success ) {
				return null;
			}
			quote = res.data;
			totalEl.textContent = quote.formatted.total;

			updateMinimum( quote );

			return quote;
		} ).catch( function () {
			return null;
		} );
	}

	function queueRefresh() {
		// An answer still on its way is for an older basket: let it go, and show the new total straight away.
		++seq;
		showEstimate();
		clearTimeout( timer );
		timer = setTimeout( refresh, 700 );
	}

	/* ---- quantity steppers ---- */

	// 0 means "not ordering this item"; otherwise the quantity stays within Min..Max.
	root.querySelectorAll( '.wqms-catering__stepper' ).forEach( function ( box ) {
		var input = box.querySelector( 'input' );
		var row = box.closest( '.wqms-catering__item' );
		var removeBtn = row ? row.querySelector( '[data-remove]' ) : null;
		var min = parseInt( box.getAttribute( 'data-min' ), 10 ) || 0;
		var max = parseInt( box.getAttribute( 'data-max' ), 10 ) || 0;
		var cap = max || parseInt( input.max, 10 ) || 999;

		function normalize( n ) {
			if ( isNaN( n ) || n <= 0 ) {
				return 0;
			}
			if ( min && n < min ) {
				return min;
			}
			return Math.min( cap, n );
		}

		// An item in the basket is highlighted and can be removed with one click.
		function syncRow() {
			var chosen = ( parseInt( input.value, 10 ) || 0 ) > 0;

			if ( row ) {
				row.classList.toggle( 'is-selected', chosen );
			}
			if ( removeBtn ) {
				removeBtn.hidden = ! chosen;
			}
		}

		function settle() {
			input.value = normalize( parseInt( input.value, 10 ) );
			syncRow();
		}

		steppers.push( settle );

		box.querySelectorAll( '[data-step]' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				var cur = normalize( parseInt( input.value, 10 ) );
				var next;

				if ( parseInt( btn.getAttribute( 'data-step' ), 10 ) > 0 ) {
					next = cur === 0 ? ( min || 1 ) : cur + 1;
				} else {
					next = ( min && cur <= min ) ? 0 : cur - 1;
				}

				input.value = normalize( next );
				syncRow();
				show( errorEl, '' );
				queueRefresh();
			} );
		} );

		if ( removeBtn ) {
			removeBtn.addEventListener( 'click', function () {
				input.value = 0;
				syncRow();
				show( errorEl, '' );
				queueRefresh();
			} );
		}

		// While typing only the upper limit is enforced, so "12" can be typed on the way to a minimum of 10.
		input.addEventListener( 'input', function () {
			var n = parseInt( input.value, 10 );
			if ( ! isNaN( n ) && n > cap ) {
				input.value = cap;
			}
			syncRow();
			queueRefresh();
		} );

		// When the field is left, the value settles to 0 or into Min..Max.
		input.addEventListener( 'change', function () {
			settle();
			queueRefresh();
		} );

		syncRow();
	} );

	// A browser can bring quantities back (the Back button): show their total at once.
	showEstimate();

	/* ---- review step ---- */

	function selectedStore() {
		var input = form.querySelector( '[data-store-input]' );
		return input ? input.value : '';
	}

	function details() {
		return {
			name: form.elements.name.value.trim(),
			email: form.elements.email.value.trim(),
			phone: form.elements.phone.value.trim(),
			store: prepay ? selectedStore() : '',
			pickup: pickupAt ? pickupAt.value : ''
		};
	}

	function validate( d ) {
		if ( ! d.name ) {
			return cfg.i18n.needName;
		}
		if ( ! /^[^@\s]+@[^@\s]+\.[^@\s]+$/.test( d.email ) ) {
			return cfg.i18n.needEmail;
		}
		if ( d.phone.replace( /\D+/g, '' ).length < 8 ) {
			return cfg.i18n.needPhone;
		}
		if ( prepay && cfg.noStores ) {
			return cfg.i18n.noStores;
		}
		if ( prepay && ! d.store ) {
			return cfg.i18n.needStore;
		}
		return '';
	}

	/* ---- pickup date and time ---- */

	// One field that opens a calendar and the times on the chosen day. The store's opening hours decide which times
	// are offered, so the server lists them and only those can be chosen. The value is kept as YYYY-MM-DDTHH:MM.
	var pickupBtn = root.querySelector( '[data-pickup-open]' );
	var pickupText = root.querySelector( '[data-pickup-text]' );
	var pickupPop = root.querySelector( '[data-pickup-pop]' );
	var pickupDays = root.querySelector( '[data-pickup-days]' );
	var pickupWeek = root.querySelector( '[data-pickup-week]' );
	var pickupMonthEl = root.querySelector( '[data-pickup-month]' );
	var pickupSlotsEl = root.querySelector( '[data-pickup-slots]' );
	var pickupTitle = root.querySelector( '[data-pickup-times-title]' );
	var pickupPrev = root.querySelector( '[data-pickup-prev]' );
	var pickupNext = root.querySelector( '[data-pickup-next]' );
	var pk = { month: null, date: '' };

	function pad( n ) {
		return ( n < 10 ? '0' : '' ) + n;
	}

	function toYmd( d ) {
		return d.getFullYear() + '-' + pad( d.getMonth() + 1 ) + '-' + pad( d.getDate() );
	}

	function fromYmd( s ) {
		var p = s.split( '-' );

		return new Date( parseInt( p[ 0 ], 10 ), parseInt( p[ 1 ], 10 ) - 1, parseInt( p[ 2 ], 10 ) );
	}

	function pickupMin() {
		return ( pickupAt.getAttribute( 'data-min' ) || '' ).slice( 0, 10 );
	}

	function pickupMax() {
		return ( pickupAt.getAttribute( 'data-max' ) || '' ).slice( 0, 10 );
	}

	function dayText( ymd, long ) {
		return fromYmd( ymd ).toLocaleDateString( undefined, long ? { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' } : { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' } );
	}

	// The chosen moment as words, for the review step.
	function pickupLabel( d ) {
		// Today: a day with no time.
		if ( d.pickup.length === 10 ) {
			return dayText( d.pickup, true ) + ' (' + cfg.i18n.pickupAsap + ')';
		}

		var when = new Date( d.pickup );

		return isNaN( when.getTime() ) ? d.pickup : when.toLocaleString( undefined, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', hour: 'numeric', minute: '2-digit' } );
	}

	function setPickupHint( message ) {
		if ( pickupHint ) {
			show( pickupHint, message );
		}
	}

	function setPickupBounds( data ) {
		if ( data.min ) {
			pickupAt.setAttribute( 'data-min', data.min );
		}
		if ( data.max ) {
			pickupAt.setAttribute( 'data-max', data.max );
		}
		if ( data.today ) {
			pickupAt.setAttribute( 'data-today', data.today );
		}
		if ( typeof data.today_ok !== 'undefined' ) {
			pickupAt.setAttribute( 'data-today-ok', data.today_ok ? '1' : '0' );
		}
		if ( data.tz ) {
			root.querySelectorAll( '[data-pickup-tz]' ).forEach( function ( el ) {
				el.textContent = data.tz;
			} );
		}
	}

	// Today in Australia (the store's timezone), not on the visitor's device.
	function pickupToday() {
		return pickupAt.getAttribute( 'data-today' ) || toYmd( new Date() );
	}

	// Today can be booked (with no set time) while the store still has opening time left today.
	function todayOk() {
		return pickupAt.getAttribute( 'data-today-ok' ) === '1';
	}

	// The note under the field for a pickup booked for today. It is no longer shown ("ready as soon as possible, and the
	// store will confirm the time"); the booking itself still works the same, and the field says "Today".
	function setTodayNote( on ) {
		var note = root.querySelector( '[data-pickup-note]' );

		if ( note ) {
			note.textContent = '';
			note.hidden = true;
		}
	}

	function clearPickup() {
		pickupAt.value = '';
		pickupText.textContent = cfg.i18n.pickupChoose;
		pickupBtn.classList.remove( 'has-value' );
		setTodayNote( false );
	}

	function renderCalendar() {
		var month = pk.month;
		var first = new Date( month.getFullYear(), month.getMonth(), 1 );
		var count = new Date( month.getFullYear(), month.getMonth() + 1, 0 ).getDate();
		var lead = ( first.getDay() + 6 ) % 7; // Monday first.
		var min = pickupMin();
		var max = pickupMax();
		var today = pickupToday();
		// The earliest day that can be chosen: today when the store is still open, else the first day with times.
		var low = todayOk() ? today : min;

		pickupMonthEl.textContent = month.toLocaleDateString( undefined, { month: 'long', year: 'numeric' } );

		if ( ! pickupWeek.childNodes.length ) {
			for ( var w = 0; w < 7; w++ ) {
				pickupWeek.appendChild( text( 'span', new Date( 2024, 0, 1 + w ).toLocaleDateString( undefined, { weekday: 'short' } ).slice( 0, 2 ) ) );
			}
		}

		pickupPrev.disabled = !! low && toYmd( first ) <= low.slice( 0, 8 ) + '01';
		pickupNext.disabled = !! max && toYmd( new Date( month.getFullYear(), month.getMonth() + 1, 1 ) ) > max;

		pickupDays.textContent = '';

		for ( var i = 0; i < lead; i++ ) {
			pickupDays.appendChild( text( 'span', '' ) );
		}

		for ( var day = 1; day <= count; day++ ) {
			var ymd = month.getFullYear() + '-' + pad( month.getMonth() + 1 ) + '-' + pad( day );
			var btn = text( 'button', String( day ), 'wqms-pickup__day' );

			btn.type = 'button';
			btn.setAttribute( 'data-date', ymd );
			btn.setAttribute( 'aria-label', dayText( ymd, true ) );

			if ( ( low && ymd < low && ymd !== today ) || ( max && ymd > max ) ) {
				btn.disabled = true;
			}
			if ( ymd === today ) {
				btn.classList.add( 'is-today' );
				// The store is closed for the rest of today: the day can still be clicked, and says why it is not offered.
				btn.classList.toggle( 'is-closed', ! todayOk() );
			}
			if ( ymd === pk.date ) {
				btn.classList.add( 'is-selected' );
				btn.setAttribute( 'aria-pressed', 'true' );
			}

			pickupDays.appendChild( btn );
		}
	}

	function renderSlots( slots, message ) {
		var chosenTime = pickupAt.value && pickupAt.value.slice( 0, 10 ) === pk.date ? pickupAt.value.slice( 11, 16 ) : '';

		pickupSlotsEl.textContent = '';

		if ( ! slots.length ) {
			pickupSlotsEl.appendChild( text( 'p', message || cfg.i18n.pickupChooseDay, 'wqms-pickup__empty' ) );
			return;
		}

		slots.forEach( function ( slot ) {
			var btn = text( 'button', slot.label, 'wqms-pickup__slot' );

			btn.type = 'button';
			btn.setAttribute( 'data-time', slot.value );
			btn.setAttribute( 'data-label', slot.label );

			if ( slot.value === chosenTime ) {
				btn.classList.add( 'is-selected' );
				btn.setAttribute( 'aria-pressed', 'true' );
			}

			pickupSlotsEl.appendChild( btn );
		} );
	}

	// The times offered on a day at the chosen store. Resolves with the server's answer, or null if it is out of date.
	function fetchPickupTimes( date ) {
		var mine = ++pickupSeq;

		return post( cfg.pickup.action, { store: prepay ? selectedStore() : '', date: date } ).then( function ( res ) {
			if ( mine !== pickupSeq || ! res || ! res.success ) {
				return null;
			}

			setPickupBounds( res.data );

			return res.data;
		} );
	}

	function selectDay( date ) {
		pk.date = date;
		pickupTitle.textContent = cfg.i18n.pickupTimesOn.replace( '%s', dayText( date, false ) );
		pickupSlotsEl.textContent = '';
		pickupSlotsEl.appendChild( text( 'p', cfg.i18n.pickupLoading, 'wqms-pickup__empty' ) );
		renderCalendar();

		fetchPickupTimes( date ).then( function ( data ) {
			if ( data && pk.date === date ) {
				// Today has no times to choose: it is picked as it stands, "as soon as possible".
				if ( data.day_only ) {
					choosePickupDay( date );
					return;
				}

				renderSlots( data.slots, data.message );
				renderCalendar();
			}
		} ).catch( function () {
			renderSlots( [], cfg.i18n.failed );
		} );
	}

	function choosePickup( time, label ) {
		pickupAt.value = pk.date + 'T' + time;
		pickupText.textContent = dayText( pk.date, false ) + ' · ' + label;
		pickupBtn.classList.add( 'has-value' );
		setTodayNote( false );
		show( errorEl, '' );
		setPickupHint( '' );
		closePickup();
	}

	// Today: only the day is kept (YYYY-MM-DD). There is no time to pick.
	function choosePickupDay( date ) {
		pickupAt.value = date;
		pickupText.textContent = cfg.i18n.pickupToday + ' · ' + dayText( date, false );
		pickupBtn.classList.add( 'has-value' );
		setTodayNote( true );
		show( errorEl, '' );
		setPickupHint( '' );
		closePickup();
	}

	function openPickup() {
		var base = pickupAt.value ? pickupAt.value.slice( 0, 10 ) : ( todayOk() ? pickupToday() : ( pickupMin() || pickupToday() ) );

		pk.month = fromYmd( base );
		pk.month.setDate( 1 );
		pk.date = pickupAt.value ? pickupAt.value.slice( 0, 10 ) : '';

		pickupPop.hidden = false;
		pickupBtn.setAttribute( 'aria-expanded', 'true' );
		renderCalendar();

		if ( pk.date && pickupAt.value.length === 10 ) {
			// Booked for today: there are no times to show.
			pickupTitle.textContent = dayText( pk.date, false );
			pickupSlotsEl.textContent = '';
		} else if ( pk.date ) {
			selectDay( pk.date );
		} else {
			pickupTitle.textContent = cfg.i18n.pickupChooseDay;
			pickupSlotsEl.textContent = '';
		}
	}

	function closePickup() {
		pickupPop.hidden = true;
		pickupBtn.setAttribute( 'aria-expanded', 'false' );
	}

	// The store changed: its opening hours and timezone decide the times, so check the chosen one still stands.
	function checkPickup() {
		if ( ! pickupAt || ! cfg.pickup ) {
			return;
		}

		var value = pickupAt.value;

		fetchPickupTimes( value ? value.slice( 0, 10 ) : '' ).then( function ( data ) {
			if ( ! data ) {
				return;
			}

			if ( ! value ) {
				// Nothing chosen yet: start on today (no time) while the store is open.
				if ( ! pickupAt.value && data.today_ok ) {
					choosePickupDay( data.today || pickupToday() );
				}
				return;
			}

			var offered = value.length === 10 ? !! data.day_only : data.slots.some( function ( slot ) {
				return slot.value === value.slice( 11, 16 );
			} );

			if ( ! offered && pickupAt.value === value ) {
				clearPickup();
				setPickupHint( value.length === 10 ? cfg.i18n.pickupTodayShut : cfg.i18n.pickupStoreChanged );
			}
		} ).catch( function () {} );
	}

	if ( pickupAt && pickupBtn && pickupPop && cfg.pickup ) {
		pickupBtn.addEventListener( 'click', function () {
			if ( pickupPop.hidden ) {
				openPickup();
			} else {
				closePickup();
			}
		} );

		pickupPrev.addEventListener( 'click', function () {
			pk.month = new Date( pk.month.getFullYear(), pk.month.getMonth() - 1, 1 );
			renderCalendar();
		} );

		pickupNext.addEventListener( 'click', function () {
			pk.month = new Date( pk.month.getFullYear(), pk.month.getMonth() + 1, 1 );
			renderCalendar();
		} );

		// Today: straight to today's date, with no time. If the store is closed for the rest of today, it says so.
		var pickupTodayBtn = root.querySelector( '[data-pickup-today]' );

		if ( pickupTodayBtn ) {
			pickupTodayBtn.addEventListener( 'click', function () {
				pk.month = fromYmd( pickupToday() );
				pk.month.setDate( 1 );
				selectDay( pickupToday() );
			} );
		}

		pickupDays.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest ? e.target.closest( '[data-date]' ) : null;

			if ( btn && ! btn.disabled ) {
				selectDay( btn.getAttribute( 'data-date' ) );
			}
		} );

		pickupSlotsEl.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest ? e.target.closest( '[data-time]' ) : null;

			if ( btn ) {
				choosePickup( btn.getAttribute( 'data-time' ), btn.getAttribute( 'data-label' ) );
			}
		} );

		// A click outside the picker closes it. The path is read as the click happens: choosing a day redraws the
		// calendar, so the clicked button may no longer be in the page by the time this runs.
		var pickupBox = root.querySelector( '[data-pickup-picker]' );

		document.addEventListener( 'click', function ( e ) {
			var path = e.composedPath ? e.composedPath() : [];
			var inside = path.indexOf( pickupBox ) !== -1 || ( e.target.closest && !! e.target.closest( '[data-pickup-picker]' ) );

			if ( ! pickupPop.hidden && ! inside ) {
				closePickup();
			}
		} );

		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && ! pickupPop.hidden ) {
				closePickup();
				pickupBtn.focus();
			}
		} );

		// Start on today (no time) while the store is open; the store's own answer follows and corrects it.
		if ( ! pickupAt.value && todayOk() ) {
			choosePickupDay( pickupToday() );
		}

		// Set the earliest and latest day for the starting store.
		checkPickup();
	}

	// Whether the review needs the upfront-payment consent: the prepay journey, for an order that is not paid in full at once.
	function consentRequired() {
		return !! ( prepay && quote && quote.prepay && ! quote.prepay.full && quote.prepay.upfront > 0 && cfg.i18n.consent );
	}

	function renderReview() {
		var d = details();
		var dl = modal.querySelector( '[data-details]' );
		var body = modal.querySelector( '[data-lines]' );
		var sums = modal.querySelector( '[data-sums]' );

		dl.textContent = '';
		var rows = [ [ cfg.i18n.fullName, d.name ], [ cfg.i18n.email, d.email ], [ cfg.i18n.phone, d.phone ] ];

		if ( prepay && cfg.stores && cfg.stores[ d.store ] ) {
			rows.push( [ cfg.i18n.pickupStore, cfg.stores[ d.store ].name + ( cfg.stores[ d.store ].address ? ' — ' + cfg.stores[ d.store ].address : '' ) ] );
		}

		if ( d.pickup ) {
			rows.push( [ cfg.i18n.pickupTime, pickupLabel( d ) ] );
		}

		rows.forEach( function ( row ) {
			dl.appendChild( text( 'dt', row[ 0 ] ) );
			dl.appendChild( text( 'dd', row[ 1 ] ) );
		} );

		body.textContent = '';
		quote.lines.forEach( function ( line ) {
			var tr = document.createElement( 'tr' );
			var first = document.createElement( 'td' );
			var product = document.createElement( 'div' );

			product.className = 'wqms-catering__product';

			if ( line.image ) {
				var img = document.createElement( 'img' );
				img.src = line.image;
				img.alt = '';
				product.appendChild( img );
			}
			product.appendChild( text( 'span', line.name ) );
			first.appendChild( product );
			tr.appendChild( first );
			tr.appendChild( text( 'td', line.price_fmt ) );
			tr.appendChild( text( 'td', String( line.qty ) ) );
			tr.appendChild( text( 'td', line.line_fmt, 'wqms-catering__strong' ) );
			body.appendChild( tr );
		} );

		sums.textContent = '';
		var sumRows = [ [ cfg.i18n.subtotal, quote.formatted.subtotal ], [ cfg.i18n.gst, quote.formatted.tax ], [ cfg.i18n.estimated, quote.formatted.total, true ] ];

		if ( prepay && quote.prepay ) {
			if ( quote.prepay.full ) {
				// Under the threshold the whole order is paid now: no upfront share and no balance at pickup.
				sumRows.push( [ cfg.i18n.payNowFull, quote.prepay.upfront_fmt, false, 'wqms-catering__sum--due' ] );
			} else {
				sumRows.push( [ cfg.i18n.upfrontNow, quote.prepay.upfront_fmt, false, 'wqms-catering__sum--due' ] );
				sumRows.push( [ cfg.i18n.remainingLater, quote.prepay.remaining_fmt ] );
			}
		}

		sumRows.forEach( function ( row ) {
			var wrap = document.createElement( 'div' );
			if ( row[ 2 ] ) {
				wrap.className = 'wqms-catering__sum--total';
			} else if ( row[ 3 ] ) {
				wrap.className = row[ 3 ];
			}
			wrap.appendChild( text( 'dt', row[ 0 ] ) );
			wrap.appendChild( text( 'dd', row[ 1 ] ) );
			sums.appendChild( wrap );
		} );

		if ( prepay ) {
			// From the threshold up the customer ticks a consent for the upfront payment, and that replaces the note.
			// Under it the whole order is paid now, and the note stays as it was.
			var needConsent = consentRequired();
			var noticeEl = modal.querySelector( '[data-notice]' );
			var consentEl = modal.querySelector( '[data-consent]' );
			var consentBox = modal.querySelector( '[data-consent-input]' );

			modal.querySelector( '[data-deposit]' ).textContent = quote.prepay && quote.prepay.full ? cfg.i18n.prepayNoteFull : cfg.i18n.prepayNote;

			if ( noticeEl ) {
				noticeEl.hidden = needConsent;
			}

			if ( consentEl && consentBox ) {
				// Always unticked when the review opens or the amounts change: the agreement is to these amounts.
				consentBox.checked = false;
				consentEl.classList.remove( 'is-missing' );
				consentEl.hidden = ! needConsent;

				if ( needConsent ) {
					// The wording with the amounts picked out in bold (built from text nodes, nothing is parsed as HTML).
					var consentText = consentEl.querySelector( '[data-consent-text]' );
					var amounts = {
						'%1$s': quote.prepay.upfront_fmt,
						'%2$s': String( quote.prepay.percent ) + '%',
						'%3$s': quote.prepay.remaining_fmt
					};

					consentText.textContent = '';
					cfg.i18n.consent.split( /(%[123]\$s)/ ).forEach( function ( part ) {
						if ( ! part ) {
							return;
						}

						if ( Object.prototype.hasOwnProperty.call( amounts, part ) ) {
							consentText.appendChild( text( part === '%2$s' ? 'span' : 'strong', amounts[ part ] ) );
						} else {
							consentText.appendChild( document.createTextNode( part ) );
						}
					} );
				}
			}
		} else {
			modal.querySelector( '[data-deposit]' ).textContent = quote.total >= cfg.threshold ? cfg.i18n.depositOver : cfg.i18n.depositUnder;
		}
	}

	function openModal() {
		lastFocus = document.activeElement;
		show( modalError, '' );
		modal.hidden = false;
		document.body.classList.add( 'wqms-catering-open' );
		dialog.focus();
	}

	function closeModal() {
		modal.hidden = true;
		document.body.classList.remove( 'wqms-catering-open' );
		if ( lastFocus && lastFocus.focus ) {
			lastFocus.focus();
		}
	}

	var consentInput = modal.querySelector( '[data-consent-input]' );

	if ( consentInput ) {
		consentInput.addEventListener( 'change', function () {
			var wrap = modal.querySelector( '[data-consent]' );

			if ( consentInput.checked ) {
				if ( wrap ) {
					wrap.classList.remove( 'is-missing' );
				}
				show( modalError, '' );
			}
		} );
	}

	form.addEventListener( 'submit', function ( e ) {
		e.preventDefault();

		steppers.forEach( function ( settle ) {
			settle();
		} );

		var d = details();
		var problem = validate( d );

		if ( ! Object.keys( items() ).length ) {
			problem = cfg.i18n.pickItems;
		} else if ( estimate().lines.length && ! estimate().minimum.met ) {
			// Items are in but the total is under the minimum: that comes first, whatever else is still empty.
			show( errorEl, '' );
			updateMinimum( estimate() );
			flashMinimum();
			return;
		}

		if ( problem ) {
			show( errorEl, problem );
			return;
		}

		show( errorEl, '' );
		reviewBtn.disabled = true;

		clearTimeout( timer );
		refresh().then( function ( q ) {
			reviewBtn.disabled = false;
			if ( ! q || ! q.lines.length ) {
				show( errorEl, cfg.i18n.failed );
				return;
			}
			// The minimum-order message lives in its own note (flashed below); the rest go in the error box.
			var others = ( q.problems || [] ).filter( function ( p ) {
				return ! ( q.minimum && q.minimum.message && p === q.minimum.message );
			} );
			if ( others.length ) {
				show( errorEl, others.join( ' ' ) );
				return;
			}
			if ( q.minimum && ! q.minimum.met ) {
				updateMinimum( q );
				flashMinimum();
				return;
			}
			renderReview();
			openModal();
		} );
	} );

	modal.querySelectorAll( '[data-close]' ).forEach( function ( el ) {
		el.addEventListener( 'click', closeModal );
	} );

	modal.addEventListener( 'click', function ( e ) {
		if ( e.target === modal ) {
			closeModal();
		}
	} );

	document.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Escape' && ! modal.hidden ) {
			closeModal();
		}
	} );

	/* ---- pickup store (prepay journey) ---- */

	if ( prepay ) {
		// The button now leads to payment, not to a request that waits for review.
		submitBtn.textContent = cfg.i18n.submit + ' →';

		// The store card is the whole control: clicking it (or Enter / Space on it) opens the store chooser.
		var chooseBtn = root.querySelector( '[data-store-choose]' );
		var storeInput = root.querySelector( '[data-store-input]' );
		var storeSummary = chooseBtn;

		// Show the chosen store, and keep its ID in the hidden field the form submits.
		var setStore = function ( id ) {
			var store = cfg.stores && cfg.stores[ id ];

			if ( ! store || ! storeInput ) {
				return;
			}

			storeInput.value = id;
			storeSummary.querySelector( '[data-store-name]' ).textContent = store.name;
			storeSummary.querySelector( '[data-store-address]' ).textContent = store.address || '';
			storeSummary.querySelector( '[data-store-address]' ).title = store.address || '';
			storeSummary.classList.remove( 'is-empty' );
			show( errorEl, '' );

			// The store's opening hours and timezone decide which pickup times are offered.
			checkPickup();
		};

		// The site's own store popup does the choosing (cards, hours, postcode search). It hands the pick
		// back here and does not change the store the customer is browsing.
		if ( chooseBtn ) {
			chooseBtn.addEventListener( 'click', function () {
				var opened = window.WQMSStoreChooser && window.WQMSStoreChooser.open( {
					allowed: cfg.allowedStores || null,
					selected: storeInput ? storeInput.value : '',
					title: cfg.i18n.chooserTitle,
					intro: cfg.i18n.chooserIntro,
					onSelect: setStore
				} );

				if ( ! opened ) {
					show( errorEl, cfg.i18n.chooserMissing );
				}
			} );

			chooseBtn.addEventListener( 'keydown', function ( e ) {
				if ( 'Enter' === e.key || ' ' === e.key ) {
					e.preventDefault();
					chooseBtn.click();
				}
			} );
		}
	}

	/* ---- submit ---- */

	submitBtn.addEventListener( 'click', function () {
		var d = details();
		var label = submitBtn.textContent;
		var consentBox = modal.querySelector( '[data-consent-input]' );
		var consentEl = modal.querySelector( '[data-consent]' );

		// Without the consent the order does not go on (the server checks this too).
		if ( consentRequired() && ! ( consentBox && consentBox.checked ) ) {
			show( modalError, cfg.i18n.consentNeeded );
			if ( consentEl ) {
				consentEl.classList.add( 'is-missing' );
			}
			if ( consentBox ) {
				consentBox.focus();
			}
			return;
		}

		submitBtn.disabled = true;
		submitBtn.textContent = cfg.i18n.submitting;
		show( modalError, '' );

		var data = {
			items: items(),
			name: d.name,
			email: d.email,
			phone: d.phone,
			expected: quote.total,
			website: form.elements.website.value
		};

		if ( prepay ) {
			data.store = d.store;
		}

		if ( consentRequired() ) {
			data.consent = '1';
		}

		if ( pickupAt ) {
			data.pickup_date = d.pickup.slice( 0, 10 );
			data.pickup_time = d.pickup.slice( 11, 16 );
		}

		post( 'wqms_catering_submit', data ).then( function ( res ) {
			submitBtn.disabled = false;
			submitBtn.textContent = label;

			if ( ! res || ! res.success ) {
				show( modalError, ( res && res.data && res.data.message ) || cfg.i18n.failed );
				return;
			}

			if ( res.data.changed ) {
				quote = res.data.quote;
				totalEl.textContent = quote.formatted.total;
				renderReview();
				show( modalError, cfg.i18n.changed );
				return;
			}

			// Prepay: the order is waiting for its upfront payment, so go straight to the pay page.
			if ( res.data.pay_url ) {
				submitBtn.disabled = true;
				submitBtn.textContent = cfg.i18n.redirecting || '';
				window.location.assign( res.data.pay_url );
				return;
			}

			closeModal();
			form.hidden = true;
			var done = root.querySelector( '[data-done]' );
			root.querySelector( '[data-reference]' ).textContent = res.data.reference || '';
			done.hidden = false;
			done.focus();
		} ).catch( function () {
			submitBtn.disabled = false;
			submitBtn.textContent = label;
			show( modalError, cfg.i18n.failed );
		} );
	} );
}() );
