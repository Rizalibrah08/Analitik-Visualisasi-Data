<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Prediksi Kelulusan Mahasiswa</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body class="bg-light">

<div class="container py-5">

    <div class="row justify-content-center">

        <div class="col-lg-8">

            <div class="card shadow-lg border-0">

                <div class="card-header bg-primary text-white text-center py-4">

                    <h2 class="mb-2">
                        Sistem Prediksi Kelulusan Mahasiswa
                    </h2>

                    <p class="mb-0">
                        Implementasi Metode Klasifikasi Naive Bayes
                    </p>

                </div>

                <div class="card-body">

                    <!-- Informasi Sistem -->

                    <div class="row mb-4">

                        <div class="col-md-6">

                            <div class="card border-success">
                                <div class="card-body text-center">

                                    <h6 class="text-success">
                                        Data Training
                                    </h6>

                                    <h3>
                                        {{ $totalTraining ?? 500 }}
                                    </h3>

                                    <small>
                                        Data Historis Mahasiswa
                                    </small>

                                </div>
                            </div>

                        </div>

                        <div class="col-md-6">

                            <div class="card border-info">
                                <div class="card-body text-center">

                                    <h6 class="text-info">
                                        Algoritma
                                    </h6>

                                    <h3 id="display-algo-title">
                                        Naive Bayes
                                    </h3>

                                    <small id="display-algo-desc">
                                        Classification
                                    </small>

                                </div>
                            </div>

                        </div>

                    </div>

                    <hr>

                    <h4 class="mb-3">
                        Data Testing
                    </h4>

                    <form action="{{ url('/predict') }}" method="POST">

                        @csrf

                        <div class="row">

                            <div class="col-md-6 mb-3">

                                <label class="form-label fw-bold">
                                    IPK
                                </label>

                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    max="4"
                                    name="ipk"
                                    class="form-control"
                                    placeholder="Contoh: 3.50"
                                    required>

                            </div>

                            <div class="col-md-6 mb-3">

                                <label class="form-label fw-bold">
                                    Kehadiran (%)
                                </label>

                                <input
                                    type="number"
                                    min="0"
                                    max="100"
                                    name="kehadiran"
                                    class="form-control"
                                    placeholder="Contoh: 90"
                                    required>

                            </div>

                        </div>

                        <div class="row">

                            <div class="col-md-6 mb-3">

                                <label class="form-label fw-bold">
                                    SKS Lulus
                                </label>

                                <input
                                    type="number"
                                    name="sks_lulus"
                                    class="form-control"
                                    placeholder="Contoh: 120"
                                    required>

                            </div>

                            <div class="col-md-6 mb-3">

                                <label class="form-label fw-bold">
                                    Status Kerja
                                </label>

                                <select
                                    class="form-select"
                                    name="status_kerja"
                                    required>

                                    <option value="">
                                        -- Pilih Status --
                                    </option>

                                    <option value="Ya">
                                        Ya
                                    </option>

                                    <option value="Tidak">
                                        Tidak
                                    </option>

                                </select>

                            </div>

                        </div>

                        <div class="row">

                            <div class="col-md-12 mb-3">

                                <label class="form-label fw-bold">
                                    Metode / Algoritma Prediksi
                                </label>

                                <select
                                    class="form-select border-primary"
                                    name="algoritma"
                                    id="algoritma-select"
                                    required>

                                    <option value="naive_bayes">
                                        Naive Bayes
                                    </option>

                                    <option value="knn">
                                        K-Nearest Neighbors (K-NN)
                                    </option>

                                    <option value="decision_tree">
                                        Decision Tree (C4.5)
                                    </option>

                                </select>

                            </div>

                        </div>

                        <div class="d-grid mt-4">

                            <button
                                type="submit"
                                class="btn btn-success btn-lg">

                                Prediksi Kelulusan

                            </button>

                        </div>

                    </form>

                </div>

                <div class="card-footer text-center text-muted">

                    Data Mining - Classification using Naive Bayes

                </div>

            </div>

        </div>

    </div>

</div>

@if(session('prediction'))

<script>

document.addEventListener('DOMContentLoaded', function() {

    Swal.fire({

        icon: '{{ session("prediction") == "Ya" ? "success" : "warning" }}',

        title: 'Hasil Prediksi',

        html: `
            <div style="text-align:left;font-size:15px;">

                <p>
                    <strong>Status Kelulusan :</strong>
                </p>

                <h4 style="color:
                {{ session('prediction') == 'Ya'
                    ? '#198754'
                    : '#dc3545' }}">
                    {{ session('prediction') == 'Ya'
                        ? '✅ Lulus Tepat Waktu'
                        : '❌ Tidak Lulus Tepat Waktu' }}
                </h4>

                <hr>

                <p>
                    Metode Digunakan: <strong>
                        {{ session('algoritma_digunakan') == 'knn' ? 'K-Nearest Neighbors (K=5)' : (session('algoritma_digunakan') == 'decision_tree' ? 'Decision Tree (C4.5)' : 'Naive Bayes') }}
                    </strong>
                </p>

                @if(session('algoritma_digunakan') == 'naive_bayes')
                <p>
                    Probabilitas Ya :
                    <strong>
                        {{ round(session('prob_ya',0) * 100,2) }}%
                    </strong>
                </p>

                <p>
                    Probabilitas Tidak :
                    <strong>
                        {{ round(session('prob_tidak',0) * 100,2) }}%
                    </strong>
                </p>
                @elseif(session('algoritma_digunakan') == 'knn')
                <p>
                    Suara 'Ya' dari 5 Tetangga: <strong>{{ session('knn_ya') }}</strong>
                </p>
                <p>
                    Suara 'Tidak' dari 5 Tetangga: <strong>{{ session('knn_tidak') }}</strong>
                </p>
                @elseif(session('algoritma_digunakan') == 'decision_tree')
                <p>
                    Berdasarkan <strong>{{ session('dt_samples') }}</strong> sampel latih dengan kondisi serupa.
                </p>
                <p>
                    Tingkat Kepercayaan Leaf: <strong>{{ round(session('dt_confidence', 0) * 100, 2) }}%</strong>
                </p>
                @endif

            </div>
        `,

        width: 650,
        confirmButtonText: 'Tutup'

    });

});

</script>

@endif

<script>
    // Update kotak info algoritma secara dinamis
    document.getElementById('algoritma-select').addEventListener('change', function() {
        var selected = this.value;
        var titleElem = document.getElementById('display-algo-title');
        var descElem = document.getElementById('display-algo-desc');
        
        if (selected === 'naive_bayes') {
            titleElem.textContent = 'Naive Bayes';
            descElem.textContent = 'Classification';
        } else if (selected === 'knn') {
            titleElem.textContent = 'K-NN (K=5)';
            descElem.textContent = 'Distance-based';
        } else if (selected === 'decision_tree') {
            titleElem.textContent = 'Decision Tree';
            descElem.textContent = 'Rule-based (C4.5)';
        }
    });
</script>

</body>

</html>