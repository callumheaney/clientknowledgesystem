<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\LoginCodeMail;
use App\Models\LoginCode;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class LoginCodeController extends Controller
{
    public const CODE_LIFETIME_MINUTES = 15;

    public function create(Request $request): Response
    {
        return Inertia::render('auth/login', [
            'step' => 'email',
            'email' => $request->session()->get('login.email'),
        ]);
    }

    /**
     * Send a one-time code to the email address, if it belongs to a user.
     * The response is the same either way so addresses can't be probed.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $email = Str::lower(trim($data['email']));

        $key = 'login-code:'.$email.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Too many codes requested. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        RateLimiter::hit($key, 600);

        $user = User::whereRaw('lower(email) = ?', [$email])->first();

        if ($user) {
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            $user->loginCodes()->whereNull('used_at')->update(['used_at' => now()]);
            $user->loginCodes()->create([
                'code_hash' => LoginCode::hashCode($code),
                'ip_address' => $request->ip(),
                'expires_at' => now()->addMinutes(self::CODE_LIFETIME_MINUTES),
            ]);

            Mail::to($user->email)->send(new LoginCodeMail($code, $user->name, self::CODE_LIFETIME_MINUTES));
        }

        $request->session()->put('login.email', $email);

        return to_route('login.verify');
    }

    public function verifyForm(Request $request): Response|RedirectResponse
    {
        if (! $request->session()->has('login.email')) {
            return to_route('login');
        }

        // Same page component as the email step, so the card stays mounted and the
        // client can slide from one panel to the other.
        return Inertia::render('auth/login', [
            'step' => 'code',
            'email' => $request->session()->get('login.email'),
        ]);
    }

    public function verify(Request $request): SymfonyResponse
    {
        $data = $request->validate(['code' => ['required', 'string']]);
        $email = $request->session()->get('login.email');

        if (! $email) {
            return to_route('login');
        }

        $code = preg_replace('/\D/', '', $data['code']);
        $user = User::whereRaw('lower(email) = ?', [$email])->first();
        $loginCode = $user?->loginCodes()->whereNull('used_at')->latest('id')->first();

        if (! $loginCode || ! $loginCode->isUsable()) {
            throw ValidationException::withMessages(['code' => 'That code has expired. Request a new one.']);
        }

        if (! $loginCode->matches($code)) {
            $loginCode->increment('attempts');

            throw ValidationException::withMessages([
                'code' => $loginCode->attempts >= LoginCode::MAX_ATTEMPTS
                    ? 'Too many incorrect attempts. Request a new code.'
                    : 'That code is not correct.',
            ]);
        }

        $loginCode->update(['used_at' => now()]);
        $user->forceFill([
            'last_login_at' => now(),
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        Auth::login($user, remember: true);
        $request->session()->forget('login.email');
        $request->session()->regenerate();

        return $this->redirectAfterLogin($request, $user->isAdmin() ? route('admin.dashboard') : route('home'));
    }

    /**
     * Send the user where they were going. An AI app's OAuth authorisation needs a full
     * page load rather than an Inertia visit, because approving it redirects to the app's
     * own domain (and may do so straight away if they've approved it before).
     */
    private function redirectAfterLogin(Request $request, string $default): SymfonyResponse
    {
        $intended = $request->session()->pull('url.intended', $default);
        $path = parse_url($intended, PHP_URL_PATH) ?? '';

        if (str_starts_with($path, '/oauth/')) {
            return Inertia::location($intended);
        }

        return redirect()->to($intended);
    }

    /**
     * Password sign-in, for admins who have set a password (`php artisan kb:admin`).
     * Useful before email is set up, or if email is down.
     */
    public function password(Request $request): SymfonyResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:1000'],
        ]);

        $email = Str::lower(trim($data['email']));
        $key = 'login-password:'.$email.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'password' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        $user = User::whereRaw('lower(email) = ?', [$email])->first();

        if (! $user || ! $user->isAdmin() || ! $user->hasPassword() || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, 300);

            throw ValidationException::withMessages(['password' => 'That email and password don\'t match an admin account.']);
        }

        RateLimiter::clear($key);

        if (Hash::needsRehash($user->password)) {
            $user->password = $data['password'];
        }

        $user->forceFill(['last_login_at' => now()])->save();

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return $this->redirectAfterLogin($request, route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }
}
