<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use App\Services\EmailOtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Support\PasswordPolicy;
use Illuminate\Validation\ValidationException;

/** Sign in and sign out for every role. */
class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required'],
        ], [
            'email.required' => 'Please enter your registered email address.',
            'password.required' => 'Please enter your password.',
        ]);

        $email = strtolower(trim($credentials['email']));
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'The account or password is incorrect.',
                ]);
        }

        if ($user->status === User::STATUS_INACTIVE) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Your account has been deactivated. Please contact the Municipal Hall.',
                ]);
        }

        if (! in_array($user->role, ['admin', 'sb_member', 'citizen'], true)) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'The account or password is incorrect.',
                ]);
        }

        if ($user->role === 'citizen' && ! $user->is_victoria_masterlist) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'The account or password is incorrect.',
                ]);
        }

        $alreadyActivated = $user->status === User::STATUS_ACTIVE
            || $user->is_activated
            || $user->email_verified_at !== null;
        $requiresActivation = ! $alreadyActivated
            && ($user->status === User::STATUS_PENDING
                || (! $user->is_activated && is_null($user->email_verified_at)));

        if ($user->role !== 'admin' && $requiresActivation) {
            try {
                app(EmailOtpService::class)->send($user->email, 'masterlist_activation');
            } catch (ValidationException $exception) {
                return back()
                    ->withInput($request->only('email', 'remember'))
                    ->withErrors([
                        'email' => $exception->errors()['otp'][0] ?? 'The activation email could not be sent.',
                    ]);
            }

            $request->session()->forget([
                'staff_verification_user_id',
                'password_reset',
                'pending_activation_user_id',
                'pending_activation_remember',
                'url.intended',
            ]);
            $request->session()->regenerate();
            $request->session()->put([
                'pending_activation_user_id' => $user->id,
                'pending_activation_remember' => $request->boolean('remember'),
            ]);

            return redirect()->route('activation.show')
                ->with('status', 'A 6-digit activation code has been sent to your registered email address.');
        }

        if ($alreadyActivated) {
            $user->forceFill([
                'is_active' => true,
                'is_activated' => true,
                'email_verified_at' => $user->email_verified_at ?: now(),
                'status' => User::STATUS_ACTIVE,
            ])->save();
        }

        if ($user->status !== User::STATUS_ACTIVE || ! $user->is_active) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Your account is not active. Please contact the Municipal Hall.',
                ]);
        }

        $request->session()->forget([
            'staff_verification_user_id',
            'password_reset',
            'pending_activation_user_id',
            'pending_activation_remember',
            'url.intended',
        ]);
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        AuditLogger::activity('Signed in', 'Password', $user);

        if ($user->must_change_password) {
            return redirect()->route('password.force');
        }

        return redirect()->route($user->homeRoute());
    }

    public function showActivation(Request $request)
    {
        $user = $this->pendingActivationUser($request);
        if (! $user) {
            return $this->forgetPendingActivation($request);
        }

        return view('auth.activate-otp', [
            'user' => $user,
            'maskedEmail' => $this->maskEmail($user->email),
        ]);
    }

    public function verifyActivation(Request $request, EmailOtpService $emailOtpService)
    {
        $request->merge([
            'otp' => preg_replace('/\D+/', '', (string) $request->input('otp', '')),
        ]);
        $data = $request->validate([
            'otp' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', PasswordPolicy::rule()],
        ], [
            'otp.required' => 'Please enter the 6-digit activation code.',
            'otp.digits' => 'The activation code must be 6 digits.',
            'password.confirmed' => 'The two passwords do not match.',
            'password.min' => 'Use at least 8 characters.',
        ]);

        $user = $this->pendingActivationUser($request);
        if (! $user) {
            return $this->forgetPendingActivation($request);
        }

        if (! $emailOtpService->verify($user->email, 'masterlist_activation', $data['otp'])) {
            return back()->withErrors([
                'otp' => 'The activation code is incorrect or expired. Please request a new code.',
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($data['password']),
            'password_changed_at' => now(),
            'must_change_password' => false,
            'is_active' => true,
            'is_activated' => true,
            'email_verified_at' => now(),
            'verified_at' => now(),
            'last_login_at' => now(),
            'status' => User::STATUS_ACTIVE,
        ])->save();

        $remember = (bool) $request->session()->pull('pending_activation_remember', false);
        $request->session()->forget(['pending_activation_user_id', 'url.intended']);
        $request->session()->regenerate();
        Auth::login($user, $remember);
        $request->session()->regenerate();

        AuditLogger::security('Account activated', 'Email OTP verification', $user);
        AuditLogger::activity('Signed in', 'Email OTP account activation', $user);

        return redirect()->route($user->homeRoute());
    }

    public function resendActivation(Request $request, EmailOtpService $emailOtpService)
    {
        $user = $this->pendingActivationUser($request);
        if (! $user) {
            return $this->forgetPendingActivation($request);
        }

        try {
            $emailOtpService->send($user->email, 'masterlist_activation');
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('status', 'A new 6-digit activation code has been sent.');
    }

    private function pendingActivationUser(Request $request): ?User
    {
        $userId = $request->session()->get('pending_activation_user_id');
        $user = $userId ? User::find($userId) : null;

        if (! $user || ! in_array($user->role, ['sb_member', 'citizen'], true)
            || ($user->role === 'citizen' && ! $user->is_victoria_masterlist)
            || $user->status !== User::STATUS_PENDING) {
            return null;
        }

        return $user;
    }

    private function forgetPendingActivation(Request $request)
    {
        $request->session()->forget(['pending_activation_user_id', 'pending_activation_remember']);

        return redirect()->route('login')->withErrors([
            'email' => 'Your activation session expired. Please sign in again.',
        ]);
    }

    private function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($local, 0, 1).'••••@'.$domain;
    }

    /** Citizen · 02 Required password change screen. */
    public function showForcePasswordChange(Request $request)
    {
        $user = $request->user();
        if (! $user->must_change_password) {
            return redirect()->route($user->homeRoute());
        }

        return view('auth.force-password', ['user' => $user]);
    }

    /** Citizen · 02 Save new permanent password. */
    public function updateForcePasswordChange(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'password' => ['required', 'confirmed', PasswordPolicy::rule()],
        ], [
            'password.min' => 'Use at least 8 characters.',
            'password.confirmed' => 'The two passwords do not match.',
        ]);

        if (Hash::check($data['password'], $user->password)) {
            return back()->withErrors([
                'password' => 'Choose a new password different from your current one.',
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($data['password']),
            'must_change_password' => false,
            'password_changed_at' => now(),
        ])->save();

        AuditLogger::security('Password changed', 'Required first-sign-in password setup', $user);

        return redirect()
            ->route($user->homeRoute())
            ->with('status', 'Your new password has been saved.');
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            AuditLogger::activity('Signed out', 'Account security');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('logged_out', true);
    }

}