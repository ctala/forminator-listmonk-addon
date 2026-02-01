<?php
/**
 * Forminator Listmonk Form Settings
 *
 * @package Forminator_Listmonk_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class Forminator_Listmonk_Form_Settings
 */
class Forminator_Listmonk_Form_Settings extends Forminator_Integration_Form_Settings {

    /**
     * Addon settings
     *
     * @var array
     */
    protected $addon_settings = array();

    /**
     * Get module settings wizards
     *
     * @return array
     */
    public function module_settings_wizards() {
        return array(
            array(
                'callback'     => array( $this, 'setup_list' ),
                'is_completed' => array( $this, 'is_setup_completed' ),
            ),
        );
    }

    /**
     * Check if setup is completed
     *
     * @return bool
     */
    public function is_setup_completed() {
        $this->addon_settings = $this->get_settings_values();
        return ! empty( $this->addon_settings['list_id'] ) && ! empty( $this->addon_settings['email_field'] );
    }

    /**
     * Setup list wizard
     *
     * @param array $submitted_data Submitted data.
     * @return array
     */
    public function setup_list( $submitted_data ) {
        $this->addon_settings = $this->get_settings_values();
        
        $list_id     = $this->addon_settings['list_id'] ?? '';
        $email_field = $this->addon_settings['email_field'] ?? '';
        $name_field  = $this->addon_settings['name_field'] ?? '';
        $error       = '';

        // Handle disconnect
        if ( isset( $submitted_data['disconnect'] ) && $submitted_data['disconnect'] ) {
            $this->save_module_settings_values( array() );
            return array(
                'html'         => '',
                'buttons'      => array(),
                'redirect'     => false,
                'has_errors'   => false,
                'notification' => array(
                    'type' => 'success',
                    'text' => esc_html__( 'Listmonk disconnected from this form.', 'forminator-listmonk' ),
                ),
                'is_close'     => true,
            );
        }

        // Process submission
        if ( isset( $submitted_data['list_id'] ) ) {
            $list_id     = sanitize_text_field( $submitted_data['list_id'] );
            $email_field = sanitize_text_field( $submitted_data['email_field'] ?? '' );
            $name_field  = sanitize_text_field( $submitted_data['name_field'] ?? '' );

            if ( empty( $list_id ) || empty( $email_field ) ) {
                $error = esc_html__( 'Please select a list and email field.', 'forminator-listmonk' );
            } else {
                $this->save_module_settings_values( array(
                    'list_id'     => $list_id,
                    'email_field' => $email_field,
                    'name_field'  => $name_field,
                ) );
            }
        }

        // Get lists from Listmonk (with error handling)
        $lists = array();
        try {
            $lists = $this->addon->get_lists();
        } catch ( Exception $e ) {
            $error = $e->getMessage();
        }

        // Build buttons
        $buttons = array();
        if ( $this->is_setup_completed() ) {
            $buttons['disconnect'] = array(
                'markup' => Forminator_Integration::get_button_markup(
                    esc_html__( 'Disconnect', 'forminator-listmonk' ),
                    'sui-button-ghost forminator-addon-disconnect'
                ),
            );
        }
        $buttons['next'] = array(
            'markup' => '<div class="sui-actions-right">' .
                Forminator_Integration::get_button_markup(
                    esc_html__( 'Save', 'forminator-listmonk' ),
                    'forminator-addon-next'
                ) . '</div>',
        );

        // Build HTML
        $html = '<div class="forminator-integration-popup__header">';
        $html .= '<h3 class="sui-box-title sui-lg">' . esc_html__( 'Listmonk Settings', 'forminator-listmonk' ) . '</h3>';
        $html .= '</div>';

        if ( ! empty( $error ) ) {
            $html .= '<div class="sui-notice sui-notice-error"><div class="sui-notice-content"><div class="sui-notice-message"><p>' . esc_html( $error ) . '</p></div></div></div>';
        }

        $html .= '<form enctype="multipart/form-data">';

        // List selection
        $html .= '<div class="sui-form-field">';
        $html .= '<label class="sui-label">' . esc_html__( 'Listmonk List', 'forminator-listmonk' ) . '</label>';
        $html .= '<select name="list_id" class="sui-select">';
        $html .= '<option value="">' . esc_html__( 'Select a list', 'forminator-listmonk' ) . '</option>';
        foreach ( $lists as $id => $name ) {
            $selected = selected( $list_id, $id, false );
            $html .= '<option value="' . esc_attr( $id ) . '"' . $selected . '>' . esc_html( $name ) . '</option>';
        }
        $html .= '</select>';
        $html .= '</div>';

        // Email field
        $html .= '<div class="sui-form-field">';
        $html .= '<label class="sui-label">' . esc_html__( 'Email Field', 'forminator-listmonk' ) . '</label>';
        $html .= '<select name="email_field" class="sui-select">';
        $html .= '<option value="">' . esc_html__( 'Select a field', 'forminator-listmonk' ) . '</option>';
        foreach ( $this->form_fields as $field ) {
            $field_id    = $field['element_id'] ?? '';
            $field_label = $field['field_label'] ?? $field_id;
            if ( empty( $field_id ) ) continue;
            $selected = selected( $email_field, $field_id, false );
            $html .= '<option value="' . esc_attr( $field_id ) . '"' . $selected . '>' . esc_html( $field_label ) . '</option>';
        }
        $html .= '</select>';
        $html .= '</div>';

        // Name field (optional)
        $html .= '<div class="sui-form-field">';
        $html .= '<label class="sui-label">' . esc_html__( 'Name Field (optional)', 'forminator-listmonk' ) . '</label>';
        $html .= '<select name="name_field" class="sui-select">';
        $html .= '<option value="">' . esc_html__( 'None', 'forminator-listmonk' ) . '</option>';
        foreach ( $this->form_fields as $field ) {
            $field_id    = $field['element_id'] ?? '';
            $field_label = $field['field_label'] ?? $field_id;
            if ( empty( $field_id ) ) continue;
            $selected = selected( $name_field, $field_id, false );
            $html .= '<option value="' . esc_attr( $field_id ) . '"' . $selected . '>' . esc_html( $field_label ) . '</option>';
        }
        $html .= '</select>';
        $html .= '</div>';

        $html .= '</form>';

        return array(
            'html'       => $html,
            'buttons'    => $buttons,
            'redirect'   => false,
            'has_errors' => ! empty( $error ),
            'size'       => 'small',
        );
    }
}
