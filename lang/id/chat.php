<?php

return [
    'greeting' => 'Halo aku Trivi! Selamat datang di :office. Ada yang bisa saya bantu terkait kunjungan Anda?',

    // Tombol cepat
    'q' => [
        'booking' => 'Cara booking kunjungan',
        'slots' => 'Jam yang tersedia',
        'visit' => 'Kunjungan sekarang',
        'contact' => 'Hubungi resepsionis',
    ],

    // Tombol aksi di bawah jawaban
    'action' => [
        'visit' => 'Isi buku tamu',
        'booking' => 'Mulai booking',
    ],

    'ui' => [
        'title' => 'TRIMAS AI Assistant',
        'subtitle' => 'Asisten virtual',
        'online' => 'Online',
        'launcher' => 'Tanya asisten',
        'placeholder' => 'Tulis pertanyaan Anda…',
        'send' => 'Kirim',
        'close' => 'Tutup chat',
        'restart' => 'Mulai ulang percakapan',
        'scroll' => 'Ke pesan terbaru',
        'error' => 'Maaf, asisten sedang sibuk. Coba lagi sebentar, atau hubungi resepsionis.',
        'note' => 'Jawaban asisten bisa keliru. Untuk hal penting, hubungi resepsionis.',
    ],

    'full' => 'penuh',
    'no_data' => 'tidak ada data',

    'days' => [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'],

    // Jawaban cadangan saat AI mati / gagal
    'rules' => [
        'greeting' => 'Halo aku Trivi! Selamat datang di :office. Ada yang bisa saya bantu terkait kunjungan Anda?',
        'visit' => "Untuk berkunjung sekarang tanpa booking:\n1. Buka halaman kunjungan lewat tombol di bawah.\n2. Isi nama, nomor WhatsApp, tujuan, dan orang yang ingin ditemui.\n3. Kirim, lalu tunggu konfirmasi dari resepsionis.",
        'booking' => "Tentu! Anda dapat melakukan booking dengan langkah berikut:\n1. Pilih tanggal kunjungan.\n2. Pilih jam yang tersedia.\n3. Isi biodata dan keperluan.\n4. Pilih karyawan yang ingin ditemui.\n\nSetelah itu, booking Anda diteruskan ke resepsionis untuk persetujuan dan Anda diberi kabar lewat WhatsApp.\n\nJam yang masih tersedia:\n:slots",
        'availability' => "Jam yang masih tersedia (ada karyawan kosong):\n:slots\n\nPilih jam yang Anda mau lewat tombol booking di bawah.",
        'hours' => 'Booking tersedia hari :days, dengan jam mulai :slots WIB (durasi 1 jam). Booking tidak bisa dibuat untuk hari ini.',
        'status' => 'Setelah booking dikirim, resepsionis akan mengonfirmasi dan Anda diberi kabar lewat WhatsApp. Kode booking (BKG-xxxx) ada di halaman bukti setelah mengirim, simpan tangkapan layarnya. Untuk memastikan status, hubungi resepsionis di :email.',
        'privacy' => 'Data Anda hanya dipakai untuk keperluan kunjungan dan hanya dilihat petugas kantor. Saya tidak meminta data pribadi di chat ini.',
        'change' => 'Untuk membatalkan atau mengubah jadwal, silakan hubungi resepsionis di :email dan sebutkan kode booking Anda.',
        'contact' => 'Anda bisa menghubungi resepsionis di :email. Lokasi: :address.',
        'host' => 'Untuk keperluan itu, Anda bisa menemui :host. Saya siapkan formulirnya dengan tujuan ":purpose". Silakan periksa lagi sebelum mengirim.',
        'fallback' => 'Maaf, saya belum paham maksud Anda. Saya bisa membantu soal cara berkunjung, cara booking, jam yang tersedia, atau siapa yang bisa ditemui. Untuk hal lain, hubungi resepsionis di :email.',
    ],
];
