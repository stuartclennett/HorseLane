<?php
declare(strict_types=1);

namespace HorseLane\Support;

final class Validator
{
    public function referenceForm(array $input): array
    {
        $values = [];
        $errors = [];
        foreach (['facility', 'duration', 'notes'] as $key) {
            $values[$key] = isset($input[$key]) && is_string($input[$key]) ? trim($input[$key]) : '';
        }
        if ($values['facility'] === '' || mb_strlen($values['facility']) > 80) {
            $errors['facility'] = 'Enter an example facility name of 1–80 characters.';
        }
        if (!in_array($values['duration'], ['30', '60'], true)) {
            $errors['duration'] = 'Choose 30 or 60 minutes.';
        }
        if (mb_strlen($values['notes']) > 500) {
            $errors['notes'] = 'Keep the example note to 500 characters or fewer.';
        }
        return ['values' => $values, 'errors' => $errors];
    }
}
