<?php

return [
    'purposes' => ['Rapat / pertemuan', 'Wawancara', 'Kerja sama', 'Pengiriman dokumen', 'Lainnya'],
    'per_page' => 8,
    // Tamu berstatus "Berkunjung" lebih lama dari ini dianggap belum check-out (jika pengingat aktif).
    'checkout_reminder_hours' => 4,
    'export_max_rows' => 20000,

    // Booking kunjungan (self-service)
    'booking' => [
        'slots' => ['09:00', '10:00', '11:00', '13:00', '14:00', '15:00'], // jam mulai (WIB)
        'duration_minutes' => 60,
        'lead_days' => 1,            // paling cepat H+1
        'max_days' => 60,            // paling jauh 60 hari ke depan
        'open_weekdays' => [1, 2, 3, 4, 5], // ISO: 1 = Senin ... 7 = Minggu
    ],
];
