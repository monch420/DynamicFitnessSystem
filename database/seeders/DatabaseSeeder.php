<?php

namespace Database\Seeders;

use App\Models\CheckIn;
use App\Models\Coach;
use App\Models\Member;
use App\Models\PricingPlan;
use App\Models\Review;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $adminPassword = config('app.admin_password');
        if (! is_string($adminPassword) || trim($adminPassword) === '') {
            throw new RuntimeException('Set ADMIN_PASSWORD before running database seeding.');
        }

        User::updateOrCreate(
            ['email' => 'admin@dynamicworkout.com'],
            ['name' => 'Admin', 'password' => Hash::make($adminPassword)]
        );

        $settings = [
            'gym_name' => 'Dynamic Workout',
            'tagline' => 'Beginner-Friendly & Complete Fitness Gym in Calabuso, Biñan',
            'address' => 'Purok 5, Izekiah Building, 2nd Floor (Right above 7-Eleven), Brgy. Santo Tomas (Calabuso), Biñan, Laguna',
            'phone' => '0917 773 2760',
            'hours' => "Mon–Fri: 7:00 AM – 10:00 PM\nSaturday: 7:00 AM – 9:00 PM\nSunday: Closed",
            'promo_enabled' => '1',
            'promo_text' => '🔥 Walk in today and claim your FREE 1-Day Pass — beginners welcome!',
            'notify_email' => 'admin@dynamicworkout.com',
            'messenger_url' => '',
            'maps_url' => 'https://www.google.com/maps/search/?api=1&query=Izekiah+Building+Santo+Tomas+Calabuso+Binan+Laguna',
        ];
        foreach ($settings as $k => $v) {
            Setting::updateOrCreate(['key' => $k], ['value' => $v]);
        }

        // Sample rates — editable in the admin panel.
        $plans = [
            ['Walk-In', 'walk_in', 100, '/ day', "Full gym access for the day\nAll machines & free weights\nBeginner orientation", 0, 1],
            ['Student Rate', 'student', 80, '/ day', "Valid school ID required\nFull gym access\nBeginner orientation", 0, 2],
            ['Monthly Unlimited', 'monthly', 800, '/ month', "Unlimited visits, open daily\nAll machines & free weights\nFree starter workout guide\nBest value for regulars", 1, 3],
            ['PT Starter (4 sessions)', 'personal_training', 1600, '/ package', "4 one-on-one coaching sessions\nCustom beginner program\nForm & technique coaching", 0, 4],
            ['PT Transform (12 sessions)', 'personal_training', 4200, '/ package', "12 one-on-one sessions\nTailored workout & habit plan\nProgress check-ins", 0, 5],
        ];
        foreach ($plans as [$n, $c, $p, $u, $f, $pop, $o]) {
            PricingPlan::updateOrCreate(['name' => $n], [
                'category' => $c, 'price' => $p, 'unit' => $u, 'features' => $f,
                'is_popular' => (bool) $pop, 'is_active' => true, 'sort_order' => $o,
            ]);
        }

        $reviews = [
            ['Mika L.', 5, 'First time ko mag-gym and the coach showed me how to use the machines. Hindi nakaka-intimidate.'],
            ['Carlo D.', 5, 'Sulit ang monthly rate, complete ang weights and machines. Easy to find, sa taas lang ng 7-Eleven.'],
            ['Jessa M.', 5, 'Friendly people, solid equipment, and may turf area for functional workouts. Beginner-friendly talaga.'],
        ];
        Review::whereIn('name', ['Sample Review 1', 'Angela R.', 'Paolo S.'])->delete();
        foreach ($reviews as [$n, $r, $b]) {
            Review::updateOrCreate(['name' => $n], ['rating' => $r, 'body' => $b, 'is_featured' => true]);
        }

        foreach ([
            ['Coach Marco', 'Strength & beginner coaching', 'Patient form coaching and a practical first-week plan for new members.', 1],
            ['Coach Ana', 'Personal training', 'Supportive one-on-one sessions focused on confidence, movement and steady progress.', 2],
        ] as [$name, $title, $bio, $order]) {
            Coach::updateOrCreate(['name' => $name], ['title' => $title, 'bio' => $bio, 'sort_order' => $order, 'is_active' => true]);
        }

        $today = Carbon::today('Asia/Manila');
        $monthly = PricingPlan::where('category', 'monthly')->first();
        $demoMembers = [
            ['DWF0001001', 'Alyssa Reyes', '0917 555 0134', 30],
            ['DWF0001002', 'Miguel Santos', '0928 555 0276', 2],
            ['DWF0001003', 'Trisha Mendoza', '0998 555 0421', 5],
            ['DWF0001004', 'Noah Garcia', '0916 555 0688', -3],
        ];
        foreach ($demoMembers as [$code, $name, $contact, $daysRemaining]) {
            $expiry = $today->copy()->addDays($daysRemaining);
            $start = $expiry->copy()->subDays(30);
            $member = Member::updateOrCreate(['member_code' => $code], [
                'name' => $name,
                'contact' => $contact,
                'pricing_plan_id' => $monthly?->id,
                'start_date' => $start,
                'expires_at' => $expiry,
                'amount_paid' => $monthly?->price ?? 800,
                'payment_method' => 'GCash',
                'notes' => 'Demo record — replace with the member’s actual details.',
            ]);
            $payment = $member->payments()->firstOrNew([
                'starts_on' => $start->toDateString(),
                'expires_at' => $expiry->toDateString(),
            ]);
            $payment->fill([
                'pricing_plan_id' => $monthly?->id,
                'amount_paid' => $monthly?->price ?? 800,
                'payment_method' => 'GCash',
                'notes' => 'Seeded demo payment.',
            ]);
            $payment->created_at = $start->copy()->startOfDay()->utc();
            $payment->save();
        }

        foreach ([
            ['Walk-in guest', 'walk_in', 100, '09:15:00'],
            ['Student guest', 'student', 80, '11:40:00'],
            ['Alyssa Reyes', 'member', 0, '14:05:00'],
        ] as [$visitor, $type, $amount, $time]) {
            $memberId = $type === 'member' ? Member::where('member_code', 'DWF0001001')->value('id') : null;
            $checkedInAt = $today->copy()->setTimeFromTimeString($time)->utc();
            $existingCheckIn = CheckIn::where('visitor_name', $visitor)
                ->where('type', $type)
                ->whereBetween('checked_in_at', [$today->copy()->startOfDay()->utc(), $today->copy()->endOfDay()->utc()])
                ->first();
            $checkInData = [
                'member_id' => $memberId,
                'amount_paid' => $amount,
                'checked_in_at' => $checkedInAt,
            ];
            if ($existingCheckIn) {
                $existingCheckIn->update($checkInData);
            } else {
                CheckIn::create($checkInData + ['visitor_name' => $visitor, 'type' => $type]);
            }
        }
    }
}
