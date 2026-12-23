<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ActiveAccount
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user()?->is_active) {
            $request->user()?->tokens()->delete();

            return response()->json(['message' => 'Tài khoản đã bị khóa. Vui lòng đăng nhập lại.'], 401);
        }

        return $next($request);
    }
}
