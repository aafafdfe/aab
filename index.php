if (file_exists($json_file_path)) {
            $json_data = file_get_contents($json_file_path);
            $products_data = json_decode($json_data, true);

            if ($products_data !== null && isset($products_data['products']) && is_array($products_data['products'])) {
                $filtered_products = [];
                // Filter products based on search query
                if (!empty($search_query)) {
                    $lower_search_query = strtolower($search_query);
                    foreach ($products_data['products'] as $product) {
                        // Check if product name or description contains the search query (case-insensitive)
                        if (stripos($product['name'], $lower_search_query) !== false || stripos($product['description'], $lower_search_query) !== false) {
                            $filtered_products[] = $product;
                        }
                    }
                } else {
                    // If no search query, show all products
                    $filtered_products = $products_data['products'];
                }

                // Categorize filtered products
                if (!empty($filtered_products)) {
                    foreach ($filtered_products as $product) {
                        $category = $product['category'];
                        if (!isset($categorized_products[$category])) {
                            $categorized_products[$category] = [];
                        }
                        $categorized_products[$category][] = $product;
                    }

                    // Display products by category
                    foreach ($categorized_products as $category_name => $products_in_category) {
                        ?>
                        <div class="category-section">
                            <h2><?php echo htmlspecialchars($category_name); ?></h2>
                            <div class="product-grid">
                                <?php
                                foreach ($products_in_category as $product) {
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
                                ?>
                            </div>
                        </div>
                        <?php
                    }
                } else {
                    echo "<p class='no-products-found'>No products found matching your search criteria.</p>";
                }
            } else {
                echo "<p style='color: #FF6666;'>Error: Could not decode products data from JSON file or 'products' key not found.</p>";
            }
        } else {
            echo "<p style='color: #FF6666;'>Error: products.json file not found at " . htmlspecialchars($json_file_path) . "</p>";
        }
        ?>
    </div>

    <footer>
        &copy; <?php echo date("Y"); ?> Black Track Market. All rights reserved.
    </footer>
</body>
</html>