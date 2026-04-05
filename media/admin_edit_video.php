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
$video_to_edit = null;

// الحصول على ID الفيديو من الـ URL أو من POST عند إرسال النموذج
$video_id = $_GET['id'] ?? $_POST['video_id'] ?? '';

// إذا لم يتم تحديد ID
if (empty($video_id)) {
    $_SESSION['message'] = 'No video ID specified for editing.';
    header('Location: admin_videos.php');
    exit();
}

$all_videos_data = get_videos_data_from_json_file($json_file_path);

// البحث عن الفيديو لتعديله (عند تحميل الصفحة لأول مرة أو بعد فشل POST)
if (!empty($video_id) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    foreach ($all_videos_data as $category_name => $videos_in_category) {
        foreach ($videos_in_category as $index => $video) {
            if ($video['id'] === $video_id) {
                $video_to_edit = $video;
                $video_to_edit['original_category'] = $category_name; // حفظ الفئة الأصلية
                $video_to_edit['index_in_category'] = $index; // حفظ الفهرس (مهم للتعديل)
                break 2; // الخروج من الحلقتين
            }
        }
    }
    if (!$video_to_edit) {
        $_SESSION['message'] = 'Video not found.';
        header('Location: admin_videos.php');
        exit();
    }
}


// معالجة إرسال النموذج (التعديل)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_video_id = $_POST['video_id'] ?? '';
    $category = $_POST['category'] ?? '';
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    $usd_price = filter_var($_POST['usd_price'] ?? 0, FILTER_VALIDATE_FLOAT);
    $current_image_url = $_POST['current_image_url'] ?? ''; // الصورة الحالية من النموذج

    $image_final_path = $current_image_url; // المسار الافتراضي هو المسار الحالي

    // ====== معالجة رفع الصورة الجديدة ======
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $file_tmp_name = $_FILES['image_file']['tmp_name'];
        $file_name = basename($_FILES['image_file']['name']);
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

        if (!in_array($file_ext, $allowed_extensions)) {
            $message = 'Invalid image file type. Only JPG, JPEG, PNG, GIF are allowed.';
            $message_type = 'error';
        } else {
            $new_file_name = uniqid('thumb_') . '.' . $file_ext;
            $destination_path = $upload_directory . $new_file_name;

            if (move_uploaded_file($file_tmp_name, $destination_path)) {
                $image_final_path = 'images/' . $new_file_name;
                // اختياري: حذف الصورة القديمة إذا تم رفع صورة جديدة
                if (!empty($current_image_url) && file_exists(__DIR__ . '/' . $current_image_url)) {
                    // تجنب حذف الصور الافتراضية إذا كانت موجودة (مثل logo.png, bitcoin_qr.png)
                    if (!preg_match('/^(images\/bitcoin_qr\.png|images\/logo\.png|images\/violence_thumb_0[1-3]\.gif|images\/sex_thumb_0[1-3]\.gif)$/', $current_image_url)) {
                        unlink(__DIR__ . '/' . $current_image_url);
                    }
                }
            } else {
                $message = 'Failed to upload new image. Check server permissions for the images/ directory.';
                $message_type = 'error';
            }
        }
    } elseif (!empty($_POST['image_url_manual'])) { // إذا تم إدخال مسار يدوي جديد
        $manual_url = trim($_POST['image_url_manual']);
        if (!preg_match('#^images/[a-zA-Z0-9_\-\./]+\.(jpg|jpeg|png|gif)$#i', $manual_url)) {
            $message = 'Manual image URL must be relative to the media/ directory and point to an image file (e.g., images/your_image.gif).';
            $message_type = 'error';
        } else {
            $image_final_path = $manual_url;
            // اختياري: حذف الصورة القديمة إذا كان المسار اليدوي مختلفًا وكان المسار القديم قابلًا للحذف
            if ($image_final_path !== $current_image_url && !empty($current_image_url) && file_exists(__DIR__ . '/' . $current_image_url)) {
                if (!preg_match('/^(images\/bitcoin_qr\.png|images\/logo\.png|images\/violence_thumb_0[1-3]\.gif|images\/sex_thumb_0[1-3]\.gif)$/', $current_image_url)) {
                    unlink(__DIR__ . '/' . $current_image_url);
                }
            }
        }
    }
    // إذا لم يتم رفع صورة ولم يتم إدخال مسار يدوي جديد، فسيتم استخدام $image_final_path الذي هو $current_image_url (الصورة الحالية).

    // إذا كان هناك خطأ في رفع الصورة أو المسار اليدوي، لا تتابع
    if ($message_type === 'error') {
        // لا تفعل شيئًا، الرسالة جاهزة.
        // يجب إعادة تحميل بيانات الفيديو لتعبئة النموذج بشكل صحيح بعد الخطأ
        foreach ($all_videos_data as $category_name => $videos_in_category) {
            foreach ($videos_in_category as $index => $video) {
                if ($video['id'] === $video_id) {
                    $video_to_edit = $video;
                    $video_to_edit['original_category'] = $category_name;
                    $video_to_edit['index_in_category'] = $index;
                    break 2;
                }
            }
        }
    }
    // تحقق من باقي المدخلات فقط إذا لم يكن هناك خطأ سابق في الصورة
    elseif (empty($category) || empty($name) || empty($description) || $usd_price === false || $usd_price <= 0 || empty($image_final_path)) {
        $message = 'All fields are required and USD price must be a positive number, and an image must be provided.';
        $message_type = 'error';
        // يجب إعادة تحميل بيانات الفيديو لتعبئة النموذج بشكل صحيح بعد الخطأ
        foreach ($all_videos_data as $category_name => $videos_in_category) {
            foreach ($videos_in_category as $index => $video) {
                if ($video['id'] === $video_id) {
                    $video_to_edit = $video;
                    $video_to_edit['original_category'] = $category_name;
                    $video_to_edit['index_in_category'] = $index;
                    break 2;
                }
            }
        }
    } else {
        $bitcoin_price_usd = get_bitcoin_price_usd();
        if ($bitcoin_price_usd) {
            $btc_price = $usd_price / $bitcoin_price_usd;
        } else {
            $btc_price = $usd_price / 10000;
            if ($message_type !== 'error') {
                $message .= ' Could not fetch live BTC price, using a fallback calculation. Check your internet connection or API availability.';
                $message_type = 'warning';
            }
        }

        // البحث عن الفيديو وإزالته من موقعه القديم
        $video_found_and_removed = false;
        foreach ($all_videos_data as $cat_key => $vids) {
            foreach ($vids as $idx_key => $vid) {
                if ($vid['id'] === $current_video_id) {
                    unset($all_videos_data[$cat_key][$idx_key]);
                    $all_videos_data[$cat_key] = array_values($all_videos_data[$cat_key]); // إعادة ترتيب الفهرس
                    $video_found_and_removed = true;
                    break 2;
                }
            }
        }

        if (!$video_found_and_removed) {
            $message = 'Error: Original video not found for update.';
            $message_type = 'error';
        } else {
            // إضافة الفيديو الجديد بتفاصيله المحدثة
            $updated_video_data = [
                'id' => $current_video_id, // الاحتفاظ بنفس ID
                'name' => $name,
                'description' => $description,
                'image_url' => $image_final_path, // استخدام المسار النهائي
                'usd_price' => round($usd_price, 2),
                'btc_price' => round($btc_price, 8)
            ];

            // التأكد من وجود الفئة الجديدة وإضافة الفيديو إليها
            if (!isset($all_videos_data[$category])) {
                $all_videos_data[$category] = [];
            }
            $all_videos_data[$category][] = $updated_video_data; // إضافة الفيديو إلى الفئة الجديدة

            if (write_videos_data_to_json_file($all_videos_data, $json_file_path)) {
                $_SESSION['message'] = 'Video updated successfully!';
                header('Location: admin_videos.php'); // إعادة التوجيه إلى صفحة إدارة الفيديوهات
                exit();
            } else {
                $message = 'Failed to update video. Check file permissions for videos.json.';
                $message_type = 'error';
                // إذا فشلت الكتابة، حاول إعادة تعيين $video_to_edit لعرض القيم الجديدة في النموذج
                $video_to_edit = $updated_video_data;
                $video_to_edit['original_category'] = $category;
                // الفهرس الأصلي قد لا يكون صحيحًا هنا بعد الفشل، لكن البيانات هي الأهم
            }
        }
    }
}

// إذا كان الطلب GET أو فشلت عملية POST، نحتاج إلى التأكد من أن video_to_edit تم تعيينه بشكل صحيح للنموذج
if (!$video_to_edit && !empty($video_id)) {
    foreach ($all_videos_data as $category_name => $videos_in_category) {
        foreach ($videos_in_category as $index => $video) {
            if ($video['id'] === $video_id) {
                $video_to_edit = $video;
                $video_to_edit['original_category'] = $category_name;
                $video_to_edit['index_in_category'] = $index;
                break 2;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Video - Forbidden Depths Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Creepster&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Styles for the edit page (can be merged into style.css) */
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
            background-color: #007bff;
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
            background-color: #0056b3;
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
            display: block; /* Always visible for edit page */
            margin-left: auto;
            margin-right: auto;
        }
    </style>
</head>
<body>
    <header>
        <h1>Edit Video</h1>
        <p>Modify existing content for the trap</p>
    </header>

    <nav>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="admin_videos.php">Manage Videos</a>
        <a href="#">Payment Logs (Coming Soon)</a>
        <a href="admin_logout.php">Logout</a>
    </nav>

    <div class="container">
        <h2>Edit Video Details</h2>
        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        <?php if ($video_to_edit): ?>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="video_id" value="<?php echo htmlspecialchars($video_to_edit['id']); ?>">
            <input type="hidden" name="current_image_url" value="<?php echo htmlspecialchars($video_to_edit['image_url']); ?>">

            <label for="category">Category:</label>
            <select id="category" name="category" required>
                <option value="violence" <?php echo ($video_to_edit['original_category'] === 'violence') ? 'selected' : ''; ?>>Killing & Kidnapping</option>
                <option value="sex" <?php echo ($video_to_edit['original_category'] === 'sex') ? 'selected' : ''; ?>>Explicit Sexual Content</option>
            </select>

            <label for="name">Video Name:</label>
            <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($video_to_edit['name']); ?>">

            <label for="description">Description:</label>
            <textarea id="description" name="description" required><?php echo htmlspecialchars($video_to_edit['description']); ?></textarea>

            <div class="image-upload-section">
                <label>Current Image:</label>
                <img id="image_preview" src="<?php echo htmlspecialchars($video_to_edit['image_url']); ?>" alt="Current Image" class="image-preview">

                <p style="margin-top: 20px;">Change Image:</p>
                <label for="image_file">Upload New Image:</label>
                <input type="file" id="image_file" name="image_file" accept="image/jpeg,image/png,image/gif">
                <small style="color: #888;">Leave empty to keep current image. Uploading will replace it.</small>

                <p>- OR -</p>
                <label for="image_url_manual">Enter Existing Image URL (relative to media/):</label>
                <input type="text" id="image_url_manual" name="image_url_manual" placeholder="e.g., images/new_thumb.gif">
                <small style="color: #888;">If uploading, leave this field empty. This will override uploaded image if both are provided.</small>
            </div>

            <label for="usd_price">Price in USD:</label>
            <input type="number" id="usd_price" name="usd_price" step="0.01" min="0.01" required value="<?php echo htmlspecialchars(number_format($video_to_edit['usd_price'], 2, '.', '')); ?>">

            <button type="submit">Update Video</button>
        </form>
        <?php else: ?>
            <p style="text-align: center; color: #f44336;">Error: Video data not loaded.</p>
        <?php endif; ?>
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
                    // imagePreview.style.display = 'block'; // Already block for edit page
                };
                reader.readAsDataURL(this.files[0]);
                imageUrlManual.value = ''; // Clear manual URL if file is chosen
            }
        });

        imageUrlManual.addEventListener('input', function() {
            if (this.value) {
                imageFile.value = ''; // Clear file input if manual URL is entered
                // You might want to update the preview if the manual URL is valid and points to a web image
                // For simplicity, we'll just clear the file input.
                imagePreview.src = this.value; // Try to load the manual URL in preview
            }
        });
    </script>
</body>
</html>