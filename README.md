# Payment Gateway API

Repositori ini berisi implementasi tes API Payment Gateway menggunakan CodeIgniter 4 dan MySQL.

## Fitur-Fitur

- **Store Transactions**: Endpoint untuk membuat transaksi dengan penanganan *idempotency*.
- **Process Payments**: Memproses pembayaran secara aman dan mencegah *race-condition* menggunakan penguncian baris di database (`SELECT ... FOR UPDATE`).
- **Transaction Status**: Melihat status dan detail dari transaksi.
- **Merchant Authentication**: Mengamankan endpoint dengan pengecekan *API key* melalui *header* `X-API-KEY`.

## Instruksi Setup

### Prasyarat
- PHP 8+
- Composer
- MySQL / MariaDB

### 1. Instalasi
Silakan *clone repository* ini, lalu instal semua *dependency* melalui Composer:

```bash
composer install
```

### 2. Konfigurasi Database

Buatlah sistem database bernama `payment_test` (atau nama lain sesuai preferensi Anda), lalu *import* skema yang sudah disediakan:

```bash
mysql -u root -p < database.sql
```

Script `database.sql` ini juga sudah otomatis memasukkan data *merchant* uji coba (sebagai *seeder* default):
- **Merchant ID**: M123
- **Name**: Test Merchant 1
- **API Key**: `secret-api-key-123`

### 3. Konfigurasi Environment

Salin file `env` menjadi `.env`, lalu atur parameter koneksi database Anda di dalamnya:

```ini
CI_ENVIRONMENT = development

database.default.hostname = localhost
database.default.database = payment_test
database.default.username = root
database.default.password = root
database.default.DBDriver = MySQLi
```

### 4. Menjalankan Aplikasi

Anda dapat menggunakan *development server* bawaan PHP yang disediakan oleh CodeIgniter 4:

```bash
php spark serve
```
Aplikasi API akan aktif dan bisa diakses di `http://localhost:8080`.

## Postman Collection

Penyediaan Postman Collection sudah mencakup ke dalam *root directory*: `Payment_Gateway_API.postman_collection.json`. 
Anda bisa langsung melakukan *import* file ini ke Postman Anda untuk menguji semua endpoint. JSON tersebut sudah termasuk *Environment Variables* bawaan untuk `base_url` dan `api_key`.

## Contoh API Requests

Semua request wajib melampirkan header `X-API-KEY` untuk otentikasi *merchant*.
Gunakan kunci API uji coba ini: `secret-api-key-123`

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

**Ekspektasi Response:**
```json
{
  "transaction_id": "TXN...",
  "status": "PENDING"
}
```

*Catatan Penting: Mengirim request yang persis sama / ganda tidak akan membuat transaksi tereksekusi dua kali ke dalam database (duplicate index mencegah hal itu), dan justru akan mengembalikan transaksi berstatus pending (Tertunda) yang aslinya.*

### 2. Process Payment

```bash
curl -X POST http://localhost:8080/api/payments \
  -H "Header: X-API-KEY: secret-api-key-123" \
  -H "Content-Type: application/json" \
  -d '{
    "transaction_id": "TXN... (Gunakan ID dari langkah 1)",
    "payment_method": "QRIS"
  }'
```

**Ekspektasi Response:**
```json
{
  "transaction_id": "TXN...",
  "status": "SUCCESS"
}
```

*Bonus Test*: Apabila Anda melakukan send payload dengan `"payment_method": "FAILED_TEST"`, status pembayaran seketika akan mensimulasikan kegagalan transaksi dan disimpan dengan label `FAILED`.

### 3. Get Transaction Status

```bash
curl -X GET http://localhost:8080/api/transactions/TXN... \
  -H "Header: X-API-KEY: secret-api-key-123"
```

**Ekspektasi Response:**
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
Metode log riwayat pencatatan sistem (pembuatan transaksi, penugasan berhasilnya tagihan, simulasi kegagalan tagihan, dll) dapat diakses dengan membuka susunan *folder* di `writable/logs/`.
