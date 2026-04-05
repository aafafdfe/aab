<?php
session_start();
// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$json_file_path = 'products.json';
$products = [];
if (file_exists($json_file_path)) {
    $json_data = file_get_contents($json_file_path);
    $decoded_data = json_decode($json_data, true);
    if ($decoded_data !== null && isset($decoded_data['products']) && is_array($decoded_data['products'])) {
        $products = $decoded_data['products'];
    }
}

// Handle removing an item from the cart
if (isset($_GET['remove_item'])) {
    $item_id_to_remove = $_GET['remove_item'];
    foreach ($_SESSION['cart'] as $key => $item) {
        if ($item['id'] == $item_id_to_remove) {
            unset($_SESSION['cart'][$key]);
            break;
        }
    }
    // Re-index the array to prevent issues with foreach loops
    $_SESSION['cart'] = array_values($_SESSION['cart']);
    header('Location: cart.php'); // Redirect to clear the GET parameter
    exit();
}

$cart_items_details = [];
$total_price_usd = 0;
$total_price_btc = 0;

foreach ($_SESSION['cart'] as $cart_item) {
    foreach ($products as $product) {
        if ($product['id'] == $cart_item['id']) {
            $cart_items_details[] = $product;
            // Remove ' USD' and ' BTC' from prices for calculation
            $usd_price = floatval(str_replace(' USD', '', $product['price_usd']));
            $btc_price = floatval(str_replace(' BTC', '', $product['price_btc']));

            $total_price_usd += $usd_price;
            $total_price_btc += $btc_price;
            break;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Cart - Black Track Market</title>
    <link href="https://fonts.googleapis.com/css2?family=Creepster&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <img src="logo.png" alt="Black Track Market Logo">
        <h1>Your Acquisition List</h1>
        <p>Items secured for transit.</p>
    </header>

    <nav>
        <a href="index.php">Home</a>
        <a href="categories.php">Categories</a>
        <a href="cart.php">Cart (<?php echo isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0; ?>)</a>
        <a href="about.php">About Us</a>
        <a href="contact.php">Contact</a>
    </nav>

    <div class="container">
        <h2>Items in Cart</h2>
        <?php if (!empty($cart_items_details)): ?>
            <div class="cart-items">
                <?php foreach ($cart_items_details as $item): ?>
                    <div class="cart-item">
                        <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                        <div class="cart-item-details">
                            <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                            <p><?php echo htmlspecialchars($item['description']); ?></p>
                            <p class="price">Price: <?php echo htmlspecialchars($item['price_usd']); ?> / <span class="btc"><?php echo htmlspecialchars($item['price_btc']); ?></span></p>
                        </div>
                        <div class="cart-item-actions">
                            <a href="cart.php?remove_item=<?php echo htmlspecialchars($item['id']); ?>" class="remove-from-cart-btn">Remove</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="cart-summary">
                <p>Total Estimated USD: <span class="total">$<?php echo number_format($total_price_usd, 2); ?></span></p>
                <p>Total Estimated BTC: <span class="total btc"><?php echo number_format($total_price_btc, 8); ?> BTC</span></p>

                <a href="bitcoin_payment.php" class="checkout-btn">Proceed to Payment</a>
            </div>
        <?php else: ?>
            <p class="empty-cart-message">Your acquisition list is empty. Time to find some secrets.</p>
        <?php endif; ?>
    </div>

    <footer>
        &copy; <?php echo date("Y"); ?> Black Track Market. All rights reserved.
    </footer>
</body>
</html>