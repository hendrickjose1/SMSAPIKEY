<?php
// /home/hentech.cl/m2m.hentech.cl/test_m2m_endpoints.php

$apiKey = '7692daad-5156-4b3c-9af8-b0e6b15dbf14';
$baseUrl = 'https://m2mcenter.app/apiclient/v1/';

echo "<h2>Explorando API M2M Center</h2>";

// Endpoints posibles según documentación típica de APIs M2M
$possibleEndpoints = [
    'chips',
    'sims',
    'devices',
    'lines',
    'cards',
    'status',
    'usage',
    'balance',
    'test',
    'help',
    'info',
    'ping',
    'health'
];

foreach ($possibleEndpoints as $endpoint) {
    $url = $baseUrl . $endpoint;

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'X-API-Key: ' . $apiKey,
            'Accept: application/json'
        ],
        CURLOPT_TIMEOUT => 5,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_HEADER => true
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $headers = substr($response, 0, $headerSize);
    $body = substr($response, $headerSize);

    curl_close($ch);

    echo "<div style='margin: 10px 0; padding: 10px; border: 1px solid #ccc;'>";
    echo "<strong>Endpoint: {$endpoint}</strong><br>";
    echo "URL: <a href='{$url}' target='_blank'>{$url}</a><br>";
    echo "HTTP Code: <span style='color: " . ($httpCode == 200 ? 'green' : 'red') . ";'>{$httpCode}</span><br>";

    if ($httpCode == 200) {
        $data = json_decode($body, true);
        if ($data) {
            echo "Respuesta: <pre style='background: #f5f5f5; padding: 5px;'>";
            print_r($data);
            echo "</pre>";
        } else {
            echo "Respuesta: <pre>{$body}</pre>";
        }
    }
    echo "</div>";
}

// También probar con método GET directo a la raíz
echo "<h3>Probando raíz de la API:</h3>";
$ch = curl_init($baseUrl);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['X-API-Key: ' . $apiKey],
    CURLOPT_TIMEOUT => 5
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Code: {$httpCode}<br>";
echo "Respuesta: <pre>" . htmlspecialchars($response) . "</pre>";
?>