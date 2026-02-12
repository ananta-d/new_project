<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Masyarakat;
use App\Models\Petugas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;

class loginController extends Controller
{
    public function showLoginForm()
    {
        // if (Session::has('login')) {
        //     return redirect()->back();
        // }

        return view('auth.login');
    }
    public function showRegisterForm()
    {
        if (Session::has('login')) {
            return redirect()->back();
        }

        return view('auth.register');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required',
            'password' => 'required'
        ]);

        // Cek di tabel petugas terlebih dahulu
        $petugas = Petugas::where('email', $request->email)->first();

        if ($petugas) {
            if (Hash::check($request->password, $petugas->password)) {

                ActivityLog::create([
                    'user_id' => $petugas->id_petugas,
                    'user_type' => $petugas->level,
                    'action' => 'login',
                    'description' => "{$petugas->nama_petugas} Login sebagai {$petugas->level} ",
                    'ip_address' => $request->ip()
                ]);

                Session::put('login', true);
                Session::put('id_petugas', $petugas->id_petugas);
                Session::put('nama', $petugas->nama_petugas);
                Session::put('level', $petugas->level); // menggunakan 'level' sesuai field di database

                if ($petugas->level == 'admin') {
                    return redirect('/admin/dashboard');
                }
                return redirect('/petugas/dashboard');
            }
        }

        // Jika bukan petugas, cek di tabel masyarakat
        $masyarakat = Masyarakat::where('email', $request->email)->first();

        // $status = Masyarakat::first();

        if ($masyarakat) {
            if (Hash::check($request->password, $masyarakat->password)) {
                Session::put('login', true);
                Session::put('nik', $masyarakat->nik);
                Session::put('nama', $masyarakat->nama);

                // dd(Session::get('status', $masyarakat->status));

                // dd($masyarakat->status);

                if ($masyarakat->status == 'verifikasi') {
                    // $request->session()->flush();
                    return redirect('/masyarakat/pengaduan');
                } elseif (Session::get('status', $masyarakat->status) == '0') {
                    $request->session()->flush();
                  return back()->with('unverifvied', 'akun anda belum di verifikasi, silahkan coba kembali');
                }


                // if ($masyarakat->status == 'verifikasi') {
                //
                // }
                // Session::put('status', $status->status);


            }
        }

        // if ($masyarakat->status == '0') {
        //     return back()->with('unverifvied', 'akun anda belum di verifikasi');
        // }
        // return back()->with('unverifvied', 'email atau Password salah!');
        return back()->with('error', 'Email atau Password salah!');
    }
    public function register(Request $request)
    {
        $request->validate([
            'nik' => 'required|unique:masyarakat,nik|size:16',
            'nama' => 'required|max:35',
            'email' => [
                'required',
                'max:25',
                Rule::unique('masyarakat', 'email'),
                Rule::unique('petugas', 'email')
            ],
            'password' => 'required|min:6|max:32',
            'telp' => 'required|max:13'
        ],
        [
            'nik.unique' => 'nik sudah di gunakan'
        ]

        );

        Masyarakat::create([
            'nik' => $request->nik,
            'nama' => $request->nama,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'telp' => $request->telp,
            'status' => '0'
        ]);

        return redirect('/login')->with('success', 'Registrasi berhasil! Silakan login.');
    }

    public function logout(Request $request)
    {
        // Hapus semua data sesi
        $request->session()->flush();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login')->with('success', 'Berhasil logout!')->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }
}
