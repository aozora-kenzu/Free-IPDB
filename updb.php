<?php
/**
 * Cron Job Script: Auto-Download GeoIP & IP2Proxy Databases
 * Jalankan via CLI: php updb.php
 *
 * Konfigurasi token diambil dari Environment Variables:
 *   - IPINFO_TOKENS      (pisahkan dengan koma jika lebih dari satu)
 *   - IP2LOCATION_TOKENS (pisahkan dengan koma jika lebih dari satu)
 *
 * Untuk pengujian lokal, script otomatis membaca file `.env` jika tersedia.
 */

if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Script ini hanya dapat dijalankan melalui CLI.\n");
}

// Pastikan script berjalan tanpa batas waktu eksekusi di CLI
set_time_limit(0);
ignore_user_abort(true);

/**
 * Memuat file .env lokal tanpa menimpa environment variable yang sudah diset
 * (misalnya dari GitHub Actions Secrets atau environment OS).
 */
function loadEnvFile(string $envPath): void
{
    if (!is_file($envPath) || !is_readable($envPath)) {
        return;
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === "" || str_starts_with($trimmed, "#")) {
            continue;
        }

        $eqPos = strpos($trimmed, "=");
        if ($eqPos === false) {
            continue;
        }

        $key = trim(substr($trimmed, 0, $eqPos));
        $value = trim(substr($trimmed, $eqPos + 1));

        if (
            strlen($value) >= 2 &&
            (($value[0] === '"' && $value[-1] === '"') ||
                ($value[0] === "'" && $value[-1] === "'"))
        ) {
            $value = substr($value, 1, -1);
        }

        if ($key !== "" && getenv($key) === false) {
            putenv("$key=$value");
            $_ENV[$key] = $value;
        }
    }
}

/**
 * Mengambil daftar token dari environment variable (dipisahkan koma atau baris baru).
 */
function getTokensFromEnv(string $envKey): array
{
    $raw = getenv($envKey);
    if ($raw === false || trim($raw) === "") {
        return [];
    }

    $parts = preg_split('/[\r\n,]+/', $raw);
    if ($parts === false) {
        return [];
    }

    return array_values(
        array_filter(
            array_map("trim", $parts),
            static fn(string $token): bool => $token !== "",
        ),
    );
}

// Muat .env lokal jika ada (diabaikan jika env var sudah diset oleh GitHub Actions)
loadEnvFile(__DIR__ . DIRECTORY_SEPARATOR . ".env");

// =========================================================================
// KONFIGURASI DIREKTORI PENYIMPANAN & LOG
// =========================================================================
$storageDir =
    __DIR__ .
    DIRECTORY_SEPARATOR .
    "storage" .
    DIRECTORY_SEPARATOR .
    "Database";
$logFile =
    __DIR__ .
    DIRECTORY_SEPARATOR .
    "logs" .
    DIRECTORY_SEPARATOR .
    "geoip-cron.log";

// Ukuran minimal file valid (10 KB) untuk mencegah respons error menimpa file asli
const MIN_VALID_FILE_SIZE = 10240;

// =========================================================================
// KONFIGURASI TOKEN IPINFO (ROTASI ACAK + FALLBACK)
// =========================================================================
$ipinfoTokens = getTokensFromEnv("IPINFO_TOKENS");

// Acak urutan array token setiap kali script dijalankan
shuffle($ipinfoTokens);

// Buat daftar URL IPInfo dari token yang sudah diacak
$ipinfoUrls = array_map(function ($token) {
    return "https://ipinfo.io/data/ipinfo_lite.mmdb?_src=frontend&token={$token}";
}, $ipinfoTokens);

// =========================================================================
// KONFIGURASI TOKEN IP2LOCATION (ROTASI ACAK + FALLBACK)
// =========================================================================
$ip2locationTokens = getTokensFromEnv("IP2LOCATION_TOKENS");

// Acak urutan array token setiap kali script dijalankan
shuffle($ip2locationTokens);

// Buat daftar URL IP2Proxy dari token yang sudah diacak
$ip2proxyUrls = array_map(function ($token) {
    return "https://www.ip2location.com/download?token={$token}&file=PX12LITEBIN";
}, $ip2locationTokens);

// Daftar token sensitif untuk disensor otomatis jika sampai muncul di pesan log
$sensitiveTokens = array_merge($ipinfoTokens, $ip2locationTokens);

// =========================================================================
// DAFTAR SUMBER DATABASE
// =========================================================================
$databases = [
    "IpInfo.io Lite" => [
        "filename" => "ipinfo_lite.mmdb",
        "is_zip" => false,
        "is_token_rotation" => true,
        "env_key" => "IPINFO_TOKENS",
        "urls" => $ipinfoUrls,
    ],
    "MaxMind GeoLite2-ASN" => [
        "filename" => "GeoLite2-ASN.mmdb",
        "is_zip" => false,
        "urls" => [
            "https://git.io/GeoLite2-ASN.mmdb",
            "https://github.com/P3TERX/GeoLite.mmdb/raw/download/GeoLite2-ASN.mmdb",
        ],
    ],
    "MaxMind GeoLite2-City" => [
        "filename" => "GeoLite2-City.mmdb",
        "is_zip" => false,
        "urls" => [
            "https://git.io/GeoLite2-City.mmdb",
            "https://github.com/P3TERX/GeoLite.mmdb/raw/download/GeoLite2-City.mmdb",
        ],
    ],
    "IP2Proxy Lite PX12" => [
        "filename" => "IP2PROXY-LITE-PX12.BIN.ZIP",
        "is_zip" => true,
        "auto_extract" => false, // Hanya menyimpan file .ZIP tanpa diekstrak
        "keep_zip" => true,
        "is_token_rotation" => true,
        "env_key" => "IP2LOCATION_TOKENS",
        "urls" => $ip2proxyUrls,
    ],
];

// =========================================================================
// FUNGSI HELPER
// =========================================================================

/**
 * Mencetak log ke terminal dan otomatis menyimpannya ke file geoip-cron.log
 */
function logMessage(string $message): void
{
    global $logFile, $sensitiveTokens;

    if (!empty($sensitiveTokens)) {
        $message = str_replace($sensitiveTokens, "[REDACTED]", $message);
    }

    $timestamp = date("Y-m-d H:i:s");
    $formatted = sprintf("[%s] %s\n", $timestamp, $message);

    // Tampilkan di terminal/layar
    echo $formatted;

    // Simpan ke file log jika path log didefinisikan
    if (!empty($logFile)) {
        $logDir = dirname($logFile);
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        @file_put_contents($logFile, $formatted, FILE_APPEND | LOCK_EX);
    }
}

/**
 * Validasi apakah file merupakan file ZIP yang valid
 */
function isValidZip(string $filePath): bool
{
    if (!class_exists("ZipArchive")) {
        return true;
    }
    $zip = new ZipArchive();
    $res = $zip->open($filePath, ZipArchive::CHECKCONS);
    if ($res === true) {
        $zip->close();
        return true;
    }
    return false;
}

/**
 * Mengunduh file dengan streaming cURL, live progress bar, dan fallback.
 */
function downloadWithFallback(
    array $urls,
    string $destinationPath,
    bool $isZip = false,
    bool $isTokenRotation = false,
): bool {
    $tempPath = $destinationPath . ".tmp";
    $totalUrls = count($urls);
    $isCi = getenv("CI") !== false && getenv("CI") !== "";

    foreach ($urls as $index => $url) {
        if ($totalUrls === 1) {
            logMessage("  -> Mengunduh database...");
        } elseif ($isTokenRotation) {
            $label =
                $index === 0
                    ? "Token Utama (#1)"
                    : "Token Cadangan (#" . ($index + 1) . ")";
            logMessage("  -> Mencoba mengunduh menggunakan $label...");
        } else {
            $label =
                $index === 0
                    ? "URL Utama"
                    : "URL Cadangan (#" . ($index + 1) . ")";
            logMessage("  -> Mencoba mengunduh dari $label...");
        }

        $fp = fopen($tempPath, "wb");
        if ($fp === false) {
            logMessage("  [ERROR] Gagal membuat file sementara: $tempPath");
            return false;
        }

        $lastProgressTime = 0.0;
        $ch = curl_init($url);
        $curlOptions = [
            CURLOPT_FILE => $fp,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 600,
            CURLOPT_CONNECTTIMEOUT => 30,
            CURLOPT_FAILONERROR => true,
            CURLOPT_USERAGENT => "Mozilla/5.0 (compatible; GeoIP-Cron-Updater/1.0)",
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_NOPROGRESS => $isCi,
        ];

        if (!$isCi) {
            $curlOptions[CURLOPT_XFERINFOFUNCTION] = function (
                $ch,
                $downloadTotal,
                $downloaded,
                $uploadTotal,
                $uploaded,
            ) use (&$lastProgressTime): int {
                $now = microtime(true);
                // Batasi refresh rate setiap 0.1 detik agar terminal tidak kedap-kedip
                if (
                    $now - $lastProgressTime < 0.1 &&
                    $downloaded < $downloadTotal
                ) {
                    return 0;
                }
                $lastProgressTime = $now;

                if ($downloadTotal > 0) {
                    $percent = min(
                        100,
                        (int) round(($downloaded / $downloadTotal) * 100),
                    );
                    $dlMb = $downloaded / 1048576;
                    $totalMb = $downloadTotal / 1048576;

                    $barLength = 25;
                    $filled = (int) round(($percent / 100) * $barLength);
                    $bar =
                        str_repeat("=", max(0, $filled - 1)) .
                        ($filled > 0 ? ">" : "");
                    $bar = str_pad($bar, $barLength, " ");

                    echo sprintf(
                        "\r  [%s] %3d%% (%.2f MB / %.2f MB)",
                        $bar,
                        $percent,
                        $dlMb,
                        $totalMb,
                    );
                } elseif ($downloaded > 0) {
                    $dlMb = $downloaded / 1048576;
                    echo sprintf("\r  Mengunduh: %.2f MB...", $dlMb);
                }
                return 0;
            };
        }

        curl_setopt_array($ch, $curlOptions);

        $success = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        $curlErr = curl_error($ch);

        curl_close($ch);
        fclose($fp);

        // Bersihkan baris progress bar agar log berikutnya tercetak rapi
        if (!$isCi) {
            echo "\r" . str_repeat(" ", 70) . "\r";
        }

        clearstatcache(true, $tempPath);
        $fileSize = file_exists($tempPath) ? filesize($tempPath) : 0;

        // Cek apakah response berupa HTML atau JSON error (bukan file binary/database)
        $isErrorContent = false;
        if (is_string($contentType)) {
            if (
                stripos($contentType, "text/html") !== false ||
                stripos($contentType, "application/json") !== false
            ) {
                $isErrorContent = true;
            }
        }

        // Validasi pembacaan beberapa byte pertama jika file mencurigakan
        if (
            !$isErrorContent &&
            file_exists($tempPath) &&
            $fileSize > 0 &&
            $fileSize < 50000
        ) {
            $firstBytes = file_get_contents($tempPath, false, null, 0, 16);
            if ($firstBytes !== false) {
                $trimmed = trim($firstBytes);
                if (
                    str_starts_with($trimmed, "{") ||
                    str_starts_with($trimmed, "<")
                ) {
                    $isErrorContent = true;
                }
            }
        }

        // Jika file adalah ZIP, pastikan file yang didownload benar-benar valid ZIP
        $zipValid = $isZip ? isValidZip($tempPath) : true;

        if (
            $success &&
            $httpCode === 200 &&
            $fileSize >= MIN_VALID_FILE_SIZE &&
            !$isErrorContent &&
            $zipValid
        ) {
            // Hapus file lama jika ada (menghindari issue rename terkunci pada Windows)
            if (file_exists($destinationPath)) {
                @unlink($destinationPath);
            }

            if (@rename($tempPath, $destinationPath)) {
                $sizeMb = round($fileSize / 1048576, 2);
                logMessage(
                    "  [SUKSES] Tersimpan di: $destinationPath ($sizeMb MB)",
                );
                return true;
            }
            logMessage(
                "  [ERROR] Gagal memindahkan file sementara ke tujuan akhir.",
            );
        } else {
            $reason = "";
            if ($isErrorContent) {
                $reason =
                    " (Konten berupa pesan error HTML/JSON, kemungkinan kuota limit)";
            } elseif ($isZip && !$zipValid) {
                $reason = " (Arsip ZIP korup atau bukan ZIP)";
            }

            logMessage(
                "  [GAGAL] HTTP Code: $httpCode | Size: $fileSize bytes$reason | Error: $curlErr",
            );
        }

        if (file_exists($tempPath)) {
            @unlink($tempPath);
        }
    }

    return false;
}

/**
 * Mengekstrak file dengan ekstensi tertentu dari arsip ZIP.
 */
function extractFromZip(
    string $zipPath,
    string $targetDir,
    string $targetExt = "BIN",
): bool {
    if (!class_exists("ZipArchive")) {
        logMessage(
            "  [ERROR] Ekstensi PHP ZipArchive tidak aktif. File ZIP tidak dapat diekstrak.",
        );
        return false;
    }

    $zip = new ZipArchive();
    if ($zip->open($zipPath) !== true) {
        logMessage("  [ERROR] Gagal membuka file ZIP: $zipPath.");
        return false;
    }

    $extractedCount = 0;
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $entryName = $zip->getNameIndex($i);
        $ext = strtoupper(pathinfo($entryName, PATHINFO_EXTENSION));

        if ($ext === strtoupper($targetExt)) {
            $baseName = basename($entryName);
            $outputPath =
                rtrim($targetDir, DIRECTORY_SEPARATOR) .
                DIRECTORY_SEPARATOR .
                $baseName;
            $tempOut = $outputPath . ".tmp";

            $inStream = $zip->getStream($entryName);
            if ($inStream !== false) {
                $outStream = fopen($tempOut, "wb");
                if ($outStream !== false) {
                    stream_copy_to_stream($inStream, $outStream);
                    fclose($outStream);
                    fclose($inStream);

                    if (file_exists($outputPath)) {
                        @unlink($outputPath);
                    }

                    if (@rename($tempOut, $outputPath)) {
                        $sizeMb = round(filesize($outputPath) / 1048576, 2);
                        logMessage(
                            "  [EKSTRAK SUKSES] $baseName diekstrak ke: $outputPath ($sizeMb MB)",
                        );
                        $extractedCount++;
                    } else {
                        logMessage(
                            "  [ERROR] Gagal memindahkan file hasil ekstrak: $tempOut",
                        );
                        @unlink($tempOut);
                    }
                } else {
                    fclose($inStream);
                    logMessage(
                        "  [ERROR] Gagal membuat file tujuan sementara: $tempOut",
                    );
                }
            }
        }
    }

    $zip->close();

    if ($extractedCount === 0) {
        logMessage(
            "  [WARNING] Tidak ditemukan file berekstensi .$targetExt di dalam ZIP.",
        );
        return false;
    }

    return true;
}

// =========================================================================
// EKSEKUSI UTAMA
// =========================================================================

// Reset isi file log lama di awal eksekusi agar tidak membengkak (Pilihan 1)
if (!empty($logFile)) {
    $logDir = dirname($logFile);
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    @file_put_contents($logFile, "");
}

logMessage("=== Memulai Pembaruan Database GeoIP & IP2Proxy ===");

if (!is_dir($storageDir)) {
    if (!mkdir($storageDir, 0755, true) && !is_dir($storageDir)) {
        logMessage("[FATAL] Gagal membuat direktori penyimpanan: $storageDir");
        exit(1);
    }
    logMessage("Direktori penyimpanan dibuat: $storageDir");
}

if (!is_writable($storageDir)) {
    logMessage(
        "[FATAL] Direktori penyimpanan tidak memiliki izin tulis (writable): $storageDir",
    );
    exit(1);
}

$hasError = false;

foreach ($databases as $name => $config) {
    logMessage("Memproses: $name");

    if (empty($config["urls"])) {
        $envHint = $config["env_key"] ?? "";
        $hintText =
            $envHint !== ""
                ? " (periksa environment variable / GitHub Secret: $envHint)"
                : "";
        logMessage("  [ERROR] Daftar URL/token untuk $name kosong$hintText.");
        $hasError = true;
        continue;
    }

    $destPath =
        rtrim($storageDir, DIRECTORY_SEPARATOR) .
        DIRECTORY_SEPARATOR .
        $config["filename"];
    $isZip = !empty($config["is_zip"]);
    $isTokenRotation = !empty($config["is_token_rotation"]);
    $autoExtract = $config["auto_extract"] ?? true;

    if (
        downloadWithFallback(
            $config["urls"],
            $destPath,
            $isZip,
            $isTokenRotation,
        )
    ) {
        if ($isZip && $autoExtract) {
            $ext = $config["extract_ext"] ?? "BIN";
            $extracted = extractFromZip($destPath, $storageDir, $ext);

            if ($extracted) {
                if (empty($config["keep_zip"])) {
                    @unlink($destPath);
                    logMessage(
                        "  [CLEANUP] File arsip {$config["filename"]} dihapus setelah ekstraksi.",
                    );
                }
            } else {
                logMessage("  [ERROR] Ekstraksi $name gagal.");
                $hasError = true;
            }
        }
    } else {
        logMessage(
            "  [ERROR] Gagal mengunduh $name setelah mencoba semua URL.",
        );
        $hasError = true;
    }
}

logMessage("=== Selesai ===");
exit($hasError ? 1 : 0);
