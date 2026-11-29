<?php

declare(strict_types=1);

namespace App\Action;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

trait JsonActionTrait
{
    /** Lee el body como JSON; si no lo es, usa el body parseado (form-data). */
    private function body(Request $request): array
    {
        $data = json_decode((string) $request->getBody(), true);

        return is_array($data) ? $data : (array) ($request->getParsedBody() ?? []);
    }

    private function json(Response $response, array $payload, int $status = 200): Response
    {
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus($status);
    }
}
