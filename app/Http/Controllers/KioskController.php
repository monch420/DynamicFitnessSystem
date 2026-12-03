<?php

namespace App\Http\Controllers;

use App\Models\CheckIn;
use App\Models\Member;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Http\Response;

class KioskController extends Controller
{
    public function show(Request $request): Response
    {
        if (Auth::check()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        $configuredPin = (string) config('kiosk.pin');
        $kioskConfigured = strlen($configuredPin) >= config('kiosk.minimum_pin_length');
        $fingerprint = (string) session()->get('kiosk_pin_fingerprint', '');
        $kioskUnlocked = $kioskConfigured
            && session()->get('kiosk_authenticated') === true
            && $fingerprint !== ''
            && hash_equals(hash('sha256', $configuredPin), $fingerprint);

        return response()->view('admin.kiosk', compact('kioskConfigured', 'kioskUnlocked'))
            ->header('Cache-Control', 'no-store, private');
    }

    public function unlock(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'pin' => ['required', 'string', 'max:128'],
        ]);
        $configuredPin = (string) config('kiosk.pin');

        if (strlen($configuredPin) < config('kiosk.minimum_pin_length')) {
            return back()->withErrors(['pin' => 'Kiosk access is not configured. Ask the owner to set a KIOSK_PIN with at least 8 characters.']);
        }

        if (! hash_equals($configuredPin, $data['pin'])) {
            return back()->withErrors(['pin' => 'Incorrect kiosk PIN. Please try again.']);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put([
            'kiosk_authenticated' => true,
            'kiosk_pin_fingerprint' => hash('sha256', $configuredPin),
        ]);

        return redirect()->route('kiosk.show');
    }

    public function lock(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('kiosk.show');
    }

    public function checkInMember(Request $request): JsonResponse
    {
        $data = $request->validate([
            'member_code' => ['required', 'string', 'max:24'],
        ]);
        $member = Member::where('member_code', Str::upper(trim($data['member_code'])))->first();

        if (! $member) {
            return response()->json([
                'state' => 'not_found',
                'message' => 'Member code not found. Check the code and try again.',
            ], 404);
        }

        $status = $member->subscriptionStatus();
        if ($status === 'Expired') {
            return response()->json([
                'state' => 'expired',
                'member_name' => $member->name,
                'message' => 'Membership expired. Please see the front desk to renew.',
            ], 422);
        }

        CheckIn::create([
            'member_id' => $member->id,
            'visitor_name' => $member->name,
            'type' => 'member',
            'amount_paid' => 0,
            'checked_in_at' => Carbon::now('Asia/Manila')->utc(),
        ]);

        if ($status === 'Expiring Soon') {
            $daysUntilExpiry = (int) Carbon::today('Asia/Manila')->diffInDays(
                Carbon::parse($member->expires_at->toDateString(), 'Asia/Manila'),
                true
            );

            return response()->json([
                'state' => 'warning',
                'member_name' => $member->name,
                'days_until_expiry' => $daysUntilExpiry,
                'message' => 'Checked in. Membership expires in '.$daysUntilExpiry.' day(s).',
            ]);
        }

        return response()->json([
            'state' => 'success',
            'member_name' => $member->name,
            'message' => 'Member checked in successfully.',
        ]);
    }

    public function checkInVisitor(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['walk_in', 'student', 'free_pass'])],
            'visitor_name' => ['nullable', 'string', 'max:120'],
        ]);
        $amount = [
            'walk_in' => 100,
            'student' => 80,
            'free_pass' => 0,
        ];

        CheckIn::create([
            'visitor_name' => $data['visitor_name'] ?? null,
            'type' => $data['type'],
            'amount_paid' => $amount[$data['type']],
            'checked_in_at' => Carbon::now('Asia/Manila')->utc(),
        ]);

        return response()->json([
            'state' => 'success',
            'message' => match ($data['type']) {
                'walk_in' => 'Walk-in logged. ₱100 collected.',
                'student' => 'Student visit logged. ₱80 collected.',
                default => '1-day free pass logged.',
            },
        ]);
    }
}
