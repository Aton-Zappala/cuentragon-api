<?php

declare(strict_types=1);

namespace App\Books;

use RuntimeException;

final class JsonHttp
{
    private const TIMEOUT_SECONDS = 5;

    /**
     * @param array<string, string|int> $query
     * @param list<string> $headers
     * @throws RuntimeException Si hay error de red, el estado no es 200 o la respuesta no es JSON.
     */
    public static function get(string $url, array $query, array $headers = []): array
    {
        $curl = curl_init($url . '?' . http_build_query($query));
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => self::TIMEOUT_SECONDS,
            CURLOPT_HTTPHEADER => ['Accept: application/json', ...$headers],
        ]);

        $body = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

        if ($body === false) {
            throw new RuntimeException('Error de red: ' . curl_error($curl));
        }
        if ($status !== 200) {
            throw new RuntimeException("Respuesta HTTP {$status}");
        }

        $data = json_decode($body, true);
        if (!is_array($data)) {
            throw new RuntimeException('La respuesta no es JSON válido');
        }

        return $data;
    }
}
