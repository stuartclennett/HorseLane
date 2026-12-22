<?php
declare(strict_types=1);
namespace HorseLane\Identity;

/** Stable account preference keys; never a submitted stylesheet or CSS value. */
final class ThemePreference
{
    public const DEFAULT='oak-gold';
    public const THEMES=['original'=>'Original','meadow'=>'Meadow','saddle'=>'Saddle','pine'=>'Pine','oak-gold'=>'Oak & Gold'];
    public static function resolve(mixed $value):string
    {return is_string($value)&&isset(self::THEMES[$value])?$value:self::DEFAULT;}
    public static function validate(mixed $value):string
    {if(!is_string($value)||!isset(self::THEMES[$value])){throw new \HorseLane\Http\FormError('theme','Choose one of the listed themes.');}return $value;}
}
