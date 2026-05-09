@include('errors.system', [
    'statusCode' => 429,
    'statusLabel' => 'Terlalu Banyak Permintaan',
    'title' => 'Permintaan terlalu sering dikirim.',
    'description' => 'Tunggu beberapa saat sebelum mencoba lagi agar sistem tetap stabil.',
])
