# Step 1 - Summary of the Project from the PDFs

The project is a **Smart Goods Delivery Tracking System**. Its goal is to help customers and administrators monitor goods during delivery in a transparent and safe way.

After reading both PDFs, the combined requirement set looks like this:

- A user should be able to register, log in, place an order, and track it.
- The system should show delivery stages like `Order Confirmed`, `Dispatched`, `Out for Delivery`, and `Delivered`.
- The system should keep a delivery history and notifications.
- The admin should manage orders and push tracking updates.
- The presentation PDF adds smarter features:
  - Freshness scoring before the order is confirmed
  - Smart substitution approval when an item is unavailable
  - Customer availability confirmation before delivery
  - Automatic delay reason generation
  - Package handling indicators like `Fragile`, `Heavy`, and `Liquid`
  - Simulated live tracking updates every 2-3 minutes

Important assumption used while building:

- Your synopsis clearly says this project is a **simulated environment** and does **not** connect to real GPS hardware or third-party logistics APIs.
- So the code uses stored coordinates and tracking points to simulate live delivery movement.

# Step 2 - System Architecture and Modules

The project follows a **three-tier architecture**:

1. **Presentation Layer**
   - Built with HTML, CSS, and JavaScript
   - Shows the dashboards, forms, tracking map, notifications, and order screens

2. **Application Layer**
   - Built with PHP
   - Handles business rules like login, order creation, freshness score generation, substitution requests, delay generation, and tracking updates

3. **Database Layer**
   - Built with MySQL
   - Stores users, orders, tracking points, delivery history, substitutions, and notifications

Main modules:

- **Customer Module**
  - Register and login
  - Place orders
  - View freshness score
  - Track goods
  - Approve or reject substitutions
  - Confirm availability
  - Read notifications

- **Admin Module**
  - View all orders
  - Assign drivers
  - Update status and location
  - Add delay causes
  - Set handling indicators
  - Send substitution requests

- **Driver Module**
  - View assigned orders
  - Update status and simulated GPS points
  - Add delay causes
  - Add handling indicators

- **Tracking and Notification Module**
  - Stores route points
  - Shows a tracking timeline
  - Updates the route panel with JavaScript polling
  - Sends alerts to customer, admin, and driver

# Step 3 - Folder Structure

```text
2026-04-21-files-mentioned-by-the-user-synopsis/
|-- app/
|   |-- Config/
|   |   `-- config.php
|   |-- Controllers/
|   |   |-- AdminController.php
|   |   |-- AuthController.php
|   |   |-- DashboardController.php
|   |   |-- DriverController.php
|   |   `-- OrderController.php
|   |-- Core/
|   |   |-- Auth.php
|   |   |-- Database.php
|   |   |-- Flash.php
|   |   `-- Validator.php
|   |-- Models/
|   |   |-- Notification.php
|   |   |-- Order.php
|   |   `-- User.php
|   |-- Services/
|   |   |-- DelayReasonService.php
|   |   |-- FreshnessService.php
|   |   |-- OrderService.php
|   |   `-- TrackingService.php
|   |-- Views/
|   |   |-- admin/index.php
|   |   |-- auth/login.php
|   |   |-- auth/register.php
|   |   |-- dashboard/index.php
|   |   |-- driver/index.php
|   |   |-- layouts/header.php
|   |   |-- layouts/footer.php
|   |   |-- orders/create.php
|   |   |-- orders/show.php
|   |   |-- partials/flash.php
|   |   `-- home.php
|   |-- bootstrap.php
|   `-- helpers.php
|-- database/
|   |-- demo_queries.sql
|   `-- schema.sql
|-- docs/
|   `-- project-guide.md
|-- public/
|   |-- api/tracking.php
|   |-- assets/css/style.css
|   |-- assets/js/app.js
|   `-- index.php
`-- README.md
```

# Step 4 - Database Schema

The project uses these main tables:

- `users`
  - Stores customer, admin, and driver accounts

- `orders`
  - Stores the main order information
  - Also stores freshness score, current status, current location, delay reason, and handling badges

- `tracking_updates`
  - Stores route points and status changes over time
  - This is used for the simulated live tracking feed

- `delivery_history`
  - Stores important events like order creation, status updates, availability confirmation, and substitution decisions

- `substitution_requests`
  - Stores original item, suggested replacement, reason, and customer decision

- `notifications`
  - Stores alerts for user dashboards

You can import the full schema from:

- [schema.sql](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/database/schema.sql)

# Step 5 - Backend Implementation

The backend is written in plain PHP without a framework so it stays easy to understand.

How the backend works:

- [public/index.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/public/index.php)
  - This is the entry point of the app.
  - It reads the `page` query parameter and sends the request to the correct controller.

- [app/bootstrap.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/bootstrap.php)
  - Starts the session
  - Loads config and helper functions
  - Registers class autoloading

- [app/Config/config.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Config/config.php)
  - Stores database credentials and lists of statuses, delay causes, categories, and handling badges

- [app/Core/Database.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Core/Database.php)
  - Creates the PDO connection to MySQL

- [app/Core/Auth.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Core/Auth.php)
  - Handles login, logout, current user, and role protection

- [app/Core/Flash.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Core/Flash.php)
  - Stores one-time success or error messages in the session

- [app/Core/Validator.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Core/Validator.php)
  - Contains small validation helper methods

- [app/Models/User.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Models/User.php)
  - Reads and writes user records

- [app/Models/Order.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Models/Order.php)
  - Reads and writes order records
  - Adds tracking history
  - Adds delivery history
  - Handles substitution request storage

- [app/Models/Notification.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Models/Notification.php)
  - Stores dashboard notifications

- [app/Services/FreshnessService.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Services/FreshnessService.php)
  - Calculates a freshness score based on category, quantity, and item signature

- [app/Services/DelayReasonService.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Services/DelayReasonService.php)
  - Converts a delay cause like `traffic` into a readable customer message

- [app/Services/TrackingService.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Services/TrackingService.php)
  - Generates simulated route points for each delivery stage
  - Calculates an estimated delivery time

- [app/Services/OrderService.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Services/OrderService.php)
  - This is the main business logic layer
  - Creates orders
  - Updates orders from admin and driver dashboards
  - Creates substitution requests
  - Saves customer responses
  - Confirms customer availability

- [app/Controllers/AuthController.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Controllers/AuthController.php)
  - Handles login, registration, and logout

- [app/Controllers/DashboardController.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Controllers/DashboardController.php)
  - Handles the home page and customer dashboard

- [app/Controllers/OrderController.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Controllers/OrderController.php)
  - Handles order creation, order details, availability confirmation, and substitution response

- [app/Controllers/AdminController.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Controllers/AdminController.php)
  - Handles admin dashboard actions

- [app/Controllers/DriverController.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Controllers/DriverController.php)
  - Handles driver dashboard actions

- [public/api/tracking.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/public/api/tracking.php)
  - Returns JSON tracking data for the route visual

# Step 6 - Frontend Implementation

The frontend is kept simple and readable so a beginner can understand it.

- [app/Views/layouts/header.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Views/layouts/header.php)
  - Common top navigation

- [app/Views/layouts/footer.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Views/layouts/footer.php)
  - Loads the JavaScript file at the bottom

- [app/Views/partials/flash.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Views/partials/flash.php)
  - Shows success and error messages

- [app/Views/home.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Views/home.php)
  - Landing page

- [app/Views/auth/login.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Views/auth/login.php)
  - Login form

- [app/Views/auth/register.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Views/auth/register.php)
  - Registration form

- [app/Views/dashboard/index.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Views/dashboard/index.php)
  - Customer dashboard with order list and notifications

- [app/Views/orders/create.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Views/orders/create.php)
  - Order placement form

- [app/Views/orders/show.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Views/orders/show.php)
  - Order details page
  - Shows route panel, tracking timeline, freshness score, badges, substitution actions, and delivery history

- [app/Views/admin/index.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Views/admin/index.php)
  - Admin control panel with update and substitution forms

- [app/Views/driver/index.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Views/driver/index.php)
  - Driver update screen

- [public/assets/css/style.css](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/public/assets/css/style.css)
  - All custom styling
  - Controls layout, cards, forms, badges, route visuals, and responsive behavior

- [public/assets/js/app.js](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/public/assets/js/app.js)
  - Polls the tracking API every 15 seconds
  - Draws the route using SVG
  - Updates the location, ETA, and delay message

# Step 7 - Instructions to Run the Project Locally

## Option A - XAMPP or WAMP

1. Install XAMPP or WAMP.
2. Copy this project folder into your web server folder.
   - For XAMPP this is usually `htdocs`
3. Create a MySQL database called `smart_goods_tracking`.
4. Import [schema.sql](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/database/schema.sql).
5. Open [app/Config/config.php](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/app/Config/config.php) and update:
   - `host`
   - `port`
   - `name`
   - `username`
   - `password`
6. Make sure Apache and MySQL are running.
7. Open the `public` folder path in the browser.

Example URL:

- `http://localhost/your-project-folder/public/index.php`

## Option B - PHP Built-in Server

If PHP is installed on your machine:

1. Open terminal inside the project root.
2. Run:

```bash
php -S localhost:8000 -t public
```

3. Open:

- `http://localhost:8000`

## First-Time Demo Setup

- The first registered account automatically becomes the `admin`.
- Register a second account if you want to simulate a normal customer.
- Register a third account if you want to use the driver dashboard, then run the query in [demo_queries.sql](C:/Users/Kshitij/Documents/Codex/2026-04-21-files-mentioned-by-the-user-synopsis/database/demo_queries.sql) to change that user into a `driver`.

## What I Could Not Fully Verify Here

In this environment, `php` and `mysql` were not installed, so I could not run the application locally from this machine. I still structured the code to be ready for a normal XAMPP/WAMP or PHP + MySQL setup on your system.
