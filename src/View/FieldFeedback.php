<?php
declare(strict_types=1);
namespace HorseLane\View;

use HorseLane\Support\Html;

/** Shared server-rendered feedback; messages never contain submitted values. */
final class FieldFeedback
{
    public static function attributes(array $errors,string $key,string $id):string
    {
        return isset($errors[$key])?' aria-invalid="true" aria-describedby="'.Html::escape($id).'-error"':'';
    }
    public static function message(array $errors,string $key,string $id):string
    {
        return isset($errors[$key])?'<div class="invalid-feedback d-block" id="'.Html::escape($id).'-error">'.Html::escape($errors[$key]).'</div>':'';
    }
}
