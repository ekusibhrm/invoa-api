<?php

namespace App\Http\Controllers\Api;

use App\Enums\InvoiceType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\UpdateInvoiceRequest;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Invoice::class);

        $invoices = $request->user()
            ->invoices()
            ->with('client')
            ->when($request->string('type')->isNotEmpty(), fn ($query) => $query->where('type', $request->string('type')))
            ->when($request->string('status')->isNotEmpty(), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->integer('client_id'), fn ($query, $clientId) => $query->where('client_id', $clientId))
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->get();

        return InvoiceResource::collection($invoices);
    }

    public function store(StoreInvoiceRequest $request)
    {
        $this->authorize('create', Invoice::class);

        $invoice = DB::transaction(function () use ($request) {
            $invoice = $request->user()->invoices()->create([
                ...$request->safe()->except('items'),
                'number' => $this->generateNumber($request->user()->id, $request->validated('type')),
            ]);

            foreach ($request->validated('items') as $index => $item) {
                $invoice->items()->create([...$item, 'sort_order' => $index]);
            }

            $invoice->recalculateTotals();

            return $invoice;
        });

        return new InvoiceResource($invoice->load('client', 'items'));
    }

    public function show(Invoice $invoice)
    {
        $this->authorize('view', $invoice);

        return new InvoiceResource($invoice->load('client', 'items'));
    }

    public function update(UpdateInvoiceRequest $request, Invoice $invoice)
    {
        $this->authorize('update', $invoice);

        DB::transaction(function () use ($request, $invoice) {
            $invoice->update($request->safe()->except('items'));

            $invoice->items()->delete();
            foreach ($request->validated('items') as $index => $item) {
                $invoice->items()->create([...$item, 'sort_order' => $index]);
            }

            $invoice->recalculateTotals();
        });

        return new InvoiceResource($invoice->load('client', 'items'));
    }

    public function destroy(Invoice $invoice)
    {
        $this->authorize('delete', $invoice);

        $invoice->delete();

        return response()->noContent();
    }

    public function pdf(Invoice $invoice)
    {
        $this->authorize('view', $invoice);

        $invoice->load('client', 'items', 'user');

        $pdf = Pdf::loadView('pdf.invoice', ['invoice' => $invoice])
            ->setPaper('a4');

        return $pdf->stream($invoice->number.'.pdf');
    }

    private function generateNumber(int $userId, string $type): string
    {
        $prefix = InvoiceType::from($type)->numberPrefix();
        $year = now()->format('Y');

        $lastSequence = Invoice::where('user_id', $userId)
            ->where('type', $type)
            ->where('number', 'like', "{$prefix}-{$year}-%")
            ->lockForUpdate()
            ->pluck('number')
            ->map(fn (string $number) => (int) substr($number, -4))
            ->max();

        return sprintf('%s-%s-%04d', $prefix, $year, ($lastSequence ?? 0) + 1);
    }
}
