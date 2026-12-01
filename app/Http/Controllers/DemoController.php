<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Live demo page for AutoBuilder: place orders on the left, watch the
 * alerts written by AutoBuilder flows appear on the right.
 */
class DemoController extends Controller
{
    public function index(): View
    {
        return view('demo');
    }

    public function storeOrder(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'total' => ['required', 'integer', 'min:1', 'max:10000000'],
        ]);

        $order = Order::create($validated);

        if ($request->expectsJson()) {
            return response()->json(['order' => $order->fresh()], 201);
        }

        return redirect()->route('demo.index');
    }

    public function feed(): JsonResponse
    {
        return response()->json([
            'orders' => Order::latest('id')->limit(10)->get(),
            'alerts' => Alert::latest('id')->limit(15)->get(),
        ]);
    }

    public function reset(): JsonResponse
    {
        Order::query()->delete();
        Alert::query()->delete();

        return response()->json(['reset' => true]);
    }
}
