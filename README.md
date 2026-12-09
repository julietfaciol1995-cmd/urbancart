# PHP E-commerce Store

This project is a PHP + MySQL e-commerce storefront and admin dashboard built for local XAMPP/WAMP setups.

## Features

- Product search, category browsing, featured products, and product details
- Customer registration, login, profile, wishlist, cart, cash-on-delivery checkout, order history, and verified reviews
- Admin dashboard, product/category CRUD, image uploads, customer blocking, and order status management
- Original product and category illustrations included, with support for uploading your own product photos
- Customer-only cart, wishlist, checkout, orders, and reviews; administrators manage the store and cannot place purchases
- MySQL persistence with PDO, prepared statements, password hashing, CSRF protection, and stock validation
- Admins can remove products with a customer-visible reason while preserving order history
- Admins can mark pending or processing orders as ready to deliver

## Local setup

1. Start Apache and MySQL in XAMPP.
2. Open phpMyAdmin (`http://localhost/phpmyadmin`) and import `database/schema.sql`, then `database/seed.sql`. Import the seed only once into a fresh database.
3. Set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD` in `.env` to match the MySQL account that can access `ecommerce_db`.
4. Set `APP_URL` in `.env` to the URL path where this folder is served. For the current folder `C:\xamppp\htdocs\New folder\ecommerce-php`, use `/New%20folder/ecommerce-php`. For an easier URL, move it to `C:\xamppp\htdocs\ecommerce-php` and use `/ecommerce-php`.
5. Visit `http://localhost/New%20folder/ecommerce-php/` (or the URL path you configured).
6. Make sure `uploads/products` is writable by Apache to enable product image uploads.

For an existing database, import `database/upgrade-removed-products-ready-delivery.sql` once in phpMyAdmin before using product removal or the new delivery status.

## Launch from VS Code

Open `C:\xamppp\htdocs\New folder\ecommerce-php` as the VS Code folder, then choose **Run and Debug** > **Launch PHP Store** and press **F5**. The project config points PHP validation/debugging at `C:\xamppp\php\php.exe`, starts PHP's built-in server on `127.0.0.1:8000`, and opens the store in your browser. Stop it with **Shift+F5**. If the launch profile does not appear, run **Developer: Reload Window** from the Command Palette.

The built-in server uses the project folder as its document root, so the app automatically uses `/` as its URL prefix there. Apache continues using the `APP_URL` value in `.env`.

## Admin login

- Email: `admin@ecommerce.test`
- Password: `password123`

The seed also creates `customer@ecommerce.test` with the same demo password.
If you are already signed in to a customer account, log out first, then sign in with the admin account.

## Notes

- This demo intentionally supports cash on delivery only; it does not collect card details or connect to a payment provider.
- Reviews can be submitted by a signed-in customer after the order is marked delivered.
- Product images must be JPG, PNG, or WebP and smaller than 2 MB.
- The project uses PHP 8+, MySQL/MariaDB, PDO MySQL, and Apache.
- If MySQL reports "Access denied" for `root`, set the correct MySQL password in `.env` or use a database account with access to `ecommerce_db`; do not change the server authentication settings to work around it.
