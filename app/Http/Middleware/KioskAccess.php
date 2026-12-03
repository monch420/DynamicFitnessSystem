<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class KioskAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $configuredPin = (string) config('kiosk.pin');
        $sessionFingerprint = (string) $request->session()->get('kiosk_pin_fingerprint', '');
        $authorized = strlen($configuredPin) >= config('kiosk.minimum_pin_length')
            && $request->session()->get('kiosk_authenticated') === true
            && $sessionFingerprint !== ''
            && hash_equals(hash('sha256', $configuredPin), $sessionFingerprint);

        if (! $authorized) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Kiosk access expired. Unlock the kiosk to continue.'], 403);
            }

            return redirect()->route('kiosk.show');
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
