<?php

namespace App\Http\Controllers\masyarakat;

use App\Http\Controllers\Controller;
use App\Models\Tanggapan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MasyarakatController extends Controller
{
    public function getTanggapan($id_pengaduan)
    {
        $tanggapan = Tanggapan::with(['petugas', 'pengaduan.masyarakat'])
            ->where('id_pengaduan', $id_pengaduan)
            ->orderBy('tgl_tanggapan', 'asc')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'tanggapan' => $item->tanggapan,
                    'tgl_tanggapan' => $item->tgl_tanggapan,
                    'nama' => $item->petugas ? $item->petugas->nama_petugas : $item->pengaduan->masyarakat->nama,
                    'pengirim' => $item->petugas ? 'petugas' : 'masyarakat'
                ];
            });
    
        return response()->json($tanggapan);
    }

    public function Tanggapan(Request $request)
    {

        $request->validate([
            'id_pengaduan' => 'required|integer',
            'tanggapan' => 'required|string',
        ]);

        Tanggapan::create([
            'id_pengaduan' => $request->id_pengaduan,
            'tanggapan' => $request->tanggapan,
            'tgl_tanggapan' => now(),
            'pengirim' => 'masyarakat',
            'nik' => session('nik'), // Menggunakan session untuk mendapatkan id_petugas
        ]);

        return response()->json(['success' => true]);
        
    }
}
