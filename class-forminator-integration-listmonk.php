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
        // Forminator stores the configured list IDs as strings.
        if ( ! ( is_string( $list_id ) || is_int( $list_id ) )
            || ! preg_match( '/^[1-9][0-9]*$/D', (string) $list_id )
            || (string) (int) $list_id !== (string) $list_id ) {
            return new WP_Error( 'listmonk_error', __( 'Invalid list ID', 'forminator-listmonk' ) );
        }
        $list_id = (int) $list_id;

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
                    'lists'                    => array( $list_id ),
                    // Let Listmonk enforce the opt-in policy at the time of creation.
                    'preconfirm_subscriptions' => false,
                ) ),
                'redirection' => 0,
                'timeout'     => 15,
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
     * Return a verified result set. An error must never look like an empty search.
     */
    private function lookup_subscribers( $url, $auth ) {
        $response = wp_remote_get( $url, $auth );
        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $data = json_decode( wp_remote_retrieve_body( $response ), true )['data'] ?? null;
        if ( 200 !== wp_remote_retrieve_response_code( $response )
            || ! isset( $data['total'], $data['results'] ) || ! is_array( $data['results'] )
            || count( $data['results'] ) !== $data['total'] ) {
            return new WP_Error( 'listmonk_error', __( 'Subscriber lookup failed', 'forminator-listmonk' ) );
        }
        return $data['results'];
    }

    /**
     * Resolve a duplicate without replacing the profile or its list memberships.
     */
    private function add_existing_to_list( $email, $list_id ) {
        $base  = trailingslashit( $this->get_setting( 'api_url' ) ) . 'api/';
        $auth  = array(
            'headers'     => array(
                'Authorization' => 'Basic ' . base64_encode( $this->get_setting( 'api_user' ) . ':' . $this->get_setting( 'api_token' ) ),
            ),
            'redirection' => 0,
            'timeout'     => 15,
        );
        $query = rawurlencode( "subscribers.email = '" . str_replace( "'", "''", $email ) . "'" );
        $rows  = $this->lookup_subscribers( $base . 'subscribers?query=' . $query, $auth );
        if ( is_wp_error( $rows ) ) {
            return $rows;
        }

        // A list-scoped account can receive a conflict for an invisible subscriber.
        if ( empty( $rows ) ) {
            return $this->add_missing_membership( $email, $list_id, $base, $auth, $query );
        }

        $subscriber = $rows[0] ?? array();
        if ( 1 !== count( $rows ) || ! is_int( $subscriber['id'] ?? null ) || $subscriber['id'] < 1
            || ! is_string( $subscriber['email'] ?? null ) || 0 !== strcasecmp( $subscriber['email'], $email ) ) {
            return new WP_Error( 'listmonk_error', __( 'Ambiguous subscriber lookup', 'forminator-listmonk' ) );
        }
        if ( 'blocklisted' === ( $subscriber['status'] ?? '' ) ) {
            return true;
        }
        if ( 'enabled' !== ( $subscriber['status'] ?? '' ) || ! is_array( $subscriber['lists'] ?? null ) ) {
            return new WP_Error( 'listmonk_error', __( 'Incomplete subscriber details', 'forminator-listmonk' ) );
        }
        foreach ( $subscriber['lists'] as $list ) {
            if ( ! is_int( $list['id'] ?? null ) ) {
                return new WP_Error( 'listmonk_error', __( 'Invalid list membership', 'forminator-listmonk' ) );
            }
            if ( $list_id === $list['id'] ) {
                // Includes unsubscribed and unconfirmed memberships.
                return true;
            }
        }

        return $this->add_missing_membership( $email, $list_id, $base, $auth, $query, $subscriber['id'] );
    }

    /**
     * Listmonk's bulk add does not send confirmation mail. A double opt-in
     * duplicate must use the public subscription flow or stop without a write.
     */
    private function add_missing_membership( $email, $list_id, $base, $auth, $query, $subscriber_id = null ) {
        $response = wp_remote_get( $base . 'lists/' . $list_id, $auth );
        if ( is_wp_error( $response ) ) {
            return $response;
        }
        $list = json_decode( wp_remote_retrieve_body( $response ), true )['data'] ?? null;
        if ( 200 !== wp_remote_retrieve_response_code( $response ) || $list_id !== ( $list['id'] ?? null )
            || ! in_array( $list['type'] ?? '', array( 'public', 'private' ), true )
            || ! in_array( $list['optin'] ?? '', array( 'single', 'double' ), true )
            || 'active' !== ( $list['status'] ?? '' ) || ! wp_is_uuid( $list['uuid'] ?? '' ) ) {
            return new WP_Error( 'listmonk_error', __( 'List verification failed', 'forminator-listmonk' ) );
        }

        if ( null !== $subscriber_id && 'single' === $list['optin'] ) {
            // Omit status so a concurrent opt-out is not overwritten by the list operation.
            $auth['method']                  = 'PUT';
            $auth['headers']['Content-Type'] = 'application/json';
            $auth['body']                    = wp_json_encode( array(
                'ids'             => array( $subscriber_id ),
                'action'          => 'add',
                'target_list_ids' => array( $list_id ),
            ) );
            return $this->subscription_result( wp_remote_request( $base . 'subscribers/lists', $auth ) );
        }
        if ( 'public' !== $list['type'] ) {
            return new WP_Error( 'listmonk_error', __( 'Cannot use public subscription for a private list', 'forminator-listmonk' ) );
        }

        $url   = $base . 'subscribers?list_id=' . $list_id . '&subscription_status=unsubscribed&query=' . $query;
        $prior = $this->lookup_subscribers( $url, $auth );
        if ( is_wp_error( $prior ) ) {
            return $prior;
        }
        if ( ! empty( $prior ) ) {
            return true;
        }

        // Do not pass API credentials, a name or profile data to the public endpoint.
        $response = wp_remote_post(
            $base . 'public/subscription',
            array(
                'headers'     => array( 'Content-Type' => 'application/json' ),
                'redirection' => 0,
                'timeout'     => 15,
                'body'        => wp_json_encode( array(
                    'email'      => $email,
                    'list_uuids' => array( $list['uuid'] ),
                ) ),
            )
        );
        return $this->subscription_result( $response, $list['optin'] );
    }

    /**
     * Propagate transport errors and unsuccessful responses to Forminator.
     */
    private function subscription_result( $response, $optin = null ) {
        if ( is_wp_error( $response ) ) {
            return $response;
        }
        $data = json_decode( wp_remote_retrieve_body( $response ), true )['data'] ?? null;
        $ok   = null === $optin ? true === $data : ( $data['has_optin'] ?? null ) === ( 'double' === $optin );
        if ( 200 !== wp_remote_retrieve_response_code( $response ) || ! $ok ) {
            return new WP_Error( 'listmonk_error', __( 'Subscription request failed', 'forminator-listmonk' ) );
        }
        return true;
    }
}
