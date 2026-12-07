<?php

namespace App\Http\Middleware;

use App\Models\Employee;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user || !$user->is_active) {
            abort(403, 'Akun tidak aktif.');
        }

        if ($user->role === 'karyawan'
            && Employee::where('email', $user->email)->where('status', 'inactive')->exists()) {
            abort(403, 'Akun tidak aktif.');
        }

        return $next($request);
    }
}
