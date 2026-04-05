<?php
session_start(); // Start the PHP session

if (isset($_POST['product_id'])) {
    $product_id = htmlspecialchars($_POST['product_id']);

    // Initialize the cart in the session if it doesn't exist
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    // Check if the product is already in the cart
    $product_exists_in_cart = false;
    foreach ($_SESSION['cart'] as $key => $item) {
        if ($item['id'] === $product_id) {
            // If product already exists, just increment quantity
            $_SESSION['cart'][$key]['quantity']++;
            $product_exists_in_cart = true;
            break;
        }
    }

    if (!$product_exists_in_cart) {
        // Add new product to cart with quantity 1
        $_SESSION['cart'][] = [
            'id' => $product_id,
            'quantity' => 1
        ];
    }

    // Redirect to the cart page
    header('Location: cart.php');
    exit();
} else {
    // If no product ID was submitted, redirect to home
    header('Location: index.php');
    exit();
}
?>