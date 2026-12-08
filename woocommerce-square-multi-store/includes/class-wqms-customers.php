<?php
/**
 * Read-only, store-scoped customer list.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * A dedicated screen showing who has ordered from a store, derived entirely
 * from orders rather than from WordPress user accounts.
 *
 * Deliberately not the native WooCommerce Customers report or the WordPress
 * Users screen: neither can represent a guest checkout, which has no WP_User
 * row at all, and scoping either of them to one store would mean bending a
 * screen built for a different job rather than reusing it. This one derives
 * everything from `_wqms_store_id` on the order, the same authoritative
 * field WQMS_Roles already uses to scope the order list itself.
 *
 * Read-only by design: no edit, delete or account-management action exists
 * here, and none is planned.
 */
class WQMS_Customers {

	/** Menu and page slug. */
	const PAGE = 'wqms-store-customers';

	/** Customers shown per page. */
	const PER_PAGE = 20;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
	}

	/**
	 * Register the menu entry.
	 *
	 * Gated on the same capability as "My Store" ( wqms_manage_own_store ),
	 * which both a Store Owner and an Administrator hold, so one screen and
	 * one render path serve both: get_context_store() decides how much of
	 * it either of them actually sees.
	 *
	 * @return void
	 */
	public static function register_menu() {
		add_menu_page(
			__( 'Store Customers', 'woocommerce-square-multi-store' ),
			__( 'Store Customers', 'woocommerce-square-multi-store' ),
			WQMS_Roles::CAPABILITY,
			self::PAGE,
			array( __CLASS__, 'render_page' ),
			'dashicons-groups',
			57
		);
	}

	/**
	 * Which store's customers to show.
	 *
	 * A Store Owner is always pinned to their own store, enforced here
	 * server-side rather than left to whatever a filter control submits, so
	 * a crafted request cannot widen it. An Administrator sees every store's
	 * customers by default (an empty string means "all"), narrowed only by
	 * their own choice of filter.
	 *
	 * @return string Store ID, or an empty string for "every store".
	 */
	private static function get_context_store() {
		$assigned = WQMS_Roles::get_current_store();

		if ( '' !== $assigned ) {
			return $assigned;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return '';
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter selection.
		$requested = isset( $_GET['wqms_store'] ) ? WQMS_Store::sanitize_store_id( wp_unslash( $_GET['wqms_store'] ) ) : '';

		if ( '' !== $requested && null !== WQMS_Store::get_store( $requested ) ) {
			return $requested;
		}

		return '';
	}

	/**
	 * Render the screen.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( WQMS_Roles::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'woocommerce-square-multi-store' ), 403 );
		}

		$is_store_owner = WQMS_Roles::current_user_is_store_owner();
		$store_id       = self::get_context_store();

		if ( $is_store_owner && '' === $store_id ) {
			echo '<div class="wrap wqms-store-customers">';
			echo '<h1>' . esc_html__( 'Store Customers', 'woocommerce-square-multi-store' ) . '</h1>';
			echo '<div class="notice notice-error"><p>';
			esc_html_e( 'You are not assigned to a pickup store yet. Ask an administrator to assign one.', 'woocommerce-square-multi-store' );
			echo '</p></div></div>';

			return;
		}

		echo '<div class="wrap wqms-store-customers">';
		echo '<h1>' . esc_html__( 'Store Customers', 'woocommerce-square-multi-store' ) . '</h1>';
		echo '<p class="description">' . esc_html__( 'Everyone who has placed an order, drawn from the orders themselves so guest checkouts are included alongside registered accounts. Read-only.', 'woocommerce-square-multi-store' ) . '</p>';

		if ( ! $is_store_owner ) {
			self::render_store_filter( $store_id );
		}

		self::render_customer_table( $store_id );

		echo '</div>';
	}

	/**
	 * Let an administrator narrow the list to one store, or see every store.
	 *
	 * @param string $store_id Current filter.
	 * @return void
	 */
	private static function render_store_filter( $store_id ) {
		$stores = WQMS_Store::get_stores();
		?>
		<form method="get" class="wqms-store-switcher">
			<input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE ); ?>" />
			<label for="wqms_customers_store_filter"><?php esc_html_e( 'Store', 'woocommerce-square-multi-store' ); ?></label>
			<select name="wqms_store" id="wqms_customers_store_filter">
				<option value="" <?php selected( '', $store_id ); ?>><?php esc_html_e( 'All stores', 'woocommerce-square-multi-store' ); ?></option>
				<?php foreach ( $stores as $id => $store ) : ?>
					<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $store_id, $id ); ?>><?php echo esc_html( $store['name'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="button"><?php esc_html_e( 'Filter', 'woocommerce-square-multi-store' ); ?></button>
		</form>
		<?php
	}

	/**
	 * Build the customer list for a store, or for every store.
	 *
	 * Every matching order is read once so per-customer order counts and
	 * dates are correct; only the resulting customer rows are paginated for
	 * display, not the underlying order query. On a store with a very large
	 * order history this is the known cost of an always-accurate count over
	 * a paginated one — acceptable for a pickup-store catalogue's scale, and
	 * the same trade-off other simple, direct queries in this plugin already
	 * accept rather than adding a caching layer ahead of an actual need.
	 *
	 * @param string $store_id Store ID, or an empty string for every store.
	 * @return array Customer rows keyed by identity, newest last-order first.
	 */
	private static function build_customer_list( $store_id ) {
		$args = array(
			'limit'   => -1,
			'orderby' => 'date',
			'order'   => 'DESC',
			'return'  => 'objects',
		);

		if ( '' !== $store_id ) {
			$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'     => '_wqms_store_id',
					'value'   => $store_id,
					'compare' => '=',
				),
			);
		}

		$orders    = wc_get_orders( $args );
		$customers = array();

		foreach ( $orders as $order ) {
			if ( ! $order instanceof WC_Order ) {
				continue;
			}

			$email   = $order->get_billing_email();
			$user_id = (int) $order->get_customer_id();

			// Nothing to identify this order's customer by; nothing to list.
			if ( $user_id <= 0 && '' === $email ) {
				continue;
			}

			$key = $user_id > 0 ? 'u' . $user_id : 'e' . strtolower( $email );

			if ( ! isset( $customers[ $key ] ) ) {
				$name = trim( $order->get_formatted_billing_full_name() );

				$customers[ $key ] = array(
					'name'        => '' !== $name ? $name : __( '(no name)', 'woocommerce-square-multi-store' ),
					'email'       => $email,
					'phone'       => $order->get_billing_phone(),
					'user_id'     => $user_id,
					'guest'       => $user_id <= 0,
					'order_count' => 0,
					'last_order'  => null,
					'store_ids'   => array(),
				);
			}

			++$customers[ $key ]['order_count'];

			$date = $order->get_date_created();

			if ( $date && ( ! $customers[ $key ]['last_order'] || $date->getTimestamp() > $customers[ $key ]['last_order']->getTimestamp() ) ) {
				$customers[ $key ]['last_order'] = $date;
			}

			$order_store = (string) $order->get_meta( '_wqms_store_id', true );

			if ( '' !== $order_store && ! in_array( $order_store, $customers[ $key ]['store_ids'], true ) ) {
				$customers[ $key ]['store_ids'][] = $order_store;
			}
		}

		uasort(
			$customers,
			static function ( $a, $b ) {
				if ( ! $a['last_order'] || ! $b['last_order'] ) {
					return $a['last_order'] ? -1 : 1;
				}

				return $b['last_order']->getTimestamp() <=> $a['last_order']->getTimestamp();
			}
		);

		return $customers;
	}

	/**
	 * Render the customer table.
	 *
	 * @param string $store_id Store ID, or an empty string for every store.
	 * @return void
	 */
	private static function render_customer_table( $store_id ) {
		$customers = self::build_customer_list( $store_id );
		$total     = count( $customers );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only paging.
		$paged = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$page  = array_slice( $customers, ( $paged - 1 ) * self::PER_PAGE, self::PER_PAGE, true );
		$stores = WQMS_Store::get_stores();
		$show_store_column = '' === $store_id;
		?>
		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Name', 'woocommerce-square-multi-store' ); ?></th>
					<th><?php esc_html_e( 'Email', 'woocommerce-square-multi-store' ); ?></th>
					<th><?php esc_html_e( 'Phone', 'woocommerce-square-multi-store' ); ?></th>
					<?php if ( $show_store_column ) : ?>
						<th><?php esc_html_e( 'Store', 'woocommerce-square-multi-store' ); ?></th>
					<?php endif; ?>
					<th><?php esc_html_e( 'Orders', 'woocommerce-square-multi-store' ); ?></th>
					<th><?php esc_html_e( 'Last order', 'woocommerce-square-multi-store' ); ?></th>
					<th><?php esc_html_e( 'Account', 'woocommerce-square-multi-store' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $page ) ) : ?>
					<tr><td colspan="<?php echo $show_store_column ? '7' : '6'; ?>"><?php esc_html_e( 'No customers found.', 'woocommerce-square-multi-store' ); ?></td></tr>
				<?php endif; ?>

				<?php foreach ( $page as $customer ) : ?>
					<tr>
						<td><strong><?php echo esc_html( $customer['name'] ); ?></strong></td>
						<td><?php echo esc_html( $customer['email'] ); ?></td>
						<td><?php echo esc_html( $customer['phone'] ); ?></td>
						<?php if ( $show_store_column ) : ?>
							<td>
								<?php
								echo esc_html(
									implode(
										', ',
										array_map(
											static function ( $id ) use ( $stores ) {
												return isset( $stores[ $id ] ) ? $stores[ $id ]['name'] : $id;
											},
											$customer['store_ids']
										)
									)
								);
								?>
							</td>
						<?php endif; ?>
						<td>
							<?php
							$search = '' !== $customer['email'] ? $customer['email'] : $customer['name'];
							?>
							<a href="<?php echo esc_url( self::order_search_url( $search ) ); ?>">
								<?php
								echo esc_html(
									sprintf(
										/* translators: %d: number of orders. */
										_n( '%d order', '%d orders', $customer['order_count'], 'woocommerce-square-multi-store' ),
										$customer['order_count']
									)
								);
								?>
							</a>
						</td>
						<td><?php echo esc_html( $customer['last_order'] ? $customer['last_order']->date_i18n( get_option( 'date_format' ) ) : '—' ); ?></td>
						<td><?php echo $customer['guest'] ? esc_html__( 'Guest', 'woocommerce-square-multi-store' ) : esc_html__( 'Registered', 'woocommerce-square-multi-store' ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description">
			<?php esc_html_e( 'The order count links to that customer\'s orders on the Orders screen. A store owner\'s Orders screen already shows only their own store.', 'woocommerce-square-multi-store' ); ?>
		</p>
		<?php

		$pages = (int) ceil( $total / self::PER_PAGE );

		if ( $pages > 1 ) {
			echo '<div class="tablenav"><div class="tablenav-pages">';
			echo wp_kses_post(
				paginate_links(
					array(
						'base'    => add_query_arg( 'paged', '%#%' ),
						'format'  => '',
						'current' => $paged,
						'total'   => $pages,
					)
				)
			);
			echo '</div></div>';
		}
	}

	/**
	 * The admin URL for searching orders by a term, on whichever order
	 * screen this install actually uses.
	 *
	 * WooCommerce's Orders screen lives at a different admin page depending
	 * on whether High-Performance Order Storage is enabled ( admin.php?page=
	 * wc-orders ) or not ( edit.php?post_type=shop_order ); both already
	 * carry WQMS_Roles's own store-scoping filters, so this link inherits
	 * that scoping for free rather than needing any of its own.
	 *
	 * @param string $search Search term — a customer's email or name.
	 * @return string
	 */
	private static function order_search_url( $search ) {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' )
			&& \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled()
		) {
			return add_query_arg(
				array(
					'page' => 'wc-orders',
					's'    => rawurlencode( $search ),
				),
				admin_url( 'admin.php' )
			);
		}

		return add_query_arg(
			array(
				'post_type' => 'shop_order',
				's'         => rawurlencode( $search ),
			),
			admin_url( 'edit.php' )
		);
	}
}
