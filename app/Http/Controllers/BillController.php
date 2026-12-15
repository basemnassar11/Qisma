<?php

namespace App\Http\Controllers;

use App\Actions\Bills\BillForm;
use App\Actions\Bills\SaveBill;
use App\Enums\BillCategory;
use App\Http\Requests\FilterBillsRequest;
use App\Http\Requests\StoreBillRequest;
use App\Http\Requests\UpdateBillRequest;
use App\Models\Bill;
use App\Models\BillShare;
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

        $period = $request->period();
        $category = $request->validated('category');

        $myId = $request->user()->member?->id;

        $filtered = Bill::query()
            ->inPeriod($period)
            ->when($category, fn ($query) => $query->where('category', $category));

        $bills = (clone $filtered)
            ->with('payer:id,name')
            ->when($myId, fn ($query) => $query->withSum(['shares as my_share' => fn ($q) => $q->where('member_id', $myId)], 'amount'))
            ->orderByDesc('bill_date')->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Bill $bill) => [...$bill->toRow(), 'my_share' => $bill->getAttribute('my_share') === null ? null : (int) $bill->getAttribute('my_share')]);

        return Inertia::render('bills/Index', [
            'my_member_id' => $myId,
            'totals' => [
                'all' => (int) (clone $filtered)->sum('amount'),
                'mine' => $myId ? (int) BillShare::where('member_id', $myId)
                    ->whereIn('bill_id', (clone $filtered)->select('id'))
                    ->sum('amount') : null,
            ],
            'bills' => $bills,
            'period' => $period->toArray(),
            'filters' => ['category' => $category],
            'categories' => $this->categories(),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Bill::class);

        return Inertia::render('bills/Create', [
            'members' => BillForm::members(),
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
            'bill' => [...BillForm::values($bill), 'receipt' => $this->receipt($bill)],
            'members' => BillForm::members(),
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
            'my_member_id' => $request->user()->member?->id,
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
