<?php
/**
 * The Forminator_Integration_Listmonk class.
 *
 * @package Forminator_Listmonk_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class Forminator_Integration_Listmonk
 */
final class Forminator_Integration_Listmonk extends Forminator_Integration {

    /**
     * Instance
     *
     * @var self|null
     */
    private static $_instance = null;

    /**
     * Slug
     *
     * @var string
     */
    protected $_slug = 'listmonk';

    /**
     * Version
     *
     * @var string
     */
    protected $_version = FORMINATOR_ADDON_LISTMONK_VERSION;

    /**
     * Minimum Forminator version
     *
     * @var string
     */
    protected $_min_forminator_version = '1.1';

    /**
     * Short title
     *
     * @var string
     */
    protected $_short_title = 'Listmonk';

    /**
     * Title
     *
     * @var string
     */
    protected $_title = 'Listmonk';

    /**
     * Icon
     *
     * @var string
     */
    protected $_image = '';

    /**
     * Icon 2x
     *
     * @var string
     */
    protected $_image_x2 = '';

    /**
     * Get instance (required by Forminator)
     *
     * @return self
     */
    public static function get_instance() {
        if ( is_null( self::$_instance ) ) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    /**
     * Constructor
     */
    public function __construct() {
        $this->_description = esc_html__( 'Send form submissions to your Listmonk newsletter lists', 'forminator-listmonk' );
    }

    /**
     * Get icon
     *
     * @return string
     */
    public function get_icon() {
        return forminator_addon_listmonk_url() . 'assets/icon.png';
    }

    /**
     * Get icon 2x
     *
     * @return string
     */
    public function get_icon_x2() {
        return forminator_addon_listmonk_url() . 'assets/icon@2x.png';
    }

    /**
     * Get image (for popup)
     *
     * @return string
     */
    public function get_image() {
        return forminator_addon_listmonk_url() . 'assets/icon.png';
    }

    /**
     * Get image 2x (for popup)
     *
     * @return string
     */
    public function get_image_x2() {
        return forminator_addon_listmonk_url() . 'assets/icon@2x.png';
    }

    /**
     * Check if addon is connected
     *
     * @return bool
     */
    public function is_connected() {
        $api_url   = $this->get_setting( 'api_url', '' );
        $api_user  = $this->get_setting( 'api_user', '' );
        $api_token = $this->get_setting( 'api_token', '' );
        return ! empty( $api_url ) && ! empty( $api_user ) && ! empty( $api_token );
    }

    /**
     * Check if authorized
     *
     * @return bool
     */
    public function is_authorized() {
        return $this->is_connected();
    }

    /**
     * Check if module is connected
     *
     * @param int    $module_id Module ID.
     * @param string $module_slug Module type.
     * @param bool   $check_lead Check lead.
     * @return bool
     */
    public function is_module_connected( $module_id, $module_slug = 'form', $check_lead = false ) {
        $form_settings_instance = $this->get_addon_settings( $module_id, 'form' );
        if ( ! $form_settings_instance instanceof Forminator_Integration_Form_Settings ) {
            return false;
        }
        $settings = $form_settings_instance->get_settings_values();
        return ! empty( $settings['list_id'] ) && ! empty( $settings['email_field'] );
    }

    /**
     * Get settings wizard steps
     *
     * @return array
     */
    public function settings_wizards() {
        return array(
            array(
                'callback'     => array( $this, 'setup_connection' ),
                'is_completed' => array( $this, 'is_connected' ),
            ),
        );
    }

    /**
     * Setup connection wizard
     *
     * @param array $submitted_data Submitted data.
     * @param int   $form_id Form ID.
     * @return array
     */
    public function setup_connection( $submitted_data, $form_id = 0 ) {
        $api_url   = $this->get_setting( 'api_url', '' );
        $api_user  = $this->get_setting( 'api_user', '' );
        $api_token = $this->get_setting( 'api_token', '' );
        $error     = '';
        $success   = '';

        // Handle disconnect
        if ( isset( $submitted_data['disconnect'] ) && $submitted_data['disconnect'] ) {
            $this->save_settings_values( array() );
            $api_url   = '';
            $api_user  = '';
            $api_token = '';
            $success   = esc_html__( 'Disconnected successfully.', 'forminator-listmonk' );
        }

        // Process form submission
        if ( isset( $submitted_data['api_url'] ) && ! isset( $submitted_data['disconnect'] ) ) {
            $api_url   = sanitize_text_field( $submitted_data['api_url'] );
            $api_user  = sanitize_text_field( $submitted_data['api_user'] ?? '' );
            $api_token = sanitize_text_field( $submitted_data['api_token'] ?? '' );

            if ( empty( $api_url ) || empty( $api_user ) || empty( $api_token ) ) {
                $error = esc_html__( 'Please fill in all fields.', 'forminator-listmonk' );
            } else {
                $api_url = rtrim( $api_url, '/' );
                $test = $this->test_connection( $api_url, $api_user, $api_token );
                
                if ( is_wp_error( $test ) ) {
                    $error = $test->get_error_message();
                } else {
                    $this->save_settings_values( array(
                        'api_url'   => $api_url,
                        'api_user'  => $api_user,
                        'api_token' => $api_token,
                    ) );
                    $success = esc_html__( 'Connected successfully!', 'forminator-listmonk' );
                }
            }
        }

        // Build buttons
        $buttons = array();
        if ( $this->is_connected() ) {
            $buttons['disconnect'] = array(
                'markup' => self::get_button_markup(
                    esc_html__( 'Disconnect', 'forminator-listmonk' ),
                    'sui-button-ghost forminator-addon-disconnect'
                ),
            );
        }
        $buttons['next'] = array(
            'markup' => self::get_button_markup(
                $this->is_connected() ? esc_html__( 'Update', 'forminator-listmonk' ) : esc_html__( 'Connect', 'forminator-listmonk' ),
                'sui-button-blue forminator-addon-connect'
            ),
        );

        // Build HTML
        $html = '<div class="forminator-integration-popup__header">';
        $html .= '<h3 class="sui-box-title sui-lg">' . esc_html__( 'Connect to Listmonk', 'forminator-listmonk' ) . '</h3>';
        $html .= '<p class="sui-description">' . esc_html__( 'Enter your Listmonk API credentials.', 'forminator-listmonk' ) . '</p>';
        $html .= '</div>';

        if ( ! empty( $error ) ) {
            $html .= '<div class="sui-notice sui-notice-error" style="margin-bottom: 20px;"><div class="sui-notice-content"><div class="sui-notice-message"><p>' . esc_html( $error ) . '</p></div></div></div>';
        }

        if ( ! empty( $success ) ) {
            $html .= '<div class="sui-notice sui-notice-success" style="margin-bottom: 20px;"><div class="sui-notice-content"><div class="sui-notice-message"><p>' . esc_html( $success ) . '</p></div></div></div>';
        }

        $html .= '<form>';
        
        $html .= '<div class="sui-form-field">';
        $html .= '<label class="sui-label">' . esc_html__( 'Listmonk URL', 'forminator-listmonk' ) . '</label>';
        $html .= '<input type="text" name="api_url" class="sui-form-control" placeholder="https://listmonk.example.com" value="' . esc_attr( $api_url ) . '" />';
        $html .= '<span class="sui-description">' . esc_html__( 'Your Listmonk installation URL (without /api/)', 'forminator-listmonk' ) . '</span>';
        $html .= '</div>';

        $html .= '<div class="sui-form-field">';
        $html .= '<label class="sui-label">' . esc_html__( 'API Username', 'forminator-listmonk' ) . '</label>';
        $html .= '<input type="text" name="api_user" class="sui-form-control" value="' . esc_attr( $api_user ) . '" />';
        $html .= '</div>';

        $html .= '<div class="sui-form-field">';
        $html .= '<label class="sui-label">' . esc_html__( 'API Token', 'forminator-listmonk' ) . '</label>';
        $html .= '<input type="password" name="api_token" class="sui-form-control" value="' . esc_attr( $api_token ) . '" />';
        $html .= '</div>';

        $html .= '</form>';

        return array(
            'html'       => $html,
            'buttons'    => $buttons,
            'redirect'   => false,
            'has_errors' => ! empty( $error ),
        );
    }

    /**
     * Test connection to Listmonk
     *
     * @param string $api_url API URL.
     * @param string $api_user API User.
     * @param string $api_token API Token.
     * @return true|WP_Error
     */
    public function test_connection( $api_url, $api_user, $api_token ) {
        $response = wp_remote_get(
            trailingslashit( $api_url ) . 'api/lists',
            array(
                'headers' => array(
                    'Authorization' => 'Basic ' . base64_encode( $api_user . ':' . $api_token ),
                ),
                'timeout' => 15,
            )
        );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        if ( 200 !== $code ) {
            return new WP_Error( 'listmonk_error', __( 'Invalid API credentials or URL. HTTP code: ', 'forminator-listmonk' ) . $code );
        }

        return true;
    }

    /**
     * Get Listmonk lists
     *
     * @return array
     */
    public function get_lists() {
        $api_url   = $this->get_setting( 'api_url', '' );
        $api_user  = $this->get_setting( 'api_user', '' );
        $api_token = $this->get_setting( 'api_token', '' );

        if ( empty( $api_url ) ) {
            return array();
        }

        $response = wp_remote_get(
            trailingslashit( $api_url ) . 'api/lists',
            array(
                'headers' => array(
                    'Authorization' => 'Basic ' . base64_encode( $api_user . ':' . $api_token ),
                ),
                'timeout' => 15,
            )
        );

        if ( is_wp_error( $response ) ) {
            return array();
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( ! isset( $body['data']['results'] ) ) {
            return array();
        }

        $lists = array();
        foreach ( $body['data']['results'] as $list ) {
            $lists[ $list['id'] ] = $list['name'];
        }

        return $lists;
    }

    /**
     * Get setting value
     *
     * @param string $key Key.
     * @param mixed  $default Default.
     * @return mixed
     */
    public function get_setting( $key, $default = '' ) {
        $settings = $this->get_settings_values();
        return isset( $settings[ $key ] ) ? $settings[ $key ] : $default;
    }

    /**
     * Add subscriber to Listmonk
     *
     * @param string $email Email.
     * @param string $name Name.
     * @param int    $list_id List ID.
     * @return true|WP_Error
     */
    public function add_subscriber( $email, $name, $list_id ) {
        $api_url   = $this->get_setting( 'api_url', '' );
        $api_user  = $this->get_setting( 'api_user', '' );
        $api_token = $this->get_setting( 'api_token', '' );

        $response = wp_remote_post(
            trailingslashit( $api_url ) . 'api/subscribers',
            array(
                'headers' => array(
                    'Authorization' => 'Basic ' . base64_encode( $api_user . ':' . $api_token ),
                    'Content-Type'  => 'application/json',
                ),
                'body'    => wp_json_encode( array(
                    'email'                    => $email,
                    'name'                     => $name,
                    'status'                   => 'enabled',
                    'lists'                    => array( intval( $list_id ) ),
                    'preconfirm_subscriptions' => true,
                ) ),
                'timeout' => 15,
            )
        );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        
        if ( 409 === $code ) {
            return $this->add_existing_to_list( $email, $list_id );
        }

        if ( $code < 200 || $code >= 300 ) {
            $body    = json_decode( wp_remote_retrieve_body( $response ), true );
            $message = $body['message'] ?? __( 'Unknown error', 'forminator-listmonk' );
            return new WP_Error( 'listmonk_error', $message );
        }

        return true;
    }

    /**
     * Add existing subscriber to list
     *
     * @param string $email Email.
     * @param int    $list_id List ID.
     * @return true|WP_Error
     */
    private function add_existing_to_list( $email, $list_id ) {
        $api_url   = $this->get_setting( 'api_url', '' );
        $api_user  = $this->get_setting( 'api_user', '' );
        $api_token = $this->get_setting( 'api_token', '' );

        $response = wp_remote_get(
            trailingslashit( $api_url ) . 'api/subscribers?query=' . urlencode( "email = '" . $email . "'" ),
            array(
                'headers' => array(
                    'Authorization' => 'Basic ' . base64_encode( $api_user . ':' . $api_token ),
                ),
                'timeout' => 15,
            )
        );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        
        if ( empty( $body['data']['results'] ) ) {
            return new WP_Error( 'listmonk_error', __( 'Subscriber not found', 'forminator-listmonk' ) );
        }

        $subscriber    = $body['data']['results'][0];
        $subscriber_id = $subscriber['id'];
        $current_lists = array_column( $subscriber['lists'] ?? array(), 'id' );

        if ( in_array( intval( $list_id ), $current_lists, true ) ) {
            return true;
        }

        $new_lists = array_merge( $current_lists, array( intval( $list_id ) ) );

        $update_response = wp_remote_request(
            trailingslashit( $api_url ) . 'api/subscribers/' . $subscriber_id,
            array(
                'method'  => 'PUT',
                'headers' => array(
                    'Authorization' => 'Basic ' . base64_encode( $api_user . ':' . $api_token ),
                    'Content-Type'  => 'application/json',
                ),
                'body'    => wp_json_encode( array(
                    'email'  => $subscriber['email'],
                    'name'   => $subscriber['name'],
                    'status' => $subscriber['status'],
                    'lists'  => $new_lists,
                ) ),
                'timeout' => 15,
            )
        );

        if ( is_wp_error( $update_response ) ) {
            return $update_response;
        }

        return true;
    }
}
