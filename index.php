<?php

require_once __DIR__ . '/vendor/autoload.php';

$envFile = __DIR__ . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        $parts = explode('=', $line, 2);
        if (count($parts) === 2) {
            $key = trim($parts[0]);
            $value = trim($parts[1]);
            $value = trim($value, '"\'');
            $_ENV[$key] = $value;
            putenv("$key=$value");
        }
    }
}

\App\Middleware\CorsMiddleware::handle();

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = rtrim($uri, '/');
if ($uri === '') $uri = '/';

$method = $_SERVER['REQUEST_METHOD'];

$routes = require __DIR__ . '/routes/api.php';

$matchedRoute = null;
$params = [];

foreach ($routes as $route) {
    $pattern = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $route['path']);
    $pattern = '#^' . $pattern . '$#';
    if ($route['method'] === $method && preg_match($pattern, $uri, $matches)) {
        $matchedRoute = $route;
        foreach ($matches as $key => $value) {
            if (is_string($key)) {
                $params[$key] = $value;
            }
        }
        break;
    }
}

if (!$matchedRoute) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Route not found']);
    exit;
}

$controllerClass = $matchedRoute['controller'];
$action = $matchedRoute['action'];

if (!class_exists($controllerClass)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => "Controller not found"]);
    exit;
}

$controller = new $controllerClass();

try {
    $reflection = new ReflectionMethod($controller, $action);
    $args = [];
    foreach ($reflection->getParameters() as $param) {
        $paramName = $param->getName();
        if (isset($params[$paramName])) {
            $args[] = $params[$paramName];
        } elseif ($param->isDefaultValueAvailable()) {
            $args[] = $param->getDefaultValue();
        } else {
            $args[] = null;
        }
    }
    call_user_func_array([$controller, $action], $args);
} catch (\RuntimeException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} catch (\Throwable $e) {
    $debug = require __DIR__ . '/config/app.php';
    http_response_code(500);
    $response = ['success' => false, 'message' => 'Internal server error'];
    if ($debug['debug']) {
        $response['error'] = $e->getMessage();
        $response['file'] = $e->getFile();
        $response['line'] = $e->getLine();
    }
    echo json_encode($response);
}
