<?php

namespace App\Http\Middleware;

use App\Models\Device;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateDevice
{
    public function handle(Request $request, Closure $next): Response
    {
        $device = Device::findByApiToken($request->bearerToken());

        if (! $device) {
            return response()->json(['message' => 'Token tidak valid.'], 401, ['WWW-Authenticate' => 'Bearer']);
        }

        $request->attributes->set('device', $device);

        return $next($request);
    }
}
