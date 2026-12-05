<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Tariff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TariffController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'location_id' => ['nullable', 'integer', Rule::exists('operator_location', 'id_locations')
                ->where('id_user', $request->user()->id_user)],
        ]);

        $tariffs = Tariff::query()
            ->with('location')
            ->withCount('chargingSessions')
            ->whereHas('location.operators', fn ($query) => $query->where('users.id_user', $request->user()->id_user))
            ->when($filters['location_id'] ?? null, fn ($query, int $id) => $query->where('id_locations', $id))
            ->orderByDesc('periode_berlaku')
            ->paginate(15)
            ->withQueryString();

        return view('operator.tariffs.index', [
            'tariffs' => $tariffs,
            'locations' => $request->user()->locations()->orderBy('nama_lokasi')->get(['locations.id_locations', 'nama_lokasi']),
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return view('operator.tariffs.form', [
            'tariff' => new Tariff,
            'locations' => auth()->user()->locations()->orderBy('nama_lokasi')->get(['locations.id_locations', 'nama_lokasi']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Tariff::create($this->validatedTariff($request));

        return redirect()
            ->route('operator.tariffs.index')
            ->with('status', 'Tarif baru berhasil ditambahkan.');
    }

    public function edit(int $tariff): View
    {
        return view('operator.tariffs.form', [
            'tariff' => Tariff::query()
                ->whereHas('location.operators', fn ($query) => $query->where('users.id_user', auth()->user()->id_user))
                ->findOrFail($tariff),
            'locations' => auth()->user()->locations()->orderBy('nama_lokasi')->get(['locations.id_locations', 'nama_lokasi']),
        ]);
    }

    public function update(Request $request, int $tariff): RedirectResponse
    {
        $record = Tariff::query()
            ->whereHas('location.operators', fn ($query) => $query->where('users.id_user', $request->user()->id_user))
            ->findOrFail($tariff);
        $record->update($this->validatedTariff($request, $record));

        return redirect()
            ->route('operator.tariffs.index')
            ->with('status', 'Perubahan tarif berhasil disimpan dan dicatat.');
    }

    private function validatedTariff(Request $request, ?Tariff $tariff = null): array
    {
        $periodRule = Rule::unique('tariffs', 'periode_berlaku')
            ->where(fn ($query) => $query->where('id_locations', $request->input('id_locations')));

        if ($tariff) {
            $periodRule->ignore($tariff->id_tariff, 'id_tariff');
        }

        return $request->validate([
            'id_locations' => ['required', 'integer', Rule::exists('operator_location', 'id_locations')
                ->where('id_user', $request->user()->id_user)],
            'harga_per_kwh' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'biaya_minimum' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'biaya_parkir' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'periode_berlaku' => ['required', 'date', $periodRule],
        ]);
    }
}
