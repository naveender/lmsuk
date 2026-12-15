<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Http\Responses\FailedTwoFactorLoginResponse as CustomFailedTwoFactorLoginResponse;
use App\Http\Responses\GenericPasswordResetLinkResponse;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\FailedTwoFactorLoginResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;
use Laravel\Fortify\Events\ValidTwoFactorAuthenticationCodeProvided;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Static valid bcrypt hash used to keep authentication timing uniform for unknown emails.
     */
    private const DUMMY_BCRYPT_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            FailedPasswordResetLinkRequestResponse::class,
            GenericPasswordResetLinkResponse::class
        );
        $this->app->bind(
            SuccessfulPasswordResetLinkRequestResponse::class,
            GenericPasswordResetLinkResponse::class
        );
        $this->app->bind(
            FailedTwoFactorLoginResponse::class,
            CustomFailedTwoFactorLoginResponse::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
        $this->configureTwoFactorProtection();
        $this->configureRouteThrottles();
    }

    /**
     * Configure Fortify actions and constant-time credential authentication.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);

        Fortify::authenticateUsing(function (Request $request) {
            $identifier = (string) $request->input(Fortify::username());
            $user = User::where(Fortify::username(), Str::lower($identifier))->first();

            if (! $user) {
                Hash::check((string) $request->password, self::DUMMY_BCRYPT_HASH);
                return null;
            }

            if (! Hash::check((string) $request->password, $user->password)) {
                return null;
            }

            // Do not reveal whether the password matched an inactive account.
            if (! $user->isActive()) {
                return null;
            }

            return $user;
        });
    }

    /**
     * Configure Fortify view responses.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn () => view('auth.login'));
        Fortify::registerView(fn () => view('auth.register'));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));
        Fortify::verifyEmailView(fn () => view('livewire.auth.verify-email'));
        Fortify::twoFactorChallengeView(fn () => view('livewire.auth.two-factor-challenge'));
        Fortify::confirmPasswordView(fn () => view('livewire.auth.confirm-password'));
    }

    /**
     * Configure layered rate limiting against brute force, credential stuffing, spraying, and OTP attacks.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $identity = Str::transliterate(Str::lower((string) $request->input(Fortify::username())));

            return [
                Limit::perMinute(5)->by($identity . '|' . $request->ip()),
                Limit::perMinute(20)->by('login-ip:' . $request->ip()),
                Limit::perMinutes(15, 10)->by('login-id:' . $identity),
            ];
        });

        RateLimiter::for('two-factor', function (Request $request) {
            $challengeId = (string) $request->session()->get('login.id', 'none');

            return [
                Limit::perMinute(5)->by('2fa:' . $challengeId . '|' . $request->ip()),
                Limit::perMinute(15)->by('2fa-ip:' . $request->ip()),
                Limit::perMinutes(15, 10)->by('2fa-user:' . $challengeId),
            ];
        });

        RateLimiter::for('password-reset', function (Request $request) {
            $email = Str::transliterate(Str::lower((string) $request->input('email')));

            return [
                Limit::perMinute(5)->by('pwd-reset:' . $email . '|' . $request->ip()),
                Limit::perMinute(15)->by('pwd-reset-ip:' . $request->ip()),
            ];
        });

        RateLimiter::for('register', function (Request $request) {
            return [
                Limit::perMinute(5)->by('register-ip:' . $request->ip()),
                Limit::perMinutes(15, 10)->by('register-window:' . $request->ip()),
            ];
        });

        RateLimiter::for('username-check', function (Request $request) {
            return Limit::perMinute(20)->by('username-check:' . $request->ip());
        });

        RateLimiter::for('password-update', function (Request $request) {
            $key = $request->user()?->id ?: $request->ip();
            return Limit::perMinute(10)->by('pwd-update:' . $key);
        });
    }

    /**
     * Invalidate active 2FA login challenge after repeated failed OTP/recovery attempts.
     */
    private function configureTwoFactorProtection(): void
    {
        Event::listen(TwoFactorAuthenticationFailed::class, function (TwoFactorAuthenticationFailed $event): void {
            $request = request();
            if (! $request || ! $request->hasSession()) {
                return;
            }

            $attempts = (int) $request->session()->increment('two_factor_failed_attempts');
            if ($attempts >= 5) {
                $request->session()->forget(['login.id', 'login.remember', 'two_factor_failed_attempts']);
                $request->session()->regenerateToken();
                $request->session()->put('two_factor_locked', true);
            }
        });

        Event::listen(ValidTwoFactorAuthenticationCodeProvided::class, function (): void {
            $request = request();
            if ($request && $request->hasSession()) {
                $request->session()->forget(['two_factor_failed_attempts', 'two_factor_locked']);
            }
        });
    }

    /**
     * Attach rate limiters to Fortify endpoints that omit default throttle middleware.
     */
    private function configureRouteThrottles(): void
    {
        $this->app->booted(function (): void {
            $router = app('router');
            foreach ([
                'register.store' => 'throttle:register',
                'password.email' => 'throttle:password-reset',
                'password.update' => 'throttle:password-reset',
                'user-password.update' => 'throttle:password-update',
            ] as $routeName => $middleware) {
                if ($route = $router->getRoutes()->getByName($routeName)) {
                    $route->middleware($middleware);
                }
            }
        });
    }
}
