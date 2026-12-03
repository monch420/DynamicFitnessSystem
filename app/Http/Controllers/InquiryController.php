<?php

namespace App\Http\Controllers;

use App\Mail\NewInquiryNotification;
use App\Models\Inquiry;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class InquiryController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'full_name' => 'required|string|max:120',
            'contact' => 'required|string|max:120',
            'goal' => ['required', Rule::in(Inquiry::GOALS)],
            'pricing_plan_id' => 'nullable|exists:pricing_plans,id',
            'preferred_at' => 'nullable|date',
            'message' => 'nullable|string|max:1000',
        ]);

        $inquiry = Inquiry::create($data + ['status' => 'New']);

        try {
            $to = Setting::get('notify_email') ?: config('mail.from.address');
            if ($to) {
                Mail::to($to)->send(new NewInquiryNotification($inquiry));
            }
        } catch (\Throwable $e) {
            Log::warning('Inquiry email failed: '.$e->getMessage());
        }

        $gym = Setting::get('gym_name', 'Dynamic Workout');
        $phone = preg_replace('/\D+/', '', Setting::get('phone', '09177732760'));
        $plan = $inquiry->plan?->name;
        $text = "Hi {$gym}! I'm {$inquiry->full_name}. I just submitted a gym inquiry (Goal: {$inquiry->goal}"
            .($plan ? ", Plan: {$plan}" : '').').'
            .($inquiry->preferred_at ? ' Preferred schedule: '.$inquiry->preferred_at->format('M j, g:i A').'.' : '');
        $messenger = Setting::get('messenger_url');

        $payload = [
            'ok' => true,
            'name' => $inquiry->full_name,
            'sms' => 'sms:'.$phone.'?body='.rawurlencode($text),
            'messenger' => $messenger ?: null,
            'message' => $text,
        ];

        return $request->expectsJson()
            ? response()->json($payload)
            : back()->with('success', 'Thanks! We will contact you soon.');
    }
}
