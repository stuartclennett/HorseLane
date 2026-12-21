<?php
declare(strict_types=1);

namespace HorseLane\View;

use RuntimeException;

final readonly class Renderer
{
    public function __construct(private string $root, private array $defaults = []) {}

    /** Request-scoped shared shell data; never retained across requests/accounts. */
    public function with(array $defaults):self { return new self($this->root,array_replace($this->defaults,$defaults)); }

    public function render(string $template, array $variables = []): string
    {
        if (!preg_match('/\A[a-z][a-z0-9\/-]*\z/D', $template)) {
            throw new RuntimeException('Invalid template.');
        }
        $file = $this->root . '/' . $template . '.php';
        if (!is_file($file)) {
            throw new RuntimeException('Template unavailable.');
        }
        $level = ob_get_level();
        ob_start();
        try {
            extract(array_replace($this->defaults,$variables), EXTR_SKIP);
            require $file;
            return (string) ob_get_clean();
        } catch (\Throwable $e) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
            throw $e;
        }
    }
}
