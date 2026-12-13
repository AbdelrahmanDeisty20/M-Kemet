<?php

namespace Tests\Feature\API;

use App\Mail\OtpMail;
use App\Models\Country;
use App\Models\Gender;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthPhoneEmailNullableTest extends TestCase
{
    use RefreshDatabase;

    public function test_candidate_and_company_can_register_with_null_phone_or_null_email_and_login(): void
    {
        $country = Country::create(['name_ar' => 'مصر', 'name_en' => 'Egypt', 'code' => 'EG']);
        $gender = Gender::create(['name_ar' => 'ذكر', 'name_en' => 'Male', 'code' => 'male']);

        Mail::fake();

        // 1. Candidate registers with email only (phone = null) in Arabic -> auto-sends OTP & is_verified = 0
        $this->withHeader('Accept-Language', 'ar')
            ->postJson('/api/register/candidate', [
                'name'                  => 'علي كريم',
                'email'                 => 'ali.only@example.com',
                'password'              => 'password123',
                'password_confirmation' => 'password123',
                'current_country_id'    => $country->id,
                'birth_date'            => '1998-05-10',
                'gender_id'             => $gender->id,
            ])->assertStatus(201)
            ->assertJsonPath('message', 'تم إنشاء الحساب بنجاح، يرجى تفعيل الحساب عبر رمز التحقق (OTP).')
            ->assertJsonPath('data.is_verified', 0)
            ->assertJsonPath('data.user.is_verified', 0);

        $candidateOtpCode = null;
        Mail::assertQueued(OtpMail::class, function (OtpMail $mail) use (&$candidateOtpCode) {
            $candidateOtpCode = $mail->code;
            return $mail->hasTo('ali.only@example.com');
        });
        $this->assertNotNull($candidateOtpCode);
        $this->assertDatabaseHas('otps', [
            'email' => 'ali.only@example.com',
            'type'  => 'register',
        ]);

        $emailOnlyCandidate = User::where('email', 'ali.only@example.com')->first();
        $this->assertNotNull($emailOnlyCandidate);
        $this->assertNull($emailOnlyCandidate->phone);

        // Unverified account receives 403 userPendingVerification
        $this->postJson('/api/login', [
            'email'    => 'ali.only@example.com',
            'password' => 'password123',
        ])->assertStatus(403)
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', __('messages.userPendingVerification'));

        // Verify using the automatically queued OTP code
        $this->postJson('/api/verify-otp', [
            'email' => 'ali.only@example.com',
            'code'  => $candidateOtpCode,
        ])->assertOk()
            ->assertJsonPath('data.is_verified', 1)
            ->assertJsonPath('data.user.is_verified', 1);

        // Login via email when phone is null -> is_verified = 1
        $loginRes = $this->postJson('/api/login', [
            'email'    => 'ali.only@example.com',
            'password' => 'password123',
        ])->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.is_verified', 1)
            ->assertJsonPath('data.user.is_verified', 1);

        $this->withToken($loginRes->json('data.auth_token'))
            ->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('data.is_verified', 1)
            ->assertJsonPath('data.user.is_verified', 1);

        // Login via 'login' field using email also works
        $this->postJson('/api/login', [
            'login'    => 'ali.only@example.com',
            'password' => 'password123',
        ])->assertOk();

        // 2. Candidate registers with phone only (email = null) -> no email OTP sent & can log in directly
        Mail::fake();
        $this->withHeader('Accept-Language', 'ar')
            ->postJson('/api/register/candidate', [
                'name'                  => 'طارق حسن',
                'phone'                 => '+201088888881',
                'password'              => 'password123',
                'password_confirmation' => 'password123',
                'current_country_id'    => $country->id,
                'birth_date'            => '1997-03-20',
                'gender_id'             => $gender->id,
            ])->assertStatus(201)
            ->assertJsonPath('message', 'تم إنشاء الحساب بنجاح، يمكنك تسجيل الدخول الآن.')
            ->assertJsonPath('data.is_verified', 1)
            ->assertJsonPath('data.user.is_verified', 1);

        Mail::assertNothingQueued();

        $phoneOnlyCandidate = User::where('phone', '+201088888881')->first();
        $this->assertNotNull($phoneOnlyCandidate);
        $this->assertNull($phoneOnlyCandidate->email);

        // Login via phone directly
        $this->postJson('/api/login', [
            'phone'    => '+201088888881',
            'password' => 'password123',
        ])->assertOk()
            ->assertJsonPath('data.is_verified', 1);

        // 3. Company registers with email only (phone = null) in English -> auto-sends OTP & is_verified = 0 then 1 after OTP
        Mail::fake();
        $this->withHeader('Accept-Language', 'en')
            ->postJson('/api/register/company', [
                'company_name'          => 'شركة النخبة',
                'email'                 => 'company@example.com',
                'password'              => 'password123',
                'password_confirmation' => 'password123',
            ])->assertStatus(201)
            ->assertJsonPath('message', 'Account created successfully. Please verify your account using the OTP code.')
            ->assertJsonPath('data.is_verified', 0)
            ->assertJsonPath('data.user.is_verified', 0);

        $companyUser = User::where('email', 'company@example.com')->first();
        $this->assertNotNull($companyUser);
        $this->assertNull($companyUser->phone);

        // OTP was queued automatically on register (with company name)
        $otpCode = null;
        Mail::assertQueued(OtpMail::class, function (OtpMail $mail) use (&$otpCode) {
            $otpCode = $mail->code;
            return $mail->hasTo('company@example.com') && $mail->userName === 'شركة النخبة';
        });
        $this->assertNotNull($otpCode);

        // Immediate resend respects 2-minute rate limit (429)
        $this->postJson('/api/resend-otp', ['email' => 'company@example.com'])->assertStatus(429);

        // Verify with the OTP sent automatically during registration
        $this->postJson('/api/verify-otp', [
            'email' => 'company@example.com',
            'code'  => $otpCode,
        ])->assertOk()
            ->assertJsonPath('data.is_verified', 1)
            ->assertJsonPath('data.user.is_verified', 1);

        // 4. Registering with neither phone nor email fails validation
        $this->postJson('/api/register/candidate', [
            'name'                  => 'بدون تواصل',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'current_country_id'    => $country->id,
            'birth_date'            => '1998-05-10',
            'gender_id'             => $gender->id,
        ])->assertStatus(422);
    }
}
