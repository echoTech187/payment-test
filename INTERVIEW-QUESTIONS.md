# Interview Questions & Answers
This document contains the most likely technical questions that will be asked by a Reviewer or Technical Lead regarding this Payment Gateway implementation, along with how to answer them and the code references.

---

### 1. "Bagaimana cara sistem Anda menangani Request yang Berulang / Idempotency?"

*Reviewer ingin menguji cara kerja Anda mencegah order yang sama terbuat dua kali jika koneksi internet pelanggan terputus dan memencet tombol "Bayar" dua kali.*

**Cara Menjawab:**
"Saya menangani *Idempotency* langsung di tingkat Database dan Controller. Pertama, saya membuat *Composite Unique Key* di tabel `transactions` untuk kombinasi `merchant_id` dan `order_id`. Jika ada *request POST* dengan `order_id` lama, database akan mengembalikan *error* `Duplicate entry` (Error 1062). Daripada membocorkan error ini ke user, di Controller, saya menangkapnya (`catch`) dan melakukan query `SELECT` untuk mengembalikan *response* transaksi lama yang berstatus `PENDING` beserta pesan duplikat."

**File & Baris Referensi:**
- **`database.sql`** (Baris ke-18): `UNIQUE KEY unique_merchant_order (merchant_id, order_id)`
- **`app/Controllers/Api/Transactions.php`** (Baris ke-60 - 75): Di dalam blok `catch (\CodeIgniter\Database\Exceptions\DatabaseException $e)`, terdapat logika yang mendeteksi "Duplicate entry". 

---

### 2. "Jika ada dua request pembayaran simultan di waktu yang sama persis (Race Condition / Double Spending), apa yang akan terjadi?"

*Ini adalah pertanyaan **paling krusial** di Payment Gateway. Reviewer tidak akan meluluskan kandidat yang tidak mengerti konsep 'Concurrency Database'.*

**Cara Menjawab:**
"Untuk mencegah *double spending*, saya menggunakan teknik **Pessimistic Locking** (`SELECT ... FOR UPDATE`) dalam blok Database Transaction. Saat *request* ke-1 memanggil baris pembayaran, database akan mengunci baris (row) spesifik dari transaksi tersebut. Jika *request* ke-2 datang di detik yang sama, ia akan 'dipaksa' menunggu hingga proses ke-1 melepaskan kuncinya (`transComplete` atau `transRollback`). Ketika *request* ke-2 akhirnya berjalan, ia akan melihat bahwa status sudah bukan `PENDING` (karena diubah oleh request-1), sehingga update kedua dibatalkan."

**File & Baris Referensi:**
- **`app/Controllers/Api/Payments.php`** (Baris 33-36):
  `SELECT * FROM transactions WHERE transaction_id = ? FOR UPDATE`

---

### 3. "Kenapa Anda menggunakan Database Transactions (`transStart` dan `transComplete`) di endpoint process payment?"

*Reviewer ingin melihat apakah Anda mengerti konsep ACID (Atomicity, Consistency, Isolation, Durability).*

**Cara Menjawab:**
"Karena di endpoint `/payments`, ada **2 operasi database** yang terjadi berurutan: pertama meng-*update* tabel `transactions` (menjadi SUCCESS), lalu kedua melakukan *insert* ke tabel `payments` (history pembayaran). Menggunakan DB Transactions memastikan prinsip **Atomicity**. Apabila insert tabel ke-2 gagal (misal server down mendadak), maka update pada tabel ke-1 akan otomatis dibatalkan (`rollback`). Basis data dijamin konsisten dan tidak setengah-setengah."

**File & Baris Referensi:**
- **`app/Controllers/Api/Payments.php`**
  - Mulai transaksi (Baris 30): `$db->transException(true)->transStart();`
  - Rollback jika gagal (Baris 92 & 96): `$db->transRollback();`
  - Simpan jika utuh semua (Baris 82): `$db->transComplete();`

---

### 4. "Bagaimana Anda mengelola Security / Autentikasi API dalam kerangka kerja (framework) MVC ini?"

*Reviewer melihat MVC structure.*

**Cara Menjawab:**
"Bukannya mengecek otentikasi secara manual (if-else) di dalam setiap fungsi Controller, saya menggunakan fitur *Middleware / Filter* bawaan CodeIgniter. Saya memisahkan logika keamanan menjadi kelas `AuthFilter` yang didesain secara khusus untuk mencegat semua rute dengan *prefix* `/api/*`. Filter ini mengekstrak header `X-API-KEY` lalu melakukan pencocokan ke tabel `merchants`. Jika tidak cocok, request langsung di-blok sebelum mengenai *business logic* Controller sama sekali."

**File & Baris Referensi:**
- **`app/Filters/AuthFilter.php`** (Secara keseluruhan): Mengekstrak request header dan memvalidasinya.
- **`app/Config/Filters.php`** (Baris 38): Mendaftarkan kelas alias `auth` ke global filter list.
- **`app/Config/Routes.php`** (Baris 8): Menyematkan filter di routing group (`$routes->group('api', ['filter' => 'auth'...`)

---

### 5. "Seberapa aman sistem ini dari injeksi data tipe JSON secara langsung (Input Validation)?"

*Reviewer ingin melihat ketelitian coding (Edge Cases).*

**Cara Menjawab:**
"Sistem sudah dilindungi API Traits `ResponseTrait` Codeigniter untuk JSON. Sebelum sistem mencoba memproses logika basis data, sistem mengambil variabel dari `$request->getJSON()`. Kemudian ia memeriksa validasi dasar, seperti mengecek bahwa JSON tidak kosong (`null`), memastikan string mutlak ada (`merchant_id`), dan memvalidasi `amount` harus berada di nilai logis yaitu lebih besar dari `0`. Jika ini terlanggar, sistem akan langsung *early-return* HTTP Status `400 Bad Request`."

**File & Baris Referensi:**
- **`app/Controllers/Api/Transactions.php`** (Baris 19-32): Area awal metode `create()` yang memuat banyak pernyataan `if` untuk validasi input.

---

> **💡 Tips Wawancara Ekstra**: Jika ditanya hal apa yang *kurang* dari sistem ini jika ingin dinaikkan ke Skala Industri/Produksi besar, Anda bisa menjawab: *"Di sistem production raksasa, idealnya proses Idempotency di-cache via REDIS, dan arsitekturnya dimodifikasi menggunakan Message Queue (seperti RabbitMQ) alih-alih koneksi sinkron langsung, agar aplikasi tidak lambat."* Reviewer pasti akan sangat terkesan.
