<?php
session_start();

// التحقق مما إذا كان المستخدم قد سجل الدخول
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: admin_login.php'); // إذا لم يكن مسجلاً، أعد توجيهه لصفحة تسجيل الدخول
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Forbidden Depths</title>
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
        .dashboard-container {
            flex: 1;
            max-width: 1000px;
            margin: 40px auto;
            padding: 20px;
            background-color: #1a1a1a;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.7);
        }
        .dashboard-container h2 {
            color: #FF6666;
            margin-bottom: 20px;
            font-family: 'Creepster', cursive;
            font-size: 2em;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }
        .stat-item {
            background-color: #2a2a2a;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 5px 10px rgba(0, 0, 0, 0.4);
            border: 1px solid #333;
        }
        .stat-item h3 {
            color: #b0b0b0;
            font-size: 1.2em;
            margin-bottom: 10px;
        }
        .stat-item p {
            color: #00FF00;
            font-size: 2em;
            font-weight: bold;
        }
        .logout-btn {
            display: block;
            width: 150px;
            padding: 10px 0;
            margin: 30px auto 0;
            background-color: #CC0000;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1.1em;
            font-weight: bold;
            transition: background-color 0.3s ease;
            text-align: center;
            text-decoration: none;
        }
        .logout-btn:hover {
            background-color: #FF3333;
        }
    </style>
</head>
<body>
    <header>
        <h1>Admin Dashboard</h1>
        <p>Control Panel for the Forbidden Depths</p>
    </header>

    <nav>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="admin_videos.php">Manage Videos</a> <a href="#">Payment Logs (Coming Soon)</a>
        <a href="admin_logout.php">Logout</a>
    </nav>

    <div class="dashboard-container">
        <h2>Overview</h2>
        <div class="stats-grid">
            <div class="stat-item">
                <h3>Total Page Views</h3>
                <p>666</p> </div>
            <div class="stat-item">
                <h3>Watch Button Clicks</h3>
                <p>333</p> </div>
            <div class="stat-item">
                <h3>Confirmed Payments (BTC)</h3>
                <p>0.0000</p> </div>
            <div class="stat-item">
                <h3>Unique Visitors</h3>
                <p>133</p> </div>
        </div>
        </div>

    <footer>
        &copy; <?php echo date("Y"); ?> Forbidden Depths Admin. All rights reserved.
    </footer>
</body>
</html>