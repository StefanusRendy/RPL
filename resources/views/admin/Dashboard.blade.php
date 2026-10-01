<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EVChargeHub - Dashboard Admin</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Font: Plus Jakarta Sans -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --pln-blue: #0072BC;
            --pln-cyan: #00A2E9;
            --pln-dark: #0A3C6B;
            --bg-light: #F4F7FE;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--bg-light);
            color: #2D3748;
        }

        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #0A3C6B 0%, #005691 100%);
            color: #fff;
        }

        .sidebar a {
            color: #B8D8F8;
            text-decoration: none;
            padding: 12px 18px;
            display: flex;
            align-items: center;
            border-radius: 12px;
            margin-bottom: 6px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .sidebar a:hover, .sidebar a.active {
            color: #fff;
            background: rgba(255, 255, 255, 0.15);
        }

        .pln-hero-card {
            background: linear-gradient(135deg, var(--pln-blue) 0%, var(--pln-cyan) 100%);
            border-radius: 20px;
            color: white;
            padding: 28px;
            box-shadow: 0 10px 25px rgba(0, 114, 188, 0.2);
        }

        .card-pln {
            border: none;
            border-radius: 18px;
            background: #ffffff;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
            transition: transform 0.2s ease;
        }

        .card-pln:hover {
            transform: translateY(-3px);
        }

        .icon-box-pln {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        .icon-blue { background-color: #E6F3FB; color: var(--pln-blue); }
        .icon-cyan { background-color: #E0F7FF; color: var(--pln-cyan); }
        .icon-yellow { background-color: #FFF9E6; color: #D99B00; }
        .icon-green { background-color: #E6F8F0; color: #10B981; }

        .badge-pln {
            padding: 6px 12px;
            border-radius: 30px;
            font-weight: 600;
            font-size: 0.75rem;
        }
        .badge-tersedia { background-color: #E6F8F0; color: #047857; }
        .badge-digunakan { background-color: #E0F7FF; color: #0369A1; }
        .badge-rusak { background-color: #FEE2E2; color: #B91C1C; }
        .badge-offline { background-color: #F3F4F6; color: #4B5563; }
    </style>
</head>
<body>

<div class="d-flex">
    <!-- Sidebar Left Menu -->
    <div class="sidebar p-3" style="width: 270px;">
        <div class="d-flex align-items-center mb-4 px-2 pt-2">
            <div class="bg-warning text-dark rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                <i class="fa-solid fa-bolt"></i>
            </div>
            <div>
                <span class="fw-bold d-block text-white" style="font-size: 1.1rem;">EVChargeHub</span>
                <small class="text-white-50" style="font-size: 0.75rem;">PLN Mobile System</small>
            </div>
        </div>

        <nav class="nav flex-column">
            <a href="#" class="active"><i class="fa-solid fa-house me-3"></i> Dashboard Utama</a>
            <a href="#"><i class="fa-solid fa-users me-3"></i> Kelola User & Role</a>
            <a href="#"><i class="fa-solid fa-charging-station me-3"></i> Stasiun & Charger</a>
            <a href="#"><i class="fa-solid fa-receipt me-3"></i> Riwayat Transaksi</a>
            <a href="#"><i class="fa-solid fa-chart-pie me-3"></i> Laporan (FR-07)</a>
            <a href="#"><i class="fa-solid fa-shield-halved me-3"></i> Audit Log System</a>
        </nav>
    </div>

    <!-- Main Content Area -->
    <div class="flex-grow-1 p-4">
        
        <!-- Hero Header -->
        <div class="pln-hero-card mb-4">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <span class="badge bg-white text-primary rounded-pill px-3 py-2 fw-bold mb-2">
                        <i class="fa-solid fa-shield-check me-1"></i> Admin Central Portal
                    </span>
                    <h2 class="fw-bold mb-1">Selamat Datang di Portal EVChargeHub</h2>
                    <p class="mb-0 text-white-50">Monitoring stasiun pengisian kendaraan listrik secara terintegrasi dan real-time.</p>
                </div>
                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                    <button class="btn btn-warning rounded-pill px-4 fw-bold text-dark shadow-sm" onclick="window.location.reload();">
                        <i class="fa-solid fa-rotate me-1"></i> Refresh Status
                    </button>
                </div>
            </div>
        </div>

        <!-- Metric KPI Cards -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card card-pln p-3">
                    <div class="d-flex align-items-center">
                        <div class="icon-box-pln icon-green me-3">
                            <i class="fa-solid fa-wallet"></i>
                        </div>
                        <div>
                            <small class="text-muted fw-semibold d-block">Total Pendapatan</small>
                            <h5 class="fw-bold mb-0 text-dark">Rp {{ number_format($totalPendapatan ?? 0, 0, ',', '.') }}</h5>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card card-pln p-3">
                    <div class="d-flex align-items-center">
                        <div class="icon-box-pln icon-blue me-3">
                            <i class="fa-solid fa-charging-station"></i>
                        </div>
                        <div>
                            <small class="text-muted fw-semibold d-block">Total Sesi Charging</small>
                            <h5 class="fw-bold mb-0 text-dark">{{ $totalSesi ?? 0 }} Sesi</h5>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card card-pln p-3">
                    <div class="d-flex align-items-center">
                        <div class="icon-box-pln icon-cyan me-3">
                            <i class="fa-solid fa-users"></i>
                        </div>
                        <div>
                            <small class="text-muted fw-semibold d-block">Pengguna Terdaftar</small>
                            <h5 class="fw-bold mb-0 text-dark">{{ $totalUser ?? 0 }} User</h5>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card card-pln p-3">
                    <div class="d-flex align-items-center">
                        <div class="icon-box-pln icon-yellow me-3">
                            <i class="fa-solid fa-user-gear"></i>
                        </div>
                        <div>
                            <small class="text-muted fw-semibold d-block">Operator Aktif</small>
                            <h5 class="fw-bold mb-0 text-dark">{{ $totalOperator ?? 0 }} Akun</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section Status Perangkat & Sesi Terbaru -->
        <div class="row g-4 mb-4">
            <!-- Ringkasan Status Charger -->
            <div class="col-md-4">
                <div class="card card-pln p-4 h-100">
                    <h5 class="fw-bold mb-3 text-dark">
                        <i class="fa-solid fa-plug text-primary me-2"></i>Status Perangkat
                    </h5>
                    <div class="d-flex flex-column gap-3">
                        <div class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-light">
                            <span class="fw-semibold"><span class="badge-pln badge-tersedia me-2">●</span>Tersedia</span>
                            <span class="fw-bold text-dark">{{ $chargerStatus['Tersedia'] ?? 0 }} Unit</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-light">
                            <span class="fw-semibold"><span class="badge-pln badge-digunakan me-2">●</span>Digunakan</span>
                            <span class="fw-bold text-dark">{{ $chargerStatus['Digunakan'] ?? 0 }} Unit</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-light">
                            <span class="fw-semibold"><span class="badge-pln badge-rusak me-2">●</span>Rusak</span>
                            <span class="fw-bold text-dark">{{ $chargerStatus['Rusak'] ?? 0 }} Unit</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-light">
                            <span class="fw-semibold"><span class="badge-pln badge-offline me-2">●</span>Offline</span>
                            <span class="fw-bold text-dark">{{ $chargerStatus['Offline'] ?? 0 }} Unit</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabel Sesi Charging Terbaru -->
            <div class="col-md-8">
                <div class="card card-pln p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0 text-dark">
                            <i class="fa-solid fa-bolt text-warning me-2"></i>Aktivitas Sesi Charging
                        </h5>
                        <a href="#" class="btn btn-sm btn-outline-primary rounded-pill px-3">Lihat Semua</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr class="text-muted small">
                                    <th>PENGGUNA</th>
                                    <th>KODE CHARGER</th>
                                    <th>ENERGI (KWH)</th>
                                    <th>STATUS SESI</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($sesiTerbaru ?? [] as $sesi)
                                <tr>
                                    <td class="fw-semibold">{{ $sesi->nama_user }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $sesi->kode_perangkat }}</span></td>
                                    <td class="fw-bold text-primary">{{ $sesi->energi_kwh }} kWh</td>
                                    <td>
                                        <span class="badge-pln {{ $sesi->status == 'Berlangsung' ? 'badge-digunakan' : ($sesi->status == 'Selesai' ? 'badge-tersedia' : 'badge-rusak') }}">
                                            {{ $sesi->status }}
                                        </span>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">Belum ada aktivitas pengisian terbaru.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section Notification & Tabel Akun User (FR-11) -->
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show rounded-4 mb-3" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="card card-pln p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="fa-solid fa-user-shield text-primary me-2"></i>Manajemen Akun Pengguna & Operator (FR-11)
                    </h5>
                    <small class="text-muted">Kelola peran dan status akun pengguna terdaftar</small>
                </div>
                <button class="btn btn-primary rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambahUser" style="background-color: var(--pln-blue); border: none;">
                    <i class="fa-solid fa-user-plus me-1"></i> Tambah Akun
                </button>
            </div>

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr class="text-muted small">
                            <th>NAMA LENGKAP</th>
                            <th>EMAIL</th>
                            <th>PERAN / ROLE</th>
                            <th>STATUS AKUN</th>
                            <th class="text-end">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($penggunaTerbaru ?? [] as $user)
                        <tr>
                            <td class="fw-bold text-dark">{{ $user->nama }}</td>
                            <td class="text-muted">{{ $user->email }}</td>
                            <td>
                                <span class="badge bg-info text-dark rounded-pill px-3">{{ $user->peran }}</span>
                            </td>
                            <td>
                                <span class="badge-pln {{ $user->status_akun == 'Aktif' ? 'badge-tersedia' : 'badge-rusak' }}">
                                    {{ $user->status_akun }}
                                </span>
                            </td>
                            <td class="text-end">
                                <form action="{{ route('admin.users.destroy', $user->id_user) }}" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light text-danger rounded-circle" title="Hapus Akun">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Data pengguna tidak ditemukan.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<!-- Modal Popup Tambah Akun (FR-11) -->
<div class="modal fade" id="modalTambahUser" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            <div class="modal-header text-white" style="background: linear-gradient(135deg, #0072BC 0%, #00A2E9 100%); border-radius: 20px 20px 0 0;">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-user-plus me-2"></i>Tambah Akun Pengguna / Operator</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.users.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control rounded-3" placeholder="Masukkan nama lengkap" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Alamat Email</label>
                        <input type="email" name="email" class="form-control rounded-3" placeholder="contoh@pln.co.id" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kata Sandi (Password)</label>
                        <input type="password" name="password" class="form-control rounded-3" placeholder="Minimal 6 karakter" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Peran / Role</label>
                        <select name="peran" class="form-select rounded-3" required>
                            <option value="Operator Charging Station">Operator Charging Station</option>
                            <option value="Admin">Admin Central</option>
                            <option value="Pengguna EV">Pengguna EV</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light" style="border-radius: 0 0 20px 20px;">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4" style="background-color: var(--pln-blue); border: none;">Simpan Akun</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>