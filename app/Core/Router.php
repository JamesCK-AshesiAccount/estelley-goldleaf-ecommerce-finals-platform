<?php
declare(strict_types=1);
namespace App\Core;

/** I used AI explanations and suggestions to help with this part: explicit route map; URLs cannot select arbitrary PHP files. */
final class Router
{
    private array $routes = [];
    private array $signedPosts = [];

    // Only externally signed callbacks belong here. Normal forms always keep CSRF.
    public function signedPost(string $path, callable $handler): void
    {
        $this->add('POST', $path, $handler);
        $this->signedPosts[$path] = true;
    }

    public function add(string $method, string $path, callable $handler): void
    {
        $this->routes[$path][$method] = $handler;
    }

    private function error(string $heading,string $message): void { require dirname(__DIR__).'/Views/shared/error.php'; }

    public function dispatch(string $method, string $path): void
    {
        if (!isset($this->routes[$path])) {
            http_response_code(404);
            $this->error('Page not found.', 'The link may be out of date. Explore our care or return to your account.');
            return;
        }
        if (!isset($this->routes[$path][$method])) {
            http_response_code(405);
            header('Allow: ' . implode(', ', array_keys($this->routes[$path])));
            $this->error('Method not allowed.', 'Please use the buttons and forms on the website to complete this action.');
            return;
        }
        if (!in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)
            && !isset($this->signedPosts[$path]) && !Security::validCsrf($_POST['_token'] ?? null)) {
            http_response_code(403);
            $this->error('Your form expired. Reload the page and try again.', 'Your security session no longer matches this form. Open a fresh form before submitting. No action was completed.');
            return;
        }
        ($this->routes[$path][$method])();
    }
}
