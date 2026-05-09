<?php

namespace Tests\Feature\Foundation;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Route;
use PDOException;
use Tests\TestCase;

class DatabaseErrorHandlingTest extends TestCase
{
    public function test_web_database_error_renders_safe_system_page(): void
    {
        $this->registerDatabaseErrorRoute('/_testing/database-error');

        $this->get('/_testing/database-error')
            ->assertStatus(503)
            ->assertSee('Layanan data tidak tersedia')
            ->assertSee('Sistem sedang mengalami gangguan koneksi data')
            ->assertDontSee('SQLSTATE')
            ->assertDontSee('select * from users')
            ->assertDontSee('secret@example.test')
            ->assertDontSee('password=sangat-rahasia');
    }

    public function test_api_database_error_returns_safe_json_message(): void
    {
        $this->registerDatabaseErrorRoute('/api/_testing/database-error');

        $this->getJson('/api/_testing/database-error')
            ->assertStatus(503)
            ->assertJsonPath('message', 'Layanan data sedang tidak tersedia. Silakan coba beberapa saat lagi.')
            ->assertDontSee('SQLSTATE')
            ->assertDontSee('select * from users')
            ->assertDontSee('secret@example.test')
            ->assertDontSee('password=sangat-rahasia');
    }

    private function registerDatabaseErrorRoute(string $uri): void
    {
        Route::get($uri, static function (): void {
            throw new QueryException(
                'pgsql',
                'select * from users where email = ?',
                ['secret@example.test'],
                new PDOException('SQLSTATE[08006] [7] could not connect to server; password=sangat-rahasia', 7),
            );
        });
    }
}
