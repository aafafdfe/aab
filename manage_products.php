<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit();
}

$json_file_path = 'products.json';
$products = [];

// Load products
if (file_exists($json_file_path)) {
    $json_data = file_get_contents($json_file_path);
    $decoded_data = json_decode($json_data, true);
    if ($decoded_data !== null && isset($decoded_data['products']) && is_array($decoded_data['products'])) {
        $products = $decoded_data['products'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - Black Track Market</title>
    <link href="https://fonts.googleapis.com/css2?family=Creepster&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="admin-container">
        <h2>Manage Products</h2>
        <div class="admin-actions">
            <a href="add_product.php">Add New Product</a>
        </div>
        <table class="product-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Image</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>BTC Price</th>
                    <th>USD Price</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr><td colspan="8" style="text-align: center; color: #FF6666;">No products found.</td></tr>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($product['id']); ?></td>
                            <td><img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>"></td>
                            <td><?php echo htmlspecialchars($product['name']); ?></td>
                            <td><?php echo htmlspecialchars($product['category']); ?></td>
                            <td><?php echo htmlspecialchars($product['price_btc']); ?></td>
                            <td><?php echo htmlspecialchars($product['price_usd']); ?></td>
                            <td><?php echo htmlspecialchars($product['status']); ?></td>
                            <td class="actions">
                                <a href="edit_product.php?id=<?php echo htmlspecialchars($product['id']); ?>">Edit</a>
                                <form action="delete_product.php" method="post" style="display:inline-block;">
                                    <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($product['id']); ?>">
                                    <button type="submit" class="delete-btn" onclick="return confirm('Are you sure you want to delete this forbidden item?');">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <footer>
        &copy; <?php echo date("Y"); ?> Black Track Market. Admin Panel.
    </footer>
</body>
</html>