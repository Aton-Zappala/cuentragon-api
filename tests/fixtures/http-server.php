<?php

// Servidor local para JsonHttpTest (php -S).

declare(strict_types=1);

switch (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)) {
    case '/echo':
        echo json_encode(['query' => $_GET, 'header' => $_SERVER['HTTP_X_TEST'] ?? null]);
        break;
    case '/error':
        http_response_code(429);
        echo '{"error": "cuota"}';
        break;
    case '/html':
        echo '<html>mantenimiento</html>';
        break;
}
