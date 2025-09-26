<?php
global $userId;
require 'vendor/autoload.php'; // Include Stripe PHP library

\Stripe\Stripe::setApiKey('sk_test_51Qi3EnDe6DGZWjDF1e17TNzajInw2rUnJt1VhFCncFNoJrjFLXCgwJE3Y8PaTraoLEYVYujGDSam4yF2JpRYm2f000oyBCwWjC'); // Replace with your secret key

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$planId = $input['planId'];

try {
    $checkoutSession = \Stripe\Checkout\Session::create([
        'payment_method_types' => ['card'],
        'line_items' => [[
            'price' => $planId,
            'quantity' => 1,
        ]],
        'mode' => 'subscription',
        'success_url' => 'http://localhost/letterApp-Web/templates/success.html',
        'cancel_url' => 'http://localhost/letterApp-Web/templates/cancel.html',
        'metadata' => [
            'user_id' => $userId, // Pass the current user's ID
            'plan_id' => $planId  // Pass the selected plan ID
        ],
    ]);

    echo json_encode(['id' => $checkoutSession->id]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
