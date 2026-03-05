# Payment Gateway API

This repository contains the implementation of a Payment Gateway API test using CodeIgniter 4 and MySQL.

## Features

- **Store Transactions**: Create transaction endpoints with idempotency handling.
- **Process Payments**: Process payments securely with race-condition prevention using database row-locking (`SELECT ... FOR UPDATE`).
- **Transaction Status**: Retrieve transaction details.
- **Merchant Authentication**: Secure endpoints with API keys via `X-API-KEY` header.

## Setup Instructions

### Prerequisites
- PHP 8+
- Composer
- MySQL / MariaDB

### 1. Installation
Clone the repository, then install the dependencies via Composer if necessary:

```bash
composer install
```

### 2. Database Setup

Create a database named `payment_test` (or your preferred name) and import the provided schema:

```bash
mysql -u root -p < database.sql
```

The `database.sql` script also inserts a default test merchant:
- **Merchant ID**: M123
- **Name**: Test Merchant 1
- **API Key**: `secret-api-key-123`

### 3. Environment Configuration

Copy `env` to `.env` and configure your database connection parameters:

```ini
CI_ENVIRONMENT = development

database.default.hostname = localhost
database.default.database = payment_test
database.default.username = root
database.default.password = root
database.default.DBDriver = MySQLi
```

### 4. Running the Application

You can use the built-in PHP development server provided by CodeIgniter 4:

```bash
php spark serve
```
The application will be accessible at `http://localhost:8080`.

## Postman Collection

A Postman collection is included in the root directory: `Payment_Gateway_API.postman_collection.json`. 
You can import this directly into Postman to test all endpoints. It includes pre-configured environment variables for `base_url` and `api_key`.

## Example API Requests

All requests must include the `X-API-KEY` header for authentication.
Use the test API key: `secret-api-key-123`

### 1. Create Transaction (Idempotent)

```bash
curl -X POST http://localhost:8080/api/transactions \
  -H "Header: X-API-KEY: secret-api-key-123" \
  -H "Content-Type: application/json" \
  -d '{
    "merchant_id": "M123",
    "order_id": "ORDER-001",
    "amount": 150000,
    "currency": "IDR"
  }'
```

**Expected Response:**
```json
{
  "transaction_id": "TXN...",
  "status": "PENDING"
}
```

*Note: Sending the exact same request again will return the existing pending transaction rather than creating a duplicate.*

### 2. Process Payment

```bash
curl -X POST http://localhost:8080/api/payments \
  -H "Header: X-API-KEY: secret-api-key-123" \
  -H "Content-Type: application/json" \
  -d '{
    "transaction_id": "TXN... (Use ID from step 1)",
    "payment_method": "QRIS"
  }'
```

**Expected Response:**
```json
{
  "transaction_id": "TXN...",
  "status": "SUCCESS"
}
```

*Bonus Test*: If you send `"payment_method": "FAILED_TEST"`, the payment will be marked as `FAILED`.

### 3. Get Transaction Status

```bash
curl -X GET http://localhost:8080/api/transactions/TXN... \
  -H "Header: X-API-KEY: secret-api-key-123"
```

**Expected Response:**
```json
{
  "transaction_id": "TXN...",
  "merchant_id": "M123",
  "order_id": "ORDER-001",
  "amount": 150000,
  "currency": "IDR",
  "status": "SUCCESS",
  "created_at": "2026-03-05 13:45:00",
  "paid_at": "2026-03-05 13:46:00"
}
```

## Logging
Detailed logs of requests, transaction status changes, and errors can be found in `writable/logs/`.
