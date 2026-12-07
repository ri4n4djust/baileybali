<?php

namespace App\Http\Controllers;

use App\Models\AirportTransferBooking;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class CustomerAccountController extends Controller
{
    public function show(Request $request): View
    {
        $customer = $request->user('customer');

        return view('customer.account', [
            'customer' => $customer,
            'orders' => Order::where('customer_id', $customer->id)->latest()->get(),
            'transfers' => AirportTransferBooking::where('customer_id', $customer->id)->latest()->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);
        $request->user('customer')->update($data);

        return back()->with('status', 'Your profile has been updated.');
    }

    public function password(Request $request): RedirectResponse
    {
        $customer = $request->user('customer');
        $data = $request->validate([
            'current_password' => [$customer->password ? 'required' : 'nullable', 'string'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if ($customer->password && ! Hash::check($data['current_password'], $customer->password)) {
            return back()->withErrors(['current_password' => 'Your current password is incorrect.']);
        }

        $customer->forceFill([
            'password' => $data['password'],
            'remember_token' => Str::random(60),
        ])->save();

        return back()->with('status', 'Your password has been updated.');
    }
}
