<?php
include 'config.php';
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php 
    $page_title = "Server Error";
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
            max-width: 450px;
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
            <div class="error-code">500</div>
            <h1 class="error-title">Technical Difficulty</h1>
            <p class="error-msg">We are experiencing some server-side issues. Our team has been notified. Please try refreshing or check back in a few minutes.</p>
            <a href="index.php" class="btn-return">Return Home</a>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
