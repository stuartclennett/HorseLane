<?php
declare(strict_types=1);
namespace HorseLane\View;

use HorseLane\Support\Html;

/** Shared server-rendered feedback; messages never contain submitted values. */
final class FieldFeedback
{
    /** One summary item per problem; only known visible controls receive links. */
    public static function summary(?string $error,array $errors,array $targets=[]):string
    {
        $problems=[];
        foreach($errors as $key=>$message){if(!isset($problems[$message])||isset($targets[$key])){$problems[$message]=$targets[$key]??null;}}
        if($error!==null&&$error!==''&&!array_key_exists($error,$problems)){$problems=[$error=>null]+$problems;}
        if(!$problems){return '';}
        $html='<div class="alert alert-danger" role="alert" tabindex="-1" data-error-summary><h2 class="h5">Please check the following</h2><ul class="mb-0">';
        foreach($problems as $message=>$id){$text=Html::escape($message);$html.='<li>'.($id!==null?'<a href="#'.Html::escape($id).'">'.$text.'</a>':$text).'</li>';}
        return $html.'</ul></div>';
    }
    public static function attributes(array $errors,string $key,string $id):string
    {
        return isset($errors[$key])?' aria-invalid="true" aria-describedby="'.Html::escape($id).'-error"':'';
    }
    public static function message(array $errors,string $key,string $id):string
    {
        return isset($errors[$key])?'<div class="invalid-feedback d-block" id="'.Html::escape($id).'-error">'.Html::escape($errors[$key]).'</div>':'';
    }
}
