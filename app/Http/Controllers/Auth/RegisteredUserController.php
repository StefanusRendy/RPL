<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EwalletBalance;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                'unique:'.User::class,
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (Str::endsWith(Str::lower((string) $value), ['@admin.com', '@operator.com'])) {
                        $fail('Domain email tersebut khusus untuk akun pengelola. Gunakan email pribadi Anda.');
                    }
                },
            ],
            'nomor_telepon' => ['required', 'string', 'min:9', 'max:20', 'regex:/^[0-9+\-\s]+$/', 'unique:users,nomor_telepon'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = DB::transaction(function () use ($request): User {
            $user = User::create([
                'nama' => $request->nama,
                'email' => $request->email,
                'nomor_telepon' => $request->nomor_telepon,
                'password' => Hash::make($request->password),
                'peran' => 'pengemudi',
                'status_akun' => 'aktif',
            ]);

            foreach (EwalletBalance::PROVIDERS as $provider) {
                EwalletBalance::create([
                    'id_user' => $user->id_user,
                    'provider' => $provider,
                    'saldo' => EwalletBalance::DEFAULT_BALANCE,
                ]);
            }

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        $request->session()->regenerate();

        return redirect(route('pengemudi.dashboard', absolute: false));
    }
}
