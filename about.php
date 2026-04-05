<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - Black Track Market</title>
    <link href="https://fonts.googleapis.com/css2?family=Creepster&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <img src="logo.png" alt="Black Track Market Logo">
        <h1>About Black Track Market</h1>
        <p>Unveiling the shadows.</p>
    </header>

    <nav>
        <a href="index.php">Home</a>
        <a href="categories.php">Categories</a>
        <a href="cart.php">Cart (<?php echo isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0; ?>)</a>
        <a href="about.php">About Us</a>
        <a href="contact.php">Contact</a>
    </nav>

    <div class="container">
        <h2>Our Ethos</h2>
        <p>At Black Track Market, we operate beyond the veil of conventional commerce. We are the silent facilitators, connecting discerning individuals with items and knowledge deemed too sensitive for the common eye. Our curated collection spans the rarest artifacts, cutting-edge clandestine technology, and forbidden research, all sourced from the deepest corners of the global underworld.</p>

        <p>We believe that true power lies in access – access to information, access to resources, and access to what others dare not touch. Our commitment is to absolute discretion, uncompromising quality, and the seamless delivery of the extraordinary.</p>

        <h2>Our Promise</h2>
        <ul>
            <li>**Anonymity:** Your identity and transactions are shielded by layers of encryption and untraceable protocols.</li>
            <li>**Exclusivity:** Each item in our catalog is meticulously vetted for its authenticity and rarity.</li>
            <li>**Efficiency:** Our processes are streamlined for rapid, secure acquisition and delivery.</li>
        </ul>

        <h2>Connect with the Shadows</h2>
        <p>For inquiries, special requests, or to explore deeper collaborations, you may reach out through our secured channel:</p>
        <p style="text-align: center; font-size: 1.2em; font-weight: bold; color: #00FF00;">Email: <a href="mailto:vanir_@tutamail.com" style="color: #00FF00; text-decoration: underline;">vanir_@tutamail.com</a></p>
        <p>Be advised: Only serious inquiries from verified entities will receive a response.</p>
    </div>

    <footer>
        &copy; <?php echo date("Y"); ?> Black Track Market. All rights reserved.
    </footer>
</body>
</html>