<?php
session_start();

// Redirect if cart is empty, no point in going to payment
if (empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit();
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

$total_price_usd = 0;
$total_price_btc = 0;

foreach ($_SESSION['cart'] as $cart_item) {
    foreach ($products as $product) {
        if ($product['id'] == $cart_item['id']) {
            // Remove ' USD' and ' BTC' from prices for calculation
            $usd_price = floatval(str_replace(' USD', '', $product['price_usd']));
            $btc_price = floatval(str_replace(' BTC', '', $product['price_btc']));

            $total_price_usd += $usd_price;
            $total_price_btc += $btc_price;
            break;
        }
    }
}

// **Updated:** Use the provided Bitcoin address and QR code image
$bitcoin_address = "bc1q70den0h4zmar7ceu598r6jxzp6pj78xxey066z";
$qr_code_image_path = "images/code.png"; // Path to your local QR code image

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bitcoin Payment - Black Track Market</title>
    <link href="https://fonts.googleapis.com/css2?family=Creepster&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .payment-details {
            background-color: #1A1A1A;
            border: 1px solid #333333;
            border-radius: 8px;
            padding: 30px;
            text-align: center;
            margin-top: 30px;
            box-shadow: 0 0 15px rgba(255, 0, 0, 0.3);
        }
        .payment-details h2 {
            color: #00FF00;
            font-size: 2.5em;
            margin-bottom: 20px;
        }
        .payment-details p {
            font-size: 1.1em;
            color: #DDDDDD;
            margin-bottom: 15px;
        }
        .payment-details .amount-btc {
            font-size: 1.8em;
            color: #F7931A; /* Bitcoin orange */
            font-weight: bold;
            margin-top: 10px;
            margin-bottom: 20px;
        }
        .payment-details .bitcoin-address {
            background-color: #0A0A0A;
            color: #00FF00;
            padding: 10px;
            border-radius: 5px;
            font-family: monospace;
            font-size: 1.1em;
            word-break: break-all;
            margin: 20px auto;
            display: inline-block;
            max-width: 90%;
            border: 1px dashed #00FF00;
        }
        .payment-details img {
            margin-top: 20px;
            border: 2px solid #F7931A;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(247, 147, 26, 0.5);
            max-width: 250px; /* Ensure QR code fits well */
            height: auto;
        }
        .warning-message {
            color: #FF6666;
            font-size: 1em;
            margin-top: 30px;
            font-weight: bold;
        }
        .back-to-cart-btn {
            background-color: #555555;
            color: #FFFFFF;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1em;
            margin-top: 30px;
            text-decoration: none;
            display: inline-block;
            transition: background-color 0.3s ease;
        }
        .back-to-cart-btn:hover {
            background-color: #777777;
        }
    </style>
</head>
<body>
    <header>
        <img src="logo.png" alt="Black Track Market Logo">
        <h1>Initiate Bitcoin Transfer</h1>
        <p>The final step to acquisition.</p>
    </header>

    <nav>
        <a href="index.php">Home</a>
        <a href="categories.php">Categories</a>
        <a href="cart.php">Cart (<?php echo isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0; ?>)</a>
        <a href="about.php">About Us</a>
        <a href="contact.php">Contact</a>
    </nav>

    <div class="container">
        <?php if (!empty($total_price_btc) && $total_price_btc > 0): ?>
            <div class="payment-details">
                <h2>Total Amount to Transfer:</h2>
                <p class="amount-btc"><?php echo number_format($total_price_btc, 8); ?> BTC</p>

                <p>Transfer this exact amount to the following Bitcoin address:</p>
                <div class="bitcoin-address" id="bitcoinAddress"><?php echo htmlspecialchars($bitcoin_address); ?></div>
                <button onclick="copyAddress()" style="background-color: #F7931A; color: #000; padding: 8px 15px; border: none; border-radius: 5px; cursor: pointer; margin-top: 10px; font-weight: bold;">Copy Address</button>

                <p style="margin-top: 25px;">Or scan the QR code:</p>
                <img src="<?php echo htmlspecialchars($qr_code_image_path); ?>" alt="Bitcoin QR Code">

                <p class="warning-message">
                    Warning: Send only Bitcoin (BTC) to this address. Sending any other cryptocurrency will result in permanent loss of funds. This transaction is irreversible.
                </p>
                <p class="warning-message">
                    Once payment is sent, allow time for blockchain confirmations. We will verify your transaction discreetly.
                </p>
            </div>
        <?php else: ?>
            <p class="empty-cart-message">Your cart is empty. Please add items before proceeding to payment.</p>
            <div style="text-align: center; margin-top: 30px;">
                <a href="cart.php" class="back-to-cart-btn">&larr; Back to Cart</a>
            </div>
        <?php endif; ?>
    </div>

    <footer>
        &copy; <?php echo date("Y"); ?> Black Track Market. All rights reserved.
    </footer>

    <script>
        function copyAddress() {
            const addressText = document.getElementById('bitcoinAddress').innerText;
            navigator.clipboard.writeText(addressText).then(() => {
                alert('Bitcoin address copied to clipboard!');
            }).catch(err => {
                console.error('Failed to copy address:', err);
            });
        }
    </script>
</body>
</html>