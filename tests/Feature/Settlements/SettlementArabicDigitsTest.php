<?php

use App\Models\Member;
use App\Models\Settlement;
use App\Models\User;

beforeEach(function () {
    $this->basem = Member::factory()->create();
    $this->mahmoud = Member::factory()->create();
    $this->user = User::factory()->create();
});

function arabicSettlementPayload(Member $from, Member $to, string $amount): array
{
    return [
        'from_member_id' => $from->id,
        'to_member_id' => $to->id,
        'amount' => $amount,
        'settled_at' => '2026-12-05',
    ];
}

test('a settlement created with Arabic keyboard digits stores the same piasters as ASCII', function (string $amount, int $piasters) {
    $this->actingAs($this->user)
        ->post(route('settlements.store'), arabicSettlementPayload($this->mahmoud, $this->basem, $amount))
        ->assertSessionHasNoErrors();

    expect(Settlement::sole()->amount)->toBe($piasters);
})->with([
    'Arabic-Indic digits and decimal separator' => ['١٢٣٫٥٠', 12350],
    'Arabic-Indic digits with a dot' => ['١٢٣.٥٠', 12350],
    'Persian digits' => ['۱۲۳', 12300],
]);

test('a settlement updated with Arabic keyboard digits stores the same piasters as ASCII', function (string $amount, int $piasters) {
    $settlement = Settlement::factory()->for($this->user, 'creator')->create(['amount' => 1000]);

    $this->actingAs($this->user)
        ->put(route('settlements.update', $settlement), arabicSettlementPayload($this->mahmoud, $this->basem, $amount))
        ->assertSessionHasNoErrors();

    expect($settlement->fresh()->amount)->toBe($piasters);
})->with([
    'Arabic-Indic digits and decimal separator' => ['١٢٣٫٥٠', 12350],
    'Persian digits' => ['۱۲۳', 12300],
]);
