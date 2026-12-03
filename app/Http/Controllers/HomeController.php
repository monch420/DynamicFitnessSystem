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
    public function index()
    {
        $settings = Setting::all_kv();
        $now = Carbon::now('Asia/Manila');
        $open = false;
        $nextOpening = '7:00 AM';
        $schedule = $this->schedule($settings['hours'] ?? '');
        for ($offset = 0; $offset <= 7; $offset++) {
            $date = $now->copy()->startOfDay()->addDays($offset);
            $hours = $schedule[$date->dayOfWeek] ?? null;
            if (! $hours) {
                continue;
            }
            $opensAt = $date->copy()->setTimeFromTimeString(Carbon::parse($hours[0])->format('H:i:s'));
            $closesAt = $date->copy()->setTimeFromTimeString(Carbon::parse($hours[1])->format('H:i:s'));
            if ($offset === 0 && $now->gte($opensAt) && $now->lt($closesAt)) {
                $open = true;
                break;
            }
            if ($opensAt->gt($now)) {
                $nextOpening = $opensAt->format('g:i A');
                break;
            }
        }

        return view('welcome', [
            's' => $settings,
            'plans' => PricingPlan::where('is_active', true)->orderBy('sort_order')->get(),
            'reviews' => Review::where('is_featured', true)->latest()->take(3)->get(),
            'goals' => Inquiry::GOALS,
            'coaches' => Coach::where('is_active', true)->orderBy('sort_order')->get(),
            'ratingAverage' => round(Review::where('is_featured', true)->avg('rating') ?: 0, 1),
            'openingStatus' => $open ? 'OPEN NOW' : 'CLOSED · Opens '.$nextOpening,
        ]);
    }

    private function schedule(string $hours): array
    {
        $schedule = [];
        $days = ['Mon' => 1, 'Tue' => 2, 'Wed' => 3, 'Thu' => 4, 'Fri' => 5, 'Saturday' => 6, 'Sunday' => 0];
        foreach (preg_split('/\r\n|\r|\n/', $hours) as $line) {
            if (! preg_match('/^([^:]+):\s*(.+)$/', trim($line), $parts)
                || ! preg_match('/(\d{1,2}:\d{2}\s*[AP]M)\s*(?:–|-)\s*(\d{1,2}:\d{2}\s*[AP]M)/i', $parts[2], $times)) {
                continue;
            }
            $label = trim($parts[1]);
            if (preg_match('/^(Mon|Tue|Wed|Thu|Fri)\s*(?:–|-)\s*(Mon|Tue|Wed|Thu|Fri)$/i', $label, $range)) {
                $startDay = ['Mon' => 1, 'Tue' => 2, 'Wed' => 3, 'Thu' => 4, 'Fri' => 5][ucfirst(strtolower($range[1]))] ?? 1;
                $endDay = ['Mon' => 1, 'Tue' => 2, 'Wed' => 3, 'Thu' => 4, 'Fri' => 5][ucfirst(strtolower($range[2]))] ?? 5;
                for ($day = $startDay; $day <= $endDay; $day++) {
                    $schedule[$day] = [$times[1], $times[2]];
                }

                continue;
            }
            $key = ucfirst(strtolower($label));
            if (isset($days[$key])) {
                $schedule[$days[$key]] = [$times[1], $times[2]];
            }
        }

        return $schedule;
    }
}
