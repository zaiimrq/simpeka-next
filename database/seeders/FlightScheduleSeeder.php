<?php

namespace Database\Seeders;

use App\Models\DataTemplate;
use App\Models\DataTemplateRow;
use Illuminate\Database\Seeder;

class FlightScheduleSeeder extends Seeder
{
    public function run(): void
    {
        $columns = [
            ['key' => 'no', 'label' => 'No', 'type' => 'integer'],
            ['key' => 'maskapai', 'label' => 'Maskapai', 'type' => 'string'],
            ['key' => 'rute', 'label' => 'Rute', 'type' => 'string'],
            [
                'key' => 'kode_bandara',
                'label' => 'Kode Bandara',
                'type' => 'string',
            ],
            [
                'key' => 'nomor_penerbangan',
                'label' => 'Nomor Penerbangan',
                'type' => 'string',
            ],
            [
                'key' => 'jenis_pesawat',
                'label' => 'Jenis Pesawat',
                'type' => 'string',
            ],
            [
                'key' => 'jam_berangkat_wit',
                'label' => 'Jam Berangkat (WIT)',
                'type' => 'time',
            ],
            [
                'key' => 'jam_tiba_wit',
                'label' => 'Jam Tiba (WIT)',
                'type' => 'time',
            ],
            ['key' => 'durasi', 'label' => 'Durasi', 'type' => 'string'],
            [
                'key' => 'hari_operasi',
                'label' => 'Hari Operasi',
                'type' => 'string',
            ],
            ['key' => 'frekuensi', 'label' => 'Frekuensi', 'type' => 'string'],
            [
                'key' => 'jenis_rute',
                'label' => 'Jenis Rute',
                'type' => 'string',
            ],
            [
                'key' => 'pulau_wilayah_catatan',
                'label' => 'Pulau / Wilayah / Catatan',
                'type' => 'string',
            ],
        ];

        $template = DataTemplate::updateOrCreate(
            ['slug' => 'jadwal-penerbangan-wamena-bagian-1'],
            [
                'name' => 'Jadwal Penerbangan Langsung dari Wamena',
                'category' => 'pesawat',
                'section_title' => 'BAGIAN 1 - LANGSUNG DARI WAMENA - Per Maskapai Sudah Terpisah',
                'description' => 'Jadwal penerbangan langsung dari Wamena (WMX) ke Jayapura (DJJ) dan Timika (TIM).',
                'columns' => $columns,
                'primary_display_key' => 'nomor_penerbangan',
                'is_active' => true,
            ],
        );

        $rows = [
            [
                'no' => 1,
                'maskapai' => 'Wings Air',
                'rute' => 'Wamena - Jayapura',
                'kode_bandara' => 'WMX - DJJ',
                'nomor_penerbangan' => 'IW-1634',
                'jenis_pesawat' => 'ATR 72-600',
                'jam_berangkat_wit' => '07:30',
                'jam_tiba_wit' => '08:30',
                'durasi' => '1j 0m',
                'hari_operasi' => 'Setiap Hari',
                'frekuensi' => '1x',
                'jenis_rute' => 'Langsung',
                'pulau_wilayah_catatan' => 'Papua',
            ],
            [
                'no' => 2,
                'maskapai' => 'Wings Air',
                'rute' => 'Wamena - Jayapura',
                'kode_bandara' => 'WMX - DJJ',
                'nomor_penerbangan' => 'IW-1632',
                'jenis_pesawat' => 'ATR 72-600',
                'jam_berangkat_wit' => '10:20',
                'jam_tiba_wit' => '11:20',
                'durasi' => '1j 0m',
                'hari_operasi' => 'Setiap Hari',
                'frekuensi' => '1x',
                'jenis_rute' => 'Langsung',
                'pulau_wilayah_catatan' => 'Papua',
            ],
            [
                'no' => 3,
                'maskapai' => 'Wings Air',
                'rute' => 'Wamena - Jayapura',
                'kode_bandara' => 'WMX - DJJ',
                'nomor_penerbangan' => 'IW-1636',
                'jenis_pesawat' => 'ATR 72-600',
                'jam_berangkat_wit' => '13:25',
                'jam_tiba_wit' => '14:25',
                'durasi' => '1j 0m',
                'hari_operasi' => 'Setiap Hari',
                'frekuensi' => '1x',
                'jenis_rute' => 'Langsung',
                'pulau_wilayah_catatan' => 'Papua',
            ],
            [
                'no' => 4,
                'maskapai' => 'Trigana Air',
                'rute' => 'Wamena - Jayapura',
                'kode_bandara' => 'WMX - DJJ',
                'nomor_penerbangan' => 'IL-270',
                'jenis_pesawat' => 'ATR 42-500',
                'jam_berangkat_wit' => '07:30',
                'jam_tiba_wit' => '08:05',
                'durasi' => '35m',
                'hari_operasi' => 'Setiap Hari',
                'frekuensi' => '1x',
                'jenis_rute' => 'Langsung',
                'pulau_wilayah_catatan' => 'Papua',
            ],
            [
                'no' => 5,
                'maskapai' => 'Trigana Air',
                'rute' => 'Wamena - Jayapura',
                'kode_bandara' => 'WMX - DJJ',
                'nomor_penerbangan' => 'IL-276',
                'jenis_pesawat' => 'ATR 72-600',
                'jam_berangkat_wit' => '16:10',
                'jam_tiba_wit' => '16:50',
                'durasi' => '40m',
                'hari_operasi' => 'Setiap Hari',
                'frekuensi' => '1x',
                'jenis_rute' => 'Langsung',
                'pulau_wilayah_catatan' => 'Papua',
            ],
            [
                'no' => 6,
                'maskapai' => 'Trigana Air',
                'rute' => 'Wamena - Jayapura',
                'kode_bandara' => 'WMX - DJJ',
                'nomor_penerbangan' => 'IL-7342',
                'jenis_pesawat' => 'ATR 72-600',
                'jam_berangkat_wit' => '08:40',
                'jam_tiba_wit' => '09:10',
                'durasi' => '30m',
                'hari_operasi' => 'Setiap Hari',
                'frekuensi' => '1x',
                'jenis_rute' => 'Langsung',
                'pulau_wilayah_catatan' => 'Papua',
            ],
            [
                'no' => 7,
                'maskapai' => 'Trigana Air',
                'rute' => 'Wamena - Jayapura',
                'kode_bandara' => 'WMX - DJJ',
                'nomor_penerbangan' => 'IL-7364',
                'jenis_pesawat' => 'ATR 72-600',
                'jam_berangkat_wit' => '10:50',
                'jam_tiba_wit' => '11:25',
                'durasi' => '35m',
                'hari_operasi' => 'Setiap Hari',
                'frekuensi' => '1x',
                'jenis_rute' => 'Langsung',
                'pulau_wilayah_catatan' => 'Papua',
            ],
            [
                'no' => 8,
                'maskapai' => 'Trigana Air',
                'rute' => 'Wamena - Jayapura',
                'kode_bandara' => 'WMX - DJJ',
                'nomor_penerbangan' => 'IL-7352',
                'jenis_pesawat' => 'ATR 42-500',
                'jam_berangkat_wit' => '13:40',
                'jam_tiba_wit' => '14:25',
                'durasi' => '45m',
                'hari_operasi' => 'Setiap Hari',
                'frekuensi' => '1x',
                'jenis_rute' => 'Langsung',
                'pulau_wilayah_catatan' => 'Papua',
            ],
            [
                'no' => 9,
                'maskapai' => 'Wings Air',
                'rute' => 'Wamena - Timika',
                'kode_bandara' => 'WMX - TIM',
                'nomor_penerbangan' => 'IW-2605',
                'jenis_pesawat' => 'ATR 72-600',
                'jam_berangkat_wit' => '11:00',
                'jam_tiba_wit' => '12:00',
                'durasi' => '1j 0m',
                'hari_operasi' => 'Tidak tiap hari',
                'frekuensi' => 'Cek',
                'jenis_rute' => 'Langsung',
                'pulau_wilayah_catatan' => 'Papua',
            ],
            [
                'no' => 10,
                'maskapai' => 'Trigana Air',
                'rute' => 'Wamena - Timika',
                'kode_bandara' => 'WMX - TIM',
                'nomor_penerbangan' => 'IL-7384',
                'jenis_pesawat' => 'ATR 42-500',
                'jam_berangkat_wit' => '10:30',
                'jam_tiba_wit' => '11:30',
                'durasi' => '1j 0m',
                'hari_operasi' => 'Tidak tiap hari',
                'frekuensi' => 'Cek',
                'jenis_rute' => 'Langsung',
                'pulau_wilayah_catatan' => 'Papua',
            ],
        ];

        foreach ($rows as $row) {
            DataTemplateRow::updateOrCreate(
                [
                    'data_template_id' => $template->id,
                    'lookup_key' => $row['nomor_penerbangan'],
                ],
                [
                    'row_label' => sprintf(
                        '%s | %s | %s (%s)',
                        $row['nomor_penerbangan'],
                        $row['maskapai'],
                        $row['rute'],
                        $row['jam_berangkat_wit'],
                    ),
                    'data' => $row,
                    'sort_order' => $row['no'],
                    'is_active' => true,
                ],
            );
        }
    }
}
