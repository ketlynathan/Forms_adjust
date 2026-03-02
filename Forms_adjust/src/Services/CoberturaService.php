<?php

namespace Src\Services;

use Exception;

class CoberturaService
{
    private static array $cobertura = [
        'amazonet' => [
            'AM' => [
                'MANAUS',
                'MANACAPURU',
                'PRESIDENTE FIGUEIREDO',
                'RIO PRETO DA EVA',
                'IRANDUBA',
                'PARINTINS',
                'ITACOATIARA'
            ],
            'PA' => [
                'SANTAREM',
                'ALENQUER',
                'MARABA',
                'PRAINHA',
                'MONTE ALEGRE',
                'OBIDOS',
                'ORIXIMINA',
                'BELTERRA',
                'MOJUI DOS CAMPOS',
                'ITAITUBA',
                'CURUA',
                'URUARA',
                'ALTER DO CHAO'
            ]
        ],
        'mania' => [
            'AM' => ['MANAUS', 'MANACAPURU'],
            'PA' => ['SANTAREM']
        ]
    ];

    public static function validar(string $empresa, string $uf, string $cidade): void
    {
        $empresa = strtolower(trim($empresa));
        $uf      = strtoupper(trim($uf));
        $cidade  = self::normalizar($cidade);

        if (!isset(self::$cobertura[$empresa])) {
            throw new Exception("Empresa inválida.");
        }

        if (!isset(self::$cobertura[$empresa][$uf])) {
            throw new Exception("Empresa não atende o estado {$uf}");
        }

        $listaNormalizada = array_map(
            fn($c) => self::normalizar($c),
            self::$cobertura[$empresa][$uf]
        );

        if (!in_array($cidade, $listaNormalizada, true)) {
            throw new Exception("Sem cobertura em {$cidade} - {$uf}");
        }
    }

    private static function normalizar(string $valor): string
    {
        $valor = strtoupper(trim($valor));

        // Remove acentos corretamente
        $valor = strtr($valor, [
            'Á' => 'A',
            'À' => 'A',
            'Â' => 'A',
            'Ã' => 'A',
            'Ä' => 'A',
            'É' => 'E',
            'È' => 'E',
            'Ê' => 'E',
            'Ë' => 'E',
            'Í' => 'I',
            'Ì' => 'I',
            'Î' => 'I',
            'Ï' => 'I',
            'Ó' => 'O',
            'Ò' => 'O',
            'Ô' => 'O',
            'Õ' => 'O',
            'Ö' => 'O',
            'Ú' => 'U',
            'Ù' => 'U',
            'Û' => 'U',
            'Ü' => 'U',
            'Ç' => 'C'
        ]);

        $valor = preg_replace('/[^A-Z\s]/', '', $valor);
        $valor = preg_replace('/\s+/', ' ', $valor);

        return trim($valor);
    }
}
