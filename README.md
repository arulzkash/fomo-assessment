# FOMO Fullstack Engineer Assessment

A Laravel 12 solution for:

1. An online store API that safely handles concurrent flash-sale orders.
2. A command-line hidden item game that finds probable item coordinates inside a grid.

## Technology

- PHP 8.2
- Laravel 12
- MariaDB / MySQL
- PHPUnit
- Laravel HTTP Client

---

# Requirements

- PHP 8.2 or later
- Composer
- MySQL or MariaDB
- PHP cURL extension

Check the environment:

```bash
php -v
composer --version
php -m
```

---

# Installation

Clone the repository:

```bash
git clone https://github.com/arulzkash/fomo-assessment.git
cd fomo-assessment
```

Install dependencies:

```bash
composer install
```

Create the environment file:

Windows:

```bat
copy .env.example .env
```

Linux or macOS:

```bash
cp .env.example .env
```

Generate the application key:

```bash
php artisan key:generate
```

Create a MySQL or MariaDB database:

```sql
CREATE DATABASE fomo_assessment;
```

Configure the database inside `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=fomo_assessment
DB_USERNAME=root
DB_PASSWORD=
```

Run migrations and seed sample products:

```bash
php artisan migrate
php artisan db:seed
```

---

# Task 1: Online Store API

## Database Structure

The online store uses three primary tables:

### Products

Stores product information and its current inventory.

```text
products
- id
- name
- price
- inventory
- created_at
- updated_at
```

### Orders

Stores the order header and total amount.

```text
orders
- id
- total_amount
- status
- created_at
- updated_at
```

### Order Items

Stores every product purchased inside an order.

```text
order_items
- id
- order_id
- product_id
- quantity
- unit_price
- subtotal
- created_at
- updated_at
```

An order must contain at least one order item.
For this assessment, the product's stored price represents the active flash-sale price. A separate discount-rule engine is outside the required scope.

---

## Running the API

Start the Laravel development server:

```bash
php artisan serve
```

The API will normally be available at:

```text
http://127.0.0.1:8000
```

---

## Create an Order

```http
POST /api/orders
```

Example request:

```json
{
  "items": [
    {
      "product_id": 1,
      "quantity": 2
    }
  ]
}
```

Example cURL command on Windows:

```bat
curl.exe -X POST http://127.0.0.1:8000/api/orders ^
  -H "Accept: application/json" ^
  -H "Content-Type: application/json" ^
  -d "{\"items\":[{\"product_id\":1,\"quantity\":2}]}"
```

Example successful response:

```json
{
  "message": "Order created successfully.",
  "data": {
    "id": 1,
    "total_amount": "200000.00",
    "status": "confirmed",
    "items": [
      {
        "product_id": 1,
        "quantity": 2,
        "unit_price": "100000.00",
        "subtotal": "200000.00"
      }
    ]
  }
}
```

Success response:

```text
201 Created
```

Validation failure:

```text
422 Unprocessable Entity
```

---

## Retrieve Product Inventory

```http
GET /api/products/{product}
```

Example:

```bash
curl http://127.0.0.1:8000/api/products/1
```

This endpoint can be used to verify the remaining inventory after orders are created.

---

# Race Condition Protection

A flash sale may cause several requests to read and update the same product inventory simultaneously.

A vulnerable implementation could behave like this:

```text
Inventory = 1

Request A reads inventory = 1
Request B reads inventory = 1
Request A creates an order
Request B creates an order
```

Both requests believe inventory is available because they read the same old value.

The solution uses:

- A database transaction.
- A pessimistic row lock using `lockForUpdate()`.
- Inventory validation after the row has been locked.
- A consistent product locking order to reduce deadlock risk.
- Transaction retries when a deadlock occurs.

Simplified order flow:

```text
Validate request
→ begin transaction
→ lock requested product rows
→ read the latest inventory
→ validate inventory
→ create order
→ decrement inventory
→ create order items
→ commit transaction
```

While one transaction holds the product row lock, another transaction requesting the same product must wait.

After the first transaction commits, the next request reads the latest inventory value. This prevents overselling and ensures inventory never becomes negative.

The transaction also guarantees atomicity. If creating an order item fails, the order creation and inventory change are rolled back together.

---

# Flash Sale Functional Test

The race-condition test creates a product with five available units and sends ten purchase requests concurrently.

Expected result:

```text
10 concurrent requests
5 available units

5 requests return 201
5 requests return 422
5 orders are created
final inventory is 0
inventory never becomes negative
```

Start the API server in the first terminal:

```bash
php artisan serve
```

Run the test in another terminal:

```bash
php artisan test --filter=FlashSaleRaceConditionTest
```

The test uses Laravel's `Http::pool()` to dispatch requests concurrently.

The default test URL is:

```text
http://127.0.0.1:8000
```

A different server URL can be configured inside `.env`:

```env
RACE_TEST_BASE_URL=http://127.0.0.1:8000
```

For a stronger concurrency simulation, the application may also be served through Apache, Nginx, or another server capable of processing multiple requests simultaneously.

---

# Task 2: Hidden Item

Run the command:

```bash
php artisan hidden-item
```

The grid uses:

```text
# = obstacle
. = clear path
X = player starting position
$ = probable item position
```

Grid:

```text
########
#......#
#.###..#
#...#.##
#X#....#
########
```

The player must move in this exact order:

```text
North A step(s)
→ East B step(s)
→ South C step(s)
```

## Assumptions

Because the assessment does not provide specific values for `A`, `B`, and `C`, the program uses these assumptions:

- `A`, `B`, and `C` are variable step counts.
- Each step count must be at least one.
- Every valid combination is evaluated.
- A movement cannot cross an obstacle.
- A movement cannot leave the grid.
- The final coordinate of every valid route is considered a probable hidden-item location.
- Coordinates displayed to the user start from `1`.

The algorithm does not hardcode the resulting coordinates.

It dynamically:

```text
finds every reachable position to the north
→ from each north position, finds every reachable east position
→ from each east position, finds every reachable south position
→ stores every unique final coordinate
```

Expected probable coordinates:

```text
(3, 6)
(3, 7)
(4, 6)
(5, 4)
(5, 6)
```

Expected marked grid:

```text
########
#......#
#.###$$#
#...#$##
#X#$.$.#
########
```

---

# Running Tests

Start the API before running the complete test suite because the race-condition test performs real HTTP requests:

```bash
php artisan serve
```

In another terminal:

```bash
php artisan test
```

Expected assessment tests:

```text
HiddenItemFinderTest
FlashSaleRaceConditionTest
HiddenItemCommandTest
```

The current test suite contains five test cases covering:

- Concurrent flash-sale order requests.
- Prevention of negative inventory.
- Hidden item command output.
- Exact probable coordinate results and marked grid.
- Validation when the player starting position is missing.

## Security Audit

Run Composer's dependency security audit:

```bash
composer audit
```

Expected result:

```text
No security vulnerability advisories found.
```
---

# HTTP Response Codes

| Status | Meaning |
|---|---|
| `200` | Resource retrieved successfully |
| `201` | Order created successfully |
| `404` | Resource not found |
| `422` | Invalid request or insufficient inventory |

---

# Important Design Decisions

## Decimal Prices

Prices use decimal database columns rather than floating-point columns to reduce currency precision issues.

## Historical Unit Price

`unit_price` is copied into `order_items`. This preserves the product price at the time of purchase even if the current product price changes later.

## Unsigned Inventory

The inventory column is unsigned as an additional database-level safeguard against negative values.

This safeguard complements transaction locking but does not replace it.

## Unique Products per Request

A product may only appear once inside one order request. The `distinct` validation rule prevents duplicated product entries and simplifies inventory calculation.

## Consistent Locking Order

Products are locked in ascending ID order. When multiple transactions purchase several products, consistent locking order helps reduce deadlock risk.

---

## Public API

Base URL:

```text
https://fomo-assessment-production.up.railway.app
```

Available endpoints:

```text
GET  /api/products/{product}
POST /api/orders
```

Example product request:

```bash
curl https://fomo-assessment-production.up.railway.app/api/products/1
```

Example order request:

```bash
curl -X POST https://fomo-assessment-production.up.railway.app/api/orders \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"items":[{"product_id":1,"quantity":1}]}'
```

The public deployment is intended as a live API demonstration. The concurrent race-condition behavior is verified by the functional test included in this repository.

---

# License

This repository was created for the PT FOMO Inovasi Teknologi Fullstack Engineer assessment.