<?php
/**
 * Square invoices for catering: the admin page (overview per store, orders needing attention, backfill).
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce > Square invoices. Shown only while catering invoices are switched on.
 *
 * It answers four questions for the people running the stores:
 *  - is each store ready (switched on, connected, holding the invoice permissions)?
 *  - how many invoices does each store have, and in what state?
 *  - which open catering orders have no invoice yet, and which need attention (a failed invoice)?
 *  - can the open orders that were placed before the feature was switched on be given an invoice (backfill)?
 *
 * Nothing here changes an order by itself: the two buttons queue the same jobs the automatic flow uses.
 */
class WQMS_Invoice_Admin {

	/** Page slug. */
	const PAGE = 'wqms-square-invoices';

	/** admin-post actions. */
	const ACTION_BACKFILL = 'wqms_invoice_backfill';
	const ACTION_CHECK    = 'wqms_invoice_check';

	/** How many orders one click of "Create invoices" handles. */
	const BATCH = 25;

	/** Seconds between the jobs of one click, so Square is not hit all at once. */
	const SPACING = 5;

	/** The statuses of an order that is in progress: Preparing and Ready. */
	const OPEN_STATUSES = array( 'processing', 'prepared' );

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_page' ), 30 );
		add_action( 'admin_post_' . self::ACTION_BACKFILL, array( __CLASS__, 'handle_backfill' ) );
		add_action( 'admin_post_' . self::ACTION_CHECK, array( __CLASS__, 'handle_check' ) );
	}

	/**
	 * Add the page, only while invoices are on.
	 *
	 * @return void
	 */
	public static function add_page() {
		if ( ! WQMS_Square_Invoice::is_enabled() ) {
			return;
		}

		add_submenu_page(
			'woocommerce',
			__( 'Square invoices', 'woocommerce-square-multi-store' ),
			__( 'Square invoices', 'woocommerce-square-multi-store' ),
			'manage_woocommerce',
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	/* ---------------------------------------------------------------------
	 * What there is to do
	 * ------------------------------------------------------------------ */

	/**
	 * The open catering orders that should have an invoice and do not, and are already in Square.
	 *
	 * Preparing and Ready orders only (what is still waiting for approval or payment is not in Square yet and is not
	 * invoiced). Oldest first.
	 *
	 * @param bool $in_square true: only those already in Square (they can be invoiced now); false: only those not in Square yet.
	 * @return int[] Order ids.
	 */
	public static function waiting( $in_square = true ) {
		$ids = wc_get_orders(
			array(
				'limit'      => 500,
				'status'     => self::OPEN_STATUSES,
				'return'     => 'ids',
				'orderby'    => 'date',
				'order'      => 'ASC',
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'   => WQMS_Catering::META_FLAG,
						'value' => 'yes',
					),
					array(
						'key'     => WQMS_Square_Invoice::META_ID,
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);

		$out = array();

		foreach ( $ids as $id ) {
			$order = wc_get_order( $id );

			if ( ! $order instanceof WC_Order || ! WQMS_Square_Invoice::should_invoice( $order ) ) {
				continue;
			}

			if ( $in_square === ( '' !== (string) $order->get_meta( WQMS_Order_Sync::META_ORDER_ID, true ) ) ) {
				$out[] = (int) $id;
			}
		}

		return $out;
	}

	/**
	 * Queue the invoice job for the orders that are waiting, a batch at a time, spaced out.
	 *
	 * Orders of a store that cannot make invoices right now (not connected, or without the invoice permissions) are left
	 * alone, and counted, instead of being made to fail one by one.
	 *
	 * @param int $limit Orders to handle.
	 * @return array queued, blocked (store not ready), left (still waiting after this batch).
	 */
	public static function backfill( $limit = self::BATCH ) {
		$ids     = self::waiting( true );
		$ready   = array();
		$queued  = 0;
		$blocked = 0;
		$left    = 0;

		foreach ( $ids as $id ) {
			$order = wc_get_order( $id );

			if ( ! $order instanceof WC_Order ) {
				continue;
			}

			$store = (string) $order->get_meta( '_wqms_store_id', true );

			if ( ! array_key_exists( $store, $ready ) ) {
				$ready[ $store ] = WQMS_Square_Invoice::store_ready( $store );
			}

			if ( ! $ready[ $store ] ) {
				$blocked++;

				continue;
			}

			if ( $queued >= $limit ) {
				$left++;

				continue;
			}

			if ( WQMS_Square_Invoice::maybe_queue( $id, $queued * self::SPACING ) ) {
				$queued++;
			}
		}

		return array(
			'queued'  => $queued,
			'blocked' => $blocked,
			'left'    => $left,
		);
	}

	/**
	 * What the page shows.
	 *
	 * @return array stores (per store: counts), invoices (newest 50 rows), attention (rows), waiting (rows), not_in_square (count).
	 */
	public static function overview() {
		$stores  = array();
		$invoice_ids = wc_get_orders(
			array(
				'limit'      => 500,
				'status'     => 'any',
				'return'     => 'ids',
				'orderby'    => 'date',
				'order'      => 'DESC',
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => WQMS_Square_Invoice::META_ID,
						'compare' => 'EXISTS',
					),
				),
			)
		);

		foreach ( WQMS_Store::get_stores() as $id => $store ) {
			$stores[ $id ] = array(
				'name'     => (string) $store['name'],
				'on'       => WQMS_Square_Invoice::store_enabled( $store ),
				'connected' => WQMS_Store::is_connected( $store ),
				'missing'  => WQMS_Square_Invoice::store_enabled( $store ) && WQMS_Store::is_connected( $store ) ? WQMS_Square_Invoice::missing_scopes( $store ) : array(),
				'counts'   => array(),
				'waiting'  => 0,
			);
		}

		$rows = array();

		foreach ( $invoice_ids as $order_id ) {
			$order = wc_get_order( $order_id );

			if ( ! $order instanceof WC_Order ) {
				continue;
			}

			$store_id = (string) $order->get_meta( '_wqms_store_id', true );
			$status   = WQMS_Square_Invoice::status( $order );

			if ( isset( $stores[ $store_id ] ) ) {
				$stores[ $store_id ]['counts'][ $status ] = ( $stores[ $store_id ]['counts'][ $status ] ?? 0 ) + 1;
			}

			if ( count( $rows ) < 50 ) {
				$rows[] = self::row( $order );
			}
		}

		$waiting_rows = array();

		foreach ( self::waiting( true ) as $order_id ) {
			$order = wc_get_order( $order_id );

			if ( $order instanceof WC_Order ) {
				$store_id = (string) $order->get_meta( '_wqms_store_id', true );

				if ( isset( $stores[ $store_id ] ) ) {
					$stores[ $store_id ]['waiting']++;
				}

				if ( count( $waiting_rows ) < 50 ) {
					$waiting_rows[] = self::row( $order );
				}
			}
		}

		// An invoice that failed to be made: the reason is on the order.
		$attention = array();
		$failed    = wc_get_orders(
			array(
				'limit'      => 50,
				'status'     => 'any',
				'return'     => 'ids',
				'orderby'    => 'date',
				'order'      => 'DESC',
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => WQMS_Square_Invoice::META_ERROR,
						'compare' => 'EXISTS',
					),
				),
			)
		);

		foreach ( $failed as $order_id ) {
			$order = wc_get_order( $order_id );

			if ( $order instanceof WC_Order && '' !== (string) $order->get_meta( WQMS_Square_Invoice::META_ERROR, true ) ) {
				$attention[] = self::row( $order );
			}
		}

		return array(
			'stores'        => $stores,
			'invoices'      => $rows,
			'attention'     => $attention,
			'waiting'       => $waiting_rows,
			'not_in_square' => count( self::waiting( false ) ),
		);
	}

	/**
	 * One order as a table row.
	 *
	 * @param WC_Order $order Order.
	 * @return array
	 */
	private static function row( WC_Order $order ) {
		$store = WQMS_Store::get_store( (string) $order->get_meta( '_wqms_store_id', true ) );

		return array(
			'id'      => $order->get_id(),
			'number'  => (string) $order->get_order_number(),
			'edit'    => $order->get_edit_order_url(),
			'store'   => $store ? (string) $store['name'] : '',
			'pickup'  => WQMS_Catering_Pickup::label( $order, false ),
			'status'  => wc_get_order_status_name( $order->get_status() ),
			'owed'    => WQMS_Catering_Payment::remaining( $order ),
			'invoice' => (string) $order->get_meta( WQMS_Square_Invoice::META_NUMBER, true ),
			'state'   => WQMS_Square_Invoice::status_label( WQMS_Square_Invoice::status( $order ) ),
			'url'     => WQMS_Square_Invoice::payment_page( $order ),
			'error'   => (string) $order->get_meta( WQMS_Square_Invoice::META_ERROR, true ),
			'currency' => $order->get_currency(),
		);
	}

	/* ---------------------------------------------------------------------
	 * Buttons
	 * ------------------------------------------------------------------ */

	/**
	 * "Create invoices for these orders".
	 *
	 * @return void
	 */
	public static function handle_backfill() {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! WQMS_Square_Invoice::is_enabled() ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'woocommerce-square-multi-store' ) );
		}

		check_admin_referer( self::ACTION_BACKFILL );

		$result = self::backfill();

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => self::PAGE,
					'done'    => 'backfill',
					'queued'  => $result['queued'],
					'blocked' => $result['blocked'],
					'left'    => $result['left'],
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * "Check unpaid invoices now".
	 *
	 * @return void
	 */
	public static function handle_check() {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! WQMS_Square_Invoice::is_enabled() ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'woocommerce-square-multi-store' ) );
		}

		check_admin_referer( self::ACTION_CHECK );

		$queued = WQMS_Square_Invoice::poll();

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'   => self::PAGE,
					'done'   => 'check',
					'queued' => $queued,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/* ---------------------------------------------------------------------
	 * The page
	 * ------------------------------------------------------------------ */

	/**
	 * Draw the page.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$data = self::overview();
		$done = isset( $_GET['done'] ) ? sanitize_key( wp_unslash( $_GET['done'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$num  = static function ( $key ) {
			return isset( $_GET[ $key ] ) ? absint( $_GET[ $key ] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		};
		$cols = array( 'UNPAID', 'PARTIALLY_PAID', 'PAID', 'CANCELED' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Square invoices', 'woocommerce-square-multi-store' ); ?></h1>
			<p><?php esc_html_e( 'Each catering order that still owes a balance has a Square invoice, so the stores find it in Square under Payments and invoices > Invoices. Square sends the customer nothing.', 'woocommerce-square-multi-store' ); ?></p>

			<?php if ( 'backfill' === $done ) : ?>
				<div class="notice notice-success is-dismissible"><p>
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: orders queued, 2: orders of stores that cannot make invoices, 3: orders still waiting. */
							__( '%1$d order(s) are being given an invoice (one every few seconds). %2$d were left alone because their store is not ready. %3$d more are still waiting: click again after a minute.', 'woocommerce-square-multi-store' ),
							$num( 'queued' ),
							$num( 'blocked' ),
							$num( 'left' )
						)
					);
					?>
				</p></div>
			<?php elseif ( 'check' === $done ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php echo esc_html( sprintf( /* translators: %d: number of invoices. */ __( 'Square is being asked about %d unpaid invoice(s). Reload this page in a minute.', 'woocommerce-square-multi-store' ), $num( 'queued' ) ) ); ?></p></div>
			<?php endif; ?>

			<h2><?php esc_html_e( 'Stores', 'woocommerce-square-multi-store' ); ?></h2>
			<table class="widefat striped" style="max-width:1100px">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Store', 'woocommerce-square-multi-store' ); ?></th>
						<th><?php esc_html_e( 'Ready', 'woocommerce-square-multi-store' ); ?></th>
						<?php foreach ( $cols as $col ) : ?>
							<th><?php echo esc_html( WQMS_Square_Invoice::status_label( $col ) ); ?></th>
						<?php endforeach; ?>
						<th><?php esc_html_e( 'Waiting for an invoice', 'woocommerce-square-multi-store' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $data['stores'] as $store ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $store['name'] ); ?></strong></td>
							<td>
								<?php
								if ( ! $store['on'] ) {
									echo '<span style="opacity:.7">' . esc_html__( 'Off for this store', 'woocommerce-square-multi-store' ) . '</span>';
								} elseif ( ! $store['connected'] ) {
									echo '<span style="color:#b32d2e">' . esc_html__( 'Not connected to Square', 'woocommerce-square-multi-store' ) . '</span>';
								} elseif ( null === $store['missing'] ) {
									echo '<span style="color:#996800">' . esc_html__( 'Could not ask Square', 'woocommerce-square-multi-store' ) . '</span>';
								} elseif ( $store['missing'] ) {
									echo '<span style="color:#b32d2e">' . esc_html( sprintf( /* translators: %s: permissions. */ __( 'Reconnect to Square: missing %s', 'woocommerce-square-multi-store' ), implode( ', ', $store['missing'] ) ) ) . '</span>';
								} else {
									echo '<span style="color:#1d7a3a">&#10003; ' . esc_html__( 'Ready', 'woocommerce-square-multi-store' ) . '</span>';
								}
								?>
							</td>
							<?php foreach ( $cols as $col ) : ?>
								<td><?php echo esc_html( (string) ( $store['counts'][ $col ] ?? 0 ) ); ?></td>
							<?php endforeach; ?>
							<td><?php echo esc_html( (string) $store['waiting'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<div style="margin-top:14px">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-right:12px">
					<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION_CHECK ); ?>">
					<?php wp_nonce_field( self::ACTION_CHECK ); ?>
					<?php submit_button( __( 'Check unpaid invoices now', 'woocommerce-square-multi-store' ), 'secondary', 'submit', false ); ?>
				</form>
				<span class="description"><?php esc_html_e( 'Asks Square about every unpaid invoice (this also happens by itself every 15 minutes, and when Square sends a notice).', 'woocommerce-square-multi-store' ); ?></span>
			</div>

			<h2><?php esc_html_e( 'Open orders waiting for an invoice', 'woocommerce-square-multi-store' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Preparing and Ready catering orders that owe a balance, are already in Square and have no invoice. New orders get theirs by themselves; these were placed before invoices were switched on (or their first try failed).', 'woocommerce-square-multi-store' ); ?></p>
			<?php if ( $data['not_in_square'] ) : ?>
				<div class="notice notice-warning inline"><p><?php echo esc_html( sprintf( /* translators: %d: number of orders. */ _n( '%d more order is not in Square yet. It gets its invoice as soon as it is sent to Square (use "Sync order to Square" on the order).', '%d more orders are not in Square yet. They get their invoice as soon as they are sent to Square (use "Sync order to Square" on the order).', $data['not_in_square'], 'woocommerce-square-multi-store' ), $data['not_in_square'] ) ); ?></p></div>
			<?php endif; ?>
			<?php self::render_rows( $data['waiting'], false ); ?>
			<?php if ( $data['waiting'] ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:10px">
					<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION_BACKFILL ); ?>">
					<?php wp_nonce_field( self::ACTION_BACKFILL ); ?>
					<?php submit_button( sprintf( /* translators: %d: batch size. */ __( 'Create invoices for these orders (up to %d at a time)', 'woocommerce-square-multi-store' ), self::BATCH ), 'primary', 'submit', false ); ?>
				</form>
			<?php endif; ?>

			<?php if ( $data['attention'] ) : ?>
				<h2><?php esc_html_e( 'Needs attention', 'woocommerce-square-multi-store' ); ?></h2>
				<p class="description"><?php esc_html_e( 'An invoice that could not be made or kept up to date. Open the order and use "Create Square invoice", "Re-issue Square invoice" or "Refresh Square invoice" in the order actions once the reason is fixed.', 'woocommerce-square-multi-store' ); ?></p>
				<?php self::render_rows( $data['attention'], true ); ?>
			<?php endif; ?>

			<h2><?php esc_html_e( 'Latest invoices', 'woocommerce-square-multi-store' ); ?></h2>
			<?php self::render_rows( $data['invoices'], false ); ?>
		</div>
		<?php
	}

	/**
	 * A table of orders.
	 *
	 * @param array $rows         Rows from row().
	 * @param bool  $show_reason  Whether to show the failure reason.
	 * @return void
	 */
	private static function render_rows( array $rows, $show_reason ) {
		if ( ! $rows ) {
			echo '<p><em>' . esc_html__( 'Nothing here.', 'woocommerce-square-multi-store' ) . '</em></p>';

			return;
		}
		?>
		<table class="widefat striped" style="max-width:1100px">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Order', 'woocommerce-square-multi-store' ); ?></th>
					<th><?php esc_html_e( 'Store', 'woocommerce-square-multi-store' ); ?></th>
					<th><?php esc_html_e( 'Pickup', 'woocommerce-square-multi-store' ); ?></th>
					<th><?php esc_html_e( 'Order status', 'woocommerce-square-multi-store' ); ?></th>
					<th><?php esc_html_e( 'Still owed', 'woocommerce-square-multi-store' ); ?></th>
					<th><?php esc_html_e( 'Invoice', 'woocommerce-square-multi-store' ); ?></th>
					<?php if ( $show_reason ) : ?>
						<th><?php esc_html_e( 'Reason', 'woocommerce-square-multi-store' ); ?></th>
					<?php endif; ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td><a href="<?php echo esc_url( $row['edit'] ); ?>">#<?php echo esc_html( $row['number'] ); ?></a></td>
						<td><?php echo esc_html( $row['store'] ); ?></td>
						<td><?php echo esc_html( $row['pickup'] ); ?></td>
						<td><?php echo esc_html( $row['status'] ); ?></td>
						<td><?php echo wp_kses_post( wc_price( $row['owed'], array( 'currency' => $row['currency'] ) ) ); ?></td>
						<td>
							<?php if ( '' !== $row['invoice'] ) : ?>
								<?php echo esc_html( $row['invoice'] ); ?> &mdash; <?php echo esc_html( $row['state'] ); ?>
								<?php if ( '' !== $row['url'] ) : ?>
									<a href="<?php echo esc_url( $row['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Payment page', 'woocommerce-square-multi-store' ); ?></a>
								<?php endif; ?>
							<?php else : ?>
								&mdash;
							<?php endif; ?>
						</td>
						<?php if ( $show_reason ) : ?>
							<td><?php echo esc_html( mb_substr( $row['error'], 0, 220 ) ); ?></td>
						<?php endif; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}
}
