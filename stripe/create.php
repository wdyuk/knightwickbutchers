<?php
require __DIR__.'/../cms_wdy/application.php';
require __DIR__.'/../vendor/autoload.php';
require_once __DIR__ . '/../includes/stripe_http_client.php';
configure_stripe_http_client();

$stripe = new \Stripe\StripeClient(STRIPE_PRIVATE_KEY);

header('Content-Type: application/json');

try {
  
  // retrieve JSON from POST body
  $json_str = file_get_contents('php://input');
  $json_obj = json_decode($json_str);

  $order = table_fetch_row('orders','id="'.$json_obj->id.'"');
  $amount = ($order['total'] * 100);

  $paymentIntent = $stripe->paymentIntents->create([
    'amount' => $amount,
    'currency' => 'gbp'
  ]);

  $output = [
    'clientSecret' => $paymentIntent->client_secret,
  ];

  echo json_encode($output);

} catch (Throwable $e) {

  http_response_code(500);
  echo json_encode(['error' => $e->getMessage()]);

}
