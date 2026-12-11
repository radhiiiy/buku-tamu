# Fitur Booking Kunjungan

## Alur
1. **Publik** (`/booking`): pilih tanggal & jam → isi data diri → bukti booking (`#BKG-0001`, status *Menunggu konfirmasi*).
2. **Resepsionis** (`/admin/booking`): konfirmasi / tolak / batalkan. Saat tamu tiba (pada hari jadwal) tekan **Check-in** → otomatis menjadi *Kunjungan* berstatus *Berkunjung* (sumber: "Booking kunjungan").
3. Tamu menerima WhatsApp saat booking dikonfirmasi/ditolak/dibatalkan; penanggung jawab diberi tahu lewat email + WhatsApp saat booking dibuat; resepsionis lewat notifikasi dasbor (+ email bila diaktifkan).

## Aturan (ubah di `config/visitor.php` → `booking`)
| Opsi | Bawaan |
|---|---|
| `slots` | 09.00, 10.00, 11.00, 13.00, 14.00, 15.00 |
| `duration_minutes` | 60 |
| `lead_days` | 1 (paling cepat besok) |
| `max_days` | 60 |
| `open_weekdays` | Senin–Jumat |

Satu penanggung jawab tidak bisa dibooking dua kali pada jam yang sama (booking *ditolak/dibatalkan* melepaskan jadwal). Jam yang semua penanggung jawab aktifnya sudah terisi tampil nonaktif di kalender.

## Pemasangan
```
php artisan migrate        # tabel bookings + kolom notifikasi
php artisan db:seed        # sekarang juga mengisi penanggung jawab (HostSeeder)
```
Maskot di halaman awal: `public/images/mascot.png` (ganti dengan berkas asli bila ada). Tagline kantor: setting `office_tagline`.
