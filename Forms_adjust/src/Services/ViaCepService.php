<?php

namespace Src\Services;

use Src\Cache\Cache;
use Exception;

class ViaCepService
{
    public function buscar(string $cep): array
    {
        $cep = preg_replace('/\D/', '', $cep);

        if (strlen($cep) !== 8) {
            throw new Exception("CEP inválido.");
        }

        $cacheKey = "viacep_{$cep}";

        // 🔥 1️⃣ Verifica cache
        $cached = Cache::get($cacheKey);
        if ($cached) {
            return $cached;
        }

        // 🔥 2️⃣ Se não tiver cache, consulta API
        $url = "https://viacep.com.br/ws/{$cep}/json/";

        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($curl);

        if (curl_errno($curl)) {
            throw new Exception("Erro ao consultar ViaCEP: " . curl_error($curl));
        }

        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($httpCode !== 200) {
            throw new Exception("ViaCEP indisponível.");
        }

        $data = json_decode($response, true);

        if (!$data || isset($data['erro'])) {
            throw new Exception("CEP não encontrado.");
        }

        $result = [
            'cep'        => $data['cep'],
            'logradouro' => $data['logradouro'],
            'bairro'     => $data['bairro'],
            'cidade'     => $data['localidade'],
            'uf'         => $data['uf']
        ];

        // 🔥 3️⃣ Salva no cache por 24 horas
        Cache::set($cacheKey, $result, 86400);

        return $result;
    }
}
