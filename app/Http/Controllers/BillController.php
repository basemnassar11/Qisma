<?php

namespace App\Http\Controllers;

use App\Actions\Bills\CreateBill;
use App\Enums\BillCategory;
use App\Http\Requests\FilterBillsRequest;
use App\Http\Requests\StoreBillRequest;
use App\Models\Bill;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BillController extends Controller
{
    public function index(FilterBillsRequest $request): Response
    {
        Gate::authorize('viewAny', Bill::class);

        $month = $request->validated('month') ?? now()->format('Y-m');
        $category = $request->validated('category');

        $bills = Bill::query()
            ->with('payer:id,name')
            ->inMonth($month)
            ->when($category, fn ($query) => $query->where('category', $category))
            ->orderByDesc('bill_date')->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Bill $bill) => [
                'id' => $bill->id,
                'title' => $bill->title,
                'category' => $bill->category,
                'amount' => $bill->amount,
                'bill_date' => $bill->bill_date->toDateString(),
                'payer' => $bill->payer->name,
            ]);

        return Inertia::render('bills/Index', [
            'bills' => $bills,
            'filters' => ['month' => $month, 'category' => $category],
            'categories' => $this->categories(),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Bill::class);

        return Inertia::render('bills/Create', [
            'members' => Member::orderBy('id')->get(['id', 'name', 'is_active']),
            'categories' => $this->categories(),
            'payer_id' => $request->user()->member?->id,
            'today' => now()->toDateString(),
        ]);
    }

    public function store(StoreBillRequest $request, CreateBill $createBill): RedirectResponse
    {
        $bill = $createBill($request->validated(), $request->user());

        return to_route('bills.show', $bill);
    }

    public function show(Bill $bill): Response
    {
        Gate::authorize('view', $bill);

        $bill->load(['payer:id,name', 'creator:id,name', 'shares.member:id,name']);

        return Inertia::render('bills/Show', [
            'bill' => [
                'id' => $bill->id,
                'title' => $bill->title,
                'category' => $bill->category,
                'amount' => $bill->amount,
                'bill_date' => $bill->bill_date->toDateString(),
                'notes' => $bill->notes,
                'split_mode' => $bill->split_mode,
                'payer' => $bill->payer,
                'created_by' => $bill->creator?->name,
                'shares' => $bill->shares->map(fn ($share) => [
                    'member' => $share->member,
                    'bps' => $share->bps,
                    'amount' => $share->amount,
                ]),
            ],
        ]);
    }

    /** @return list<string> */
    private function categories(): array
    {
        return array_column(BillCategory::cases(), 'value');
    }
}
