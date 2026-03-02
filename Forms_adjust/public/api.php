<?php

declare(strict_types=1);

use Src\Controllers\ProspectController;
use Src\Exceptions\ApiException;

require_once __DIR__ . '/../vendor/autoload.php';

header('Content-Type: application/json; charset=utf-8');

try {

    $empresa = isset($_GET['empresa']) ? trim($_GET['empresa']) : null;
    $acao    = isset($_GET['acao']) ? trim($_GET['acao']) : null;

    if (!$empresa || !$acao) {
        throw new InvalidArgumentException('Parâmetros inválidos.');
    }

    $controller = new ProspectController($empresa);

    switch ($acao) {

        /* ===============================
           LISTAR VENDEDORES
        =============================== */
        case 'vendedores':

            if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
                throw new InvalidArgumentException('Método não permitido.');
            }

            $result = $controller->vendedores();
            break;


        /* ===============================
           LISTAR SERVIÇOS POR CEP
        =============================== */
        case 'servicos':

            if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
                throw new InvalidArgumentException('Método não permitido.');
            }

            $cep = $_GET['cep'] ?? null;

            if (!$cep) {
                throw new InvalidArgumentException('CEP não informado.');
            }

            $result = $controller->servicos($cep);
            break;


        /* ===============================
           CRIAR PROSPECT
        =============================== */
        case 'createProspect':

            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new InvalidArgumentException('Método não permitido.');
            }

            $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
            $input = [];

            if (str_contains($contentType, 'application/json')) {

                $raw = file_get_contents('php://input');
                $input = json_decode($raw, true);

                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new InvalidArgumentException('JSON inválido.');
                }
            } else {
                $input = $_POST ?? [];
            }

            if (empty($input)) {
                throw new InvalidArgumentException('Dados inválidos. Nenhum dado recebido.');
            }

            $result = $controller->create($input);

            /* ===============================
               UPLOAD ARQUIVOS
            =============================== */
            if (!empty($result['id']) && !empty($_FILES)) {

                foreach ($_FILES as $file) {

                    if (
                        isset($file['tmp_name']) &&
                        is_uploaded_file($file['tmp_name'])
                    ) {
                        $controller->uploadArquivo(
                            (int)$result['id'],
                            $file
                        );
                    }
                }
            }

            break;


        default:
            throw new InvalidArgumentException('Ação inválida.');
    }

    echo json_encode([
        'success' => true,
        'data'    => $result
    ], JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $e) {

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
        'file'    => $e->getFile(),
        'line'    => $e->getLine()
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'error'   => 'Erro interno no servidor.'
    ], JSON_UNESCAPED_UNICODE);
}
