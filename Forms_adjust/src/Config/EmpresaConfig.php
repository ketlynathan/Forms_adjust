<?php

namespace Src\Config;

use Exception;

class EmpresaConfig
{
    private static function loadEnv(): void
    {
        $path = realpath(__DIR__ . '/../../.env');

        if (!$path) {
            throw new Exception('.env não encontrado.');
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        foreach ($lines as $line) {
            if (str_starts_with(trim($line), '#')) {
                continue;
            }

            if (!str_contains($line, '=')) {
                continue;
            }

            [$name, $value] = explode('=', $line, 2);

            $_ENV[trim($name)] = trim($value);
        }
    }

    public static function get(string $empresa): array
    {
        self::loadEnv();

        $empresa = strtolower(trim($empresa));

        $map = [
            'amazonet' => 'amazonet',
            'mania'    => 'mania',
        ];

        if (!isset($map[$empresa])) {
            throw new Exception('Empresa inválida.');
        }

        $prefix = $map[$empresa];

        $required = [
            "client_id_{$prefix}",
            "client_secret_{$prefix}",
            "username_{$prefix}",
            "password_{$prefix}"
        ];

        foreach ($required as $key) {
            if (empty($_ENV[$key])) {
                throw new Exception("Chave {$key} não definida no .env");
            }
        }

        return [
            'base_url'      => "https://api.{$prefix}.hubsoft.com.br",
            'client_id'     => $_ENV["client_id_{$prefix}"],
            'client_secret' => $_ENV["client_secret_{$prefix}"],
            'username'      => $_ENV["username_{$prefix}"],
            'password'      => $_ENV["password_{$prefix}"],
            'grant_type'    => 'password'
        ];
    }
}
