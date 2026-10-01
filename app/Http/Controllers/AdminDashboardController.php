<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    public function index()
    {
        // 1. Kartu Ringkasan
        $totalPendapatan = DB::table('payments')
            ->where('status', 'Berhasil')
            ->sum('jumlah');

        $totalSesi = DB::table('charging_sessions')->count();

        $totalUser = DB::table('users')->count();

        $totalOperator = DB::table('users')
            ->where('peran', 'Operator Charging Station')
            ->count();

        // 2. Status Charger Real-time
        $chargerStatus = DB::table('chargers')
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        // 3. Sesi Pengisian Terbaru (Live Activity)
        $sesiTerbaru = DB::table('charging_sessions')
            ->join('users', 'charging_sessions.id_user', '=', 'users.id_user')
            ->join('chargers', 'charging_sessions.id_charger', '=', 'chargers.id_charger')
            ->select('charging_sessions.*', 'users.nama as nama_user', 'chargers.kode_perangkat')
            ->orderBy('charging_sessions.waktu_mulai', 'desc')
            ->limit(5)
            ->get();

        // 4. Daftar Akun Pengguna Terbaru
        $penggunaTerbaru = DB::table('users')
            ->orderBy('id_user', 'desc')
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact(
            'totalPendapatan',
            'totalSesi',
            'totalUser',
            'totalOperator',
            'chargerStatus',
            'sesiTerbaru',
            'penggunaTerbaru'
        ));
    }
}