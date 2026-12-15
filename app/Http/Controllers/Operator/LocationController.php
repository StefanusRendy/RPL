<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['buka', 'tutup', 'maintenance'])],
        ]);

        $locations = $request->user()->assignedLocations()
            ->withCount('chargers')
            ->withCount(['chargers as available_chargers_count' => fn ($query) => $query->where('status', 'tersedia')])
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('nama_lokasi', 'like', '%'.$search.'%')
                        ->orWhere('alamat', 'like', '%'.$search.'%');
                });
            })
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->orderBy('locations.nama_lokasi')
            ->paginate(15)
            ->withQueryString();

        $hasAssignedLocations = $request->user()->assignedLocations()->exists();

        return view('operator.locations.index', compact('locations', 'filters', 'hasAssignedLocations'));
    }

    public function create(Request $request): View
    {
        $this->requireExistingAssignment($request);

        return view('operator.locations.form', [
            'location' => new Location,
        ]);
    }

    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $this->requireExistingAssignment($request);
        $location = DB::transaction(function () use ($request): Location {
            $location = Location::create($this->validatedLocation($request));
            $request->user()->assignedLocations()->attach($location->id_locations);

            return $location;
        });

        $auditLogger->record(
            'lokasi.created',
            'Lokasi SPKLU ditambahkan.',
            $location,
            null,
            $this->trackedValues($location),
        );

        return redirect()
            ->route('operator.locations.index')
            ->with('status', 'Lokasi SPKLU berhasil ditambahkan.');
    }

    public function edit(Request $request, int $location): View
    {
        return view('operator.locations.form', [
            'location' => $request->user()->assignedLocations()->findOrFail($location),
        ]);
    }

    public function update(Request $request, int $location, AuditLogger $auditLogger): RedirectResponse
    {
        $record = $request->user()->assignedLocations()->findOrFail($location);
        $oldValues = $this->trackedValues($record);
        $record->update($this->validatedLocation($request));

        if ($record->wasChanged(array_keys($oldValues))) {
            $auditLogger->record(
                'lokasi.updated',
                'Data lokasi SPKLU diperbarui.',
                $record,
                $oldValues,
                $this->trackedValues($record),
            );
        }

        return redirect()
            ->route('operator.locations.index')
            ->with('status', 'Perubahan lokasi SPKLU berhasil disimpan.');
    }

    private function validatedLocation(Request $request): array
    {
        return $request->validate([
            'nama_lokasi' => ['required', 'string', 'max:255'],
            'alamat' => ['required', 'string', 'max:2000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'jam_operasional' => ['required', 'string', 'max:100'],
            'status' => ['required', Rule::in(['buka', 'tutup', 'maintenance'])],
        ]);
    }

    private function trackedValues(Location $location): array
    {
        return [
            'nama_lokasi' => $location->nama_lokasi,
            'alamat' => $location->alamat,
            'latitude' => $location->latitude,
            'longitude' => $location->longitude,
            'jam_operasional' => $location->jam_operasional,
            'status' => $location->status,
        ];
    }

    private function requireExistingAssignment(Request $request): void
    {
        abort_unless($request->user()->assignedLocations()->exists(), 403);
    }
}
