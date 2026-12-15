<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Charger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ChargerController extends Controller
{
    public function index(Request $request): View
    {
        $locationIds = $request->user()->assignedLocations()->pluck('locations.id_locations');
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'location_id' => [
                'nullable',
                'integer',
                Rule::exists('operator_location', 'id_locations')->where('id_user', $request->user()->id_user),
            ],
            'status' => ['nullable', Rule::in(['tersedia', 'digunakan', 'rusak', 'maintenance'])],
        ]);

        $chargers = Charger::query()
            ->with('location')
            ->whereIn('id_locations', $locationIds)
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where('kode_perangkat', 'like', '%'.$search.'%'))
            ->when($filters['location_id'] ?? null, fn ($query, int $id) => $query->where('id_locations', $id))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->orderBy('kode_perangkat')
            ->paginate(15)
            ->withQueryString();

        return view('operator.chargers.index', [
            'chargers' => $chargers,
            'locations' => $request->user()->assignedLocations()
                ->orderBy('locations.nama_lokasi')
                ->get(['locations.id_locations', 'locations.nama_lokasi']),
            'filters' => $filters,
            'hasAssignedLocations' => $locationIds->isNotEmpty(),
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->assignedLocations()->exists(), 403);

        return view('operator.chargers.form', [
            'charger' => new Charger,
            'locations' => $request->user()->assignedLocations()
                ->orderBy('locations.nama_lokasi')
                ->get(['locations.id_locations', 'locations.nama_lokasi', 'locations.status']),
            'connectors' => array_keys(config('spklu.compatibility')),
            'statuses' => ['tersedia', 'rusak', 'maintenance'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->assignedLocations()->exists(), 403);

        Charger::create($this->validatedCharger($request));

        return redirect()
            ->route('operator.chargers.index')
            ->with('status', 'Unit charger berhasil ditambahkan.');
    }

    public function edit(Request $request, int $charger): View
    {
        $record = $this->findAssignedCharger($request, $charger);

        return view('operator.chargers.form', [
            'charger' => $record,
            'locations' => $request->user()->assignedLocations()
                ->orderBy('locations.nama_lokasi')
                ->get(['locations.id_locations', 'locations.nama_lokasi', 'locations.status']),
            'connectors' => array_keys(config('spklu.compatibility')),
            'statuses' => $record->status === 'digunakan'
                ? ['tersedia', 'digunakan', 'rusak', 'maintenance']
                : ['tersedia', 'rusak', 'maintenance'],
        ]);
    }

    public function update(Request $request, int $charger): RedirectResponse
    {
        $record = $this->findAssignedCharger($request, $charger);
        $validated = $this->validatedCharger($request, $record);

        if (
            $validated['status'] === 'tersedia'
            && $record->chargingSessions()->where('status', 'berlangsung')->exists()
        ) {
            throw ValidationException::withMessages([
                'status' => 'Charger tidak dapat ditandai tersedia selama sesi pengisian masih berlangsung.',
            ]);
        }

        $record->update($validated);

        return redirect()
            ->route('operator.chargers.index')
            ->with('status', 'Perubahan unit charger berhasil disimpan.');
    }

    private function validatedCharger(Request $request, ?Charger $charger = null): array
    {
        $statusOptions = ['tersedia', 'rusak', 'maintenance'];

        if ($charger?->status === 'digunakan') {
            $statusOptions[] = 'digunakan';
        }

        $codeRule = Rule::unique('chargers', 'kode_perangkat');
        if ($charger) {
            $codeRule->ignore($charger->id_charger, 'id_charger');
        }

        return $request->validate([
            'id_locations' => [
                'required',
                'integer',
                Rule::exists('operator_location', 'id_locations')->where('id_user', $request->user()->id_user),
            ],
            'kode_perangkat' => ['required', 'string', 'max:255', $codeRule],
            'tipe_konektor' => ['required', Rule::in(array_keys(config('spklu.compatibility')))],
            'daya_kw' => ['required', 'numeric', 'decimal:0,2', 'min:0.1', 'max:999999.99'],
            'status' => ['required', Rule::in($statusOptions)],
        ]);
    }

    private function findAssignedCharger(Request $request, int $charger): Charger
    {
        return Charger::query()
            ->whereIn('id_locations', $request->user()->assignedLocations()->select('locations.id_locations'))
            ->findOrFail($charger);
    }
}
