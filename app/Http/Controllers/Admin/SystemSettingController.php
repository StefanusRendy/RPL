<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SystemSettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings', [
            'settings' => SystemSetting::values(),
        ]);
    }

    public function update(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $validated = $request->validate([
            'site_name' => ['required', 'string', 'max:100'],
            'support_email' => ['nullable', 'email', 'max:255'],
            'support_phone' => ['nullable', 'string', 'max:30'],
            'operating_hours' => ['required', 'string', 'max:100'],
        ]);
        $oldValues = SystemSetting::values();

        DB::transaction(function () use ($validated) {
            SystemSetting::saveValues($validated);
        });

        $auditLogger->record(
            'system.settings_updated',
            'Pengaturan sistem diperbarui.',
            null,
            array_intersect_key($oldValues, $validated),
            $validated,
        );

        return redirect()
            ->route('admin.settings.edit')
            ->with('status', 'Pengaturan sistem berhasil disimpan.');
    }
}
