<?php
/**
 * GoogleDriveClient — integrasi Google Drive API v3 murni PHP + cURL,
 * TANPA Composer/SDK resmi Google.
 *
 * Mendukung DUA metode otentikasi:
 *
 * 1. OAuth 2.0 (akun Google pribadi/Gmail biasa) — DIREKOMENDASIKAN,
 *    bekerja untuk siapa saja tanpa perlu Google Workspace. Otentikasi
 *    "atas nama" akun Google yang sudah memberi izin sekali lewat
 *    browser (refresh token disimpan, dipakai berulang untuk minta
 *    access token baru tanpa perlu login ulang).
 *
 * 2. Service Account (server-to-server) — HANYA bekerja bila folder
 *    tujuan berada di Shared Drive Google Workspace (berbayar), karena
 *    Service Account tidak memiliki kuota penyimpanan sendiri di Drive
 *    pribadi biasa (error Google: "Service Accounts do not have
 *    storage quota").
 *
 * Referensi resmi:
 * https://developers.google.com/identity/protocols/oauth2/web-server
 * https://developers.google.com/identity/protocols/oauth2/service-account
 */
class GoogleDriveClient
{
    private string $authMode; // 'oauth' | 'service_account'
    private string $folderId;

    // Untuk mode Service Account
    private ?string $clientEmail = null;
    private ?string $privateKey = null;

    // Untuk mode OAuth
    private ?string $clientId = null;
    private ?string $clientSecret = null;
    private ?string $refreshToken = null;

    private ?string $accessToken = null;

    const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
    const USERINFO_URL = 'https://www.googleapis.com/oauth2/v2/userinfo';
    const UPLOAD_URL = 'https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart&fields=id,webViewLink';
    const API_BASE = 'https://www.googleapis.com/drive/v3/files';
    const SCOPE_DRIVE = 'https://www.googleapis.com/auth/drive.file';
    const SCOPE_USERINFO = 'https://www.googleapis.com/auth/userinfo.email';

    private function __construct()
    {
        if (!extension_loaded('curl')) {
            throw new Exception('Ekstensi PHP "curl" tidak aktif di server ini. Integrasi Google Drive membutuhkan ekstensi curl — hubungi penyedia hosting untuk mengaktifkannya.');
        }
        if (!extension_loaded('openssl')) {
            throw new Exception('Ekstensi PHP "openssl" tidak aktif di server ini.');
        }
    }

    /** Buat instance untuk mode OAuth (akun Google pribadi) */
    public static function withOAuth(string $clientId, string $clientSecret, string $refreshToken, string $folderId): self
    {
        $c = new self();
        $c->authMode = 'oauth';
        $c->clientId = $clientId;
        $c->clientSecret = $clientSecret;
        $c->refreshToken = $refreshToken;
        $c->folderId = $folderId;
        return $c;
    }

    /** Buat instance untuk mode Service Account (butuh Shared Drive Google Workspace) */
    public static function withServiceAccount(string $credentialJsonPath, string $folderId): self
    {
        if (!file_exists($credentialJsonPath)) {
            throw new Exception('File kredensial Google tidak ditemukan di server.');
        }
        $raw = file_get_contents($credentialJsonPath);
        if (str_starts_with(trim($raw), '<?php')) {
            $newlinePos = strpos($raw, "\n");
            $raw = $newlinePos !== false ? substr($raw, $newlinePos + 1) : '';
        }
        $json = json_decode($raw, true);
        if (!$json || empty($json['client_email']) || empty($json['private_key'])) {
            throw new Exception('File kredensial Google tidak valid (bukan format Service Account JSON yang benar).');
        }
        $c = new self();
        $c->authMode = 'service_account';
        $c->clientEmail = $json['client_email'];
        $c->privateKey = $json['private_key'];
        $c->folderId = $folderId;
        return $c;
    }

    /** Bangun URL consent OAuth untuk mengarahkan admin memberi izin lewat browser */
    public static function buildAuthUrl(string $clientId, string $redirectUri): string
    {
        $params = [
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => self::SCOPE_DRIVE . ' ' . self::SCOPE_USERINFO,
            'access_type' => 'offline', // wajib, supaya dapat refresh_token
            'prompt' => 'consent',      // paksa tampilkan consent screen, supaya refresh_token selalu dikirim
        ];
        return self::AUTH_URL . '?' . http_build_query($params);
    }

    /**
     * Tukar authorization code (dari redirect Google) menjadi access_token +
     * refresh_token. Dipanggil oleh pengaturan/gdrive_callback.php.
     * @return array{access_token: string, refresh_token: ?string, email: ?string}
     */
    public static function exchangeCodeForTokens(string $clientId, string $clientSecret, string $code, string $redirectUri): array
    {
        $ch = curl_init(self::TOKEN_URL);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'code' => $code,
                'grant_type' => 'authorization_code',
                'redirect_uri' => $redirectUri,
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($curlErr) throw new Exception('Gagal menghubungi Google (jaringan): ' . $curlErr);
        $data = json_decode($response, true);
        if ($httpCode !== 200 || empty($data['access_token'])) {
            $msg = $data['error_description'] ?? $data['error'] ?? "HTTP $httpCode";
            throw new Exception('Google menolak otorisasi: ' . $msg);
        }

        $email = null;
        $ch2 = curl_init(self::USERINFO_URL);
        curl_setopt_array($ch2, [
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $data['access_token']],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
        ]);
        $userResp = curl_exec($ch2);
        curl_close($ch2);
        $userData = json_decode($userResp, true);
        if ($userData && !empty($userData['email'])) $email = $userData['email'];

        return [
            'access_token' => $data['access_token'],
            'refresh_token' => $data['refresh_token'] ?? null,
            'email' => $email,
        ];
    }

    private function getAccessToken(): string
    {
        if ($this->accessToken) return $this->accessToken;
        return $this->authMode === 'oauth' ? $this->getAccessTokenOAuth() : $this->getAccessTokenServiceAccount();
    }

    private function getAccessTokenOAuth(): string
    {
        $ch = curl_init(self::TOKEN_URL);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'refresh_token' => $this->refreshToken,
                'grant_type' => 'refresh_token',
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($curlErr) throw new Exception('Gagal menghubungi Google (jaringan): ' . $curlErr);
        $data = json_decode($response, true);
        if ($httpCode !== 200 || empty($data['access_token'])) {
            if ($data && (isset($data['error_description']) || isset($data['error']))) {
                $msg = $data['error_description'] ?? $data['error'];
                if (($data['error'] ?? '') === 'invalid_grant') {
                    $msg .= ' — kemungkinan izin akses sudah dicabut. Silakan hubungkan ulang akun Google lewat menu Pengaturan Google Drive.';
                }
            } else {
                $msg = "HTTP $httpCode — " . substr(trim(strip_tags((string)$response)), 0, 200);
            }
            throw new Exception('Gagal memperbarui akses token Google: ' . $msg);
        }

        $this->accessToken = $data['access_token'];
        return $this->accessToken;
    }

    private function getAccessTokenServiceAccount(): string
    {
        $now = time();
        $header = $this->base64url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claim = $this->base64url(json_encode([
            'iss'   => $this->clientEmail,
            'scope' => self::SCOPE_DRIVE,
            'aud'   => self::TOKEN_URL,
            'exp'   => $now + 3600,
            'iat'   => $now,
        ]));
        $signatureInput = "$header.$claim";
        $signature = '';
        $ok = openssl_sign($signatureInput, $signature, $this->privateKey, 'SHA256');
        if (!$ok) throw new Exception('Gagal menandatangani JWT — pastikan ekstensi PHP OpenSSL aktif dan private key valid.');
        $jwt = $signatureInput . '.' . $this->base64url($signature);

        $ch = curl_init(self::TOKEN_URL);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($curlErr) throw new Exception('Gagal menghubungi Google (jaringan): ' . $curlErr);
        $data = json_decode($response, true);
        if ($httpCode !== 200 || empty($data['access_token'])) {
            if ($data && (isset($data['error_description']) || isset($data['error']))) {
                $msg = $data['error_description'] ?? $data['error'];
            } else {
                $msg = "HTTP $httpCode — " . substr(trim(strip_tags((string)$response)), 0, 200);
            }
            throw new Exception('Gagal otentikasi ke Google Drive: ' . $msg);
        }

        $this->accessToken = $data['access_token'];
        return $this->accessToken;
    }

    private function base64url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Upload file ke folder Google Drive yang dikonfigurasi.
     * @return array{id: string, link: string}
     */
    public function uploadFile(string $localFilePath, string $driveFileName, string $mimeType = 'application/octet-stream'): array
    {
        if (!file_exists($localFilePath)) {
            throw new Exception('File lokal tidak ditemukan untuk di-upload ke Drive.');
        }
        $token = $this->getAccessToken();

        $metadata = json_encode(['name' => $driveFileName, 'parents' => [$this->folderId]]);
        $fileContent = file_get_contents($localFilePath);
        $boundary = 'sim_surat_' . uniqid();

        $body = "--$boundary\r\n"
            . "Content-Type: application/json; charset=UTF-8\r\n\r\n"
            . $metadata . "\r\n"
            . "--$boundary\r\n"
            . "Content-Type: $mimeType\r\n\r\n"
            . $fileContent . "\r\n"
            . "--$boundary--";

        $ch = curl_init(self::UPLOAD_URL);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer $token",
                "Content-Type: multipart/related; boundary=$boundary",
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 60,
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($curlErr) throw new Exception('Gagal upload ke Google Drive (jaringan): ' . $curlErr);
        $data = json_decode($response, true);
        if ($httpCode !== 200 || empty($data['id'])) {
            if ($data && isset($data['error']['message'])) {
                $msg = $data['error']['message'];
                if (str_contains($msg, 'storage quota')) {
                    $msg .= ' — folder tujuan harus berada di Shared Drive Google Workspace bila memakai Service Account. Gunakan metode OAuth (akun Google pribadi) sebagai alternatif yang bekerja untuk semua jenis akun.';
                }
            } else {
                $msg = "HTTP $httpCode — " . substr(trim(strip_tags((string)$response)), 0, 200);
            }
            throw new Exception('Google Drive menolak upload: ' . $msg);
        }

        return [
            'id' => $data['id'],
            'link' => $data['webViewLink'] ?? ('https://drive.google.com/file/d/' . $data['id'] . '/view'),
        ];
    }

    /** Hapus file dari Google Drive berdasarkan ID (best-effort) */
    public function deleteFile(string $fileId): bool
    {
        $token = $this->getAccessToken();
        $ch = curl_init(self::API_BASE . '/' . $fileId);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => 'DELETE',
            CURLOPT_HTTPHEADER => ["Authorization: Bearer $token"],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
        ]);
        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return $httpCode === 204 || $httpCode === 200;
    }

    /** Uji koneksi: pastikan kredensial/token valid & bisa dapat access token */
    public function testConnection(): bool
    {
        $this->getAccessToken();
        return true;
    }
}

