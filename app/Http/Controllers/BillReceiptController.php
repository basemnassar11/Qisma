<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Streams a Bill's receipt from the private disk to signed-in users; the file has no public URL. */
class BillReceiptController extends Controller
{
    public function __invoke(Bill $bill): StreamedResponse
    {
        Gate::authorize('view', $bill);

        abort_if($bill->receipt_path === null, 404);

        return Storage::disk('local')->response($bill->receipt_path);
    }
}
