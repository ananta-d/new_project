<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Pengaduan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    public function laporan()
    {   
        $laporan = Pengaduan::all();
        return view('admin.laporan', compact('laporan'));
    }

    public function filterLaporan(Request $request)
    {
        // Buat query dasar
        $query = Pengaduan::with('masyarakat');

        // Filter berdasarkan status
        if ($request->has('status') && $request->status !== '') {
            $query->where('status', $request->status);
        }

        // Filter berdasarkan rentang tanggal
        if ($request->has('start_date') && $request->has('end_date') && 
            $request->start_date !== '' && $request->end_date !== '') {
            $query->whereBetween('tgl_pengaduan', [
                $request->start_date, 
                $request->end_date
            ]);
        }

        // Dapatkan pengaduan yang difilter
        $laporan = $query->get();

        // Kembalikan sebagai JSON untuk request AJAX
        return response()->json($laporan);
    }

    public function printSingleLaporan($id)
    {
        $laporan = Pengaduan::with('masyarakat')->where('id_pengaduan', $id)->get();
        $pdf = Pdf::loadView('admin.laporan_print', compact('laporan'));
        return $pdf->download('laporan_pengaduan_' . $id . '.pdf');
    }

    public function printLaporan(Request $request)
    {
        // Buat query dasar
        $query = Pengaduan::with('masyarakat');
    
        // Filter berdasarkan status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
    
        // Filter berdasarkan rentang tanggal
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('tgl_pengaduan', [
                $request->start_date, 
                $request->end_date
            ]);
        }
    
        // Dapatkan pengaduan yang difilter
        $laporan = $query->get();
    
        // Generate PDF
        $pdf = Pdf::loadView('admin.laporan_print', compact('laporan'));
        
        // Nama file dinamis berdasarkan filter
        $filename = 'laporan_pengaduan_';
        $filename .= $request->status ? $request->status . '_' : 'semua_';
        $filename .= $request->start_date && $request->end_date 
            ? $request->start_date . '_to_' . $request->end_date 
            : 'semua_tanggal';
        $filename .= '.pdf';
        
        return $pdf->download($filename);
    }
}
