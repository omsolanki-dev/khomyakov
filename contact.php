<?php
ini_set('session.gc_maxlifetime', 3600);
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(3600, '/', '', $secure, true);
session_start();
include 'config.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $subject = trim($_POST['subject']);
    $message_text = trim($_POST['message']);

    if (empty($name) || empty($email) || empty($subject) || empty($message_text)) {
        $error = 'All fields are required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format';
    } else {
        $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $name, $email, $subject, $message_text);
        if ($stmt->execute()) {
            $message = 'Thank you for your message! We will get back to you soon.';
        } else {
            $error = 'There was an error sending your message. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact - <?php echo BRAND_NAME; ?></title>
    <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">

    <style>
        .contact-boras-section {
            padding: 60px 0 60px;
            background: #f8f7f5;
            flex: 1;
            display: flex;
            align-items: center;
        }
        .contact-boras-container {
            width: 100%;
            max-width: 1279px;
            margin: 0 auto;
            padding: 40px 80px;
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 120px;
        }
        .contact-boras-left h1 {
            font-size: 24px;
            font-weight: 400 !important;
            margin-bottom: 25px;
            color: #002e7a;
            font-family: 'Cormorant Garamond', serif;
            letter-spacing: 0.5px;
        }
        .contact-boras-subtext {
            font-size: 14px;
            color: #002e7a;
            line-height: 1.6;
            margin-bottom: 30px;
            max-width: 580px;
            font-family: 'Cormorant Garamond', serif;
            font-weight: 400 !important;
            letter-spacing: 0.2px;
        }
        .boras-form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 15px;
        }
        .boras-form-group {
            margin-bottom: 25px;
        }
        .boras-input {
            width: 100%;
            padding: 15px 20px;
            background: #f8f7f5;
            border: 1px solid #002e7a;
            border-radius: 4px;
            font-family: 'Cormorant Garamond', serif;
            font-size: 14px;
            font-weight: 400 !important;
            color: #002e7a;
            transition: all 0.3s ease;
        }
        .newsletter-form button {
            padding: 12px 24px;
            background: #F8F7F5;
            color: var(--color-navy);
            border: 1px solid var(--color-navy);
            border-radius: 0;
            cursor: pointer;
            font-family: var(--font-primary);
            font-size: 11px;
            font-weight: 400;
            letter-spacing: 1.5px;
            transition: all var(--transition-base);
            white-space: nowrap;
        }
        .boras-input:focus {
            outline: none;
            background: #F8F7F5;
            border-color: #002e7a;
            box-shadow: 0 2px 8px rgba(0,0,0,0.02);
        }
        .boras-input::placeholder {
            color: #002e7a;
            opacity: 0.5;
        }
        .boras-textarea {
            min-height: 130px;
            resize: vertical;
        }
        .boras-checkbox-group {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin-top: 16px;
            margin-bottom: 24px;
            cursor: pointer;
        }
        .boras-checkbox-group input {
            margin-top: 4px;
            cursor: pointer;
        }
        .boras-checkbox-group label {
            font-size: 12px;
            color: #002e7a;
            line-height: 1.5;
            cursor: pointer;
            font-weight: 400 !important;
            font-family: 'Cormorant Garamond', serif;
        }
        .boras-submit-btn {
            background: #F8F7F5;
            color: #002e7a;
            border: 1px solid #1a2040;
            padding: 16px 45px;
            font-size: 13px;
            font-weight: 400 !important;
            letter-spacing: 1px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: none;
            font-family: 'Cormorant Garamond', serif;
        }
        .boras-submit-btn:hover {
            background: #1a2040;
            color: #fff !important;
            transform: translateY(-1px);
        }
        .contact-boras-right h3 {
            font-size: 14px;
            text-transform: none;
            letter-spacing: 0.5px;
            margin-bottom: 12px;
            font-weight: 400 !important;
            color: #002e7a;
            font-family: 'Cormorant Garamond', serif;
        }
        .boras-info-item {
            margin-bottom: 45px;
        }
        .boras-info-link {
            font-size: 14px;
            color: #002e7a;
            text-decoration: none;
            transition: color 0.3s ease;
            font-weight: 400 !important;
            font-family: 'Cormorant Garamond', serif;
        }
        .boras-info-link:hover {
            color: #000;
        }
        .social-link-icon {
            font-size: 18px;
            color: #333;
            text-decoration: none;
        }
        
        @media (max-width: 1024px) {
            .contact-boras-container {
                padding: 0 40px;
                gap: 60px;
            }
        }
        @media (max-width: 768px) {
            .contact-boras-container {
                grid-template-columns: 1fr;
                padding: 0 20px;
                gap: 60px;
            }
            .boras-form-row {
                grid-template-columns: 1fr;
            }
            .contact-boras-section {
                padding-top: 100px;
            }
        }
    </style>
</head>
<body class="rd-page">
    <?php include 'includes/header.php'; ?>

    <section class="contact-boras-section">
        <div class="contact-boras-container">
            <!-- Left Side: Header and Form -->
            <div class="contact-boras-left">
                <h1>Contact Us</h1>
                <p class="contact-boras-subtext">
                    If you have any questions regarding your order, would like us to help you with your size, or just want to say hello, feel free to fill this form.
                </p>

                <?php if ($message): ?>
                    <div class="rd-alert rd-alert-success" style="border: none; border-radius: 0; margin-bottom: 30px;"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="rd-alert rd-alert-error" style="border: none; border-radius: 0; margin-bottom: 30px;"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="boras-form-row">
                        <div class="boras-form-group">
                            <input type="text" id="name" name="name" class="boras-input" placeholder="Name" required>
                        </div>
                        <div class="boras-form-group">
                            <input type="email" id="email" name="email" class="boras-input" placeholder="Email" required>
                        </div>
                    </div>

                    <!-- Using Hidden subject to maintain PHP logic without cluttering UI -->
                    <input type="hidden" name="subject" value="Contact Inquiry">

                    <div class="boras-form-group">
                        <textarea id="message" name="message" class="boras-input boras-textarea" placeholder="Message" required></textarea>
                    </div>

                    <div class="boras-checkbox-group">
                        <input type="checkbox" id="save-info" name="save_info">
                        <label for="save-info">Save my name, email, and website in this browser for the next time I comment.</label>
                    </div>

                    <div>
                        <button type="submit" class="boras-submit-btn">Submit Now</button>
                    </div>
                </form>
            </div>

            <!-- Right Side: Contact Info -->
            <div class="contact-boras-right">
                <div class="boras-info-item">
                    <h3>Email</h3>
                    <a href="mailto:info@khomyakov.com" class="boras-info-link">info@khomyakov.com</a>
                </div>

                <div class="boras-info-item">
                    <h3>Social Media</h3>
                    <a href="#" class="social-link-icon">
                        <i class="fab fa-instagram"></i>
                        <span style="font-size: 14px; margin-left: 5px; color: #002e7a;">@khomyakov</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>
    <?php include 'includes/cart-popup-script.php'; ?>
    <!-- Ensure Font Awesome is included for the instagram icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</body>
</html>

