<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DailyReport;
use App\Models\RawReportLog;
use App\Services\GeminiParserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WhatsappWebhookController extends Controller
{
    public function test()
    {
        return response()->json([
            'status'  => 'online',
            'service' => 'Daily Report RWWD AI Webhook',
            'time'    => now()->toDateTimeString(),
        ]);
    }

    public function receive(Request $request, GeminiParserService $parser)
    {
        $expectedToken = config('gemini.wa_webhook_secret');
        $incomingToken = $request->header('X-Webhook-Secret')
            ?? $request->input('token')
            ?? $request->query('token');

        if (!empty($expectedToken) && $incomingToken !== $expectedToken) {
            return response()->json([
                'ok'      => false,
                'message' => 'Unauthorized: Token webhook tidak valid.',
            ], 401);
        }

        $message = $request->input('message')
            ?? $request->input('text')
            ?? $request->input('payload.body')
            ?? '';

        $sender = $request->input('sender')
            ?? $request->input('phone')
            ?? $request->input('payload.from')
            ?? 'WhatsApp Bot';

        $message = trim((string) $message);

        if (strlen($message) < 15) {
            return response()->json([
                'ok'    => false,
                'reply' => 'Pesan terlalu pendek untuk diproses sebagai laporan harian supervisor.',
            ], 200);
        }

        try {
            $parsedRows = $parser->parse($message);

            $log = RawReportLog::create([
                'source'            => 'whatsapp_bot',
                'sender_info'       => (string) $sender,
                'raw_text'          => $message,
                'parsed_rows_count' => count($parsedRows),
                'status'            => 'success',
            ]);

            $reviewCount = 0;

            DB::transaction(function () use ($parsedRows, $log, &$reviewCount) {
                foreach ($parsedRows as $row) {
                    if ($row['needs_review']) {
                        $reviewCount++;
                    }
                    DailyReport::create([
                        'raw_log_id'            => $log->id,
                        'report_date'           => $row['report_date'],
                        'supervisor'            => $row['supervisor'],
                        'foreman'               => $row['foreman'],
                        'sap_no'                => $row['sap_no'],
                        'lokasi_kerja'          => $row['lokasi_kerja'],
                        'job_description'       => $row['job_description'],
                        'operator'              => $row['operator'],
                        'equipment'             => $row['equipment'],
                        'no_equipment'          => $row['no_equipment'],
                        'progress_productivity' => $row['progress_productivity'],
                        'working_gps'           => null,
                        'working'               => $row['working'],
                        'work_ccms'             => null,
                        'stand_by'              => $row['stand_by'],
                        'non_billable'          => $row['non_billable'],
                        'keterangan'            => $row['keterangan'],
                        'status'                => 'draft',
                        'source'                => 'whatsapp_bot',
                        'needs_review'          => (bool) $row['needs_review'],
                        'review_note'           => ($row['review_note'] ?? '') !== '' ? $row['review_note'] : null,
                    ]);
                }
            });

            $count = count($parsedRows);
            $replyText = "✅ Laporan berhasil diproses AI!\n"
                . "• Total masuk Antrean Review: {$count} baris\n"
                . ($reviewCount > 0 ? "• ⚠️ Perlu cek manual: {$reviewCount} baris\n" : "• Semua kode alat valid!\n")
                . "Silakan buka menu 'Antrean WA' di web untuk Approve.";

            return response()->json([
                'ok'           => true,
                'saved_draft'  => $count,
                'needs_review' => $reviewCount,
                'reply'        => $replyText,
            ], 200);
        } catch (\Throwable $e) {
            RawReportLog::create([
                'source'        => 'whatsapp_bot',
                'sender_info'   => (string) $sender,
                'raw_text'      => $message,
                'status'        => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            return response()->json([
                'ok'    => false,
                'reply' => '❌ Gagal memproses laporan: ' . $e->getMessage(),
            ], 500);
        }
    }
}
