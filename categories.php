<?php
session_start(); // Start the PHP session
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Black Track Market - Categories</title>
    <link href="https://fonts.googleapis.com/css2?family=Creepster&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <img src="logo.png" alt="Black Track Market Logo">
        <h1>Black Track Market - Categories</h1>
        <p>Explore the depths of our forbidden offerings.</p>
    </header>

    <nav>
        <a href="index.php">Home</a>
        <a href="categories.php">Categories</a>
        <a href="cart.php">Cart (<?php echo isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0; ?>)</a>
        <a href="about.php">About Us</a>
        <a href="contact.php">Contact</a>
    </nav>

    <div class="container">
        <?php
        $json_file_path = 'products.json';
        $products_data = [];
        $unique_categories = [];
        $selected_category = isset($_GET['cat']) ? htmlspecialchars($_GET['cat']) : ''; // Get selected category from URL

        if (file_exists($json_file_path)) {
            $json_data = file_get_contents($json_file_path);
            $decoded_data = json_decode($json_data, true);

            if ($decoded_data !== null && isset($decoded_data['products']) && is_array($decoded_data['products'])) {
                $products_data = $decoded_data['products'];
                // Extract unique categories
                foreach ($products_data as $product) {
                    if (!in_array($product['category'], $unique_categories)) {
                        $unique_categories[] = $product['category'];
                    }
                }
                sort($unique_categories); // Sort categories alphabetically
            }
        }

        if (empty($selected_category)) {
            // Display all categories if no specific category is selected
            echo "<h2>Choose a Category:</h2>";
            echo "<ul class='categories-list'>";
            foreach ($unique_categories as $category) {
                echo "<li><a href='categories.php?cat=" . urlencode($category) . "'>" . htmlspecialchars($category) . "</a></li>";
            }
            echo "</ul>";
        } else {
            // Display products for the selected category
            echo "<h2>Category: " . htmlspecialchars($selected_category) . "</h2>";
            echo "<a href='categories.php' style='color: #FF0000; text-decoration: underline; margin-bottom: 20px; display: inline-block;'>&larr; Back to All Categories</a>";
            echo "<div class='product-grid'>";
            $category_found = false;
            foreach ($products_data as $product) {
                if ($product['category'] === $selected_category) {
                    $category_found = true;
                    ?>
                    <div class="product-item">
                        <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                        <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                        <p><?php echo htmlspecialchars($product['description']); ?></p>
                        <div class="product-price">
                            <span class="btc">BTC: <?php echo htmlspecialchars($product['price_btc']); ?></span>
                            <span>USD: <?php echo htmlspecialchars($product['price_usd']); ?></span>
                        </div>
                        <p>Status: <?php echo htmlspecialchars($product['status']); ?></p>
                        <form action="add_to_cart.php" method="post">
                            <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($product['id']); ?>">
                            <button type="submit" class="add-to-cart-btn">Add to Cart</button>
                        </form>
                    </div>
                    <?php
                }
            }
            if (!$category_found) {
                echo "<p style='color: #FF6666;'>No products found in this category or category does not exist.</p>";
            }
            echo "</div>";
        }
        ?>
    </div>

    <footer>
        &copy; <?php echo date("Y"); ?> Black Track Market. All rights reserved.
    </footer>
</body>
</html>