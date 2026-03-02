<?php

require __DIR__ . '/vendor/autoload.php';

use Src\Services\ViaCepService;

$via = new ViaCepService();

var_dump($via);

$url = "https://api.amazonet.hubsoft.com.br/oauth/token";

$ch = curl_init($url);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => 2,
]);

$response = curl_exec($ch);

if (curl_errno($ch)) {
    echo "❌ Erro cURL: " . curl_error($ch);
    curl_close($ch);
    exit;
}

$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

curl_close($ch);

echo "HTTP Code: {$httpCode}\n";

if ($httpCode > 0) {
    echo "✅ SSL OK e servidor respondeu.";
} else {
    echo "❌ Não houve resposta válida.";
}
