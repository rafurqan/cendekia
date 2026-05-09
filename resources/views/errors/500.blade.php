@include('errors.system', [
    'statusCode' => 500,
    'statusLabel' => 'Gangguan Sistem',
    'title' => 'Sistem sedang mengalami gangguan.',
    'description' => $message ?? 'Silakan coba beberapa saat lagi. Jika masih terjadi, hubungi operator sistem.',
])
