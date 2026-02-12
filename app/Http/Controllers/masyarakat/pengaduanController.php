<?php

namespace App\Http\Controllers\masyarakat;

use App\Http\Controllers\Controller;
use App\Models\Masyarakat;
use App\Models\Pengaduan;
use App\Models\Tanggapan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class pengaduanController extends Controller
{

    public function index()
    {
        return view('masyarakat.index');
    }

    
    public function pengaduanSaya(Request $request)
    {
        // Ambil NIK atau ID masyarakat yang login dari session
        $nik = Session::get('nik');
        
        // Ambil filter status dari request
        $statusFilter = $request->input('status', 'all');
        
        // Query untuk mengambil data pengaduan sesuai NIK dan filter status
        $query = Pengaduan::with(['masyarakat', 'tanggapan'])->where('nik', $nik);
        
        // Terapkan filter jika status tidak "all"
        if ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }
        
        $pengaduan = $query->paginate(3);
        
        return view('masyarakat.pengaduan', compact('pengaduan'));
    }


    public function store(Request $request)
    {
        // Validasi data yang dikirimkan
        $validatedData = $request->validate([
            'tanggal_pengaduan' => 'required|date',
            'isi_laporan' => 'required|string',
            'photo' => 'nullable|image|max:2048', // Maks 2MB per foto
        ]);

        // Ambil `nik` dari sesi atau Auth (contoh jika Anda menggunakan session)
        $nik = session('nik'); // atau bisa gunakan Auth jika sudah disesuaikan dengan model login
        // dd($nik);
        // Tangani upload foto dan simpan path-nya
        $fotoPath = null;
        if ($request->hasFile('photo')) {
            $fotoPath = $request->file('photo')->store('Pengaduan_foto', 'public');
        }

        // Buat pengaduan baru
        Pengaduan::create([
            'tgl_pengaduan' => $validatedData['tanggal_pengaduan'],
            'isi_laporan' => $validatedData['isi_laporan'],
            'nik' => $nik, // masukkan nik masyarakat yang sedang login
            'foto' => $fotoPath, // path ke foto yang diunggah
            'status' => '0', // Status default
        ]);

        // Redirect pengguna setelah pengaduan berhasil disimpan
        return redirect()->route('masyarakat.index')->with('success', 'Pengaduan berhasil disampaikan.');
    }

    /**
     * Display the specified resource.
     */
    public function profile()
    {
        $nik = Session::get('nik');

        $profile = Masyarakat::where('nik', $nik)->first();
        $pengaduan = Pengaduan::where('nik', $nik)->count();
        $pengaduan_selesai = Pengaduan::where('nik', $nik)->where('status','selesai')->count();
        $pengaduan_proses = Pengaduan::where('nik', $nik)->where('status','proses')->count();

        return view('masyarakat.profile', compact('profile','pengaduan','pengaduan_selesai','pengaduan_proses'));        
    }




    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
// Controller

    public function destroy($id_pengaduan)
    {
        // Temukan pengaduan berdasarkan id_pengaduan
        $pengaduan = Pengaduan::findOrFail($id_pengaduan);

        // Cek apakah pengaduan sudah memiliki tanggapan
        $tanggapan = Tanggapan::where('id_pengaduan', $id_pengaduan)->first();

        // Jika ada tanggapan, jangan izinkan penghapusan
        if ($tanggapan) {
            return redirect()->back()->with('error', 'Pengaduan ini sudah memiliki tanggapan dan tidak bisa dihapus.');
        }

        // Jika tidak ada tanggapan, hapus pengaduan
        $pengaduan->delete();

        // Redirect atau memberi respons sesuai kebutuhan
        return redirect()->back()->with('success', 'Pengaduan berhasil dihapus.');
    }


}
