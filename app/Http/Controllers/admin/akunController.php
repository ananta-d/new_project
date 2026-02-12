<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Masyarakat;
use App\Models\Petugas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;

class akunController extends Controller
{
    public function index()
    {
        return view('admin.daftar-akun');
    }

    // function admin
    public function admin()
    {
        $data['petugas'] = Petugas::where('level','admin')->get();
        return view('admin.akun.admin',$data);
    }

    
    public function adminCreate()
    {
        return view('admin.akun.add-admin');
    }

    public function adminEdit($id_petugas)
    {
        $data['petugas'] = Petugas::where('id_petugas', $id_petugas)->first();
       return view('admin.akun.edit-admin',$data);
    }

    
    public function adminStore(Request $request)
    {
        // dd($request->all());
        $request->validate([
            'nama_petugas' => 'required|string|max:255',
            'username' => [
                'required',
                'max:25',
                Rule::unique('masyarakat', 'username'),
                Rule::unique('petugas', 'username')
            ],
            'password' => 'required|string|min:6',
            'telp' => 'required|string|max:20',
            'level' => 'required|in:admin,petugas',
        ]);

        $petugas = Petugas::create([
            'nama_petugas' => $request->nama_petugas,
            'username' => $request->username,
            'password' => Hash::make($request->password),
            'telp' => $request->telp,
            'level' => $request->level,
        ]);

        $idAdmin = Session::get('id_petugas');
        $namaAdmin = Session::get('nama');

        // Logging aktivitas pembuatan akun petugas
        ActivityLog::create([
            'user_id' => $idAdmin, // ID admin yang membuat akun
            'user_type' => 'admin', 
            'action' => 'create_admin',
            'description' => "Admin : {$namaAdmin} Membuat akun Admin dengan nama : {$petugas->nama_petugas} (Level: {$petugas->level})",
            'ip_address' => request()->ip()
        ]);
    
        return redirect()->route('admin.akun.admin')->with('success', 'Akun berhasil dibuat');

    }

    public function adminUpdate(Request $request, $id_petugas)
    {
        $petugas = Petugas::findOrFail($id_petugas); // Ambil data petugas berdasarkan ID

        $validatedData = $request->validate([
            'nama_petugas' => 'required|string|max:255',
            'username' => [
                'required',
                'max:25',
                Rule::unique('masyarakat', 'username'),
                Rule::unique('petugas', 'username')->ignore($petugas->id_petugas, 'id_petugas') // Tambahkan pengecualian untuk username saat ini
            ],
            'telp' => 'required|string|max:20',
        ]);
    
        $updateData = [
            'nama_petugas' => $validatedData['nama_petugas'],
            'username' => $validatedData['username'],
            'telp' => $validatedData['telp'],
        ];
    
        // Update password jika disediakan
        if (!empty($request->password)) {
            $updateData['password'] = Hash::make($request->password);
        }
    
        $petugas->update($updateData);

        $idAdmin = Session::get('id_petugas');
        $namaAdmin = Session::get('nama');

        
        ActivityLog::create([
            'user_id' => $idAdmin, // ID admin yang membuat akun
            'user_type' => 'admin', 
            'action' => 'update_admin',
            'description' => "Admin : {$namaAdmin} Mengupdate akun Admin dengan nama : {$petugas->nama_petugas} (Level: {$petugas->level})",
            'ip_address' => request()->ip()
        ]);
    
        return redirect()->route('admin.akun.admin')->with('success', 'Data Admin berhasil diperbarui');
    }

    public function adminDelete($id_petugas)
    {
                // Cari data petugas berdasarkan ID
        $petugas = Petugas::findOrFail($id_petugas);

        // Hapus data petugas
        $petugas->delete();

        $idAdmin = Session::get('id_petugas');
        $namaAdmin = Session::get('nama');

        
        ActivityLog::create([
            'user_id' => $idAdmin, // ID admin yang membuat akun
            'user_type' => 'admin', 
            'action' => 'delete_admin',
            'description' => "Admin : {$namaAdmin} Menghapus akun Admin dengan nama : {$petugas->nama_petugas} (Level: {$petugas->level})",
            'ip_address' => request()->ip()
        ]);

        // Redirect dengan pesan sukses
        return redirect()->route('admin.akun.admin')->with('success', 'Data Admin berhasil dihapus');
    }



    // Petugas
    public function petugas()
    {
        $data['admin'] = Petugas::where('level','petugas')->get();
        return view('admin.akun.petugas',$data);
    }


    public function petugasCreate()
    {
        return view('admin.akun.add-petugas');
    }

    public function petugasStore(Request $request)
    {
        $request->validate([
            'nama_petugas' => 'required|string|max:255',
            'username' => [
                'required',
                'max:25',
                Rule::unique('masyarakat', 'username'),
                Rule::unique('petugas', 'username')
            ],
            'password' => 'required|string|min:6',
            'telp' => 'required|string|max:20',
            'level' => 'required|in:admin,petugas',
        ]);

        $petugas = Petugas::create([
            'nama_petugas' => $request->nama_petugas,
            'username' => $request->username,
            'password' => Hash::make($request->password),
            'telp' => $request->telp,
            'level' => $request->level,
        ]);

        // Ambil ID admin dari session
        $idAdmin = Session::get('id_petugas');
        $namaAdmin = Session::get('nama');

        // Logging aktivitas pembuatan akun petugas
        ActivityLog::create([
            'user_id' => $idAdmin, // ID admin yang membuat akun
            'user_type' => 'admin', 
            'action' => 'create_petugas',
            'description' => "Admin : {$namaAdmin} Membuat akun petugas dengan nama : {$petugas->nama_petugas} (Level: {$petugas->level})",
            'ip_address' => request()->ip()
        ]);
        
    
        return redirect()->route('admin.akun.petugas')->with('success', 'Akun berhasil dibuat');
    }

    public function petugasEdit($id_petugas)
    {
        $data['petugas'] = Petugas::where('id_petugas', $id_petugas)->first();
       return view('admin.akun.edit-petugas',$data);
    }

    public function petugasUpdate(Request $request, $id_petugas)
    {
        $petugas = Petugas::findOrFail($id_petugas); // Ambil data petugas berdasarkan ID

        $validatedData = $request->validate([
            'nama_petugas' => 'required|string|max:255',
            'username' => [
                'required',
                'max:25',
                Rule::unique('masyarakat', 'username'),
                Rule::unique('petugas', 'username')->ignore($petugas->id_petugas, 'id_petugas') // Tambahkan pengecualian untuk username saat ini
            ],
            'telp' => 'required|string|max:20',
        ]);
    
        $updateData = [
            'nama_petugas' => $validatedData['nama_petugas'],
            'username' => $validatedData['username'],
            'telp' => $validatedData['telp'],
        ];
    
        // Update password jika disediakan
        if (!empty($request->password)) {
            $updateData['password'] = Hash::make($request->password);
        }
    
        $petugas->update($updateData);

        $idAdmin = Session::get('id_petugas');
        $namaAdmin = Session::get('nama');

        
        ActivityLog::create([
            'user_id' => $idAdmin, // ID admin yang membuat akun
            'user_type' => 'admin', 
            'action' => 'update_petugas',
            'description' => "Admin : {$namaAdmin} Mengupdate akun Petugas dengan nama : {$petugas->nama_petugas} (Level: {$petugas->level})",
            'ip_address' => request()->ip()
        ]);
    
        return redirect()->route('admin.akun.petugas')->with('success', 'Data Admin berhasil diperbarui');
    }

    public function petugasDelete($id_petugas)
    {
        $petugas = Petugas::findOrFail($id_petugas);
        // Hapus data petugas
        $petugas->delete();

        $idAdmin = Session::get('id_petugas');
        $namaAdmin = Session::get('nama');

        
        ActivityLog::create([
            'user_id' => $idAdmin, // ID admin yang membuat akun
            'user_type' => 'admin', 
            'action' => 'delete_petugas',
            'description' => "Admin : {$namaAdmin} Menghapus akun Petugas dengan nama : {$petugas->nama_petugas} (Level: {$petugas->level})",
            'ip_address' => request()->ip()
        ]);

        // Redirect dengan pesan sukses
        return redirect()->route('admin.akun.petugas')->with('success', 'Data petugas berhasil dihapus');
    }

    // MAsyarakat
    public function masyarakat()
    {
        $data['masyarakat'] = Masyarakat::latest()->get();
        return view('admin.akun.masyarakat',$data);
    }

    public function masyarakatCreate()
    {
        return view('admin.akun.add-masyarakat');
    }

    public function masyarakatStore(Request $request)
    {        
        // dd($request->all());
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
            'telp' => $request->telp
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

    public function masyarakatEdit($nik)
    {
        $masyarakat = Masyarakat::where('nik', $nik)->first();
        // Melihat apakah data ditemukan
    
        $data['masyarakat'] = $masyarakat;
        return view('admin.akun.edit-masyarakat', $data);
    }

    public function masyarakatUpdate(Request $request ,$nik)
    {
        // Ambil data masyarakat berdasarkan nik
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

    public function masyarakatDelete($nik)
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
