# 🛒 E-Commerce Orders API (Laravel)

This is a simple Laravel-based REST API to manage orders in an e-commerce system. It allows authenticated users to create orders, list their orders, and view details for a specific order. Swagger documentation is included.

---

## 🚀 Features

- 🧾 Create orders with multiple items
- 👤 User-based order listing
- 🔍 View order details
- ⚡ Caching for order performance
- 🔐 Authentication via Laravel Sanctum
- 📚 Swagger/OpenAPI docs via `darkaonline/l5-swagger`

---

## 🧰 Requirements

- PHP >= 8.1
- Composer
- MySQL or compatible DB
- Laravel 10+
- Node.js & NPM (optional, for frontend or docs)

---

## ⚙️ Installation

```bash
git clone https://github.com/enconte/ordenes-ecommerce.git
cd ordenes-ecommerce

composer install

cp .env.example .env
php artisan key:generate

# Update .env with DB and Sanctum settings
php artisan migrate

php artisan serve
