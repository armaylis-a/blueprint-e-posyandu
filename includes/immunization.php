<?php

declare(strict_types=1);

function active_immunization_types(): array
{
    return db()->query(
        'SELECT id_jenis_imunisasi, kode_imunisasi, nama_imunisasi,
                keterangan AS usia_pemberian
         FROM jenis_imunisasi
         WHERE is_active = 1
         ORDER BY nama_imunisasi ASC'
    )->fetchAll();
}

function active_immunization_schedules(): array
{
    return db()->query(
        'SELECT s.id_jadwal_imunisasi, s.nomor_dosis, s.umur_target_bulan,
                s.keterangan, s.sumber_rujukan, j.kode_imunisasi, j.nama_imunisasi
         FROM jadwal_imunisasi s
         INNER JOIN jenis_imunisasi j ON j.id_jenis_imunisasi = s.id_jenis_imunisasi
         WHERE s.is_active = 1 AND j.is_active = 1
         ORDER BY s.umur_target_bulan ASC, j.nama_imunisasi ASC, s.nomor_dosis ASC'
    )->fetchAll();
}
