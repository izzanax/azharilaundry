<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class PastikanSesiAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession()) {
            return $next($request);
        }

        $pengguna = $request->user();
        if (! $pengguna) {
            return $next($request);
        }

        $passwordHash = (string) $pengguna->getAuthPassword();
        if ($passwordHash === '') {
            return $next($request);
        }

        $guardName = Auth::getDefaultDriver();
        $sessionKey = 'password_hash_'.$guardName;
        $cookieHash = Auth::guard($guardName)->hashPasswordForCookie($passwordHash);
        $sessionHash = (string) $request->session()->get($sessionKey, '');

        if ($sessionHash === '') {
            $request->session()->put($sessionKey, $cookieHash);
        } elseif (! hash_equals($cookieHash, $sessionHash) && ! hash_equals($passwordHash, $sessionHash)) {
            Auth::guard($guardName)->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw new AuthenticationException('Session tidak lagi valid.', [$guardName], route('masuk'));
        }

        $response = $next($request);

        if ($request->user()) {
            $request->session()->put($sessionKey, $cookieHash);
        }

        return $response;
    }
}
