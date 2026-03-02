<?php

namespace Src\Controllers;

use Src\Http\HubsoftClient;
use Src\Services\ViaCepService;
use Src\Services\CoberturaService;
use RuntimeException;

class ProspectController
{
    private HubsoftClient $client;
    private ViaCepService $viaCep;
    private string $empresa;

    public function __construct(string $empresa)
    {
        $this->empresa = strtolower(trim($empresa));
        $this->client  = new HubsoftClient($this->empresa);
        $this->viaCep  = new ViaCepService();
    }

    /* =========================================
       VENDEDORES
    ========================================== */

    public function vendedores(): array
    {
        return $this->client->request(
            '/api/v1/integracao/configuracao/vendedor'
        );
    }

    /* =========================================
       SERVIÇOS POR CEP
    ========================================== */

    public function servicos(string $cep): array
    {
        $cep = preg_replace('/\D/', '', $cep);

        if (strlen($cep) !== 8) {
            throw new RuntimeException('CEP inválido.');
        }

        $endereco = $this->viaCep->buscar($cep);

        CoberturaService::validar(
            $this->empresa,
            $endereco['uf'],
            $endereco['cidade']
        );

        return $this->client->request(
            "/api/v1/integracao/prospecto/create?cep={$cep}"
        );
    }

    /* =========================================
       CRIAR PROSPECT
    ========================================== */

    public function create(array $data): array
    {
        $payload = $this->normalizarPayload($data);

        // 🔹 Chamada única para criar prospecto
        $response = $this->client->request(
            '/api/v1/integracao/prospecto',
            'POST',
            $payload
        );

        // 🔹 Log detalhado do retorno da Hubsoft
        file_put_contents(__DIR__ . '/hubsoft_debug.json', json_encode($response, JSON_PRETTY_PRINT));

        // 🔎 Alguns padrões possíveis da Hubsoft
        if (isset($response['success']) && $response['success'] === false) {
            throw new RuntimeException(
                $response['msg'] ?? 'Erro ao criar prospecto.'
            );
        }

        // 🔹 Extraindo o ID de forma resiliente
        $id = $response['data']['id_prospecto']
            ?? $response['data']['id']
            ?? $response['id_prospecto']
            ?? $response['id']
            ?? null;

        if (!$id) {
            throw new RuntimeException(
                'ID do prospecto não retornado pela Hubsoft. Retorno completo: ' . json_encode($response)
            );
        }

        return [
            'id' => (int) $id
        ];
    }

    /* =========================================
       UPLOAD ARQUIVO
    ========================================== */

    public function uploadArquivo(int $id, array $file): array
    {
        if ($id <= 0) {
            throw new RuntimeException('ID inválido para upload.');
        }

        if (empty($file['tmp_name'])) {
            throw new RuntimeException('Arquivo inválido.');
        }

        return $this->client->uploadArquivo($id, $file);
    }

    /* =========================================
       NORMALIZA PAYLOAD
    ========================================== */

    private function normalizarPayload(array $data): array
    {
        return [
            'nome'             => trim($data['nome_razaosocial'] ?? ''),
            'cpf'              => preg_replace('/\D/', '', $data['cpf_cnpj'] ?? ''),
            'data_nascimento'  => $data['data_nascimento'] ?? null,
            'email'            => trim($data['email'] ?? ''),
            'rg'               => trim($data['rg'] ?? ''),
            'orgao'            => trim($data['rg_emissor'] ?? ''),
            'uf_rg'            => strtoupper($data['rg_uf'] ?? ''),
            'telefone1'        => preg_replace('/\D/', '', $data['telefone'] ?? ''),
            'telefone2'        => preg_replace('/\D/', '', $data['telefone_secundario'] ?? ''),
            'cep'              => preg_replace('/\D/', '', $data['cep'] ?? ''),
            'endereco'         => trim($data['endereco'] ?? ''),
            'numero'           => $data['numero'] ?? '',
            'bairro'           => trim($data['bairro'] ?? ''),
            'cidade'           => trim($data['cidade'] ?? ''),
            'uf'               => strtoupper($data['estado'] ?? ''),
            'plano'            => (int) ($data['servico']['id_servico'] ?? 0),
            'valor_plano'      => (float) ($data['servico']['valor'] ?? 0),
            'vendedor'         => (int) ($data['id_vendedor'] ?? 0),
            'observacoes'      => trim($data['observacao'] ?? ''),
            'tipo_pessoa'      => strtoupper($data['tipo_pessoa'] ?? 'F'), // F = pessoa física, J = jurídica
            'nacionalidade'    => trim($data['nacionalidade'] ?? 'brasileiro')
        ];
    }
}
