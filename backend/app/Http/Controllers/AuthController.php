<?php

namespace App\Http\Controllers;

use App\Enums\VendorStatus;
use App\Models\{Role, User};
use App\Services\AuditService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB, Hash, Password};
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function showLogin() { return view('auth.login'); }
    public function showCustomerRegister() { return view('auth.register', ['type' => 'customer']); }
    public function showVendorRegister() { return view('auth.register', ['type' => 'vendor']); }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            $this->audit->record(null, 'auth.login.failed', null, 'failure', ['failure_code' => 'invalid_credentials']);
            return back()->withErrors(['email' => 'The provided credentials are incorrect.'])->onlyInput('email');
        }
        $user = $request->user();
        if ($user?->status !== 'active') {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $this->audit->record($user, 'auth.login.blocked', $user, 'denied', ['failure_code' => 'account_inactive']);
            return back()->withErrors(['email' => 'This account is not active.'])->onlyInput('email');
        }
        $request->session()->regenerate();
        $request->session()->forget('cart');
        $this->audit->record($user, 'auth.login.succeeded', $user);
        return redirect()->intended(route('dashboard'));
    }

    public function registerCustomer(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:255', 'unique:users,email'], 'phone' => ['nullable', 'string', 'max:32'], 'password' => ['required', 'confirmed', 'min:8']]);
        $user = DB::transaction(function () use ($data) {
            $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null, 'role_id' => Role::where('slug', 'customer')->value('id'), 'password' => Hash::make($data['password']), 'status' => 'active']);
            $user->customerProfile()->create(['customer_number' => 'CUST-'.str_pad((string) $user->id, 6, '0', STR_PAD_LEFT)]);
            $this->audit->record($user, 'auth.registration.succeeded', $user, 'success', ['role' => 'customer']);
            return $user;
        });
        Auth::login($user); $request->session()->regenerate();
        return redirect()->route('dashboard')->with('success', 'Welcome to ZyrTradeHub.');
    }

    public function registerVendor(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'business_name' => ['required', 'string', 'max:160'], 'email' => ['required', 'email', 'max:255', 'unique:users,email'], 'phone' => ['nullable', 'string', 'max:32'], 'password' => ['required', 'confirmed', 'min:8']]);
        $user = DB::transaction(function () use ($data) {
            $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null, 'role_id' => Role::where('slug', 'vendor')->value('id'), 'password' => Hash::make($data['password']), 'status' => 'active']);
            $profile = $user->vendorProfile()->create(['business_name' => $data['business_name'], 'slug' => Str::slug($data['business_name']).'-'.$user->id, 'status' => VendorStatus::Pending]);
            $this->audit->record($user, 'auth.registration.succeeded', $profile, 'success', ['role' => 'vendor']);
            return $user;
        });
        Auth::login($user); $request->session()->regenerate();
        return redirect()->route('vendor.application');
    }

    public function logout(Request $request)
    {
        $this->audit->record($request->user(), 'auth.logout.succeeded', $request->user());
        Auth::guard('web')->logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    public function showForgotPassword() { return view('auth.forgot-password'); }
    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        $this->audit->record($request->user(), 'auth.password_reset.requested', null, 'requested');
        return back()->with('status', __(Password::sendResetLink($request->only('email'))));
    }
    public function showResetPassword(string $token) { return view('auth.reset-password', ['token' => $token, 'email' => request('email')]); }
    public function resetPassword(Request $request)
    {
        $data = $request->validate(['token' => ['required'], 'email' => ['required', 'email'], 'password' => ['required', 'confirmed', 'min:8']]);
        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
            $this->audit->record($user, 'auth.password_reset.completed', $user);
            event(new PasswordReset($user));
        });
        return $status === Password::PASSWORD_RESET ? redirect()->route('login')->with('status', __($status)) : back()->withErrors(['email' => __($status)]);
    }
}
