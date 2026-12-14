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

test('the index defaults to the current Period, newest first', function () {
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

test('the Period filter returns only that Period, inclusive of its first and last day', function () {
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

test('a malformed Period or unknown category falls back to the unfiltered view', function () {
    Bill::factory()->create(['category' => 'water', 'bill_date' => '2026-12-02']);
    Bill::factory()->create(['category' => 'internet', 'bill_date' => '2026-12-03']);

    $this->actingAs($this->user)->get(route('bills.index', ['month' => '2026-13', 'category' => 'rent']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.month', '2026-12')
            ->where('filters.category', null)
            ->has('bills.data', 2));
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

test('the index carries the month total and the viewer\'s share of it', function () {
    $me = Member::factory()->create(['user_id' => $this->user->id]);
    $other = Member::factory()->create();
    $mine = Bill::factory()->create(['amount' => 10000, 'bill_date' => '2026-12-05', 'category' => 'water']);
    BillShare::factory()->for($mine)->for($me)->create(['bps' => 4000, 'amount' => 4000]);
    BillShare::factory()->for($mine)->for($other)->create(['bps' => 6000, 'amount' => 6000]);
    $notMine = Bill::factory()->create(['amount' => 2500, 'bill_date' => '2026-12-06', 'category' => 'water']);
    BillShare::factory()->for($notMine)->for($other)->create(['bps' => 10000, 'amount' => 2500]);
    Bill::factory()->create(['amount' => 999, 'bill_date' => '2026-11-06']);
    Bill::factory()->create(['amount' => 777, 'bill_date' => '2026-12-06', 'category' => 'internet']);

    $this->actingAs($this->user)->get(route('bills.index', ['category' => 'water']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('my_member_id', $me->id)
            ->where('totals.all', 12500)
            ->where('totals.mine', 4000)
            ->where('bills.data.0.my_share', null)
            ->where('bills.data.1.my_share', 4000));
});

test('a viewer without a member gets no personal figures', function () {
    Bill::factory()->create(['amount' => 500, 'bill_date' => '2026-12-05']);

    $this->actingAs($this->user)->get(route('bills.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('my_member_id', null)
            ->where('totals.all', 500)
            ->where('totals.mine', null)
            ->where('bills.data.0.my_share', null));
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
            ->where('my_member_id', null)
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
