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

/**
 * 見積書・請求書のCRUDおよびPDF出力を扱うコントローラー。
 *
 * 明細（items）の作成・更新はInvoiceとの整合性を保つため
 * トランザクション内で行い、保存後は必ず
 * {@see Invoice::recalculateTotals()} で金額を再計算する。
 */
class InvoiceController extends Controller
{
    /**
     * ログイン中ユーザーの見積書・請求書一覧を取得する。
     * クエリパラメータ type / status / client_id で絞り込み可能。
     */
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

    /**
     * 見積書・請求書を明細ごと作成する。
     *
     * 書類番号はサーバー側で自動採番し、明細作成後に
     * 小計・税額・合計を再計算してから保存する。
     */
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

    /**
     * 見積書・請求書と明細をまとめて更新する。
     *
     * 明細は個別更新ではなく「全削除してから作り直す」方式を採用し、
     * 行の増減・並び替えを常に一貫した状態に保つ。
     */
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

    /**
     * 見積書・請求書をPDFとしてストリーミング出力する。
     *
     * Blade側でNoto Sans JPフォントを埋め込んでおり、日本語の
     * 明細・振込先情報も文字化けせずに出力できる。
     */
    public function pdf(Invoice $invoice)
    {
        $this->authorize('view', $invoice);

        $invoice->load('client', 'items', 'user');

        $pdf = Pdf::loadView('pdf.invoice', ['invoice' => $invoice])
            ->setPaper('a4');

        return $pdf->stream($invoice->number.'.pdf');
    }

    /**
     * 「プレフィックス-年-連番4桁」形式の書類番号を採番する。
     *
     * 単純な件数カウントだと、削除やシードデータによる欠番があると
     * 既存の番号と衝突する恐れがあるため、同一ユーザー・種別・年内で
     * 実際に使われている番号の最大値を求め、その次の値を採用する。
     * 同時リクエストによる採番の重複を防ぐため対象行をロックする。
     */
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
