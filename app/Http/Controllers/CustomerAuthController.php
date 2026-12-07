<?php

namespace App\Http\Controllers;

use App\Models\AirportTransferBooking;
use App\Models\Customer;
use App\Models\Order;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class CustomerAuthController extends Controller
{
    public function login(): View
    {
        return view('customer.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);
        $credentials['email'] = Customer::findByEmail($credentials['email'])?->email ?? $credentials['email'];

        if (! Auth::guard('customer')->attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'The provided credentials are incorrect.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('customer.account'));
    }

    public function register(): View
    {
        return view('customer.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:customers,email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);
        $data['email'] = mb_strtolower(trim($data['email']));
        if (Customer::findByEmail($data['email'])) {
            throw ValidationException::withMessages(['email' => 'This email is already registered. Use Forgot password to set or reset your password.']);
        }
        $customer = Customer::create($data);
        Auth::guard('customer')->login($customer);
        $request->session()->regenerate();

        return redirect()->route('customer.account');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();
        $request->session()->forget('url.intended');
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return redirect()->route('catalog.index');
    }

    public function googleRedirect(): RedirectResponse
    {
        abort_unless(config('services.google.client_id') && config('services.google.client_secret') && config('services.google.redirect'), 503, 'Google login is not configured.');

        return Socialite::driver('google')->redirect();
    }

    public function googleCallback(Request $request): RedirectResponse
    {
        abort_unless(config('services.google.client_id') && config('services.google.client_secret') && config('services.google.redirect'), 503, 'Google login is not configured.');

        if ($request->has('error')) {
            return redirect()->route('login')->withErrors(['email' => 'Google login was cancelled or declined.']);
        }

        try {
            $google = Socialite::driver('google')->user();
        } catch (InvalidStateException) {
            return redirect()->route('login')->withErrors(['email' => 'Google login expired. Please try again.']);
        } catch (GuzzleException) {
            Log::warning('Google login could not connect to the provider.');

            return redirect()->route('login')->withErrors(['email' => 'Google login is unavailable. Please try again.']);
        }

        if (! $google->getId() || ! $google->getEmail() || ($google->user['email_verified'] ?? false) !== true) {
            return redirect()->route('login')->withErrors(['email' => 'A verified Google email is required.']);
        }

        $customer = Customer::where('google_id', $google->getId())->first();
        if (! $customer) {
            if (Customer::findByEmail($google->getEmail())) {
                return redirect()->route('login')->withErrors(['email' => 'An account already uses this email. Sign in with your password or use Forgot password to set one.']);
            }
            $customer = Customer::create([
                'name' => $google->getName() ?: $google->getEmail(),
                'email' => mb_strtolower(trim($google->getEmail())),
                'google_id' => $google->getId(),
            ]);
        }
        Auth::guard('customer')->login($customer);
        $request->session()->regenerate();

        return redirect()->intended(route('customer.account'));
    }

    public function forgotPassword(): View
    {
        return view('customer.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        abort_if(in_array(config('mail.mailers.'.config('mail.default').'.transport'), ['log', 'array'], true), 503, 'Email delivery is not configured.');
        $data['email'] = Customer::findByEmail($data['email'])?->email ?? $data['email'];
        Password::broker('customers')->sendResetLink($data);

        return back()->with('status', 'If an account exists, a reset link has been sent.');
    }

    public function resetPassword(Request $request, string $token): View
    {
        return view('customer.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);
        $data['email'] = Customer::findByEmail($data['email'])?->email ?? $data['email'];
        $status = Password::broker('customers')->reset($data, function (Customer $customer, string $password): void {
            DB::transaction(function () use ($customer, $password): void {
                $customer->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                $email = mb_strtolower(trim($customer->email));

                Order::query()
                    ->whereNull('customer_id')
                    ->whereRaw('LOWER(customer_email) = ?', [$email])
                    ->update(['customer_id' => $customer->getKey()]);

                AirportTransferBooking::query()
                    ->whereNull('customer_id')
                    ->whereRaw('LOWER(customer_email) = ?', [$email])
                    ->update(['customer_id' => $customer->getKey()]);
            });
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => __($status)])->onlyInput('email');
        }

        return redirect()->route('login')->with('status', 'Your password has been reset.');
    }
}
