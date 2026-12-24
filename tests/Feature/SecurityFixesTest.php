<?php

namespace Tests\Feature;

use App\Models\CollectionReceipt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_sixth_login_attempt_is_blocked(): void
    {
        $try = fn () => $this->from('/login')->post('/login', ['email' => 'a@b.com', 'password' => 'wrong']);
        for ($i = 0; $i < 5; $i++) {
            $try();
        }
        $try()->assertSessionHasErrors(['email' => 'Too many login attempts. Please wait one minute and try again.']);
    }

    public function test_receipt_number_continues_after_9999(): void
    {
        DB::statement('PRAGMA defer_foreign_keys=ON');
        $prefix = 'RCP-' . now()->format('Ym') . '-';
        foreach (['9999', '10000'] as $n) {
            DB::table('collection_receipts')->insert(['receipt_no' => $prefix . $n, 'case_id' => 1, 'amount' => 1, 'mode' => 'cash', 'status' => 'pending', 'collected_on' => now()]);
        }
        $this->assertSame($prefix . '10001', CollectionReceipt::nextNumber());
    }

    public function test_seeder_has_no_default_password(): void
    {
        config(['auth.super_admin' => ['email' => null, 'password' => null]]);
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $admin = User::where('email', 'admin@collectionpro.local')->firstOrFail();
        $this->assertFalse(Hash::check('Admin@123', $admin->password));
    }
}
