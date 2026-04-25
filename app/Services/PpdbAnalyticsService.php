<?php

namespace App\Services;

use App\Models\PpdbPageVisit;
use App\Models\PpdbWebSetting;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PpdbAnalyticsService
{
    public function recordLandingVisit(PpdbWebSetting $setting, Request $request): void
    {
        PpdbPageVisit::query()->create([
            'institution_id' => $setting->institution_id,
            'ppdb_web_setting_id' => $setting->id,
            'page_key' => 'landing',
            'visitor_key' => $this->resolveVisitorKey($request),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'visited_at' => now(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(PpdbWebSetting $setting, ?string $startDate = null, ?string $endDate = null): array
    {
        [$start, $end] = $this->resolveDateRange($startDate, $endDate);
        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        $baseQuery = PpdbPageVisit::query()
            ->where('ppdb_web_setting_id', $setting->id)
            ->where('page_key', 'landing');

        return [
            'today_total' => (clone $baseQuery)
                ->whereBetween('visited_at', [$todayStart, $todayEnd])
                ->count(),
            'today_unique' => $this->distinctVisitorCount(
                (clone $baseQuery)->whereBetween('visited_at', [$todayStart, $todayEnd]),
            ),
            'month_total' => (clone $baseQuery)
                ->whereBetween('visited_at', [$monthStart, $monthEnd])
                ->count(),
            'month_unique' => $this->distinctVisitorCount(
                (clone $baseQuery)->whereBetween('visited_at', [$monthStart, $monthEnd]),
            ),
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'trend' => $this->trendRows($setting, $start, $end),
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function resolveDateRange(?string $startDate, ?string $endDate): array
    {
        $start = filled($startDate)
            ? Carbon::parse($startDate)->startOfDay()
            : now()->subDays(30)->startOfDay();
        $end = filled($endDate)
            ? Carbon::parse($endDate)->endOfDay()
            : now()->endOfDay();

        if ($start->gt($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        return [$start, $end];
    }

    protected function distinctVisitorCount($query): int
    {
        return (int) $query
            ->select('visitor_key')
            ->distinct()
            ->count('visitor_key');
    }

    /**
     * @return array<int, array<string, int|string>>
     */
    protected function trendRows(PpdbWebSetting $setting, Carbon $start, Carbon $end): array
    {
        $rows = PpdbPageVisit::query()
            ->where('ppdb_web_setting_id', $setting->id)
            ->where('page_key', 'landing')
            ->whereBetween('visited_at', [$start, $end])
            ->selectRaw('DATE(visited_at) as visit_date')
            ->selectRaw('COUNT(*) as total_visits')
            ->selectRaw('COUNT(DISTINCT visitor_key) as unique_visits')
            ->groupBy(DB::raw('DATE(visited_at)'))
            ->orderBy(DB::raw('DATE(visited_at)'))
            ->get()
            ->keyBy(fn ($row): string => Carbon::parse($row->visit_date)->toDateString());

        return collect(CarbonPeriod::create($start->copy()->startOfDay(), '1 day', $end->copy()->startOfDay()))
            ->map(function (Carbon $date) use ($rows): array {
                $row = $rows->get($date->toDateString());

                return [
                    'date' => $date->toDateString(),
                    'label' => $date->translatedFormat('d M'),
                    'total' => (int) ($row->total_visits ?? 0),
                    'unique' => (int) ($row->unique_visits ?? 0),
                ];
            })
            ->values()
            ->all();
    }

    protected function resolveVisitorKey(Request $request): string
    {
        return sha1(
            implode('|', [
                (string) $request->ip(),
                (string) $request->userAgent(),
            ]),
        );
    }
}
