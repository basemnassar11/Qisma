<?php

use App\Models\Bill;
use App\Models\Member;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => Storage::fake('local'));

/** A signed-in User linked to the only Member (100%), who pays. */
function receiptUser(): array
{
    $user = User::factory()->create();
    $member = Member::factory()->for($user)->bps(10000)->create();

    return [$user, $member];
}

function receiptPayload(Member $payer, array $overrides = []): array
{
    return [
        'title' => 'Electricity', 'category' => 'electricity', 'amount' => '100.00',
        'bill_date' => '2026-12-05', 'paid_by_member_id' => $payer->id,
        ...$overrides,
    ];
}

test('a bill can be created with an image receipt', function () {
    [$user, $member] = receiptUser();

    $this->actingAs($user)->post(route('bills.store'), receiptPayload($member, [
        'receipt' => UploadedFile::fake()->image('receipt.jpg'),
    ]))->assertSessionHasNoErrors();

    $bill = Bill::sole();
    expect($bill->receipt_path)->not->toBeNull();
    Storage::disk('local')->assertExists($bill->receipt_path);
});

test('a bill can be created with a pdf receipt', function () {
    [$user, $member] = receiptUser();

    $this->actingAs($user)->post(route('bills.store'), receiptPayload($member, [
        'receipt' => UploadedFile::fake()->create('receipt.pdf', 500, 'application/pdf'),
    ]))->assertSessionHasNoErrors();

    Storage::disk('local')->assertExists(Bill::sole()->receipt_path);
});

test('a bill needs no receipt', function () {
    [$user, $member] = receiptUser();

    $this->actingAs($user)->post(route('bills.store'), receiptPayload($member))->assertSessionHasNoErrors();

    expect(Bill::sole()->receipt_path)->toBeNull();
});

test('a receipt over 5 MB or of a disallowed type is rejected', function (UploadedFile $file) {
    [$user, $member] = receiptUser();

    $this->actingAs($user)->post(route('bills.store'), receiptPayload($member, ['receipt' => $file]))
        ->assertSessionHasErrors('receipt');

    expect(Bill::count())->toBe(0);
    expect(Storage::disk('local')->allFiles())->toBe([]);
})->with([
    '6 MB pdf' => fn () => UploadedFile::fake()->create('big.pdf', 6144, 'application/pdf'),
    'exe' => fn () => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'),
    'svg' => fn () => UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml'),
]);

test('a receipt of exactly 5 MB is accepted', function () {
    [$user, $member] = receiptUser();

    $this->actingAs($user)->post(route('bills.store'), receiptPayload($member, [
        'receipt' => UploadedFile::fake()->create('max.pdf', 5120, 'application/pdf'),
    ]))->assertSessionHasNoErrors();
});

test('guests cannot download a receipt but signed-in users can', function () {
    [$user, $member] = receiptUser();
    $this->actingAs($user)->post(route('bills.store'), receiptPayload($member, [
        'receipt' => UploadedFile::fake()->create('receipt.pdf', 10, 'application/pdf'),
    ]));
    $bill = Bill::sole();
    auth()->logout();

    $this->get(route('bills.receipt', $bill))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())->get(route('bills.receipt', $bill))->assertOk();
});

test('a bill without a receipt has no receipt to download', function () {
    $bill = Bill::factory()->create();

    $this->actingAs(User::factory()->create())->get(route('bills.receipt', $bill))->assertNotFound();
});

test('receipts are stored on the private disk, outside the public web root', function () {
    [$user, $member] = receiptUser();
    $this->actingAs($user)->post(route('bills.store'), receiptPayload($member, [
        'receipt' => UploadedFile::fake()->image('receipt.jpg'),
    ]));

    $path = Bill::sole()->receipt_path;

    Storage::disk('public')->assertMissing($path);
    expect(config('filesystems.disks.local.root'))->not->toContain('public');
});

test('replacing a receipt removes the old file', function () {
    [$user, $member] = receiptUser();
    $this->actingAs($user)->post(route('bills.store'), receiptPayload($member, [
        'receipt' => UploadedFile::fake()->image('old.jpg'),
    ]));
    $bill = Bill::sole();
    $old = $bill->receipt_path;

    $this->actingAs($user)->put(route('bills.update', $bill), receiptPayload($member, [
        'receipt' => UploadedFile::fake()->image('new.png'),
    ]))->assertSessionHasNoErrors();

    $new = $bill->refresh()->receipt_path;
    expect($new)->not->toBe($old);
    Storage::disk('local')->assertMissing($old);
    Storage::disk('local')->assertExists($new);
});

test('editing without a receipt field keeps the receipt', function () {
    [$user, $member] = receiptUser();
    $this->actingAs($user)->post(route('bills.store'), receiptPayload($member, [
        'receipt' => UploadedFile::fake()->image('keep.jpg'),
    ]));
    $bill = Bill::sole();

    $this->actingAs($user)->put(route('bills.update', $bill), receiptPayload($member, ['title' => 'Renamed']));

    Storage::disk('local')->assertExists($bill->refresh()->receipt_path);
});

test('a receipt can be removed on edit', function () {
    [$user, $member] = receiptUser();
    $this->actingAs($user)->post(route('bills.store'), receiptPayload($member, [
        'receipt' => UploadedFile::fake()->image('gone.jpg'),
    ]));
    $bill = Bill::sole();
    $old = $bill->receipt_path;

    $this->actingAs($user)->put(route('bills.update', $bill), receiptPayload($member, ['remove_receipt' => true]))
        ->assertSessionHasNoErrors();

    expect($bill->refresh()->receipt_path)->toBeNull();
    Storage::disk('local')->assertMissing($old);
});

test('the show and edit pages say whether a receipt exists', function () {
    [$user, $member] = receiptUser();
    $this->actingAs($user)->post(route('bills.store'), receiptPayload($member, [
        'receipt' => UploadedFile::fake()->create('r.pdf', 10, 'application/pdf'),
    ]));
    $bill = Bill::sole();

    $this->actingAs($user)->get(route('bills.show', $bill))->assertInertia(fn (Assert $page) => $page
        ->where('bill.receipt.url', route('bills.receipt', $bill, false))
        ->where('bill.receipt.is_image', false));
    $this->actingAs($user)->get(route('bills.edit', $bill))->assertInertia(fn (Assert $page) => $page
        ->where('bill.receipt.url', route('bills.receipt', $bill, false)));
});

test('a deleted bill keeps its receipt file for inspection', function () {
    [$user, $member] = receiptUser();
    $this->actingAs($user)->post(route('bills.store'), receiptPayload($member, [
        'receipt' => UploadedFile::fake()->image('r.jpg'),
    ]));
    $bill = Bill::sole();

    $this->actingAs($user)->delete(route('bills.destroy', $bill));

    Storage::disk('local')->assertExists($bill->receipt_path);
});
