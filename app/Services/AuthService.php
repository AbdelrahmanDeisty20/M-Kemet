<?php

namespace App\Services;

use App\Http\Resources\CandidateRegisterResource;
use App\Http\Resources\CompanyRegisterResource;
use App\Http\Resources\UserResource;
use App\Http\Resources\CandidateProfileResource;
use App\Http\Resources\CompanyProfileResource;
use App\Mail\OtpMail;
use App\Models\Otp;
use App\Models\RefreshToken;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

use App\Models\Company;
use App\Models\Gender;
use App\Models\UserProfile;
use Illuminate\Support\Facades\DB;

class AuthService
{
    use ApiResponse;

    /**
     * توليد رمز تفعيل الحساب وإرساله عبر البريد الإلكتروني عند توفره
     */
    protected function issueRegisterOtp(User $user): void
    {
        if (blank($user->email)) {
            return;
        }

        Otp::where('email', $user->email)
            ->where('type', 'register')
            ->delete();

        $code = (string) random_int(100000, 999999);

        Otp::create([
            'user_id'    => $user->id,
            'email'      => $user->email,
            'phone'      => $user->phone,
            'code'       => Hash::make($code),
            'type'       => 'register',
            'expires_at' => now()->addMinutes(5),
        ]);

        Mail::to($user->email)->queue(new OtpMail($code, $user->display_name));
    }

    /**
     * تسجيل حساب جديد وتوليد رمز OTP (العام / الشركات)
     */
    public function register(array $data): JsonResponse
    {
        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'email'     => filled($data['email'] ?? null) ? $data['email'] : null,
                'phone'     => filled($data['phone'] ?? null) ? $data['phone'] : null,
                'password'  => Hash::make($data['password']),
                'user_type' => 'company',
                'status'    => 'active',
            ]);

            Company::create([
                'user_id'      => $user->id,
                'company_name' => $data['company_name'] ?? $data['name'],
                'status'       => 'approved',
            ]);

            $user->load(['company.profession', 'company.country']);

            // إرسال إشعار للأدمن بتسجيل شركة جديدة
            \App\Services\AdminNotificationService::notifyNewUserRegistered($user);

            return $user;
        });

        $this->issueRegisterOtp($user);

        $message = $user->isVerifiedAccount()
            ? __('messages.accountCreatedReadyToLogin')
            : __('messages.accountCreatedSuccessfully');

        return $this->successResponse([
            'user'        => new CompanyRegisterResource($user),
            'is_verified' => (int) $user->isVerifiedAccount(),
        ], $message, 201);
    }

    /**
     * تسجيل حساب جديد للباحث عن عمل (Candidate Registration)
     */
    public function registerCandidate(array $data): JsonResponse
    {
        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name'       => $data['name'],
                'email'      => filled($data['email'] ?? null) ? $data['email'] : null,
                'phone'      => filled($data['phone'] ?? null) ? $data['phone'] : null,
                'country_id' => $data['current_country_id'],
                'password'   => Hash::make($data['password']),
                'user_type'  => 'candidate',
                'status'     => 'pending',
            ]);

            $gender = Gender::find($data['gender_id']);

            // إنشاء ملف الباحث عن عمل
            UserProfile::create([
                'user_id'            => $user->id,
                'current_country_id' => $data['current_country_id'],
                'birth_date'         => $data['birth_date'],
                'gender_id'          => $data['gender_id'],
                'gender'             => $gender?->code ?? 'male',
                'status'             => 'pending',
            ]);

            // ربط المستخدم بالدولة في الجدول الوسيط user_countries
            DB::table('user_countries')->insert([
                'user_id'    => $user->id,
                'country_id' => $data['current_country_id'],
                'type'       => 'current',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $user->load('country', 'candidateProfile.genderRelation');

            // إرسال إشعار للأدمن بتسجيل باحث عن عمل جديد
            \App\Services\AdminNotificationService::notifyNewUserRegistered($user);

            return $user;
        });

        $this->issueRegisterOtp($user);

        $message = $user->isVerifiedAccount()
            ? __('messages.accountCreatedReadyToLogin')
            : __('messages.accountCreatedSuccessfully');

        return $this->successResponse([
            'user'        => new CandidateRegisterResource($user),
            'is_verified' => (int) $user->isVerifiedAccount(),
        ], $message, 201);
    }

    /**
     * تفعيل الحساب عبر OTP وتوليد Tokens
     */
    public function verifyOtp(array $data): JsonResponse
    {
        $otp = Otp::where('email', $data['email'])
            ->where('type', 'register')
            ->latest()
            ->first();

        if (!$otp) {
            return $this->errorResponse(__('messages.otp_invalid'), 400);
        }

        if ($otp->expires_at < now()) {
            return $this->errorResponse(__('messages.otp_expired'), 400);
        }

        if (!Hash::check($data['code'], $otp->code)) {
            return $this->errorResponse(__('messages.otp_invalid'), 400);
        }

        $user = User::where('email', $data['email'])->first();
        if (!$user) {
            return $this->notFoundResponse(__('messages.user_not_found'));
        }

        $user->email_verified_at = now();
        $user->status = 'active';
        $user->save();

        // حذف رموز OTP المستخدمة
        Otp::where('email', $data['email'])->where('type', 'register')->delete();

        // توليد Tokens
        $authToken = $user->createToken('auth_token')->plainTextToken;
        $plainRefreshToken = Str::random(64);

        RefreshToken::create([
            'user_id'    => $user->id,
            'token'      => hash('sha256', $plainRefreshToken),
            'expires_at' => Carbon::now()->addDays(7),
        ]);

        return $this->successResponse([
            'user'          => new UserResource($user),
            'is_verified'   => (int) $user->isVerifiedAccount(),
            'auth_token'    => $authToken,
            'refresh_token' => $plainRefreshToken,
        ], __('messages.otpVerifiedSuccessfully'));
    }

    /**
     * إعادة إرسال رمز OTP مع حماية Rate Limit (دقيقة واحدة)
     */
    public function resendOtp(array $data): JsonResponse
    {
        $latestOtp = Otp::where('email', $data['email'])
            ->where('type', 'register')
            ->latest()
            ->first();

        if ($latestOtp && $latestOtp->created_at->addMinutes(2) > now()) {
            return $this->errorResponse(__('messages.otp_wait_resend'), 429);
        }

        $user = User::where('email', $data['email'])->first();

        if ($user->email_verified_at) {
            return $this->errorResponse(__('messages.userAlreadyActive'), 400);
        }

        $this->issueRegisterOtp($user);

        return $this->successResponse(null, __('messages.otpResentSuccessfully'));
    }

    /**
     * تسجيل الدخول
     */
    public function login(array $data): JsonResponse
    {
        $identifier = filled($data['login'] ?? null)
            ? $data['login']
            : (filled($data['email'] ?? null) ? $data['email'] : ($data['phone'] ?? null));

        $user = $identifier
            ? User::where(function ($q) use ($identifier) {
                $q->where('phone', $identifier)->orWhere('email', $identifier);
            })->first()
            : null;

        if (!$user || !Hash::check($data['password'], $user->password)) {
            return $this->errorResponse(__('messages.invalidCredentials'), 401);
        }

        if ($user->status === 'suspended') {
            return $this->errorResponse(__('messages.userSuspended'), 403);
        }

        if (! $user->isVerifiedAccount()) {
            return $this->errorResponse(__('messages.userPendingVerification'), 403);
        }

        $authToken = $user->createToken('auth_token')->plainTextToken;
        $plainRefreshToken = Str::random(64);

        RefreshToken::create([
            'user_id'    => $user->id,
            'token'      => hash('sha256', $plainRefreshToken),
            'expires_at' => Carbon::now()->addDays(7),
        ]);

        

        return $this->successResponse([
            'user'          => new UserResource($user),
            'is_verified'   => (int) $user->isVerifiedAccount(),
            'auth_token'    => $authToken,
            'refresh_token' => $plainRefreshToken,
        ], __('messages.operationSuccessful'));
    }

    /**
     * تجديد التوكن المنتهي عبر Refresh Token
     */
    public function refreshToken(string $plainRefreshToken): JsonResponse
    {
        $hashedToken = hash('sha256', $plainRefreshToken);

        $refreshToken = RefreshToken::where('token', $hashedToken)->first();

        if (!$refreshToken || $refreshToken->expires_at < now()) {
            return $this->errorResponse(__('messages.invalid_token'), 401);
        }

        $user = $refreshToken->user;

        // حذف التوكنات القديمة
        $user->tokens()->delete();
        $refreshToken->delete();

        // إنشاء توكنات جديدة
        $newAuthToken = $user->createToken('auth_token')->plainTextToken;
        $newPlainRefreshToken = Str::random(64);

        RefreshToken::create([
            'user_id'    => $user->id,
            'token'      => hash('sha256', $newPlainRefreshToken),
            'expires_at' => Carbon::now()->addDays(7),
        ]);

        return $this->successResponse([
            'auth_token'    => $newAuthToken,
            'refresh_token' => $newPlainRefreshToken,
        ], __('messages.tokenRefreshedSuccessfully'));
    }

    /**
     * عرض البروفايل الحالي
     */
    public function profile(): JsonResponse
    {
        $user = Auth::user();

        return $this->successResponse([
            'user'        => new UserResource($user),
            'is_verified' => (int) $user->isVerifiedAccount(),
        ], __('messages.profileSuccessFully'));
    }

    /**
     * تسجيل الخروج من الجهاز الحالي
     */
    public function logout(): JsonResponse
    {
        $user = Auth::user();
        if ($user && $user->currentAccessToken()) {
            $user->currentAccessToken()->delete();
        }

        return $this->successResponse(null, __('messages.logoutSuccessFully'));
    }

    /**
     * تسجيل الخروج من جميع الأجهزة
     */
    public function logoutAllDevices(): JsonResponse
    {
        $user = Auth::user();
        if ($user) {
            $user->tokens()->delete();
            RefreshToken::where('user_id', $user->id)->delete();
        }

        return $this->successResponse(null, __('messages.logoutAllDevicesSuccessFully'));
    }

    /**
     * حذف الحساب بشكل كامل (Delete Account)
     */
    public function deleteAccount(): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return $this->errorResponse(__('messages.unauthenticated'), 401);
        }

        DB::transaction(function () use ($user) {
            // Delete candidate documents from storage
            if ($user->documents) {
                foreach ($user->documents as $doc) {
                    \Illuminate\Support\Facades\Storage::disk($doc->disk ?? 'private')->delete($doc->file_path);
                }
            }

            // Delete candidate video from storage
            if ($user->video) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($user->video->video_path);
                if ($user->video->thumbnail_path) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($user->video->thumbnail_path);
                }
            }

            // Revoke all tokens
            $user->tokens()->delete();
            RefreshToken::where('user_id', $user->id)->delete();

            // إرسال إشعار للأدمن بحذف الحساب قبل اكمال عملية الحذف
            \App\Services\AdminNotificationService::notifyAccountDeleted($user);

            // Delete user record (cascades to profile, company, documents, applications, etc.)
            $user->delete();
        });

        return $this->successResponse(null, __('messages.accountDeletedSuccessfully'));
    }
}
