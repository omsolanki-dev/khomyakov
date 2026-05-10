# 🚀 Production Deployment & API Setup Guide

This guide contains everything you need to configure for the **Khomyakov** eCommerce system to run perfectly in production.

---

## 1. 🔑 Payment Gateway (Razorpay)
Used for secure customer payments.

*   **Where to get**: [Razorpay Dashboard](https://dashboard.razorpay.com/) ➔ Settings ➔ API Keys.
*   **Where to place**: Open your `.env` file in the root directory.
    ```env
    RAZORPAY_KEY_ID=rzp_live_XXXXXXXXXXXXXX
    RAZORPAY_KEY_SECRET=XXXXXXXXXXXXXXXXXXXXXXXX
    ```
*   **Webhook (Optional)**: Set up a webhook in Razorpay pointing to `https://yourdomain.com/webhook/razorpay.php` (if implemented) for payment verification.

---

## 2. 🚚 Logistics (Shiprocket)
Used for automated shipping, AWB generation, and live tracking.

*   **Where to get**: [Shiprocket Panel](https://app.shiprocket.in/).
    *   **Login**: Your Shiprocket account email and password.
    *   **Pickup ID**: Go to Settings ➔ Pickup Addresses. Copy the ID of your primary location.
*   **Where to place**: These are stored in the `site_settings` database table. You can add them via the Admin Panel or run this SQL:
    ```sql
    INSERT INTO site_settings (setting_key, setting_value) VALUES 
    ('shiprocket_email', 'your@email.com'),
    ('shiprocket_password', 'your_password'),
    ('shiprocket_pickup_location_id', '123456'); -- Replace with your ID
    ```

### ⚓ Shiprocket Webhook (CRITICAL)
This allows your website to get real-time status updates (In Transit, Delivered).
1.  Go to Shiprocket ➔ Settings ➔ Webhooks.
2.  Add New Webhook:
    *   **Event**: Select all (or at least "Shipment Status Update").
    *   **URL**: `https://yourdomain.com/webhook/shiprocket.php`
    *   **Headers**: Add `X-Webhook-Secret` with the value `SR_PROD_SECURE_TOKEN_2026`.

---

## 3. 📧 Email Notifications (SMTP)
Used for sending Order Confirmations, OTPs, and Tracking updates.

*   **Where to get**: Your email provider (Gmail, Zoho, Outlook, etc.).
    *   *For Gmail*: Use an "App Password" (Settings ➔ Security ➔ 2FA ➔ App Passwords).
*   **Where to place**: In your `.env` file.
    ```env
    SMTP_HOST=smtp.gmail.com
    SMTP_PORT=587
    SMTP_USER=your@email.com
    SMTP_PASS="xxxx xxxx xxxx xxxx"
    SMTP_FROM_EMAIL=your@email.com
    SMTP_FROM_NAME="Khomyakov"
    ```

---

## 4. 🔄 Background Sync (Cron Jobs)
Used to fetch tracking updates automatically if a webhook is missed.

*   **Script URL**: `https://yourdomain.com/admin/api/sync-orders.php?token=CRON_SECURE_TOKEN_2026`
*   **Frequency**: Every 4 hours.
*   **How to set up**:
    *   **Linux/cPanel**: Add a Cron Job with this command:
        ```bash
        /usr/local/bin/php /home/path_to_your_site/admin/api/sync-orders.php
        ```
    *   **Windows Server**: Use Task Scheduler to run `php.exe -f C:\path\to\site\admin\api\sync-orders.php`.

---

## 5. 🌐 Core App Settings
Important values in your `.env` file that must be correct for the site to work.

*   **BASE_URL**: Must be your live URL (e.g., `https://khomyakov.com/`).
*   **DB_HOST/USER/PASS/NAME**: Your production database credentials.
*   **APP_ENV**: Set to `production`.
*   **APP_DEBUG**: Set to `false` for security.

---

## 📂 Summary of Key Files
| Feature | Configuration File |
| :--- | :--- |
| Database / SMTP / Razorpay | `.env` |
| Shiprocket API Credentials | `site_settings` (Table) |
| Webhook Listener | `webhook/shiprocket.php` |
| Background Sync | `admin/api/sync-orders.php` |
| Email Templates | `email-config.php` |

---
*Created by Antigravity AI - Production Setup Guide v1.0*
