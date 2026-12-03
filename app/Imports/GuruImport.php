<?php

namespace App\Imports;

use App\Models\Guru;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class GuruImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $rows): void
    {
        foreach ($rows as $row) {
            // Lewati baris jika nama_lengkap kosong
            if (empty($row['nama_lengkap'])) continue;

            $nip   = !empty($row['nip']) ? trim((string) $row['nip']) : null;
            $email = !empty($row['email']) ? trim((string) $row['email']) : null;

            // Cari apakah guru sudah ada berdasarkan NIP atau Email
            $guru = null;
            if ($nip) {
                $guru = Guru::where('nip', $nip)->first();
            }
            if (!$guru && $email) {
                $guru = Guru::where('email', $email)->first();
            }

            // Normalisasi Jenis Kelamin (L / P)
            $jk = strtoupper(trim((string) ($row['jenis_kelamin'] ?? 'L')));
            if (!in_array($jk, ['L', 'P'])) $jk = 'L';

            // Normalisasi Status Guru (Honor / Kontrak / Tetap)
            $statusRaw = ucfirst(strtolower(trim((string) ($row['status_guru'] ?? 'Honor'))));
            $status    = in_array($statusRaw, ['Honor', 'Kontrak', 'Tetap']) ? $statusRaw : 'Honor';

            // Parsing Tanggal Lahir (Support format Date Excel maupun teks YYYY-MM-DD)
            $tanggalLahir = '1990-01-01';
            if (!empty($row['tanggal_lahir'])) {
                try {
                    if (is_numeric($row['tanggal_lahir'])) {
                        $tanggalLahir = Date::excelToDateTimeObject($row['tanggal_lahir'])->format('Y-m-d');
                    } else {
                        $tanggalLahir = Carbon::parse($row['tanggal_lahir'])->format('Y-m-d');
                    }
                } catch (\Exception $e) {
                    $tanggalLahir = '1990-01-01';
                }
            }

            $data = [
                'nama_lengkap'  => trim(strip_tags((string) $row['nama_lengkap'])),
                'jenis_kelamin' => $jk,
                'tanggal_lahir' => $tanggalLahir,
                'alamat'        => !empty($row['alamat']) ? trim(strip_tags((string) $row['alamat'])) : null,
                'no_telp'       => !empty($row['no_telp']) ? trim((string) $row['no_telp']) : null,
                'status_guru'   => $status,
            ];

            if ($guru) {
                // UPDATE (Tumpuk) jika sudah ada
                $guru->update($data);
            } else {
                // CREATE baru jika belum ada
                $data['nip']   = $nip;
                $data['email'] = $email;
                Guru::create($data);
            }
        }
    }
}