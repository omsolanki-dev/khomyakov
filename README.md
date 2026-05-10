# khomyakov - Clothing Brand E-Commerce Website

A fully functional e-commerce website for a clothing brand built with HTML, CSS, JavaScript, PHP, and MySQL.

## Features

### Customer Features
- **User Authentication**: Register and login functionality
- **Product Browsing**: View all products with filtering by category and sorting options
- **Product Details**: Detailed product pages with images, descriptions, and stock information
- **Shopping Cart**: Add/remove items and manage quantities
- **Checkout**: Complete order placement with shipping address and payment method selection
- **Order Management**: View order history and order details
- **User Account**: Profile information and order tracking

### Admin Features
- **Dashboard**: Overview of key statistics (users, products, orders, revenue)
- **Product Management**: Add, edit, and delete products
- **Order Management**: View and update order status
- **User Management**: View and manage customer accounts
- **Category Management**: Manage product categories
- **Order Details**: View detailed information about each order

## Project Structure

```
clothing-brand-website/
├── index.php                 # Home page
├── shop.php                  # Product listing page
├── product.php               # Product detail page
├── cart.php                  # Shopping cart
├── checkout.php              # Checkout page
├── order-confirmation.php    # Order confirmation
├── account.php               # Customer account page
├── order-details.php         # Order details page
├── login.php                 # Login page
├── register.php              # Registration page
├── logout.php                # Logout handler
├── about.php                 # About page
├── contact.php               # Contact page
├── config.php                # Database configuration
├── styles.css                # Global styles
├── database.sql              # Database schema and sample data
├── admin/
│   ├── dashboard.php         # Admin dashboard
│   ├── products.php          # Product management
│   ├── orders.php            # Order management
│   ├── order-details.php     # Order details
│   ├── users.php             # User management
│   └── categories.php        # Category management
└── README.md                 # This file
```

## Installation & Setup

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server (XAMPP recommended)

### Step 1: Database Setup

1. Open phpMyAdmin (usually at `http://localhost/phpmyadmin`)
2. Create a new database named `clothing_store`
3. Import the `database.sql` file:
   - Click on the `clothing_store` database
   - Go to "Import" tab
   - Select `database.sql` file and click "Import"

### Step 2: Configure Database Connection

1. Update `config.php` with your database credentials:
   ```php
   $servername = "localhost";
   $username = "root";
   $password = "";
   $dbname = "clothing_store";
   ```

### Step 3: Place Files in Web Root

1. Copy the entire `clothing-brand-website` folder to your web server's root directory:
   - For XAMPP: `C:\xampp\htdocs\clothing-brand-website`
   - For other servers: adjust accordingly

### Step 4: Access the Website

- **Customer Site**: `http://localhost/clothing-brand-website/`
- **Admin Panel**: `http://localhost/clothing-brand-website/admin/dashboard.php`

## Default Login Credentials

### Admin Account
- **Email**: admin@khomyakov.com
- **Password**: admin123

### Test Customer Account
You can create a new customer account by clicking "Register" on the login page.

## Database Schema

### Users Table
- Stores user information and authentication details
- `is_admin` field determines if user has admin access

### Products Table
- Contains all product information
- Includes price, stock, category, and image URL
- Tracks product views

### Cart Table
- Stores items added to shopping cart
- Links users to products with quantities

### Orders Table
- Records all customer orders
- Stores shipping address and payment method
- Tracks order status (pending, shipped, completed, cancelled)

### Order Items Table
- Stores individual items in each order
- Maintains price snapshot at time of purchase

## Features Breakdown

### Authentication
- Secure password hashing using bcrypt
- Session-based authentication
- Admin role verification

### Product Management
- Full CRUD operations for products
- Category filtering and sorting
- Stock management
- Product view tracking

### Shopping Cart
- Add/remove items
- Update quantities
- Persistent cart per user
- Real-time total calculation

### Order Processing
- Complete checkout flow
- Order confirmation page
- Order history tracking
- Admin order status updates

### Admin Dashboard
- Real-time statistics
- Recent orders display
- Quick access to all management features

## Security Features

- Password hashing with bcrypt
- Prepared statements to prevent SQL injection
- Session validation for admin access
- Input validation and sanitization
- CSRF protection ready (can be enhanced)

## Customization

### Change Brand Name
Search for "khomyakov" and replace with your brand name in all files.

### Update Contact Information
Edit the contact details in:
- `contact.php`
- `footer` section in `styles.css`

### Modify Product Images
Update the image URLs in the database or use your own image hosting service.

### Adjust Pricing
Edit product prices in the admin panel or directly in the database.

## Future Enhancements

- Email notifications for orders
- Payment gateway integration (Stripe, PayPal)
- Product reviews and ratings
- Wishlist functionality
- Inventory management alerts
- Customer support chat
- Advanced analytics
- Mobile app
- Social media integration

## Troubleshooting

### Database Connection Error
- Check if MySQL is running
- Verify database credentials in `config.php`
- Ensure database `clothing_store` exists

### Login Issues
- Clear browser cookies and cache
- Verify user email exists in database
- Check password is correct

### Admin Access Denied
- Verify user has `is_admin = 1` in database
- Clear session and login again

### Product Images Not Loading
- Check image URLs are valid
- Ensure image hosting service is accessible

## Support

For issues or questions, contact: info@khomyakov.com

## License

This project is provided as-is for educational and commercial use.

---

**Version**: 1.0  
**Last Updated**: December 2025
