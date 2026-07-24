<?php

namespace App\Http\Controllers\Api;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Http\Controllers\Controller;
use App\Http\Resources\InvoiceResource;
use Illuminate\Http\Request;

/**
 * ダッシュボード表示用の集計データを提供するコントローラー。
 */
class DashboardController extends Controller
{
    /**
     * ログイン中ユーザーの入金済み・請求中の金額、下書き件数、
     * クライアント数、直近の見積書・請求書5件を集計して返す。
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $invoices = $user->invoices();

        $paidTotal = (clone $invoices)
            ->where('type', InvoiceType::Invoice)
            ->where('status', InvoiceStatus::Paid)
            ->sum('total');

        $outstandingTotal = (clone $invoices)
            ->where('type', InvoiceType::Invoice)
            ->where('status', InvoiceStatus::Sent)
            ->sum('total');

        $draftCount = (clone $invoices)->where('status', InvoiceStatus::Draft)->count();
        $clientCount = $user->clients()->count();

        $recentInvoices = (clone $invoices)
            ->with('client')
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return response()->json([
            'stats' => [
                'paid_total' => (int) $paidTotal,
                'outstanding_total' => (int) $outstandingTotal,
                'draft_count' => $draftCount,
                'client_count' => $clientCount,
            ],
            'recent_invoices' => InvoiceResource::collection($recentInvoices),
        ]);
    }
}
