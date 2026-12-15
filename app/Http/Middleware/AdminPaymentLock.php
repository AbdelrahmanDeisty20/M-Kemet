<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminPaymentLock
{
    /**
     * Block access to /admin and /admin/* with a payment-due page when admin_payment_locked is enabled.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('app.admin_payment_locked', false)) {
            return $next($request);
        }

        if ($request->is('admin', 'admin/*', 'public/admin', 'public/admin/*')) {
            return response()->view('admin.payment-due', [], 200);
        }

        if ($request->is('livewire*') && str_contains((string) $request->headers->get('referer'), '/admin')) {
            abort(403);
        }

        return $next($request);
    }
}
