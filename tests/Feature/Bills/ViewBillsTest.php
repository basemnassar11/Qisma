<?php

use App\Models\Bill;
use App\Models\BillShare;
use App\Models\Member;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2026-12-15');
    $this->user = User::factory()->create();
});

test('the index defaults to the current month, newest first', function () {
    Bill::factory()->create(['title' => 'Old', 'bill_date' => '2026-12-01']);
    Bill::factory()->create(['title' => 'New', 'bill_date' => '2026-12-10']);
    Bill::factory()->create(['title' => 'Last month', 'bill_date' => '2026-11-30']);

    $this->actingAs($this->user)->get(route('bills.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('bills/Index')
            ->where('filters.month', '2026-12')
            ->where('filters.category', null)
            ->has('bills.data', 2)
            ->where('bills.data.0.title', 'New')
            ->where('bills.data.1.title', 'Old'));
});

test('the month filter returns only that month, inclusive of its first and last day', function () {
    Bill::factory()->create(['title' => 'First', 'bill_date' => '2026-11-01']);
    Bill::factory()->create(['title' => 'Last', 'bill_date' => '2026-11-30']);
    Bill::factory()->create(['title' => 'Before', 'bill_date' => '2026-10-31']);
    Bill::factory()->create(['title' => 'After', 'bill_date' => '2026-12-01']);

    $this->actingAs($this->user)->get(route('bills.index', ['month' => '2026-11']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('bills.data', 2)
            ->where('bills.data.0.title', 'Last')
            ->where('bills.data.1.title', 'First'));
});

test('the category filter narrows the month', function () {
    Bill::factory()->create(['category' => 'water', 'bill_date' => '2026-12-02']);
    Bill::factory()->create(['category' => 'water', 'bill_date' => '2026-11-02']);
    Bill::factory()->create(['category' => 'internet', 'bill_date' => '2026-12-02']);

    $this->actingAs($this->user)->get(route('bills.index', ['category' => 'water']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('bills.data', 1)
            ->where('bills.data.0.category', 'water')
            ->where('filters.category', 'water'));
});

test('invalid filters are rejected', function () {
    $this->actingAs($this->user)->get(route('bills.index', ['month' => '2026-13', 'category' => 'rent']))
        ->assertSessionHasErrors(['month', 'category']);
});

test('the index paginates', function () {
    Bill::factory()->count(20)->create(['bill_date' => '2026-12-02']);

    $this->actingAs($this->user)->get(route('bills.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('bills.data', 15)
            ->where('bills.last_page', 2));

    $this->actingAs($this->user)->get(route('bills.index', ['page' => 2]))
        ->assertInertia(fn (Assert $page) => $page->has('bills.data', 5));
});

test('soft-deleted bills are not listed', function () {
    Bill::factory()->create(['bill_date' => '2026-12-02'])->delete();

    $this->actingAs($this->user)->get(route('bills.index'))
        ->assertInertia(fn (Assert $page) => $page->has('bills.data', 0));
});

test('the detail page shows the payer and every share', function () {
    $payer = Member::factory()->create(['name' => 'Mahmoud']);
    $other = Member::factory()->create(['name' => 'Sara']);
    $bill = Bill::factory()->create([
        'paid_by_member_id' => $payer->id, 'amount' => 10001, 'notes' => 'Late fee included',
    ]);
    BillShare::factory()->for($bill)->for($payer)->create(['bps' => 6000, 'amount' => 6001]);
    BillShare::factory()->for($bill)->for($other)->create(['bps' => 4000, 'amount' => 4000]);

    $this->actingAs($this->user)->get(route('bills.show', $bill))
        ->assertInertia(fn (Assert $page) => $page
            ->component('bills/Show')
            ->where('bill.amount', 10001)
            ->where('bill.notes', 'Late fee included')
            ->where('bill.payer.name', 'Mahmoud')
            ->has('bill.shares', 2)
            ->where('bill.shares.0.member.name', 'Mahmoud')
            ->where('bill.shares.0.amount', 6001)
            ->where('bill.shares.1.amount', 4000));
});

test('a deleted bill has no detail page', function () {
    $bill = Bill::factory()->create();
    $bill->delete();

    $this->actingAs($this->user)->get(route('bills.show', $bill))->assertNotFound();
});
