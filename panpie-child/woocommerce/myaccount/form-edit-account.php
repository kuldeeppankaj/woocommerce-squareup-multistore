<?php
/**
 * Edit account form — Manoush & Co.
 *
 * Same field names, nonce and hooks as WooCommerce's template, so saving and
 * plugin additions (for example the marketing-consent checkbox on
 * woocommerce_edit_account_form) keep working. Password fields use our own
 * show/hide button.
 *
 * @package panpie-child
 * @version 9.7.0
 *
 * @var WP_User $user
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_edit_account_form' );
?>

<form class="woocommerce-EditAccountForm edit-account manoush-edit" action="" method="post" <?php do_action( 'woocommerce_edit_account_form_tag' ); ?> >

    <?php do_action( 'woocommerce_edit_account_form_start' ); ?>

    <section class="manoush-edit__section">
        <h2 class="manoush-edit__title"><?php esc_html_e( 'Personal information', 'panpie' ); ?></h2>
        <p class="manoush-edit__desc"><?php esc_html_e( 'Update your personal information and how your name will be displayed.', 'panpie' ); ?></p>

        <div class="manoush-edit__grid">
            <p class="manoush-field">
                <label for="account_first_name"><?php esc_html_e( 'First name', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
                <input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="account_first_name" id="account_first_name" autocomplete="given-name" value="<?php echo esc_attr( $user->first_name ); ?>" aria-required="true" />
            </p>
            <p class="manoush-field">
                <label for="account_last_name"><?php esc_html_e( 'Last name', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
                <input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="account_last_name" id="account_last_name" autocomplete="family-name" value="<?php echo esc_attr( $user->last_name ); ?>" aria-required="true" />
            </p>
            <p class="manoush-field manoush-field--wide">
                <label for="account_display_name"><?php esc_html_e( 'Display name', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
                <input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="account_display_name" id="account_display_name" aria-describedby="account_display_name_description" value="<?php echo esc_attr( $user->display_name ); ?>" aria-required="true" />
                <span id="account_display_name_description" class="manoush-field__hint"><em><?php esc_html_e( 'This will be how your name will be displayed in the account section and in reviews', 'woocommerce' ); ?></em></span>
            </p>
            <p class="manoush-field manoush-field--wide">
                <label for="account_email"><?php esc_html_e( 'Email address', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
                <input type="email" class="woocommerce-Input woocommerce-Input--email input-text" name="account_email" id="account_email" autocomplete="email" value="<?php echo esc_attr( $user->user_email ); ?>" aria-required="true" />
            </p>
        </div>

        <?php do_action( 'woocommerce_edit_account_form_fields' ); ?>
    </section>

    <section class="manoush-edit__section manoush-edit__section--password">
        <h2 class="manoush-edit__title"><?php esc_html_e( 'Password change', 'woocommerce' ); ?></h2>
        <p class="manoush-edit__desc"><?php esc_html_e( 'Leave the fields blank if you do not want to change your password.', 'panpie' ); ?></p>

        <div class="manoush-edit__rows">
            <p class="manoush-field manoush-field--row">
                <label for="password_current"><?php esc_html_e( 'Current password (leave blank to leave unchanged)', 'woocommerce' ); ?></label>
                <span class="manoush-pw">
                    <input type="password" class="woocommerce-Input woocommerce-Input--password input-text" name="password_current" id="password_current" autocomplete="off" />
                </span>
            </p>
            <p class="manoush-field manoush-field--row">
                <label for="password_1"><?php esc_html_e( 'New password (leave blank to leave unchanged)', 'woocommerce' ); ?></label>
                <span class="manoush-pw">
                    <input type="password" class="woocommerce-Input woocommerce-Input--password input-text" name="password_1" id="password_1" autocomplete="off" />
                </span>
            </p>
            <p class="manoush-field manoush-field--row">
                <label for="password_2"><?php esc_html_e( 'Confirm new password', 'woocommerce' ); ?></label>
                <span class="manoush-pw">
                    <input type="password" class="woocommerce-Input woocommerce-Input--password input-text" name="password_2" id="password_2" autocomplete="off" />
                </span>
            </p>
        </div>
    </section>

    <div class="manoush-edit__extra">
        <?php do_action( 'woocommerce_edit_account_form' ); ?>
    </div>

    <p class="manoush-edit__actions">
        <?php wp_nonce_field( 'save_account_details', 'save-account-details-nonce' ); ?>
        <button type="submit" class="woocommerce-Button button manoush-btn manoush-btn--lg" name="save_account_details" value="<?php esc_attr_e( 'Save changes', 'woocommerce' ); ?>"><?php esc_html_e( 'Save changes', 'woocommerce' ); ?></button>
        <input type="hidden" name="action" value="save_account_details" />
    </p>

    <?php do_action( 'woocommerce_edit_account_form_end' ); ?>
</form>

<?php do_action( 'woocommerce_after_edit_account_form' ); ?>
