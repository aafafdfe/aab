<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit();
}

$json_file_path = 'products.json';
$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['product_id'])) {
    $product_id_to_delete = htmlspecialchars($_POST['product_id']);
    $products = [];

    // Load products
    if (file_exists($json_file_path)) {
        $json_data = file_get_contents($json_file_path);
        $decoded_data = json_decode($json_data, true);
        if ($decoded_data !== null && isset($decoded_data['products']) && is_array($decoded_data['products'])) {
            $products = $decoded_data['products'];
        }
    }

    $initial_count = count($products);
    // Filter out the product to be deleted
    $products = array_filter($products, function($product) use ($product_id_to_delete) {
        return $product['id'] !== $product_id_to_delete;
    });

    if (count($products) < $initial_count) {
        file_put_contents($json_file_path, json_encode(['products' => array_values($products)], JSON_PRETTY_PRINT)); // array_values to re-index
        $message = "Product deleted successfully!";
    } else {
        $message = "Product not found or could not be deleted.";
    }
} else {
    $message = "Invalid request or no product ID provided.";
}

// Redirect back to manage_products.php with a message
// This message can be displayed on manage_products.php by checking $_SESSION['admin_message']
$_SESSION['admin_message'] = $message; 
header('Location: manage_products.php');
exit();
?>