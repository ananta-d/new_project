<?php

namespace App\Http\Controllers\admin\akun;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Petugas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;

class AkunPetugasContoller extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $query = Petugas::where('level', 'petugas');

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('nama_petugas', 'LIKE', "%{$search}%")
                  ->orWhere('username', 'LIKE', "%{$search}%");
            });
        }

        $petugas = $query->paginate(10);
        return view('admin.akun.petugas',compact('petugas'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.akun.add-petugas');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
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
    public function edit($id_petugas)
    {
        $data['petugas'] = Petugas::where('id_petugas', $id_petugas)->first();
        return view('admin.akun.edit-petugas',$data);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id_petugas)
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

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id_petugas)
    {
        $petugas = Petugas::findOrFail($id_petugas);
        $petugas->delete();

        $idAdmin = Session::get('id_petugas');
        $namaAdmin = Session::get('nama');

        ActivityLog::create([
            'user_id' => $idAdmin,
            'user_type' => 'admin', 
            'action' => 'delete_petugas',
            'description' => "Admin : {$namaAdmin} Menghapus akun Petugas dengan nama : {$petugas->nama_petugas} (Level: {$petugas->level})",
            'ip_address' => request()->ip()
        ]);

        // Redirect dengan pesan sukses
        return redirect()->route('admin.akun.petugas')->with('success', 'Data petugas berhasil dihapus');
    }
}
