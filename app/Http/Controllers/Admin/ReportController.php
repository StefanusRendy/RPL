<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\OperationalReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, OperationalReportService $reportService): View
    {
        $filters = $this->validatedFilters($request);
        $period = $this->period($filters);
        $rows = $reportService->rows($filters, $period['from'], $period['until']);
        $faults = $reportService->faults($filters);

        return view('admin.reports.index', [
            'filters' => $period + [
                'location_id' => $filters['location_id'] ?? '',
                'charger_id' => $filters['charger_id'] ?? '',
            ],
            'locations' => DB::table('locations')->orderBy('nama_lokasi')->get(['id_locations', 'nama_lokasi']),
            'chargers' => DB::table('chargers')->orderBy('kode_perangkat')->get(['id_charger', 'id_locations', 'kode_perangkat']),
            'rows' => $rows,
            'faults' => $faults,
            'summary' => [
                'sessions' => (int) $rows->sum('total_sesi'),
                'energy' => (float) $rows->sum('energi_kwh'),
                'amount' => (float) $rows->sum('total_biaya'),
                'revenue' => (float) $rows->sum('pendapatan'),
                'faults' => $faults->count(),
                'failed_payments' => $reportService->failedPaymentCount($filters, $period['from'], $period['until']),
            ],
        ]);
    }

    public function export(Request $request, OperationalReportService $reportService): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $period = $this->period($filters);
        $rows = $reportService->rows($filters, $period['from'], $period['until']);
        $faults = $reportService->faults($filters);
        $filename = 'laporan-spklu-'.$period['from']->format('Ymd').'-'.$period['until']->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($rows, $faults, $period) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Laporan penggunaan SPKLU']);
            fputcsv($handle, ['Periode sesi mulai', $period['from']->toDateString(), 'sampai', $period['until']->toDateString()]);
            fputcsv($handle, ['Lokasi', 'Perangkat charger', 'Konektor', 'Daya (kW)', 'Status perangkat', 'Jumlah sesi', 'Energi (kWh)', 'Biaya sesi (Rp)', 'Pembayaran berhasil (Rp)']);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $this->csvText($row->nama_lokasi),
                    $this->csvText($row->kode_perangkat),
                    $this->csvText($row->tipe_konektor),
                    $row->daya_kw,
                    $this->csvText($row->status_charger),
                    $row->total_sesi,
                    number_format((float) $row->energi_kwh, 2, '.', ''),
                    number_format((float) $row->total_biaya, 2, '.', ''),
                    number_format((float) $row->pendapatan, 2, '.', ''),
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['Perangkat rusak atau dalam perawatan']);
            fputcsv($handle, ['Lokasi', 'Perangkat charger', 'Konektor', 'Status', 'Pembaruan terakhir']);

            foreach ($faults as $fault) {
                fputcsv($handle, [
                    $this->csvText($fault->nama_lokasi),
                    $this->csvText($fault->kode_perangkat),
                    $this->csvText($fault->tipe_konektor),
                    $this->csvText($fault->status),
                    $fault->updated_at,
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function csvText(?string $value): string
    {
        return preg_match('/^[\x00-\x20]*[=+\-@]/', $value ?? '') === 1
            ? "'".$value
            : ($value ?? '');
    }

    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'from' => ['nullable', 'date'],
            'until' => ['nullable', 'date', 'after_or_equal:from'],
            'location_id' => ['nullable', 'integer', Rule::exists('locations', 'id_locations')],
            'charger_id' => ['nullable', 'integer', Rule::exists('chargers', 'id_charger')],
        ]);
    }

    private function period(array $filters): array
    {
        $from = isset($filters['from'])
            ? Carbon::parse($filters['from'])->startOfDay()
            : now()->startOfMonth();
        $until = isset($filters['until'])
            ? Carbon::parse($filters['until'])->endOfDay()
            : now()->endOfDay();

        return compact('from', 'until');
    }
}
