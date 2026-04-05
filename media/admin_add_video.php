<?php
session_start();

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: admin_login.php');
    exit;
}

// ====== مسار ملف بيانات الفيديوهات JSON ======
$json_file_path = __DIR__ . '/videos.json';
// ====== مسار مجلد رفع الصور ======
$upload_directory = __DIR__ . '/images/';

// دالة لجلب سعر البيتكوين الحالي
function get_bitcoin_price_usd() {
    $url = "https://api.coingecko.com/api/v3/simple/price?ids=bitcoin&vs_currencies=usd";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code == 200 && $response) {
        $data = json_decode($response, true);
        if (isset($data['bitcoin']['usd'])) {
            return $data['bitcoin']['usd'];
        }
    }
    return null;
}

// دالة لقراءة بيانات الفيديو من ملف JSON
function get_videos_data_from_json_file($file_path) {
    if (file_exists($file_path)) {
        $content = file_get_contents($file_path);
        return json_decode($content, true);
    }
    return [];
}

// دالة لكتابة بيانات الفيديو مرة أخرى إلى ملف JSON
function write_videos_data_to_json_file($data, $file_path) {
    $new_json_data = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return file_put_contents($file_path, $new_json_data);
}

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category = $_POST['category'] ?? '';
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    $usd_price = filter_var($_POST['usd_price'] ?? 0, FILTER_VALIDATE_FLOAT);

    $image_uploaded_path = ''; // سيتم تخزين مسار الصورة هنا

    // ====== معالجة رفع الصورة ======
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $file_tmp_name = $_FILES['image_file']['tmp_name'];
        $file_name = basename($_FILES['image_file']['name']);
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif']; // الأنواع المسموح بها

        if (!in_array($file_ext, $allowed_extensions)) {
            $message = 'Invalid image file type. Only JPG, JPEG, PNG, GIF are allowed.';
            $message_type = 'error';
        } else {
            // توليد اسم ملف فريد لمنع التداخل
            $new_file_name = uniqid('thumb_') . '.' . $file_ext;
            $destination_path = $upload_directory . $new_file_name;

            if (move_uploaded_file($file_tmp_name, $destination_path)) {
                // مسار الصورة الذي سيتم حفظه في JSON
                $image_uploaded_path = 'images/' . $new_file_name;
            } else {
                $message = 'Failed to upload image. Check server permissions for the images/ directory.';
                $message_type = 'error';
            }
        }
    } elseif (empty($_POST['image_url_manual'])) { // إذا لم يتم رفع صورة ولم يتم إدخال مسار يدوي
        $message = 'Please upload an image or provide an image URL.';
        $message_type = 'error';
    } else { // إذا تم توفير مسار يدوي
        $image_uploaded_path = trim($_POST['image_url_manual']);
        // يمكنك إضافة تحقق هنا للتأكد من أن المسار يبدأ بـ 'images/' إذا أردت
        if (!preg_match('#^images/[a-zA-Z0-9_\-\./]+\.(jpg|jpeg|png|gif)$#i', $image_uploaded_path)) {
             $message = 'Manual image URL must be relative to the media/ directory and point to an image file (e.g., images/your_image.gif).';
             $message_type = 'error';
        }
    }

    // إذا كان هناك خطأ في رفع الصورة أو لم يتم توفيرها، لا تتابع
    if ($message_type === 'error' && (isset($_FILES['image_file']) && $_FILES['image_file']['error'] !== UPLOAD_ERR_OK || empty($_POST['image_url_manual']))) {
        // لا تفعل شيئًا هنا، الرسالة جاهزة
    }
    // تحقق من باقي المدخلات فقط إذا لم يكن هناك خطأ سابق في الصورة
    elseif (empty($category) || empty($name) || empty($description) || $usd_price === false || $usd_price <= 0 || empty($image_uploaded_path)) {
        $message = 'All fields are required and USD price must be a positive number, and an image must be provided.';
        $message_type = 'error';
    } else {
        $bitcoin_price_usd = get_bitcoin_price_usd();
        if ($bitcoin_price_usd) {
            $btc_price = $usd_price / $bitcoin_price_usd;
        } else {
            $btc_price = $usd_price / 10000; // Fallback example (e.g., $10000 per BTC)
            // إذا كان هناك خطأ في جلب السعر وكان قد تم تعيين رسالة أخرى، أضفها بدلاً من استبدالها
            if ($message_type !== 'error') {
                $message .= ' Could not fetch live BTC price, using a fallback calculation. Check your internet connection or API availability.';
                $message_type = 'warning'; // استخدام warning بدلاً من error هنا إذا كان الأمر مقبولاً
            }
        }

        $all_videos_data = get_videos_data_from_json_file($json_file_path);

        // توليد ID فريد
        $new_id = strtolower(substr($category, 0, 1)) . '_' . uniqid();

        $new_video = [
            'id' => $new_id,
            'name' => $name,
            'description' => $description,
            'image_url' => $image_uploaded_path, // استخدام المسار الذي تم رفعه أو إدخاله يدويًا
            'usd_price' => round($usd_price, 2),
            'btc_price' => round($btc_price, 8)
        ];

        // إضافة الفيديو الجديد إلى الفئة الصحيحة
        if (!isset($all_videos_data[$category])) {
            $all_videos_data[$category] = [];
        }
        $all_videos_data[$category][] = $new_video;

        if (write_videos_data_to_json_file($all_videos_data, $json_file_path)) {
            $message = 'Video added successfully!';
            $message_type = 'success';
            // Optionally redirect to admin_videos.php after success
            // header('Location: admin_videos.php');
            // exit();
            // مسح قيم النموذج بعد الإضافة بنجاح
            $category = $name = $description = $usd_price = $image_uploaded_path = '';
        } else {
            $message = 'Failed to add video. Check file permissions for videos.json.';
            $message_type = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Video - Forbidden Depths Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Creepster&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Specific styles for this page (if not already in style.css) */
        .container {
            flex: 1;
            max-width: 800px;
            margin: 40px auto;
            padding: 20px;
            background-color: #1a1a1a;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.7);
        }
        .container h2 {
            color: #FF6666;
            margin-bottom: 20px;
            font-family: 'Creepster', cursive;
            font-size: 2em;
        }
        form {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        form label {
            font-weight: bold;
            color: #b0b0b0;
            margin-bottom: 5px;
            display: block;
        }
        form input[type="text"],
        form input[type="number"],
        form textarea,
        form select {
            width: 100%;
            padding: 10px;
            border: 1px solid #333;
            border-radius: 5px;
            background-color: #0d0d0d;
            color: #e0e0e0;
            font-size: 1em;
        }
        form textarea {
            resize: vertical;
            min-height: 80px;
        }
        form button[type="submit"] {
            background-color: #CC0000;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1.1em;
            font-weight: bold;
            transition: background-color 0.3s ease;
            margin-top: 10px;
        }
        form button[type="submit"]:hover {
            background-color: #FF3333;
        }
        .message {
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: bold;
        }
        .message.success {
            background-color: #4CAF50;
            color: white;
        }
        .message.error {
            background-color: #f44336;
            color: white;
        }
        .message.warning { /* New style for warnings */
            background-color: #ffc107;
            color: #333;
        }
        /* Style for image upload section */
        .image-upload-section {
            border: 1px dashed #555;
            padding: 20px;
            border-radius: 8px;
            background-color: #222;
            text-align: center;
            margin-bottom: 20px;
        }
        .image-upload-section input[type="file"] {
            display: block;
            width: 100%;
            padding: 10px;
            margin-top: 10px;
            background-color: #0d0d0d;
            color: #e0e0e0;
            border: 1px solid #333;
            border-radius: 5px;
        }
        .image-upload-section p {
            margin: 10px 0;
            font-weight: bold;
            color: #b0b0b0;
        }
        .image-preview {
            max-width: 200px;
            max-height: 200px;
            margin-top: 15px;
            border: 1px solid #444;
            border-radius: 5px;
            display: none; /* Hidden by default */
        }
    </style>
</head>
<body>
    <header>
        <h1>Add New Video</h1>
        <p>Create new enticing content for the trap</p>
    </header>

    <nav>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="admin_videos.php">Manage Videos</a>
        <a href="#">Payment Logs (Coming Soon)</a>
        <a href="admin_logout.php">Logout</a>
    </nav>

    <div class="container">
        <h2>Add Video Details</h2>
        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        <form method="POST" enctype="multipart/form-data">
            <label for="category">Category:</label>
            <select id="category" name="category" required>
                <option value="">-- Select Category --</option>
                <option value="violence" <?php echo (isset($category) && $category === 'violence') ? 'selected' : ''; ?>>Killing & Kidnapping</option>
                <option value="sex" <?php echo (isset($category) && $category === 'sex') ? 'selected' : ''; ?>>Explicit Sexual Content</option>
            </select>

            <label for="name">Video Name:</label>
            <input type="text" id="name" name="name" required placeholder="e.g., The Butcher's Last Meal" value="<?php echo htmlspecialchars($name ?? ''); ?>">

            <label for="description">Description:</label>
            <textarea id="description" name="description" required placeholder="A brief, unsettling description of the content..."><?php echo htmlspecialchars($description ?? ''); ?></textarea>

            <div class="image-upload-section">
                <label for="image_file">Upload Image (Recommended):</label>
                <input type="file" id="image_file" name="image_file" accept="image/jpeg,image/png,image/gif">
                <img id="image_preview" src="#" alt="Image Preview" class="image-preview">
                <p>- OR -</p>
                <label for="image_url_manual">Enter Existing Image URL (relative to media/):</label>
                <input type="text" id="image_url_manual" name="image_url_manual" placeholder="e.g., images/violence_thumb_04.gif">
                <small style="color: #888;">If uploading, leave this field empty. If using an existing image, make sure it's in `media/images/`.</small>
            </div>

            <label for="usd_price">Price in USD:</label>
            <input type="number" id="usd_price" name="usd_price" step="0.01" min="0.01" required placeholder="e.g., 50.00" value="<?php echo htmlspecialchars($usd_price ?? ''); ?>">

            <button type="submit">Add Video</button>
        </form>
    </div>

    <footer>
        &copy; <?php echo date("Y"); ?> Forbidden Depths Admin. All rights reserved.
    </footer>

    <script>
        // JavaScript for image preview
        const imageFile = document.getElementById('image_file');
        const imagePreview = document.getElementById('image_preview');
        const imageUrlManual = document.getElementById('image_url_manual');

        imageFile.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    imagePreview.src = e.target.result;
                    imagePreview.style.display = 'block'; // Show the preview
                };
                reader.readAsDataURL(this.files[0]);
                imageUrlManual.value = ''; // Clear manual URL if file is chosen
            } else {
                imagePreview.src = '#';
                imagePreview.style.display = 'none'; // Hide if no file
            }
        });

        imageUrlManual.addEventListener('input', function() {
            if (this.value) {
                imageFile.value = ''; // Clear file input if manual URL is entered
                imagePreview.src = '#';
                imagePreview.style.display = 'none';
            }
        });
    </script>
</body>
</html>