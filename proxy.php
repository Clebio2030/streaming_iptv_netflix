<?php
/**
 * CORS Proxy for Video Streaming
 * Allows HTTPS site to load HTTP video content
 */

// Set headers to allow CORS and video streaming
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: *');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Get the URL parameter
$url = isset($_GET['url']) ? $_GET['url'] : '';

if (empty($url)) {
    http_response_code(400);
    echo json_encode(['error' => 'URL parameter is required']);
    exit;
}

// Validate URL
if (!filter_var($url, FILTER_VALIDATE_URL)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid URL']);
    exit;
}

// Initialize cURL
$ch = curl_init();

// Extract domain from URL for Referer
$parsed_url = parse_url($url);
$base_url = $parsed_url['scheme'] . '://' . $parsed_url['host'];

// Prepare headers to bypass Cloudflare and antivirus blocking
$headers = array(
    'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
    'Accept: */*',
    'Accept-Language: en-US,en;q=0.9,pt-BR;q=0.8,pt;q=0.7',
    'Accept-Encoding: identity',
    'Connection: keep-alive',
    'Origin: ' . $base_url,
    'Referer: ' . $base_url . '/',
    'Sec-Fetch-Dest: video',
    'Sec-Fetch-Mode: no-cors',
    'Sec-Fetch-Site: cross-site',
    'Sec-Ch-Ua: "Not_A Brand";v="8", "Chromium";v="120", "Google Chrome";v="120"',
    'Sec-Ch-Ua-Mobile: ?0',
    'Sec-Ch-Ua-Platform: "Windows"'
);

// Handle Range requests for video seeking
if (isset($_SERVER['HTTP_RANGE'])) {
    $headers[] = 'Range: ' . $_SERVER['HTTP_RANGE'];
}

// Set cURL options
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, false);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_MAXREDIRS, 10);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 0);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
curl_setopt($ch, CURLOPT_ENCODING, '');

// Header callback to forward headers from source
curl_setopt($ch, CURLOPT_HEADERFUNCTION, function($curl, $header) {
    $len = strlen($header);
    $header = explode(':', $header, 2);
    
    if (count($header) < 2) {
        return $len;
    }
    
    $name = strtolower(trim($header[0]));
    $value = trim($header[1]);
    
    // Forward important headers
    if (in_array($name, ['content-type', 'content-length', 'content-range', 'accept-ranges', 'cache-control'])) {
        header("$name: $value");
    }
    
    return $len;
});

// Write callback to output data directly
curl_setopt($ch, CURLOPT_WRITEFUNCTION, function($curl, $data) {
    echo $data;
    flush();
    return strlen($data);
});

// Execute the request
$result = curl_exec($ch);

// Check for errors
if ($result === false) {
    $error = curl_error($ch);
    http_response_code(500);
    echo json_encode(['error' => 'Proxy error: ' . $error]);
}

// Get HTTP status code and forward it
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
if ($httpCode) {
    http_response_code($httpCode);
}

curl_close($ch);
?>
