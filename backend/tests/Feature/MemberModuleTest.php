<?php

namespace Tests\Feature;

use App\Models\DataRequest;
use App\Models\User;
use App\Models\VerificationCode;
use App\Services\Member\OtpService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Mockery\MockInterface;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MemberModuleTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->mock(OtpService::class, function (MockInterface $mock) {
            $mock->shouldReceive('issue')->andReturnUsing(
                fn (string $destination, string $channel) => [
                    'code' => '123456',
                    'channel' => $channel,
                    'destination' => $destination,
                    'expires_at' => now()->addMinutes(10),
                ]
            );

            $mock->shouldReceive('verify')->andReturn(new VerificationCode);
        });
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Mary Thomas',
            'email' => 'member-'.uniqid().'@example.test',
            'mobile' => '9'.str_pad((string) random_int(0, 999999999), 9, '0', STR_PAD_LEFT),
            'password' => 'Secret@123',
            'password_confirmation' => 'Secret@123',
            'consents' => [
                'terms_accepted' => true,
                'privacy_accepted' => true,
                'marketing_opt_in' => true,
                'notifications_opt_in' => true,
            ],
        ], $overrides);
    }

    private function verifiedMember(array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => 'Verified Member',
            'email' => 'verified-'.uniqid().'@example.test',
            'mobile' => '8'.str_pad((string) random_int(0, 999999999), 9, '0', STR_PAD_LEFT),
            'country_code' => '+91',
            'password' => 'Secret@123',
            'is_active' => true,
            'registration_source' => 'app',
            'member_status' => User::STATUS_ACTIVE,
            'email_verified_at' => now(),
            'mobile_verified_at' => now(),
        ], $attributes));
    }

    public function test_member_can_register_and_enters_pending_state(): void
    {
        $payload = $this->payload();

        $response = $this->postJson('/api/v1/members/register', $payload);

        $response->assertCreated()
            ->assertJsonPath('member.member_status', User::STATUS_PENDING)
            ->assertJsonStructure([
                'pending_token',
                'verification' => ['email', 'mobile'],
            ]);

        $user = User::where('email', $payload['email'])->firstOrFail();

        $this->assertSame(User::STATUS_PENDING, $user->member_status);
        $this->assertSame('app', $user->registration_source);
        $this->assertTrue($user->hasRole('member'));
        $this->assertSame(1, $user->consents()->where('purpose', 'account_creation')->count());
        $this->assertTrue($user->consents()->where('purpose', 'marketing')->exists());
        $this->assertNull($user->email_verified_at);
        $this->assertNull($user->mobile_verified_at);
    }

    public function test_member_activates_only_after_both_contacts_are_verified(): void
    {
        $payload = $this->payload();
        $token = $this->postJson('/api/v1/members/register', $payload)->json('pending_token');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/members/verify', ['channel' => 'email', 'code' => '123456'])
            ->assertOk()
            ->assertJsonPath('is_fully_verified', false)
            ->assertJsonPath('access_token', null);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/members/verify', ['channel' => 'mobile', 'code' => '123456'])
            ->assertOk()
            ->assertJsonPath('is_fully_verified', true)
            ->assertJsonPath('member_status', User::STATUS_ACTIVE)
            ->assertJsonPath('access_token', fn ($value) => is_string($value) && $value !== '');

        $user = User::where('email', $payload['email'])->firstOrFail();

        $this->assertNotNull($user->email_verified_at);
        $this->assertNotNull($user->mobile_verified_at);
        $this->assertSame(User::STATUS_ACTIVE, $user->member_status);
    }

    public function test_duplicate_email_cannot_register_twice(): void
    {
        $payload = $this->payload();

        $this->postJson('/api/v1/members/register', $payload)->assertCreated();

        $this->postJson('/api/v1/members/register', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_unverified_member_cannot_reach_protected_endpoints(): void
    {
        $member = $this->verifiedMember([
            'member_status' => User::STATUS_PENDING,
            'email_verified_at' => null,
            'mobile_verified_at' => null,
        ]);

        Sanctum::actingAs($member, ['*']);

        $this->getJson('/api/v1/members/me')->assertStatus(403);
    }

    public function test_verified_member_can_export_their_data(): void
    {
        $member = $this->verifiedMember();

        Sanctum::actingAs($member, ['*']);

        $this->getJson('/api/v1/members/data-export')
            ->assertOk()
            ->assertJsonStructure(['data' => ['generated_at', 'profile', 'consents', 'data_requests']]);
    }

    public function test_member_can_request_erasure_and_is_anonymised(): void
    {
        $member = $this->verifiedMember();
        $originalEmail = $member->email;

        Sanctum::actingAs($member, ['*']);

        $this->postJson('/api/v1/members/erasure-request')
            ->assertOk();

        $member->refresh();

        $this->assertSame(User::STATUS_DELETED, $member->member_status);
        $this->assertFalse((bool) $member->is_active);
        $this->assertNull($member->mobile);
        $this->assertNotSame($originalEmail, $member->email);
        $this->assertStringStartsWith('deleted+', $member->email);
    }

    public function test_admin_can_list_members_with_permission(): void
    {
        $admin = $this->verifiedMember(['email' => 'admin-'.uniqid().'@example.test']);
        $admin->assignRole('admin');

        Sanctum::actingAs($admin, ['*']);

        $this->getJson('/api/admin/v1/members')
            ->assertOk()
            ->assertJsonStructure(['data', 'total', 'per_page', 'current_page']);
    }

    public function test_admin_without_members_permission_is_forbidden(): void
    {
        $admin = $this->verifiedMember(['email' => 'noperm-'.uniqid().'@example.test']);
        $admin->givePermissionTo('songs.view');

        Sanctum::actingAs($admin, ['*']);

        $this->getJson('/api/admin/v1/members')->assertStatus(403);
    }

    public function test_admin_member_config_returns_policy_details(): void
    {
        $admin = $this->verifiedMember(['email' => 'cfg-'.uniqid().'@example.test']);
        $admin->assignRole('admin');

        Sanctum::actingAs($admin, ['*']);

        $this->getJson('/api/admin/v1/members/config')
            ->assertOk()
            ->assertJsonStructure([
                'legal' => ['terms_version', 'privacy_version'],
                'mandatory_purposes',
                'grievance_officer' => ['name', 'email'],
                'otp' => ['length', 'ttl_minutes'],
            ]);
    }

    public function test_admin_can_list_data_requests(): void
    {
        $member = $this->verifiedMember();

        DataRequest::create([
            'user_id' => $member->id,
            'type' => DataRequest::TYPE_ACCESS,
            'status' => DataRequest::STATUS_PENDING,
            'details' => 'Please send me a copy of my data.',
            'requested_at' => now(),
        ]);

        $admin = $this->verifiedMember(['email' => 'req-'.uniqid().'@example.test']);
        $admin->assignRole('admin');

        Sanctum::actingAs($admin, ['*']);

        $this->getJson('/api/admin/v1/data-requests')
            ->assertOk()
            ->assertJsonStructure(['data', 'total', 'per_page', 'current_page'])
            ->assertJsonPath('data.0.type', DataRequest::TYPE_ACCESS)
            ->assertJsonPath('data.0.member.id', $member->id);
    }
}
