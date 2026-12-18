<?php
/**
 * Run with php tests/subscriptions.php. No WordPress install or network needed.
 */
if ( 'cli' !== PHP_SAPI ) {
    exit;
}

error_reporting( E_ALL );
set_error_handler( function ( $level, $message, $file, $line ) {
    throw new ErrorException( $message, 0, $level, $file, $line );
} );

define( 'ABSPATH', __DIR__ . '/' );
define( 'FORMINATOR_ADDON_LISTMONK_VERSION', 'test' );
const API = 'https://news.example.org/api/';
const ADDRESS = "o'neill+form@example.org";
const UUID_TARGET = '0a10ef89-5a55-4a39-a814-61785d758258';

class Forminator_Integration {
    protected $_description;

    public function get_settings_values() {
        return array( 'api_url' => 'https://news.example.org', 'api_user' => 'fixture', 'api_token' => 'stub' );
    }
}

class WP_Error {
    public $message;
    public function __construct( $code, $message ) {
        $this->message = $message;
    }
}

function __( $message ) { return $message; }
function esc_html__( $message ) { return $message; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function trailingslashit( $url ) { return rtrim( $url, '/' ) . '/'; }
function wp_json_encode( $value ) { return json_encode( $value ); }
function wp_is_uuid( $value ) { return UUID_TARGET === $value; }
function wp_remote_retrieve_response_code( $response ) { return $response['code']; }
function wp_remote_retrieve_body( $response ) { return $response['body']; }
function wp_remote_get( $url, $args ) { return request_stub( 'GET', $url, $args ); }
function wp_remote_post( $url, $args ) { return request_stub( 'POST', $url, $args ); }
function wp_remote_request( $url, $args ) { return request_stub( $args['method'], $url, $args ); }

require dirname( __DIR__ ) . '/class-forminator-integration-listmonk.php';

function check( $condition, $message ) {
    global $scenario;
    if ( ! $condition ) {
        throw new RuntimeException( $scenario . ' — ' . $message );
    }
}

function request_stub( $method, $url, $args ) {
    global $queue;
    check( ! empty( $queue ), "Unexpected request $method $url" );
    list( $expected, $path, $response, $body ) = array_shift( $queue );
    check( $expected === $method && API . $path === $url, "Unexpected request $method $url" );
    check( 0 === $args['redirection'], 'Following a redirect' );
    $auth = $args['headers']['Authorization'] ?? null;
    if ( 'public/subscription' === $path ) {
        check( null === $auth, 'API credentials on a public request' );
    } else {
        check( 'Basic ' . base64_encode( 'fixture:stub' ) === $auth, 'Missing API credentials' );
    }
    if ( null !== $body ) {
        check( 'application/json' === $args['headers']['Content-Type'], 'Wrong content type' );
        check( json_decode( $args['body'], true ) === $body, 'Unexpected payload' );
    } else {
        check( ! isset( $args['body'] ), 'Unexpected request body' );
    }
    return $response;
}

function reply( $code = 200, $data = true ) {
    return array( 'code' => $code, 'body' => json_encode( array( 'data' => $data ) ) );
}
function results( ...$rows ) {
    return reply( 200, array( 'total' => count( $rows ), 'results' => $rows ) );
}

$count = 0;
function run_case( $label, $steps, $success, $id = '37' ) {
    global $scenario, $queue, $count;
    $scenario = $label;
    $queue    = $steps;
    $result   = Forminator_Integration_Listmonk::get_instance()->add_subscriber( ADDRESS, 'New name', $id );
    check( empty( $queue ), 'Skipped expected requests' );
    check( $success ? true === $result : is_wp_error( $result ), 'Unexpected result' );
    ++$count;
}

$query   = rawurlencode( "subscribers.email = 'o''neill+form@example.org'" );
$create  = function ( $response ) {
    return array( 'POST', 'subscribers', $response, array(
        'email' => ADDRESS, 'name' => 'New name', 'status' => 'enabled',
        'lists' => array( 37 ), 'preconfirm_subscriptions' => false,
    ) );
};
$conflict = $create( reply( 409 ) );
$lookup   = function ( $response ) use ( $query ) {
    return array( 'GET', 'subscribers?query=' . $query, $response, null );
};
$visible  = array(
    'id' => 82, 'email' => strtoupper( ADDRESS ), 'name' => 'Original name',
    'lists' => array( array( 'id' => 12 ) ), 'status' => 'enabled', 'attribs' => array( 'keep' => true ),
);
$list   = array( 'id' => 37, 'uuid' => UUID_TARGET, 'type' => 'public', 'optin' => 'single', 'status' => 'active' );
$target = function ( $response ) {
    return array( 'GET', 'lists/37', $response, null );
};
$readable = $target( reply( 200, $list ) );
$found = $lookup( results( $visible ) );
$add   = function ( $response ) {
    return array( 'PUT', 'subscribers/lists', $response, array(
        'ids' => array( 82 ), 'action' => 'add', 'target_list_ids' => array( 37 ),
    ) );
};
$error = new WP_Error( 'http', 'Transport error' );

foreach ( array( 0, -37, '37x', '37.1', '37,42', '999999999999999999999', true, null, array() ) as $bad_id ) {
    run_case( 'Reject invalid configured ID', array(), false, $bad_id );
}
run_case( 'Create', array( $create( reply( 201 ) ) ), true, 37 );
run_case( 'No fallback after denied creation', array( $create( reply( 403 ) ) ), false );
run_case( 'No fallback after transport failure', array( $create( $error ) ), false );
run_case( 'Add only the new membership', array( $conflict, $found, $readable, $add( reply() ) ), true );
run_case( 'Rejected list update', array( $conflict, $found, $readable, $add( reply( 200, false ) ) ), false );
run_case( 'Failed list update', array( $conflict, $found, $readable, $add( reply( 422 ) ) ), false );
run_case( 'Transport failure on update', array( $conflict, $found, $readable, $add( $error ) ), false );
foreach ( array( 'confirmed', 'unconfirmed', 'unsubscribed' ) as $status ) {
    $member = $visible;
    $member['lists'][] = array( 'id' => 37, 'subscription_status' => $status );
    run_case( "Preserve $status", array( $conflict, $lookup( results( $member ) ) ), true );
}
$blocked = array_replace( $visible, array( 'status' => 'blocklisted' ) );
run_case( 'Preserve global block', array( $conflict, $lookup( results( $blocked ) ) ), true );

$bad_searches = array(
    $error, reply( 403 ), reply( 502 ), array( 'code' => 200, 'body' => 'not JSON' ),
    reply( 200, array( 'total' => 0 ) ), reply( 200, array( 'total' => 0, 'results' => array( $visible ) ) ),
);
foreach ( $bad_searches as $bad ) {
    run_case( 'Failed or malformed lookup', array( $conflict, $lookup( $bad ) ), false );
}
foreach ( array( array( 'id' => 0 ), array( 'email' => 'other@example.org' ), array( 'status' => null ), array( 'lists' => null ), array( 'lists' => array( array() ) ) ) as $change ) {
    run_case( 'Ambiguous subscriber', array( $conflict, $lookup( results( array_replace( $visible, $change ) ) ) ), false );
}
run_case( 'Multiple matches', array( $conflict, $lookup( results( $visible, $visible ) ) ), false );

$hidden = $lookup( results() );
$prior    = function ( $response ) use ( $query ) {
    return array( 'GET', 'subscribers?list_id=37&subscription_status=unsubscribed&query=' . $query, $response, null );
};
$public   = function ( $response ) {
    return array( 'POST', 'public/subscription', $response, array( 'email' => ADDRESS, 'list_uuids' => array( UUID_TARGET ) ) );
};
foreach ( array( 'id' => 12, 'type' => 'private', 'optin' => 'unsupported', 'status' => 'archived', 'uuid' => 'invalid' ) as $key => $value ) {
    $wrong = array_replace( $list, array( $key => $value ) );
    run_case( "Reject ineligible list $key", array( $conflict, $hidden, $target( reply( 200, $wrong ) ) ), false );
}
foreach ( array( $error, reply( 403, $list ), reply( 200, null ) ) as $bad ) {
    run_case( 'Cannot verify list', array( $conflict, $hidden, $target( $bad ) ), false );
}
foreach ( $bad_searches as $bad ) {
    run_case( 'Cannot verify opt-out', array( $conflict, $hidden, $readable, $prior( $bad ) ), false );
}
run_case( 'Existing opt-out', array( $conflict, $hidden, $readable, $prior( results( $member ) ) ), true );
run_case( 'Scoped duplicate', array( $conflict, $hidden, $readable, $prior( results() ), $public( reply( 200, array( 'has_optin' => false ) ) ) ), true );
foreach ( array( reply( 403 ), reply( 302 ), reply( 200, null ), $error ) as $bad ) {
    run_case( 'Failed public request', array( $conflict, $hidden, $readable, $prior( results() ), $public( $bad ) ), false );
}

$double = $target( reply( 200, array_replace( $list, array( 'optin' => 'double' ) ) ) );
$private_double = $target( reply( 200, array_replace( $list, array( 'type' => 'private', 'optin' => 'double' ) ) ) );
$private_single = $target( reply( 200, array_replace( $list, array( 'type' => 'private' ) ) ) );
run_case( 'Existing visible subscriber to a private single opt-in list', array( $conflict, $found, $private_single, $add( reply() ) ), true );
foreach ( array( $found, $hidden ) as $seen ) {
    $steps = array( $conflict, $seen, $double, $prior( results() ) );
    run_case( 'Request confirmation for a public double opt-in list',
        array_merge( $steps, array( $public( reply( 200, array( 'has_optin' => true ) ) ) ) ), true );
    run_case( 'Do not report success if the confirmation was skipped',
        array_merge( $steps, array( $public( reply( 200, array( 'has_optin' => false ) ) ) ) ), false );
    run_case( 'No public fallback for a private double opt-in list', array( $conflict, $seen, $private_double ), false );
    run_case( 'No confirmation request after opt-out', array( $conflict, $seen, $double, $prior( results( $member ) ) ), true );
    run_case( 'Do not guess opt-in policy if list lookup fails', array( $conflict, $seen, $target( reply( 403 ) ) ), false );
}

echo "$count subscription cases passed on PHP " . PHP_VERSION . "\n";
