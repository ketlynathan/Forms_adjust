<?php

namespace Src\Cache;

class Cache
{
    private static string $path = __DIR__ . '/../../storage/cache/';

    public static function get(string $key): mixed
    {
        $file = self::$path . md5($key) . '.cache';

        if (!file_exists($file)) {
            return null;
        }

        $data = unserialize(file_get_contents($file));

        if ($data['expires'] < time()) {
            unlink($file);
            return null;
        }

        return $data['value'];
    }

    public static function set(string $key, mixed $value, int $ttl = 3600): void
    {
        if (!is_dir(self::$path)) {
            mkdir(self::$path, 0777, true);
        }

        $file = self::$path . md5($key) . '.cache';

        $data = [
            'expires' => time() + $ttl,
            'value'   => $value,
        ];

        file_put_contents($file, serialize($data));
    }
}
