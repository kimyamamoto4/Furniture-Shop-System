# Furniture Shop System

A complete furniture ordering system built with PHP and MySQL, featuring customer orders, custom requests, payment processing, and admin management.

## Features

- **Customer Features**
  - Browse furniture catalog with search and filters
  - Shopping cart with session persistence
  - Custom furniture requests with image uploads
  - Order tracking and history
  - Multiple payment options (full payment or downpayment)
  - Payment proof upload

- **Admin Features**
  - Dashboard with sales analytics
  - Product inventory management
  - Order management and status updates
  - Payment verification system
  - Custom request approval workflow
  - User account management
  - Staff role support

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)

## Installation

1. Clone the repository
```bash
git clone https://github.com/kimyamamoto4/Furniture-Shop-System.git
cd Furniture-Shop-System
```

2. Create database and import schema
```bash
mysql -u root -p < scripts/create_database.sql
```

3. Configure database connection
   - Copy `config/database.php.example` to `config/database.php`
   - Update with your database credentials

4. Set proper permissions
```bash
chmod 755 assets/images/proofs
chmod 755 assets/images
```

5. Access the application
   - Navigate to `http://localhost/romero-furniture_ordering-system`
   - Default admin login will be created on first setup

## Project Structure

```
├── admin/              # Admin panel pages
├── users/              # Customer-facing pages
├── assets/             # CSS, JS, and images
├── config/             # Configuration files
├── scripts/            # Database migration scripts
└── index.php           # Landing page
```

## Technologies Used

- **Backend**: PHP 7.4+, PDO for database
- **Database**: MySQL
- **Frontend**: HTML5, CSS3, JavaScript (jQuery)
- **UI Framework**: Bootstrap 4
- **Icons**: Font Awesome

## License

This project is licensed under the MIT License.
