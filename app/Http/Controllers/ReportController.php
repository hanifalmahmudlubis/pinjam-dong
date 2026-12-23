<?php

namespace App\Http\Controllers;

use App\Services\UsageReport;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private UsageReport $report) {}

    public function index(Request $request): View
    {
        [$from, $to] = $this->range($request);

        return view('reports', ['from' => $from, 'to' => $to, 'rows' => $this->report->between($from, $to)]);
    }

    public function csv(Request $request): StreamedResponse
    {
        [$from, $to] = $this->range($request);
        $rows = $this->report->between($from, $to);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            // BOM supaya Excel membaca UTF-8.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Kode', 'Aset', 'Jenis', 'Jumlah pinjaman', 'Total jam'], escape: '');
            foreach ($rows as $row) {
                fputcsv($out, [
                    $this->safe($row['asset']->code), $this->safe($row['asset']->name),
                    $row['asset']->type->label(), $row['count'], $row['hours'],
                ], escape: '');
            }
            fclose($out);
        }, "pemakaian-{$from->format('Ymd')}-{$to->format('Ymd')}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Teks yang diawali karakter rumus akan dijalankan Excel, jadi diberi tanda petik. */
    private function safe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'$value" : $value;
    }

    /** @return array{CarbonImmutable, CarbonImmutable} */
    private function range(Request $request): array
    {
        $data = $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ]);

        return [
            CarbonImmutable::parse($data['dari'] ?? now()->startOfMonth()),
            CarbonImmutable::parse($data['sampai'] ?? now()->endOfMonth()),
        ];
    }
}
