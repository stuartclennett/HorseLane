<?php
declare(strict_types=1);

final class LegacyUatGuard
{
    public static function check(string $privateRoot):void
    {
        if(is_file($privateRoot.'/avondale/active.private.json')||is_file($privateRoot.'/avondale/dataset.private.json')){throw new RuntimeException('Legacy additive UAT preparation is retired. Use bin/reset-avondale.php and the private Avondale reference.');}
    }
}
