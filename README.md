# AgriMarket Solutions

A digital marketplace for farmers and vendors to sell agricultural products and share farming knowledge.

## Project Overview

AgriMarket Solutions is an e-commerce platform that connects farmers and vendors with customers, providing a seamless experience for buying and selling agricultural products. The platform includes features for user management, product listings, order processing, and analytics.

## Requirements

- PHP 8.1 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- Composer for dependency management
- PDO PHP Extension
- JSON PHP Extension

## Installation

1. Clone the repository:
   ```bash
   git clone https://github.com/Lawrennzz/AgriMarket.git
   cd agrimarket
   ```

2. Install dependencies:
   ```bash
   composer install
   ```

3. Create the database:
   ```bash
   mysql -u root -p < database/schema.sql
   ```

4. Configure your web server:
   - Point the document root to the `public` directory
   - Ensure `.htaccess` is enabled for Apache
   - Configure URL rewriting

5. Copy the example configuration:
   ```bash
   cp src/Config/config.example.php src/Config/config.php
   ```

6. Update the configuration file with your database credentials and other settings.

## Project Structure

```
agrimarket/
├── src/
│   ├── Config/      # Configuration files
│   ├── Core/        # Core classes and interfaces
│   └── Models/      # Database models
├── public/
│   ├── css/         # Stylesheets
│   ├── js/          # JavaScript files
│   └── images/      # Image assets
├── views/
│   ├── auth/        # Authentication views
│   ├── admin/       # Admin panel views
│   ├── vendor/      # Vendor panel views
│   └── customer/    # Customer views
├── includes/        # Shared PHP includes
├── database/        # Database migrations and seeds
└── composer.json    # Composer configuration
```

## Features

1. User Authentication & Security
   - Role-based access control (Admin, Vendor, Customer, Staff)
   - Secure password hashing
   - Session management

2. Product Management
   - Product listings with details
   - Category management
   - Search and filters
   - Bulk upload via CSV

3. Order Processing
   - Shopping cart
   - Order tracking
   - Payment simulation

4. Vendor Management
   - Vendor profiles
   - Product management
   - Analytics dashboard

5. Admin Features
   - User management
   - System monitoring
   - Reports and analytics

## Security

- SQL injection prevention using prepared statements
- XSS protection
- CSRF protection
- Secure password hashing
- Input validation
- Error logging

## Contributing

1. Fork the repository
2. Create your feature branch
3. Commit your changes
4. Push to the branch
5. Create a Pull Request

## License

This project is licensed under the MIT License - see the LICENSE file for details.

## Disclaimer

AgriMarket Solutions is a fictitious business created for a university course. Any resemblance to real businesses is purely coincidental.
