document.addEventListener('click', function (event) {
    var target = event.target.closest('[data-print]');

    if (target) {
        window.print();
    }
});

document.addEventListener('submit', function (event) {
    var form = event.target.closest('form[data-confirm]');

    if (form && !window.confirm(form.getAttribute('data-confirm'))) {
        event.preventDefault();
    }
});

(function registerServiceWorker() {
    if (!('serviceWorker' in navigator)) {
        return;
    }

    var meta = document.querySelector('meta[name="sw-path"]');
    var serviceWorkerPath = meta ? meta.getAttribute('content') : 'sw.js';

    window.addEventListener('load', function () {
        navigator.serviceWorker.register(serviceWorkerPath).catch(function () {
            // PWA bersifat tambahan; kegagalan registrasi tidak memblokir aplikasi.
        });
    });
}());

(function initializeAnthropometricAnalysis() {
    var form = document.querySelector('[data-anthro-analysis-url]');
    var panel = document.querySelector('[data-anthro-analysis]');
    if (!form || !panel) {
        return;
    }

    var message = panel.querySelector('[data-analysis-message]');
    var results = panel.querySelector('[data-analysis-results]');
    var thresholdsBody = panel.querySelector('[data-analysis-thresholds]');
    var requestNumber = 0;
    var debounceTimer;
    var fields = ['id_balita', 'tgl_periksa', 'berat_badan', 'tinggi_badan']
        .map(function (name) { return form.elements.namedItem(name); });

    function formatted(value) {
        return new Intl.NumberFormat('id-ID', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }).format(value);
    }

    function setMessage(text) {
        results.hidden = true;
        message.textContent = text;
    }

    function setText(selector, text) {
        panel.querySelector(selector).textContent = text;
    }

    function renderAnalysis(data) {
        var bbTb = data.bb_tb;
        var supporting = data.supporting;
        var zScoreLabels = {
            '-3': '-3 SD',
            '-2': '-2 SD',
            '0': 'Median (0 SD)',
            '1': '+1 SD',
            '2': '+2 SD',
            '3': '+3 SD'
        };

        setText('[data-analysis-primary-status]', bbTb.status);
        setText('[data-analysis-primary-zscore]', bbTb.z_score === null ? '-' : formatted(bbTb.z_score));
        setText('[data-analysis-bbu-zscore]', formatted(supporting.bb_u.z_score));
        setText('[data-analysis-bbu-detail]', supporting.bb_u.status + ' · Median WHO ' + formatted(supporting.bb_u.median_kg) + ' kg');
        setText('[data-analysis-tbu-zscore]', formatted(supporting.tb_u.z_score));
        setText('[data-analysis-tbu-detail]', supporting.tb_u.status + ' · Median WHO ' + formatted(supporting.tb_u.median_cm) + ' cm');
        setText(
            '[data-analysis-meta]',
            'Usia ' + data.age_months + ' bulan · ' + data.measurement_method + ' · Jenis kelamin ' + data.sex_label
        );
        setText(
            '[data-analysis-reference-meta]',
            data.sex_label + ' · ' + data.measurement_method + ' ' + formatted(data.height_cm) + ' cm' +
            (bbTb.median_kg === null ? '' : ' · Median WHO ' + formatted(bbTb.median_kg) + ' kg')
        );

        thresholdsBody.replaceChildren();
        if (bbTb.thresholds.length === 0) {
            var emptyRow = document.createElement('tr');
            var emptyCell = document.createElement('td');
            emptyCell.colSpan = 2;
            emptyCell.textContent = 'Tinggi/panjang ini berada di luar cakupan tabel BB/TB WHO.';
            emptyRow.appendChild(emptyCell);
            thresholdsBody.appendChild(emptyRow);
        } else {
            bbTb.thresholds.forEach(function (threshold) {
                var row = document.createElement('tr');
                var zScoreCell = document.createElement('td');
                var weightCell = document.createElement('td');
                zScoreCell.textContent = zScoreLabels[String(threshold.z_score)] || formatted(threshold.z_score) + ' SD';
                weightCell.textContent = formatted(threshold.weight_kg) + ' kg';
                row.appendChild(zScoreCell);
                row.appendChild(weightCell);
                thresholdsBody.appendChild(row);
            });
        }

        if (data.out_of_reference_range) {
            message.textContent = 'Z-score BB/TB tidak tersedia pada tinggi ini. Indeks BB/U dan TB/U tetap ditampilkan sebagai informasi pendukung.';
        } else if (data.needs_review) {
            message.textContent = 'Perhitungan diperbarui. Hasil skrining perlu ditinjau bersama tenaga kesehatan.';
        } else {
            message.textContent = 'Perhitungan diperbarui otomatis saat data berubah.';
        }
        results.hidden = false;
    }

    function updateAnalysis() {
        window.clearTimeout(debounceTimer);
        requestNumber += 1;
        var currentRequest = requestNumber;
        var values = fields.map(function (field) { return field.value.trim(); });

        if (values.some(function (value) { return value === ''; })) {
            setMessage('Isi balita, tanggal pemeriksaan, berat, dan tinggi untuk melihat hasil analisis.');
            return;
        }

        if (fields.some(function (field) { return !field.checkValidity(); })) {
            setMessage('Periksa kembali nilai berat dan tinggi agar analisis dapat dihitung.');
            return;
        }

        message.textContent = 'Menghitung Z-score dan nilai rujukan WHO…';
        results.hidden = true;
        debounceTimer = window.setTimeout(function () {
            window.fetch(form.dataset.anthroAnalysisUrl, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
                headers: { Accept: 'application/json' }
            })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { response: response, data: data };
                    });
                })
                .then(function (result) {
                    if (currentRequest !== requestNumber) {
                        return;
                    }
                    if (!result.response.ok) {
                        setMessage(result.data.message || 'Analisis tidak dapat dimuat.');
                        return;
                    }
                    renderAnalysis(result.data);
                })
                .catch(function (error) {
                    if (currentRequest !== requestNumber) {
                        return;
                    }
                    console.error('Gagal memuat analisis antropometri:', error);
                    setMessage('Analisis tidak dapat dimuat. Periksa koneksi lalu ubah salah satu nilai untuk mencoba lagi.');
                });
        }, 250);
    }

    fields.forEach(function (field) {
        field.addEventListener('input', updateAnalysis);
        field.addEventListener('change', updateAnalysis);
    });

    updateAnalysis();
}());