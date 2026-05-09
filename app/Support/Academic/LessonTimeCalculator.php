<?php

namespace App\Support\Academic;

use App\Models\StaffInstitution;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class LessonTimeCalculator
{
    /**
     * @return array{start: CarbonImmutable, end: CarbonImmutable}
     */
    public function range(StaffInstitution $institution, int $startSlotNumber, int $jpCount): array
    {
        $duration = $this->jpDuration($institution);
        $breaks = $this->breaks($institution);
        $lessonStart = $this->lessonStartTime($institution);
        $start = $this->addInstructionMinutes($lessonStart, (max(1, $startSlotNumber) - 1) * $duration, $breaks);
        $start = $this->movePastBreak($start, $breaks);
        $end = $this->addInstructionMinutes($start, max(1, $jpCount) * $duration, $breaks);

        return [
            'start' => $start,
            'end' => $end,
        ];
    }

    /**
     * @return array{start_time: string, end_time: string}
     */
    public function formattedRange(StaffInstitution $institution, int $startSlotNumber, int $jpCount): array
    {
        $range = $this->range($institution, $startSlotNumber, $jpCount);

        return [
            'start_time' => $range['start']->format('H:i'),
            'end_time' => $range['end']->format('H:i'),
        ];
    }

    /**
     * @return Collection<int, array{start: CarbonImmutable, end: CarbonImmutable}>
     */
    public function breaks(StaffInstitution $institution): Collection
    {
        return collect($institution->lesson_breaks ?? [])
            ->map(function (array $break): ?array {
                $start = $this->timeValue((string) ($break['start_time'] ?? ''));
                $end = $this->timeValue((string) ($break['end_time'] ?? ''));

                if (! $start instanceof CarbonImmutable || ! $end instanceof CarbonImmutable || $end->lessThanOrEqualTo($start)) {
                    return null;
                }

                return [
                    'start' => $start,
                    'end' => $end,
                ];
            })
            ->filter()
            ->sortBy(fn (array $break): int => ($break['start']->hour * 60) + $break['start']->minute)
            ->values();
    }

    public function jpDuration(StaffInstitution $institution): int
    {
        return max(1, (int) ($institution->jp_duration_minutes ?? 45));
    }

    public function maxJpPerDay(StaffInstitution $institution): int
    {
        return max(1, (int) ($institution->jp_per_day_max ?? 10));
    }

    public function lessonStartTime(StaffInstitution $institution): CarbonImmutable
    {
        return $this->timeValue((string) ($institution->lesson_start_time ?? '07:00:00')) ?? CarbonImmutable::createFromTime(7);
    }

    public function timeValue(string $time): ?CarbonImmutable
    {
        if ($time === '') {
            return null;
        }

        $normalized = strlen($time) === 5 ? $time.':00' : substr($time, 0, 8);

        return CarbonImmutable::createFromFormat('H:i:s', $normalized) ?: null;
    }

    /**
     * @param  Collection<int, array{start: CarbonImmutable, end: CarbonImmutable}>  $breaks
     */
    protected function addInstructionMinutes(CarbonImmutable $time, int $minutes, Collection $breaks): CarbonImmutable
    {
        $current = $this->movePastBreak($time, $breaks);
        $remaining = max(0, $minutes);

        while ($remaining > 0) {
            $nextBreak = $breaks->first(fn (array $break): bool => $break['end']->greaterThan($current));

            if (! $nextBreak) {
                return $current->addMinutes($remaining);
            }

            if ($current->lessThan($nextBreak['start'])) {
                $available = (int) $current->diffInMinutes($nextBreak['start']);

                if ($remaining <= $available) {
                    return $current->addMinutes($remaining);
                }

                $remaining -= $available;
            }

            $current = $nextBreak['end'];
        }

        return $current;
    }

    /**
     * @param  Collection<int, array{start: CarbonImmutable, end: CarbonImmutable}>  $breaks
     */
    protected function movePastBreak(CarbonImmutable $time, Collection $breaks): CarbonImmutable
    {
        foreach ($breaks as $break) {
            if ($time->greaterThanOrEqualTo($break['start']) && $time->lessThan($break['end'])) {
                return $break['end'];
            }
        }

        return $time;
    }
}
