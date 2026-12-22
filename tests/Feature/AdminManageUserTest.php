<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\PtjDepartment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManageUserTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Create a test administrator.
     */
    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'ptj_id' => null,
        ])->refresh();
    }

    /**
     * Create a non-admin staff member.
     */
    private function createNonAdmin(): User
    {
        return User::factory()->create([
            'role' => 'bendahari',
            'ptj_id' => null,
        ])->refresh();
    }

    /**
     * Guests must authenticate before accessing Manage User.
     */
    public function test_guest_cannot_access_manage_user(): void
    {
        $this->get(route('admin.users.index'))
            ->assertRedirect(route('login'));

        $this->get(route('admin.users.create'))
            ->assertRedirect(route('login'));
    }

    /**
     * Admin can access the user directory and creation form.
     */
    public function test_admin_can_access_manage_user_pages(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.users.create'))
            ->assertOk();
    }

    /**
     * Non-admin users cannot access management pages.
     */
    public function test_non_admin_cannot_access_manage_user_pages(): void
    {
        $user = $this->createNonAdmin();

        $this->actingAs($user)
            ->get(route('admin.users.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('admin.users.create'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('admin.users.check-availability'))
            ->assertForbidden();
    }

    /**
     * Non-admin users cannot create, modify or deactivate users.
     */
    public function test_non_admin_cannot_modify_user_accounts(): void
    {
        $actor = $this->createNonAdmin();

        $target = User::factory()->create([
            'role' => 'finance_officer',
            'ptj_id' => null,
            'is_active' => true,
        ])->refresh();

        $this->actingAs($actor)
            ->post(route('admin.users.store'), [
                'user_name' => 'Unauthorized User',
                'staff_id' => 'UNAUTH001',
                'email' => 'unauthorized@example.com',
                'role' => 'bendahari',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertForbidden();

        $this->actingAs($actor)
            ->put(route('admin.users.update', $target), [
                'role' => 'bendahari',
            ])
            ->assertForbidden();

        $this->actingAs($actor)
            ->patch(route('admin.users.status', $target))
            ->assertForbidden();

        $this->assertDatabaseMissing('users', [
            'staff_id' => 'UNAUTH001',
        ]);

        $this->assertSame(
            'finance_officer',
            $target->fresh()->role
        );

        $this->assertTrue(
            $target->fresh()->is_active
        );
    }


/**
 * Admin can create a Bendahari account without PTJ mapping.
 */
public function test_admin_can_create_bendahari_account(): void
{
    $admin = $this->createAdmin();

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'user_name' => 'Test Bendahari',
            'staff_id' => 'TESTBEN001',
            'email' => 'testben001@example.com',
            'role' => 'bendahari',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.users.index'));

    $this->assertDatabaseHas('users', [
        'staff_id' => 'TESTBEN001',
        'email' => 'testben001@example.com',
        'role' => 'bendahari',
        'ptj_id' => null,
        'is_active' => 1,
    ]);

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $admin->getKey(),
        'action' => 'User Account Created',
    ]);
}

/**
 * Duplicate Staff ID and email must be rejected.
 */
public function test_admin_cannot_create_duplicate_staff_account(): void
{
    $admin = $this->createAdmin();

    User::factory()->create([
        'staff_id' => 'EXIST001',
        'email' => 'existing001@example.com',
    ]);

    $this->actingAs($admin)
        ->from(route('admin.users.create'))
        ->post(route('admin.users.store'), [
            'user_name' => 'Duplicate User',
            'staff_id' => 'EXIST001',
            'email' => 'existing001@example.com',
            'role' => 'bendahari',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])
        ->assertSessionHasErrors([
            'staff_id',
            'email',
        ]);

    $this->assertSame(
        1,
        User::where('staff_id', 'EXIST001')->count()
    );
}

/**
 * KJ account creation requires a PTJ department.
 */
public function test_kj_account_requires_ptj_department(): void
{
    $admin = $this->createAdmin();

    $this->actingAs($admin)
        ->from(route('admin.users.create'))
        ->post(route('admin.users.store'), [
            'user_name' => 'Test KJ',
            'staff_id' => 'TESTKJ001',
            'email' => 'testkj001@example.com',
            'role' => 'kj',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])
        ->assertSessionHasErrors('ptj_id');

    $this->assertDatabaseMissing('users', [
        'staff_id' => 'TESTKJ001',
    ]);
}


/**
 * Admin can update a user's role and the action is audited.
 */
public function test_admin_can_update_user_role(): void
{
    $admin = $this->createAdmin();

    $target = User::factory()->create([
        'role' => 'bendahari',
        'ptj_id' => null,
    ])->refresh();

    $department = PtjDepartment::create([
        'department_name' => 'Test Finance Department',
        'department_code' => 'TFIN',
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->put(route('admin.users.update', $target), [
            'role' => 'finance_officer',
        ])
        ->assertSessionHasErrors('ptj_id');

    $this->actingAs($admin)
        ->put(route('admin.users.update', $target), [
            'role' => 'finance_officer',
            'finance_permission' => 'approver',
            'ptj_id' => $department->getKey(),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.users.index'));

    $target->refresh();

    $this->assertSame('finance_officer', $target->role);
    $this->assertSame('approver', $target->finance_permission);
    $this->assertTrue($target->canApproveVoucher());
    $this->assertNull($target->ptj_id);
    $this->assertFalse($target->canPrepareLocalOrder());

    // Changing a central approver to a preparer requires an active PTJ.
    $this->put(route('admin.users.update', $target), [
        'role' => 'finance_officer', 'finance_permission' => 'preparer',
    ])->assertSessionHasErrors('ptj_id');
    $this->put(route('admin.users.update', $target), [
        'role' => 'finance_officer', 'finance_permission' => 'preparer',
        'ptj_id' => $department->getKey(),
    ])->assertSessionHasNoErrors();
    $target->refresh();
    $this->assertEquals($department->getKey(), $target->ptj_id);
    $this->assertTrue($target->canPrepareVoucher());
    $this->assertTrue($target->canPrepareLocalOrder());

    // Re-save an old departmental approver to remove the outdated mapping.
    $target->update(['finance_permission' => 'approver']);
    $this->assertFalse($target->fresh()->canApproveVoucher());
    $this->put(route('admin.users.update', $target), [
        'role' => 'finance_officer', 'finance_permission' => 'approver',
    ])->assertSessionHasNoErrors();
    $this->assertNull($target->fresh()->ptj_id);
    $this->assertTrue($target->fresh()->canApproveVoucher());

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $admin->getKey(),
        'action' => 'User Assignment Updated',
    ]);
}

public function test_finance_officer_creation_requires_active_ptj(): void
{
    $admin = $this->createAdmin();
    $department = PtjDepartment::create([
        'department_name' => 'Test Finance Department',
        'department_code' => 'TFIN',
        'is_active' => true,
    ]);
    $payload = [
        'user_name' => 'Test Finance Officer',
        'staff_id' => 'TESTFIN001',
        'email' => 'testfin001@example.com',
        'role' => 'finance_officer',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ];
    $this->actingAs($admin)->post(route('admin.users.store'), $payload)
        ->assertSessionHasErrors('ptj_id');
    $department->update(['is_active' => false]);
    $payload['ptj_id'] = $department->getKey();
    $this->post(route('admin.users.store'), $payload)->assertSessionHasErrors('ptj_id');
    $department->update(['is_active' => true]);
    $this->post(route('admin.users.store'), $payload)->assertSessionHasErrors('finance_permission');
    $payload['finance_permission'] = 'invalid';
    $this->post(route('admin.users.store'), $payload)->assertSessionHasErrors('finance_permission');
    $payload['finance_permission'] = 'preparer';
    $withoutPtj = $payload;
    unset($withoutPtj['ptj_id']);
    $this->post(route('admin.users.store'), $withoutPtj)->assertSessionHasErrors('ptj_id');
    $this->post(route('admin.users.store'), $payload)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.users.index'));
    $this->assertDatabaseHas('users', [
        'staff_id' => 'TESTFIN001',
        'role' => 'finance_officer',
        'finance_permission' => 'preparer',
        'ptj_id' => $department->getKey(),
    ]);
}

public function test_admin_can_create_central_finance_approver_without_ptj(): void
{
    $admin = $this->createAdmin();
    $this->actingAs($admin)->post(route('admin.users.store'), [
        'user_name' => 'Central Approver',
        'staff_id' => 'TESTAPP001',
        'email' => 'testapp001@example.com',
        'role' => 'finance_officer',
        'finance_permission' => 'approver',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertSessionHasNoErrors()->assertRedirect(route('admin.users.index'));

    $approver = User::where('staff_id', 'TESTAPP001')->firstOrFail();
    $this->assertNull($approver->ptj_id);
    $this->assertTrue($approver->canApproveVoucher());
    $this->assertFalse($approver->canPrepareVoucher());
    $this->assertFalse($approver->canPrepareLocalOrder());
}

/**
 * Admin can deactivate and reactivate a staff account.
 */
public function test_admin_can_deactivate_and_reactivate_user(): void
{
    $admin = $this->createAdmin();

    $target = User::factory()->create([
        'role' => 'bendahari',
        'ptj_id' => null,
        'is_active' => true,
    ])->refresh();

    // Deactivate account.
    $this->actingAs($admin)
        ->patch(route('admin.users.status', $target))
        ->assertRedirect(route('admin.users.index'));

    $this->assertFalse($target->fresh()->is_active);

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $admin->getKey(),
        'action' => 'User Account Deactivated',
    ]);

    // Reactivate the same account.
    $this->actingAs($admin)
        ->patch(route('admin.users.status', $target))
        ->assertRedirect(route('admin.users.index'));

    $this->assertTrue($target->fresh()->is_active);

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $admin->getKey(),
        'action' => 'User Account Reactivated',
    ]);
}

/**
 * The protected Admin account cannot be modified or deactivated.
 */
public function test_admin_account_is_protected(): void
{
    $admin = $this->createAdmin();

    // Attempt to change the administrator's role.
    $this->actingAs($admin)
        ->put(route('admin.users.update', $admin), [
            'role' => 'bendahari',
        ])
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('error');

    $this->assertSame('admin', $admin->fresh()->role);

    // Attempt to deactivate the administrator.
    $this->actingAs($admin)
        ->patch(route('admin.users.status', $admin))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('error');

    $this->assertTrue($admin->fresh()->is_active);
}


}
