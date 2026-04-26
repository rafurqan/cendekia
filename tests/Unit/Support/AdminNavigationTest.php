<?php

namespace Tests\Unit\Support;

use App\Support\AdminNavigation;
use PHPUnit\Framework\TestCase;

class AdminNavigationTest extends TestCase
{
    public function test_root_level_index_routes_do_not_capture_sibling_routes(): void
    {
        $this->assertFalse(AdminNavigation::itemMatchesRoute([
            'route' => 'ppdb.web-settings',
        ], 'ppdb.applicants.index'));

        $this->assertFalse(AdminNavigation::itemMatchesRoute([
            'route' => 'finance.index',
        ], 'finance.transactions.index'));

        $this->assertFalse(AdminNavigation::itemMatchesRoute([
            'route' => 'administration.invoices.index',
        ], 'administration.invoices.payments'));
    }

    public function test_explicit_active_routes_can_cover_descendant_routes(): void
    {
        $this->assertTrue(AdminNavigation::itemMatchesRoute([
            'route' => 'students.index',
            'active_routes' => ['students.*'],
        ], 'students.create'));

        $this->assertTrue(AdminNavigation::itemMatchesRoute([
            'route' => 'ppdb.applicants.index',
            'active_routes' => ['ppdb.applicants.*'],
        ], 'ppdb.applicants.index'));
    }

    public function test_query_sensitive_items_only_match_the_expected_query(): void
    {
        $this->assertTrue(AdminNavigation::itemMatchesRoute([
            'route' => 'academic.index',
            'query' => ['section' => 'kelas'],
        ], 'academic.index', ['section' => 'kelas']));

        $this->assertFalse(AdminNavigation::itemMatchesRoute([
            'route' => 'academic.index',
            'query' => ['section' => 'kelas'],
        ], 'academic.index', ['section' => 'mata-pelajaran']));

        $this->assertFalse(AdminNavigation::itemMatchesRoute([
            'route' => 'academic.index',
            'inactive_when_query_keys' => ['section'],
        ], 'academic.index', ['section' => 'kelas']));
    }

    public function test_empty_or_missing_current_route_is_never_active(): void
    {
        $this->assertFalse(AdminNavigation::itemMatchesRoute([
            'route' => 'dashboard',
        ], null));
    }
}
