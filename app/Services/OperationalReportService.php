<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class OperationalReportService
{
    public function rows(array $filters, Carbon $from, Carbon $until)
    {
        $paymentsBySession = DB::table('payments')
            ->select('id_session')
            ->selectRaw('SUM(jumlah) as pendapatan')
            ->where('status', 'berhasil')
            ->groupBy('id_session');

        return DB::table('charging_sessions as s')
            ->join('chargers as c', 'c.id_charger', '=', 's.id_charger')
            ->join('locations as l', 'l.id_locations', '=', 'c.id_locations')
            ->leftJoinSub($paymentsBySession, 'paid', fn ($join) => $join->on('paid.id_session', '=', 's.id_session'))
            ->whereBetween('s.waktu_mulai', [$from, $until])
            ->when(array_key_exists('assigned_location_ids', $filters), fn ($query) => $query->whereIn('l.id_locations', $filters['assigned_location_ids']))
            ->when($filters['location_id'] ?? null, fn ($query, $id) => $query->where('l.id_locations', $id))
            ->when($filters['charger_id'] ?? null, fn ($query, $id) => $query->where('c.id_charger', $id))
            ->select([
                'l.id_locations',
                'l.nama_lokasi',
                'c.id_charger',
                'c.kode_perangkat',
                'c.tipe_konektor',
                'c.daya_kw',
                'c.status as status_charger',
            ])
            ->selectRaw('COUNT(s.id_session) as total_sesi')
            ->selectRaw("SUM(CASE WHEN s.status = 'selesai' THEN s.energi_kwh ELSE 0 END) as energi_kwh")
            ->selectRaw("SUM(CASE WHEN s.status = 'selesai' THEN s.total_biaya ELSE 0 END) as total_biaya")
            ->selectRaw('SUM(COALESCE(paid.pendapatan, 0)) as pendapatan')
            ->groupBy([
                'l.id_locations',
                'l.nama_lokasi',
                'c.id_charger',
                'c.kode_perangkat',
                'c.tipe_konektor',
                'c.daya_kw',
                'c.status',
            ])
            ->orderBy('l.nama_lokasi')
            ->orderBy('c.kode_perangkat')
            ->get();
    }

    public function faults(array $filters)
    {
        return DB::table('chargers as c')
            ->join('locations as l', 'l.id_locations', '=', 'c.id_locations')
            ->when(array_key_exists('assigned_location_ids', $filters), fn ($query) => $query->whereIn('l.id_locations', $filters['assigned_location_ids']))
            ->whereIn('c.status', ['rusak', 'maintenance'])
            ->when(array_key_exists('scope_location_ids', $filters), fn ($query) => $query->whereIn('l.id_locations', $filters['scope_location_ids']))
            ->when($filters['location_id'] ?? null, fn ($query, $id) => $query->where('l.id_locations', $id))
            ->when($filters['charger_id'] ?? null, fn ($query, $id) => $query->where('c.id_charger', $id))
            ->orderByRaw("CASE WHEN c.status = 'rusak' THEN 0 ELSE 1 END")
            ->orderBy('l.nama_lokasi')
            ->get([
                'l.nama_lokasi',
                'c.kode_perangkat',
                'c.tipe_konektor',
                'c.status',
                'c.updated_at',
            ]);
    }

    public function failedPaymentCount(array $filters, Carbon $from, Carbon $until): int
    {
        return DB::table('payments as p')
            ->join('charging_sessions as s', 's.id_session', '=', 'p.id_session')
            ->join('chargers as c', 'c.id_charger', '=', 's.id_charger')
            ->join('locations as l', 'l.id_locations', '=', 'c.id_locations')
            ->when(array_key_exists('assigned_location_ids', $filters), fn ($query) => $query->whereIn('l.id_locations', $filters['assigned_location_ids']))
            ->whereIn('p.status', ['gagal', 'kadaluarsa'])
            ->whereBetween('s.waktu_mulai', [$from, $until])
            ->when(array_key_exists('scope_location_ids', $filters), fn ($query) => $query->whereIn('l.id_locations', $filters['scope_location_ids']))
            ->when($filters['location_id'] ?? null, fn ($query, $id) => $query->where('l.id_locations', $id))
            ->when($filters['charger_id'] ?? null, fn ($query, $id) => $query->where('c.id_charger', $id))
            ->count();
    }
}
