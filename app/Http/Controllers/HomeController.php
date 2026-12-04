<?php

namespace App\Http\Controllers;

use App\Models\Coach;
use App\Models\Inquiry;
use App\Models\PricingPlan;
use App\Models\Review;
use App\Models\Setting;
use Carbon\Carbon;

class HomeController extends Controller
{
    private const DAY_NAMES = [
        0 => 'Sunday',
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
    ];

    public function index()
    {
        $settings = Setting::all_kv();
        $hours = (string) ($settings['hours'] ?? '');
        $weeklySchedule = $this->schedule($hours);
        $now = Carbon::now('Asia/Manila');
        [$isOpen, $openingStatus] = $this->openingStatus($weeklySchedule, $now);
        $hoursLines = array_values(array_filter(
            preg_split('/\r\n|\r|\n/', $hours),
            fn ($line) => trim($line) !== ''
        ));
        $scheduleDisplay = [];

        foreach (self::DAY_NAMES as $day => $name) {
            $times = $weeklySchedule[$day];
            $scheduleDisplay[] = [
                'index' => $day,
                'name' => $name,
                'hours' => $times
                    ? $this->formatMinutes($times[0]).' – '.$this->formatMinutes($times[1])
                    : 'Closed',
            ];
        }

        return view('welcome', [
            's' => $settings,
            'plans' => PricingPlan::where('is_active', true)->orderBy('sort_order')->get(),
            'reviews' => Review::where('is_featured', true)->latest()->take(3)->get(),
            'goals' => Inquiry::GOALS,
            'coaches' => Coach::where('is_active', true)->orderBy('sort_order')->get(),
            'ratingAverage' => round(Review::where('is_featured', true)->avg('rating') ?: 0, 1),
            'openingStatus' => $openingStatus,
            'isOpen' => $isOpen,
            'weeklySchedule' => $weeklySchedule,
            'scheduleDisplay' => $scheduleDisplay,
            'hoursLines' => $hoursLines,
        ]);
    }

    private function schedule(string $hours): array
    {
        $schedule = array_fill(0, 7, null);
        $timeRangePattern = '/(?<!\d)(\d{1,2})\s*(?::\s*(\d{2}))?\s*([ap])\.?\s*m\.?\s*-\s*(\d{1,2})\s*(?::\s*(\d{2}))?\s*([ap])\.?\s*m\.?(?![a-z])/i';

        foreach (preg_split('/\r\n|\r|\n/', $hours) as $line) {
            $line = str_replace(['–', '—'], '-', trim($line));
            if ($line === '') {
                continue;
            }

            if (preg_match($timeRangePattern, $line, $match, PREG_OFFSET_CAPTURE)) {
                $start = $this->timeInMinutes($match[1][0], $match[2][0], $match[3][0]);
                $end = $this->timeInMinutes($match[4][0], $match[5][0], $match[6][0]);

                if ($start === null || $end === null) {
                    continue;
                }

                $label = trim(substr($line, 0, $match[0][1]), " \t\n\r\0\x0B:");
                $days = $this->daysInLabel($label);
                if ($days === []) {
                    $days = array_keys(self::DAY_NAMES);
                }

                foreach ($days as $day) {
                    $schedule[$day] = [$start, $end];
                }

                continue;
            }

            if (! preg_match('/\bclosed\b/i', $line, $closed, PREG_OFFSET_CAPTURE)) {
                continue;
            }

            $label = trim(substr($line, 0, $closed[0][1]), " \t\n\r\0\x0B:-");
            $days = $this->daysInLabel($label);
            foreach ($days === [] ? array_keys(self::DAY_NAMES) : $days as $day) {
                $schedule[$day] = null;
            }
        }

        return $schedule;
    }

    private function daysInLabel(string $label): array
    {
        preg_match_all(
            '/\b(Monday|Mon|Tuesday|Tue|Wednesday|Wed|Thursday|Thurs|Thur|Thu|Friday|Fri|Saturday|Sat|Sunday|Sun)\b/i',
            $label,
            $matches,
            PREG_OFFSET_CAPTURE
        );

        $days = array_map(function ($match) {
            return [
                'day' => [
                    'sun' => 0,
                    'mon' => 1,
                    'tue' => 2,
                    'wed' => 3,
                    'thu' => 4,
                    'fri' => 5,
                    'sat' => 6,
                ][strtolower(substr($match[0], 0, 3))],
                'start' => $match[1],
                'end' => $match[1] + strlen($match[0]),
            ];
        }, $matches[0]);

        if (count($days) === 2
            && preg_match('/^\s*-\s*$/', substr($label, $days[0]['end'], $days[1]['start'] - $days[0]['end']))) {
            $range = [];
            $day = $days[0]['day'];

            do {
                $range[] = $day;
                $day = ($day + 1) % 7;
            } while ($day !== $days[1]['day']);

            $range[] = $days[1]['day'];

            return $range;
        }

        return array_values(array_unique(array_column($days, 'day')));
    }

    private function timeInMinutes(string $hour, string $minute, string $period): ?int
    {
        $hour = (int) $hour;
        $minute = $minute === '' ? 0 : (int) $minute;

        if ($hour < 1 || $hour > 12 || $minute > 59) {
            return null;
        }

        $hour = ($hour % 12) + (strtolower($period) === 'p' ? 12 : 0);

        return $hour * 60 + $minute;
    }

    private function openingStatus(array $schedule, Carbon $now): array
    {
        $now = $now->copy()->setTimezone('Asia/Manila');
        $today = $now->dayOfWeek;
        $minute = ((int) $now->format('G')) * 60 + (int) $now->format('i');
        $todayHours = $schedule[$today] ?? null;
        $closingMinute = null;

        if ($todayHours && $todayHours[0] < $todayHours[1]
            && $minute >= $todayHours[0] && $minute < $todayHours[1]) {
            $closingMinute = $todayHours[1];
        } elseif ($todayHours && $todayHours[0] > $todayHours[1] && $minute >= $todayHours[0]) {
            $closingMinute = $todayHours[1];
        } else {
            $yesterdayHours = $schedule[($today + 6) % 7] ?? null;
            if ($yesterdayHours && $yesterdayHours[0] > $yesterdayHours[1] && $minute < $yesterdayHours[1]) {
                $closingMinute = $yesterdayHours[1];
            }
        }

        if ($closingMinute !== null) {
            return [true, 'OPEN NOW · Closes '.$this->formatMinutes($closingMinute)];
        }

        for ($offset = 0; $offset <= 7; $offset++) {
            $day = ($today + $offset) % 7;
            $dayHours = $schedule[$day] ?? null;

            if (! $dayHours || ($offset === 0 && $dayHours[0] <= $minute)) {
                continue;
            }

            $when = $this->formatMinutes($dayHours[0]);
            if ($offset > 0) {
                $when = Carbon::instance($now)->addDays($offset)->format('D').' '.$when;
            }

            return [false, 'CLOSED · Opens '.$when];
        }

        return [false, 'CLOSED · Opening hours unavailable'];
    }

    private function formatMinutes(int $minutes): string
    {
        $minutes %= 1440;
        $hour = intdiv($minutes, 60);
        $period = $hour < 12 ? 'AM' : 'PM';
        $hour = $hour % 12 ?: 12;

        return $hour.':'.str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT).' '.$period;
    }
}
