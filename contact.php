<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Black Track Market</title>
    <link href="https://fonts.googleapis.com/css2?family=Creepster&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <img src="logo.png" alt="Black Track Market Logo">
        <h1>Contact the Shadows</h1>
        <p>Discretion is paramount.</p>
    </header>

    <nav>
        <a href="index.php">Home</a>
        <a href="categories.php">Categories</a>
        <a href="cart.php">Cart (<?php echo isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0; ?>)</a>
        <a href="about.php">About Us</a>
        <a href="contact.php">Contact</a>
    </nav>

    <div class="container">
        <h2>Reach Out, Carefully</h2>
        <p>For sensitive inquiries, secure communications, or any matter requiring the utmost discretion, you may initiate contact through the following channels. Be prepared for a verification process to ensure the integrity of our network.</p>

        <p style="text-align: center; font-size: 1.2em; font-weight: bold; color: #00FF00; margin-top: 30px;">
            Primary Secured Channel: <a href="mailto:vanir_@tutamail.com" style="color: #00FF00; text-decoration: underline;">vanir_@tutamail.com</a>
        </p>

        <p style="text-align: center; font-size: 0.9em; color: #AAAAAA; margin-top: 20px;">
            Please note: We prioritize encrypted and anonymous communication. Expect a response only after thorough vetting of your message. Unauthorized or trivial attempts at contact will be disregarded.
        </p>

        </div>

    <footer>
        &copy; <?php echo date("Y"); ?> Black Track Market. All rights reserved.
    </footer>
</body>
</html>