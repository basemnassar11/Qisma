<?php

use App\Ledger\Ledger;

test('net balance = paid + sent - owed - received', function () {
    $rows = [
        ['member_id' => 1, 'paid' => 30000],                      // paid a 300.00 bill
        ['member_id' => 1, 'owed' => 10000],                      // own share
        ['member_id' => 2, 'owed' => 10000],
        ['member_id' => 3, 'owed' => 10000],
        ['member_id' => 2, 'sent' => 5000, 'received' => 0],      // 2 paid 3 back 50.00
        ['member_id' => 3, 'received' => 5000],
    ];

    expect(Ledger::balances($rows))->toBe([1 => 20000, 2 => -5000, 3 => -15000]);
});

test('multiple rows per member are summed and missing fields count as zero', function () {
    expect(Ledger::balances([
        ['member_id' => 4, 'paid' => 100],
        ['member_id' => 4, 'paid' => 250, 'owed' => 50],
    ]))->toBe([4 => 300]);
});

test('every member already settled gives zero balances', function () {
    expect(Ledger::balances([
        ['member_id' => 1, 'paid' => 500, 'owed' => 500],
        ['member_id' => 2, 'owed' => 100, 'sent' => 100],
        ['member_id' => 3, 'received' => 100, 'paid' => 300, 'owed' => 200],
    ]))->toBe([1 => 0, 2 => 0, 3 => 0]);
});

test('no rows gives no balances', function () {
    expect(Ledger::balances([]))->toBe([]);
});
