<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Pengaduan;
use App\Models\Tanggapan;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;

class adminController extends Controller
{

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
        $pengaduan_baru = Pengaduan::where('status','0')->count();
        $pengaduan_proses = Pengaduan::where('status','proses')->count();
        $pengaduan_selesai = Pengaduan::where('status','selesai')->count();

        return view('admin.index' ,compact('pengaduan','total_pengaduan','pengaduan_baru','pengaduan_proses','pengaduan_selesai','chartData', 'labels'));
    }



// AdminController.php
    public function pengaduan(Request $request)
    {
        // Mulai query dasar dengan relasi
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
        
        // Debug untuk melihat jumlah data yang diambil
        // Log::info('Total Data:', ['count' => $pengaduan->count()]);
        
        return view('admin.pengaduan.baru', compact('pengaduan'));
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
        return view('admin.pengaduan.proses', compact('pengaduan'));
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
        return view('admin.pengaduan.selesai', compact('pengaduan'));
    }

    public function terima($id_pengaduan)
    {
        $pengaduan = Pengaduan::where('id_pengaduan', $id_pengaduan);
        // dd($pengaduan);
        $updateData = [
            'status' => 'proses'
        ];

        $pengaduan->update($updateData);

        $idAdmin = Session::get('id_petugas');
        $namaAdmin = Session::get('nama');

        ActivityLog::create([
            'user_id' => $idAdmin, // ID admin yang membuat akun
            'user_type' => 'admin', 
            'action' => 'konfirmasi_pengaduan',
            'description' => "Admin : {$namaAdmin} Konfirmasi Pengaduan",
            'ip_address' => request()->ip()
        ]);

        return back()->with('success', 'Pengaduan diterima');

    }

    public function tolak($id_pengaduan)
    {
        $id = Pengaduan::where('id_pengaduan', $id_pengaduan);
        // dd($id); 

        $id->delete();

        $idAdmin = Session::get('id_petugas');
        $namaAdmin = Session::get('nama');

        
        ActivityLog::create([
            'user_id' => $idAdmin,
            'user_type' => 'admin', 
            'action' => 'tolak_pengaduan',
            'description' => "Admin : {$namaAdmin} Menolak Pengaduan",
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

        $idAdmin = Session::get('id_petugas');
        $namaAdmin = Session::get('nama');

        
        ActivityLog::create([
            'user_id' => $idAdmin, // ID admin yang membuat akun
            'user_type' => 'admin', 
            'action' => 'konfirmasi_pengaduan',
            'description' => "Admin : {$namaAdmin} Menyelesaikan Pengaduan",
            'ip_address' => request()->ip()
        ]);

        return back()->with('success', 'Pengaduan Selesai');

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

        $idAdmin = Session::get('id_petugas');
        $namaAdmin = Session::get('nama');

        
        ActivityLog::create([
            'user_id' => $idAdmin, // ID admin yang membuat akun
            'user_type' => 'admin', 
            'action' => 'create_masyarakat',
            'description' => "Admin : {$namaAdmin} Memberikan tanggapan ",
            'ip_address' => request()->ip()
        ]);

        return response()->json(['success' => true]);

        // return redirect()->back();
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

    public function activityLog(Request $request)
    {
        // $activitylogs = ActivityLog::when(request('user_type'), function($query, $userType) {
        //     return $query->where('user_type', $userType);
        // })
        // ->when(request('action'), function($query, $action) {
        //     return $query->where('action', $action);
        // })
        // ->orderBy('created_at', 'desc')
        // ->paginate(50);

        // $activitylogs = ActivityLog::orderBy('created_at','desc')->paginate(50);

        $search = $request->input('search');
        $query = ActivityLog::orderBy('created_at','desc')->latest();

        // $query = Masyarakat::where('status','verifikasi')->latest();

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('user_type', 'LIKE', "%{$search}%")
                  ->orWhere('action', 'LIKE', "%{$search}%")
                  ->orWhere('description', 'LIKE', "%{$search}%");
            });
        }

        $activitylogs = $query->paginate(50);

        return view('admin.activityLog',compact('activitylogs'));
    }
}
