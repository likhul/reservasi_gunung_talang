<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\KompresiGambarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private const HURUF_KODE = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // tanpa 0/O/1/I agar mudah diketik

    public function formRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $wni = $request->input('kewarganegaraan', 'WNI') === 'WNI';
        $opsiIdentitas = $wni ? ['KTP', 'SIM', 'KIA', 'Kartu Pelajar'] : ['Passport', 'KITAS'];
        $aturanNik = $wni && $request->input('jenis_identitas') === 'KTP'
            ? ['required', 'digits:16', 'unique:users,nik']
            : ['required', 'string', 'min:5', 'max:30', 'unique:users,nik'];

        $data = $request->validate([
            'kewarganegaraan' => ['required', 'in:WNI,WNA'],
            'jenis_identitas' => ['required', Rule::in($opsiIdentitas)],
            'nik' => $aturanNik,
            'file_identitas' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'nama' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date', 'before:today'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'no_hp' => ['required', 'regex:/^\+?[0-9]{8,15}$/'],
            'no_hp_darurat' => ['required', 'regex:/^\+?[0-9]{8,15}$/'],
            'alamat' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $pathIdentitas = app(KompresiGambarService::class)
            ->simpanPrivat($request->file('file_identitas'), 'identitas');

        $user = new User([
            'nama' => $data['nama'],
            'nik' => strtoupper(trim($data['nik'])),
            'kewarganegaraan' => $data['kewarganegaraan'],
            'jenis_identitas' => $data['jenis_identitas'],
            'file_identitas' => $pathIdentitas,
            'email' => $data['email'],
            'no_hp' => $data['no_hp'],
            'no_hp_darurat' => $data['no_hp_darurat'],
            'alamat' => $data['alamat'],
            'tanggal_lahir' => $data['tanggal_lahir'],
            'jenis_kelamin' => $data['jenis_kelamin'],
            'password_hash' => $data['password'], // di-hash oleh cast `hashed`
        ]);
        // Dipaksa server: role dan kode_unik tidak pernah berasal dari input.
        $user->forceFill(['role' => User::ROLE_PENDAKI, 'kode_unik' => $this->buatKodeUnik()])->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('pendaki.dashboard')
            ->with('success', "Registrasi berhasil. Kode Unik Anggota Anda: {$user->kode_unik}");
    }

    public function formLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $kredensial = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($kredensial)) { // membaca users.password_hash lewat getAuthPasswordName()
            throw ValidationException::withMessages(['email' => trans('auth.failed')]);
        }

        if (Auth::user()->isPetugas()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Akun petugas pos silakan masuk melalui halaman Masuk Petugas.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->route('pendaki.dashboard');
    }

    public function formLoginPetugas()
    {
        return view('auth.petugas-login');
    }

    public function loginPetugas(Request $request): RedirectResponse
    {
        $kredensial = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($kredensial)) {
            throw ValidationException::withMessages(['email' => trans('auth.failed')]);
        }

        if (! Auth::user()->isPetugas()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Halaman ini khusus untuk petugas pos. Pendaki silakan masuk di halaman Masuk Pendaki.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->route('petugas.dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        $adalahPetugas = Auth::user()?->isPetugas() ?? false;
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect($adalahPetugas ? route('petugas.login') : '/');
    }

    private function buatKodeUnik(): string
    {
        do {
            $kode = 'GT';
            for ($i = 0; $i < 6; $i++) {
                $kode .= self::HURUF_KODE[random_int(0, strlen(self::HURUF_KODE) - 1)];
            }
        } while (User::where('kode_unik', $kode)->exists());

        return $kode;
    }
}
