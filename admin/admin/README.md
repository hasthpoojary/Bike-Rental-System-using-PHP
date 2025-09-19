# Bike Rental System

A comprehensive bike rental management system with user and admin interfaces.

## Features

### User Features
- Browse available bikes with images
- View bike details and pricing
- Book bike rentals
- View booking history
- Receive booking confirmations
- Responsive design for all devices

### Admin Features
- Dashboard with key metrics
- Bike management (add, edit, delete)
- User management
- Booking oversight
- Fare calculation management

## Technical Stack
- HTML5
- CSS3
- PHP
- MySQL
- JavaScript

## Setup Instructions

1. Place the project in your XAMPP htdocs directory
2. Import the database schema from `database/bike_rental.sql`
3. Configure database connection in `config/database.php`
4. Access the website through `http://localhost/bike-rental`
5. Admin login: admin@bikerental.com / password: admin123

## Directory Structure
```
bike-rental/
├── admin/              # Admin interface files
├── assets/            # CSS, JS, images
├── config/            # Configuration files
├── database/          # Database schema
├── includes/          # PHP includes
├── user/              # User interface files
└── index.php          # Main entry point
``` 