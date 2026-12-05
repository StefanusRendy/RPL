<?php

namespace App\Http\Controllers\Pengemudi;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VehicleController extends Controller
{
    private const CONNECTORS = ['Type 2', 'CCS2', 'CHAdeMO', 'GB/T'];

    public function edit(Request $request): View
    {
        return view('Pengemudi.kendaraan', [
            'vehicle' => Vehicle::firstOrNew(['id_user' => $request->user()->id_user]),
            'connectors' => self::CONNECTORS,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $vehicle = Vehicle::query()
            ->where('id_user', $request->user()->id_user)
            ->first();

        $plateRule = Rule::unique('vehicles', 'nomor_polisi');
        if ($vehicle) {
            $plateRule->ignore($vehicle->id_vehicle, 'id_vehicle');
        }

        $validated = $request->validate([
            'merek' => ['required', 'string', 'max:80'],
            'model' => ['required', 'string', 'max:100'],
            'nomor_polisi' => ['required', 'string', 'max:20', $plateRule],
            'tipe_konektor' => ['required', Rule::in(self::CONNECTORS)],
        ]);

        $vehicle ??= new Vehicle(['id_user' => $request->user()->id_user]);
        $vehicle->fill($validated);
        $vehicle->save();

        return redirect()
            ->route('pengemudi.vehicle.edit')
            ->with('status', 'Data kendaraan berhasil disimpan.');
    }
}
