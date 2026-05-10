<?php
ini_set('session.gc_maxlifetime', 3600);
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(3600, '/', '', $secure, true);
session_start();
include 'config.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - <?php echo BRAND_NAME; ?></title>
    <link rel="stylesheet" href="styles.css"></head>
<body>
    <?php include 'includes/header.php'; ?>

    <!-- About Content -->
    <section class="about-hero-section">
        <div class="about-minimal-text">
            khomyakov is my name and the name of this project, which is about getting dressed and the space and ideas that are created around the act of getting dressed.
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>
    <?php include 'includes/cart-popup-script.php'; ?>
</body>
</html>

