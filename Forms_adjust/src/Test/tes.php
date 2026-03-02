<?php

declare(strict_types=1);

ini_set('display_errors', '1');
error_reporting(E_ALL);
header('Content-Type: text/html; charset=utf-8');

require __DIR__ . '/../../vendor/autoload.php';

const BASE_API = 'http://localhost/public/api.php';

$empresas = [
    'mania'    => '69099239',
    'amazonet' => '69099239',
];

/*
|--------------------------------------------------------------------------
| Cliente HTTP
|--------------------------------------------------------------------------
*/
function chamarApi(string $empresa, string $acao, array $params = []): array
{
    $query = array_merge([
        'empresa' => $empresa,
        'acao'    => $acao,
    ], $params);

    $url = BASE_API . '?' . http_build_query($query);

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 20,
    ]);

    $response = curl_exec($ch);

    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);

        return [
            'ok'        => false,
            'http_code' => 0,
            'error'     => 'cURL error: ' . $error,
            'raw'       => null,
        ];
    }

    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $decoded = json_decode($response, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        return [
            'ok'        => false,
            'http_code' => $httpCode,
            'error'     => 'Resposta não é JSON válido',
            'raw'       => $response,
        ];
    }

    // Detecta sucesso padrão Hubsoft ou padrão interno
    $apiSuccess = false;

    if (isset($decoded['success'])) {
        $apiSuccess = (bool)$decoded['success'];
    }

    if (isset($decoded['status']) && $decoded['status'] === 'success') {
        $apiSuccess = true;
    }

    return [
        'ok'        => ($httpCode >= 200 && $httpCode < 300 && $apiSuccess),
        'http_code' => $httpCode,
        'data'      => $decoded,
        'raw'       => $response,
    ];
}

?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <title>Teste Multiempresa Hubsoft</title>
</head>

<body>

    <h1>Teste Multiempresa</h1>

    <?php foreach ($empresas as $empresa => $cep): ?>

        <?php
        $vendedoresResp = chamarApi($empresa, 'vendedores');
        $servicosResp   = chamarApi($empresa, 'servicos', ['cep' => $cep]);

        // Detecta estrutura flexível
        $vendedores =
            $vendedoresResp['data']['vendedores']
            ?? $vendedoresResp['data']['data']['vendedores']
            ?? [];

        $servicos =
            $servicosResp['data']['servicos']
            ?? $servicosResp['data']['data']['servicos']
            ?? [];
        ?>

        <hr>
        <h2>Empresa: <?= ucfirst($empresa) ?></h2>

        <h3>Status HTTP</h3>
        <p>Vendedores: <?= $vendedoresResp['http_code'] ?></p>
        <p>Serviços: <?= $servicosResp['http_code'] ?></p>

        <?php if (!$vendedoresResp['ok']): ?>
            <p style="color:red;"><strong>Erro vendedores:</strong> <?= $vendedoresResp['error'] ?? 'Erro desconhecido' ?></p>
            <pre><?= htmlspecialchars($vendedoresResp['raw'] ?? '') ?></pre>
        <?php endif; ?>

        <?php if (!$servicosResp['ok']): ?>
            <p style="color:red;"><strong>Erro serviços:</strong> <?= $servicosResp['error'] ?? 'Erro desconhecido' ?></p>
            <pre><?= htmlspecialchars($servicosResp['raw'] ?? '') ?></pre>
        <?php endif; ?>

        <h3>Vendedores</h3>
        <select>
            <option value="">Selecione o vendedor</option>
            <?php foreach ($vendedores as $v): ?>
                <option value="<?= $v['id'] ?? '' ?>">
                    <?= htmlspecialchars($v['name'] ?? $v['nome'] ?? 'Sem nome') ?>
                </option>
            <?php endforeach; ?>
        </select>

        <h3>Planos / Serviços</h3>
        <select>
            <option value="">Selecione o plano</option>
            <?php foreach ($servicos as $s): ?>
                <option value="<?= $s['id_servico'] ?? '' ?>">
                    <?= htmlspecialchars($s['descricao'] ?? 'Sem descrição') ?>
                    - R$ <?= number_format((float)($s['valor'] ?? 0), 2, ',', '.') ?>
                </option>
            <?php endforeach; ?>
        </select>

    <?php endforeach; ?>

</body>

</html>