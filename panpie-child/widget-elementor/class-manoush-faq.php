<?php
/**
 * Section: FAQs (native <details> accordion).
 *
 * @package panpie-child
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;

class Manoush_Faq_Widget extends Manoush_Widget_Base {

    public function get_name() {
        return 'manoush-faq';
    }

    public function get_title() {
        return __( 'Manoush FAQs', 'panpie' );
    }

    public function get_icon() {
        return 'eicon-accordion';
    }

    protected function register_controls() {

        $this->start_controls_section( 'section_content', array(
            'label' => __( 'Content', 'panpie' ),
        ) );

        $this->add_heading_controls( array(
            'tag'   => __( 'FAQs', 'panpie' ),
            'title' => __( 'Catering FAQs', 'panpie' ),
        ) );

        $repeater = new Repeater();

        $repeater->add_control( 'question', array(
            'label'       => __( 'Question', 'panpie' ),
            'type'        => Controls_Manager::TEXT,
            'label_block' => true,
            'default'     => __( 'Question', 'panpie' ),
            'dynamic'     => array( 'active' => true ),
        ) );

        $repeater->add_control( 'answer', array(
            'label'   => __( 'Answer', 'panpie' ),
            'type'    => Controls_Manager::WYSIWYG,
            'default' => '',
        ) );

        $faqs = array(
            array( 'Do you offer halal catering?', 'Yes, all Manoush & Co catering is 100% halal, prepared in our halal kitchens in Padstow and Bankstown. [Certification details to be confirmed.]' ),
            array( 'How much notice do you need for catering?', 'We recommend ordering at least [X hours/days] before your event. For large orders, contact us earlier so we can plan timing and quantities.' ),
            array( "What's the minimum catering order?", 'Our minimum catering order is [X people / $X]. Smaller groups can order from our regular menu online.' ),
            array( 'Do you deliver catering, and to which suburbs?', '[Yes, we deliver to X, Y and Z / Catering is pickup-only] from our Padstow and Bankstown stores.' ),
            array( 'Do you have vegetarian catering options?', 'Yes, our zaatar, cheese and spinach options suit vegetarian guests. Let us know your dietary needs when you enquire.' ),
            array( 'Do you cater for school events in Bankstown?', 'Yes, we cater for school fetes, sports days and staff events across Bankstown and Padstow. [Add any school-specific packages.]' ),
            array( 'How do I pay for a catering order?', '[Payment methods and deposit terms to be confirmed by the client.]' ),
        );
        $defaults = array();
        foreach ( $faqs as $faq ) {
            $defaults[] = array(
                'question' => $faq[0],
                'answer'   => '<p>' . $faq[1] . '</p>',
            );
        }

        $this->add_control( 'items', array(
            'label'       => __( 'Questions', 'panpie' ),
            'type'        => Controls_Manager::REPEATER,
            'fields'      => $repeater->get_controls(),
            'title_field' => '{{{ question }}}',
            'default'     => $defaults,
        ) );

        $this->add_control( 'first_open', array(
            'label'   => __( 'Open First Question', 'panpie' ),
            'type'    => Controls_Manager::SWITCHER,
            'default' => 'yes',
        ) );

        $this->end_controls_section();

        $this->add_section_style_controls();
    }

    protected function render() {
        $s = $this->get_settings_for_display();
        ?>
        <section class="manoush-w manoush-faq" aria-labelledby="<?php echo esc_attr( $this->heading_id() ); ?>">
            <div class="manoush-wrap">
                <div class="manoush-center"><?php $this->render_heading( $s, false ); ?></div>

                <?php if ( ! empty( $s['items'] ) ) : ?>
                    <div class="manoush-faq-list">
                        <?php foreach ( $s['items'] as $i => $item ) : ?>
                            <details<?php echo ( 0 === $i && 'yes' === $s['first_open'] ) ? ' open' : ''; ?>>
                                <summary><?php echo esc_html( $item['question'] ); ?></summary>
                                <div class="manoush-faq__answer"><?php echo $this->parse_text_editor( $item['answer'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
                            </details>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
        <?php
    }
}
