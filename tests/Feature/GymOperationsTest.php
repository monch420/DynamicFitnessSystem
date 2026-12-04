<?php

namespace Tests\Feature;

use App\Models\CheckIn;
use App\Models\Coach;
use App\Models\Inquiry;
use App\Models\Member;
use App\Models\MemberPayment;
use App\Models\PricingPlan;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class GymOperationsTest extends TestCase
{
    use RefreshDatabase;

    private function monthlyPlan(): PricingPlan
    {
        return PricingPlan::create([
            'name' => 'Monthly Unlimited',
            'category' => 'monthly',
            'price' => 800,
            'unit' => '/ month',
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    private function enterKiosk(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post(route('admin.kiosk.enter'))->assertRedirect(route('kiosk.show'));
    }

    public function test_public_inquiry_submission_records_selected_plan_and_keeps_sms_payload(): void
    {
        Mail::fake();
        Setting::put('notify_email', '');
        Setting::put('gym_name', 'Dynamic Workout');
        Setting::put('phone', '0917 773 2760');
        $plan = $this->monthlyPlan();

        $response = $this->postJson(route('inquiries.store'), [
            'full_name' => 'Jamie Test',
            'contact' => '09171234567',
            'goal' => 'General Fitness',
            'pricing_plan_id' => $plan->id,
        ]);

        $response->assertOk()->assertJsonPath('ok', true)->assertJsonPath('name', 'Jamie Test');
        $this->assertDatabaseHas('inquiries', ['full_name' => 'Jamie Test', 'pricing_plan_id' => $plan->id]);
        $this->assertStringStartsWith('sms:', $response->json('sms'));
    }

    public function test_admin_authentication_protects_operations_dashboard(): void
    {
        config(['app.admin_auth_enabled' => true]);
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $admin = User::factory()->create(['email' => 'staff@example.com', 'password' => bcrypt('secret123')]);

        $this->post(route('login.attempt'), ['email' => $admin->email, 'password' => 'secret123'])
            ->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Today at Dynamic.');
        $this->post(route('admin.kiosk.enter'))->assertRedirect(route('kiosk.show'));
        $this->assertGuest();
    }

    public function test_database_seeder_requires_an_admin_password(): void
    {
        config(['app.admin_password' => null]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Set ADMIN_PASSWORD before running database seeding.');

        (new DatabaseSeeder)->run();
    }

    public function test_admin_user_seeder_updates_existing_password_from_config(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@dynamicworkout.com',
            'password' => Hash::make('old-password'),
        ]);
        config(['app.admin_password' => 'new-test-password']);

        (new AdminUserSeeder)->run();

        $this->assertDatabaseCount('users', 1);
        $this->assertTrue(Hash::check('new-test-password', $admin->fresh()->password));
    }

    public function test_all_admin_operations_tabs_render(): void
    {
        config(['app.admin_auth_enabled' => true]);
        $this->actingAs(User::factory()->create());
        $this->monthlyPlan();

        foreach (['overview', 'front-desk', 'members', 'alerts', 'inquiries', 'rates', 'coaches', 'reviews', 'settings'] as $tab) {
            $this->get(route('admin.dashboard', ['tab' => $tab]))->assertOk();
        }
        $this->get(route('admin.dashboard', ['tab' => 'settings']))
            ->assertDontSee('kiosk_pin')
            ->assertDontSee('Kiosk PIN');
        $this->get(route('kiosk.show'))
            ->assertOk()
            ->assertSee('Kiosk is locked.')
            ->assertSee('Sign in to the Admin Dashboard and tap')
            ->assertDontSee('Start scanner')
            ->assertDontSee('Kiosk PIN');
    }

    public function test_admin_can_manage_homepage_coaches_and_active_profiles_are_sorted(): void
    {
        config(['app.admin_auth_enabled' => true]);
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.dashboard', ['tab' => 'coaches']))
            ->assertOk()
            ->assertSee('Add Coach')
            ->assertSee('Active coaches appear on the homepage in sort order.');

        $this->post(route('admin.coaches.store'), [
            'name' => 'Coach Order First Test',
            'title' => 'Strength coaching',
            'bio' => 'First coach profile.',
            'sort_order' => 5,
        ])->assertRedirect(route('admin.dashboard', ['tab' => 'coaches']));
        $first = Coach::where('name', 'Coach Order First Test')->firstOrFail();
        $this->assertTrue($first->is_active);

        $this->post(route('admin.coaches.store'), [
            'name' => 'Coach Order Second Test',
            'title' => 'Beginner coaching',
            'bio' => 'Second coach profile.',
            'sort_order' => 1,
            'is_active' => '1',
        ])->assertRedirect(route('admin.dashboard', ['tab' => 'coaches']));
        $second = Coach::where('name', 'Coach Order Second Test')->firstOrFail();

        $homepage = $this->get(route('home'))->assertOk()->getContent();
        $firstPosition = strpos($homepage, 'Coach Order First Test');
        $secondPosition = strpos($homepage, 'Coach Order Second Test');
        $this->assertNotFalse($firstPosition);
        $this->assertNotFalse($secondPosition);
        $this->assertLessThan($firstPosition, $secondPosition);

        $this->put(route('admin.coaches.update', $first), [
            'name' => 'Coach Updated First Test',
            'title' => 'Updated strength coaching',
            'bio' => 'Updated coach profile.',
            'sort_order' => 0,
        ])->assertRedirect(route('admin.dashboard', ['tab' => 'coaches']));
        $this->assertDatabaseHas('coaches', [
            'id' => $first->id,
            'name' => 'Coach Updated First Test',
            'sort_order' => 0,
            'is_active' => false,
        ]);
        $this->get(route('home'))
            ->assertDontSee('Coach Updated First Test')
            ->assertSee('Coach Order Second Test');

        $this->put(route('admin.coaches.update', $first), [
            'name' => 'Coach Updated First Test',
            'title' => 'Updated strength coaching',
            'bio' => 'Updated coach profile.',
            'sort_order' => 0,
            'is_active' => '1',
        ])->assertRedirect(route('admin.dashboard', ['tab' => 'coaches']));

        $homepage = $this->get(route('home'))->assertOk()->getContent();
        $firstPosition = strpos($homepage, 'Coach Updated First Test');
        $secondPosition = strpos($homepage, 'Coach Order Second Test');
        $this->assertNotFalse($firstPosition);
        $this->assertNotFalse($secondPosition);
        $this->assertLessThan($secondPosition, $firstPosition);

        $this->delete(route('admin.coaches.destroy', $second))
            ->assertRedirect(route('admin.dashboard', ['tab' => 'coaches']));
        $this->assertDatabaseMissing('coaches', ['id' => $second->id]);
        $this->get(route('home'))->assertDontSee('Coach Order Second Test');
    }

    public function test_entering_kiosk_logs_out_admin_and_opens_qr_scanner(): void
    {
        config(['app.admin_auth_enabled' => true]);
        $this->actingAs(User::factory()->create());
        $this->post(route('admin.kiosk.enter'))
            ->assertRedirect(route('kiosk.show'));

        $this->assertGuest();
        $this->assertSame(true, session('kiosk_active'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('kiosk.show'))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('Start scanner')
            ->assertSee('data-kiosk', false)
            ->assertSee('Fullscreen')
            ->assertDontSee('PIN')
            ->assertDontSee('Unlock')
            ->assertDontSee('Lock kiosk')
            ->assertDontSee('Back to Admin')
            ->assertDontSee('Enter Kiosk')
            ->assertDontSee('Manual member code')
            ->assertDontSee('manualMemberForm')
            ->assertDontSee('data-visitor-type', false)
            ->assertDontSee('visitorName')
            ->assertDontSee('Day passes')
            ->assertDontSee('Walk-In')
            ->assertDontSee('Student')
            ->assertDontSee('href="'.route('home').'"', false)
            ->assertDontSee('/admin/dashboard')
            ->assertDontSee('<a ', false);
    }

    public function test_admin_login_revokes_the_previous_kiosk_session(): void
    {
        config(['app.admin_auth_enabled' => true]);
        $admin = User::factory()->create([
            'email' => 'kiosk-owner@example.test',
            'password' => bcrypt('secure-password'),
        ]);
        $this->actingAs($admin);
        $this->post(route('admin.kiosk.enter'))->assertRedirect(route('kiosk.show'));
        $this->assertGuest();

        $this->post(route('login.attempt'), [
            'email' => $admin->email,
            'password' => 'secure-password',
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->postJson(route('kiosk.member-check-in'), ['member_code' => 'DWF0001001'])
            ->assertForbidden();
    }

    public function test_admin_preview_is_open_by_default_and_enter_kiosk_still_authorizes_check_ins(): void
    {
        config(['app.admin_auth_enabled' => false]);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Owner Preview');
        $this->get(route('login'))->assertRedirect(route('admin.dashboard'));
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('admin.dashboard').'"', false)
            ->assertSee('Admin Dashboard');

        $this->post(route('admin.kiosk.enter'))->assertRedirect(route('kiosk.show'));
        $this->get(route('kiosk.show'))
            ->assertOk()
            ->assertSee('Start scanner')
            ->assertSee('data-kiosk', false);
        $this->postJson(route('kiosk.member-check-in'), ['member_code' => 'DOESNOTEXIST'])
            ->assertNotFound()
            ->assertJsonPath('state', 'not_found');
    }

    public function test_kiosk_actions_are_denied_without_kiosk_access(): void
    {
        $this->get(route('kiosk.show'))->assertSee('Kiosk is locked.');
        $this->postJson(route('kiosk.member-check-in'), ['member_code' => 'DWF0001001'])
            ->assertForbidden();
        $this->postJson('/kiosk/check-ins/visitor', ['type' => 'walk_in'])
            ->assertNotFound();
        $this->assertSame(0, CheckIn::count());
    }

    public function test_kiosk_scans_allow_active_members_and_warn_for_expiring_members(): void
    {
        $today = Carbon::today('Asia/Manila');
        $active = Member::create([
            'name' => 'Active Member',
            'contact' => '09170000001',
            'member_code' => 'DWFVALID01',
            'start_date' => $today->copy()->subDays(10),
            'expires_at' => $today->copy()->addDays(10),
            'amount_paid' => 800,
            'payment_method' => 'Cash',
        ]);
        $expiring = Member::create([
            'name' => 'Expiring Member',
            'contact' => '09170000002',
            'member_code' => 'DWFVALID02',
            'start_date' => $today->copy()->subDays(27),
            'expires_at' => $today->copy()->addDays(3),
            'amount_paid' => 800,
            'payment_method' => 'Cash',
        ]);
        $this->enterKiosk();

        $this->postJson(route('kiosk.member-check-in'), ['member_code' => strtolower($active->member_code)])
            ->assertOk()
            ->assertJsonPath('state', 'success')
            ->assertJsonPath('member_name', 'Active Member')
            ->assertJsonMissingPath('contact')
            ->assertJsonMissingPath('member_code');
        $this->postJson(route('kiosk.member-check-in'), ['member_code' => $expiring->member_code])
            ->assertOk()
            ->assertJsonPath('state', 'warning')
            ->assertJsonPath('days_until_expiry', 3)
            ->assertJsonPath('member_name', 'Expiring Member');

        $this->assertDatabaseCount('check_ins', 2);
        $this->assertDatabaseHas('check_ins', ['member_id' => $active->id, 'type' => 'member', 'amount_paid' => 0]);
        $this->assertDatabaseHas('check_ins', ['member_id' => $expiring->id, 'type' => 'member', 'amount_paid' => 0]);
    }

    public function test_kiosk_rejects_expired_member_scans_without_logging_a_check_in(): void
    {
        $today = Carbon::today('Asia/Manila');
        $expired = Member::create([
            'name' => 'Expired Member',
            'contact' => '09170000003',
            'member_code' => 'DWFEXPIRED03',
            'start_date' => $today->copy()->subDays(40),
            'expires_at' => $today->copy()->subDay(),
            'amount_paid' => 800,
            'payment_method' => 'Cash',
        ]);
        $this->enterKiosk();

        $this->postJson(route('kiosk.member-check-in'), ['member_code' => $expired->member_code])
            ->assertUnprocessable()
            ->assertJsonPath('state', 'expired')
            ->assertJsonPath('member_name', 'Expired Member');
        $this->assertSame(0, CheckIn::count());
    }

    public function test_member_creation_and_renewal_record_payment_and_extend_expiry(): void
    {
        $admin = User::factory()->create();
        $plan = $this->monthlyPlan();
        $this->actingAs($admin);

        $this->post(route('admin.members.store'), [
            'name' => 'Taylor Member',
            'contact' => '09170000000',
            'pricing_plan_id' => $plan->id,
            'start_date' => '2026-01-01',
            'expires_at' => '2026-01-31',
            'amount_paid' => 800,
            'payment_method' => 'GCash',
        ])->assertRedirect(route('admin.dashboard', ['tab' => 'members']));

        $member = Member::where('contact', '09170000000')->firstOrFail();
        $this->assertSame(1, MemberPayment::where('member_id', $member->id)->count());

        Carbon::setTestNow(Carbon::parse('2026-02-02 10:00:00', 'Asia/Manila'));
        $this->post(route('admin.members.renew', $member), [
            'pricing_plan_id' => $plan->id,
            'amount_paid' => 800,
            'payment_method' => 'Cash',
        ])->assertRedirect(route('admin.dashboard', ['tab' => 'members']));

        $renewed = $member->fresh();
        $this->assertSame('2026-02-02', $renewed->start_date->toDateString());
        $this->assertSame('2026-03-04', $renewed->expires_at->toDateString());
        $this->assertSame(2, MemberPayment::where('member_id', $member->id)->count());
        Carbon::setTestNow();
    }

    public function test_check_in_logs_paid_visitors_and_rejects_expired_members(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get(route('admin.dashboard', ['tab' => 'front-desk']))
            ->assertOk()
            ->assertSee('Enter Kiosk')
            ->assertSee('Walk-In · ₱100')
            ->assertSee('Student · ₱80')
            ->assertSee('1-Day Free Pass')
            ->assertSee('Member code');

        $this->post(route('admin.check-ins.store'), ['type' => 'student', 'visitor_name' => 'Student Guest'])
            ->assertRedirect(route('admin.dashboard', ['tab' => 'front-desk']));
        $this->assertDatabaseHas('check_ins', ['visitor_name' => 'Student Guest', 'type' => 'student', 'amount_paid' => 80]);
        $this->post(route('admin.check-ins.store'), ['type' => 'walk_in', 'visitor_name' => 'Walk-in Guest'])
            ->assertRedirect(route('admin.dashboard', ['tab' => 'front-desk']));
        $this->post(route('admin.check-ins.store'), ['type' => 'free_pass', 'visitor_name' => 'Pass Guest'])
            ->assertRedirect(route('admin.dashboard', ['tab' => 'front-desk']));

        $active = Member::create([
            'name' => 'Expiring Member',
            'contact' => '09172222222',
            'member_code' => 'DWFEXPIRING',
            'start_date' => Carbon::today()->subDays(27),
            'expires_at' => Carbon::today()->addDays(3),
            'amount_paid' => 800,
            'payment_method' => 'GCash',
        ]);
        $this->post(route('admin.check-ins.store'), ['type' => 'member', 'member_code' => $active->member_code])
            ->assertRedirect(route('admin.dashboard', ['tab' => 'front-desk']))
            ->assertSessionHas('success', 'Expiring Member checked in. Membership expires in 3 day(s).');

        $expired = Member::create([
            'name' => 'Expired Member',
            'contact' => '09171111111',
            'member_code' => 'DWFEXPIRED',
            'start_date' => Carbon::today()->subDays(40),
            'expires_at' => Carbon::today()->subDay(),
            'amount_paid' => 800,
            'payment_method' => 'Cash',
        ]);
        $this->post(route('admin.check-ins.store'), ['type' => 'member', 'member_code' => $expired->member_code])
            ->assertSessionHasErrors('member_code');
        $this->assertSame(4, CheckIn::count());
        $this->assertDatabaseHas('check_ins', ['visitor_name' => 'Walk-in Guest', 'type' => 'walk_in', 'amount_paid' => 100]);
        $this->assertDatabaseHas('check_ins', ['visitor_name' => 'Pass Guest', 'type' => 'free_pass', 'amount_paid' => 0]);
    }

    public function test_inquiry_can_be_converted_to_a_paid_monthly_member(): void
    {
        $this->actingAs(User::factory()->create());
        $plan = $this->monthlyPlan();
        $inquiry = Inquiry::create([
            'full_name' => 'Converted Lead',
            'contact' => '09173334444',
            'goal' => 'General Fitness',
            'status' => 'Enrolled',
        ]);

        $this->post(route('admin.inquiries.convert', $inquiry))
            ->assertRedirect(route('admin.dashboard', ['tab' => 'members']));

        $member = Member::where('contact', '09173334444')->firstOrFail();
        $this->assertDatabaseHas('inquiries', ['id' => $inquiry->id, 'member_id' => $member->id, 'status' => 'Enrolled']);
        $this->assertDatabaseHas('member_payments', ['member_id' => $member->id, 'pricing_plan_id' => $plan->id, 'amount_paid' => 800]);
    }

    public function test_public_rates_render_active_pricing_plans(): void
    {
        $plan = $this->monthlyPlan();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee($plan->name)
            ->assertSee('Claim your day pass')
            ->assertSee('id="claimTitle"', false)
            ->assertSee('id="claimSubtitle"', false)
            ->assertSee('id="selectedPlanPrice"', false)
            ->assertSee('data-plan-price="800"', false)
            ->assertSee('data-plan-unit="/ month"', false);
    }

    public function test_public_open_status_uses_manila_hours_and_finds_the_next_opening(): void
    {
        $previousTime = Carbon::getTestNow();
        try {
            Carbon::setTestNow(Carbon::parse('2026-12-03 00:00:00', 'UTC'));
            foreach ([
                'Mon–Fri: 7:00 AM – 10:00 PM',
                'Monday–Friday: 7 AM - 10 PM',
                'Mon - Sat: 7:00AM-10:00PM',
                '7:00 AM – 10:00 PM',
            ] as $hours) {
                Setting::put('hours', $hours);
                $this->get(route('home'))
                    ->assertOk()
                    ->assertSee('OPEN NOW · Closes 10:00 PM')
                    ->assertSee('weeklySchedule')
                    ->assertSee($hours);
            }

            Setting::put('hours', "Sunday: Closed\nMonday–Friday: 7 AM - 10 PM\nSaturday: Closed");
            Carbon::setTestNow(Carbon::parse('2026-12-06 15:00:00', 'UTC'));
            $this->get(route('home'))
                ->assertOk()
                ->assertSee('CLOSED · Opens Mon 7:00 AM')
                ->assertSee('Sunday')
                ->assertSee('Closed');
        } finally {
            Carbon::setTestNow($previousTime);
        }
    }
}
