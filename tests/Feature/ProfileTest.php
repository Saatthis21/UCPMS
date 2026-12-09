<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk();
    }

    public function test_profile_email_and_phone_can_be_updated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch('/profile', [
                'email' => 'updated@example.com',
                'user_phone_number' => '0123456789',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('updated@example.com', $user->email);
        $this->assertSame('0123456789', $user->user_phone_number);
    }

    public function test_email_verification_is_unchanged_when_email_is_unchanged(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch('/profile', [
                'email' => $user->email,
                'user_phone_number' => '0123456789',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull(
            $user->refresh()->email_verified_at
        );
    }

    public function test_profile_cannot_change_restricted_account_fields(): void
    {
        $user = User::factory()->create();

        // Reload the values exactly as stored in MySQL.
        $user->refresh();

        $originalStaffId = $user->staff_id;
        $originalName = $user->user_name;
        $originalRole = $user->role;

        $this->actingAs($user)
            ->patch('/profile', [
                'email' => $user->email,
                'user_name' => 'Unauthorized Name',
                'staff_id' => 'FAKE123',
                'role' => 'PTJ',
                'is_active' => false,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame($originalStaffId, $user->staff_id);
        $this->assertSame($originalName, $user->user_name);
        $this->assertSame($originalRole, $user->role);
        $this->assertTrue($user->is_active);
    }

    public function test_user_can_change_password_with_correct_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch('/profile', [
                'email' => $user->email,
                'current_password' => 'password',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertTrue(
            Hash::check('NewPassword123!', $user->fresh()->password)
        );
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'email' => $user->email,
                'current_password' => 'wrong-password',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertSessionHasErrors('current_password')
            ->assertRedirect('/profile');

        $this->assertTrue(
            Hash::check('password', $user->fresh()->password)
        );
    }

    public function test_invalid_phone_number_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'email' => $user->email,
                'user_phone_number' => 'invalid-phone',
            ])
            ->assertSessionHasErrors('user_phone_number')
            ->assertRedirect('/profile');
    }

    public function test_user_cannot_delete_their_own_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ])
            ->assertStatus(405);

        $this->assertAuthenticatedAs($user);

        $this->assertDatabaseHas('users', [
            'user_id' => $user->user_id,
        ]);
    }
}
