<?php

namespace Mmerlijn\Filebox\Support;

use InvalidArgumentException;

class PathNormalizer
{
    public static function relative(string $path): string
    {
        if (str_contains($path, "\0")) {
            throw new InvalidArgumentException('Het pad bevat ongeldige tekens.');
        }

        $path = str_replace('\\', '/', $path);

        if (str_starts_with($path, '/') || preg_match('/^[a-zA-Z]:/', $path)) {
            throw new InvalidArgumentException('Dit pad is niet toegestaan.');
        }

        $segments = [];

        foreach (explode('/', $path) as $segment) {
            if ($segment === '..') {
                throw new InvalidArgumentException('Dit pad is niet toegestaan.');
            }

            if ($segment !== '' && $segment !== '.') {
                $segments[] = $segment;
            }
        }

        return implode('/', $segments);
    }

    public static function filename(string $filename): string
    {
        if (str_contains($filename, "\0")) {
            throw new InvalidArgumentException('De bestandsnaam bevat ongeldige tekens.');
        }

        $filename = str_replace('\\', '/', $filename);
        $filename = basename($filename);
        $filename = preg_replace('/[\x00-\x1F\x7F<>:"|?*\/\\\\]+/u', '-', $filename) ?? '';
        $filename = trim($filename, " .\t\n\r\0\x0B");

        if ($filename === '' || $filename === '.' || $filename === '..') {
            $filename = 'bestand';
        }

        if (strlen($filename) > 240) {
            $filename = function_exists('mb_strcut')
                ? mb_strcut($filename, 0, 240, 'UTF-8')
                : substr($filename, 0, 240);
        }

        return $filename;
    }
}
