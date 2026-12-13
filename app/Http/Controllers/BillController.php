<?php

namespace App\Http\Controllers;

use App\Actions\Bills\SaveBill;
use App\Enums\BillCategory;
use App\Enums\SplitMode;
use App\Http\Requests\FilterBillsRequest;
use App\Http\Requests\StoreBillRequest;
use App\Http\Requests\UpdateBillRequest;
use App\Ledger\Piasters;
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
            'members' => Member::orderBy('id')->get(['id', 'name', 'is_active', 'default_bps']),
            'categories' => $this->categories(),
            'payer_id' => $request->user()->member?->id,
            'today' => now()->toDateString(),
        ]);
    }

    public function store(StoreBillRequest $request, SaveBill $saveBill): RedirectResponse
    {
        return to_route('bills.show', $saveBill($request->validated(), $request->user()));
    }

    public function edit(Bill $bill): Response
    {
        Gate::authorize('update', $bill);

        return Inertia::render('bills/Edit', [
            'bill' => [
                'id' => $bill->id,
                'title' => $bill->title,
                'category' => $bill->category,
                // Decimal string, the format the form posts back.
                'amount' => Piasters::toDecimal($bill->amount),
                'bill_date' => $bill->bill_date->toDateString(),
                'paid_by_member_id' => $bill->paid_by_member_id,
                'notes' => $bill->notes,
                'split_mode' => $bill->split_mode,
                'receipt' => $this->receipt($bill),
                // Default bills have no chosen participants; the form starts from everyone active.
                'participants' => $bill->split_mode === SplitMode::Default ? [] : $bill->shares->pluck('member_id'),
                'percentages' => $bill->split_mode === SplitMode::Custom
                    ? $bill->shares->mapWithKeys(fn ($share) => [$share->member_id => Piasters::toDecimal($share->bps)])
                    : [],
            ],
            'members' => Member::orderBy('id')->get(['id', 'name', 'is_active', 'default_bps']),
            'categories' => $this->categories(),
        ]);
    }

    public function update(UpdateBillRequest $request, Bill $bill, SaveBill $saveBill): RedirectResponse
    {
        return to_route('bills.show', $saveBill($request->validated(), $request->user(), $bill));
    }

    public function destroy(Bill $bill): RedirectResponse
    {
        Gate::authorize('delete', $bill);

        $bill->delete();

        return to_route('bills.index');
    }

    public function show(Request $request, Bill $bill): Response
    {
        Gate::authorize('view', $bill);

        $bill->load(['payer:id,name', 'creator:id,name', 'shares.member:id,name']);

        return Inertia::render('bills/Show', [
            'can' => [
                'update' => $request->user()->can('update', $bill),
                'delete' => $request->user()->can('delete', $bill),
            ],
            'bill' => [
                'id' => $bill->id,
                'title' => $bill->title,
                'category' => $bill->category,
                'amount' => $bill->amount,
                'bill_date' => $bill->bill_date->toDateString(),
                'notes' => $bill->notes,
                'split_mode' => $bill->split_mode,
                'receipt' => $this->receipt($bill),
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

    /** @return array{url: string, is_image: bool}|null */
    private function receipt(Bill $bill): ?array
    {
        return $bill->receipt_path === null ? null : [
            'url' => route('bills.receipt', $bill, false),
            'is_image' => ! str_ends_with($bill->receipt_path, '.pdf'),
        ];
    }

    /** @return list<string> */
    private function categories(): array
    {
        return array_column(BillCategory::cases(), 'value');
    }
}
