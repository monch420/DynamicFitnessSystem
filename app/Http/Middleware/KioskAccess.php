<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class KioskAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->get('kiosk_active') !== true) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Enter Kiosk from the Admin Dashboard to authorize this session.'], 403);
            }

            return redirect()->route('kiosk.show');
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
