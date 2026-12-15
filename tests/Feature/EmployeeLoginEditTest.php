<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EmployeeLoginEditTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $u = User::factory()->create();
        $u->assignRole('Super Admin');

        return $u;
    }

    private function employeeWithLogin(string $role = 'FOS', string $email = 'emp@example.com', string $mobile = '9000000001'): array
    {
        $user = User::create(['name' => 'Emp One', 'email' => $email, 'mobile_number' => $mobile, 'password' => 'oldpassword1']);
        $user->assignRole($role);
        $employee = Employee::create(['employee_id' => 'L' . $user->id, 'name_as_per_aadhaar' => 'Emp One']);
        $employee->forceFill(['user_id' => $user->id])->save();

        return [$employee, $user];
    }

    public function test_edit_login_changes_email_mobile_role_and_password(): void
    {
        $admin = $this->admin();
        [$employee, $user] = $this->employeeWithLogin();

        $this->actingAs($admin)->put("/employees/{$employee->id}/login", [
            'email' => 'New@Example.com', 'mobile_number' => '9111111111', 'role' => 'TCO',
            'password' => 'brandnewpass1', 'password_confirmation' => 'brandnewpass1', 'is_active' => '1',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('new@example.com', $user->email);
        $this->assertSame('9111111111', $user->mobile_number);
        $this->assertTrue($user->hasRole('TCO') && !$user->hasRole('FOS'));
        $this->assertTrue(Hash::check('brandnewpass1', $user->password));
    }

    public function test_blank_password_keeps_the_old_one(): void
    {
        $admin = $this->admin();
        [$employee, $user] = $this->employeeWithLogin();

        $this->actingAs($admin)->put("/employees/{$employee->id}/login", [
            'email' => 'emp@example.com', 'mobile_number' => '9000000001', 'role' => 'FOS', 'password' => '', 'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('oldpassword1', $user->fresh()->password));
    }

    public function test_disabled_login_cannot_sign_in_by_email_or_mobile(): void
    {
        $admin = $this->admin();
        [$employee, $user] = $this->employeeWithLogin();
        $employee->update(['employee_status' => 'active']);

        $this->actingAs($admin)->put("/employees/{$employee->id}/login", [
            'email' => 'emp@example.com', 'mobile_number' => '9000000001', 'role' => 'FOS',
        ])->assertSessionHasNoErrors(); // is_active unchecked => disabled
        $this->assertFalse((bool) $user->fresh()->is_active);

        \Illuminate\Support\Facades\Auth::guard("web")->logout();
        $this->post('/login', ['email' => 'emp@example.com', 'password' => 'oldpassword1'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => '9000000001', 'password' => 'oldpassword1'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_new_password_works_for_login(): void
    {
        $admin = $this->admin();
        [$employee, $user] = $this->employeeWithLogin();

        $this->actingAs($admin)->put("/employees/{$employee->id}/login", [
            'email' => 'emp@example.com', 'mobile_number' => '9000000001', 'role' => 'FOS',
            'password' => 'resetpass123', 'password_confirmation' => 'resetpass123', 'is_active' => '1',
        ])->assertSessionHasNoErrors();

        \Illuminate\Support\Facades\Auth::guard("web")->logout();
        $this->post('/login', ['email' => 'emp@example.com', 'password' => 'resetpass123'])->assertRedirect(route('fos.dashboard'));
    }

    public function test_duplicate_email_and_bad_values_are_rejected(): void
    {
        $admin = $this->admin();
        [$employee] = $this->employeeWithLogin();
        $this->employeeWithLogin('FOS', 'other@example.com', '9222222222'); // second login

        $this->actingAs($admin)->put("/employees/{$employee->id}/login", [
            'email' => 'other@example.com', 'mobile_number' => '123', 'role' => 'Super Admin', 'password' => 'short', 'password_confirmation' => 'x',
        ])->assertSessionHasErrors(['email', 'mobile_number', 'role', 'password']);
    }

    public function test_super_admin_login_cannot_be_edited_and_fos_cannot_edit(): void
    {
        $admin = $this->admin();
        $adminEmployee = Employee::create(['employee_id' => 'SA1', 'name_as_per_aadhaar' => 'Boss']);
        $adminEmployee->forceFill(['user_id' => $admin->id])->save();
        $this->actingAs($admin)->put("/employees/{$adminEmployee->id}/login", ['email' => 'x@example.com', 'role' => 'FOS'])->assertForbidden();

        [$employee] = $this->employeeWithLogin();
        $fos = User::factory()->create();
        $fos->assignRole('FOS');
        $this->actingAs($fos)->put("/employees/{$employee->id}/login", ['email' => 'x@example.com', 'role' => 'FOS']);
        $this->assertSame('emp@example.com', $employee->user->fresh()->email);
    }

    public function test_employee_list_shows_edit_login_button(): void
    {
        $admin = $this->admin();
        [$employee] = $this->employeeWithLogin();
        $this->actingAs($admin)->get('/employees')->assertOk()->assertSee("editLogin{$employee->id}", false)->assertSee('Save Login');
    }

    public function test_admin_can_change_employee_password_with_six_characters(): void
    {
        $admin = $this->admin();
        [$employee, $user] = $this->employeeWithLogin();

        $this->actingAs($admin)->put("/employees/{$employee->id}/password", [
            'password' => 'abc123', 'password_confirmation' => 'abc123',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertTrue(Hash::check('abc123', $user->fresh()->password));

        $this->actingAs($admin)->put("/employees/{$employee->id}/password", [
            'password' => 'abc12', 'password_confirmation' => 'abc12',
        ])->assertSessionHasErrors('password');
    }

    public function test_employee_list_shows_change_password_button(): void
    {
        $admin = $this->admin();
        [$employee] = $this->employeeWithLogin();
        $this->actingAs($admin)->get('/employees')->assertOk()->assertSee("changePassword{$employee->id}", false);
    }
}
