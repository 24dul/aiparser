<?php

namespace App\Services;

use App\Models\DailyReport;
use App\Models\MasterEquipment;
use App\Models\MasterPersonnel;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiParserService
{
    public function parse(string $rawText): array
    {
        $apiKey         = config('gemini.api_key');
        $primaryModel   = config('gemini.model', 'qwen/qwen3.8-27b');
        $fallbackModels = (array) config('gemini.fallback_models', ['openai/gpt-oss-20b', 'openai/gpt-oss-120b']);
        $maxTokens      = max(2048, (int) config('gemini.max_tokens', 8192));

        if (empty($apiKey)) {
            throw new RuntimeException('GROQ_API_KEY belum diisi di file .env. Dapatkan API Key gratis di https://console.groq.com/keys');
        }

        $equipmentMap = MasterEquipment::pluck('equipment_name', 'no_equipment')->toArray();
        $supervisors  = MasterPersonnel::where('role', 'supervisor')->pluck('full_name')->toArray();
        $foremen      = MasterPersonnel::where('role', 'foreman')->pluck('full_name')->toArray();
        $operatorRows = MasterPersonnel::where('role', 'operator')->get(['full_name', 'default_equipment']);

        $operatorDefaultMap = [];
        foreach ($operatorRows as $op) {
            if (!empty($op->default_equipment)) {
                $operatorDefaultMap[$op->full_name] = $op->default_equipment;
            }
        }

        $masterNames = [
            'supervisor' => $supervisors,
            'foreman'    => $foremen,
            'operator'   => $operatorRows->pluck('full_name')->toArray(),
        ];

        $sanitizedText = $this->sanitizeRawInput($rawText);
        $systemPrompt  = $this->buildSystemPrompt($supervisors);
        $url           = 'https://api.groq.com/openai/v1/chat/completions';

        $modelsToTry = array_values(array_unique(array_filter(array_merge([$primaryModel], $fallbackModels))));

        $response     = null;
        $lastError    = 'Tidak ada respons dari server Groq.';
        $lastStatus   = 500;

        foreach ($modelsToTry as $model) {
            $payload = [
                'model'           => $model,
                'temperature'     => 0.0,
                'max_tokens'      => $maxTokens,
                'response_format' => ['type' => 'json_object'],
                'messages'        => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $sanitizedText],
                ],
            ];

            // Optimalkan kecepatan model reasoning agar tidak memakan waktu lama
            if (str_starts_with($model, 'qwen/')) {
                $payload['reasoning_effort'] = 'none';
            } elseif (str_starts_with($model, 'openai/gpt-oss')) {
                $payload['reasoning_effort'] = 'low';
            }

            $succeeded = false;
            for ($attempt = 1; $attempt <= 2; $attempt++) {
                $response = Http::withToken($apiKey)
                    ->timeout(60)
                    ->post($url, $payload);

                if ($response->successful()) {
                    $succeeded = true;
                    break;
                }

                $lastStatus = $response->status();
                $lastError  = (string) ($response->json('error.message') ?? $response->body());

                // Model tidak ditemukan / tidak aktif -> langsung pindah ke model fallback
                if (in_array($lastStatus, [400, 404], true)) {
                    break;
                }

                // Rate limit / server sibuk -> retry singkat lalu pindah ke fallback
                if (in_array($lastStatus, [429, 503], true) && $attempt < 2) {
                    sleep(2);
                    continue;
                }

                break;
            }

            if ($succeeded) {
                break;
            }
        }

        if (!$response || $response->failed()) {
            throw new RuntimeException("Gagal menghubungi Groq API ({$lastStatus}): {$lastError}");
        }

        $finishReason = (string) $response->json('choices.0.finish_reason', '');
        $jsonText     = trim((string) $response->json('choices.0.message.content', ''));

        if ($jsonText === '') {
            throw new RuntimeException('Groq API mengembalikan respons kosong. Silakan coba lagi.');
        }

        if ($finishReason === 'length') {
            throw new RuntimeException('Teks chat terlalu panjang dalam sekali proses sehingga output AI terpotong. Silakan bagi chat menjadi 2–3 kali paste (misal 5–8 supervisor per batch).');
        }

        $jsonText = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $jsonText);

        $decoded = json_decode($jsonText, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Format JSON dari AI tidak valid. Silakan ulangi proses atau pecah chat menjadi batch lebih kecil.');
        }

        $rows = [];
        if (isset($decoded['reports']) && is_array($decoded['reports'])) {
            $rows = $decoded['reports'];
        } elseif (array_is_list($decoded)) {
            $rows = $decoded;
        }

        if (empty($rows)) {
            throw new RuntimeException('AI tidak menemukan data laporan yang valid pada teks tersebut.');
        }

        return $this->postProcessRows($rows, $equipmentMap, $operatorDefaultMap, $masterNames);
    }

    protected function buildSystemPrompt(array $supervisors): string
    {
        $supervisorListText = implode(', ', $supervisors);
        $todayYear          = date('Y');
        $todayDate          = date('Y-m-d');

        return <<<PROMPT
Kamu adalah AI Agent Project Control RWWD. Ekstrak SELURUH laporan harian supervisor dari teks WhatsApp menjadi JSON valid tanpa mengurangi 1 baris pun dan tanpa mengarang data yang tidak ada di input.

DAFTAR SUPERVISOR RESMI: {$supervisorListText}

ATURAN EKSTRAKSI KETAT:
1. PRINSIP UTAMA: 1 UNIT ALAT = 1 BARIS (WAJIB LENGKAP & JANGAN DIPECAH):
   - Ekstrak SEMUA unit alat/laporan yang ada secara berurutan. Sambungkan chat yang terpotong jika masih satu laporan.
   - SANGAT PENTING: Jika 1 unit alat bekerja di BEBERAPA lokasi / memiliki daftar bernomor (1., 2., 3.) / beberapa SAP dalam 1 hari:
     * WAJIB digabung menjadi 1 OBJEK SAJA (JANGAN dipecah menjadi 2 atau 3 baris!).
     * Gabungkan semua nomor SAP di "sap_no" dipisah "\\n" (atau "/" untuk Water Tank).
     * Gabungkan semua lokasi di "lokasi_kerja" dipisah "\\n" (tetap bernomor jika ada nomor 1., 2., 3.).
     * PENJUMLAHAN JAM: Jika 1 alat ditulis dalam 2+ item terpisah di chat dan MASING-MASING item punya jam Working/Standby/Non Billable sendiri (contoh: item 1 MG749069 Working 3 hrs, item 2 MG749069 Working 2 hrs), WAJIB JUMLAHKAN jam kerjanya ("3 + 2 = 5"). Sebaliknya untuk Cable Locator yang hanya menulis 1 baris "Working : 8" untuk semua lokasinya, tetap "8" (jangan dikali jumlah lokasi).
     * Khusus Cable Locator (RDP-349003 / RDP-349004): "job_description" = "detector cable" atau "Locator cable" (bukan nama pekerjaan di tiap lokasi!), "progress_productivity" = "-" (meski tertulis "3 lokasi" / "4 titik").
2. TANGGAL (report_date -> YYYY-MM-DD):
   - Format input Indonesia adalah DD/MM/YYYY, DD-MM-YYYY, atau DD.MM-YYYY (contoh: 04/10/2026 = "2026-10-04", 03.12-2026 = "2026-12-03"). JANGAN menukar hari dan bulan!
   - Tanggal bisa muncul di header maupun di dalam baris "Job description: Kamis. 03.12-2026". Satu tanggal berlaku untuk item di bawahnya sampai muncul tanggal baru. Perbaiki typo tahun (misal 3026 -> {$todayYear}). Jika tidak ada tanggal, gunakan {$todayDate}.
3. JABATAN & BARIS KHUSUS (HURUF KAPITAL):
   - "foreman": ambil dari label Foreman / PA / PMCoW / PMCOW / Pengawas. Tulis nama persis seperti di chat dalam HURUF KAPITAL (sistem PHP akan menormalisasi ke Master Data).
   - "operator": ambil dari label Operator / Driver / WTM / Opt. Tulis persis dalam HURUF KAPITAL.
   - Pekerjaan manual TANPA alat berat (misal HOUSE KEEPING, support penggalian cable, pemotongan geotextile, repair shelter, Install geotex, Fabricate frame sign board): isi "operator" = "-", "no_equipment" = "-", "progress_productivity" = "-".
   - Jika ada daftar "OPERATOR SPARE": buat 1 objek per nama operator dengan "supervisor" = "OPERATOR SPARE", "operator" = "<NAMA>", dan field lain string kosong "".
4. NOMOR SAP (sap_no):
   - Hapus HANYA akhiran teks seperti "/EHS" atau "/OPS".
   - PERTAHANKAN SEMUA nomor SAP jika lebih dari satu (baik dipisah "/" seperti "8400222389/8600121813/8600122515" maupun multi-baris dipisah "\\n").
5. NO EQUIPMENT (no_equipment):
   - Ekstrak KODE ALAT persis seperti tertulis pada kolom Equipment/Equip No (contoh: "RDP-749049", "EX-049", "BD 749028", "LB-649002", "DT-008", "WT-001", "Exa/Amphibi/749020").
   - JANGAN menebak nomor equipment jika kosong di chat — biarkan "" (kosong) agar sistem memverifikasi.
   - KHUSUS LOWBOY / MOVING EQUIPMENT (dari FENDI JONATHAN PANGGABEAN, WILTON B, GUNAWAN S, atau laporan moving lain):
     * 1 unit Lowboy = 1 objek.
     * "no_equipment" WAJIB kode Lowboy-nya (LB-649002 / RDP-649002 / dll.), BUKAN kode alat yang diangkut di Job Desc (EX-011, BD-031, SD-749038).
     * "job_description": seluruh baris move dipisah "\\n".
     * "lokasi_kerja": rutenya saja tetap bernomor dipisah "\\n" (contoh: "1. 4K-17 to 6G-0604\\n2. 3G-0602 to 4K-24").
     * "progress_productivity": "1" jika beroperasi, "-" jika tidak jalan.
6. LOKASI & JOB DESCRIPTION:
   - Jika digabung dalam 1 baris (contoh: "lokasi kerja : clean up tertiary canal road G7 dari 4G 75 ke P/L koridor area 11" atau "Job Description/Lokasi Kerja : Compaction well pad 3Q 69 A"), PISAHKAN secara bersih: "job_description" = "Clean up tertiary canal" dan "lokasi_kerja" = "road G7 dari 4G 75 ke P/L koridor area 11" (tanpa mengulang teks job_description di lokasi_kerja).
   - JANGAN mengosongkan "sap_no" atau "lokasi_kerja" bila tertulis pada blok laporan tersebut — pastikan setiap blok (termasuk blok tanpa header Supervisor yang melanjutkan Supervisor di atasnya) diekstrak lengkap semua kolomnya.
   - Pertahankan multi-baris (misal Cable Locator / multi-lokasi) dengan "\\n".
7. PROGRESS PRODUCTIVITY (progress_productivity) — KENALI 6 FORMAT RESMI:
   - WAJIB baca angka yang dibungkus tanda kurung seperti ":(80 )", "( 100 )", "(80M)", "(50%)" — buang tanda kurungnya, JANGAN diabaikan!
   - Persen ("10%", "35%", "100%") -> desimal Excel: "0.1", "0.35", "1".
   - Persen dengan keterangan meter dalam kurung seperti "100% ( 1100M )", "50% (1100M)", "75% ( 800M )" -> isi "progress_productivity" dengan desimal persennya ("1", "0.5", "0.75") DAN simpan teks lengkap "100% ( 1100M )" di kolom "keterangan".
   - Meter ("80 M", "100 meter", "110M") -> "80M", "100M", "110M".
   - Jika angka ditulis POLOS tanpa satuan (misal ":(80 )", "(100)", "110"): untuk pekerjaan "clean up canal" (secondary/tertiary/main canal) itu adalah METER -> tulis "80M", "100M", "110M"; sedangkan untuk pekerjaan wellpad/road/compaction/culvert/polongan/embung (angka 1–100) itu adalah PERSEN -> ubah ke desimal ("0.8", "1").
   - "CONTINUE" / "Continue" -> "CONTINUE".
   - Load Dumptruck / Excavator Loading Clay ("3 Load", "27 load") -> "3 Load", "27 Load".
   - Water Tank ("2 Load ( 10.000 L )", "2 Load (28.000 L)") -> pertahankan format "2 Load ( 10.000 L )".
   - Kosong / 0 / tidak ada progress / jumlah lokasi Cable Locator ("3 lokasi", "4 titik") -> "-".
   - Jika 1 unit bekerja di 2 lokasi dengan 2 progress berbeda, isi progress utama di "progress_productivity" dan tulis rinciannya di "keterangan".
8. JAM KERJA, STAND BY, & NON BILLABLE (working, stand_by, non_billable):
   - Ambil angka jam saja termasuk yang ditulis di dalam tanda kurung (contoh: "(5 ) jam" -> "5", "( 6.5 ) hrs" -> "6.5", "2.5 jam" -> "2.5", "(8)" -> "8"). Jika kosong atau 0 -> "-".
   - "stand_by" (label Standby/Std by/Stb/SB): HANYA untuk hambatan operasional/cuaca — Unsafe condition, Weather condition, hujan, jalan basah/lunak, banjir, SWA, menunggu antrian lowboy/mobilisasi, menunggu material, otorisasi/permit/post-test One Sika/MVSP/drug test, pindah shelter.
   - "non_billable" (label Non Billable/Non Bilable/NB): HANYA untuk kerusakan/perbaikan unit atau tanpa operator — Broken (won't start, bocor ban, hose/seal bocor, pin track/boom, radiator, baterai, starter, bucket koyak, PTO, dll.), servis berkala, under repair mechanic, perbaikan GPS, penukaran bucket, NO OPERATOR.
   - Ketiganya bisa muncul bersamaan dalam 1 baris (misal working "2", stand_by "1", non_billable "3").
   - Jika baris Standby/Non Billable berisi rentang jam (misal "13:00-15:30") atau gabungan angka + alasan ("2 hrs hujan"), ekstrak durasi jamnya ke kolom terkait dan pindahkan teks alasan & waktunya ke "keterangan".
   - Jika baris Standby/Non Billable kosong tetapi di "Keterangan" tertulis jelas rentang jam kendala (misal "jam 8'00 sampai 9'00 mobilisasi" -> stand_by = "1"; "jam 10'00 sampai 12'00 broken" -> non_billable = "2"), hitung durasi jamnya ke kolom stand_by atau non_billable sesuai kategorinya (kurangi 1 jam istirahat 12:00-13:00 jika melintasi siang, misal 09:00-14:00 = "4").
   - Jangan mengarang jam jika memang tidak ada angka jam maupun rentang waktu sama sekali di teks.
9. KETERANGAN (keterangan):
   - Gabungkan catatan "Mobilisasi" dan "Keterangan" (serta alasan standby/broken) dipisah "\\n". Jangan menghilangkan catatan penting dari chat.
   - Isi "review_note" (Bahasa Indonesia) hanya jika ada informasi krusial yang benar-benar ambigu/hilang.

OUTPUT HANYA JSON VALID:
{
  "reports": [
    {
      "report_date": "2026-10-01",
      "supervisor": "ZAINUL ARIF",
      "foreman": "ADRIANOF AGUSTINO",
      "sap_no": "8400223423",
      "lokasi_kerja": "7N-52A",
      "job_description": "Dress up well pad",
      "operator": "NOVEM HARIONO HUTAGAOL",
      "no_equipment": "RDP-749028",
      "progress_productivity": "0.3",
      "working": "3",
      "stand_by": "2",
      "non_billable": "-",
      "keterangan": "Menunggu antrian lowboy & moving from 6Q-59 To 7N-52A 08.15-10.03",
      "needs_review": false,
      "review_note": ""
    }
  ]
}
PROMPT;
    }

    public function postProcessRows(array $rows, array $equipmentMap, array $operatorDefaultMap, array $masterNames = []): array
    {
        $cleanRows = [];
        $seenKeys  = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $needsReview = (bool) ($row['needs_review'] ?? false);
            $reviewNotes = [];
            if (!empty($row['review_note'])) {
                $reviewNotes[] = trim((string) $row['review_note']);
            }

            $date = $this->normalizeDate($row['report_date'] ?? '');
            if ($date === null) {
                $date          = date('Y-m-d');
                $needsReview   = true;
                $reviewNotes[] = 'Tanggal tidak terbaca jelas';
            }

            $rawSupervisor = strtoupper(trim((string) ($row['supervisor'] ?? '')));
            $rawForeman    = strtoupper(trim((string) ($row['foreman'] ?? '')));
            $rawOperator   = strtoupper(trim((string) ($row['operator'] ?? '')));

            $isSpareRow = $this->isOperatorSpareRow($rawSupervisor, $row);

            if ($isSpareRow) {
                $supervisor = 'OPERATOR SPARE';
                $operator   = $this->resolveMasterName($rawOperator, $masterNames['operator'] ?? [], $opMatched);
                if ($operator !== '' && !$opMatched) {
                    $needsReview   = true;
                    $reviewNotes[] = "Operator spare '{$operator}' belum ada di Master";
                }

                $cleanRows[] = [
                    'report_date'           => $date,
                    'supervisor'            => $supervisor,
                    'foreman'               => '',
                    'sap_no'                => '',
                    'lokasi_kerja'          => '',
                    'job_description'       => '',
                    'operator'              => $operator,
                    'equipment'             => '',
                    'no_equipment'          => '',
                    'progress_productivity' => '',
                    'working_gps'           => '',
                    'working'               => '',
                    'work_ccms'             => '',
                    'stand_by'              => '',
                    'non_billable'          => '',
                    'keterangan'            => trim((string) ($row['keterangan'] ?? '')),
                    'needs_review'          => $needsReview,
                    'is_duplicate'          => false,
                    'review_note'           => implode(' | ', array_unique($reviewNotes)),
                ];
                continue;
            }

            $supervisor = $this->resolveMasterName($rawSupervisor, $masterNames['supervisor'] ?? [], $supMatched);
            $foreman    = $this->resolveMasterName($rawForeman, $masterNames['foreman'] ?? [], $forMatched);

            $isManualNoEquipment = $this->isManualNoEquipmentRow($rawOperator, (string) ($row['no_equipment'] ?? ''), (string) ($row['job_description'] ?? ''));

            if ($isManualNoEquipment) {
                $operator      = '-';
                $noEq          = '-';
                $equipmentName = '-';
                $opMatched     = true;
            } else {
                $operator = $this->resolveMasterName($rawOperator, $masterNames['operator'] ?? [], $opMatched);
                $noEq     = $this->resolveEquipmentCode((string) ($row['no_equipment'] ?? ''), $equipmentMap);

                if (($noEq === '' || $noEq === '[CEK MANUAL]') && $operator !== '' && isset($operatorDefaultMap[$operator])) {
                    $noEq          = $operatorDefaultMap[$operator];
                    $needsReview   = true;
                    $reviewNotes[] = "No Equipment kosong di chat; diisi dari unit biasa {$operator} ({$noEq}) — mohon cek";
                }

                $equipmentName = '';
                if ($noEq !== '' && isset($equipmentMap[$noEq])) {
                    $equipmentName = $equipmentMap[$noEq];
                } else {
                    $needsReview = true;
                    if ($noEq === '' || $noEq === '[CEK MANUAL]') {
                        $noEq          = '[CEK MANUAL]';
                        $reviewNotes[] = 'No Equipment tidak tertulis di chat';
                    } else {
                        $reviewNotes[] = "Kode {$noEq} belum terdaftar di Master Equipment";
                    }
                }
            }

            if ($supervisor !== '' && !$supMatched) {
                $needsReview   = true;
                $reviewNotes[] = "Supervisor '{$supervisor}' belum ada di Master";
            }
            if ($foreman !== '' && $foreman !== '-' && !$forMatched) {
                $needsReview   = true;
                $reviewNotes[] = "Foreman '{$foreman}' belum ada di Master";
            }
            if (!$isManualNoEquipment && $operator !== '' && $operator !== '-' && !$opMatched) {
                $needsReview   = true;
                $reviewNotes[] = "Operator '{$operator}' belum ada di Master (orang baru / typo?)";
            }

            $jobDesc     = trim((string) ($row['job_description'] ?? ''));
            $lokasiKerja = trim((string) ($row['lokasi_kerja'] ?? ''));
            if ($jobDesc !== '' && $lokasiKerja !== '') {
                $pattern = '/^' . preg_quote($jobDesc, '/') . '[\s,:\-\/]+/i';
                $stripped = trim((string) preg_replace($pattern, '', $lokasiKerja, 1));
                if ($stripped !== '') {
                    $lokasiKerja = $stripped;
                }
            }
            $sap         = $this->normalizeSap($row['sap_no'] ?? '');
            $isLocator   = strtoupper($equipmentName) === 'CABLE LOCATOR';
            if ($isLocator && !preg_match('/cable|locator|detector/i', $jobDesc)) {
                $jobDesc = 'detector cable';
            }
            $rawProgress = trim((string) ($row['progress_productivity'] ?? '-'));
            $keterangan  = trim((string) ($row['keterangan'] ?? ''));

            // Jika progress berbentuk "100% ( 1100M )" / "75% (800M)", simpan rinciannya di keterangan
            if (!$isLocator && preg_match('/^\d+(?:[.,]\d+)?\s*%\s*\(\s*\d+(?:[.,]\d+)?\s*(?:m|mtr|meter)\.?\s*\)$/i', $rawProgress)) {
                if (!str_contains(strtolower($keterangan), strtolower($rawProgress))) {
                    $keterangan = $this->mergeUniqueLines($rawProgress, $keterangan);
                }
            }

            $progress    = $isLocator ? '-' : $this->normalizeProgress($rawProgress, $jobDesc);
            $working     = $this->normalizeHour($row['working'] ?? '-');
            $standBy     = $this->normalizeHour($row['stand_by'] ?? '-');
            $nonBillable = $this->normalizeHour($row['non_billable'] ?? '-');

            // Jika AI tetap memecah 1 alat yang sama di tanggal yang sama menjadi beberapa baris,
            // gabungkan otomatis ke baris pertama (1 alat = 1 baris).
            if (!$isManualNoEquipment && $noEq !== '[CEK MANUAL]' && $noEq !== '' && $noEq !== '-') {
                $batchKey = "{$date}|{$noEq}";
                if (isset($seenKeys[$batchKey])) {
                    $existingIdx = $seenKeys[$batchKey];
                    $cleanRows[$existingIdx] = $this->mergeSameEquipmentRow($cleanRows[$existingIdx], [
                        'sap_no'                => $sap,
                        'lokasi_kerja'          => $lokasiKerja,
                        'job_description'       => $jobDesc,
                        'progress_productivity' => $progress,
                        'working'               => $working,
                        'stand_by'              => $standBy,
                        'non_billable'          => $nonBillable,
                        'keterangan'            => $keterangan,
                        'equipment'             => $equipmentName,
                    ]);
                    continue;
                }
            }

            $isDuplicate = false;
            if (!$isManualNoEquipment && $noEq !== '[CEK MANUAL]' && $noEq !== '' && $noEq !== '-') {
                try {
                    if (DailyReport::where('report_date', $date)->where('no_equipment', $noEq)->exists()) {
                        $isDuplicate   = true;
                        $needsReview   = true;
                        $reviewNotes[] = "Unit {$noEq} sudah ada di database untuk tanggal {$date} (cek duplikasi/revisi)";
                    }
                } catch (\Throwable $e) {
                    // Lewati cek duplikasi DB jika dipanggil pada lingkungan test tanpa koneksi DB
                }
            }

            $newIndex = count($cleanRows);
            if (!$isManualNoEquipment && $noEq !== '[CEK MANUAL]' && $noEq !== '' && $noEq !== '-') {
                $seenKeys["{$date}|{$noEq}"] = $newIndex;
            }

            $cleanRows[] = [
                'report_date'           => $date,
                'supervisor'            => $supervisor,
                'foreman'               => $foreman,
                'sap_no'                => $sap,
                'lokasi_kerja'          => $lokasiKerja,
                'job_description'       => $jobDesc,
                'operator'              => $operator,
                'equipment'             => $equipmentName,
                'no_equipment'          => $noEq,
                'progress_productivity' => $progress,
                'working_gps'           => '',
                'working'               => $working,
                'work_ccms'             => '',
                'stand_by'              => $standBy,
                'non_billable'          => $nonBillable,
                'keterangan'            => $keterangan,
                'needs_review'          => $needsReview,
                'is_duplicate'          => $isDuplicate,
                'review_note'           => implode(' | ', array_unique($reviewNotes)),
            ];
        }

        return $cleanRows;
    }

    public function resolveMasterName(string $input, array $masterList, ?bool &$matched = null): string
    {
        $matched = false;
        $cleaned = strtoupper(trim(preg_replace('/\s+/', ' ', $input)));

        if ($cleaned === '' || $cleaned === '-') {
            $matched = true;
            return $cleaned;
        }

        // 1. Exact match
        foreach ($masterList as $official) {
            if (strtoupper(trim($official)) === $cleaned) {
                $matched = true;
                return strtoupper(trim($official));
            }
        }

        // 2. Normalized punctuation match (e.g. "ROY HANSEN P" -> "ROY HANSEN. P", "M TAUFIK BUPI" -> "M. TAUFIK BUPI")
        $normInput = $this->normalizeNameTokens($cleaned);
        foreach ($masterList as $official) {
            if ($this->normalizeNameTokens($official) === $normInput) {
                $matched = true;
                return strtoupper(trim($official));
            }
        }

        $inputTokens = $this->splitNameTokens($cleaned);
        if (empty($inputTokens)) {
            return $cleaned;
        }

        // 3. Smart unambiguous token/initial/fuzzy matching
        $bestScore      = 0;
        $bestCandidates = [];

        foreach ($masterList as $official) {
            $officialTokens = $this->splitNameTokens($official);
            if (empty($officialTokens)) {
                continue;
            }

            $score = $this->scoreNameMatch($inputTokens, $officialTokens);
            if ($score > 0) {
                if ($score > $bestScore) {
                    $bestScore      = $score;
                    $bestCandidates = [strtoupper(trim($official))];
                } elseif ($score === $bestScore) {
                    $bestCandidates[] = strtoupper(trim($official));
                }
            }
        }

        // Hanya auto-resolve jika 1 kandidat unik dengan skor cukup tinggi
        if ($bestScore >= 80 && count(array_unique($bestCandidates)) === 1) {
            $matched = true;
            return $bestCandidates[0];
        }

        return $cleaned;
    }

    public function resolveEquipmentCode(string $rawCode, array $equipmentMap): string
    {
        $clean = strtoupper(trim($rawCode));
        $clean = trim($clean, "*_`~ ");

        if ($clean === '' || $clean === '-' || $clean === '[CEK MANUAL]') {
            return $clean;
        }

        // 1. Sudah persis ada di Master
        if (isset($equipmentMap[$clean])) {
            return $clean;
        }

        // 2. Mengandung 6 digit resmi (misal "BD 749028", "EX 749049", "LB-649002", "Exa/Amphibi/749020")
        if (preg_match('/(?<!\d)(\d{6})(?!\d)/', $clean, $m)) {
            return 'RDP-' . $m[1];
        }

        // 3. Kode singkat berbasis prefix + nomor 1-3 digit (misal "DT.009", "DT009", "BD-029", "EX.049", "SD 061", "LB-002", "WT.001")
        if (preg_match('/(?<![A-Z])(CL|LOCATOR|LT|FOCO|FT|CRANE|CR|DT|DUMP|LB|LOWBOY|WTT|WT|WATER|EXC|EXA|EX|AMP|BHL|BH|BL|WL|BD|DOZER|SF|SD|COMP|MG|GRADER)[\s\.\-_\/#]*0*(\d{1,3})(?!\d)/', $clean, $m)) {
            $prefix = $m[1];
            $num    = str_pad((string) ((int) $m[2]), 3, '0', STR_PAD_LEFT);

            $family = match (true) {
                in_array($prefix, ['CL', 'LOCATOR'], true)             => '349',
                in_array($prefix, ['LT', 'FOCO', 'FT', 'CRANE', 'CR'], true) => '449',
                in_array($prefix, ['DT', 'DUMP'], true)                => '549',
                in_array($prefix, ['LB', 'LOWBOY'], true)              => '649',
                in_array($prefix, ['WTT', 'WT', 'WATER'], true)        => '849',
                default                                                 => '749',
            };

            $candidate = "RDP-{$family}{$num}";
            if (isset($equipmentMap[$candidate])) {
                return $candidate;
            }
        }

        return $clean;
    }

    public function normalizeSap($value): string
    {
        $raw = trim((string) $value);
        if ($raw === '' || $raw === '-') {
            return '';
        }

        $lines      = preg_split('/\r\n|\r|\n/', $raw);
        $cleanLines = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            // Hapus hanya akhiran non-angka seperti "/EHS", "/OPS", "/CIVIL" (JANGAN hapus "/860012...")
            $line = preg_replace('/\/[A-Za-z][A-Za-z0-9\s\-]*$/', '', $line);
            $line = preg_replace('/\s*\/\s*/', '/', trim($line));

            if ($line !== '') {
                $cleanLines[] = $line;
            }
        }

        return implode("\n", $cleanLines);
    }

    public function normalizeProgress($value, string $jobDescription = ''): string
    {
        $val = trim((string) $value);
        $val = ltrim($val, ': ');
        // Buang tanda kurung pembungkus luar seperti "(80 )", "( 100 M )", "(50%)" tanpa merusak "2 Load ( 10.000 L )"
        while (preg_match('/^\(\s*(.*?)\s*\)$/', $val, $m)) {
            $val = trim($m[1]);
        }
        // Buang tanda kurung di sekitar angka sebelum satuan, misal "(80 ) M" atau "(50 ) %"
        $val = preg_replace('/^\(\s*(\d+(?:[.,]\d+)?)\s*\)\s*/', '$1 ', $val);
        $val = trim($val);

        if ($val === '' || $val === '-' || in_array(strtolower($val), ['0', '0%', 'nihil', 'tidak ada'], true)) {
            return '-';
        }

        // Jumlah lokasi/titik (biasa di Cable Locator seperti "3 lokasi", "4 titik") -> "-"
        if (preg_match('/^\d+\s*(?:lokasi|loc|titik|point|points|spot)\.?$/i', $val)) {
            return '-';
        }

        // CONTINUE
        if (preg_match('/^(?:continue|cont\.?|kontinyu|lanjut)$/i', $val)) {
            return 'CONTINUE';
        }

        // Water Tank: "2 Load ( 10.000 L )" atau "3 Load 10000L"
        if (preg_match('/^(\d+(?:[.,]\d+)?)\s*loads?\s*\(?\s*([\d.,]+)\s*(?:l|ltr|liter)\s*\)?$/i', $val, $m)) {
            $loads  = str_replace(',', '.', $m[1]);
            $liters = str_replace(',', '.', $m[2]);
            if ((float) $loads <= 0) {
                return '-';
            }
            return "{$loads} Load ( {$liters} L )";
        }

        // Dumptruck / Loading Clay: "3 Load", "27 loads", "5 ret"
        if (preg_match('/^(\d+(?:[.,]\d+)?)\s*(?:loads?|ret|rit)$/i', $val, $m)) {
            $loads = str_replace(',', '.', $m[1]);
            if ((float) $loads <= 0) {
                return '-';
            }
            return "{$loads} Load";
        }

        // Persen + meter dalam kurung: "100% ( 1100M )", "50% (1100M)", "75% ( 800 m)"
        if (preg_match('/^(\d+(?:[.,]\d+)?)\s*%\s*\(\s*\d+(?:[.,]\d+)?\s*(?:m|mtr|meter)\.?\s*\)$/i', $val, $m)) {
            $num = (float) str_replace(',', '.', $m[1]);
            if ($num <= 0) {
                return '-';
            }
            return (string) round($num / 100, 4);
        }

        // Persen: "10%", "35.5%", "100%"
        if (preg_match('/^(\d+(?:[.,]\d+)?)\s*%$/', $val, $m)) {
            $num = (float) str_replace(',', '.', $m[1]);
            if ($num <= 0) {
                return '-';
            }
            return (string) round($num / 100, 4);
        }

        // Meter: "80 M.", "100 meter", "110M"
        if (preg_match('/^(\d+(?:[.,]\d+)?)\s*(?:m|mtr|meter)\.?$/i', $val, $m)) {
            $num = str_replace(',', '.', $m[1]);
            if ((float) $num <= 0) {
                return '-';
            }
            return $num . 'M';
        }

        // Angka polos (desimal 0..1, meter untuk clean up canal, atau persen 1..100 untuk wellpad/road)
        $numericVal = str_replace(',', '.', $val);
        if (is_numeric($numericVal)) {
            $num = (float) $numericVal;
            if ($num <= 0) {
                return '-';
            }
            if ($num <= 1.0) {
                return (string) round($num, 4);
            }
            if ($this->isCanalJob($jobDescription) || $num > 100.0) {
                $cleanNum = (fmod($num, 1.0) === 0.0) ? (string) ((int) $num) : (string) $num;
                return $cleanNum . 'M';
            }
            return (string) round($num / 100, 4);
        }

        return $val;
    }

    protected function isCanalJob(string $jobDescription): bool
    {
        $job = strtolower($jobDescription);
        if (!str_contains($job, 'canal')) {
            return false;
        }
        // Pekerjaan campuran SDI/install culvert/corridor memakai persen, bukan meter
        foreach (['support sdi', 'install culvert', 'dress up corridor'] as $nonMeterKw) {
            if (str_contains($job, $nonMeterKw)) {
                return false;
            }
        }
        return true;
    }

    public function normalizeHour($value): string
    {
        $val = trim((string) $value);
        $val = ltrim($val, ': ');
        // Buang tanda kurung di sekitar angka atau seluruh string, misal "(5 ) jam" -> "5 jam", "( 8 )" -> "8"
        $val = preg_replace('/\(\s*(\d+(?:[.,]\d+)?)\s*\)/', '$1', $val);
        while (preg_match('/^\(\s*(.*?)\s*\)$/', $val, $m)) {
            $val = trim($m[1]);
        }
        $val = trim($val);

        if ($val === '' || $val === '-' || in_array(strtolower($val), ['0', '0.0', '0 hrs', '0 hr', '0 hours', '0 jam', 'nihil', 'tidak ada', 'none'], true)) {
            return '-';
        }

        // 1. Angka polos saja ("5", "6.5", "2,5")
        if (preg_match('/^(\d+(?:[.,]\d+)?)$/', $val, $m)) {
            $num = (float) str_replace(',', '.', $m[1]);
            return ($num > 0 && $num <= 24) ? (string) round($num, 2) : '-';
        }

        // 2. Format "1 jam 30 menit" -> "1.5"
        if (preg_match('/(\d+)\s*(?:jam|hrs?|hours?)\s*(\d+)\s*(?:menit|mnt|mins?|minutes?)/i', $val, $m)) {
            $hours = round((int) $m[1] + ((int) $m[2] / 60), 2);
            return ($hours > 0 && $hours <= 24) ? (string) $hours : '-';
        }

        // 3. Angka yang secara eksplisit diikuti satuan jam ("08 hrs", "2.5 jam", "6 Hours")
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(?:hrs?|hours?|jam)\b/i', $val, $m)) {
            $num = (float) str_replace(',', '.', $m[1]);
            return ($num > 0 && $num <= 24) ? (string) round($num, 2) : '-';
        }

        // 4. Konversi rentang jam (misal "13:00 - 15:30", "08.00 s/d 12.00", "08'00 sampai 10'30")
        if (preg_match('/(\d{1,2})[:.\'"]+(\d{2})\s*(?:-|s\/d|sd|sampai|to|\/)\s*(\d{1,2})[:.\'"]+(\d{2})/i', $val, $m)) {
            $start = ((int) $m[1] * 60) + (int) $m[2];
            $end   = ((int) $m[3] * 60) + (int) $m[4];
            if ($end > $start && $end <= 24 * 60) {
                $diffMinutes = $end - $start;
                // Jika rentang penuh mencakup jam istirahat 12:00-13:00 (misal 08:00-15:30 / 08:00-16:00),
                // laporan RWWD tetap mencatat full shift 8 jam untuk standby/broken seharian.
                $hours = round($diffMinutes / 60, 2);
                return ($hours > 0 && $hours <= 24) ? (string) $hours : '-';
            }
        }

        // 5. Hanya menit ("30 menit" -> "0.5")
        if (preg_match('/^(\d+)\s*(?:menit|mnt|mins?|minutes?)$/i', $val, $m)) {
            $hours = round(((int) $m[1]) / 60, 2);
            return ($hours > 0 && $hours <= 24) ? (string) $hours : '-';
        }

        return '-';
    }

    protected function normalizeDate($value): ?string
    {
        $val = trim((string) $value);
        if ($val === '') {
            return null;
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $val, $m)) {
            $year  = (int) $m[1];
            $month = (int) $m[2];
            $day   = (int) $m[3];
            if ($year < 2020 || $year > 2035) {
                $year = (int) date('Y');
            }
            if (checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
        }

        // Fallback DD/MM/YYYY, DD-MM-YYYY, DD.MM-YYYY, atau DD.MM.YYYY
        if (preg_match('/^(\d{1,2})[\/\-\.](\d{1,2})[\/\-\.](\d{4})$/', $val, $m)) {
            $day   = (int) $m[1];
            $month = (int) $m[2];
            $year  = (int) $m[3];
            if ($year < 2020 || $year > 2035) {
                $year = (int) date('Y');
            }
            if (checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
        }

        return null;
    }

    protected function isOperatorSpareRow(string $supervisor, array $row): bool
    {
        if (str_contains($supervisor, 'OPERATOR SPARE') || $supervisor === 'SPARE') {
            return true;
        }

        return false;
    }

    protected function isManualNoEquipmentRow(string $operator, string $noEquipment, string $jobDesc): bool
    {
        $opClean = trim($operator);
        $eqClean = trim($noEquipment);

        if ($opClean === '-' && $eqClean === '-') {
            return true;
        }

        $jobLower = strtolower($jobDesc);
        $manualKeywords = ['house keeping', 'housekeeping', 'geotextile', 'geotex', 'repair shelter', 'sign board', 'pemasangan cable', 'pemadangan cable', 'penggalian cable'];

        if (($opClean === '' || $opClean === '-') && ($eqClean === '' || $eqClean === '-')) {
            foreach ($manualKeywords as $kw) {
                if (str_contains($jobLower, $kw)) {
                    return true;
                }
            }
        }

        return false;
    }

    protected function normalizeNameTokens(string $name): string
    {
        $str = strtoupper(trim($name));
        $str = preg_replace('/[^A-Z0-9]+/', ' ', $str);
        return trim(preg_replace('/\s+/', ' ', $str));
    }

    protected function splitNameTokens(string $name): array
    {
        $norm = $this->normalizeNameTokens($name);
        if ($norm === '') {
            return [];
        }
        $rawTokens = explode(' ', $norm);
        $tokens    = [];

        // Pecah inisial gabungan di akhir seperti "FENDI JP" -> ["FENDI", "J", "P"] jika token terakhir 2 huruf setelah nama depan
        foreach ($rawTokens as $idx => $tok) {
            if ($idx > 0 && strlen($tok) === 2 && !in_array($tok, ['AL', 'DE', 'HT', 'LA', 'MD', 'MU', 'EL'], true) && $idx === count($rawTokens) - 1) {
                // Simpan sebagai 2 kemungkinan di scoreNameMatch; di sini tetap utuh
            }
            $tokens[] = $tok;
        }

        return $tokens;
    }

    protected function scoreNameMatch(array $inputTokens, array $officialTokens): int
    {
        // Kasus inisial menempel seperti "FENDI JP" -> coba juga pecah token terakhir jadi huruf tunggal ["FENDI", "J", "P"]
        $variants = [$inputTokens];
        $lastIdx  = count($inputTokens) - 1;
        if ($lastIdx >= 1 && strlen($inputTokens[$lastIdx]) === 2) {
            $expanded = $inputTokens;
            $pair     = array_pop($expanded);
            $expanded[] = $pair[0];
            $expanded[] = $pair[1];
            $variants[] = $expanded;
        }

        $best = 0;
        foreach ($variants as $tokens) {
            $best = max($best, $this->evaluateTokenSequence($tokens, $officialTokens));
        }

        return $best;
    }

    protected function evaluateTokenSequence(array $inputTokens, array $officialTokens): int
    {
        $inCount  = count($inputTokens);
        $offCount = count($officialTokens);

        // Jika input punya lebih banyak kata dari nama resmi, bukan singkatan dari nama resmi
        if ($inCount > $offCount) {
            return 0;
        }

        // Kasus 1 kata saja (misal "ADRIANOF" -> "ADRIANOF AGUSTINO", "FREDY" -> "FREDY JANUARSYAH")
        if ($inCount === 1) {
            $tok = $inputTokens[0];
            if (strlen($tok) < 4) {
                return 0;
            }
            // Cocok persis dengan kata pertama nama resmi
            if ($officialTokens[0] === $tok) {
                return 88;
            }
            // Typo 1 huruf pada nama 1 kata (misal "ARNOL" vs "ARNOLD")
            if ($offCount === 1 && levenshtein($tok, $officialTokens[0]) === 1) {
                return 85;
            }
            return 0;
        }

        // Kasus multi-kata: cocokkan setiap token input ke token resmi secara berurutan (boleh melewati prefix seperti "M")
        $offPos       = 0;
        $exactMatches = 0;
        $fuzzyMatches = 0;
        $initMatches  = 0;

        foreach ($inputTokens as $i => $inTok) {
            $found = false;

            for ($j = $offPos; $j < $offCount; $j++) {
                $offTok = $officialTokens[$j];

                // Exact token match
                if ($inTok === $offTok) {
                    $exactMatches++;
                    $offPos = $j + 1;
                    $found  = true;
                    break;
                }

                // Prefix "M" <-> "MUHAMMAD"
                if (($inTok === 'M' && $offTok === 'MUHAMMAD') || ($inTok === 'MUHAMMAD' && $offTok === 'M')) {
                    $exactMatches++;
                    $offPos = $j + 1;
                    $found  = true;
                    break;
                }

                // Inisial 1 huruf (misal "H" -> "HILMAN", "S" -> "SIMANGUNSONG", "B" -> "BUPI")
                if (strlen($inTok) === 1 && $offTok[0] === $inTok) {
                    $initMatches++;
                    $offPos = $j + 1;
                    $found  = true;
                    break;
                }

                // Typo kecil (Levenshtein 1 untuk kata >= 4 huruf, atau 2 untuk >= 7 huruf)
                $maxDist = strlen($inTok) >= 7 ? 2 : (strlen($inTok) >= 4 ? 1 : 0);
                if ($maxDist > 0 && levenshtein($inTok, $offTok) <= $maxDist) {
                    $fuzzyMatches++;
                    $offPos = $j + 1;
                    $found  = true;
                    break;
                }
            }

            if (!$found) {
                return 0;
            }
        }

        // Minimal harus ada 1 kata substansial (bukan cuma inisial) yang cocok
        if (($exactMatches + $fuzzyMatches) === 0) {
            return 0;
        }

        $score = 70 + ($exactMatches * 15) + ($fuzzyMatches * 10) + ($initMatches * 6);
        if ($inCount === $offCount) {
            $score += 10;
        }

        return $score;
    }

    protected function mergeSameEquipmentRow(array $base, array $extra): array
    {
        $isLocator = strtoupper((string) ($base['equipment'] ?? '')) === 'CABLE LOCATOR';

        $base['sap_no']       = $this->mergeUniqueLines($base['sap_no'] ?? '', $extra['sap_no'] ?? '');
        $base['lokasi_kerja'] = $this->mergeUniqueLines($base['lokasi_kerja'] ?? '', $extra['lokasi_kerja'] ?? '');

        if ($isLocator) {
            $baseJob = trim((string) ($base['job_description'] ?? ''));
            if (!preg_match('/cable|locator|detector/i', $baseJob)) {
                $base['job_description'] = 'detector cable';
            }
            $base['progress_productivity'] = '-';
        } else {
            $base['job_description'] = $this->mergeUniqueLines($base['job_description'] ?? '', $extra['job_description'] ?? '');

            $baseProg  = trim((string) ($base['progress_productivity'] ?? '-'));
            $extraProg = trim((string) ($extra['progress_productivity'] ?? '-'));

            if ($baseProg === '-' || $baseProg === '') {
                $base['progress_productivity'] = $extraProg ?: '-';
            } elseif ($extraProg !== '-' && $extraProg !== '' && $extraProg !== $baseProg) {
                $extraLoc  = trim((string) ($extra['lokasi_kerja'] ?? ''));
                $progLabel = is_numeric($extraProg) && (float) $extraProg <= 1.0
                    ? (round((float) $extraProg * 100) . '%')
                    : $extraProg;
                $noteLine  = trim(($extraLoc !== '' ? "{$extraLoc} " : '') . $progLabel);
                $base['keterangan'] = $this->mergeUniqueLines($base['keterangan'] ?? '', $noteLine);

                // Simpan progress numerik tertinggi di kolom utama jika keduanya persen
                if (is_numeric($baseProg) && is_numeric($extraProg) && (float) $extraProg > (float) $baseProg) {
                    $base['progress_productivity'] = $extraProg;
                }
            }
        }

        foreach (['working', 'stand_by', 'non_billable'] as $hourCol) {
            $cur = trim((string) ($base[$hourCol] ?? '-'));
            $add = trim((string) ($extra[$hourCol] ?? '-'));
            if (($cur === '-' || $cur === '') && $add !== '-' && $add !== '') {
                $base[$hourCol] = $add;
            } elseif (!$isLocator && is_numeric($cur) && is_numeric($add)) {
                // Untuk alat non-Cable-Locator yang dilaporkan dalam 2+ sesi terpisah (misal pagi 3 jam + siang 2 jam),
                // jumlahkan total jam kerjanya!
                $sum = round((float) $cur + (float) $add, 2);
                if ($sum > 0 && $sum <= 24) {
                    $base[$hourCol] = (string) $sum;
                }
            }
        }

        $base['keterangan'] = $this->mergeUniqueLines($base['keterangan'] ?? '', $extra['keterangan'] ?? '');

        return $base;
    }

    protected function mergeUniqueLines(string $first, string $second): string
    {
        $lines = [];
        $seen  = [];

        foreach ([$first, $second] as $block) {
            foreach (preg_split('/\r\n|\r|\n/', trim($block)) as $line) {
                $trimmed = trim($line);
                if ($trimmed === '') {
                    continue;
                }
                $key = strtolower(preg_replace('/\s+/', ' ', $trimmed));
                if (!isset($seen[$key])) {
                    $seen[$key] = true;
                    $lines[]    = $trimmed;
                }
            }
        }

        return implode("\n", $lines);
    }

    public function sanitizeRawInput(string $rawText): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $rawText);

        // Konversi format jam superskrip WA seperti "8⁰⁰" / "15³⁰" menjadi "8:00" / "15:30" sebelum normalisasi KC
        $text = preg_replace_callback('/(\d{1,2})([⁰¹²³⁴⁵⁶⁷⁸⁹]{2})/u', function ($m) {
            $supMap = ['⁰' => '0', '¹' => '1', '²' => '2', '³' => '3', '⁴' => '4', '⁵' => '5', '⁶' => '6', '⁷' => '7', '⁸' => '8', '⁹' => '9'];
            return $m[1] . ':' . strtr($m[2], $supMap);
        }, $text);

        // Konversi huruf bergaya Unicode (misal 𝙿𝙰 -> PA, 𝚌𝚕𝚎𝚊𝚗 𝚞𝚙 -> clean up, 𝙹𝚕. -> Jl.) ke ASCII normal
        if (class_exists(\Normalizer::class)) {
            $normalized = \Normalizer::normalize($text, \Normalizer::FORM_KC);
            if (is_string($normalized)) {
                $text = $normalized;
            }
        } else {
            $text = preg_replace_callback('/[\x{1D400}-\x{1D7FF}]/u', function ($m) {
                $cp = mb_ord($m[0], 'UTF-8');
                // Mathematical Monospace: A-Z (1D670-1D689), a-z (1D68A-1D6A3), 0-9 (1D7F6-1D7FF)
                if ($cp >= 0x1D670 && $cp <= 0x1D689) return chr(ord('A') + ($cp - 0x1D670));
                if ($cp >= 0x1D68A && $cp <= 0x1D6A3) return chr(ord('a') + ($cp - 0x1D68A));
                if ($cp >= 0x1D7F6 && $cp <= 0x1D7FF) return chr(ord('0') + ($cp - 0x1D7F6));
                return $m[0];
            }, $text);
        }

        // Hapus karakter tak terlihat WhatsApp (zero-width, word joiner, BOM)
        $text = preg_replace('/[\x{200B}-\x{200F}\x{2060}\x{FEFF}]/u', '', $text);
        // Ganti non-breaking space & spasi Unicode dengan spasi biasa
        $text = preg_replace('/[\x{00A0}\x{2000}-\x{200A}\x{202F}\x{205F}\x{3000}]/u', ' ', $text);
        // Hapus backtick WA & checkbox kosong "[ ]" di awal baris
        $text = str_replace(['```', '`'], '', $text);
        $text = preg_replace('/^\s*\[\s*\]\s*/m', '', $text);

        return trim($text);
    }
}
