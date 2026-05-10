# Free Hosting Guide (Testing Purpose)

## 🚀 Why Use Free Hosting?
Free hosting is perfect for **testing** your website online, showing it to clients, or ensuring that things like **Google Auth** and **Payments** work in a real internet environment before you spend money on professional hosting.

---

## 🔝 Recommended Free Hosting: **InfinityFree**
InfinityFree is one of the most reliable free hosting services for PHP/MySQL projects. It offers a cPanel-like interface which makes it easy to transition to paid hosting later.

### **Features:**
- **Cost:** ₹0 (Forever Free)
- **PHP:** 7.4 / 8.1 / 8.2 support
- **Database:** MySQL/MariaDB
- **SSL:** Free Let's Encrypt certificates included
- **No Ads:** They don't put ads on your website

---

## 🛠️ Step-by-Step Setup Guide

### **Step 1: Sign Up**
1. Go to [InfinityFree.net](https://infinityfree.net/) and create an account.
2. Click **"Create Account"** to set up a new hosting slot.
3. Choose a **Free Subdomain** (e.g., `myclothingbrand.infinityfreeapp.com`).

### **Step 2: Database Setup**
1. In your InfinityFree Dashboard, go to **"Control Panel"**.
2. Find **"MySQL Databases"**.
3. Create a new database (e.g., `epiz_382910_store`).
4. Look for your **MySQL Hostname, Username, and Password** in the sidebar.
5. Use **phpMyAdmin** (linked in the control panel) to **Import** your local `backup.sql` file.

### **Step 3: Upload Files**
1. Use the **"Online File Manager"** or an FTP client like **FileZilla**.
2. Go to the `htdocs` folder (this is the public folder on InfinityFree).
3. Upload all your project files from `c:\xampp\htdocs\clothing-brand-website\` into the `htdocs` folder.

### **Step 4: Update `.env` / `config.php`**
You **MUST** update your configuration to match the new online environment:

```env
# ONLINE DATABASE (Example)
DB_HOST=sql304.infinityfree.com
DB_USER=epiz_382910
DB_PASS=your_panel_password
DB_NAME=epiz_382910_store

# BASE URL
BASE_URL=https://myclothingbrand.infinityfreeapp.com/
```

### **Step 5: Get FREE SSL (HTTPS)**
1. In the InfinityFree Dashboard, go to **"Free SSL Certificates"**.
2. Click **"New SSL Certificate"**.
3. Follow the steps to verify your domain (usually by adding a CNAME record in the control panel).
4. Once verified, click **"Install SSL Certificate"**.

---

## ⚠️ Important Limitations of Free Hosting
Free hosting has limits that "Paid" hosting doesn't:
1. **Daily Limits:** If you get too much traffic in one day, the site might suspend for 24 hours.
2. **Email:** Free hosts often block outgoing mail to prevent spam. You should use **Gmail SMTP** or **SendGrid** as explained in the [Production Deployment Guide](file:///c:/xampp/htdocs/clothing-brand-website/DEPLOYMENT_GUIDE.md).
3. **Speed:** It will be slightly slower than a paid server.

---

## 🔍 Alternatives
- **000webhost:** Good, but often puts "Power by 000webhost" branding.
- **AwardSpace:** Good for simple sites, but stricter limits.
- **Railway/Render:** Better for modern Node.js/Python apps, but can be complex for PHP/MySQL on a free tier.

---

## ✅ Next Steps
1. **Prepare your SQL export:** Go to your local phpMyAdmin and export your database.
2. **Compress your files:** Zip your project files (except `node_modules` and `vendor`) for faster uploading.
3. **Follow the guide above!**

**Happy Testing!** 🛍️
