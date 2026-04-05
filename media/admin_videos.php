<?php
session_start();

// التحقق مما إذا كان المستخدم قد سجل الدخول
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: admin_login.php');
    exit;
}

// مسار ملف بيانات الفيديوهات JSON
$json_file_path = __DIR__ . '/videos.json';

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

$all_videos_data = get_videos_data_from_json_file($json_file_path);
$videos_list = [];
foreach ($all_videos_data as $category => $videos_in_category) {
    foreach ($videos_in_category as $video) {
        $video['category'] = $category; // إضافة الفئة لتسهيل العرض
        $videos_list[] = $video;
    }
}

// معالجة طلب الحذف
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $video_id_to_delete = $_GET['id'];
    $modified = false;
    foreach ($all_videos_data as $category => $videos_in_category) {
        foreach ($videos_in_category as $index => $video) {
            if ($video['id'] === $video_id_to_delete) {
                unset($all_videos_data[$category][$index]);
                $all_videos_data[$category] = array_values($all_videos_data[$category]); // إعادة ترتيب الفهرس
                $modified = true;
                break 2; // الخروج من الحلقتين
            }
        }
    }

    if ($modified) {
        if (write_videos_data_to_json_file($all_videos_data, $json_file_path)) {
            $_SESSION['message'] = 'Video deleted successfully!';
        } else {
            $_SESSION['message'] = 'Failed to delete video. Check file permissions for videos.json.';
        }
    } else {
        $_SESSION['message'] = 'Failed to delete video or video not found.';
    }
    header('Location: admin_videos.php'); // إعادة التوجيه لتحديث القائمة
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Videos - Forbidden Depths Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Creepster&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            background-color: #0d0d0d;
            color: #e0e0e0;
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        header {
            background-color: #111;
            color: #FF3333;
            padding: 20px 0;
            text-align: center;
            border-bottom: 2px solid #CC0000;
        }
        header h1 {
            font-family: 'Creepster', cursive;
            font-size: 3em;
            margin: 0;
        }
        nav {
            background-color: #222;
            padding: 15px 0;
            text-align: center;
            border-bottom: 1px solid #333;
        }
        nav a {
            color: #FF6666;
            text-decoration: none;
            margin: 0 15px;
            font-size: 1.1em;
            transition: color 0.3s ease;
        }
        nav a:hover {
            color: #FF3333;
        }
        .container {
            flex: 1;
            max-width: 1100px;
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
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .add-video-btn {
            background-color: #008000;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            transition: background-color 0.3s ease;
        }
        .add-video-btn:hover {
            background-color: #00B300;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            color: #e0e0e0;
        }
        table th, table td {
            padding: 12px;
            border: 1px solid #333;
            text-align: left;
        }
        table th {
            background-color: #2a2a2a;
            color: #FF6666;
            font-size: 1.1em;
        }
        table td {
            background-color: #1f1f1f;
        }
        table td img {
            max-width: 80px;
            height: auto;
            border-radius: 5px;
        }
        .actions a {
            margin-right: 10px;
            text-decoration: none;
            padding: 5px 10px;
            border-radius: 3px;
            font-weight: bold;
        }
        .actions .edit-btn {
            background-color: #007bff;
            color: white;
        }
        .actions .edit-btn:hover {
            background-color: #0056b3;
        }
        .actions .delete-btn {
            background-color: #dc3545;
            color: white;
        }
        .actions .delete-btn:hover {
            background-color: #c82333;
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
    </style>
</head>
<body>
    <header>
        <h1>Manage Videos</h1>
        <p>Add, Edit, and Delete Forbidden Depths Content</p>
    </header>

    <nav>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="admin_videos.php">Manage Videos</a>
        <a href="#">Payment Logs (Coming Soon)</a>
        <a href="admin_logout.php">Logout</a>
    </nav>

    <div class="container">
        <?php if (isset($_SESSION['message'])): ?>
            <div class="message">
                <?php echo htmlspecialchars($_SESSION['message']); ?>
                <?php unset($_SESSION['message']); ?>
            </div>
        <?php endif; ?>
        <h2>
            Video List
            <a href="admin_add_video.php" class="add-video-btn">Add New Video</a>
        </h2>
        <?php if (!empty($videos_list)): ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Category</th>
                    <th>Name</th>
                    <th>Description</th>
                    <th>Image</th>
                    <th>USD Price</th>
                    <th>BTC Price</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($videos_list as $video): ?>
                <tr>
                    <td><?php echo htmlspecialchars($video['id']); ?></td>
                    <td><?php echo htmlspecialchars($video['category']); ?></td>
                    <td><?php echo htmlspecialchars($video['name']); ?></td>
                    <td><?php htmlspecialchars($video['description']); ?></td>
                    <td><img src="<?php echo htmlspecialchars($video['image_url']); ?>" alt="Thumbnail"></td>
                    <td>$<?php echo htmlspecialchars(number_format($video['usd_price'], 2)); ?></td>
                    <td><?php echo htmlspecialchars(number_format($video['btc_price'], 8)); ?></td>
                    <td class="actions">
                        <a href="admin_edit_video.php?id=<?php echo htmlspecialchars($video['id']); ?>" class="edit-btn">Edit</a>
                        <a href="admin_videos.php?action=delete&id=<?php echo htmlspecialchars($video['id']); ?>" class="delete-btn" onclick="return confirm('Are you sure you want to delete this video? This cannot be undone!');">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
            <p style="text-align: center; color: #b0b0b0;">No videos added yet. Click 'Add New Video' to start.</p>
        <?php endif; ?>
    </div>

    <footer>
        &copy; <?php echo date("Y"); ?> Forbidden Depths Admin. All rights reserved.
    </footer>
</body>
</html>