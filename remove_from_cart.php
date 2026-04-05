<?php
session_start(); // Start the PHP session

if (isset($_POST['product_id']) && isset($_SESSION['cart'])) {
    $product_id_to_remove = htmlspecialchars($_POST['product_id']);

    foreach ($_SESSION['cart'] as $key => $item) {
        if ($item['id'] === $product_id_to_remove) {
            // Remove the item from the cart array
            unset($_SESSION['cart'][$key]);
            // Re-index the array to prevent issues with foreach loops later
            $_SESSION['cart'] = array_values($_SESSION['cart']);
            break; // Stop after finding and removing the item
        }
    }
}

// Redirect back to the cart page
header('Location: cart.php');
exit();
?>