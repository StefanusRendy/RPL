<?php

namespace Database\Seeders;

use App\Models\Charger;
use App\Models\Location;
use App\Models\Tariff;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo data can only be seeded in local or testing environments.');
        }

        foreach (config('spklu.stations') as $station) {
            $location = Location::query()->firstOrCreate(
                ['nama_lokasi' => $station['name']],
                [
                    'alamat' => $station['address'],
                    'latitude' => $station['coords'][0],
                    'longitude' => $station['coords'][1],
                    'jam_operasional' => '24 Jam',
                    'status' => 'buka',
                ],
            );

            foreach ($station['ports'] as $port) {
                Charger::query()->firstOrCreate(
                    ['kode_perangkat' => $port['id']],
                    [
                        'id_locations' => $location->id_locations,
                        'tipe_konektor' => $port['connector'],
                        'daya_kw' => $port['power_kw'],
                        'status' => $port['status'],
                    ],
                );
            }

            Tariff::query()->firstOrCreate(
                [
                    'id_locations' => $location->id_locations,
                    'periode_berlaku' => today()->toDateString(),
                ],
                [
                    'harga_per_kwh' => 2467,
                    'biaya_minimum' => 0,
                    'biaya_parkir' => 0,
                ],
            );
        }

        $driver = User::query()
            ->where('peran', 'pengemudi')
            ->where('status_akun', 'aktif')
            ->orderBy('id_user')
            ->first();
        $operator = User::query()
            ->where('peran', 'operator')
            ->where('status_akun', 'aktif')
            ->orderBy('id_user')
            ->first();

        if ($driver && $operator && $driver->vehicles()->exists()) {
            $this->call(DemoOperationalDataSeeder::class);
        }
    }
}
