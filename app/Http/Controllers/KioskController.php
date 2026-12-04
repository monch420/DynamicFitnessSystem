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
use Illuminate\Http\Response;

class KioskController extends Controller
{
    public function show(Request $request): Response
    {
        $kioskAuthorized = $request->session()->get('kiosk_active') === true;

        return response()->view('admin.kiosk', compact('kioskAuthorized'))
            ->header('Cache-Control', 'no-store, private');
    }

    public function enter(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('kiosk_active', true);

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

}
