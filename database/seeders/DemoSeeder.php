<?php

namespace Database\Seeders;

use App\Models\Bill;
use App\Models\Member;
use App\Models\Settlement;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * A valid sample family for trying the app in a browser, password `password`:
 * - admin@example.test: the keeper, owed money (له).
 * - viewer@example.test: a non-admin Member who owes (مكسور عليه), so the Transfer Plan also has
 *   lines that don't involve them.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin', 'email' => 'admin@example.test']);
        $a = Member::factory()->create(['name' => $admin->name, 'user_id' => $admin->id, 'default_bps' => 4000]);
        $b = Member::factory()->bps(3000)->create();
        $c = Member::factory()->bps(3000)->create();
        $viewer = User::factory()->create(['name' => 'Viewer', 'email' => 'viewer@example.test']);
        $d = Member::factory()->create(['name' => $viewer->name, 'user_id' => $viewer->id]);

        Bill::factory()->sharedBy($a, $b, $c)->create(['paid_by_member_id' => $a->id, 'amount' => 90000, 'created_by_user_id' => $admin->id]);
        Bill::factory()->sharedBy($a, $b)->create(['paid_by_member_id' => $b->id, 'amount' => 12345, 'created_by_user_id' => $admin->id]);
        Bill::factory()->sharedBy($b, $c)->create(['paid_by_member_id' => $c->id, 'amount' => 5000, 'created_by_user_id' => $admin->id]);
        Bill::factory()->sharedBy($a, $d)->create(['paid_by_member_id' => $a->id, 'amount' => 6000, 'created_by_user_id' => $admin->id]);
        Settlement::factory()->create(['from_member_id' => $b->id, 'to_member_id' => $a->id, 'amount' => 10000, 'created_by_user_id' => $admin->id]);
    }
}
