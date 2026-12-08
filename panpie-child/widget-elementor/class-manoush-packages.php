<?php
/**
 * Section: Catering packages — WooCommerce products from selected categories,
 * with category filter tabs, package cards and an optional summary table.
 *
 * @package panpie-child
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Elementor\Controls_Manager;

class Manoush_Packages_Widget extends Manoush_Widget_Base {

    public function get_name() {
        return 'manoush-packages';
    }

    public function get_title() {
        return __( 'Manoush Packages (Products)', 'panpie' );
    }

    public function get_icon() {
        return 'eicon-products';
    }

    public function get_keywords() {
        return array( 'manoush', 'catering', 'packages', 'products', 'woocommerce' );
    }

    public function get_script_depends() {
        return array( 'manoush-widgets' );
    }

    /**
     * product_cat options for the category picker: term_id => name.
     */
    protected function get_category_options() {
        if ( ! taxonomy_exists( 'product_cat' ) ) {
            return array();
        }

        $terms = get_terms( array(
            'taxonomy'   => 'product_cat',
            'hide_empty' => false,
        ) );

        $options = array();
        if ( ! is_wp_error( $terms ) ) {
            foreach ( $terms as $term ) {
                $options[ $term->term_id ] = $term->name;
            }
        }
        return $options;
    }

    protected function register_controls() {

        /* ---------------- Heading ---------------- */
        $this->start_controls_section( 'section_content', array(
            'label' => __( 'Content', 'panpie' ),
        ) );

        $this->add_heading_controls( array(
            'tag'         => __( 'Catering menu', 'panpie' ),
            'title'       => __( 'Catering packages', 'panpie' ),
            'description' => __( 'Pick a package, mix a few together, or ask us to build one around your group.', 'panpie' ),
        ) );

        $this->add_control( 'updated_text', array(
            'label'       => __( 'Note Below', 'panpie' ),
            'type'        => Controls_Manager::TEXT,
            'label_block' => true,
            'default'     => __( 'Prices updated [Month 2026]', 'panpie' ),
        ) );

        $this->end_controls_section();

        /* ---------------- Query ---------------- */
        $this->start_controls_section( 'section_query', array(
            'label' => __( 'Products Query', 'panpie' ),
        ) );

        $this->add_control( 'categories', array(
            'label'       => __( 'Product Categories', 'panpie' ),
            'type'        => Controls_Manager::SELECT2,
            'multiple'    => true,
            'label_block' => true,
            'options'     => $this->get_category_options(),
            'description' => __( 'Products from these categories are shown, and each category becomes a filter tab (in this order). Leave empty for all categories.', 'panpie' ),
        ) );

        $this->add_control( 'limit', array(
            'label'       => __( 'Number of Products', 'panpie' ),
            'type'        => Controls_Manager::NUMBER,
            'default'     => 8,
            'min'         => -1,
            'description' => __( '-1 shows all.', 'panpie' ),
        ) );

        $this->add_control( 'orderby', array(
            'label'   => __( 'Order By', 'panpie' ),
            'type'    => Controls_Manager::SELECT,
            'default' => 'menu_order',
            'options' => array(
                'menu_order' => __( 'Menu order', 'panpie' ),
                'date'       => __( 'Date', 'panpie' ),
                'title'      => __( 'Title', 'panpie' ),
                'ID'         => __( 'ID', 'panpie' ),
                'rand'       => __( 'Random', 'panpie' ),
            ),
        ) );

        $this->add_control( 'order', array(
            'label'   => __( 'Order', 'panpie' ),
            'type'    => Controls_Manager::SELECT,
            'default' => 'ASC',
            'options' => array(
                'ASC'  => __( 'Ascending', 'panpie' ),
                'DESC' => __( 'Descending', 'panpie' ),
            ),
        ) );

        $this->add_control( 'hide_out_of_stock', array(
            'label'   => __( 'Hide Out of Stock', 'panpie' ),
            'type'    => Controls_Manager::SWITCHER,
            'default' => '',
        ) );

        $this->end_controls_section();

        /* ---------------- Tabs ---------------- */
        $this->start_controls_section( 'section_tabs', array(
            'label' => __( 'Filter Tabs', 'panpie' ),
        ) );

        $this->add_control( 'show_tabs', array(
            'label'   => __( 'Show Category Tabs', 'panpie' ),
            'type'    => Controls_Manager::SWITCHER,
            'default' => 'yes',
        ) );

        $this->add_control( 'all_label', array(
            'label'     => __( '"All" Tab Text', 'panpie' ),
            'type'      => Controls_Manager::TEXT,
            'default'   => __( 'All', 'panpie' ),
            'condition' => array( 'show_tabs' => 'yes' ),
        ) );

        $this->end_controls_section();

        /* ---------------- Card ---------------- */
        $this->start_controls_section( 'section_card', array(
            'label' => __( 'Package Card', 'panpie' ),
        ) );

        $this->add_control( 'excerpt_words', array(
            'label'       => __( 'Short Description Words', 'panpie' ),
            'type'        => Controls_Manager::NUMBER,
            'default'     => 10,
            'min'         => 0,
            'description' => __( '0 hides the short description.', 'panpie' ),
        ) );

        $this->add_control( 'serves_attribute', array(
            'label'       => __( '"Serves" Product Attribute', 'panpie' ),
            'type'        => Controls_Manager::TEXT,
            'default'     => '',
            'placeholder' => 'serves',
            'description' => __( 'Attribute name/slug holding the serving size (e.g. "serves" or "pa_serves"). Leave empty to hide.', 'panpie' ),
        ) );

        $this->add_control( 'serves_prefix', array(
            'label'     => __( '"Serves" Label', 'panpie' ),
            'type'      => Controls_Manager::TEXT,
            'default'   => __( 'Serves', 'panpie' ),
            'condition' => array( 'serves_attribute!' => '' ),
        ) );

        $this->add_control( 'price_prefix', array(
            'label'   => __( 'Price Prefix', 'panpie' ),
            'type'    => Controls_Manager::TEXT,
            'default' => __( 'From', 'panpie' ),
        ) );

        $this->add_control( 'button_text', array(
            'label'   => __( 'Button Text', 'panpie' ),
            'type'    => Controls_Manager::TEXT,
            'default' => __( 'Enquire Now', 'panpie' ),
        ) );

        $this->add_control( 'button_link_type', array(
            'label'   => __( 'Button Link', 'panpie' ),
            'type'    => Controls_Manager::SELECT,
            'default' => 'custom',
            'options' => array(
                'custom'  => __( 'Custom URL (e.g. #enquiry)', 'panpie' ),
                'product' => __( 'Product page', 'panpie' ),
            ),
        ) );

        $this->add_control( 'button_url', array(
            'label'     => __( 'Custom URL', 'panpie' ),
            'type'      => Controls_Manager::URL,
            'default'   => array( 'url' => '#enquiry' ),
            'condition' => array( 'button_link_type' => 'custom' ),
        ) );

        $this->add_columns_control( '.manoush-pkg-grid', 4, 2, 1 );

        $this->end_controls_section();

        /* ---------------- Table ---------------- */
        $this->start_controls_section( 'section_table', array(
            'label' => __( 'Summary Table', 'panpie' ),
        ) );

        $this->add_control( 'show_table', array(
            'label'   => __( 'Show Summary Table', 'panpie' ),
            'type'    => Controls_Manager::SWITCHER,
            'default' => 'yes',
        ) );

        $columns = array(
            'th_package'  => __( 'Package', 'panpie' ),
            'th_serves'   => __( 'Serves', 'panpie' ),
            'th_price'    => __( 'From price', 'panpie' ),
            'th_included' => __( "What's included", 'panpie' ),
        );
        foreach ( $columns as $key => $label ) {
            $this->add_control( $key, array(
                'label'     => sprintf( __( 'Column: %s', 'panpie' ), $label ),
                'type'      => Controls_Manager::TEXT,
                'default'   => $label,
                'condition' => array( 'show_table' => 'yes' ),
            ) );
        }

        $this->end_controls_section();

        $this->add_section_style_controls();
    }

    /**
     * Fetch products for the selected categories.
     *
     * @return WC_Product[]
     */
    protected function get_products( array $s, array $term_ids ) {
        $args = array(
            'status'     => 'publish',
            'visibility' => 'catalog',
            'limit'      => (int) $s['limit'] ? (int) $s['limit'] : -1,
            'orderby'    => $s['orderby'],
            'order'      => $s['order'],
        );

        if ( $term_ids ) {
            $slugs = array();
            foreach ( $term_ids as $id ) {
                $term = get_term( $id, 'product_cat' );
                if ( $term && ! is_wp_error( $term ) ) {
                    $slugs[] = $term->slug;
                }
            }
            $args['category'] = $slugs;
        }

        if ( 'yes' === $s['hide_out_of_stock'] ) {
            $args['stock_status'] = 'instock';
        }

        $products = wc_get_products( $args );

        // Prime attachment cache so card images don't query one by one.
        $image_ids = array_filter( array_map( function ( $p ) {
            return $p->get_image_id();
        }, $products ) );
        if ( $image_ids && function_exists( '_prime_post_caches' ) ) {
            _prime_post_caches( $image_ids, false, true );
        }

        return $products;
    }

    /**
     * "From $X" price, or WooCommerce price HTML as fallback.
     */
    protected function get_price_html( WC_Product $product, $prefix ) {
        // Grouped / price-less products: let WooCommerce format it.
        if ( '' === (string) $product->get_price() ) {
            return $product->get_price_html();
        }

        $min = $product->is_type( 'variable' )
            ? $product->get_variation_price( 'min', true )
            : wc_get_price_to_display( $product );

        return ( $prefix ? esc_html( $prefix ) . ' ' : '' ) . wc_price( $min );
    }

    protected function get_serves( WC_Product $product, $attribute ) {
        if ( '' === trim( (string) $attribute ) ) {
            return '';
        }
        $value = $product->get_attribute( $attribute );
        if ( '' === $value && 0 !== strpos( $attribute, 'pa_' ) ) {
            $value = $product->get_attribute( 'pa_' . $attribute );
        }
        return $value;
    }

    protected function render() {
        $s = $this->get_settings_for_display();

        if ( ! function_exists( 'wc_get_products' ) ) {
            if ( $this->is_editor() ) {
                echo '<p class="manoush-notice">' . esc_html__( 'WooCommerce is not active.', 'panpie' ) . '</p>';
            }
            return;
        }

        $term_ids = array_values( array_filter( array_map( 'absint', (array) $s['categories'] ) ) );
        $products = $this->get_products( $s, $term_ids );

        // Tabs: selected categories (in chosen order) or every category the products belong to.
        $tab_ids = $term_ids;
        if ( ! $tab_ids ) {
            foreach ( $products as $product ) {
                $tab_ids = array_merge( $tab_ids, $product->get_category_ids() );
            }
            $tab_ids = array_values( array_unique( array_map( 'absint', $tab_ids ) ) );
        }
        $tabs = array();
        foreach ( $tab_ids as $id ) {
            $term = get_term( $id, 'product_cat' );
            if ( $term && ! is_wp_error( $term ) ) {
                $tabs[ $id ] = $term->name;
            }
        }
        if ( ! $term_ids ) {
            asort( $tabs );
        }

        $words     = (int) $s['excerpt_words'];
        $show_serv = '' !== trim( (string) $s['serves_attribute'] );
        $rows      = array();
        ?>
        <section class="manoush-w manoush-packages" aria-labelledby="<?php echo esc_attr( $this->heading_id() ); ?>">
            <div class="manoush-wrap manoush-center">
                <?php $this->render_heading( $s ); ?>

                <?php if ( ! $products ) : ?>
                    <?php if ( $this->is_editor() ) : ?>
                        <p class="manoush-notice"><?php esc_html_e( 'No products found for the selected categories.', 'panpie' ); ?></p>
                    <?php endif; ?>
                <?php else : ?>

                    <?php if ( 'yes' === $s['show_tabs'] && count( $tabs ) > 1 ) : ?>
                        <div class="manoush-tabs" role="group" aria-label="<?php esc_attr_e( 'Filter packages', 'panpie' ); ?>">
                            <button type="button" class="manoush-tab" aria-pressed="true" data-filter="*"><?php echo esc_html( $s['all_label'] ); ?></button>
                            <?php foreach ( $tabs as $id => $name ) : ?>
                                <button type="button" class="manoush-tab" aria-pressed="false" data-filter="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $name ); ?></button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="manoush-pkg-grid">
                        <?php
                        foreach ( $products as $product ) :
                            $cats    = array_intersect( array_map( 'absint', $product->get_category_ids() ), array_keys( $tabs ) );
                            $serves  = $show_serv ? $this->get_serves( $product, $s['serves_attribute'] ) : '';
                            $excerpt = $words > 0 ? wp_trim_words( wp_strip_all_tags( $product->get_short_description() ), $words, '…' ) : '';
                            $meta    = array_filter( array(
                                $excerpt,
                                $serves ? trim( $s['serves_prefix'] . ' ' . $serves ) : '',
                            ) );
                            $price   = $this->get_price_html( $product, $s['price_prefix'] );

                            $rows[] = array(
                                'name'     => $product->get_name(),
                                'serves'   => $serves,
                                'price'    => $price,
                                'included' => wp_strip_all_tags( $product->get_short_description() ),
                            );

                            $btn_key = 'pkg_btn_' . $product->get_id();
                            $this->add_render_attribute( $btn_key, 'class', 'manoush-btn manoush-btn--olive' );
                            if ( 'product' === $s['button_link_type'] ) {
                                $this->add_render_attribute( $btn_key, 'href', esc_url( $product->get_permalink() ) );
                            } elseif ( ! empty( $s['button_url']['url'] ) ) {
                                $this->add_link_attributes( $btn_key, $s['button_url'] );
                            }
                            ?>
                            <article class="manoush-pkg" data-cats="<?php echo esc_attr( implode( ' ', $cats ) ); ?>">
                                <div class="manoush-pkg__disc">
                                    <?php echo $product->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- falls back to the WooCommerce placeholder. ?>
                                </div>
                                <h3 class="manoush-item-title"><?php echo esc_html( $product->get_name() ); ?></h3>
                                <?php if ( $meta ) : ?>
                                    <p class="manoush-pkg__meta"><?php echo esc_html( implode( ' · ', $meta ) ); ?></p>
                                <?php endif; ?>
                                <?php if ( $price ) : ?>
                                    <span class="manoush-pkg__price"><?php echo wp_kses_post( $price ); ?></span>
                                <?php endif; ?>
                                <?php if ( ! empty( $s['button_text'] ) ) : ?>
                                    <a <?php $this->print_render_attribute_string( $btn_key ); ?>><?php echo esc_html( $s['button_text'] ); ?></a>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <?php if ( 'yes' === $s['show_table'] ) : ?>
                        <div class="manoush-table-wrap">
                            <table class="manoush-table">
                                <caption class="manoush-sr-only"><?php echo esc_html( wp_strip_all_tags( $s['title'] ) ); ?></caption>
                                <thead>
                                    <tr>
                                        <th scope="col"><?php echo esc_html( $s['th_package'] ); ?></th>
                                        <?php if ( $show_serv ) : ?>
                                            <th scope="col"><?php echo esc_html( $s['th_serves'] ); ?></th>
                                        <?php endif; ?>
                                        <th scope="col"><?php echo esc_html( $s['th_price'] ); ?></th>
                                        <th scope="col"><?php echo esc_html( $s['th_included'] ); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ( $rows as $row ) : ?>
                                        <tr>
                                            <td><?php echo esc_html( $row['name'] ); ?></td>
                                            <?php if ( $show_serv ) : ?>
                                                <td><?php echo esc_html( $row['serves'] ); ?></td>
                                            <?php endif; ?>
                                            <td><?php echo wp_kses_post( $row['price'] ); ?></td>
                                            <td><?php echo esc_html( $row['included'] ); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

                <?php endif; ?>

                <?php if ( ! empty( $s['updated_text'] ) ) : ?>
                    <p class="manoush-updated"><?php echo esc_html( $s['updated_text'] ); ?></p>
                <?php endif; ?>
            </div>
        </section>
        <?php
    }
}
