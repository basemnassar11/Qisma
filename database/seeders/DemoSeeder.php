<?php

namespace Database\Seeders;

use App\Actions\Bills\SaveBill;
use App\Enums\BillCategory as C;
use App\Enums\SplitMode;
use App\Ledger\Hundredths;
use App\Models\Invitation;
use App\Models\Member;
use App\Models\Settlement;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * An Arabic demo family in Amman, three Periods of JOD Bills through the real write path.
 * Logins: admin@example.test (the keeper, a Creditor) and viewer@example.test (an adult son, a Debtor), password "password".
 */
class DemoSeeder extends Seeder
{
    public function run(SaveBill $saveBill): void
    {
        // A day in a past month, never later than today, so an early-month seed has no future-dated rows.
        $date = fn (int $monthsAgo, int $day) => now()->subMonthsNoOverflow($monthsAgo)->day($day)->min(now())->toDateString();

        $admin = User::factory()->admin()->create(['name' => 'أبو خالد', 'email' => 'admin@example.test']);
        $viewer = User::factory()->create(['name' => 'خالد', 'email' => 'viewer@example.test']);

        $father = Member::create(['name' => 'أبو خالد', 'user_id' => $admin->id, 'default_bps' => 3000, 'is_active' => true]);
        $mother = Member::create(['name' => 'أم خالد', 'default_bps' => 2500, 'is_active' => true]);
        $son = Member::create(['name' => 'خالد', 'user_id' => $viewer->id, 'default_bps' => 2000, 'is_active' => true]);
        $daughter = Member::create(['name' => 'سلمى', 'default_bps' => 1500, 'is_active' => true]);
        $grandma = Member::create(['name' => 'الجدة فاطمة', 'default_bps' => 1000, 'is_active' => true]);
        Member::create(['name' => 'عمر', 'default_bps' => 0, 'is_active' => false]);

        // [months ago, day, title, category, JOD, payer, split, notes]
        $bills = [
            [2, 1, 'إيجار الشقة', C::Other, '350.00', $father, null, null],
            [2, 5, 'فاتورة الكهرباء', C::Electricity, '62.40', $father, null, null],
            [2, 7, 'فاتورة المياه', C::Water, '18.75', $mother, null, 'دورة المياه الفصلية'],
            [2, 10, 'اشتراك الإنترنت', C::Internet, '25.00', $father, null, null],
            [2, 14, 'مقاضي كارفور', C::Groceries, '84.30', $mother, null, null],
            [2, 20, 'صيانة الغسالة', C::Maintenance, '45.00', $father, [$father->id => '50', $mother->id => '50'], 'تغيير مضخة التصريف'],
            [1, 1, 'إيجار الشقة', C::Other, '350.00', $father, null, null],
            [1, 4, 'فاتورة الكهرباء', C::Electricity, '71.15', $father, null, null],
            [1, 8, 'فاتورة المياه', C::Water, '21.40', $mother, null, null],
            [1, 10, 'اشتراك الإنترنت', C::Internet, '25.00', $father, null, null],
            [1, 16, 'مقاضي السوق المركزي', C::Groceries, '112.60', $daughter, null, 'خضار وفواكه ولحوم للأسبوعين'],
            [1, 22, 'عشاء الإخوة', C::Other, '36.00', $daughter, [$son->id, $daughter->id], null],
            [0, 1, 'إيجار الشقة', C::Other, '350.00', $father, null, null],
            [0, 3, 'فاتورة الكهرباء', C::Electricity, '88.90', $father, null, 'زيادة بسبب المدفأة'],
            [0, 6, 'اشتراك الإنترنت', C::Internet, '25.00', $father, null, null],
            [0, 8, 'مقاضي كارفور', C::Groceries, '96.45', $mother, null, null],
            [0, 9, 'أدوية الجدة', C::Other, '27.50', $mother, [$grandma->id => '100'], 'ضغط وسكري'],
            [0, 11, 'إصلاح السخان', C::Maintenance, '60.00', $father, [$father->id, $mother->id, $grandma->id], null],
        ];

        foreach ($bills as [$monthsAgo, $day, $title, $category, $amount, $payer, $split, $notes]) {
            $saveBill([
                'title' => $title,
                'category' => $category->value,
                'amount' => Hundredths::fromDecimal($amount),
                'bill_date' => $date($monthsAgo, $day),
                'notes' => $notes,
                'paid_by_member_id' => $payer->id,
                ...match (true) {
                    $split === null => ['split_mode' => SplitMode::Default->value],
                    array_is_list($split) => ['split_mode' => SplitMode::Subset->value, 'participants' => $split],
                    default => ['split_mode' => SplitMode::Custom->value, 'participants' => array_keys($split), 'percentages' => array_map(fn (int|string $pct) => Hundredths::fromDecimal((string) $pct), $split)],
                },
            ], $admin);
        }

        foreach ([
            [1, 15, $mother, $father, '100.00', 'تحويل عبر كليك'],
            [1, 28, $son, $father, '150.00', 'نقداً'],
            [0, 10, $daughter, $mother, '40.00', null],
        ] as [$monthsAgo, $day, $from, $to, $amount, $note]) {
            Settlement::create([
                'from_member_id' => $from->id,
                'to_member_id' => $to->id,
                'amount' => Hundredths::fromDecimal($amount),
                'settled_at' => $date($monthsAgo, $day),
                'note' => $note,
                'created_by_user_id' => $admin->id,
            ]);
        }

        // ponytail: pending invite only shows in Members; its raw token is discarded, so re-invite to get a link.
        $mother->invitations()->create([
            'token_hash' => Invitation::hash(Str::random(40)),
            'expires_at' => now()->addDays(Invitation::VALID_DAYS),
            'created_by_user_id' => $admin->id,
        ]);
    }
}
