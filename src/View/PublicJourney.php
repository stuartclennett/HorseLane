<?php
declare(strict_types=1);
namespace HorseLane\View;

/** Progress describes the current page, never a booking commitment or authorisation. */
final class PublicJourney
{
    public static function step(string $mode):int
    {return match($mode){'guest','verify'=>2,'review'=>3,'detail','edit'=>4,default=>1};}
    public static function bookingAction(array $quote):string
    {return match($quote['approval_mode']??'none'){'none'=>'Confirm booking','all'=>'Request booking',default=>'Submit booking'};}
}
