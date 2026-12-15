<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Services\OperationalReportService;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, OperationalReportService $reportService): View
    {
        $filters = $this->validatedFilters($request);
        $locationIds = $request->user()->assignedLocations()->pluck('locations.id_locations');
        $this->assertAssignedFilters($filters, $locationIds);
        $filters['assigned_location_ids'] = $locationIds->all();
        $period = $this->period($filters);
        $this->markFailedPaymentsReviewed($request, $locationIds, $period);
        $summaryRows = $reportService->rows($filters, $period['from'], $period['until']);
        $faults = $reportService->faults($filters);
        $transactions = $this->transactionQuery($filters, $period['from'], $period['until'])
            ->paginate(20)
            ->withQueryString();

        return view('operator.reports.index', [
            'filters' => $period + [
                'location_id' => $filters['location_id'] ?? '',
                'charger_id' => $filters['charger_id'] ?? '',
                'payment_status' => $filters['payment_status'] ?? '',
                'search' => $filters['search'] ?? '',
            ],
            'locations' => $request->user()->assignedLocations()
                ->orderBy('locations.nama_lokasi')
                ->get(['locations.id_locations', 'locations.nama_lokasi']),
            'chargers' => DB::table('chargers')
                ->whereIn('id_locations', $locationIds)
                ->orderBy('kode_perangkat')
                ->get(['id_charger', 'id_locations', 'kode_perangkat']),
            'transactions' => $transactions,
            'usageRows' => $summaryRows,
            'faults' => $faults,
            'summary' => [
                'sessions' => (int) $summaryRows->sum('total_sesi'),
                'energy' => (float) $summaryRows->sum('energi_kwh'),
                'revenue' => (float) $summaryRows->sum('pendapatan'),
                'failed_payments' => $reportService->failedPaymentCount($filters, $period['from'], $period['until']),
                'faults' => $faults->count(),
                'completed_sessions' => $transactions->total(),
            ],
        ]);
    }

    private function markFailedPaymentsReviewed(
        Request $request,
        Collection $locationIds,
        array $period,
    ): void {
        $failedPaymentIds = DB::table('payments as p')
            ->join('charging_sessions as s', 's.id_session', '=', 'p.id_session')
            ->join('chargers as c', 'c.id_charger', '=', 's.id_charger')
            ->whereIn('c.id_locations', $locationIds)
            ->whereIn('p.status', ['gagal', 'kadaluarsa'])
            ->whereDate('s.waktu_mulai', '>=', $period['from'])
            ->whereDate('s.waktu_mulai', '<=', $period['until'])
            ->pluck('p.id_payment')
            ->map(fn (int $id): string => (string) $id)
            ->all();

        $reviewedPaymentIds = array_map(
            'strval',
            $request->session()->get('operator.reviewed_failed_payment_ids', []),
        );

        $request->session()->put(
            'operator.reviewed_failed_payment_ids',
            array_values(array_unique([...$reviewedPaymentIds, ...$failedPaymentIds])),
        );
    }

    public function export(Request $request, OperationalReportService $reportService): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $locationIds = $request->user()->assignedLocations()->pluck('locations.id_locations');
        $this->assertAssignedFilters($filters, $locationIds);
        $filters['assigned_location_ids'] = $locationIds->all();
        $period = $this->period($filters);
        $transactions = $this->transactionQuery($filters, $period['from'], $period['until'])->get();
        $faults = $reportService->faults($filters);
        $filename = 'laporan-transaksi-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($transactions, $faults, $period) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Laporan transaksi Pengemudi']);
            fputcsv($handle, ['Periode sesi mulai', $period['from']->toDateString(), 'sampai', $period['until']->toDateString()]);
            fputcsv($handle, ['ID pembayaran', 'ID sesi', 'Pengemudi', 'Email', 'Lokasi', 'Charger', 'Mulai sesi', 'Status sesi', 'Energi (kWh)', 'Biaya sesi (Rp)', 'Metode pembayaran', 'Status pembayaran', 'Jumlah pembayaran (Rp)', 'Waktu pembayaran']);

            foreach ($transactions as $transaction) {
                fputcsv($handle, [
                    $transaction->id_payment,
                    $transaction->id_session,
                    $this->csvText($transaction->nama_pengemudi),
                    $this->csvText($transaction->email_pengemudi),
                    $this->csvText($transaction->nama_lokasi),
                    $this->csvText($transaction->kode_perangkat),
                    $transaction->waktu_mulai,
                    $this->csvText($transaction->status_sesi),
                    number_format((float) $transaction->energi_kwh, 2, '.', ''),
                    number_format((float) $transaction->total_biaya, 2, '.', ''),
                    $this->csvText($transaction->metode),
                    $this->csvText($transaction->status_pembayaran),
                    $transaction->jumlah !== null ? number_format((float) $transaction->jumlah, 2, '.', '') : '',
                    $transaction->waktu_pembayaran,
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['Perangkat rusak atau dalam perawatan']);
            fputcsv($handle, ['Lokasi', 'Charger', 'Konektor', 'Status perangkat', 'Pembaruan terakhir']);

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

    private function validatedFilters(Request $request, array $locationIds): array
    {
        return $request->validate([
            'from' => ['nullable', 'date'],
            'until' => ['nullable', 'date', 'after_or_equal:from'],
            'location_id' => ['nullable', 'integer', Rule::exists('operator_location', 'id_locations')
                ->where('id_user', $request->user()->id_user)],
            'charger_id' => ['nullable', 'integer', Rule::exists('chargers', 'id_charger')
                ->where(fn ($query) => $query->whereIn('id_locations', $locationIds))],
            'payment_status' => ['nullable', Rule::in(['pending', 'berhasil', 'gagal', 'kadaluarsa'])],
            'search' => ['nullable', 'string', 'max:100'],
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

    private function transactionQuery(array $filters, Carbon $from, Carbon $until): Builder
    {
        return DB::table('charging_sessions as s')
            ->leftJoin('payments as p', 'p.id_session', '=', 's.id_session')
            ->join('users as u', 'u.id_user', '=', 's.id_user')
            ->join('chargers as c', 'c.id_charger', '=', 's.id_charger')
            ->join('locations as l', 'l.id_locations', '=', 'c.id_locations')
            ->when(array_key_exists('assigned_location_ids', $filters), fn ($query) => $query->whereIn('l.id_locations', $filters['assigned_location_ids']))
            ->whereBetween('s.waktu_mulai', [$from, $until])
            ->where('s.status', 'selesai')
            ->when($filters['location_id'] ?? null, fn ($query, $id) => $query->where('l.id_locations', $id))
            ->when($filters['charger_id'] ?? null, fn ($query, $id) => $query->where('c.id_charger', $id))
            ->when($filters['payment_status'] ?? null, fn ($query, string $status) => $query->where('p.status', $status))
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('u.nama', 'like', '%'.$search.'%')
                        ->orWhere('u.email', 'like', '%'.$search.'%')
                        ->orWhere('c.kode_perangkat', 'like', '%'.$search.'%');
                });
            })
            ->orderByDesc('s.waktu_mulai')
            ->select([
                'p.id_payment',
                'p.metode',
                'p.jumlah',
                'p.status as status_pembayaran',
                'p.waktu_pembayaran',
                's.id_session',
                's.waktu_mulai',
                's.energi_kwh',
                's.total_biaya',
                's.status as status_sesi',
                'u.nama as nama_pengemudi',
                'u.email as email_pengemudi',
                'c.kode_perangkat',
                'l.nama_lokasi',
            ]);
    }

    private function csvText(?string $value): string
    {
        return preg_match('/^[\x00-\x20]*[=+\-@]/', $value ?? '') === 1
            ? "'".$value
            : ($value ?? '');
    }

    private function assertAssignedFilters(array $filters, Collection $locationIds): void
    {
        if (
            isset($filters['location_id'])
            && ! $locationIds->contains((int) $filters['location_id'])
        ) {
            abort(404);
        }

        if (
            isset($filters['charger_id'])
            && ! DB::table('chargers')
                ->whereIn('id_locations', $locationIds)
                ->where('id_charger', $filters['charger_id'])
                ->exists()
        ) {
            abort(404);
        }
    }
}
