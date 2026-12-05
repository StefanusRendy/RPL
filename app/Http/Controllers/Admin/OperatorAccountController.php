<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class OperatorAccountController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif', 'suspended'])],
        ]);

        $operators = User::query()
            ->where('peran', 'operator')
            ->when($validated['search'] ?? null, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('nama', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('nomor_telepon', 'like', '%'.$search.'%');
                });
            })
            ->when($validated['status'] ?? null, fn ($query, string $status) => $query->where('status_akun', $status))
            ->with('locations')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.operators.index', compact('operators'));
    }

    public function create(): View
    {
        return view('admin.operators.form', [
            'operator' => new User,
            'locations' => Location::query()->orderBy('nama_lokasi')->get(['id_locations', 'nama_lokasi']),
            'selectedLocationIds' => [],
        ]);
    }

    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $validated = $this->validatedOperator($request);
        $locationIds = $validated['location_ids'] ?? [];
        unset($validated['location_ids']);
        $validated['password'] = Hash::make($validated['password']);
        $validated['peran'] = 'operator';

        $operator = User::create($validated);
        $operator->locations()->sync($locationIds);
        $auditLogger->record(
            'operator.created',
            'Akun operator dibuat.',
            $operator,
            null,
            [
                'nama' => $operator->nama,
                'email' => $operator->email,
                'status_akun' => $operator->status_akun,
                'location_ids' => $locationIds,
            ],
        );

        return redirect()
            ->route('admin.operators.index')
            ->with('status', 'Akun operator berhasil dibuat.');
    }

    public function edit(int $operator): View
    {
        return view('admin.operators.form', [
            'operator' => $record = $this->findOperator($operator),
            'locations' => Location::query()->orderBy('nama_lokasi')->get(['id_locations', 'nama_lokasi']),
            'selectedLocationIds' => $record->locations()->pluck('locations.id_locations')->all(),
        ]);
    }

    public function update(Request $request, int $operator, AuditLogger $auditLogger): RedirectResponse
    {
        $user = $this->findOperator($operator);
        $validated = $this->validatedOperator($request, $user);
        $oldValues = [
            'nama' => $user->nama,
            'email' => $user->email,
            'nomor_telepon' => $user->nomor_telepon,
            'status_akun' => $user->status_akun,
            'location_ids' => $user->locations()->pluck('locations.id_locations')->all(),
        ];
        $locationIds = $validated['location_ids'] ?? [];
        unset($validated['location_ids']);

        if (filled($validated['password'] ?? null)) {
            $user->password = Hash::make($validated['password']);
        }

        unset($validated['password']);
        $user->fill($validated);
        $user->peran = 'operator';
        $user->save();
        $user->locations()->sync($locationIds);
        $auditLogger->record(
            'operator.updated',
            'Informasi akun atau status operator diperbarui.',
            $user,
            $oldValues,
            [
                'nama' => $user->nama,
                'email' => $user->email,
                'nomor_telepon' => $user->nomor_telepon,
                'status_akun' => $user->status_akun,
                'location_ids' => $locationIds,
            ],
        );

        return redirect()
            ->route('admin.operators.edit', $user->id_user)
            ->with('status', 'Perubahan akun operator berhasil disimpan.');
    }

    public function destroy(int $operator, AuditLogger $auditLogger): RedirectResponse
    {
        $user = $this->findOperator($operator);
        $oldStatus = $user->status_akun;
        $user->status_akun = 'nonaktif';
        $user->save();
        $auditLogger->record(
            'operator.deactivated',
            'Akun operator dinonaktifkan.',
            $user,
            ['status_akun' => $oldStatus],
            ['status_akun' => $user->status_akun],
        );

        return redirect()
            ->route('admin.operators.index')
            ->with('status', 'Akun operator dinonaktifkan. Riwayat aktivitas tetap tersimpan.');
    }

    private function validatedOperator(Request $request, ?User $operator = null): array
    {
        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email'))),
        ]);

        $emailRule = Rule::unique('users', 'email');
        $phoneRule = Rule::unique('users', 'nomor_telepon');

        if ($operator) {
            $emailRule->ignore($operator->id_user, 'id_user');
            $phoneRule->ignore($operator->id_user, 'id_user');
        }

        return $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'regex:/^[^@\s]+@operator\.com$/', $emailRule],
            'nomor_telepon' => ['nullable', 'string', 'max:20', $phoneRule],
            'status_akun' => ['required', Rule::in(['aktif', 'nonaktif', 'suspended'])],
            'password' => [
                $operator ? 'nullable' : 'required',
                'confirmed',
                Password::defaults(),
            ],
            'location_ids' => ['nullable', 'array'],
            'location_ids.*' => ['integer', Rule::exists('locations', 'id_locations')],
        ]);
    }

    private function findOperator(int $id): User
    {
        return User::query()
            ->where('peran', 'operator')
            ->findOrFail($id);
    }
}
