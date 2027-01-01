<?php

/*
 *
 * File ini bagian dari:
 *
 * OpenSID
 *
 * Sistem informasi desa sumber terbuka untuk memajukan desa
 *
 * Aplikasi dan source code ini dirilis berdasarkan lisensi GPL V3
 *
 * Hak Cipta 2009 - 2015 Combine Resource Institution (http://lumbungkomunitas.net/)
 * Hak Cipta 2016 - 2024 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 *
 * Dengan ini diberikan izin, secara gratis, kepada siapa pun yang mendapatkan salinan
 * dari perangkat lunak ini dan file dokumentasi terkait ("Aplikasi Ini"), untuk diperlakukan
 * tanpa batasan, termasuk hak untuk menggunakan, menyalin, mengubah dan/atau mendistribusikan,
 * asal tunduk pada syarat berikut:
 *
 * Pemberitahuan hak cipta di atas dan pemberitahuan izin ini harus disertakan dalam
 * setiap salinan atau bagian penting Aplikasi Ini. Barang siapa yang menghapus atau menghilangkan
 * pemberitahuan ini melanggar ketentuan lisensi Aplikasi Ini.
 *
 * PERANGKAT LUNAK INI DISEDIAKAN "SEBAGAIMANA ADANYA", TANPA JAMINAN APA PUN, BAIK TERSURAT MAUPUN
 * TERSIRAT. PENULIS ATAU PEMEGANG HAK CIPTA SAMA SEKALI TIDAK BERTANGGUNG JAWAB ATAS KLAIM, KERUSAKAN ATAU
 * KEWAJIBAN APAPUN ATAS PENGGUNAAN ATAU LAINNYA TERKAIT APLIKASI INI.
 *
 * @package   OpenSID
 * @author    Tim Pengembang OpenDesa
 * @copyright Hak Cipta 2009 - 2015 Combine Resource Institution (http://lumbungkomunitas.net/)
 * @copyright Hak Cipta 2016 - 2024 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 * @license   http://www.gnu.org/licenses/gpl.html GPL V3
 * @link      https://github.com/OpenSID/OpenSID
 *
 */

defined('BASEPATH') || exit('No direct script access allowed');

class Laporan_bulanan_model extends MY_Model
{
    protected $awal;
    protected $lahir;
    protected $datang;
    protected $pindah;
    protected $mati;
    protected $hilang;

    public function list_data()
    {
        $params      = [$this->config_id, $this->config_id];
        $dusunFilter = '';
        $dusun       = $this->session->dusun;
        if (! empty($dusun)) {
            $dusunFilter = ' AND c.dusun = ?';
            $params[]    = $dusun;
        }

        $sql = "SELECT
                c.id AS id_cluster,
                c.rt,
                c.rw,
                c.dusun AS dusunnya,
                COALESCE(p.L, 0) AS L,
                COALESCE(p.P, 0) AS P,
                COALESCE(p.bayi, 0) AS bayi,
                COALESCE(p.balita, 0) AS balita,
                COALESCE(p.sd, 0) AS sd,
                COALESCE(p.smp, 0) AS smp,
                COALESCE(p.sma, 0) AS sma,
                COALESCE(p.lansia, 0) AS lansia,
                COALESCE(p.cacat, 0) AS cacat,
                COALESCE(p.cacat_fisik, 0) AS cacat_fisik,
                COALESCE(p.cacat_netra, 0) AS cacat_netra,
                COALESCE(p.cacat_rungu, 0) AS cacat_rungu,
                COALESCE(p.cacat_mental, 0) AS cacat_mental,
                COALESCE(p.cacat_fisik_mental, 0) AS cacat_fisik_mental,
                COALESCE(p.cacat_lainnya, 0) AS cacat_lainnya,
                COALESCE(p.tidak_cacat, 0) AS tidak_cacat,
                COALESCE(p.sakit_L, 0) AS sakit_L,
                COALESCE(p.sakit_P, 0) AS sakit_P,
                COALESCE(p.hamil, 0) AS hamil
            FROM tweb_wil_clusterdesa c
            LEFT JOIN (
                SELECT
                    id_cluster,
                    SUM(CASE WHEN sex = '1' THEN 1 ELSE 0 END) AS L,
                    SUM(CASE WHEN sex = '2' THEN 1 ELSE 0 END) AS P,
                    SUM(CASE WHEN TIMESTAMPDIFF(YEAR, tanggallahir, CURDATE()) = 0 THEN 1 ELSE 0 END) AS bayi,
                    SUM(CASE WHEN TIMESTAMPDIFF(YEAR, tanggallahir, CURDATE()) BETWEEN 1 AND 5 THEN 1 ELSE 0 END) AS balita,
                    SUM(CASE WHEN TIMESTAMPDIFF(YEAR, tanggallahir, CURDATE()) BETWEEN 6 AND 12 THEN 1 ELSE 0 END) AS sd,
                    SUM(CASE WHEN TIMESTAMPDIFF(YEAR, tanggallahir, CURDATE()) BETWEEN 13 AND 15 THEN 1 ELSE 0 END) AS smp,
                    SUM(CASE WHEN TIMESTAMPDIFF(YEAR, tanggallahir, CURDATE()) BETWEEN 16 AND 18 THEN 1 ELSE 0 END) AS sma,
                    SUM(CASE WHEN TIMESTAMPDIFF(YEAR, tanggallahir, CURDATE()) >= 60 THEN 1 ELSE 0 END) AS lansia,
                    SUM(CASE WHEN cacat_id IN (1, 2, 3, 4, 5, 6) THEN 1 ELSE 0 END) AS cacat,
                    SUM(CASE WHEN cacat_id = '1' THEN 1 ELSE 0 END) AS cacat_fisik,
                    SUM(CASE WHEN cacat_id = '2' THEN 1 ELSE 0 END) AS cacat_netra,
                    SUM(CASE WHEN cacat_id = '3' THEN 1 ELSE 0 END) AS cacat_rungu,
                    SUM(CASE WHEN cacat_id = '4' THEN 1 ELSE 0 END) AS cacat_mental,
                    SUM(CASE WHEN cacat_id = '5' THEN 1 ELSE 0 END) AS cacat_fisik_mental,
                    SUM(CASE WHEN cacat_id = '6' THEN 1 ELSE 0 END) AS cacat_lainnya,
                    SUM(CASE WHEN cacat_id IS NULL OR cacat_id = '7' THEN 1 ELSE 0 END) AS tidak_cacat,
                    SUM(CASE WHEN sakit_menahun_id IS NOT NULL AND sakit_menahun_id <> '0' AND sakit_menahun_id <> '14' AND sex = '1' THEN 1 ELSE 0 END) AS sakit_L,
                    SUM(CASE WHEN sakit_menahun_id IS NOT NULL AND sakit_menahun_id <> '0' AND sakit_menahun_id <> '14' AND sex = '2' THEN 1 ELSE 0 END) AS sakit_P,
                    SUM(CASE WHEN hamil = '1' THEN 1 ELSE 0 END) AS hamil
                FROM penduduk_hidup
                WHERE config_id = ?
                GROUP BY id_cluster
            ) p ON p.id_cluster = c.id
            WHERE c.config_id = ?
                AND c.rw <> '0'
                AND c.rt <> '0'
                AND EXISTS (SELECT 1 FROM tweb_penduduk tp WHERE tp.config_id = c.config_id AND tp.id_cluster = c.id)
                {$dusunFilter}
            ORDER BY c.dusun, c.rw, c.rt";

        $data = $this->db->query($sql, $params)->result_array();

        foreach ($data as $i => &$row) {
            $row['no']    = $i + 1;
            $row['tabel'] = $row['rt'];
        }
        unset($row);

        return $data;
    }

    /**
     * Satu definisi KK aktif untuk Laporan Bulanan, Buku Rekapitulasi, dan
     * dashboard: keluarga (tweb_keluarga) yang kepala keluarganya
     * (nik_kepala, kk_level = 1) hidup/tinggal di desa pada batas bulan.
     *
     * Bulan yang sudah lewat dihitung dari log terakhir kepala keluarga
     * sebelum batas bulan menurut tgl_lapor (bulan laporan diterima, seperti
     * buku manual), hidup bila kode lahir/datang (1/5). Mutasi terlambat
     * yang baru dilaporkan bulan berjalan masuk bulan berjalan, sehingga
     * bulan yang sudah ditutup tidak berubah diam-diam.
     *
     * Keluarga yang baru dibentuk (mis. pecah KK) bulan berjalan tidak
     * dihitung mundur ke bulan lalu: pada batas masa lalu keluarga harus
     * sudah terdaftar sebelum batas itu (tgl_daftar/log keluarga awal).
     *
     * Bulan berjalan memakai status_dasar kepala keluarga, persis definisi
     * dashboard (Keluarga::status()), sehingga angka akhir bulan berjalan
     * sama dengan data sekarang di dashboard.
     *
     * @param string|null $batas_ym batas eksklusif 'YYYY-MM'; null = sekarang
     */
    private function kk_aktif_sql($batas_ym = null)
    {
        $configId = (int) identitas('id');

        $sql = "SELECT p.*, k.id AS kk_id, k.no_kk,
                    coalesce(nullif(a.dusun, ''), 'TIDAK DIKETAHUI') AS dusun_kk
                FROM tweb_keluarga k
                JOIN tweb_penduduk p ON p.id = k.nik_kepala AND p.kk_level = 1 AND p.id_kk = k.id
                LEFT JOIN tweb_wil_clusterdesa a ON coalesce(p.id_cluster, k.id_cluster) = a.id";

        if ($batas_ym === null) {
            $sql .= " WHERE k.config_id = {$configId} AND p.status_dasar = 1";
        } else {
            $sql .= " JOIN (
                        SELECT MAX(id) max_id, id_pend
                        FROM log_penduduk
                        WHERE config_id = {$configId}
                          AND DATE_FORMAT(tgl_lapor, '%Y-%m') < '{$batas_ym}'
                        GROUP BY id_pend
                      ) log_max ON log_max.id_pend = p.id
                      JOIN log_penduduk l ON l.id = log_max.max_id AND l.kode_peristiwa IN (1, 5)
                      WHERE k.config_id = {$configId}
                        AND (k.tgl_daftar IS NULL OR k.tgl_daftar < '{$batas_ym}-01'
                             OR EXISTS (
                                SELECT 1 FROM log_keluarga lk
                                LEFT JOIN log_penduduk lp ON lp.id = lk.id_log_penduduk
                                WHERE lk.id_kk = k.id AND lk.id_peristiwa IN (1, 5, 12)
                                  AND DATE_FORMAT(coalesce(lp.tgl_lapor, lk.tgl_peristiwa), '%Y-%m') < '{$batas_ym}'
                             ))";
        }

        return $sql;
    }

    private function kk_aktif($batas_ym = null)
    {
        $row = $this->db
            ->select('COUNT(*) AS KK')
            ->select('SUM(CASE WHEN sex = 1 THEN 1 ELSE 0 END) AS KK_L')
            ->select('SUM(CASE WHEN sex = 2 THEN 1 ELSE 0 END) AS KK_P')
            ->from('(' . $this->kk_aktif_sql($batas_ym) . ') AS kk_aktif')
            ->get()
            ->row_array();

        return [
            'KK'   => (int) ($row['KK'] ?? 0),
            'KK_L' => (int) ($row['KK_L'] ?? 0),
            'KK_P' => (int) ($row['KK_P'] ?? 0),
        ];
    }

    // Untuk dashboard historis: definisi KK aktif yang sama persis.
    public function kk_aktif_pada($batas_ym = null)
    {
        return $this->kk_aktif($batas_ym)['KK'];
    }

    private function kk_aktif_per_dusun($batas_ym = null)
    {
        $rows = $this->db
            ->select('dusun_kk AS DUSUN, COUNT(*) AS JML')
            ->from('(' . $this->kk_aktif_sql($batas_ym) . ') AS kk_aktif')
            ->group_by('dusun_kk')
            ->get()
            ->result_array();

        $per_dusun = [];
        foreach ($rows as $row) {
            $per_dusun[$row['DUSUN']] = (int) $row['JML'];
        }

        return $per_dusun;
    }

    private function kk_aktif_list($batas_ym, $tipe)
    {
        $this->db->select('*')->from('(' . $this->kk_aktif_sql($batas_ym) . ') AS kk_aktif');
        $this->rincian_dasar($tipe);

        return $this->db->get()->result_array();
    }

    // Batas akhir bulan laporan: null (sekarang) untuk bulan berjalan,
    // awal bulan berikutnya untuk bulan yang sudah lewat.
    private function batas_akhir_kk($bln, $thn)
    {
        $dipilih = sprintf('%04d-%02d', (int) $thn, (int) $bln);
        if ($dipilih >= date('Y-m')) {
            return null;
        }
        $berikut = ((int) $bln === 12)
            ? sprintf('%04d-01', (int) $thn + 1)
            : sprintf('%04d-%02d', (int) $thn, (int) $bln + 1);

        return $berikut;
    }

    /**
     * KETERANGAN kode_peristiwa di log_penduduk
     * 1 = insert penduduk baru dengan status lahir
     * 2 = penduduk mati
     * 3 = penduduk pindah keluar
     * 4 = penduduk hilang
     * 5 = insert penduduk baru pindah masuk
     * 6 = penduduk tidak tetap pergi
     *
     * @param mixed|null $rincian
     * @param mixed|null $tipe
     */
    public function penduduk_awal($rincian = null, $tipe = null)
    {
        // Jika rincian dan tipe di definisikan, maka akan masuk kedetil laporan
        if ($rincian && $tipe) {
            return $this->rincian_awal($tipe);
        }
        $bln      = $this->session->bulanku;
        $thn      = $this->session->tahunku;
        $pad_bln  = str_pad($bln, 2, '0', STR_PAD_LEFT); // Untuk membandingkan dengan tgl mysql

        // Cari penduduk yang hidup sampai dengan akhir bulan sebelumnya, jadi harus cari berdasarkan log_penduduk
        // tidak bisa menggunakan status_dasar pada tabel tweb_penduduk
        $penduduk_mutasi_sql = $this->config_id('l')
            ->select('p.*, l.kode_peristiwa')
            ->from('tweb_penduduk p')
            // Ambil log yg terakhir saja
            ->join("(
                SELECT    MAX(id) max_id, id_pend
                FROM      log_penduduk
                where DATE_FORMAT(tgl_lapor, '%Y-%m') < '{$thn}-{$pad_bln}'
                GROUP BY  id_pend
            ) log_max", 'log_max.id_pend = p.id')
            ->join('log_penduduk l', 'log_max.max_id = l.id and l.kode_peristiwa not in (2, 3, 4)')
            ->get_compiled_select();

        $penduduk_mutasi = $this->db
            ->select('sum(case when sex = 1 and warganegara_id <> 2 and kode_peristiwa in (1,5) then 1 else 0 end) AS WNI_L_PLUS')
            ->select('sum(case when sex = 2 and warganegara_id <> 2 and kode_peristiwa in (1,5) then 1 else 0 end) AS WNI_P_PLUS')
            ->select('sum(case when sex = 1 and warganegara_id = 2 and kode_peristiwa in (1,5) then 1 else 0 end) AS WNA_L_PLUS')
            ->select('sum(case when sex = 2 and warganegara_id = 2 and kode_peristiwa in (1,5) then 1 else 0 end) AS WNA_P_PLUS')
            ->select('sum(case when sex = 1 and warganegara_id <> 2 and kode_peristiwa in (2, 3, 4) then 1 else 0 end) AS WNI_L_MINUS')
            ->select('sum(case when sex = 2 and warganegara_id <> 2 and kode_peristiwa in (2, 3, 4) then 1 else 0 end) AS WNI_P_MINUS')
            ->select('sum(case when sex = 1 and warganegara_id = 2 and kode_peristiwa in (2, 3, 4) then 1 else 0 end) AS WNA_L_MINUS')
            ->select('sum(case when sex = 2 and warganegara_id = 2 and kode_peristiwa in (2, 3, 4) then 1 else 0 end) AS WNA_P_MINUS')
            ->from("({$penduduk_mutasi_sql}) as m")
            ->get()
            ->row_array();

        // KK awal: definisi KK aktif yang sama dengan Rekapitulasi dan
        // dashboard, pada batas awal bulan laporan. Cara lama memakai
        // log_keluarga menurut tgl_peristiwa sehingga angkanya berbeda dari
        // Rekapitulasi (kepala keluarga hidup) dan dashboard (keluarga
        // berkepala hidup), dan laporan terlambat mengubah bulan lalu.
        $kk_awal = $this->kk_aktif("{$thn}-{$pad_bln}");

        $data     = [];
        $kategori = ['WNI_L', 'WNI_P', 'WNA_L', 'WNA_P'];

        foreach ($kategori as $k) {
            $data[$k] = $penduduk_mutasi[$k . '_PLUS'] - $penduduk_mutasi[$k . '_MINUS'];
        }
        $data = array_merge($data, $kk_awal);
        $data['tahun'] = $thn;
        $data['bulan'] = $bln;

        $this->awal = $data;

        return $this->awal;
    }

    private function rincian_awal($tipe)
    {
        $penduduk = ['wni_l', 'wni_p', 'wna_l', 'wna_p', 'jml', 'jml_l', 'jml_p'];
        $keluarga = ['kk', 'kk_l', 'kk_p'];
        $bln      = $this->session->bulanku;
        $thn      = $this->session->tahunku;
        $pad_bln  = str_pad($bln, 2, '0', STR_PAD_LEFT); // Untuk membandingkan dengan tgl mysql

        if (in_array($tipe, $keluarga)) {
            return $this->kk_aktif_list("{$thn}-{$pad_bln}", $tipe);
        }

        switch (true) {
            case in_array($tipe, $penduduk):
                // Perubahan penduduk sebelum bulan laporan
                $this->config_id('l')
                    ->select('p.*, l.kode_peristiwa')
                    ->from('tweb_penduduk p')
                    // Ambil log yg terakhir saja
                    ->join("(
                        SELECT    MAX(id) max_id, id_pend
                        FROM      log_penduduk
                        where DATE_FORMAT(tgl_lapor, '%Y-%m') < '{$thn}-{$pad_bln}'
                        GROUP BY  id_pend
                    ) log_max", 'log_max.id_pend = p.id')
                    ->join('log_penduduk l', 'log_max.max_id = l.id and l.kode_peristiwa not in (2, 3, 4)');
                break;

            case in_array($tipe, $keluarga):
                // Perubahan penduduk sebelum bulan laporan
                $this->config_id('l')
                    ->select('p.*, l.id_peristiwa')
                    ->from('log_keluarga l')
                    ->join('tweb_keluarga k', 'k.id = l.id_kk')
                    ->join('tweb_penduduk p', 'p.id = k.nik_kepala and p.status_dasar = 1')
                    ->where("DATE_FORMAT(l.tgl_peristiwa, '%Y-%m') < '{$thn}-{$pad_bln}'");
                break;
        }

        $penduduk_mutasi_sql = $this->db->get_compiled_select();

        // Mutasi plus
        $penduduk_awal_bulan_plus_sql = $penduduk_mutasi_sql;
        $this->db->select('*')->from('(' . $penduduk_awal_bulan_plus_sql . ') as p');
        $this->rincian_dasar($tipe);

        switch (true) {
            case in_array($tipe, $penduduk):
                $this->db->where('kode_peristiwa in (1,5)');
                break;

            case in_array($tipe, $keluarga):
                $this->db->where('id_peristiwa in (1, 5, 12)');
                break;
        }
        $penduduk_awal_bulan_plus_sql = $this->db->get_compiled_select();

        // Mutasi minus
        $penduduk_awal_bulan_minus_sql = $penduduk_mutasi_sql;
        $this->db->select('*')->from('(' . $penduduk_awal_bulan_minus_sql . ') as m');
        $this->rincian_dasar($tipe);

        switch (true) {
            case in_array($tipe, $penduduk):
                $this->db->where('kode_peristiwa in (2, 3, 4)');
                break;

            case in_array($tipe, $keluarga):
                $this->db->where('id_peristiwa in (2, 3, 4)');
                break;
        }
        $penduduk_awal_bulan_minus_sql = $this->db->get_compiled_select();
        $this->db->select('*')
            ->from('(' . $penduduk_awal_bulan_minus_sql . ') as minus')
            ->where('minus.id = plus.id');
        $penduduk_awal_bulan_minus_sql = $this->db->get_compiled_select();

        $this->db->select('*')
            ->from('(' . $penduduk_awal_bulan_plus_sql . ') as plus')
            ->where('NOT EXISTS (' . $penduduk_awal_bulan_minus_sql . ')');

        return $this->db->get()->result_array();
    }

    private function rincian_dasar($tipe): void
    {
        switch ($tipe) {
            case 'wni_l': $this->db->where('sex = 1 AND warganegara_id <> 2');
                break;

            case 'wni_p': $this->db->where('sex = 2 AND warganegara_id <> 2');
                break;

            case 'wna_l': $this->db->where('sex = 1 AND warganegara_id = 2');
                break;

            case 'wna_p': $this->db->where('sex = 2 AND warganegara_id = 2');
                break;

            case 'jml':

            case 'kk': break;

            case 'jml_l':

            case 'kk_l': $this->db->where('sex = 1');
                break;

            case 'jml_p':

            case 'kk_p': $this->db->where('sex = 2');
                break;
        }
    }

    private function rincian_akhir($tipe)
    {
        $penduduk = ['wni_l', 'wni_p', 'wna_l', 'wna_p', 'jml', 'jml_l', 'jml_p'];
        $keluarga = ['kk', 'kk_l', 'kk_p'];
        $bln      = $this->session->bulanku;
        $thn      = $this->session->tahunku;
        $pad_bln  = str_pad($bln, 2, '0', STR_PAD_LEFT); // Untuk membandingkan dengan tgl mysql

        if (in_array($tipe, $keluarga)) {
            return $this->kk_aktif_list($this->batas_akhir_kk($bln, $thn), $tipe);
        }

        switch (true) {
            case in_array($tipe, $penduduk):
                // Perubahan penduduk sebelum bulan laporan
                $this->config_id('l')
                    ->select('p.*, l.kode_peristiwa')
                    ->from('log_penduduk l')
                    ->join('tweb_penduduk p', 'l.id_pend = p.id')
                    ->where("DATE_FORMAT(l.tgl_lapor, '%Y-%m') <= '{$thn}-{$pad_bln}'");
                break;

            case in_array($tipe, $keluarga):
                // Perubahan penduduk sebelum bulan laporan
                $this->config_id('l')
                    ->select('p.*, l.id_peristiwa')
                    ->from('log_keluarga l')
                    ->join('tweb_keluarga k', 'k.id = l.id_kk')
                    ->join('tweb_penduduk p', 'p.id = k.nik_kepala')
                    ->where("DATE_FORMAT(l.tgl_peristiwa, '%Y-%m') <= '{$thn}-{$pad_bln}'");
                break;
        }

        $penduduk_mutasi_sql = $this->db->get_compiled_select();

        // Mutasi plus
        $this->db->select('*')->from('(' . $penduduk_mutasi_sql . ') as p');
        $this->rincian_dasar($tipe);

        switch (true) {
            case in_array($tipe, $penduduk):
                $this->db->where('kode_peristiwa in (1,5)');
                break;

            case in_array($tipe, $keluarga):
                $this->db->where('id_peristiwa in (1, 5, 12)');
                break;
        }
        $mutasi_plus = $this->db->get_compiled_select();

        // Mutasi minus
        $this->db->select('*')->from('(' . $penduduk_mutasi_sql . ') as m');
        $this->rincian_dasar($tipe);

        switch (true) {
            case in_array($tipe, $penduduk):
                $this->db->where('kode_peristiwa in (2, 3, 4)');
                break;

            case in_array($tipe, $keluarga):
                $this->db->where('id_peristiwa in (2, 3, 4)');
                break;
        }
        $mutasi_minus = $this->db->get_compiled_select();
        $this->db->select('*')
            ->from('(' . $mutasi_minus . ') as minus')
            ->where('minus.id = plus.id');
        $mutasi_minus = $this->db->get_compiled_select();

        $this->db->select('*')
            ->from('(' . $mutasi_plus . ') as plus')
            ->where('NOT EXISTS (' . $mutasi_minus . ')');

        return $this->db->get()->result_array();
    }

    /**
     * Panggil setelah menghitung penduduk awal dan semua mutasi
     *
     * @param mixed|null $rincian
     * @param mixed|null $tipe
     */
    public function penduduk_akhir($rincian = null, $tipe = null)
    {
        // Jika rincian dan tipe di definisikan, maka akan masuk kedetil laporan
        if ($rincian && $tipe) {
            return $this->rincian_akhir($tipe);
        }

        $data     = [];
        $kategori = ['WNI_L', 'WNI_P', 'WNA_L', 'WNA_P'];

        foreach ($kategori as $k) {
            $data[$k] = $this->awal[$k] + $this->lahir[$k] + $this->datang[$k] - $this->mati[$k] - $this->pindah[$k] - $this->hilang[$k];
        }

        // KK akhir bukan hasil penjumlahan baris mutasi log_keluarga (pecah
        // KK, ganti kepala, dan hapus KK tidak masuk baris lahir/datang/
        // mati/pindah/hilang), melainkan KK aktif pada batas akhir bulan
        // dengan definisi yang sama seperti KK awal, Rekapitulasi, dan
        // dashboard. Bulan berjalan sama persis dengan dashboard sekarang.
        $data = array_merge($data, $this->kk_aktif($this->batas_akhir_kk($this->session->bulanku, $this->session->tahunku)));

        // Baris mutasi KK (lahir/datang/mati/pindah/hilang) berasal dari
        // log_keluarga, sedangkan KK awal/akhir dari KK aktif. Selisihnya
        // (pecah KK, ganti kepala, hapus KK, koreksi kepala) ditampilkan
        // sebagai penyesuaian agar aritmetika tabel selalu klop:
        // awal + lahir + datang - mati - pindah - hilang + penyesuaian = akhir.
        foreach (['KK', 'KK_L', 'KK_P'] as $kk) {
            $hitung = ($this->awal[$kk] ?? 0) + ($this->lahir[$kk] ?? 0) + ($this->datang[$kk] ?? 0)
                - ($this->mati[$kk] ?? 0) - ($this->pindah[$kk] ?? 0) - ($this->hilang[$kk] ?? 0);
            $data[$kk . '_PENYESUAIAN'] = $data[$kk] - $hitung;
        }
        $data['tahun'] = $this->session->bulanku;
        $data['bulan'] = $this->session->tahunku;

        return $data;
    }

    // Perubahan penduduk pada bulan laporan
    private function mutasi_pada_bln_thn(int $kode_peristiwa)
    {
        $bln = $this->session->bulanku;
        $thn = $this->session->tahunku;

        $this->config_id('l')
            ->select('p.*, l.ref_pindah, l.kode_peristiwa, l.tgl_peristiwa, l.tgl_lapor, l.meninggal_di, l.sebab, l.jam_mati, l.akta_mati, l.alamat_tujuan, l.catatan as catatan_log')
            ->from('log_penduduk l')
            ->join('tweb_penduduk p', 'l.id_pend = p.id')
            ->where('year(l.tgl_lapor)', $thn)
            ->where('month(l.tgl_lapor)', $bln)
            ->where('l.kode_peristiwa', $kode_peristiwa);

        return $this->db->get_compiled_select();
    }

    /**
     * Untuk statistik perkembangan keluarga
     * id_peristiwa:
     * 1 - keluarga baru
     * 2 - kepala keluarga status dasar 'mati'
     * 3 - kepala keluarga status dasar 'pindah'
     * 4 - kepala keluarga status dasar 'hilang'
     * 6 - kepala keluarga status dasar 'pergi' (seharusnya tidak ada)
     * 11- kepala keluarga status dasar 'tidak valid' (seharusnya tidak ada)
     * 12- anggota keluarga keluar atau pecah dari keluarga
     * 13 - keluarga dihapus
     * 14 - kepala keluarga status dasar kembali 'hidup' (salah mengisi di log_penduduk)
     *
     *  Perubahan keluarga pada bulan laporan
     *
     * @param mixed $kode_peristiwa
     */
    private function mutasi_keluarga_bln_thn(int $kode_peristiwa)
    {
        $bln = $this->session->bulanku;
        $thn = $this->session->tahunku;

        $id_peristiwa = $kode_peristiwa;

        $this->config_id('l')
            ->select('p.*, k.id as kk_id, k.no_kk, k.alamat as alamat_kk, l.id_peristiwa, l.tgl_peristiwa')
            ->from('log_keluarga l')
            ->join('tweb_keluarga k', 'k.id = l.id_kk')
            ->join('tweb_penduduk p', 'p.id = k.nik_kepala')
            ->join('log_penduduk lp', 'lp.id = l.id_log_penduduk', 'left')
            ->group_start()
            ->where("lp.tgl_lapor is not null and year(lp.tgl_lapor) = {$thn}")
            ->or_where("lp.tgl_lapor is null and year(l.tgl_peristiwa) = {$thn}")
            ->group_end()
            ->group_start()
            ->where("lp.tgl_lapor is not null and month(lp.tgl_lapor) = {$bln}")
            ->or_where("lp.tgl_lapor is null and month(l.tgl_peristiwa) = {$bln}")
            ->group_end()
            ->where('l.id_peristiwa', $id_peristiwa);

        return $this->db->get_compiled_select();
    }

    public function enrich_detail_data(array $list, bool $is_keluarga = false, string $rincian = ''): array
    {
        if (empty($list)) {
            return [];
        }

        $cluster_map = [];
        $clusters    = $this->db->get('tweb_wil_clusterdesa')->result_array();
        foreach ($clusters as $c) {
            $cluster_map[$c['id']] = $c;
        }

        $sebab_list     = $this->referensi_model->list_ref(SEBAB) ?: [];
        $ref_pindah     = $this->referensi_model->list_data('ref_pindah') ?: [];
        $ref_pindah_map = [];
        foreach ($ref_pindah as $rp) {
            $ref_pindah_map[$rp['id']] = $rp['nama'];
        }

        foreach ($list as &$row) {
            // Jenis Kelamin text
            $row['jenis_kelamin'] = ($row['sex'] == 1) ? 'LAKI-LAKI' : (($row['sex'] == 2) ? 'PEREMPUAN' : '-');

            // Cluster Wilayah
            $cluster_id = $row['id_cluster'] ?? 0;
            if (isset($cluster_map[$cluster_id])) {
                $row['dusun'] = $cluster_map[$cluster_id]['dusun'] ?? '-';
                $row['rw']    = $cluster_map[$cluster_id]['rw'] ?? '-';
                $row['rt']    = $cluster_map[$cluster_id]['rt'] ?? '-';
            } else {
                $row['dusun'] = '-';
                $row['rw']    = '-';
                $row['rt']    = '-';
            }

            // Umur
            if (! empty($row['tanggallahir']) && $row['tanggallahir'] != '0000-00-00') {
                $birthDate    = new DateTime($row['tanggallahir']);
                $refDate      = ! empty($row['tgl_peristiwa']) ? new DateTime($row['tgl_peristiwa']) : new DateTime();
                $row['umur']  = $birthDate->diff($refDate)->y;
            } else {
                $row['umur'] = '-';
            }

            // Jika Keluarga
            if ($is_keluarga) {
                $id_kk          = $row['kk_id'] ?? $row['id_kk'] ?? $row['id'] ?? 0;
                $row['id_kk']   = $id_kk;
                $row['jml_anggota'] = $this->db
                    ->where('id_kk', $id_kk)
                    ->where('status_dasar', 1)
                    ->count_all_results('tweb_penduduk');

                if (empty($row['no_kk'])) {
                    $kk = $this->db->get_where('tweb_keluarga', ['id' => $id_kk])->row_array();
                    $row['no_kk'] = $kk['no_kk'] ?? '-';
                }
            } else {
                if (! empty($row['id_kk']) && empty($row['no_kk'])) {
                    $kk = $this->db->get_where('tweb_keluarga', ['id' => $row['id_kk']])->row_array();
                    $row['no_kk'] = $kk['no_kk'] ?? '-';
                }

                if (! empty($row['sebab'])) {
                    $row['sebab_nama'] = $sebab_list[$row['sebab']] ?? '-';
                }
                if (! empty($row['ref_pindah'])) {
                    $row['alasan_pindah'] = $ref_pindah_map[$row['ref_pindah']] ?? '-';
                }
            }
        }
        unset($row);

        return $list;
    }

    private function rincian_peristiwa(int $peristiwa, $tipe)
    {
        $penduduk = ['wni_l', 'wni_p', 'wna_l', 'wna_p', 'jml', 'jml_l', 'jml_p'];
        $keluarga = ['kk', 'kk_l', 'kk_p'];

        if (in_array($tipe, $penduduk)) {
            $mutasi_pada_bln_thn = $this->mutasi_pada_bln_thn($peristiwa);
            $this->db
                ->select('*')
                ->from("({$mutasi_pada_bln_thn}) as m");

            switch ($tipe) {
                case 'wni_l': $this->db->where('sex = 1 AND warganegara_id <> 2');
                    break;

                case 'wni_p': $this->db->where('sex = 2 AND warganegara_id <> 2');
                    break;

                case 'wna_l': $this->db->where('sex = 1 AND warganegara_id = 2');
                    break;

                case 'wna_p': $this->db->where('sex = 2 AND warganegara_id = 2');
                    break;

                case 'jml': break;

                case 'jml_l': $this->db->where('sex = 1');
                    break;

                case 'jml_p': $this->db->where('sex = 2');
                    break;
            }
        } elseif (in_array($tipe, $keluarga)) {
            $mutasi_keluarga_bln_thn = $this->mutasi_keluarga_bln_thn($peristiwa);
            $this->db
                ->select('*')
                ->from('(' . $mutasi_keluarga_bln_thn . ') as m');

            switch ($tipe) {
                case 'kk': break;

                case 'kk_l': $this->db->where('sex = 1');
                    break;

                case 'kk_p': $this->db->where('sex = 2');
                    break;
            }
        }

        return $this->db->get()->result_array();
    }

    private function mutasi_peristiwa(int $peristiwa, $rincian = null, $tipe = null)
    {
        // Jika rincian dan tipe di definisikan, maka akan masuk kedetil laporan
        if ($rincian && $tipe) {
            return $this->rincian_peristiwa($peristiwa, $tipe);
        }

        // Mutasi penduduk
        $mutasi_pada_bln_thn = $this->mutasi_pada_bln_thn($peristiwa);

        $data = $this->db
            ->select('sum(case when sex = 1 and warganegara_id <> 2 then 1 else 0 end) AS WNI_L')
            ->select('sum(case when sex = 2 and warganegara_id <> 2 then 1 else 0 end) AS WNI_P')
            ->select('sum(case when sex = 1 and warganegara_id = 2 then 1 else 0 end) AS WNA_L')
            ->select('sum(case when sex = 2 and warganegara_id = 2 then 1 else 0 end) AS WNA_P')
            ->from('(' . $mutasi_pada_bln_thn . ') as m')
            ->get()
            ->row_array();

        // Mutasi keluarga
        $mutasi_keluarga_bln_thn = $this->mutasi_keluarga_bln_thn($peristiwa);
        $kel                     = $this->db
            ->select('sum(case when kk_level = 1 then 1 else 0 end) AS KK')
            ->select('sum(case when kk_level = 1 and sex = 1 then 1 else 0 end) AS KK_L')
            ->select('sum(case when kk_level = 1 and sex = 2 then 1 else 0 end) AS KK_P')
            ->from('(' . $mutasi_keluarga_bln_thn . ') as m')
            ->get()
            ->row_array();

        return array_merge($data, $kel);
    }

    public function kelahiran($rincian = null, $tipe = null)
    {
        $this->lahir = $this->mutasi_peristiwa(1, $rincian, $tipe);

        return $this->lahir;
    }

    public function kematian($rincian = null, $tipe = null)
    {
        $this->mati = $this->mutasi_peristiwa(2, $rincian, $tipe);

        return $this->mati;
    }

    public function pindah($rincian = null, $tipe = null)
    {
        $this->pindah = $this->mutasi_peristiwa(3, $rincian, $tipe);

        return $this->pindah;
    }

    public function rincian_pindah()
    {
        $mutasi_pada_bln_thn = $this->mutasi_pada_bln_thn(3);

        $data = $this->db
            ->select('sum(case when sex = 1 and ref_pindah = 1 then 1 else 0 end) AS DESA_L')
            ->select('sum(case when sex = 2 and ref_pindah = 1 then 1 else 0 end) AS DESA_P')
            ->select('sum(case when sex = 1 and ref_pindah = 1 and kk_level = 1 then 1 else 0 end) AS DESA_KK_L')
            ->select('sum(case when sex = 2 and ref_pindah = 1 and kk_level = 1 then 1 else 0 end) AS DESA_KK_P')

            ->select('sum(case when sex = 1 and ref_pindah = 2 then 1 else 0 end) AS KEC_L')
            ->select('sum(case when sex = 2 and ref_pindah = 2 then 1 else 0 end) AS KEC_P')
            ->select('sum(case when sex = 1 and ref_pindah = 2 and kk_level = 1 then 1 else 0 end) AS KEC_KK_L')
            ->select('sum(case when sex = 2 and ref_pindah = 2 and kk_level = 1 then 1 else 0 end) AS KEC_KK_P')

            ->select('sum(case when sex = 1 and ref_pindah = 3 then 1 else 0 end) AS KAB_L')
            ->select('sum(case when sex = 2 and ref_pindah = 3 then 1 else 0 end) AS KAB_P')
            ->select('sum(case when sex = 1 and ref_pindah = 3 and kk_level = 1 then 1 else 0 end) AS KAB_KK_L')
            ->select('sum(case when sex = 2 and ref_pindah = 3 and kk_level = 1 then 1 else 0 end) AS KAB_KK_P')

            ->select('sum(case when sex = 1 and ref_pindah = 4 then 1 else 0 end) AS PROV_L')
            ->select('sum(case when sex = 2 and ref_pindah = 4 then 1 else 0 end) AS PROV_P')
            ->select('sum(case when sex = 1 and ref_pindah = 4 and kk_level = 1 then 1 else 0 end) AS PROV_KK_L')
            ->select('sum(case when sex = 2 and ref_pindah = 4 and kk_level = 1 then 1 else 0 end) AS PROV_KK_P')

            ->from('(' . $mutasi_pada_bln_thn . ') as m')
            ->get()
            ->row_array();

        $data['TOTAL_L']    = $data['DESA_L'] + $data['KEC_L'] + $data['KAB_L'] + $data['PROV_L'];
        $data['TOTAL_P']    = $data['DESA_P'] + $data['KEC_P'] + $data['KAB_P'] + $data['PROV_P'];
        $data['TOTAL_KK_L'] = $data['DESA_KK_L'] + $data['KEC_KK_L'] + $data['KAB_KK_L'] + $data['PROV_KK_L'];
        $data['TOTAL_KK_P'] = $data['DESA_KK_P'] + $data['KEC_KK_P'] + $data['KAB_KK_P'] + $data['PROV_KK_P'];

        return $data;
    }

    public function pendatang($rincian = null, $tipe = null)
    {
        $this->datang = $this->mutasi_peristiwa(5, $rincian, $tipe);

        return $this->datang;
    }

    public function hilang($rincian = null, $tipe = null)
    {
        $this->hilang = $this->mutasi_peristiwa(4, $rincian, $tipe);

        return $this->hilang;
    }

    public function rekapitulasi_list($offset = 0, $limit = 0)
    {
        //List Data
        $this->rekapitulasi_data();

        //Paging SQL
        if ($limit > 0) {
            $this->db->limit($limit, $offset);
        }

        $data = $this->db->get()->result_array();

        //Set Penduduk Akhir
        foreach ($data as $key => $value) {
            $data[$key]['WNI_L_AKHIR'] = $value['WNI_L_AWAL'] + $value['WNI_L_TAMBAH_LAHIR'] + $value['WNI_L_TAMBAH_MASUK'] - $value['WNI_L_KURANG_MATI'] - $value['WNI_L_KURANG_KELUAR'];
            $data[$key]['WNI_P_AKHIR'] = $value['WNI_P_AWAL'] + $value['WNI_P_TAMBAH_LAHIR'] + $value['WNI_P_TAMBAH_MASUK'] - $value['WNI_P_KURANG_MATI'] - $value['WNI_P_KURANG_KELUAR'];
            $data[$key]['WNA_L_AKHIR'] = $value['WNA_L_AWAL'] + $value['WNA_L_TAMBAH_LAHIR'] + $value['WNA_L_TAMBAH_MASUK'] - $value['WNA_L_KURANG_MATI'] - $value['WNA_L_KURANG_KELUAR'];
            $data[$key]['WNA_P_AKHIR'] = $value['WNA_P_AWAL'] + $value['WNA_P_TAMBAH_LAHIR'] + $value['WNA_P_TAMBAH_MASUK'] - $value['WNA_P_KURANG_MATI'] - $value['WNA_P_KURANG_KELUAR'];
        }

        // KK per dusun memakai definisi KK aktif yang sama dengan Laporan
        // Bulanan dan dashboard (keluarga berkepala hidup pada batas bulan),
        // bukan jumlah penduduk kk_level = 1 yang bisa berbeda dari jumlah
        // keluarga sebenarnya. Anggota keluarga adalah sisa jiwa dusun itu
        // sesudah dikurangi jumlah KK, sehingga Jlh KK + Anggota = jiwa.
        $bln       = $this->session->filter_bulan ?: date('m');
        $thn       = $this->session->filter_tahun ?: date('Y');
        $pad_bln   = str_pad($bln, 2, '0', STR_PAD_LEFT);
        $kk_awal   = $this->kk_aktif_per_dusun("{$thn}-{$pad_bln}");
        $kk_akhir  = $this->kk_aktif_per_dusun($this->batas_akhir_kk($bln, $thn));
        $cari      = $this->session->cari;
        $dusun_ada = array_column($data, 'DUSUN');

        foreach (array_unique(array_merge(array_keys($kk_awal), array_keys($kk_akhir))) as $dusun) {
            if (in_array($dusun, $dusun_ada) || ($cari && stripos($dusun, $cari) === false)) {
                continue;
            }
            $kunci          = array_keys($data[0] ?? array_fill_keys(['DUSUN', 'WNI_L_AWAL', 'WNI_P_AWAL', 'WNA_L_AWAL', 'WNA_P_AWAL', 'WNI_L_TAMBAH_LAHIR', 'WNI_P_TAMBAH_LAHIR', 'WNA_L_TAMBAH_LAHIR', 'WNA_P_TAMBAH_LAHIR', 'WNI_L_TAMBAH_MASUK', 'WNI_P_TAMBAH_MASUK', 'WNA_L_TAMBAH_MASUK', 'WNA_P_TAMBAH_MASUK', 'WNI_L_KURANG_MATI', 'WNI_P_KURANG_MATI', 'WNA_L_KURANG_MATI', 'WNA_P_KURANG_MATI', 'WNI_L_KURANG_KELUAR', 'WNI_P_KURANG_KELUAR', 'WNA_L_KURANG_KELUAR', 'WNA_P_KURANG_KELUAR', 'KK_JLH', 'KK_ANG_KEL', 'KK_MASUK_JLH', 'KK_MASUK_ANG_KEL', 'WNI_L_AKHIR', 'WNI_P_AKHIR', 'WNA_L_AKHIR', 'WNA_P_AKHIR', 'KK_AKHIR_JML', 'KK_AKHIR_ANG_KEL'], 0));
            $baris          = array_fill_keys($kunci, 0);
            $baris['DUSUN'] = $dusun;
            $data[]         = $baris;
        }

        foreach ($data as $key => $value) {
            $jiwa_awal  = $value['WNI_L_AWAL'] + $value['WNI_P_AWAL'] + $value['WNA_L_AWAL'] + $value['WNA_P_AWAL'];
            $jiwa_akhir = $value['WNI_L_AKHIR'] + $value['WNI_P_AKHIR'] + $value['WNA_L_AKHIR'] + $value['WNA_P_AKHIR'];

            $data[$key]['KK_JLH']           = $kk_awal[$value['DUSUN']] ?? 0;
            $data[$key]['KK_ANG_KEL']       = $jiwa_awal - $data[$key]['KK_JLH'];
            $data[$key]['KK_AKHIR_JML']     = $kk_akhir[$value['DUSUN']] ?? 0;
            $data[$key]['KK_AKHIR_ANG_KEL'] = $jiwa_akhir - $data[$key]['KK_AKHIR_JML'];
        }

        return $data;
    }

    protected function search_sql()
    {
        if ($cari = $this->session->cari) {
            $this->db
                ->group_start()
                ->like('a.dusun', $cari)
                ->group_end();
        }
    }

    public function rekapitulasi_data(): void
    {
        $bln     = $this->session->filter_bulan ?: date('m');
        $thn     = $this->session->filter_tahun ?: date('Y');
        $pad_bln = str_pad($bln, 2, '0', STR_PAD_LEFT); // Untuk membandingkan dengan tgl mysql

        $this->db
            ->select("coalesce(nullif(a.dusun, ''), 'TIDAK DIKETAHUI') as DUSUN")
            // Penduduk Awal Bulan
            ->select("sum(case when p.sex = 1 and p.warganegara_id <> 2 and l.id = log_max.max_id and l.kode_peristiwa in (1,5) then 1 else 0 end) AS WNI_L_AWAL")
            ->select("sum(case when p.sex = 2 and p.warganegara_id <> 2 and l.id = log_max.max_id and l.kode_peristiwa in (1,5) then 1 else 0 end) AS WNI_P_AWAL")
            ->select("sum(case when p.sex = 1 and p.warganegara_id = 2 and l.id = log_max.max_id and l.kode_peristiwa in (1,5) then 1 else 0 end) AS WNA_L_AWAL")
            ->select("sum(case when p.sex = 2 and p.warganegara_id = 2 and l.id = log_max.max_id and l.kode_peristiwa in (1,5) then 1 else 0 end) AS WNA_P_AWAL")
            // Tambahan Lahir
            ->select("sum(case when p.sex = 1 and p.warganegara_id <> 2 and month(l.tgl_lapor) = {$bln} and year(l.tgl_lapor) = {$thn} and l.kode_peristiwa = 1 then 1 else 0 end) AS WNI_L_TAMBAH_LAHIR")
            ->select("sum(case when p.sex = 2 and p.warganegara_id <> 2 and month(l.tgl_lapor) = {$bln} and year(l.tgl_lapor) = {$thn} and l.kode_peristiwa = 1 then 1 else 0 end) AS WNI_P_TAMBAH_LAHIR")
            ->select("sum(case when p.sex = 1 and p.warganegara_id = 2 and month(l.tgl_lapor) = {$bln} and year(l.tgl_lapor) = {$thn} and l.kode_peristiwa = 1 then 1 else 0 end) AS WNA_L_TAMBAH_LAHIR")
            ->select("sum(case when p.sex = 2 and p.warganegara_id = 2 and month(l.tgl_lapor) = {$bln} and year(l.tgl_lapor) = {$thn} and l.kode_peristiwa = 1 then 1 else 0 end) AS WNA_P_TAMBAH_LAHIR")
            // Tambahan Pendatang
            ->select("sum(case when p.sex = 1 and p.warganegara_id <> 2 and month(l.tgl_lapor) = {$bln} and year(l.tgl_lapor) = {$thn} and l.kode_peristiwa = 5 then 1 else 0 end) AS WNI_L_TAMBAH_MASUK")
            ->select("sum(case when p.sex = 2 and p.warganegara_id <> 2 and month(l.tgl_lapor) = {$bln} and year(l.tgl_lapor) = {$thn} and l.kode_peristiwa = 5 then 1 else 0 end) AS WNI_P_TAMBAH_MASUK")
            ->select("sum(case when p.sex = 1 and p.warganegara_id = 2 and month(l.tgl_lapor) = {$bln} and year(l.tgl_lapor) = {$thn} and l.kode_peristiwa = 5 then 1 else 0 end) AS WNA_L_TAMBAH_MASUK")
            ->select("sum(case when p.sex = 2 and p.warganegara_id = 2 and month(l.tgl_lapor) = {$bln} and year(l.tgl_lapor) = {$thn} and l.kode_peristiwa = 5 then 1 else 0 end) AS WNA_P_TAMBAH_MASUK")
            // Keluar Mati
            ->select("sum(case when p.sex = 1 and p.warganegara_id <> 2 and month(l.tgl_lapor) = {$bln} and year(l.tgl_lapor) = {$thn} and l.kode_peristiwa = 2 then 1 else 0 end) AS WNI_L_KURANG_MATI")
            ->select("sum(case when p.sex = 2 and p.warganegara_id <> 2 and month(l.tgl_lapor) = {$bln} and year(l.tgl_lapor) = {$thn} and l.kode_peristiwa = 2 then 1 else 0 end) AS WNI_P_KURANG_MATI")
            ->select("sum(case when p.sex = 1 and p.warganegara_id = 2 and month(l.tgl_lapor) = {$bln} and year(l.tgl_lapor) = {$thn} and l.kode_peristiwa = 2 then 1 else 0 end) AS WNA_L_KURANG_MATI")
            ->select("sum(case when p.sex = 2 and p.warganegara_id = 2 and month(l.tgl_lapor) = {$bln} and year(l.tgl_lapor) = {$thn} and l.kode_peristiwa = 2 then 1 else 0 end) AS WNA_P_KURANG_MATI")
            // Keluar Pindah
            ->select("sum(case when p.sex = 1 and p.warganegara_id <> 2 and month(l.tgl_lapor) = {$bln} and year(l.tgl_lapor) = {$thn} and l.kode_peristiwa in (3,4) then 1 else 0 end) AS WNI_L_KURANG_KELUAR")
            ->select("sum(case when p.sex = 2 and p.warganegara_id <> 2 and month(l.tgl_lapor) = {$bln} and year(l.tgl_lapor) = {$thn} and l.kode_peristiwa in (3,4) then 1 else 0 end) AS WNI_P_KURANG_KELUAR")
            ->select("sum(case when p.sex = 1 and p.warganegara_id = 2 and month(l.tgl_lapor) = {$bln} and year(l.tgl_lapor) = {$thn} and l.kode_peristiwa in (3,4) then 1 else 0 end) AS WNA_L_KURANG_KELUAR")
            ->select("sum(case when p.sex = 2 and p.warganegara_id = 2 and month(l.tgl_lapor) = {$bln} and year(l.tgl_lapor) = {$thn} and l.kode_peristiwa in (3,4) then 1 else 0 end) AS WNA_P_KURANG_KELUAR")
            // KK
            ->select("sum(case when p.kk_level = 1 and l.id = log_max.max_id and l.kode_peristiwa in (1,5) then 1 else 0 end) AS KK_JLH")
            ->select("sum(case when p.kk_level != 1 and l.id = log_max.max_id and l.kode_peristiwa in (1,5) then 1 else 0 end) AS KK_ANG_KEL")
            ->select("(sum(case when p.kk_level = 1 and kode_peristiwa in (1,5) and month(l.tgl_lapor) = {$bln} and year(l.tgl_lapor) = {$thn} then 1 else 0 end) - sum(case when p.kk_level = 1 and kode_peristiwa in (2,3,4) and month(l.tgl_lapor) = {$bln} and year(l.tgl_lapor) = {$thn} then 1 else 0 end)) AS KK_MASUK_JLH")
            ->select("(sum(case when p.kk_level != 1 and kode_peristiwa in (1,5) and month(l.tgl_lapor) = {$bln} and year(l.tgl_lapor) = {$thn} then 1 else 0 end) - sum(case when p.kk_level != 1 and kode_peristiwa in (2,3,4) and month(l.tgl_lapor) = {$bln} and year(l.tgl_lapor) = {$thn} then 1 else 0 end)) AS KK_MASUK_ANG_KEL");

        $this->search_sql();
        $this->rekapitulasi_query_dasar();
    }

    private function rekapitulasi_query_dasar(): void
    {
        $bln     = $this->session->filter_bulan ?: date('m');
        $thn     = $this->session->filter_tahun ?: date('Y');
        $pad_bln = str_pad($bln, 2, '0', STR_PAD_LEFT);

        $this->config_id('l')
            ->from('log_penduduk l')
            ->join('tweb_penduduk p', 'l.id_pend = p.id')
            ->join('tweb_keluarga d', 'p.id_kk = d.id', 'left')
            ->join('tweb_wil_clusterdesa a', 'coalesce(p.id_cluster, d.id_cluster) = a.id', 'left')
            // Penduduk awal mengikuti Laporan Bulanan: log terakhir per orang
            // sebelum bulan laporan (tgl_lapor), hidup bila kode 1/5. Menjumlah
            // semua baris log lama membuat awal/akhir jauh lebih rendah karena
            // log mati/pindah penduduk hasil impor tanpa log masuk terhitung
            // minus berulang, dan dusun tanpa cluster tampil negatif.
            ->join("(
                SELECT MAX(id) max_id, id_pend
                FROM log_penduduk
                WHERE DATE_FORMAT(tgl_lapor, '%Y-%m') < '{$thn}-{$pad_bln}'
                GROUP BY id_pend
            ) log_max", 'log_max.id_pend = p.id', 'left')
            // Rekapitulasi dihitung dari log peristiwa per tgl_lapor (bulan
            // pelaporan, seperti buku manual), bukan status penduduk sekarang.
            // Filter status_dasar = 1 membuang seluruh log penduduk yang kini
            // mati/pindah sehingga Kurang Mati/Keluar selalu 0 di semua bulan.
            ->group_by("coalesce(nullif(a.dusun, ''), 'TIDAK DIKETAHUI')");
    }

    public function rekapitulasi_paging($p = 1)
    {
        $this->db->select('a.dusun');
        $this->rekapitulasi_query_dasar();

        $jml = $this->db->count_all_results();

        return $this->paginasi($p, $jml);
    }

    public function perbaikiLogKeluarga()
    {
        $configId = identitas('id');

        // A. Tambahkan primary key & auto_increment serta indeks jika hilang (mencegah query lambat/kunci tabel)
        $has_pk_pend = $this->db->query("SHOW KEYS FROM log_penduduk WHERE Key_name = 'PRIMARY'")->num_rows();
        if (!$has_pk_pend) {
            $this->db->query("ALTER TABLE log_penduduk MODIFY id INT AUTO_INCREMENT, ADD PRIMARY KEY (id)");
            $this->db->query("ALTER TABLE log_penduduk ADD INDEX idx_id_pend (id_pend)");
            $this->db->query("ALTER TABLE log_penduduk ADD INDEX idx_kode_peristiwa (kode_peristiwa)");
        }

        $has_pk_kel = $this->db->query("SHOW KEYS FROM log_keluarga WHERE Key_name = 'PRIMARY'")->num_rows();
        if (!$has_pk_kel) {
            $this->db->query("ALTER TABLE log_keluarga MODIFY id INT AUTO_INCREMENT, ADD PRIMARY KEY (id)");
            $this->db->query("ALTER TABLE log_keluarga ADD INDEX idx_id_kk (id_kk)");
            $this->db->query("ALTER TABLE log_keluarga ADD INDEX idx_id_peristiwa (id_peristiwa)");
        }

        $has_pk_tweb_kel = $this->db->query("SHOW KEYS FROM tweb_keluarga WHERE Key_name = 'PRIMARY'")->num_rows();
        if (!$has_pk_tweb_kel) {
            @$this->db->query("UPDATE tweb_keluarga SET tgl_cetak_kk = NULL WHERE tgl_cetak_kk = '0000-00-00 00:00:00'");
            @$this->db->query("ALTER TABLE tweb_keluarga MODIFY id INT NOT NULL AUTO_INCREMENT, ADD PRIMARY KEY (id)");
        }

        $has_pk_tweb_pend = $this->db->query("SHOW KEYS FROM tweb_penduduk WHERE Key_name = 'PRIMARY'")->num_rows();
        if (!$has_pk_tweb_pend) {
            @$this->db->query("UPDATE tweb_penduduk SET tanggal_akhir_paspor = NULL WHERE tanggal_akhir_paspor = '0000-00-00'");
            @$this->db->query("UPDATE tweb_penduduk SET tanggallahir = '1900-01-01' WHERE tanggallahir = '0000-00-00'");
            @$this->db->query("UPDATE tweb_penduduk SET tanggalperkawinan = NULL WHERE tanggalperkawinan = '0000-00-00'");
            @$this->db->query("UPDATE tweb_penduduk SET tanggalperceraian = NULL WHERE tanggalperceraian = '0000-00-00'");
            @$this->db->query("UPDATE tweb_penduduk SET tanggal_cetak_ktp = NULL WHERE tanggal_cetak_ktp = '0000-00-00'");
            @$this->db->query("ALTER TABLE tweb_penduduk MODIFY id INT NOT NULL AUTO_INCREMENT, ADD PRIMARY KEY (id)");
        }

        // B. Kueri-kueri perbaikan data log penduduk dan keluarga:

        // 1. Sinkronkan log keluarga yang hilang log awal
        $sql = "insert into log_keluarga (config_id, id_kk, id_peristiwa, tgl_peristiwa, updated_by)
                select {$configId} as config_id, id as id_kk, 1 as id_peristiwa, coalesce(tgl_daftar, now()) as tgl_peristiwa, 1 as updated_by
                from tweb_keluarga where id not in ( select id_kk from log_keluarga where id_kk is not null and id_peristiwa in (1, 5, 12) ) ";
        $this->db->query($sql);

        // 1b. Pastikan SELURUH penduduk aktif (status_dasar = 1) memiliki catatan di log_penduduk
        $sql_pend = "insert into log_penduduk (config_id, id_pend, kode_peristiwa, tgl_peristiwa, tgl_lapor, updated_by)
                     select {$configId} as config_id, p.id as id_pend, 5 as kode_peristiwa, coalesce(p.created_at, now()) as tgl_peristiwa, coalesce(p.created_at, now()) as tgl_lapor, 1 as updated_by
                     from tweb_penduduk p
                     where p.status_dasar = 1 and p.id not in ( select id_pend from log_penduduk where id_pend is not null ) ";
        $this->db->query($sql_pend);

        // 1c. Perbaiki tgl_peristiwa pada log_keluarga jika berisi NULL
        $this->db->query("
            UPDATE log_keluarga l
            JOIN tweb_keluarga k ON l.id_kk = k.id
            SET l.tgl_peristiwa = COALESCE(k.tgl_daftar, NOW())
            WHERE l.tgl_peristiwa IS NULL
        ");

        // 1d. Perbaiki tgl_lapor pada log_penduduk jika berisi NULL
        $this->db->query("
            UPDATE log_penduduk l
            JOIN tweb_penduduk p ON l.id_pend = p.id
            SET l.tgl_lapor = COALESCE(l.tgl_peristiwa, p.created_at, NOW())
            WHERE l.tgl_lapor IS NULL
        ");

        // 1e. Bersihkan log mati/pindah/hilang (2,3,4) yang salah tercatat pada penduduk yang berstatus dasar aktif (Hidup)
        $this->db->query("
            DELETE l FROM log_penduduk l
            JOIN tweb_penduduk p ON l.id_pend = p.id
            WHERE l.kode_peristiwa IN (2, 3, 4) AND p.status_dasar = 1
        ");

        // 2. Bersihkan log datang/lahir palsu yang terbuat setelah log mati/pindah/hilang pada penduduk yang berstatus dasar mati/pindah/hilang
        $this->db->query("
            DELETE FROM log_penduduk 
            WHERE kode_peristiwa IN (1, 5) 
              AND EXISTS (
                  SELECT 1 FROM (SELECT * FROM log_penduduk) as l2 
                  WHERE l2.id_pend = log_penduduk.id_pend 
                    AND l2.kode_peristiwa IN (2, 3, 4) 
                    AND l2.id < log_penduduk.id
              ) 
              AND EXISTS (
                  SELECT 1 FROM tweb_penduduk p 
                  WHERE p.id = log_penduduk.id_pend 
                    AND p.status_dasar IN (2, 3, 4)
              )
        ");

        // 3. Perbaiki kode_peristiwa yang NULL untuk penduduk aktif agar terhitung kembali di laporan bulanan
        $this->db->query("
            UPDATE log_penduduk 
            SET kode_peristiwa = 5 
            WHERE kode_peristiwa IS NULL
        ");

        // 4. Bersihkan log pergi (event 6) untuk penduduk yang berstatus dasar aktif (Hidup)
        $this->db->query("
            DELETE l FROM log_penduduk l
            JOIN tweb_penduduk p ON l.id_pend = p.id
            WHERE l.kode_peristiwa = 6 AND p.status_dasar = 1
        ");

        // 5. Bersihkan duplikat log peristiwa keluarga (id_kk, id_peristiwa yang sama)
        $this->db->query("
            DELETE l FROM log_keluarga l
            LEFT JOIN (
                SELECT MIN(id) as min_id 
                FROM log_keluarga 
                GROUP BY id_kk, id_peristiwa
            ) as tmp ON l.id = tmp.min_id
            WHERE tmp.min_id IS NULL
        ");

        // 6. Bersihkan log Keluarga Baru (event 1) untuk keluarga yang memiliki log Keluarga Datang (event 5)
        $this->db->query("
            DELETE l1 FROM log_keluarga l1
            JOIN log_keluarga l2 ON l1.id_kk = l2.id_kk AND l2.id_peristiwa = 5
            WHERE l1.id_peristiwa = 1
        ");

        // 7. Bersihkan duplikat log peristiwa masuk/lahir (1, 5) ganda untuk penduduk yang sama
        $this->db->query("
            DELETE l1 FROM log_penduduk l1
            JOIN log_penduduk l2 ON l1.id_pend = l2.id_pend 
              AND l1.id < l2.id 
              AND l1.kode_peristiwa IN (1, 5) 
              AND l2.kode_peristiwa IN (1, 5)
        ");

        // 8. Bersihkan KK yang tidak memiliki satupun anggota (KK kosong total)
        $this->db->query("
            DELETE FROM tweb_keluarga 
            WHERE NOT EXISTS (
                SELECT 1 FROM tweb_penduduk WHERE id_kk = tweb_keluarga.id
            )
        ");

        // 9. Perbaiki nik_kepala pada KK yang seluruh anggotanya sudah non-aktif (mati/pindah) agar tidak mengaitkan penduduk hidup di KK lain
        $this->db->query("
            UPDATE tweb_keluarga k
            JOIN (
                SELECT k2.id as id_kk, MIN(p2.id) as nonaktif_pend_id
                FROM tweb_keluarga k2
                JOIN tweb_penduduk p2 ON p2.id_kk = k2.id
                WHERE NOT EXISTS (
                    SELECT 1 FROM tweb_penduduk p_live WHERE p_live.id_kk = k2.id AND p_live.status_dasar = 1
                )
                GROUP BY k2.id
            ) tmp ON k.id = tmp.id_kk
            SET k.nik_kepala = tmp.nonaktif_pend_id
        ");
    }
}
