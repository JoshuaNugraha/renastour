
## Naming & Code Style
- Semua variabel lokal, parameter method/fungsi, dan property/method di PHP wajib menggunakan **camelCase** (contoh: `$userProfile`, `$activeOrders`, `getOrderTotal()`).
- Nama kelas dan enum menggunakan **PascalCase** (contoh: `OrderController`, `PaymentStatus`).
- Konstanta menggunakan **UPPER_SNAKE_CASE**.
- Nama kolom database, migration, dan payload JSON API tetap mengikuti konvensi proyek (`snake_case` jika itu standar API/DB) dan dipetakan secara eksplisit.

## Contoh
- Benar: `$totalHargaItem = $itemPrice * $quantity;`
- Salah: `$total_harga_item = $item_price * $quantity;`