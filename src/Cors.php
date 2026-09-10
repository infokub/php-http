<?php

declare(strict_types=1);

namespace Infokub\Http;

final class Cors
{
    private static array $headers = [];

    private function __construct()
    {
    }

    public static function allowOrigin(string $origin): void
    {
        self::$headers['Access-Control-Allow-Origin'] = $origin;
    }

    public static function allowMethods(array $methods): void
    {
        self::$headers['Access-Control-Allow-Methods'] = implode(
            ', ',
            $methods,
        );
    }

    public static function allowHeaders(array $headers): void
    {
        self::$headers['Access-Control-Allow-Headers'] = implode(
            ', ',
            $headers,
        );
    }

    public static function allowStandard(string $origin): void
    {
        self::allowOrigin($origin);

        self::allowMethods([
            'GET',
            'POST',
            'PUT',
            'PATCH',
            'DELETE',
            'OPTIONS',
        ]);

        self::allowHeaders([
            'Content-Type',
            'Authorization',
        ]);

        self::send();
    }

    public static function send(): void
    {
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'OPTIONS') {
            return;
        }

        foreach (self::$headers as $name => $value) {
            header(sprintf('%s: %s', $name, $value));
        }

        http_response_code(204);

        exit;
    }
}