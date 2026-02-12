<?php

namespace App\Http\Controllers\petugas;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Pengaduan;
use App\Models\Tanggapan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class petugasController extends Controller
{
    // Menu dashboard
    public function index()
    {
        $endDate = Carbon::today();
        $startDate = $endDate->copy()->subDays(6);

        $pengaduanData = Pengaduan::selectRaw('DATE(tgl_pengaduan) as date, COUNT(*) as count')
            ->whereBetween('tgl_pengaduan', [$startDate, $endDate])
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->keyBy('date');

        $chartData = [];
        $labels = [];

        for ($date = $startDate; $date <= $endDate; $date->addDay()) {
            $dateString = $date->toDateString();
            $labels[] = $date->format('D'); // Day name (e.g., Mon, Tue)
            $chartData[] = $pengaduanData->get($dateString)->count ?? 0;
        }

        $pengaduan = Pengaduan::latest()->take(5)->get();
        $total_pengaduan = Pengaduan::count();
        $pengaduan_baru = Pengaduan::where('status', '0')->count();
        $pengaduan_proses = Pengaduan::where('status', 'proses')->count();
        $pengaduan_selesai = Pengaduan::where('status', 'selesai')->count();
        return view('petugas.index', compact('pengaduan', 'total_pengaduan', 'pengaduan_baru', 'pengaduan_proses', 'pengaduan_selesai', 'chartData', 'labels'));
    }

    public function pengaduan(Request $request)
    {
        $query = Pengaduan::with(['masyarakat', 'tanggapan'])->where('status', '0');
        
        if ($request->filled('tanggal')) {
            $query->whereDate('tgl_pengaduan', $request->tanggal);
        }
        
        if ($request->filled('urutan')) {
            if ($request->urutan === 'terlama') {
                $query->orderBy('created_at', 'asc');
            } else {
                $query->orderBy('created_at', 'desc');
            }
        } else {
            $query->orderBy('created_at', 'desc'); // Urutan default
        }
        
        $pengaduan = $query->paginate(6);
        return view('petugas.pengaduan', compact('pengaduan'));
    }

    public function pengaduanProses(Request $request)
    {
        $query = Pengaduan::with(['masyarakat', 'tanggapan'])->where('status', 'proses');
        
        if ($request->filled('tanggal')) {
            $query->whereDate('tgl_pengaduan', $request->tanggal);
        }
        
        if ($request->filled('urutan')) {
            if ($request->urutan === 'terlama') {
                $query->orderBy('created_at', 'asc');
            } else {
                $query->orderBy('created_at', 'desc');
            }
        } else {
            $query->orderBy('created_at', 'desc'); // Urutan default
        }
        
        $pengaduan = $query->paginate(6);
        return view('petugas.pengaduan-proses', compact('pengaduan'));
    }

    public function pengaduanSelesai(Request $request)
    {
        $query = Pengaduan::with(['masyarakat', 'tanggapan'])->where('status', 'selesai');
        
        if ($request->filled('tanggal')) {
            $query->whereDate('tgl_pengaduan', $request->tanggal);
        }
        
        if ($request->filled('urutan')) {
            if ($request->urutan === 'terlama') {
                $query->orderBy('created_at', 'asc');
            } else {
                $query->orderBy('created_at', 'desc');
            }
        } else {
            $query->orderBy('created_at', 'desc'); // Urutan default
        }
        
        $pengaduan = $query->paginate(6);
        return view('petugas.pengaduan-selesai', compact('pengaduan'));
    }

    public function tolak($id_pengaduan)
    {
        $id = Pengaduan::where('id_pengaduan', $id_pengaduan);
        // dd($id); 

        $id->delete();

        $idPetugas = Session::get('id_petugas');
        $namaPetugas = Session::get('nama');


        ActivityLog::create([
            'user_id' => $idPetugas,
            'user_type' => 'petugas',
            'action' => 'tolak pengaduan',
            'description' => "petugas : {$namaPetugas} Menolak Pengaduan",
            'ip_address' => request()->ip()
        ]);

        return back()->with('success', 'Pengaduan ditolak');
    }

    public function selesai($id_pengaduan)
    {
        $pengaduan = Pengaduan::where('id_pengaduan', $id_pengaduan);
        // dd($pengaduan);
        $updateData = [
            'status' => 'selesai'
        ];

        $pengaduan->update($updateData);

        $idPetugas = Session::get('id_petugas');
        $namaPetugas = Session::get('nama');


        ActivityLog::create([
            'user_id' => $idPetugas, // ID admin yang membuat akun
            'user_type' => 'petugas',
            'action' => 'selesai pengaduan',
            'description' => "Petugas : {$namaPetugas} Menyelesaikan Pengaduan",
            'ip_address' => request()->ip()
        ]);

        return back()->with('success', 'Pengaduan selesai');
    }

    public function tanggapan(Request $request)
    {

        $request->validate([
            'id_pengaduan' => 'required|integer',
            'tanggapan' => 'required|string',
        ]);

        Tanggapan::create([
            'id_pengaduan' => $request->id_pengaduan,
            'tanggapan' => $request->tanggapan,
            'tgl_tanggapan' => now(),
            'id_petugas' => session('id_petugas'), // Menggunakan session untuk mendapatkan id_petugas
        ]);

        return response()->json(['success' => true]);
    }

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



    public function getPengaduanDetail($id_pengaduan)
    {
        $pengaduan = Pengaduan::with('masyarakat') // Pastikan relasi ke masyarakat sudah terdefinisi
            ->where('id_pengaduan', $id_pengaduan)
            ->first();

        if (!$pengaduan) {
            return response()->json(['message' => 'Pengaduan tidak ditemukan'], 404);
        }

        return response()->json($pengaduan);
    }

    public function terima($id_pengaduan)
    {
        $pengaduan = Pengaduan::where('id_pengaduan', $id_pengaduan);
        // dd($pengaduan);
        $updateData = [
            'status' => 'proses'
        ];

        $pengaduan->update($updateData);

        $idPetugas = Session::get('id_petugas');
        $namaPetugas = Session::get('nama');


        ActivityLog::create([
            'user_id' => $idPetugas, // ID admin yang membuat akun
            'user_type' => 'petugas',
            'action' => 'konfirmasi_pengaduan',
            'description' => "Petugas : {$namaPetugas} Konfirmasi Pengaduan",
            'ip_address' => request()->ip()
        ]);

        return back()->with('success', 'Pengaduan diterima');
    }
}
