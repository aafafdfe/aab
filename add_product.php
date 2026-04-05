<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit();
}

$message = '';
$error = '';

$json_file_path = 'products.json';
$products = [];
$unique_categories = []; 
$upload_dir = 'images/'; // Define the upload directory

// Ensure the upload directory exists and is writable
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true); // Create directory if it doesn't exist
}

// Load existing products and extract unique categories
if (file_exists($json_file_path)) {
    $json_data = file_get_contents($json_file_path);
    $decoded_data = json_decode($json_data, true);
    if ($decoded_data !== null && isset($decoded_data['products']) && is_array($decoded_data['products'])) {
        $products = $decoded_data['products'];
        foreach ($products as $product) {
            if (isset($product['category']) && !empty($product['category']) && !in_array($product['category'], $unique_categories)) {
                $unique_categories[] = $product['category'];
            }
        }
        sort($unique_categories); 
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $category = '';
    if (isset($_POST['category_select']) && $_POST['category_select'] === 'new_category' && isset($_POST['new_category_input']) && !empty(trim($_POST['new_category_input']))) {
        $category = trim($_POST['new_category_input']);
    } elseif (isset($_POST['category_select']) && $_POST['category_select'] !== 'new_category' && !empty(trim($_POST['category_select']))) {
        $category = trim($_POST['category_select']);
    } else {
        $error = "Please select an existing category or enter a new one.";
    }

    $description = trim($_POST['description']);
    $image_url = ''; // Initialize image_url. This will hold the final URL/path.
    $price_btc = trim($_POST['price_btc']); // Get BTC price from form
    $price_usd = trim($_POST['price_usd']); // Get USD price from form
    $status = trim($_POST['status']);

    // --- Start Image Upload Handling (Priority to file upload) ---
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
        $file_tmp_name = $_FILES['product_image']['tmp_name'];
        $file_name = $_FILES['product_image']['name'];
        $file_size = $_FILES['product_image']['size'];
        $file_type = $_FILES['product_image']['type'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        $allowed_extensions = array('jpg', 'jpeg', 'png', 'gif');
        $max_file_size = 5 * 1024 * 1024; // 5MB

        if (!in_array($file_ext, $allowed_extensions)) {
            $error = "Invalid file type. Only JPG, JPEG, PNG, GIF are allowed.";
        } elseif ($file_size > $max_file_size) {
            $error = "File size exceeds 5MB limit.";
        } else {
            // Generate a unique file name to prevent overwrites
            $new_file_name = uniqid('img_', true) . '.' . $file_ext;
            $destination_path = $upload_dir . $new_file_name;

            if (move_uploaded_file($file_tmp_name, $destination_path)) {
                $image_url = $destination_path; // Use the path of the uploaded file
            } else {
                $error = "Error uploading file. Check folder permissions.";
            }
        }
    } else if (!empty(trim($_POST['image_url']))) { // If no file uploaded, check the direct URL field (original field)
        $image_url = trim($_POST['image_url']);
        $image_url = str_replace('\\', '/', $image_url); // Normalize path separators
    } else {
        // Only set an error if NEITHER file was uploaded NOR direct URL was provided
        $error = "Please upload an image or provide an image URL.";
    }
    // --- End Image Upload Handling ---

    if (empty($name) || empty($category) || empty($description) || empty($image_url) || empty($price_btc) || empty($price_usd) || empty($status)) {
        // Combine field validation with image upload error
        if (empty($error)) { // If no error from image upload, set a general "all fields required"
             $error = "All fields are required.";
        }
    } else {
        $new_product = [
            'id' => uniqid(),
            'name' => $name,
            'category' => $category,
            'description' => $description,
            'image_url' => $image_url, // This now contains either uploaded path or direct URL
            'price_btc' => $price_btc . ' BTC', // Store with ' BTC'
            'price_usd' => $price_usd . ' USD', // Store with ' USD'
            'status' => $status
        ];

        $products[] = $new_product;

        if (file_put_contents($json_file_path, json_encode(['products' => $products], JSON_PRETTY_PRINT))) {
            $message = "Product added successfully!";
            // Clear POST data except for category and new_category_input to retain selection
            $_POST = []; 
            // Re-fetch categories
            $unique_categories = [];
            foreach ($products as $product) {
                if (isset($product['category']) && !empty($product['category']) && !in_array($product['category'], $unique_categories)) {
                    $unique_categories[] = $product['category'];
                }
            }
            sort($unique_categories);
        } else {
            $error = "Error saving product. Check file permissions.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product - Black Track Market Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Creepster&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        /* CSS for the file input button (optional, can be moved to style.css) */
        .add-edit-form-container form input[type="file"] {
            padding: 8px;
            border: 1px solid #333;
            background-color: #1a1a1a;
            color: #eee;
            border-radius: 5px;
            width: calc(100% - 16px);
            margin-bottom: 15px;
        }
        .add-edit-form-container form input[type="file"]::file-selector-button {
            background-color: #8a2be2; /* Dark purple */
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        .add-edit-form-container form input[type="file"]::file-selector-button:hover {
            background-color: #9932cc; /* Lighter purple on hover */
        }
        /* Adjustments for labels to match input styles */
        .add-edit-form-container label {
            display: block;
            margin-bottom: 8px;
            color: #ccc;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <header>
        <img src="logo.png" alt="Black Track Market Logo">
        <h1>Admin Panel</h1>
        <p>Add New Item</p>
    </header>

    <nav>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="manage_products.php">Manage Products</a>
        <a href="add_product.php">Add Product</a>
        <a href="logout.php">Logout</a>
    </nav>

    <div class="container add-edit-form-container">
        <h2>Add New Product</h2>
        <?php if ($message): ?>
            <p style="color: green; text-align: center; font-weight: bold;"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p style="color: red; text-align: center; font-weight: bold;"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>
        <form action="add_product.php" method="post" enctype="multipart/form-data">
            <label for="name">Product Name:</label>
            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>

            <label for="category_select">Category:</label>
            <select id="category_select" name="category_select" onchange="toggleNewCategoryInput()" required>
                <option value="">-- Select or Add New --</option>
                <?php 
                $selected_category_val = $_POST['category_select'] ?? ''; 
                $new_category_input_val = $_POST['new_category_input'] ?? '';

                foreach ($unique_categories as $cat): 
                    $selected = '';
                    if ($selected_category_val === $cat) {
                        $selected = 'selected';
                    } 
                    echo '<option value="' . htmlspecialchars($cat) . '" ' . $selected . '>' . htmlspecialchars($cat) . '</option>';
                endforeach; 
                ?>
                <option value="new_category" <?php echo ($selected_category_val === 'new_category' || (!empty($new_category_input_val) && !in_array($new_category_input_val, $unique_categories))) ? 'selected' : ''; ?>>
                    -- Add New Category --
                </option>
            </select>
            <input type="text" id="new_category_input" name="new_category_input" placeholder="Enter New Category Name" 
                   style="display: <?php echo ($selected_category_val === 'new_category' || (!empty($new_category_input_val) && !in_array($new_category_input_val, $unique_categories))) ? 'block' : 'none'; ?>; margin-top: 10px;" 
                   value="<?php echo htmlspecialchars($new_category_input_val); ?>">

            <label for="description">Description:</label>
            <textarea id="description" name="description" required><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>

            <label for="image_url">Image URL (e.g., images/product.jpg or external link):</label>
            <input type="text" id="image_url" name="image_url" value="<?php echo htmlspecialchars($_POST['image_url'] ?? ''); ?>" placeholder="Enter direct URL">
            <p style="font-size: 0.8em; color: #aaa; margin-top: -10px; margin-bottom: 15px;">(Use this OR upload a file below)</p>

            <label for="product_image">OR Upload Image File:</label>
            <input type="file" id="product_image" name="product_image" accept="image/jpeg, image/png, image/gif">
            <p style="font-size: 0.8em; color: #aaa; margin-top: -10px; margin-bottom: 15px;">(Max 5MB, JPG, PNG, GIF. If uploaded, this takes priority)</p>


            <label for="price_usd">Price (USD):</label>
            <input type="number" step="0.01" id="price_usd" name="price_usd" value="<?php echo htmlspecialchars($_POST['price_usd'] ?? ''); ?>" placeholder="e.g., 3500" required onkeyup="updateBtcPrice()">

            <label for="price_btc">Price (BTC):</label>
            <input type="text" id="price_btc" name="price_btc" value="<?php echo htmlspecialchars($_POST['price_btc'] ?? ''); ?>" placeholder="Calculating..." readonly required>

            <label for="status">Status:</label>
            <select id="status" name="status" required>
                <option value="Available" <?php echo (($_POST['status'] ?? '') == 'Available') ? 'selected' : ''; ?>>Available</option>
                <option value="Limited Stock" <?php echo (($_POST['status'] ?? '') == 'Limited Stock') ? 'selected' : ''; ?>>Limited Stock</option>
                <option value="Out of Stock" <?php echo (($_POST['status'] ?? '') == 'Out of Stock') ? 'selected' : ''; ?>>Out of Stock</option>
                <option value="On Hold" <?php echo (($_POST['status'] ?? '') == 'On Hold') ? 'selected' : ''; ?>>On Hold</option>
            </select>

            <button type="submit">Add Product</button>
        </form>
        <a href="manage_products.php" class="back-link">Back to Manage Products</a>
    </div>

    <footer>
        &copy; <?php echo date("Y"); ?> Black Track Market. All rights reserved.
    </footer>

    <script>
        function toggleNewCategoryInput() {
            var categorySelect = document.getElementById('category_select');
            var newCategoryInput = document.getElementById('new_category_input');
            if (categorySelect.value === 'new_category') {
                newCategoryInput.style.display = 'block';
                newCategoryInput.setAttribute('required', 'required'); 
            } else {
                newCategoryInput.style.display = 'none';
                newCategoryInput.removeAttribute('required'); 
                newCategoryInput.value = ''; 
            }
        }
        document.addEventListener('DOMContentLoaded', toggleNewCategoryInput);

        // --- New JavaScript for BTC price calculation ---
        async function updateBtcPrice() {
            const priceUsdInput = document.getElementById('price_usd');
            const priceBtcInput = document.getElementById('price_btc');
            const usdValue = parseFloat(priceUsdInput.value);

            if (isNaN(usdValue) || usdValue <= 0) {
                priceBtcInput.value = '';
                return;
            }

            // Fetch BTC price from CoinGecko API
            try {
                // Using a simple, free API for current price
                const response = await fetch('https://api.coingecko.com/api/v3/simple/price?ids=bitcoin&vs_currencies=usd');
                const data = await response.json();
                const btcToUsdRate = data.bitcoin.usd; // e.g., 60000 (1 BTC = 60000 USD)

                if (btcToUsdRate) {
                    const btcValue = usdValue / btcToUsdRate;
                    priceBtcInput.value = btcValue.toFixed(8); // Format to 8 decimal places for BTC
                } else {
                    priceBtcInput.value = 'Error fetching rate';
                }
            } catch (error) {
                console.error('Error fetching Bitcoin price:', error);
                priceBtcInput.value = 'API Error';
            }
        }

        // Call updateBtcPrice on page load if USD value is already present (e.g., after form submission with error)
        document.addEventListener('DOMContentLoaded', updateBtcPrice);

    </script>
</body>
</html>