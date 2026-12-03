<?php

namespace Tests\Feature;

use App\Models\CheckIn;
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
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.kiosk'))->assertRedirect(route('login'));
        $admin = User::factory()->create(['email' => 'staff@example.com', 'password' => bcrypt('secret123')]);

        $this->post(route('login.attempt'), ['email' => $admin->email, 'password' => 'secret123'])
            ->assertRedirect(route('admin.kiosk'));
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Today at Dynamic.');
        $this->get(route('admin.kiosk'))->assertRedirect(route('kiosk.show'));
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
        $this->actingAs(User::factory()->create());
        $this->monthlyPlan();

        foreach (['overview', 'front-desk', 'members', 'alerts', 'inquiries', 'rates', 'reviews', 'settings'] as $tab) {
            $this->get(route('admin.dashboard', ['tab' => $tab]))->assertOk();
        }
        $this->get(route('kiosk.show'))->assertOk()->assertSee('Unlock kiosk')->assertDontSee('Staff Dashboard');
    }

    public function test_kiosk_unlock_clears_admin_login_and_does_not_grant_admin_access(): void
    {
        config(['kiosk.pin' => 'desk-pin-92814']);
        $this->actingAs(User::factory()->create());

        $this->get(route('kiosk.show'))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('Unlock kiosk');
        $this->assertGuest();

        $this->actingAs(User::factory()->create());
        $this->post(route('kiosk.unlock'), ['pin' => 'desk-pin-92814'])
            ->assertRedirect(route('kiosk.show'));

        $this->assertGuest();
        $this->get(route('kiosk.show'))->assertOk()->assertSee('Start scanner')->assertDontSee('Staff Dashboard');
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_kiosk_actions_are_denied_without_kiosk_access(): void
    {
        config(['kiosk.pin' => 'desk-pin-92814']);

        $this->postJson(route('kiosk.visitor-check-in'), ['type' => 'walk_in'])
            ->assertForbidden();
        $this->assertSame(0, CheckIn::count());
    }

    public function test_rotating_the_kiosk_pin_invalidates_existing_kiosk_access(): void
    {
        config(['kiosk.pin' => 'desk-pin-92814']);
        $this->post(route('kiosk.unlock'), ['pin' => 'desk-pin-92814'])->assertRedirect(route('kiosk.show'));

        config(['kiosk.pin' => 'new-desk-pin-38159']);
        $this->postJson(route('kiosk.visitor-check-in'), ['type' => 'walk_in'])->assertForbidden();
        $this->assertSame(0, CheckIn::count());
    }

    public function test_kiosk_scans_allow_active_members_and_warn_for_expiring_members(): void
    {
        config(['kiosk.pin' => 'desk-pin-92814']);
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
        $this->post(route('kiosk.unlock'), ['pin' => 'desk-pin-92814'])->assertRedirect(route('kiosk.show'));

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
        config(['kiosk.pin' => 'desk-pin-92814']);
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
        $this->post(route('kiosk.unlock'), ['pin' => 'desk-pin-92814'])->assertRedirect(route('kiosk.show'));

        $this->postJson(route('kiosk.member-check-in'), ['member_code' => $expired->member_code])
            ->assertUnprocessable()
            ->assertJsonPath('state', 'expired')
            ->assertJsonPath('member_name', 'Expired Member');
        $this->assertSame(0, CheckIn::count());
    }

    public function test_kiosk_visitor_quick_actions_log_the_existing_rates(): void
    {
        config(['kiosk.pin' => 'desk-pin-92814']);
        $this->post(route('kiosk.unlock'), ['pin' => 'desk-pin-92814'])->assertRedirect(route('kiosk.show'));

        foreach ([
            ['type' => 'walk_in', 'amount_paid' => 100],
            ['type' => 'student', 'amount_paid' => 80],
            ['type' => 'free_pass', 'amount_paid' => 0],
        ] as $visit) {
            $this->postJson(route('kiosk.visitor-check-in'), $visit)
                ->assertOk()
                ->assertJsonPath('state', 'success');
        }

        $this->assertDatabaseCount('check_ins', 3);
        $this->assertDatabaseHas('check_ins', ['type' => 'walk_in', 'amount_paid' => 100]);
        $this->assertDatabaseHas('check_ins', ['type' => 'student', 'amount_paid' => 80]);
        $this->assertDatabaseHas('check_ins', ['type' => 'free_pass', 'amount_paid' => 0]);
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
        $this->post(route('admin.check-ins.store'), ['type' => 'student', 'visitor_name' => 'Student Guest'])
            ->assertRedirect(route('admin.dashboard', ['tab' => 'front-desk']));
        $this->assertDatabaseHas('check_ins', ['visitor_name' => 'Student Guest', 'type' => 'student', 'amount_paid' => 80]);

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
        $this->assertSame(2, CheckIn::count());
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

        $this->get(route('home'))->assertOk()->assertSee($plan->name)->assertSee('Claim your day pass');
    }

    public function test_public_open_status_uses_manila_hours_and_finds_the_next_opening(): void
    {
        Setting::put('hours', "Mon–Fri: 7:00 AM – 10:00 PM\nSaturday: 7:00 AM – 9:00 PM\nSunday: Closed");
        $previousTime = Carbon::getTestNow();
        try {
            Carbon::setTestNow(Carbon::parse('2026-12-03 15:27:00', 'Asia/Manila'));
            $this->get(route('home'))->assertOk()->assertSee('OPEN NOW');

            Carbon::setTestNow(Carbon::parse('2026-12-03 22:00:00', 'Asia/Manila'));
            $this->get(route('home'))->assertOk()->assertSee('CLOSED · Opens 7:00 AM');

            Carbon::setTestNow(Carbon::parse('2026-12-06 23:00:00', 'Asia/Manila'));
            $this->get(route('home'))->assertOk()->assertSee('CLOSED · Opens 7:00 AM');
        } finally {
            Carbon::setTestNow($previousTime);
        }
    }
}
