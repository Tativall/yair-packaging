<?php
function r2ConfigStatus(): array {
    $keys = ['R2_ACCOUNT_ID', 'R2_ACCESS_KEY_ID', 'R2_SECRET_ACCESS_KEY', 'R2_BUCKET', 'R2_PUBLIC_URL'];
    $status = [];
    foreach ($keys as $k) {
        $status[$k] = !empty(getenv($k));
    }
    return $status;
}

function r2Url(?string $path): string {
    if (!$path) return '';
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) return $path;
    $pub = rtrim(getenv('R2_PUBLIC_URL') ?: '', '/');
    return $pub ? "{$pub}/" . ltrim($path, '/') : $path;
}

function r2SignRequest(string $method, string $key, string $body = '', string $mimeType = 'application/octet-stream'): array {
    $accountId = getenv('R2_ACCOUNT_ID');
    $accessKey = getenv('R2_ACCESS_KEY_ID');
    $secretKey = getenv('R2_SECRET_ACCESS_KEY');
    $bucket    = getenv('R2_BUCKET');
    if (!$accountId || !$accessKey || !$secretKey || !$bucket) {
        return ['ok' => false, 'error' => 'Faltan variables R2_* en Render'];
    }

    $host = "{$accountId}.r2.cloudflarestorage.com";
    $endpoint = "https://{$host}/{$bucket}/{$key}";
    $amzDate = gmdate('Ymd\THis\Z');
    $dateStamp = gmdate('Ymd');
    $payloadHash = hash('sha256', $body);

    $canonicalHeaders = "host:{$host}\nx-amz-content-sha256:{$payloadHash}\nx-amz-date:{$amzDate}\n";
    $signedHeaders = "host;x-amz-content-sha256;x-amz-date";
    $canonicalRequest = "{$method}\n/{$bucket}/{$key}\n\n{$canonicalHeaders}\n{$signedHeaders}\n{$payloadHash}";

    $scope = "{$dateStamp}/auto/s3/aws4_request";
    $stringToSign = "AWS4-HMAC-SHA256\n{$amzDate}\n{$scope}\n" . hash('sha256', $canonicalRequest);

    $kDate     = hash_hmac('sha256', $dateStamp, "AWS4{$secretKey}", true);
    $kRegion   = hash_hmac('sha256', 'auto', $kDate, true);
    $kService  = hash_hmac('sha256', 's3', $kRegion, true);
    $kSigning  = hash_hmac('sha256', 'aws4_request', $kService, true);
    $signature = hash_hmac('sha256', $stringToSign, $kSigning);
    $auth = "AWS4-HMAC-SHA256 Credential={$accessKey}/{$scope}, SignedHeaders={$signedHeaders}, Signature={$signature}";

    $headers = [
        "Authorization: {$auth}",
        "x-amz-content-sha256: {$payloadHash}",
        "x-amz-date: {$amzDate}",
    ];
    if ($method === 'PUT') $headers[] = "Content-Type: {$mimeType}";

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => $headers,
    ]);
    if ($method === 'PUT') curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($code >= 200 && $code < 300) return ['ok' => true, 'code' => $code];
    return ['ok' => false, 'code' => $code, 'error' => $curlErr ?: "HTTP {$code}: " . substr((string)$resp, 0, 150)];
}

function uploadToR2(string $tmpPath, string $mimeType, string $prefix = 'img'): array {
    $ext = match ($mimeType) {
        'image/png'  => 'png',
        'image/webp' => 'webp',
        default      => 'jpg',
    };
    $key = $prefix . '/' . date('Y/m/') . bin2hex(random_bytes(8)) . '.' . $ext;
    $body = file_get_contents($tmpPath);
    if ($body === false) return ['ok' => false, 'error' => 'No se pudo leer el archivo temporal'];

    $res = r2SignRequest('PUT', $key, $body, $mimeType);
    if (!$res['ok']) return $res;
    return ['ok' => true, 'key' => $key, 'url' => r2Url($key)];
}

function deleteFromR2(?string $key): bool {
    if (!$key || str_starts_with($key, 'http')) return false;
    $res = r2SignRequest('DELETE', ltrim($key, '/'));
    return $res['ok'];
}
