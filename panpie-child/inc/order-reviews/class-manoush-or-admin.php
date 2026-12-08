<?php
/**
 * Order Reviews: WooCommerce > Order Reviews admin screen.
 *
 * List with Pending / Approved / Rejected tabs, one-click Approve and Reject,
 * bulk actions, and a moderation box on the edit screen.
 *
 * @package panpie-child
 */

defined( 'ABSPATH' ) || exit;

class Manoush_OR_Admin {

	const ACTION = 'manoush_or_moderate';
	const NONCE  = 'manoush_or_moderate_';

	public static function init() {
		$pt = Manoush_OR_Review::POST_TYPE;

		add_filter( "manage_{$pt}_posts_columns", array( __CLASS__, 'columns' ) );
		add_action( "manage_{$pt}_posts_custom_column", array( __CLASS__, 'column_content' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_filter( "bulk_actions-edit-{$pt}", array( __CLASS__, 'bulk_actions' ) );
		add_filter( "handle_bulk_actions-edit-{$pt}", array( __CLASS__, 'handle_bulk' ), 10, 3 );
		add_filter( "views_edit-{$pt}", array( __CLASS__, 'views' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_moderate' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_action( 'admin_head', array( __CLASS__, 'styles' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu_bubble' ), 99 );
		add_action( 'add_meta_boxes_' . $pt, array( __CLASS__, 'meta_boxes' ) );
		add_filter( 'wp_insert_post_data', array( __CLASS__, 'save_moderation' ), 10, 2 );
		add_action( 'load-edit.php', array( __CLASS__, 'relabel_published' ) );
	}

	/* ---------------------------------------------------------------- List */

	public static function columns( $columns ) {
		return array(
			'cb'                => $columns['cb'],
			'title'             => __( 'Review', 'panpie' ),
			'mor_order'         => __( 'Order', 'panpie' ),
			'mor_rating'        => __( 'Rating', 'panpie' ),
			'mor_type'          => __( 'Type', 'panpie' ),
			'mor_customer'      => __( 'Customer', 'panpie' ),
			'mor_comment'       => __( 'Comment', 'panpie' ),
			'mor_status'        => __( 'Status', 'panpie' ),
			'date'              => __( 'Submitted', 'panpie' ),
		);
	}

	public static function column_content( $column, $post_id ) {
		switch ( $column ) {
			case 'mor_order':
				$order_id = (int) get_post_meta( $post_id, '_order_id', true );
				$order    = $order_id ? wc_get_order( $order_id ) : false;
				if ( $order ) {
					printf( '<a href="%s">#%s</a>', esc_url( $order->get_edit_order_url() ), esc_html( $order->get_order_number() ) );
				} else {
					echo '&mdash;';
				}
				break;

			case 'mor_rating':
				$rating = (int) get_post_meta( $post_id, '_rating', true );
				printf( '<span class="mor-stars" title="%1$s">%2$s</span>', esc_attr( $rating . '/5' ), esc_html( Manoush_OR_Review::stars( $rating ) ) );
				break;

			case 'mor_type':
				if ( 'catering' === get_post_meta( $post_id, '_order_type', true ) ) {
					echo '<span class="mor-tag mor-tag--catering">' . esc_html__( 'Catering', 'panpie' ) . '</span>';
				} else {
					echo '<span class="mor-tag">' . esc_html__( 'Normal', 'panpie' ) . '</span>';
				}
				break;

			case 'mor_customer':
				$name = get_post_meta( $post_id, '_customer_name', true );
				$uid  = (int) get_post_meta( $post_id, '_user_id', true );
				echo esc_html( $name );
				echo $uid ? '' : ' <small>(' . esc_html__( 'guest', 'panpie' ) . ')</small>';
				break;

			case 'mor_comment':
				echo esc_html( wp_trim_words( get_post_field( 'post_content', $post_id ), 18 ) );
				break;

			case 'mor_status':
				$status   = get_post_status( $post_id );
				$statuses = Manoush_OR_Review::statuses();
				printf(
					'<span class="mor-pill mor-pill--%1$s">%2$s</span>',
					esc_attr( $status ),
					esc_html( isset( $statuses[ $status ] ) ? $statuses[ $status ] : $status )
				);
				break;
		}
	}

	/** Core calls approved posts "Published"; on this screen they are "Approved". */
	public static function relabel_published() {
		if ( ! isset( $_GET['post_type'] ) || Manoush_OR_Review::POST_TYPE !== $_GET['post_type'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}

		global $wp_post_statuses;
		if ( isset( $wp_post_statuses['publish'] ) ) {
			$wp_post_statuses['publish']->label_count = _n_noop( 'Approved <span class="count">(%s)</span>', 'Approved <span class="count">(%s)</span>', 'panpie' );
		}
		if ( isset( $wp_post_statuses['pending'] ) ) {
			$wp_post_statuses['pending']->label_count = _n_noop( 'Pending <span class="count">(%s)</span>', 'Pending <span class="count">(%s)</span>', 'panpie' );
		}
	}

	/** Drop the "Mine" tab: reviews have no author. */
	public static function views( $views ) {
		unset( $views['mine'] );
		return $views;
	}

	public static function row_actions( $actions, $post ) {
		if ( Manoush_OR_Review::POST_TYPE !== $post->post_type ) {
			return $actions;
		}

		unset( $actions['inline hide-if-no-js'], $actions['view'] );

		if ( Manoush_OR_Review::STATUS_APPROVED !== $post->post_status ) {
			$actions['mor_approve'] = self::action_link( $post->ID, Manoush_OR_Review::STATUS_APPROVED, __( 'Approve', 'panpie' ), 'mor-approve' );
		}
		if ( Manoush_OR_Review::STATUS_REJECTED !== $post->post_status ) {
			$actions['mor_reject'] = self::action_link( $post->ID, Manoush_OR_Review::STATUS_REJECTED, __( 'Reject', 'panpie' ), 'mor-reject' );
		}
		if ( Manoush_OR_Review::STATUS_PENDING !== $post->post_status ) {
			$actions['mor_pending'] = self::action_link( $post->ID, Manoush_OR_Review::STATUS_PENDING, __( 'Mark pending', 'panpie' ), 'mor-pending' );
		}

		return $actions;
	}

	private static function action_link( $post_id, $to, $label, $class ) {
		$url = wp_nonce_url(
			add_query_arg(
				array(
					'action'  => self::ACTION,
					'post'    => $post_id,
					'to'      => $to,
				),
				admin_url( 'admin-post.php' )
			),
			self::NONCE . $post_id
		);

		return sprintf( '<a class="%s" href="%s">%s</a>', esc_attr( $class ), esc_url( $url ), esc_html( $label ) );
	}

	/* ------------------------------------------------------------ Actions */

	public static function handle_moderate() {
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		$to      = isset( $_GET['to'] ) ? sanitize_key( wp_unslash( $_GET['to'] ) ) : '';

		check_admin_referer( self::NONCE . $post_id );

		if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'panpie' ), '', array( 'response' => 403 ) );
		}

		$ok = Manoush_OR_Review::set_status( $post_id, $to );

		wp_safe_redirect( add_query_arg(
			array(
				'post_type'    => Manoush_OR_Review::POST_TYPE,
				'mor_done'     => $ok ? 1 : 0,
				'mor_status'   => $to,
			),
			admin_url( 'edit.php' )
		) );
		exit;
	}

	public static function bulk_actions( $actions ) {
		unset( $actions['edit'] );
		return array_merge(
			array(
				'mor_approve' => __( 'Approve', 'panpie' ),
				'mor_reject'  => __( 'Reject', 'panpie' ),
				'mor_pending' => __( 'Mark pending', 'panpie' ),
			),
			$actions
		);
	}

	public static function handle_bulk( $redirect, $action, $post_ids ) {
		$map = array(
			'mor_approve' => Manoush_OR_Review::STATUS_APPROVED,
			'mor_reject'  => Manoush_OR_Review::STATUS_REJECTED,
			'mor_pending' => Manoush_OR_Review::STATUS_PENDING,
		);

		if ( ! isset( $map[ $action ] ) ) {
			return $redirect;
		}

		$done = 0;
		foreach ( $post_ids as $post_id ) {
			if ( current_user_can( 'edit_post', $post_id ) && Manoush_OR_Review::set_status( $post_id, $map[ $action ] ) ) {
				$done++;
			}
		}

		return add_query_arg( array( 'mor_done' => $done, 'mor_status' => $map[ $action ] ), $redirect );
	}

	public static function notices() {
		if ( ! isset( $_GET['mor_done'], $_GET['post_type'] ) || Manoush_OR_Review::POST_TYPE !== $_GET['post_type'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}

		$done   = absint( $_GET['mor_done'] ); // phpcs:ignore WordPress.Security.NonceVerification
		$status = isset( $_GET['mor_status'] ) ? sanitize_key( wp_unslash( $_GET['mor_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$labels = Manoush_OR_Review::statuses();

		if ( ! $done ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'The review could not be updated.', 'panpie' ) . '</p></div>';
			return;
		}

		printf(
			'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
			esc_html( sprintf(
				/* translators: 1: number of reviews, 2: status label. */
				_n( '%1$d review set to %2$s.', '%1$d reviews set to %2$s.', $done, 'panpie' ),
				$done,
				isset( $labels[ $status ] ) ? $labels[ $status ] : $status
			) )
		);
	}

	/* ---------------------------------------------------------- Edit page */

	public static function meta_boxes() {
		add_meta_box( 'manoush_or_details', __( 'Review details', 'panpie' ), array( __CLASS__, 'box_details' ), Manoush_OR_Review::POST_TYPE, 'normal', 'high' );
		add_meta_box( 'manoush_or_moderation', __( 'Moderation', 'panpie' ), array( __CLASS__, 'box_moderation' ), Manoush_OR_Review::POST_TYPE, 'side', 'high' );
	}

	public static function box_details( $post ) {
		$order_id = (int) get_post_meta( $post->ID, '_order_id', true );
		$order    = $order_id ? wc_get_order( $order_id ) : false;
		$rating   = (int) get_post_meta( $post->ID, '_rating', true );
		$type     = get_post_meta( $post->ID, '_order_type', true );
		$uid      = (int) get_post_meta( $post->ID, '_user_id', true );
		?>
		<table class="form-table mor-details">
			<tr>
				<th><?php esc_html_e( 'Order', 'panpie' ); ?></th>
				<td>
					<?php if ( $order ) : ?>
						<a href="<?php echo esc_url( $order->get_edit_order_url() ); ?>">#<?php echo esc_html( $order->get_order_number() ); ?></a>
						<?php echo wp_kses_post( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ); ?>
					<?php else : ?>
						&mdash;
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Rating', 'panpie' ); ?></th>
				<td><span class="mor-stars"><?php echo esc_html( Manoush_OR_Review::stars( $rating ) ); ?></span> (<?php echo esc_html( $rating ); ?>/5)</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Order type', 'panpie' ); ?></th>
				<td><?php echo 'catering' === $type ? '<span class="mor-tag mor-tag--catering">' . esc_html__( 'Catering', 'panpie' ) . '</span>' : '<span class="mor-tag">' . esc_html__( 'Normal', 'panpie' ) . '</span>'; ?></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Customer', 'panpie' ); ?></th>
				<td>
					<?php echo esc_html( get_post_meta( $post->ID, '_customer_name', true ) ); ?>
					<?php if ( $uid ) : ?>
						<a href="<?php echo esc_url( get_edit_user_link( $uid ) ); ?>"><?php esc_html_e( '(account)', 'panpie' ); ?></a>
					<?php else : ?>
						<small>(<?php esc_html_e( 'guest', 'panpie' ); ?>)</small>
					<?php endif; ?>
				</td>
			</tr>
		</table>
		<p class="description"><?php esc_html_e( 'The review text is in the editor below. Trim it if needed before approving. Only Approved reviews appear on the website.', 'panpie' ); ?></p>
		<?php
	}

	public static function box_moderation( $post ) {
		$current = in_array( $post->post_status, array_keys( Manoush_OR_Review::statuses() ), true ) ? $post->post_status : Manoush_OR_Review::STATUS_PENDING;
		wp_nonce_field( 'manoush_or_save_' . $post->ID, 'manoush_or_nonce' );
		?>
		<p>
			<label for="manoush_or_status" class="screen-reader-text"><?php esc_html_e( 'Status', 'panpie' ); ?></label>
			<select name="manoush_or_status" id="manoush_or_status" style="width:100%">
				<?php foreach ( Manoush_OR_Review::statuses() as $slug => $label ) : ?>
					<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $current, $slug ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p class="description"><?php esc_html_e( 'Choose a status, then click Update.', 'panpie' ); ?></p>
		<?php
	}

	/** Apply the moderation choice when the edit screen is saved. */
	public static function save_moderation( $data, $postarr ) {
		if ( Manoush_OR_Review::POST_TYPE !== $data['post_type'] || empty( $postarr['ID'] ) ) {
			return $data;
		}

		if (
			! isset( $_POST['manoush_or_nonce'], $_POST['manoush_or_status'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['manoush_or_nonce'] ) ), 'manoush_or_save_' . $postarr['ID'] ) ||
			! current_user_can( 'edit_post', $postarr['ID'] )
		) {
			return $data;
		}

		$status = sanitize_key( wp_unslash( $_POST['manoush_or_status'] ) );
		if ( isset( Manoush_OR_Review::statuses()[ $status ] ) ) {
			$data['post_status'] = $status;
		}

		return $data;
	}

	/* ------------------------------------------------------------- Chrome */

	/** Pending count bubble on the WooCommerce submenu item. */
	public static function menu_bubble() {
		global $submenu;

		if ( empty( $submenu['woocommerce'] ) ) {
			return;
		}

		$pending = (int) ( wp_count_posts( Manoush_OR_Review::POST_TYPE )->pending ?? 0 );
		if ( ! $pending ) {
			return;
		}

		foreach ( $submenu['woocommerce'] as $i => $item ) {
			if ( isset( $item[2] ) && 'edit.php?post_type=' . Manoush_OR_Review::POST_TYPE === $item[2] ) {
				$submenu['woocommerce'][ $i ][0] .= ' <span class="awaiting-mod">' . number_format_i18n( $pending ) . '</span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			}
		}
	}

	public static function styles() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || Manoush_OR_Review::POST_TYPE !== $screen->post_type ) {
			return;
		}
		?>
		<style>
			.mor-stars{color:#d99a00;letter-spacing:1px;font-size:15px}
			.mor-pill{display:inline-block;padding:2px 10px;border-radius:999px;font-size:12px;font-weight:600;background:#f0f0f1;color:#50575e}
			.mor-pill--pending{background:#fcf0c8;color:#7a5b00}
			.mor-pill--publish{background:#d7f0dc;color:#1a6b31}
			.mor-pill--rejected{background:#f8d7da;color:#8a1f2b}
			.mor-tag{display:inline-block;padding:2px 9px;border-radius:4px;font-size:12px;background:#eef0dc;color:#4b4e20}
			.mor-tag--catering{background:#62652b;color:#fff}
			.row-actions .mor-approve{color:#1a6b31}
			.row-actions .mor-reject{color:#b32d2e}
			.column-mor_rating,.column-mor_type,.column-mor_status{width:110px}
			.column-mor_order{width:80px}
			.mor-details th{width:120px;padding:8px 10px 8px 0}
			.mor-details td{padding:8px 0}
			.post-type-manoush_review .page-title-action,.post-type-manoush_review #minor-publishing-actions,.post-type-manoush_review #misc-publishing-actions .misc-pub-visibility,.post-type-manoush_review #misc-publishing-actions .misc-pub-post-status{display:none}
		</style>
		<?php
	}
}
