<?php
include 'config.php';
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php 
    $page_title = "Page Not Found";
    include 'includes/head.php'; 
    ?>
    <style>
        .error-section {
            height: 80vh;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            background-color: var(--rd-bg-white);
        }
        .error-content {
            padding: var(--rd-space-10);
        }
        .error-code {
            font-size: 120px;
            font-family: var(--rd-font);
            color: var(--rd-primary);
            line-height: 1;
            margin-bottom: var(--rd-space-4);
            opacity: 0.1;
        }
        .error-title {
            font-size: var(--rd-text-2xl);
            margin-bottom: var(--rd-space-6);
            letter-spacing: 2px;
            text-transform: uppercase;
        }
        .error-msg {
            margin-bottom: var(--rd-space-10);
            color: var(--rd-text-muted);
            max-width: 400px;
            margin-left: auto;
            margin-right: auto;
        }
        .btn-return {
            display: inline-block;
            padding: 15px 40px;
            border: 1px solid var(--rd-primary);
            color: var(--rd-primary);
            text-decoration: none;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: var(--rd-text-sm);
        }
        .btn-return:hover {
            background-color: var(--rd-primary);
            color: #fff;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="error-section">
        <div class="error-content">
            <div class="error-code">404</div>
            <h1 class="error-title">Page Not Found</h1>
            <p class="error-msg">The piece you are looking for might have been moved, removed, or never existed. Let's get you back to the collection.</p>
            <a href="shop.php" class="btn-return">Continue Browsing</a>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
