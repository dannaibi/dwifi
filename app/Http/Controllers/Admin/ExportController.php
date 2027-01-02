<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Voucher;
use App\Services\AuditLogger;
use App\Support\LocalTime;
use App\Support\Money;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function paymentsCsv(): StreamedResponse
    {
        AuditLogger::log('export.payments_csv', 'payment', null);

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Order No', 'Package', 'Channel', 'Amount NGN', 'Status', 'Voucher', 'Phone', 'Created At (Lagos)']);

            Payment::with(['package', 'method', 'fulfilledVoucher'])
                ->orderByDesc('id')
                ->chunk(200, function ($rows) use ($out) {
                    foreach ($rows as $p) {
                        fputcsv($out, [
                            $p->order_no,
                            $p->package?->name ?? '',
                            $p->method?->name ?? '',
                            Money::koboToNairaString((int) $p->amount_kobo),
                            $p->status,
                            $p->fulfilledVoucher?->username ?? '',
                            $p->customer_phone ?? '',
                            LocalTime::format($p->created_at),
                        ]);
                    }
                });

            fclose($out);
        }, 'dwifi-payments-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv']);
    }

    public function vouchersCsv(): StreamedResponse
    {
        AuditLogger::log('export.vouchers_csv', 'voucher', null);

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Voucher PIN', 'Package', 'Batch', 'Status', 'Router Status', 'Sold At', 'Redeemed At', 'Expires At']);

            Voucher::with(['package', 'batch'])
                ->orderByDesc('id')
                ->chunk(250, function ($rows) use ($out) {
                    foreach ($rows as $v) {
                        fputcsv($out, [
                            $v->username,
                            $v->package?->name ?? '',
                            $v->batch?->batch_code ?? '',
                            $v->status,
                            $v->router_provision_status,
                            LocalTime::format($v->sold_at),
                            LocalTime::format($v->redeemed_at),
                            LocalTime::format($v->expires_at),
                        ]);
                    }
                });

            fclose($out);
        }, 'dwifi-vouchers-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv']);
    }
}
