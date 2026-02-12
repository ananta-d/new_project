<?php

namespace App\Http\Controllers\admin\akun;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Masyarakat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;

class AkunMasyarakatContoller extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $query = Masyarakat::where('status','verifikasi')->latest();

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('nama', 'LIKE', "%{$search}%")
                  ->orWhere('username', 'LIKE', "%{$search}%");
            });
        }

        $masyarakat = $query->paginate(10);

        // $data['masyarakat'] = Masyarakat::latest()->get();
        return view('admin.akun.masyarakat', compact('masyarakat'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.akun.add-masyarakat');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nik' => 'required|string|unique:masyarakat,nik|size:16',
            'nama' => 'required|max:35',
            'username' => [
                'required',
                'max:25',
                Rule::unique('masyarakat', 'username'),
                Rule::unique('petugas', 'username')
            ],
            'password' => 'required|min:6|max:32',
            'telp' => 'required|max:13'
        ],
        [
            'nik.unique' => 'nik sudah di gunakan'
        ]

        );

        $masyarakat = Masyarakat::create([
            'nik' => $request->nik,
            'nama' => $request->nama,
            'username' => $request->username,
            'password' => Hash::make($request->password),
            'telp' => $request->telp,
            'status' => 'verifikasi'
        ]);

        $idAdmin = Session::get('id_petugas');
        $namaAdmin = Session::get('nama');

        
        ActivityLog::create([
            'user_id' => $idAdmin, // ID admin yang membuat akun
            'user_type' => 'admin', 
            'action' => 'create_masyarakat',
            'description' => "Admin : {$namaAdmin} Membuat akun Masyarakat dengan nama : {$masyarakat->nama} (NIK: {$masyarakat->nik})",
            'ip_address' => request()->ip()
        ]);

        return to_route('admin.akun.masyarakat')->with('success', 'Akun Masyarakat Berhasil Di Buat!.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($nik)
    {
        $masyarakat = Masyarakat::where('nik', $nik)->first();
        // Melihat apakah data ditemukan
    
        $data['masyarakat'] = $masyarakat;
        return view('admin.akun.edit-masyarakat', $data);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $nik)
    {
        $masyarakat = Masyarakat::where('nik', $nik)->firstOrFail();

        // Validasi data yang diterima
        $validatedData = $request->validate([
            'nama' => 'required|string|max:255',
            'nik' => [
                'required',
                'string',
                'max:16',
                Rule::unique('masyarakat', 'nik')->ignore($masyarakat->nik, 'nik'), // Pengecualian pada masyarakat
            ],
            'username' => [
                'required',
                'string',
                'max:25',
                Rule::unique('masyarakat', 'username')->ignore($masyarakat->username, 'username'), // Pengecualian pada masyarakat
                Rule::unique('petugas', 'username')->ignore($masyarakat->username, 'username') // Pengecualian pada petugas, dengan kolom 'username'
            ],
            'telp' => 'required|string|max:20',
        ]);

        // Siapkan data untuk update
        $updateData = [
            'nama' => $validatedData['nama'],
            'username' => $validatedData['username'],
            'telp' => $validatedData['telp'],
        ];

        // Update password jika disediakan
        if (!empty($request->password)) {
            $updateData['password'] = Hash::make($request->password);
        }

        // Lakukan update pada data masyarakat
        $masyarakat->update($updateData);

        $idAdmin = Session::get('id_petugas');
        $namaAdmin = Session::get('nama');

        
        ActivityLog::create([
            'user_id' => $idAdmin, // ID admin yang membuat akun
            'user_type' => 'admin', 
            'action' => 'update_masyarakat',
            'description' => "Admin : {$namaAdmin} Update akun Masyarakat dengan nama : {$masyarakat->nama} (NIK: {$masyarakat->nik})",
            'ip_address' => request()->ip()
        ]);

        // Redirect setelah update sukses
        return redirect()->route('admin.akun.masyarakat')->with('success', 'Data masyarakat berhasil diperbarui');
    }

    public function verifikasiAkun(Request $request)
    {
        $search = $request->input('search');
        $query = Masyarakat::where('status', '0')->latest();

        // $query = Masyarakat::where('status','verifikasi')->latest();

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('nama', 'LIKE', "%{$search}%")
                  ->orWhere('username', 'LIKE', "%{$search}%");
            });
        }

        $masyarakat = $query->paginate(10);


        return view('admin.akun.belum-verifikasi', compact('masyarakat') );
        // dd($pengaduan);
        // $masyarakat = [
        //     'status' => 'verifikasi'
        // ];

        
        // $nik->update($masyarakat);

        // return back()->with('success', 'akun di verifikasi');


    }
    public function verifikasi($nik)
    {
        $masyarakat = Masyarakat::where('nik', $nik);
        // dd($pengaduan);
        $update_data = [
            'status' => 'verifikasi'
        ];

        
        $masyarakat->update($update_data);

        return back()->with('success', 'akun di verifikasi');


    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($nik)
    {
        // Cari data masyarakat berdasarkan nik
        $masyarakat = Masyarakat::where('nik', $nik)->first();

        // Cek jika data masyarakat ditemukan
        if ($masyarakat) {
            // Hapus data masyarakat
            $masyarakat->delete();

            $idAdmin = Session::get('id_petugas');
            $namaAdmin = Session::get('nama');
    
            
            ActivityLog::create([
                'user_id' => $idAdmin, // ID admin yang membuat akun
                'user_type' => 'admin', 
                'action' => 'delete_masyarakat',
                'description' => "Admin : {$namaAdmin} Menghapus akun Masyarakat dengan nama : {$masyarakat->nama} (NIK: {$masyarakat->nik})",
                'ip_address' => request()->ip()
            ]);

            // Redirect dengan pesan sukses
            return redirect()->route('admin.akun.masyarakat')->with('success', 'Data masyarakat berhasil dihapus');
        } else {
            // Jika data tidak ditemukan, redirect dengan pesan error
            return redirect()->route('admin.akun.masyarakat')->with('error', 'Data masyarakat tidak ditemukan');
        }
    }
}
