# Shopdesk

Shopdesk is a Laravel 13 REST API and a React admin client for managing customers, categories, products, orders, and order items. The client uses Axios and runs on the same origin as Laravel.

## Run locally

Requirements are PHP 8.3 or newer with Laravel's required extensions, including Fileinfo and PDO SQLite, Composer, and Node.js 20.19+ in the 20.x line or 22.12+ with npm.

From the project directory, run:

```sh
composer setup
php artisan serve
```

Open [the admin client](http://127.0.0.1:8000) or [the dashboard API](http://127.0.0.1:8000/api/dashboard). First-time setup installs dependencies, creates the SQLite database, runs migrations and Faker seeders, links the public image directory, and compiles React. The sample data includes 12 customers, 6 categories, 24 products, and 18 orders with linked items.

For React development, keep Laravel running and start Vite in a second terminal with `npm run dev`. If you change the Laravel host or port, update `APP_URL` in `.env` so the image URLs use the right address.

The project is intended for local coursework. The management API is open to requests from clients that can reach it. Keep the local server bound to the loopback interface.

## REST endpoints

All list endpoints accept `page` and `per_page`. The default page size is 15 and the maximum is 100. Lists return `data`, `links`, and `meta`. Individual records and dashboard data are wrapped in `data`.

| Resource | Collection | Individual record |
| --- | --- | --- |
| Customers | `/api/users` | `/api/users/{id}` |
| Categories | `/api/categories` | `/api/categories/{id}` |
| Products | `/api/products` | `/api/products/{id}` |
| Orders | `/api/orders` | `/api/orders/{id}` |
| Order items | `/api/order-items` | `/api/order-items/{id}` |

Use `GET` to list or retrieve records, `POST` to create, `PUT` or `PATCH` to update fields, and `DELETE` to delete. Creates return `201`, deletes return `204`, unknown records return `404`, and invalid fields return `422` with an `errors` object. Deleting a customer with orders, a category with products, or a product used in order items returns `409`. Deleting an order also deletes its items.

| Resource | Required on create | Optional |
| --- | --- | --- |
| Customers | `name`, `email`, `password` (minimum 8 characters) | |
| Categories | `name` | `description`, `image` |
| Products | `name`, `category_id`, `price` | `description`, `stock` (defaults to 0), `image` |
| Orders | `user_id` | `status` (`pending`, `processing`, `completed`, or `cancelled`) |
| Order items | `order_id`, `product_id`, `quantity` | `unit_price` |

The product response includes its category. An order includes its customer, items, and calculated total. Each item includes its product, unit price, quantity, and line total.

Prices accept up to two decimal places and responses return monetary amounts as decimal strings. The app stores cents as integers and the React client displays USD. When you add an item or change its product, the unit price defaults to the current product price unless you supply an override. Existing items keep their saved price when the catalog price changes.

### Dashboard

`GET /api/dashboard` returns record counts, total revenue, and the five latest orders with customer names and order totals. Total revenue sums all order items across all statuses, including pending and cancelled orders, because this demo tracks order values without payments.

### Image uploads

Send JPEG, PNG, GIF, WebP, or BMP files up to 2 MB as the `image` field in a `multipart/form-data` request. For an update with an image, send `POST` to the record URL with `_method=PATCH`. For text-only updates, send JSON using `PUT` or `PATCH`.

| Example action | Method and path | Form fields |
| --- | --- | --- |
| Create a category with a photo | `POST /api/categories` | `name=Lighting`, `image` |
| Replace that photo | `POST /api/categories/1` | `_method=PATCH`, `image` |

The existing image is retained when you omit a replacement. Replacing an image or deleting its record removes the previous file from Laravel's public disk. Read `image_url` in the response to display the image.

## Verification

Run `php artisan test` for the API tests. They cover CRUD, validation, pagination, image lifecycle, connected records, price snapshots, and dashboard calculations. Run `npm run build` to compile the React client.
