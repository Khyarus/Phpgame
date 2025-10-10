<?php
namespace Http;

final class Router {
  private array $routes = [];
  public function post(string $path, callable|array $handler): void {
    $this->routes['POST'][$path] = $handler;
  }
  public function dispatch(string $method, string $uri): void {
    $path = parse_url($uri, PHP_URL_PATH) ?? '/';
    $handler = $this->routes[$method][$path] ?? null;
    if (!$handler) {
      http_response_code(404);
      echo json_encode(['ok'=>false,'error'=>'route_not_found']);
      return;
    }
    $body = json_decode(file_get_contents('php://input') ?: '[]', true) ?? [];
    if (is_array($handler)) {
      [$class, $methodName] = $handler;
      $instance = new $class();
      echo json_encode($instance->$methodName($body));
    } else {
      echo json_encode($handler($body));
    }
  }
}
