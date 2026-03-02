<?php

namespace Src\Http;

use Src\Config\EmpresaConfig;
use Src\Exceptions\ApiException;

class HubsoftClient
{
    private string $baseUrl;
    private array $credentials;

    private ?string $token = null;
    private ?int $tokenExpire = null;

    private int $timeout = 30;
    private int $connectTimeout = 10;
    private int $maxRetries = 2;

    public function __construct(string $empresa)
    {
        $config = EmpresaConfig::get($empresa);

        $this->baseUrl = $config['base_url'];

        $this->credentials = [
            'client_id' => $config['client_id'],
            'client_secret' => $config['client_secret'],
            'username' => $config['username'],
            'password' => $config['password'],
            'grant_type' => 'password'
        ];
    }

    /* =========================================
       TOKEN MANAGEMENT
    ========================================== */

    private function getToken(): string
    {
        if ($this->token && $this->tokenExpire > time()) {
            return $this->token;
        }

        $response = $this->rawRequest(
            '/oauth/token',
            'POST',
            http_build_query($this->credentials),
            ['Content-Type: application/x-www-form-urlencoded'],
            false
        );

        if (!isset($response['access_token'])) {
            throw new ApiException('Falha ao obter token.');
        }

        $this->token = $response['access_token'];
        $this->tokenExpire = time() + ($response['expires_in'] ?? 3600) - 60;

        return $this->token;
    }

    /* =========================================
       REQUEST PÚBLICO
    ========================================== */

    public function request(
        string $endpoint,
        string $method = 'GET',
        array $data = null
    ): array {

        $token = $this->getToken();

        return $this->rawRequest(
            $endpoint,
            $method,
            $data ? json_encode($data) : null,
            [
                "Authorization: Bearer {$token}",
                "Accept: application/json",
                "Content-Type: application/json"
            ],
            true
        );
    }

    /* =========================================
       REQUEST BASE COM RETRY
    ========================================== */

    private function rawRequest(
        string $endpoint,
        string $method,
        $body,
        array $headers,
        bool $retryAuth = true
    ): array {

        $url = $this->baseUrl . $endpoint;

        $attempt = 0;

        do {

            $attempt++;

            $curl = curl_init();

            curl_setopt_array($curl, [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => $this->connectTimeout,
                CURLOPT_TIMEOUT => $this->timeout,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_HTTPHEADER => $headers
            ]);

            if ($body) {
                curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
            }

            $response = curl_exec($curl);

            if (curl_errno($curl)) {

                $error = curl_error($curl);
                curl_close($curl);

                if ($attempt <= $this->maxRetries) {
                    sleep(1);
                    continue;
                }

                throw new ApiException("Erro de conexão: {$error}");
            }

            $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            curl_close($curl);

            $decoded = json_decode($response, true);

            /* ==============================
               REFRESH TOKEN AUTOMÁTICO
            =============================== */
            if ($httpCode === 401 && $retryAuth) {
                $this->token = null;
                $this->tokenExpire = null;
                return $this->request($endpoint, $method, json_decode($body, true));
            }

            if ($httpCode >= 500 && $attempt <= $this->maxRetries) {
                sleep(1);
                continue;
            }

            if ($httpCode < 200 || $httpCode >= 300) {
                throw new ApiException(
                    "Erro Hubsoft ({$httpCode})",
                    $httpCode,
                    $decoded
                );
            }

            return $decoded ?? [];
        } while ($attempt <= $this->maxRetries);

        throw new ApiException('Falha inesperada na requisição.');
    }

    /* =========================================
       UPLOAD MULTIPART
    ========================================== */

    public function uploadArquivo(int $idProspecto, array $file): array
    {
        $token = $this->getToken();

        $cfile = new \CURLFile(
            $file['tmp_name'],
            $file['type'] ?? 'application/octet-stream',
            $file['name']
        );

        return $this->rawRequest(
            '/api/v1/arquivo_upload',
            'POST',
            [
                'id_prospecto' => $idProspecto,
                'arquivo' => $cfile,
                'descricao' => $file['name']
            ],
            [
                "Authorization: Bearer {$token}",
                "Accept: application/json"
            ],
            true
        );
    }
}
