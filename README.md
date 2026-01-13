# Açaí Delivery System

This is a complete açaí delivery system developed with PHP, MySQL, and Bootstrap.

## Features

### Front-end (Customer)
- **Complete Menu:** Dynamic categories and products.
- **Customization:** Choice of sizes, flavors, and add-ons.
- **Shopping Cart:** Item management and total calculation.
- **WhatsApp Integration:** Automatic sending of order details to the business.
- **Loyalty Program:** Automatic point accumulation by phone number.

### Back-end (Administrative)
- **Dashboard:** Overview of orders, products, and customers.
- **Menu Management:** Full CRUD for products, categories, flavors, sizes, and add-ons.
- **Order Management:** Detailed view and status updates.
- **Customer Management:** Loyalty points tracking.
- **Security:** Admin authentication and protection against SQL Injection via PDO.

## Requirements
- Web Server (Apache/Nginx)
- PHP 7.4 or higher
- MySQL 5.7 or higher

## Installation

1. Clone or download the files to your server.
2. Use the database `u591057133_delivery`.
3. Import the SQL file located at `sql/database.sql` (already configured for your database).
4. Credentials are already set in the `includes/db.php` file.
5. In the `index.php` file, change the WhatsApp number in the `finishOrder()` function (search for `phone=5511999999999`).

## Admin Access
- **URL:** `your-domain.com/admin/login.php`
- **Username:** `admin`
- **Password:** `password` (Recommended to change after the first access).

## Folder Structure
- `/admin`: Administrative panel.
- `/assets`: CSS, JS, and image files.
- `/includes`: Database configuration and global functions.
- `/sql`: Database creation script.
- `index.php`: Main customer page.
- `process_order.php`: Order processing via AJAX.

Developer by Rodrigo Marchi Gonella