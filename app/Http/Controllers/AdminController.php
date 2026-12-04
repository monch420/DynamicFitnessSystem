<?php

namespace App\Http\Controllers;

use App\Models\CheckIn;
use App\Models\Coach;
use App\Models\Inquiry;
use App\Models\Member;
use App\Models\MemberPayment;
use App\Models\PricingPlan;
use App\Models\Review;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function dashboard(Request $request)
    {
        $tab = $request->query('tab', 'overview');
        $status = $request->query('status');
        $q = trim((string) $request->query('q', ''));
        $memberFilter = $request->query('member_filter', 'all');
        $memberQuery = trim((string) $request->query('member_q', ''));
        $today = Carbon::today('Asia/Manila');

        $inquiries = Inquiry::query()
            ->when(in_array($status, Inquiry::STATUSES), fn ($x) => $x->where('status', $status))
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('full_name', 'like', "%$q%")->orWhere('contact', 'like', "%$q%")))
            ->latest()->paginate(15)->withQueryString();

        $members = Member::with('plan')
            ->when($memberQuery !== '', fn ($x) => $x->where(fn ($w) => $w->where('name', 'like', "%$memberQuery%")->orWhere('contact', 'like', "%$memberQuery%")->orWhere('member_code', 'like', "%$memberQuery%")))
            ->when($memberFilter === 'active', fn ($x) => $x->whereDate('expires_at', '>=', $today->copy()->addDays(6)))
            ->when($memberFilter === 'expiring', fn ($x) => $x->whereBetween('expires_at', [$today->toDateString(), $today->copy()->addDays(5)->toDateString()]))
            ->when($memberFilter === 'expired', fn ($x) => $x->whereDate('expires_at', '<', $today))
            ->latest()->paginate(15, ['*'], 'members_page')->withQueryString();
        $expiringMembers = Member::with('plan')->whereBetween('expires_at', [$today->toDateString(), $today->copy()->addDays(7)->toDateString()])->orderBy('expires_at')->get();
        $alertMembers = Member::with('plan')->whereDate('expires_at', '<=', $today->copy()->addDays(7))->orderByDesc('expires_at')->get();
        $todayStart = $today->copy()->startOfDay()->utc();
        $todayEnd = $today->copy()->endOfDay()->utc();
        $todayCheckIns = CheckIn::with('member')->whereBetween('checked_in_at', [$todayStart, $todayEnd])->latest('checked_in_at')->get();
        $todayMemberPayments = MemberPayment::whereBetween('created_at', [$todayStart, $todayEnd])->sum('amount_paid');
        $monthlyPlan = PricingPlan::where('category', 'monthly')->where('is_active', true)->orderBy('sort_order')->first();
        $settings = Setting::all_kv();

        return view('admin.dashboard', [
            'tab' => $tab,
            'status' => $status,
            'q' => $q,
            'inquiries' => $inquiries,
            'members' => $members,
            'memberFilter' => $memberFilter,
            'memberQuery' => $memberQuery,
            'expiringMembers' => $expiringMembers,
            'alertMembers' => $alertMembers,
            'todayCheckIns' => $todayCheckIns,
            'monthlyPlan' => $monthlyPlan,
            'todayCollections' => $todayCheckIns->sum('amount_paid') + $todayMemberPayments,
            'counts' => [
                'New' => Inquiry::where('status', 'New')->count(),
                'Contacted' => Inquiry::where('status', 'Contacted')->count(),
                'Enrolled' => Inquiry::where('status', 'Enrolled')->count(),
                'Total' => Inquiry::count(),
            ],
            'operations' => [
                'today_checkins' => $todayCheckIns->count(),
                'active_members' => Member::whereDate('expires_at', '>=', $today->copy()->addDays(6))->count(),
                'expiring_members' => $expiringMembers->count(),
                'new_leads' => Inquiry::where('status', 'New')->count(),
            ],
            'plans' => PricingPlan::orderBy('sort_order')->get(),
            'reviews' => Review::latest()->get(),
            'coaches' => Coach::orderBy('sort_order')->orderBy('id')->get(),
            's' => $settings,
        ]);
    }

    /* Inquiries */
    public function updateInquiry(Request $request, Inquiry $inquiry)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Inquiry::STATUSES)],
            'notes' => 'nullable|string|max:2000',
        ]);
        $inquiry->update($data);

        return back()->with('success', 'Inquiry status updated.');
    }

    public function convertInquiry(Inquiry $inquiry)
    {
        if ($inquiry->member_id) {
            return back()->with('success', 'This inquiry is already linked to a member.');
        }

        $plan = $inquiry->plan;
        if (! $plan || $plan->category !== 'monthly' || ! $plan->is_active) {
            $plan = PricingPlan::where('category', 'monthly')->where('is_active', true)->orderBy('sort_order')->first();
        }
        if (! $plan) {
            return back()->withErrors(['plan' => 'Create an active monthly plan before converting a lead.']);
        }

        DB::transaction(function () use ($inquiry, $plan) {
            $start = Carbon::today('Asia/Manila');
            $expiry = $start->copy()->addDays(30);
            $member = Member::create([
                'name' => $inquiry->full_name,
                'contact' => $inquiry->contact,
                'member_code' => $this->newMemberCode(),
                'pricing_plan_id' => $plan->id,
                'start_date' => $start,
                'expires_at' => $expiry,
                'amount_paid' => $plan->price,
                'payment_method' => 'Cash',
                'notes' => $inquiry->notes,
            ]);
            $member->payments()->create([
                'pricing_plan_id' => $plan->id,
                'amount_paid' => $plan->price,
                'payment_method' => 'Cash',
                'starts_on' => $start,
                'expires_at' => $expiry,
                'notes' => 'Converted from website inquiry.',
            ]);
            $inquiry->update(['member_id' => $member->id, 'status' => 'Enrolled']);
        });

        return redirect()->route('admin.dashboard', ['tab' => 'members'])->with('success', 'Lead converted to a member with a 30-day monthly plan.');
    }

    public function exportInquiries()
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Name', 'Contact', 'Goal', 'Preferred At', 'Message', 'Notes', 'Status', 'Created At']);
            Inquiry::orderBy('created_at')->chunk(200, function ($rows) use ($out) {
                foreach ($rows as $inquiry) {
                    fputcsv($out, array_map(fn ($value) => preg_match('/^[=+\-@]/', (string) $value) ? "'".$value : $value, [
                        $inquiry->full_name, $inquiry->contact, $inquiry->goal, $inquiry->preferred_at?->toDateTimeString(),
                        $inquiry->message, $inquiry->notes, $inquiry->status, $inquiry->created_at->toDateTimeString(),
                    ]));
                }
            });
            fclose($out);
        }, 'dynamic-workout-inquiries.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function storeMember(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'contact' => 'required|string|max:120',
            'pricing_plan_id' => 'required|exists:pricing_plans,id',
            'start_date' => 'required|date',
            'expires_at' => 'required|date|after_or_equal:start_date',
            'amount_paid' => 'required|numeric|min:0',
            'payment_method' => ['required', Rule::in(['Cash', 'GCash', 'Bank'])],
            'notes' => 'nullable|string|max:2000',
        ]);
        if (PricingPlan::findOrFail($data['pricing_plan_id'])->category !== 'monthly') {
            return back()->withErrors(['pricing_plan_id' => 'Choose a monthly membership plan for a member record.'])->withInput();
        }

        DB::transaction(function () use ($data) {
            $member = Member::create($data + ['member_code' => $this->newMemberCode()]);
            $member->payments()->create([
                'pricing_plan_id' => $member->pricing_plan_id,
                'amount_paid' => $member->amount_paid,
                'payment_method' => $member->payment_method,
                'starts_on' => $member->start_date,
                'expires_at' => $member->expires_at,
                'notes' => $member->notes,
            ]);
        });

        return redirect()->route('admin.dashboard', ['tab' => 'members'])->with('success', 'Member created and payment recorded.');
    }

    public function renewMember(Request $request, Member $member)
    {
        $data = $request->validate([
            'pricing_plan_id' => 'required|exists:pricing_plans,id',
            'amount_paid' => 'required|numeric|min:0',
            'payment_method' => ['required', Rule::in(['Cash', 'GCash', 'Bank'])],
            'notes' => 'nullable|string|max:2000',
        ]);
        $plan = PricingPlan::findOrFail($data['pricing_plan_id']);
        if ($plan->category !== 'monthly') {
            return back()->withErrors(['pricing_plan_id' => 'Choose a monthly membership plan to renew.']);
        }

        DB::transaction(function () use ($member, $data, $plan) {
            $today = Carbon::today('Asia/Manila');
            $expiresAt = Carbon::parse($member->expires_at->toDateString(), 'Asia/Manila');
            $start = $expiresAt->gte($today) ? $expiresAt->copy()->addDay() : $today;
            $expiry = $start->copy()->addDays(30);
            $member->update([
                'pricing_plan_id' => $plan->id,
                'start_date' => $start,
                'expires_at' => $expiry,
                'amount_paid' => $data['amount_paid'],
                'payment_method' => $data['payment_method'],
                'notes' => $data['notes'] ?? $member->notes,
            ]);
            $member->payments()->create([
                'pricing_plan_id' => $plan->id,
                'amount_paid' => $data['amount_paid'],
                'payment_method' => $data['payment_method'],
                'starts_on' => $start,
                'expires_at' => $expiry,
                'notes' => $data['notes'] ?? null,
            ]);
        });

        return redirect()->route('admin.dashboard', ['tab' => 'members'])->with('success', 'Membership renewed and payment recorded.');
    }

    public function checkIn(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['member', 'walk_in', 'student', 'free_pass'])],
            'member_code' => 'required_if:type,member|nullable|string|max:24',
            'visitor_name' => 'nullable|string|max:120',
        ]);

        $amount = ['walk_in' => 100, 'student' => 80, 'free_pass' => 0];
        if ($data['type'] === 'member') {
            $member = Member::where('member_code', Str::upper(trim($data['member_code'])))->first();
            if (! $member) {
                return back()->withErrors(['member_code' => 'Member code was not found.']);
            }
            $today = Carbon::today('Asia/Manila');
            $expiresAt = Carbon::parse($member->expires_at->toDateString(), 'Asia/Manila');
            $subscriptionStatus = $member->subscriptionStatus();
            if ($subscriptionStatus === 'Expired') {
                return back()->withErrors(['member_code' => $member->name.' has an expired membership. Renew before checking in.']);
            }
            CheckIn::create([
                'member_id' => $member->id,
                'visitor_name' => $member->name,
                'type' => 'member',
                'amount_paid' => 0,
                'checked_in_at' => Carbon::now('Asia/Manila')->utc(),
            ]);
            $message = $subscriptionStatus === 'Expiring Soon'
                ? $member->name.' checked in. Membership expires in '.$today->diffInDays($expiresAt, true).' day(s).'
                : $member->name.' checked in successfully.';

            return redirect()->route('admin.dashboard', ['tab' => 'front-desk'])->with('success', $message);
        }

        CheckIn::create([
            'visitor_name' => $data['visitor_name'] ?? null,
            'type' => $data['type'],
            'amount_paid' => $amount[$data['type']],
            'checked_in_at' => Carbon::now('Asia/Manila')->utc(),
        ]);

        return redirect()->route('admin.dashboard', ['tab' => 'front-desk'])->with('success', 'Visit logged and collection recorded.');
    }

    private function newMemberCode(): string
    {
        do {
            $code = 'DWF'.Str::upper(Str::random(7));
        } while (Member::where('member_code', $code)->exists());

        return $code;
    }

    public function deleteInquiry(Inquiry $inquiry)
    {
        $inquiry->delete();

        return back()->with('success', 'Inquiry deleted.');
    }

    /* Plans */
    private function planRules(): array
    {
        return [
            'name' => 'required|string|max:120',
            'category' => ['required', Rule::in(array_keys(PricingPlan::CATEGORIES))],
            'price' => 'required|numeric|min:0',
            'unit' => 'nullable|string|max:40',
            'features' => 'nullable|string|max:2000',
            'sort_order' => 'nullable|integer|min:0',
        ];
    }

    public function storePlan(Request $request)
    {
        $d = $request->validate($this->planRules());
        $d['is_popular'] = $request->boolean('is_popular');
        $d['is_active'] = $request->boolean('is_active', true);
        $d['sort_order'] = $d['sort_order'] ?? 0;
        PricingPlan::create($d);

        return redirect()->route('admin.dashboard', ['tab' => 'rates'])->with('success', 'Plan created.');
    }

    public function updatePlan(Request $request, PricingPlan $plan)
    {
        $d = $request->validate($this->planRules());
        $d['is_popular'] = $request->boolean('is_popular');
        $d['is_active'] = $request->boolean('is_active');
        $d['sort_order'] = $d['sort_order'] ?? 0;
        $plan->update($d);

        return redirect()->route('admin.dashboard', ['tab' => 'rates'])->with('success', 'Plan updated.');
    }

    public function togglePopular(PricingPlan $plan)
    {
        $plan->update(['is_popular' => ! $plan->is_popular]);

        return redirect()->route('admin.dashboard', ['tab' => 'rates'])->with('success', 'Popular badge updated.');
    }

    public function deletePlan(PricingPlan $plan)
    {
        $plan->delete();

        return redirect()->route('admin.dashboard', ['tab' => 'rates'])->with('success', 'Plan deleted.');
    }

    /* Settings */
    public function updateSettings(Request $request)
    {
        $d = $request->validate([
            'promo_text' => 'nullable|string|max:255',
            'hours' => 'required|string|max:120',
            'phone' => 'required|string|max:40',
            'notify_email' => 'required|email|max:190',
            'messenger_url' => 'nullable|url|max:255',
            'gym_name' => 'required|string|max:120',
            'tagline' => 'nullable|string|max:255',
            'address' => 'required|string|max:255',
            'maps_url' => 'nullable|url|max:255',
        ]);

        foreach ($d as $k => $v) {
            Setting::put($k, $v);
        }
        Setting::put('promo_enabled', $request->boolean('promo_enabled') ? '1' : '0');

        return redirect()->route('admin.dashboard', ['tab' => 'settings'])->with('success', 'Settings saved.');
    }

    /* Reviews */
    private function reviewRules(): array
    {
        return ['name' => 'required|string|max:120', 'rating' => 'required|integer|min:1|max:5', 'body' => 'required|string|max:600'];
    }

    public function storeReview(Request $request)
    {
        $d = $request->validate($this->reviewRules());
        $d['is_featured'] = $request->boolean('is_featured', true);
        Review::create($d);

        return redirect()->route('admin.dashboard', ['tab' => 'reviews'])->with('success', 'Review added.');
    }

    public function updateReview(Request $request, Review $review)
    {
        $d = $request->validate($this->reviewRules());
        $d['is_featured'] = $request->boolean('is_featured');
        $review->update($d);

        return redirect()->route('admin.dashboard', ['tab' => 'reviews'])->with('success', 'Review updated.');
    }

    public function deleteReview(Review $review)
    {
        $review->delete();

        return redirect()->route('admin.dashboard', ['tab' => 'reviews'])->with('success', 'Review deleted.');
    }

    /* Coaches */
    private function coachRules(): array
    {
        return [
            'name' => 'required|string|max:120',
            'title' => 'required|string|max:120',
            'bio' => 'required|string|max:600',
            'sort_order' => 'nullable|integer|min:0',
        ];
    }

    public function storeCoach(Request $request)
    {
        $data = $request->validate($this->coachRules());
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active', true);
        Coach::create($data);

        return redirect()->route('admin.dashboard', ['tab' => 'coaches'])->with('success', 'Coach added.');
    }

    public function updateCoach(Request $request, Coach $coach)
    {
        $data = $request->validate($this->coachRules());
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active');
        $coach->update($data);

        return redirect()->route('admin.dashboard', ['tab' => 'coaches'])->with('success', 'Coach updated.');
    }

    public function deleteCoach(Coach $coach)
    {
        $coach->delete();

        return redirect()->route('admin.dashboard', ['tab' => 'coaches'])->with('success', 'Coach deleted.');
    }
}
