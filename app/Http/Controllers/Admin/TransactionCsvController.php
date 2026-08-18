<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exporta `transactions` a CSV (streaming nativo — sin librerías externas).
 *
 * Permisos: role middleware aplicado vía routes/admin.php.
 */
class TransactionCsvController extends Controller
{
    public function export(Request $request): StreamedResponse
    {
        $filename = 'transactions-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($request) {
            $handle = fopen('php://output', 'w');
            // BOM para que Excel detecte UTF-8.
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'id',
                'created_at',
                'type',
                'gateway',
                'gateway_tx_id',
                'amount',
                'currency',
                'user_email',
                'order_id',
                'payment_id',
            ]);

            $query = Transaction::with(['user', 'payment'])
                ->orderBy('created_at', 'desc');

            if ($request->filled('gateway')) {
                $query->where('gateway', $request->string('gateway'));
            }
            if ($request->filled('type')) {
                $query->where('type', $request->string('type'));
            }

            $query->chunk(200, function ($chunk) use ($handle) {
                foreach ($chunk as $t) {
                    fputcsv($handle, [
                        $t->id,
                        $t->created_at?->toIso8601String(),
                        $t->type,
                        $t->gateway,
                        $t->gateway_tx_id,
                        number_format($t->amount_cents / 100, 2, '.', ''),
                        $t->currency,
                        $t->user?->email,
                        $t->payment?->order_id,
                        $t->payment_id,
                    ]);
                }
            });

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}