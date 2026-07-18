<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\EmailVerificationOtp;
use App\Repositories\UserRepository;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\NewAccessToken;
use Laravel\Sanctum\PersonalAccessToken;

class AuthService
{
    private const OTP_CACHE_TTL_MINUTES = 10;

    public function __construct(private readonly UserRepository $users) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{user: User, token: NewAccessToken}
     */
    public function register(array $data): array
    {
        $user = $this->users->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
        ]);

        event(new Registered($user));
        $this->sendEmailVerificationOtp($user);

        return [
            'user' => $user,
            'token' => $user->createToken('mobile'),
        ];
    }

    /**
     * @return array{user: User, token: NewAccessToken}
     */
    public function login(string $login, string $password): array
    {
        $user = $this->users->findByEmailOrPhone($login);

        if (! $user || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'login' => ['Identifiants invalides.'],
            ]);
        }

        return [
            'user' => $user,
            'token' => $user->createToken('mobile'),
        ];
    }

    public function logout(User $user): void
    {
        $token = $user->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }
    }

    public function refresh(User $user): NewAccessToken
    {
        $token = $user->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return $user->createToken('mobile');
    }

    public function sendPasswordResetLink(string $email): void
    {
        Password::sendResetLink(['email' => $email]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function resetPassword(array $data): void
    {
        $status = Password::reset(
            $data,
            function (User $user, string $password): void {
                $user->forceFill(['password' => Hash::make($password)])->save();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => [__($status)],
            ]);
        }
    }

    public function sendEmailVerificationOtp(User $user): void
    {
        $code = (string) random_int(100000, 999999);

        Cache::put(
            $this->otpCacheKey($user->email),
            $code,
            now()->addMinutes(self::OTP_CACHE_TTL_MINUTES)
        );

        $user->notify(new EmailVerificationOtp($code));
    }

    public function verifyEmail(string $email, string $code): User
    {
        $cacheKey = $this->otpCacheKey($email);
        $expected = Cache::get($cacheKey);

        if (! $expected || ! Str::of($expected)->exactly($code)) {
            throw ValidationException::withMessages([
                'code' => ['Code de vérification invalide ou expiré.'],
            ]);
        }

        $user = $this->users->findByEmail($email);

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => ['Utilisateur introuvable.'],
            ]);
        }

        $user->forceFill(['email_verified_at' => now()])->save();
        Cache::forget($cacheKey);

        return $user;
    }

    private function otpCacheKey(string $email): string
    {
        return "email_verification_otp:{$email}";
    }
}
