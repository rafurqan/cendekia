@include('errors.system', [
    'statusCode' => 403,
    'statusLabel' => 'Akses Ditolak',
    'title' => 'Anda tidak memiliki akses ke halaman atau data ini.',
    'description' => 'Jika Anda merasa seharusnya memiliki akses, hubungi administrator untuk memeriksa role dan izin akun.',
])
