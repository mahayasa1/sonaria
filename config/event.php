<?php

return [
    // Maksimal achievement per event (termasuk "Selesaikan Event").
    'max_achievements' => 5,

    // Task daily login: minimal hari login agar task dianggap selesai.
    'min_login_days' => 7,

    // Submission challenge boleh direview sampai end_at + N hari.
    'review_grace_days' => 3,

    // Zona waktu untuk menentukan "hari" daily login. Null = app.timezone.
    'timezone' => env('EVENT_TIMEZONE'),

    // Toleransi waktu submit mini game (detik) di atas durasi sesi.
    'game_grace_seconds' => 5,

    // Mini game: batas potongan audio (detik) dan toleransi ketukan ritme (ms).
    'max_audio_seconds' => 15,
    'rhythm_tolerance_ms' => 150,

    // Skor minimal (0-100) agar mini game dianggap selesai, bila task tidak mengatur sendiri.
    'default_pass_score' => 50,
];
