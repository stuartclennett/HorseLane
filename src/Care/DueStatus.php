<?php
declare(strict_types=1);
namespace HorseLane\Care;

/** Date-only care is compared with the dashboard's local civil date, never UTC midnight. */
final class DueStatus
{
    public static function classify(array $due,string $today):?string
    {
        if(($due['status']??null)!=='open'){return null;}
        return $due['due_date']<$today?'overdue':($due['due_date']===$today?'today':'upcoming');
    }
}
