<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit();
}

$message = '';
$error = '';
$product_id = isset($_GET['id']) ? htmlspecialchars($_GET['id']) : '';

$json_file_path = 'products.json';
$products = [];
$product_to_edit = null;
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
            if ($product['id'] == $product_id) {
                $product_to_edit = $product;
            }
        }
        sort($unique_categories);
    }
}

// Redirect if product not found or ID is missing
if (!$product_id || !$product_to_edit) {
    header('Location: manage_products.php');
    exit();
}

// Store the old image URL before any potential changes for deletion purposes
$old_image_url = $product_to_edit['image_url'] ?? '';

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
    // Initialize image_url to the existing product's image URL by default
    $image_url = $product_to_edit['image_url']; 
    
    $price_btc = trim($_POST['price_btc']); // Get BTC price from form
    $price_usd = trim($_POST['price_usd']); // Get USD price from form
    $status = trim($_POST['status']);

    // --- Start Image Upload Handling (Priority to new file upload) ---
    $new_image_uploaded = false;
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
            $new_file_name = uniqid('img_', true) . '.' . $file_ext;
            $destination_path = $upload_dir . $new_file_name;

            if (move_uploaded_file($file_tmp_name, $destination_path)) {
                $image_url = $destination_path; // New image path
                $new_image_uploaded = true;
            } else {
                $error = "Error uploading file. Check folder permissions.";
            }
        }
    } else if (isset($_POST['image_url'])) { // Fallback to direct URL if no new file uploaded
        $direct_url_input = trim($_POST['image_url']);
        // Only update if the direct URL input is different from the old image URL
        // or if a direct URL was provided when no image was previously set.
        if (!empty($direct_url_input) || !empty($old_image_url)) {
            $image_url = str_replace('\\', '/', $direct_url_input); // Normalize path separators
        }
    } 
    // If neither a new file was uploaded nor a direct URL was provided (and old one was empty), then it's an error
    if (empty($image_url) && empty($error)) {
        $error = "Please upload a new image or provide an image URL.";
    }
    // --- End Image Upload Handling ---

    if (empty($name) || empty($category) || empty($description) || empty($image_url) || empty($price_btc) || empty($price_usd) || empty($status)) {
        if (empty($error)) { // If no error from image upload, set a general "all fields required"
             $error = "All fields are required.";
        }
        // Retain form data on error for user convenience by updating $product_to_edit
        $product_to_edit['name'] = $name;
        $product_to_edit['category'] = $category;
        $product_to_edit['description'] = $description;
        $product_to_edit['image_url'] = $image_url; // Keep the new (or old) image_url for display
        $product_to_edit['price_btc'] = $price_btc; // For form display without ' BTC'
        $product_to_edit['price_usd'] = $price_usd; // For form display without ' USD'
        $product_to_edit['status'] = $status;

    } else {
        foreach ($products as $key => $product) {
            if ($product['id'] == $product_id) {
                // If a new image was uploaded and the old one was also a local file, delete the old file
                if ($new_image_uploaded && !empty($old_image_url) && strpos($old_image_url, $upload_dir) === 0 && file_exists($old_image_url)) {
                    unlink($old_image_url); // Delete the old image file
                }
                
                // If the direct URL was changed and no new file was uploaded, check if old image was local and delete
                // This covers cases where user switches from uploaded image to direct URL or new direct URL.
                if (!$new_image_uploaded && $image_url !== $old_image_url && !empty($old_image_url) && strpos($old_image_url, $upload_dir) === 0 && file_exists($old_image_url)) {
                    unlink($old_image_url);
                }


                $products[$key]['name'] = $name;
                $products[$key]['category'] = $category;
                $products[$key]['description'] = $description;
                $products[$key]['image_url'] = $image_url; // Save the new (uploaded or direct) image URL
                $products[$key]['price_btc'] = $price_btc . ' BTC'; // Store with ' BTC'
                $products[$key]['price_usd'] = $price_usd . ' USD'; // Store with ' USD'
                $products[$key]['status'] = $status;
                $product_to_edit = $products[$key]; // Update for display after successful save
                break;
            }
        }

        if (file_put_contents($json_file_path, json_encode(['products' => $products], JSON_PRETTY_PRINT))) {
            $message = "Product updated successfully!";
            // Re-fetch categories and sort them in case a new one was added during edit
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

// Ensure prices are without ' BTC'/' USD' for form fields on initial load or error
$display_price_btc = str_replace(' BTC', '', $product_to_edit['price_btc'] ?? '');
$display_price_usd = str_replace(' USD', '', $product_to_edit['price_usd'] ?? '');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - Black Track Market Admin</title>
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
        .current-image-preview {
            text-align: center;
            margin-bottom: 20px;
        }
        .current-image-preview img {
            max-width: 150px;
            max-height: 150px;
            border: 1px solid #555;
            padding: 5px;
            background-color: #222;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <header>
        <img src="logo.png" alt="Black Track Market Logo">
        <h1>Admin Panel</h1>
        <p>Edit Product</p>
    </header>

    <nav>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="manage_products.php">Manage Products</a>
        <a href="add_product.php">Add Product</a>
        <a href="logout.php">Logout</a>
    </nav>

    <div class="container add-edit-form-container">
        <h2>Edit Product: <?php echo htmlspecialchars($product_to_edit['name'] ?? 'N/A'); ?></h2>
        <?php if ($message): ?>
            <p style="color: green; text-align: center; font-weight: bold;"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p style="color: red; text-align: center; font-weight: bold;"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>
        <form action="edit_product.php?id=<?php echo htmlspecialchars($product_id); ?>" method="post" enctype="multipart/form-data">
            <label for="name">Product Name:</label>
            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($product_to_edit['name'] ?? ''); ?>" required>

            <label for="category_select">Category:</label>
            <select id="category_select" name="category_select" onchange="toggleNewCategoryInput()" required>
                <option value="">-- Select or Add New --</option>
                <?php 
                $current_category = $product_to_edit['category'] ?? '';
                $selected_option_value = $_POST['category_select'] ?? ''; 
                $new_category_input_value = $_POST['new_category_input'] ?? '';

                if (!empty($current_category) && !in_array($current_category, $unique_categories)) {
                    $unique_categories[] = $current_category;
                    sort($unique_categories);
                }

                foreach ($unique_categories as $cat): 
                    $selected = '';
                    if ($_SERVER['REQUEST_METHOD'] == 'POST' && $selected_option_value !== '') {
                        if ($selected_option_value === $cat) {
                            $selected = 'selected';
                        }
                    } else {
                        if ($current_category === $cat) {
                            $selected = 'selected';
                        }
                    }
                    echo '<option value="' . htmlspecialchars($cat) . '" ' . $selected . '>' . htmlspecialchars($cat) . '</option>';
                endforeach; 
                ?>
                <option value="new_category" 
                    <?php 
                    if ($selected_option_value === 'new_category') {
                        echo 'selected';
                    } 
                    elseif (!empty($new_category_input_value) && !in_array($new_category_input_value, $unique_categories)) {
                        echo 'selected';
                    }
                    ?>
                >-- Add New Category --</option>
            </select>
            <input type="text" id="new_category_input" name="new_category_input" placeholder="Enter New Category Name" 
                   style="display: <?php 
                                        if ($selected_option_value === 'new_category' || (!empty($new_category_input_value) && !in_array($new_category_input_value, $unique_categories))) {
                                            echo 'block';
                                        } else {
                                            echo 'none';
                                        }
                                        ?>; margin-top: 10px;" 
                   value="<?php echo htmlspecialchars($new_category_input_value); ?>">


            <label for="description">Description:</label>
            <textarea id="description" name="description" required><?php echo htmlspecialchars($product_to_edit['description'] ?? ''); ?></textarea>

            <?php if (!empty($product_to_edit['image_url'])): ?>
                <div class="current-image-preview">
                    <p>Current Image:</p>
                    <img src="<?php echo htmlspecialchars($product_to_edit['image_url']); ?>" alt="Current Product Image">
                </div>
            <?php endif; ?>

            <label for="image_url">Image URL (e.g., images/product.jpg or external link):</label>
            <input type="text" id="image_url" name="image_url" value="<?php echo htmlspecialchars($product_to_edit['image_url'] ?? ''); ?>" placeholder="Enter direct URL">
            <p style="font-size: 0.8em; color: #aaa; margin-top: -10px; margin-bottom: 15px;">(Use this OR upload a file below)</p>

            <label for="product_image">OR Upload New Image File:</label>
            <input type="file" id="product_image" name="product_image" accept="image/jpeg, image/png, image/gif">
            <p style="font-size: 0.8em; color: #aaa; margin-top: -10px; margin-bottom: 15px;">(Max 5MB, JPG, PNG, GIF. If uploaded, this takes priority)</p>


            <label for="price_usd">Price (USD):</label>
            <input type="number" step="0.01" id="price_usd" name="price_usd" value="<?php echo htmlspecialchars($display_price_usd); ?>" placeholder="e.g., 3500" required onkeyup="updateBtcPrice()">

            <label for="price_btc">Price (BTC):</label>
            <input type="text" id="price_btc" name="price_btc" value="<?php echo htmlspecialchars($display_price_btc); ?>" placeholder="Calculating..." readonly required>

            <label for="status">Status:</label>
            <select id="status" name="status" required>
                <option value="Available" <?php echo (($product_to_edit['status'] ?? '') == 'Available') ? 'selected' : ''; ?>>Available</option>
                <option value="Limited Stock" <?php echo (($product_to_edit['status'] ?? '') == 'Limited Stock') ? 'selected' : ''; ?>>Limited Stock</option>
                <option value="Out of Stock" <?php echo (($product_to_edit['status'] ?? '') == 'Out of Stock') ? 'selected' : ''; ?>>Out of Stock</option>
                <option value="On Hold" <?php echo (($product_to_edit['status'] ?? '') == 'On Hold') ? 'selected' : ''; ?>>On Hold</option>
            </select>

            <button type="submit">Update Product</button>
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

        // Call updateBtcPrice on page load if USD value is already present
        // This ensures the BTC field is populated if editing an existing product
        document.addEventListener('DOMContentLoaded', updateBtcPrice);
    </script>
</body>
</html>