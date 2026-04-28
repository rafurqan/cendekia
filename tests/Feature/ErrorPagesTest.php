<?php

namespace Tests\Feature;

use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    public function test_missing_page_uses_custom_404_view(): void
    {
        $this->get('/halaman-yang-tidak-ada-sama-sekali')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('Sepertinya halaman ini tidak tersedia.')
            ->assertSee('Kembali ke Beranda');
    }
}
