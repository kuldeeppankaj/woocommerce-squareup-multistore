<?php
/**
 * Small building blocks for the settings screens that are styled with Tailwind (see assets/js/admin-ui-tailwind.js for its settings and assets/css/admin-ui.css).
 *
 * Every class here is written out in full, which keeps them easy to search for. The utilities only apply inside the settings page's
 * `.wqms-ui` wrapper, so nothing here can change another admin screen.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shared classes, status pills and icons.
 */
class WQMS_UI {

	/** Buttons. */
	const BTN         = 'tw-inline-flex tw-items-center tw-justify-center tw-gap-1.5 tw-rounded-lg tw-border tw-px-3.5 tw-py-2 tw-text-sm tw-font-medium tw-leading-5 tw-no-underline tw-cursor-pointer tw-transition-colors disabled:tw-opacity-60 disabled:tw-cursor-not-allowed';
	const BTN_PRIMARY = self::BTN . ' tw-bg-brand-500 tw-border-brand-500 tw-text-white hover:tw-bg-brand-600 hover:tw-border-brand-600 hover:tw-text-white focus:tw-text-white';
	const BTN_SECOND  = self::BTN . ' tw-bg-white tw-border-ink-300 tw-text-ink-700 hover:tw-bg-ink-50 hover:tw-text-ink-900';
	const BTN_DANGER  = self::BTN . ' tw-bg-white tw-border-red-200 tw-text-red-700 hover:tw-bg-red-50 hover:tw-text-red-700';
	const BTN_SMALL   = 'tw-px-3 tw-py-1.5 tw-text-[13px]';

	/** A plain text link-button. */
	const LINK = 'tw-inline-flex tw-items-center tw-gap-1.5 tw-border-0 tw-bg-transparent tw-p-0 tw-text-sm tw-font-medium tw-text-brand-500 tw-no-underline tw-cursor-pointer hover:tw-text-brand-700';

	/** Form controls. */
	const INPUT = 'tw-block tw-w-full tw-rounded-lg tw-border tw-border-ink-300 tw-bg-white tw-px-3 tw-py-2 tw-text-sm tw-leading-6 tw-text-ink-900 tw-shadow-none';
	const LABEL = 'tw-block tw-mb-1 tw-text-sm tw-font-medium tw-text-ink-900';
	const HINT  = 'tw-mt-1 tw-block tw-text-xs tw-text-ink-500';

	/** A white card. */
	const CARD = 'tw-rounded-2xl tw-border tw-border-ink-200 tw-bg-white tw-shadow-card';

	/**
	 * A status pill.
	 *
	 * @param string $variant ok, warn, error or neutral.
	 * @param string $text    Label.
	 * @return string Escaped markup.
	 */
	public static function pill( $variant, $text ) {
		$tones = array(
			'ok'      => array( 'tw-bg-green-50 tw-text-green-700 tw-ring-green-600/20', 'tw-bg-green-500' ),
			'warn'    => array( 'tw-bg-amber-50 tw-text-amber-700 tw-ring-amber-600/20', 'tw-bg-amber-500' ),
			'error'   => array( 'tw-bg-red-50 tw-text-red-700 tw-ring-red-600/20', 'tw-bg-red-500' ),
			'neutral' => array( 'tw-bg-ink-100 tw-text-ink-500 tw-ring-ink-300/50', 'tw-bg-ink-300' ),
		);
		$tone  = isset( $tones[ $variant ] ) ? $tones[ $variant ] : $tones['neutral'];

		return sprintf(
			'<span class="tw-inline-flex tw-items-center tw-gap-1.5 tw-whitespace-nowrap tw-rounded-full tw-px-2.5 tw-py-0.5 tw-text-xs tw-font-medium tw-ring-1 tw-ring-inset %1$s"><span class="tw-h-1.5 tw-w-1.5 tw-rounded-full %2$s" aria-hidden="true"></span>%3$s</span>',
			esc_attr( $tone[0] ),
			esc_attr( $tone[1] ),
			esc_html( $text )
		);
	}

	/**
	 * A small inline icon (decorative).
	 *
	 * @param string $name pin, clock, key, back, plus or store.
	 * @return string Markup.
	 */
	public static function icon( $name ) {
		$paths = array(
			'pin'   => '<path fill-rule="evenodd" d="M10 18s6-5.3 6-10a6 6 0 10-12 0c0 4.7 6 10 6 10zm0-7.5A2.5 2.5 0 1010 5.5a2.5 2.5 0 000 5z" clip-rule="evenodd"/>',
			'clock' => '<path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.3.7l2.5 2.5a1 1 0 001.4-1.4L11 9.6V6z" clip-rule="evenodd"/>',
			'key'   => '<path fill-rule="evenodd" d="M18 8a6 6 0 01-7.7 5.7L9 15H7v2H5v2H2v-3l6.3-6.3A6 6 0 1118 8zm-6-1a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/>',
			'back'  => '<path fill-rule="evenodd" d="M17 10a1 1 0 01-1 1H6.4l3.3 3.3a1 1 0 01-1.4 1.4l-5-5a1 1 0 010-1.4l5-5a1 1 0 011.4 1.4L6.4 9H16a1 1 0 011 1z" clip-rule="evenodd"/>',
			'plus'  => '<path d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z"/>',
			'store' => '<path d="M4 4h12l1 4a2.5 2.5 0 01-1.5 2.3V16H4.5v-5.7A2.5 2.5 0 013 8l1-4zm2.5 7v3h2.8v-3H6.5zm4.2 0v3h2.8v-3h-2.8z"/>',
		);

		if ( ! isset( $paths[ $name ] ) ) {
			return '';
		}

		return '<svg class="tw-h-4 tw-w-4 tw-shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
	}

	/**
	 * Open a settings card: a heading (and an optional explanation) over a body. Pair with card_close().
	 *
	 * The body keeps WooCommerce's own field rows (form tables) and is skinned for them in assets/css/admin-ui.css.
	 *
	 * @param string $title       Card heading.
	 * @param string $description Short explanation, optional.
	 * @param string $attributes  Extra attributes for the card element, already escaped (for example data-wqms-logs).
	 * @return string Markup.
	 */
	public static function card_open( $title, $description = '', $attributes = '' ) {
		$html  = '<section class="' . esc_attr( self::CARD ) . ' tw-mb-6" ' . $attributes . '>';
		$html .= '<div class="wqms-tw tw-border-b tw-border-ink-100 tw-px-6 tw-py-4">';
		$html .= '<h3 class="tw-text-base tw-font-semibold tw-text-ink-900">' . esc_html( $title ) . '</h3>';

		if ( '' !== $description ) {
			$html .= '<p class="tw-mt-0.5 tw-text-sm tw-text-ink-500">' . esc_html( $description ) . '</p>';
		}

		return $html . '</div><div class="wqms-card-body tw-px-6 tw-py-5">';
	}

	/**
	 * Close a card opened with card_open().
	 *
	 * @return string Markup.
	 */
	public static function card_close() {
		return '</div></section>';
	}

	/**
	 * A highlighted notice.
	 *
	 * @param string $tone    info, warning or danger.
	 * @param string $content Markup, already escaped.
	 * @return string Markup.
	 */
	public static function notice( $tone, $content ) {
		$tones = array(
			'info'    => 'tw-border-brand-100 tw-bg-brand-50 tw-text-ink-900',
			'warning' => 'tw-border-amber-300 tw-bg-amber-50 tw-text-amber-900',
			'danger'  => 'tw-border-red-300 tw-bg-red-50 tw-text-red-900',
		);

		return '<div class="wqms-tw tw-rounded-xl tw-border tw-px-4 tw-py-3 tw-text-sm ' . esc_attr( isset( $tones[ $tone ] ) ? $tones[ $tone ] : $tones['info'] ) . '" role="status">' . $content . '</div>';
	}
}
