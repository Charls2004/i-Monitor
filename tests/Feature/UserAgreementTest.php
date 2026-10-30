<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserAgreement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserAgreementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_open_the_agreement_page(): void
    {
        $this->get(route('agreements.show'))->assertRedirect(route('login'));
    }

    public function test_unacknowledged_user_is_blocked_and_page_controls_start_in_safe_state(): void
    {
        $user = User::factory()->create(['role' => 'staff1']);

        $this->actingAsUnacknowledged($user)
            ->get(route('settings.index'))
            ->assertRedirect(route('agreements.show'));

        $page = $this->get(route('agreements.show'));
        $page->assertOk()
            ->assertSee('Privacy Policy &amp; Terms of Use', false)
            ->assertSee('id="acknowledgment" value="1"', false)
            ->assertSee('id="agree-button" disabled', false)
            ->assertSee('Decline and Logout');

        $this->assertStringNotContainsString('id="acknowledgment" value="1" checked', $page->getContent());
    }

    public function test_refreshing_the_page_does_not_record_agreement(): void
    {
        $user = User::factory()->create();
        $this->actingAsUnacknowledged($user);

        $this->get(route('agreements.show'))->assertOk();
        $this->get(route('agreements.show'))->assertOk();

        $this->assertDatabaseCount('user_agreements', 0);
    }

    public function test_server_rejects_submission_without_acknowledgment(): void
    {
        $user = User::factory()->create();

        $this->actingAsUnacknowledged($user)
            ->from(route('agreements.show'))
            ->post(route('agreements.store'), [])
            ->assertRedirect(route('agreements.show'))
            ->assertSessionHasErrors('acknowledgment');

        $this->assertDatabaseCount('user_agreements', 0);
    }

    public function test_valid_acknowledgment_is_recorded_for_authenticated_user_and_intended_url_is_restored(): void
    {
        $user = User::factory()->create();

        $this->actingAsUnacknowledged($user)
            ->get(route('settings.index'))
            ->assertRedirect(route('agreements.show'));

        $this->post(route('agreements.store'), ['acknowledgment' => '1'])
            ->assertRedirect(route('settings.index'));

        $this->assertDatabaseHas('user_agreements', [
            'user_id' => $user->user_id,
            'privacy_policy_version' => config('agreements.privacy_policy_version'),
            'terms_of_use_version' => config('agreements.terms_of_use_version'),
            'status' => 'acknowledged',
        ]);
        $this->assertNotNull(UserAgreement::first()->acknowledged_at);
    }

    public function test_client_cannot_acknowledge_for_another_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAsUnacknowledged($user)
            ->post(route('agreements.store'), [
                'acknowledgment' => '1',
                'user_id' => $other->user_id,
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('user_agreements', ['user_id' => $user->user_id]);
        $this->assertDatabaseMissing('user_agreements', ['user_id' => $other->user_id]);
    }

    public function test_current_acknowledgment_allows_access_and_duplicate_submission_is_idempotent(): void
    {
        $user = User::factory()->create();
        $this->actingAsUnacknowledged($user);

        $this->post(route('agreements.store'), ['acknowledgment' => 'yes'])
            ->assertRedirect(route('dashboard'));
        $this->post(route('agreements.store'), ['acknowledgment' => 'yes'])
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseCount('user_agreements', 1);
        $this->get(route('settings.index'))->assertOk();
    }

    public function test_declining_logs_out_and_does_not_record_acknowledgment(): void
    {
        $user = User::factory()->create();

        $this->actingAsUnacknowledged($user)
            ->post(route('agreements.decline'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseCount('user_agreements', 0);
    }

    #[DataProvider('everyRoleProvider')]
    public function test_every_current_and_future_role_is_subject_to_the_same_gate(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAsUnacknowledged($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('agreements.show'));
    }

    /** @return array<string, array{string}> */
    public static function everyRoleProvider(): array
    {
        return [
            'administrator' => ['admin'],
            'registration staff' => ['staff1'],
            'maintenance staff' => ['staff2'],
            'fuel staff' => ['fuel_staff'],
            'driver' => ['driver'],
            'department head' => ['department_head'],
            'future role' => ['future_role_not_known_to_middleware'],
        ];
    }

    public function test_outdated_versions_require_new_acknowledgment_without_overwriting_history(): void
    {
        $user = User::factory()->create();
        UserAgreement::create([
            'user_id' => $user->user_id,
            'privacy_policy_version' => 'previous-privacy',
            'terms_of_use_version' => 'previous-terms',
            'status' => 'acknowledged',
            'acknowledged_at' => now()->subMonth(),
        ]);

        $this->actingAsUnacknowledged($user)
            ->get(route('settings.index'))
            ->assertRedirect(route('agreements.show'));

        $this->post(route('agreements.store'), ['acknowledgment' => 'on']);

        $this->assertDatabaseCount('user_agreements', 2);
        $this->assertDatabaseHas('user_agreements', [
            'user_id' => $user->user_id,
            'privacy_policy_version' => 'previous-privacy',
            'terms_of_use_version' => 'previous-terms',
        ]);
    }

    public function test_existing_role_authorization_is_unchanged_after_acknowledgment(): void
    {
        $maintenanceStaff = User::factory()->create(['role' => 'staff2']);

        $this->actingAs($maintenanceStaff)
            ->get(route('vehicles.index'))
            ->assertForbidden();
    }

    public function test_required_password_change_takes_precedence_then_agreement_is_enforced(): void
    {
        $user = User::factory()->create(['must_change_password' => true]);

        $this->actingAsUnacknowledged($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('settings.index'));

        $this->get(route('settings.index'))->assertOk();
    }

    public function test_agreement_submission_is_csrf_protected(): void
    {
        $user = User::factory()->create();

        // Laravel intentionally bypasses CSRF checks while running unit tests;
        // switch only this request to a non-testing environment to exercise it.
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->actingAsUnacknowledged($user)
            ->post(route('agreements.store'), ['acknowledgment' => '1'])
            ->assertStatus(419);

        $this->assertDatabaseCount('user_agreements', 0);
    }
}
