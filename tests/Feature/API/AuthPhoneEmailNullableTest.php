<?php

namespace Tests\Feature\API;

use App\Models\Country;
use App\Models\Gender;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthPhoneEmailNullableTest extends TestCase
{
    use RefreshDatabase;

    public function test_candidate_and_company_can_register_with_null_phone_or_null_email_and_login(): void
    {
        $country = Country::create(['name_ar' => 'مصر', 'name_en' => 'Egypt', 'code' => 'EG']);
        $gender = Gender::create(['name_ar' => 'ذكر', 'name_en' => 'Male', 'code' => 'male']);

        // 1. Candidate registers with email only (phone = null)
        $this->postJson('/api/register/candidate', [
            'name'                  => 'علي كريم',
            'email'                 => 'ali.only@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'current_country_id'    => $country->id,
            'birth_date'            => '1998-05-10',
            'gender_id'             => $gender->id,
        ])->assertStatus(201);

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

        $emailOnlyCandidate->forceFill(['email_verified_at' => now()])->save();

        // Login via email when phone is null
        $this->postJson('/api/login', [
            'email'    => 'ali.only@example.com',
            'password' => 'password123',
        ])->assertOk()->assertJsonPath('status', true);

        // Login via 'login' field using email also works
        $this->postJson('/api/login', [
            'login'    => 'ali.only@example.com',
            'password' => 'password123',
        ])->assertOk();

        // 2. Candidate registers with phone only (email = null)
        $this->postJson('/api/register/candidate', [
            'name'                  => 'طارق حسن',
            'phone'                 => '+201088888881',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'current_country_id'    => $country->id,
            'birth_date'            => '1997-03-20',
            'gender_id'             => $gender->id,
        ])->assertStatus(201);

        $phoneOnlyCandidate = User::where('phone', '+201088888881')->first();
        $this->assertNotNull($phoneOnlyCandidate);
        $this->assertNull($phoneOnlyCandidate->email);

        $phoneOnlyCandidate->forceFill(['email_verified_at' => now()])->save();

        // Login via phone
        $this->postJson('/api/login', [
            'phone'    => '+201088888881',
            'password' => 'password123',
        ])->assertOk();

        // 3. Company registers with email only (phone = null)
        $this->postJson('/api/register/company', [
            'company_name'          => 'شركة النخبة',
            'email'                 => 'company@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ])->assertStatus(201);

        $companyUser = User::where('email', 'company@example.com')->first();
        $this->assertNotNull($companyUser);
        $this->assertNull($companyUser->phone);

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
