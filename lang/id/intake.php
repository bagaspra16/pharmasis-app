<?php

return [
    'unknown' => 'Tidak tahu',
    'declined' => 'Tidak ingin menjawab',
    'none' => 'Tidak ada',
    'noted' => 'Sudah dicatat dari pesan Anda:',
    'meds_hint' => 'Tambahkan obat yang sedang diminum (beserta dosis jika tahu), riwayat obat, dan alergi secara terpisah, atau ketik manual di bawah. Jangan tulis nama lengkap atau nomor identitas.',
    'questions' => [
        'associated' => 'Apakah juga ada keluhan berikut?',
        'severity' => 'Seberapa berat keluhannya?',
        'meds' => 'Apakah Anda rutin minum obat atau punya alergi obat?',
        'allergies' => 'Apakah pasien memiliki alergi obat, makanan, atau lainnya?',
        'patient' => 'Siapa yang mengalami keluhan ini?',
        'clarify' => 'Ada detail yang tampak berbeda — mana yang paling menggambarkan kondisi saat ini?',
    ],
    'clinician_questions' => [
        'red_flags' => 'Skrining tanda bahaya gawat darurat (red flags)',
        'age' => 'Kelompok usia pasien',
        'duration' => 'Onset / durasi keluhan utama',
        'associated' => 'Gejala penyerta terarah',
        'severity' => 'Derajat keparahan gejala',
        'risk' => 'Komorbiditas risiko tinggi / status kehamilan',
        'meds' => 'Obat aktif & alergi terdokumentasi',
        'patient' => 'Identitas pasien vs pelapor',
        'clarify' => 'Klarifikasi data atau keparahan yang saling bertentangan',
    ],
    'stages' => [
        1 => 'Cek Keamanan',
        2 => 'Konteks Klinis',
        3 => 'Riwayat Medis',
    ],
    'clarify_choices' => [
        'active_severe'   => 'Ya — sedang berlangsung dan berat',
        'active_mild'     => 'Ya — saat ini ringan / terkendali',
        'past_or_resolved'=> 'Tidak ada / riwayat masa lalu',
    ],
    'patient_roles' => [
        'self'   => 'Diri saya sendiri',
        'child'  => 'Anak / tanggungan saya',
        'parent' => 'Orang tua / kerabat',
        'other'  => 'Orang lain / pasien',
    ],
    'allergy_suggestions' => ['Penisilin / Amoksisilin', 'Obat Sulfa', 'OAINS / Ibuprofen', 'Aspirin', 'Parasetamol', 'Lateks', 'Seafood / Kacang'],
    'severities' => ['Ringan: masih bisa beraktivitas', 'Sedang: mengganggu aktivitas', 'Berat: tidak bisa beraktivitas'],
    'known' => [
        'age' => ['under_3_months' => 'usia di bawah 3 bulan', '3_months_to_4' => 'usia 3 bulan sampai 4 tahun', '5_to_17' => 'usia 5 sampai 17 tahun', '18_to_64' => 'usia 18 sampai 64 tahun', '65_plus' => 'usia 65 tahun atau lebih'],
        'duration' => ['under_3' => 'kurang dari 3 hari', '3_to_7' => '3 sampai 7 hari', 'over_7' => 'lebih dari 7 hari'],
        'severity' => ['mild' => 'ringan', 'severe' => 'berat'],
    ],
];
