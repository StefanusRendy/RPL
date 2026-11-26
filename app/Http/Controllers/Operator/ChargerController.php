<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Charger;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ChargerController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'location_id' => ['nullable', 'integer', Rule::exists('locations', 'id_locations')],
            'status' => ['nullable', Rule::in(['tersedia', 'digunakan', 'rusak', 'maintenance'])],
        ]);

        $chargers = Charger::query()
            ->with('location')
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where('kode_perangkat', 'like', '%'.$search.'%'))
            ->when($filters['location_id'] ?? null, fn ($query, int $id) => $query->where('id_locations', $id))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->orderBy('kode_perangkat')
            ->paginate(15)
            ->withQueryString();

        return view('operator.chargers.index', [
            'chargers' => $chargers,
            'locations' => Location::query()->orderBy('nama_lokasi')->get(['id_locations', 'nama_lokasi']),
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return view('operator.chargers.form', [
            'charger' => new Charger,
            'locations' => Location::query()->orderBy('nama_lokasi')->get(['id_locations', 'nama_lokasi', 'status']),
            'connectors' => array_keys(config('spklu.compatibility')),
            'statuses' => ['tersedia', 'rusak', 'maintenance'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Charger::create($this->validatedCharger($request));

        return redirect()
            ->route('operator.chargers.index')
            ->with('status', 'Unit charger berhasil ditambahkan.');
    }

    public function edit(int $charger): View
    {
        $record = Charger::query()->findOrFail($charger);

        return view('operator.chargers.form', [
            'charger' => $record,
            'locations' => Location::query()->orderBy('nama_lokasi')->get(['id_locations', 'nama_lokasi', 'status']),
            'connectors' => array_keys(config('spklu.compatibility')),
            'statuses' => $record->status === 'digunakan'
                ? ['tersedia', 'digunakan', 'rusak', 'maintenance']
                : ['tersedia', 'rusak', 'maintenance'],
        ]);
    }

    public function update(Request $request, int $charger): RedirectResponse
    {
        $record = Charger::query()->findOrFail($charger);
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
            'id_locations' => ['required', 'integer', Rule::exists('locations', 'id_locations')],
            'kode_perangkat' => ['required', 'string', 'max:255', $codeRule],
            'tipe_konektor' => ['required', Rule::in(array_keys(config('spklu.compatibility')))],
            'daya_kw' => ['required', 'numeric', 'decimal:0,2', 'min:0.1', 'max:999999.99'],
            'status' => ['required', Rule::in($statusOptions)],
        ]);
    }
}
