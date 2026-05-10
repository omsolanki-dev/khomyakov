# Production Deployment Guide - E-Commerce Website

## 🚀 Complete Guide to Going Live with HTTPS

---

## 📋 Pre-Deployment Checklist

Before deploying, ensure you have:

- [ ] Domain name purchased (e.g., yourstore.com)
- [ ] Hosting account with PHP & MySQL support
- [ ] Payment gateway credentials (Razorpay/PayPal)
- [ ] Email service configured
- [ ] Google OAuth credentials (if using)
- [ ] All features tested locally
- [ ] Database backup created

---

## 🌐 Step 1: Choose a Hosting Provider

### Recommended Hosting Options for E-Commerce

#### Option A: Shared Hosting (Budget-Friendly)
**Best for:** Small to medium stores, starting out

**Providers:**
- **Hostinger** - ₹99/month, Free SSL, Good performance
- **Bluehost** - ₹199/month, Free domain, Free SSL
- **SiteGround** - ₹299/month, Excellent support, Free SSL
- **A2 Hosting** - ₹249/month, Fast servers, Free SSL

**Requirements:**
- PHP 7.4+ (your site uses PHP 8+)
- MySQL 5.7+ or MariaDB
- At least 1GB RAM
- SSL certificate (usually free)
- SSH access (optional but helpful)

#### Option B: VPS Hosting (Better Performance)
**Best for:** Growing stores, more control

**Providers:**
- **DigitalOcean** - $6/month droplet
- **Linode** - $5/month
- **Vultr** - $5/month
- **AWS Lightsail** - $3.50/month

**Requirements:**
- Linux server (Ubuntu 22.04 recommended)
- You'll need to install LAMP stack yourself
- More technical knowledge required

#### Option C: Managed WordPress/PHP Hosting
**Best for:** Easy management, no technical hassle

**Providers:**
- **Cloudways** - ₹800/month, Managed VPS
- **Kinsta** - Premium, very fast
- **WP Engine** - WordPress focused

---

## 🔐 Step 2: Get HTTPS (SSL Certificate)

### Method 1: Free SSL with Let's Encrypt (Recommended)

**Most hosting providers offer this automatically!**

**If using cPanel:**
1. Login to cPanel
2. Go to "SSL/TLS Status"
3. Click "Run AutoSSL"
4. Wait 5 minutes
5. Done! ✅

**If using command line (VPS):**
```bash
# Install Certbot
sudo apt update
sudo apt install certbot python3-certbot-apache

# Get certificate
sudo certbot --apache -d yourstore.com -d www.yourstore.com

# Auto-renewal is set up automatically
```

### Method 2: Paid SSL Certificate

**Providers:**
- Namecheap - ₹500/year
- GoDaddy - ₹1,500/year
- Comodo - ₹800/year

**Why paid?** 
- Extended validation (green bar)
- Warranty
- Better for enterprise

**For e-commerce, free Let's Encrypt is perfectly fine!**

---

## 📁 Step 3: Upload Your Website Files

### Method A: Using cPanel File Manager

1. **Login to cPanel**
2. **Go to File Manager**
3. **Navigate to `public_html`** (or `www` folder)
4. **Delete default files** (index.html, etc.)
5. **Upload your files:**
   - Click "Upload"
   - Select all files from `c:\xampp\htdocs\clothing-brand-website\`
   - Wait for upload to complete
6. **Extract if zipped:**
   - Right-click ZIP file → Extract

### Method B: Using FTP (FileZilla)

1. **Download FileZilla** (free FTP client)
2. **Get FTP credentials** from hosting provider
3. **Connect:**
   - Host: ftp.yourstore.com
   - Username: your_username
   - Password: your_password
   - Port: 21
4. **Upload files:**
   - Local site: `c:\xampp\htdocs\clothing-brand-website\`
   - Remote site: `/public_html/`
   - Drag and drop all files

### Method C: Using Git (Advanced)

```bash
# On your server
cd /var/www/html
git clone https://github.com/yourusername/clothing-store.git .
```

---

## 🗄️ Step 4: Set Up Database

### Using cPanel

1. **Create Database:**
   - Go to "MySQL Databases"
   - Create database: `youruser_store`
   - Create user: `youruser_admin`
   - Set strong password
   - Add user to database with ALL PRIVILEGES

2. **Import Your Database:**
   - Go to "phpMyAdmin"
   - Select your database
   - Click "Import"
   - Choose your `.sql` backup file
   - Click "Go"

### Export Local Database First

```bash
# On your local machine (XAMPP)
cd C:\xampp\mysql\bin
mysqldump -u root -p clothing_store > backup.sql
```

---

## ⚙️ Step 5: Configure Environment Variables

### Update `.env` File

**On your server, edit `.env`:**

```env
# Database Configuration
DB_HOST=localhost
DB_USER=youruser_admin
DB_PASS=your_strong_password_here
DB_NAME=youruser_store

# Base URL (IMPORTANT!)
BASE_URL=https://yourstore.com/
BRAND_NAME=Your Store Name

# Email Configuration
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USER=yourstore@gmail.com
SMTP_PASS=your_app_password
SMTP_FROM=noreply@yourstore.com

# Payment Gateway (Razorpay)
RAZORPAY_KEY_ID=rzp_live_xxxxxxxxxxxxx
RAZORPAY_KEY_SECRET=your_secret_key_here

# Google OAuth (if using)
GOOGLE_CLIENT_ID=your_client_id.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=your_secret
GOOGLE_REDIRECT_URI=https://yourstore.com/google-callback.php

# Security
CSRF_ENABLED=true
SESSION_LIFETIME=3600
```

### Important Changes:

1. **BASE_URL:** Change from `http://localhost/` to `https://yourstore.com/`
2. **Database credentials:** Use production database details
3. **Email:** Use production email settings
4. **Payment:** Use LIVE keys (not test keys!)

---

## 🔒 Step 6: Secure Your Website

### 1. Set Correct File Permissions

```bash
# On your server (SSH)
cd /var/www/html

# Directories: 755
find . -type d -exec chmod 755 {} \;

# Files: 644
find . -type f -exec chmod 644 {} \;

# Uploads folder: 775 (writable)
chmod -R 775 uploads/

# Protect sensitive files
chmod 600 .env
chmod 600 config.php
```

### 2. Protect Sensitive Files

**Already done in `.htaccess`:**
```apache
<FilesMatch "^(config\.php|\.env)$">
    Order allow,deny
    Deny from all
</FilesMatch>
```

### 3. Update robots.txt

**Edit `robots.txt`:**
```
User-agent: *
Allow: /
Disallow: /admin/
Disallow: /includes/
Disallow: /database/
Disallow: /vendor/

Sitemap: https://yourstore.com/sitemap.php
```

**Change:** `https://yourdomain.com` → `https://yourstore.com`

### 4. Update sitemap.php

**Edit `sitemap.php` (line 13):**

Currently uses:
```php
$base_url = $protocol . '://' . $_SERVER['HTTP_HOST'];
```

This is fine! It auto-detects your domain.

---

## 💳 Step 7: Configure Payment Gateway

### Razorpay Setup (Recommended for India)

1. **Create Account:** https://razorpay.com/
2. **Get API Keys:**
   - Dashboard → Settings → API Keys
   - Generate LIVE keys (not test!)
3. **Update `.env`:**
   ```env
   RAZORPAY_KEY_ID=rzp_live_xxxxxxxxxxxxx
   RAZORPAY_KEY_SECRET=your_live_secret
   ```
4. **Enable Payment Methods:**
   - Cards, UPI, Netbanking, Wallets
5. **Set Webhook URL:**
   - `https://yourstore.com/payment-webhook.php`

### PayPal Setup (International)

1. **Create Business Account:** https://paypal.com/
2. **Get API Credentials:**
   - Dashboard → Account Settings → API Access
3. **Update code** to use PayPal SDK

---

## 📧 Step 8: Configure Email

### Option A: Gmail SMTP (Free, Easy)

1. **Enable 2-Factor Authentication** on Gmail
2. **Create App Password:**
   - Google Account → Security → App Passwords
   - Generate password for "Mail"
3. **Update `.env`:**
   ```env
   SMTP_HOST=smtp.gmail.com
   SMTP_PORT=587
   SMTP_USER=yourstore@gmail.com
   SMTP_PASS=your_16_char_app_password
   ```

**Limitations:** 500 emails/day

### Option B: SendGrid (Recommended for E-Commerce)

1. **Sign up:** https://sendgrid.com/ (Free: 100 emails/day)
2. **Get API Key**
3. **Update email config**

### Option C: Amazon SES (Cheapest for High Volume)

- $0.10 per 1,000 emails
- Very reliable

---

## 🔍 Step 9: SEO & Analytics Setup

### 1. Submit Sitemap to Google

1. **Go to:** https://search.google.com/search-console
2. **Add Property:** yourstore.com
3. **Verify ownership** (DNS or HTML file)
4. **Submit Sitemap:**
   - Sitemaps → Add new sitemap
   - Enter: `https://yourstore.com/sitemap.php`

### 2. Set Up Google Analytics

1. **Create Account:** https://analytics.google.com/
2. **Get Tracking ID:** G-XXXXXXXXXX
3. **Add to all pages** (before `</head>`):
   ```html
   <!-- Google Analytics -->
   <script async src="https://www.googletagmanager.com/gtag/js?id=G-XXXXXXXXXX"></script>
   <script>
     window.dataLayer = window.dataLayer || [];
     function gtag(){dataLayer.push(arguments);}
     gtag('js', new Date());
     gtag('config', 'G-XXXXXXXXXX');
   </script>
   ```

### 3. Set Up Facebook Pixel (Optional)

For Facebook ads tracking.

---

## ✅ Step 10: Testing Checklist

### Before Going Live:

- [ ] **Homepage loads** with HTTPS (green lock)
- [ ] **All images display** correctly
- [ ] **Shop page** shows products
- [ ] **Product details** page works
- [ ] **Add to cart** functionality works
- [ ] **Cart page** displays items
- [ ] **Checkout process** completes
- [ ] **Payment gateway** processes test payment
- [ ] **Order confirmation** email sent
- [ ] **Admin login** works
- [ ] **Admin dashboard** displays data
- [ ] **Analytics page** shows charts
- [ ] **CSV exports** download correctly
- [ ] **Google login** works (if enabled)
- [ ] **Contact form** sends emails
- [ ] **Newsletter signup** works
- [ ] **Mobile responsive** on all pages
- [ ] **Page speed** is acceptable (use PageSpeed Insights)
- [ ] **No console errors** (F12 → Console)
- [ ] **Sitemap accessible:** yourstore.com/sitemap.php
- [ ] **Robots.txt accessible:** yourstore.com/robots.txt

---

## 🚨 Common Issues & Fixes

### Issue 1: "500 Internal Server Error"

**Cause:** Usually `.htaccess` or PHP version mismatch

**Fix:**
```bash
# Check error logs
tail -f /var/log/apache2/error.log

# Or in cPanel: Error Log viewer
```

**Common fixes:**
- Check PHP version (needs 7.4+)
- Check file permissions
- Disable `.htaccess` temporarily

### Issue 2: Database Connection Failed

**Fix:**
- Verify database credentials in `.env`
- Check database exists
- Check user has privileges
- Try `127.0.0.1` instead of `localhost`

### Issue 3: Images Not Loading

**Fix:**
- Check `uploads/` folder permissions (775)
- Verify image paths are relative, not absolute
- Check `.htaccess` allows image access

### Issue 4: Email Not Sending

**Fix:**
- Test SMTP credentials
- Check firewall allows port 587
- Enable "Less secure apps" (Gmail)
- Use app password instead of regular password

### Issue 5: HTTPS Not Working

**Fix:**
- Force HTTPS in `.htaccess`:
  ```apache
  RewriteEngine On
  RewriteCond %{HTTPS} off
  RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
  ```

---

## 📊 Step 11: Post-Launch Monitoring

### Daily Checks (First Week)

- [ ] Check error logs
- [ ] Monitor orders
- [ ] Test checkout process
- [ ] Check email delivery
- [ ] Monitor website uptime

### Weekly Checks

- [ ] Review analytics
- [ ] Check page speed
- [ ] Monitor security logs
- [ ] Backup database
- [ ] Update software

### Tools to Use

**Uptime Monitoring:**
- UptimeRobot (free) - Alerts if site goes down
- Pingdom

**Performance:**
- Google PageSpeed Insights
- GTmetrix

**Security:**
- Sucuri SiteCheck
- Wordfence (if using WordPress)

---

## 💾 Step 12: Backup Strategy

### Automated Backups

**cPanel:**
- Enable daily backups in cPanel
- Download weekly to local storage

**Manual Backup Script:**
```bash
#!/bin/bash
# backup.sh - Run daily via cron

# Backup database
mysqldump -u username -p'password' database_name > backup_$(date +%Y%m%d).sql

# Backup files
tar -czf files_$(date +%Y%m%d).tar.gz /var/www/html

# Upload to cloud (optional)
# rclone copy backup_*.sql remote:backups/
```

**Schedule via cron:**
```bash
0 2 * * * /path/to/backup.sh
```

---

## 🎯 Quick Deployment Summary

### Fastest Path to Live:

1. **Buy hosting** (Hostinger/Bluehost) - 10 mins
2. **Point domain** to hosting - 5 mins (DNS takes 24-48 hrs)
3. **Upload files** via cPanel - 15 mins
4. **Create & import database** - 10 mins
5. **Update `.env` file** - 5 mins
6. **Enable SSL** (AutoSSL in cPanel) - 5 mins
7. **Test everything** - 30 mins
8. **Go live!** 🚀

**Total Time:** ~2 hours (excluding DNS propagation)

---

## 📞 Need Help?

### Hosting Support
- Most providers have 24/7 chat support
- Use it! They can help with SSL, database, etc.

### Developer Communities
- Stack Overflow
- Reddit r/webdev
- PHP Discord servers

### Professional Help
- Hire on Fiverr/Upwork for deployment help
- Cost: ₹500-2000 for deployment assistance

---

## ✅ Final Checklist

Before announcing your store is live:

- [ ] All pages work on HTTPS
- [ ] Test order from start to finish
- [ ] Verify payment processing
- [ ] Check email notifications
- [ ] Test on mobile devices
- [ ] Verify Google Analytics tracking
- [ ] Submit sitemap to Google
- [ ] Set up uptime monitoring
- [ ] Create backup schedule
- [ ] Prepare customer support system
- [ ] Test return/refund process
- [ ] Verify privacy policy & terms
- [ ] Check GDPR compliance (if EU customers)

---

## 🎉 Congratulations!

Your e-commerce store is now live with HTTPS! 🚀

**Next Steps:**
1. Start marketing (social media, ads)
2. Monitor first orders closely
3. Gather customer feedback
4. Iterate and improve

**Good luck with your store!** 🛍️
