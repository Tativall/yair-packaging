<?php
function uploadToR2(string $tmpPath, string $mimeType, string $prefix = 'img'): ?string {
    $accountId = getenv('R2_ACCOUNT_ID');
    $accessKey = getenv('R2_ACCESS_KEY_ID');
    $secretKey = getenv('R2_SECRET_ACCESS_KEY');
    $bucket    = getenv('R2_BUCKET');
    $publicUrl = rtrim(getenv('R2_PUBLIC_URL') ?: '', '/');

    if (!$accountId || !$accessKey || !$secretKey || !$bucket || !$publicUrl) {
        return null;
    }

    $ext = match ($mimeType) {
        'image/png'  => 'png',
        'image/webp' => 'webp',
        default      => 'jpg',
    };
    $key = $prefix . '/' . date('Y/m/') . bin2hex(random_bytes(8)) . '.' . $ext;
    $host = "{$accountId}.r2.cloudflarestorage.com";
    $endpoint = "https://{$host}/{$bucket}/{$key}";

    $body = file_get_contents($tmpPath);
    if ($body === false) return null;

    $amzDate = gmdate('Ymd\THis\Z');
    $dateStamp = gmdate('Ymd');
    $payloadHash = hash('sha256', $body);

    $canonicalHeaders = "host:{$host}\nx-amz-content-sha256:{$payloadHash}\nx-amz-date:{$amzDate}\n";
    $signedHeaders = "host;x-amz-content-sha256;x-amz-date";
    $canonicalRequest = "PUT\n/{$bucket}/{$key}\n\n{$canonicalHeaders}\n{$signedHeaders}\n{$payloadHash}";

    $scope = "{$dateStamp}/auto/s3/aws4_request";
    $stringToSign = "AWS4-HMAC-SHA256\n{$amzDate}\n{$scope}\n" . hash('sha256', $canonicalRequest);

    $kDate    = hash_hmac('sha256', $dateStamp, "AWS4{$secretKey}", true);
    $kRegion  = hash_hmac('sha256', 'auto', $kDate, true);
    $kService = hash_hmac('sha256', 's3', $kRegion, true);
    $kSigning = hash_hmac('sha256', 'aws4_request', $kService, true);
    $signature = hash_hmac('sha256', $stringToSign, $kSigning);

    $auth = "AWS4-HMAC-SHA256 Credential={$accessKey}/{$scope}, SignedHeaders={$signedHeaders}, Signature={$signature}";

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => 'PUT',
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            "Authorization: {$auth}",
            "Content-Type: {$mimeType}",
            "x-amz-content-sha256: {$payloadHash}",
            "x-amz-date: {$amzDate}",
        ],
    ]);
    curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return ($code >= 200 && $code < 300) ? "{$publicUrl}/{$key}" : null;
}
