<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);


require "../vendor/autoload.php";


$stripe_secret_key = "sk_test_51Qi3EnDe6DGZWjDF1e17TNzajInw2rUnJt1VhFCncFNoJrjFLXCgwJE3Y8PaTraoLEYVYujGDSam4yF2JpRYm2f000oyBCwWjC";

\Stripe\Stripe::setApiKey($stripe_secret_key);


$product_name = $_POST['product_name'] ?? 'Undefined Product';
$price = $_POST['price'] ?? 0;

$checkout_session = \Stripe\Checkout\Session::create([
    "mode" => "payment",
    "success_url" => "http://localhost/LetterApp-Web/templates/success.php",
    "cancel_url" => "http://localhost/LetterApp-Web/templates/cancel.html",
    "locale" => "auto",
    "line_items" => [
        [
            "quantity" => 1,
            "price_data" => [
                "currency" => "usd",
                "unit_amount" => 1000,
                "product_data" => [
                    "name" => "Subscription"
                ]
            ]
        ],

    ]
]);

http_response_code(303);
header("Location: " . $checkout_session->url);