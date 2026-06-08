<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Mahasiswa;

class ClassificationController extends Controller
{
    public function index()
    {
        $totalTraining = Mahasiswa::count();

        return view('klasifikasi', compact('totalTraining'));
    }

    public function predict(Request $request)
    {
        $request->validate([
            'ipk' => 'required|numeric',
            'kehadiran' => 'required|numeric',
            'sks_lulus' => 'required|numeric',
            'status_kerja' => 'required',
            'algoritma' => 'required'
        ]);

        if ($request->algoritma == 'knn') {
            return $this->predictKnn($request);
        } elseif ($request->algoritma == 'decision_tree') {
            return $this->predictDecisionTree($request);
        }

        $total = Mahasiswa::count();

        $totalYa = Mahasiswa::where('tepat_waktu', 'Ya')->count();
        $totalTidak = Mahasiswa::where('tepat_waktu', 'Tidak')->count();

        if ($total == 0) {
            return redirect()->back()
                ->with('error', 'Data training tidak ditemukan.');
        }

        $pYa = $totalYa / $total;
        $pTidak = $totalTidak / $total;

        /*
        |--------------------------------------------------------------------------
        | KATEGORISASI DATA TESTING
        |--------------------------------------------------------------------------
        */

        $ipkTinggi = $request->ipk >= 3;
        $hadirTinggi = $request->kehadiran >= 80;
        $sksTinggi = $request->sks_lulus >= 110;

        /*
        |--------------------------------------------------------------------------
        | PROBABILITAS IPK
        |--------------------------------------------------------------------------
        */

        $ipkYa = Mahasiswa::where('tepat_waktu', 'Ya')
            ->where('ipk', $ipkTinggi ? '>=' : '<', 3)
            ->count();

        $ipkTidak = Mahasiswa::where('tepat_waktu', 'Tidak')
            ->where('ipk', $ipkTinggi ? '>=' : '<', 3)
            ->count();

        /*
        |--------------------------------------------------------------------------
        | PROBABILITAS KEHADIRAN
        |--------------------------------------------------------------------------
        */

        $hadirYa = Mahasiswa::where('tepat_waktu', 'Ya')
            ->where('kehadiran', $hadirTinggi ? '>=' : '<', 80)
            ->count();

        $hadirTidak = Mahasiswa::where('tepat_waktu', 'Tidak')
            ->where('kehadiran', $hadirTinggi ? '>=' : '<', 80)
            ->count();

        /*
        |--------------------------------------------------------------------------
        | PROBABILITAS SKS
        |--------------------------------------------------------------------------
        */

        $sksYa = Mahasiswa::where('tepat_waktu', 'Ya')
            ->where('sks_lulus', $sksTinggi ? '>=' : '<', 110)
            ->count();

        $sksTidak = Mahasiswa::where('tepat_waktu', 'Tidak')
            ->where('sks_lulus', $sksTinggi ? '>=' : '<', 110)
            ->count();

        /*
        |--------------------------------------------------------------------------
        | STATUS KERJA
        |--------------------------------------------------------------------------
        */

        $kerjaYa = Mahasiswa::where('tepat_waktu', 'Ya')
            ->where('status_kerja', $request->status_kerja)
            ->count();

        $kerjaTidak = Mahasiswa::where('tepat_waktu', 'Tidak')
            ->where('status_kerja', $request->status_kerja)
            ->count();

        /*
        |--------------------------------------------------------------------------
        | LAPLACE SMOOTHING
        |--------------------------------------------------------------------------
        */

        $pIpkYa = ($ipkYa + 1) / ($totalYa + 2);
        $pIpkTidak = ($ipkTidak + 1) / ($totalTidak + 2);

        $pHadirYa = ($hadirYa + 1) / ($totalYa + 2);
        $pHadirTidak = ($hadirTidak + 1) / ($totalTidak + 2);

        $pSksYa = ($sksYa + 1) / ($totalYa + 2);
        $pSksTidak = ($sksTidak + 1) / ($totalTidak + 2);

        $pKerjaYa = ($kerjaYa + 1) / ($totalYa + 2);
        $pKerjaTidak = ($kerjaTidak + 1) / ($totalTidak + 2);

        /*
        |--------------------------------------------------------------------------
        | NAIVE BAYES
        |--------------------------------------------------------------------------
        */

        $probYa =
            $pYa *
            $pIpkYa *
            $pHadirYa *
            $pSksYa *
            $pKerjaYa;

        $probTidak =
            $pTidak *
            $pIpkTidak *
            $pHadirTidak *
            $pSksTidak *
            $pKerjaTidak;

        $hasil = $probYa > $probTidak
            ? 'Ya'
            : 'Tidak';

        return redirect('/')
            ->with('prediction', $hasil)
            ->with('prob_ya', $probYa)
            ->with('prob_tidak', $probTidak)
            ->with('algoritma_digunakan', 'naive_bayes');
    }

    private function predictKnn(Request $request)
    {
        $semuaData = \App\Models\Mahasiswa::all();
        
        if ($semuaData->isEmpty()) {
            return redirect()->back()
                ->with('error', 'Data training tidak ditemukan.');
        }

        $inputIpk = $request->ipk;
        $inputKehadiran = $request->kehadiran;
        $inputSks = $request->sks_lulus;
        $inputKerja = $request->status_kerja == 'Ya' ? 1 : 0;

        $maxIpk = 4.0;
        $maxKehadiran = 100.0;
        $maxSks = 150.0; 

        $normInputIpk = $inputIpk / $maxIpk;
        $normInputKehadiran = $inputKehadiran / $maxKehadiran;
        $normInputSks = $inputSks / $maxSks;

        $distances = [];

        foreach ($semuaData as $data) {
            $normDataIpk = $data->ipk / $maxIpk;
            $normDataKehadiran = $data->kehadiran / $maxKehadiran;
            $normDataSks = $data->sks_lulus / $maxSks;
            $dataKerja = $data->status_kerja == 'Ya' ? 1 : 0;

            $dist = sqrt(
                pow($normInputIpk - $normDataIpk, 2) +
                pow($normInputKehadiran - $normDataKehadiran, 2) +
                pow($normInputSks - $normDataSks, 2) +
                pow($inputKerja - $dataKerja, 2)
            );

            $distances[] = [
                'jarak' => $dist,
                'tepat_waktu' => $data->tepat_waktu
            ];
        }

        usort($distances, function($a, $b) {
            return $a['jarak'] <=> $b['jarak'];
        });

        $k = 5;
        $topK = array_slice($distances, 0, $k);

        $voteYa = 0;
        $voteTidak = 0;

        foreach ($topK as $neighbor) {
            if ($neighbor['tepat_waktu'] == 'Ya') {
                $voteYa++;
            } else {
                $voteTidak++;
            }
        }

        $hasil = $voteYa > $voteTidak ? 'Ya' : 'Tidak';

        return redirect('/')
            ->with('prediction', $hasil)
            ->with('knn_ya', $voteYa)
            ->with('knn_tidak', $voteTidak)
            ->with('algoritma_digunakan', 'knn');
    }

    private function predictDecisionTree(Request $request)
    {
        $semuaData = \App\Models\Mahasiswa::all();
        
        if ($semuaData->isEmpty()) {
            return redirect()->back()
                ->with('error', 'Data training tidak ditemukan.');
        }

        $dataArray = $semuaData->toArray();

        $features = [
            ['name' => 'ipk', 'is_categorical' => false],
            ['name' => 'kehadiran', 'is_categorical' => false],
            ['name' => 'sks_lulus', 'is_categorical' => false],
            ['name' => 'status_kerja', 'is_categorical' => true],
        ];

        $dtService = new \App\Services\DecisionTreeService(5, 2); // max_depth=5, min_samples=2
        
        $tree = $dtService->buildTree($dataArray, $features);

        $input = [
            'ipk' => (float) $request->ipk,
            'kehadiran' => (float) $request->kehadiran,
            'sks_lulus' => (float) $request->sks_lulus,
            'status_kerja' => $request->status_kerja,
        ];

        $result = $dtService->predict($tree, $input);

        return redirect('/')
            ->with('prediction', $result['prediction'])
            ->with('dt_confidence', $result['confidence'])
            ->with('dt_samples', $result['samples'])
            ->with('algoritma_digunakan', 'decision_tree');
    }
}