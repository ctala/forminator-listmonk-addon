<?php
/**
 * Forminator Listmonk Form Hooks
 *
 * @package Forminator_Listmonk_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class Forminator_Listmonk_Form_Hooks
 */
class Forminator_Listmonk_Form_Hooks extends Forminator_Integration_Form_Hooks {

    /**
     * Add entry fields - override to skip API validation
     *
     * @param array $submitted_data Submitted data.
     * @param array $current_entry_fields Current entry fields.
     * @return array
     */
    public function add_entry_fields( $submitted_data, $current_entry_fields = array(), $entry = null ) {
        $settings = $this->settings_instance->get_settings_values();
        
        if ( empty( $settings['list_id'] ) || empty( $settings['email_field'] ) ) {
            return array();
        }

        $email = $submitted_data[ $settings['email_field'] ] ?? '';
        $name  = '';
        
        if ( ! empty( $settings['name_field'] ) && isset( $submitted_data[ $settings['name_field'] ] ) ) {
            $name = $submitted_data[ $settings['name_field'] ];
        }

        $result = array(
            'name'  => 'listmonk',
            'value' => array(
                'is_sent'     => false,
                'description' => __( 'Not sent', 'forminator-listmonk' ),
            ),
        );

        if ( ! empty( $email ) && is_email( $email ) ) {
            $list_ids = array_map( 'trim', explode( ',', $settings['list_id'] ) );
            $errors   = array();
            foreach ( $list_ids as $list_id ) {
                if ( empty( $list_id ) ) continue;
                $response = $this->addon->add_subscriber( $email, $name, $list_id );
                if ( is_wp_error( $response ) ) {
                    $errors[] = $response->get_error_message();
                }
            }
            if ( empty( $errors ) ) {
                $result['value'] = array(
                    'is_sent'     => true,
                    'description' => __( 'Subscriber added to Listmonk', 'forminator-listmonk' ),
                );
            } else {
                $result['value'] = array(
                    'is_sent'     => false,
                    'description' => implode( '; ', $errors ),
                );
            }
        }

        return $result;
    }
}
