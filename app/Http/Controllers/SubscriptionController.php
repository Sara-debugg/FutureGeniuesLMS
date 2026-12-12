<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function subscribe(Request $request, Plan $plan)
    {
        abort_unless($request->user()->role === 'student', 403, 'Subscriptions are available for student accounts.');
        $data = $request->validate(['billing_cycle' => 'required|in:monthly,yearly']);

        return app(CheckoutController::class)->start($request, plan: $plan);
    }
}
