<?php
declare(strict_types=1);

namespace HorseLane\View;

use HorseLane\Support\Html;

final readonly class Components
{
    public function __construct(private Renderer $renderer) {}

    public function icon(string $name): string
    {
        if (!preg_match('/\A[a-z0-9-]+\z/D', $name)) {
            throw new \InvalidArgumentException('Invalid icon.');
        }
        return '<i class="bi bi-' . $name . '" aria-hidden="true"></i>';
    }

    public function status(string $label, string $tone = 'neutral'): string
    {
        $icon = match ($tone) { 'success' => 'check-circle', 'warning' => 'clock', 'danger' => 'slash-circle', 'info' => 'info-circle', default => 'archive' };
        $tone = in_array($tone, ['success', 'warning', 'danger', 'info'], true) ? $tone : 'neutral';
        return '<span class="hl-status hl-status-' . $tone . '">' . $this->icon($icon) . ' ' . Html::escape($label) . '</span>';
    }

    public function field(string $name, string $label, string $value, ?string $error = null, string $help = ''): string
    {
        return $this->renderer->render('components/field', compact('name', 'label', 'value', 'error', 'help'));
    }
}
