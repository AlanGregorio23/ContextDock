<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Sanctum\TransientToken;
use Symfony\Component\HttpFoundation\Response;

class ContextAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('contextdock.local_mode')) {
            // The HTTP gateway must be bound to loopback. Browser origins are rejected
            // separately so websites cannot silently issue local requests.
            $user = User::orderBy('id')->first() ?? User::firstOrCreate(
                ['email' => 'local@contextdock.invalid'],
                ['name' => 'Local user', 'password' => Str::random(64)],
            );
            $user->withAccessToken(new TransientToken);
        } else {
            $user = Auth::guard('sanctum')->user();
            if (! $user instanceof User) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }
            if (! $user->tokenCan('context:read') && ! $user->tokenCan('context:write') && ! $user->tokenCan('*')) {
                return response()->json(['message' => 'Token lacks required context abilities.'], 403);
            }
        }

        Auth::shouldUse('sanctum');
        Auth::guard('sanctum')->setUser($user);
        $request->setUserResolver(fn () => $user);
        return $next($request);
    }
}
