<?php
global $conn;
require 'vendor/autoload.php'; // Include Stripe PHP library
require 'includes/db-connect.php'; // Include the database connection file

// Set your Stripe secret key
\Stripe\Stripe::setApiKey('sk_test_51Qi3EnDe6DGZWjDF1e17TNzajInw2rUnJt1VhFCncFNoJrjFLXCgwJE3Y8PaTraoLEYVYujGDSam4yF2JpRYm2f000oyBCwWjC');

// Stripe webhook secret
$endpoint_secret = 'whsec_ANvfeJMNCqkm8JV9iuvG442N0mzbSR4m';

// Retrieve the payload from the webhook
$payload = @file_get_contents('php://input');
$sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'];

try {
    // Verify the webhook signature
    $event = \Stripe\Webhook::constructEvent($payload, $sig_header, $endpoint_secret);

    // Handle the event (e.g., `checkout.session.completed`)
    switch ($event->type) {
        case 'checkout.session.completed':
            $session = $event->data->object;

            // Access metadata (example: user ID and plan ID from session metadata)
            $userId = $session->metadata->user_id;
            $planId = $session->metadata->plan_id;

            // Perform database operations using $conn
            $subscriptionType = ($planId === 'premium') ? 'Premium' : 'Premium+';
            $startDate = date('Y-m-d');
            $endDate = date('Y-m-d', strtotime('+1 month'));

            $query = "INSERT INTO subscriptions (user_id, subscription_type, start_date, end_date, is_active) 
                      VALUES ('$userId', '$subscriptionType', '$startDate', '$endDate', 1)";
            if (mysqli_query($conn, $query)) {
                error_log("Subscription added for user ID: $userId");
            } else {
                error_log("Database error: " . mysqli_error($conn));
            }
            break;

        default:
            // Log unhandled event
            error_log('Unhandled event type: ' . $event->type);
    }

    http_response_code(200); // Acknowledge Stripe webhook
} catch (\Stripe\Exception\SignatureVerificationException $e) {
    http_response_code(400);
    echo 'Webhook error: ' . $e->getMessage();
} catch (Exception $e) {
    http_response_code(400);
    echo 'General error: ' . $e->getMessage();
}
