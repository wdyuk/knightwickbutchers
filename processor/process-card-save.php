<?php
error_reporting(E_ALL);
ini_set('display_errors',1);

use Cart\Cart;
use Cart\Storage\SessionStore;
use Cart\CartItem;

require_once ('../vendor/autoload.php');
require '../cms_wdy/application.php';

$json_str = file_get_contents('php://input');
$params = json_decode($json_str, true);

if (!is_array($params) || empty($params['orderid'])) {
    echo json_encode(array('status' => 'failed', 'message' => 'Invalid payment request.'));
    exit();
}

$order = table_fetch_row('orders','status = "PENDING" AND id = '.$params['orderid'].'');

if (!$order) {
    header('Location: /checkout?no-order-details');
    exit();
}

$thisorderid = $order['id'];

$cartid = strtolower(preg_replace("/[^a-zA-Z0-9]+/", "", SITE_NAME)).'-wdy-cart';

$cartSessionStore = new SessionStore();

$cart = new Cart($cartid, $cartSessionStore);
if(isset($_SESSION[$cartid])) {
    $cart->restore();
}

$cartItems = $cart->all();
$cartTotal = $cart->total();
$cartTotalItems = $cart->totalItems();
$response = ['status' => 'failed'];
if (!isset($params['collect'])) {
    //do payment
    $setupIntent = isset($params['setupIntent']) && is_array($params['setupIntent']) ? $params['setupIntent'] : null;
    if (empty($setupIntent['id']) || empty($setupIntent['payment_method'])) {
        echo json_encode(array('status' => 'failed', 'message' => 'Missing payment setup confirmation.'));
        exit();
    }

    $alreadySubmitted = table_fetch_row('orders','stripe_setup_intent="'.$setupIntent['id'].'"');

    if ($alreadySubmitted) {
        // echo '<h2>Sorry, there has been a problem processing your payment</h2>';
        // echo '<p>A paymentintent for this payment has already been submitted</p>';
        // echo '<p>Please <a href="/checkout?already-submitted">click here to try again.</a></p>';
        
    } else {

    
        $websitetoken = generateRandomToken();

        $paymentIntentId = $setupIntent['id'];
        $paymentMethodId = $setupIntent['payment_method'];
        
        $fields = array(
            'customer_comments',
            'status',
            'stripe_error',
            'updated_at',
            'stripe_setup_intent',
            'stripe_payment_method',
            'websitetoken'
            );

        $values = array(
                        'customer_comments' => $params['comments'],
                        'status' => 'CARD AUTHORISED',
                        'stripe_error' => '',
                        'updated_at' => date('Y-m-d H:i:s'),
                        'stripe_setup_intent' => $paymentIntentId,
                        'stripe_payment_method' => $paymentMethodId,
                        'websitetoken' => $websitetoken
        );
        table_update('orders', $fields, $values ,'id="'.$thisorderid.'"');
        process_order($thisorderid);
        $cart->clear();
        $response = ['status' => 'ok', 'orderid' => $thisorderid, 'websitetoken' => $websitetoken];
        
        
    }
} 
 echo json_encode($response);
?>
