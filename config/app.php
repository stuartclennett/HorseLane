<?php
declare(strict_types=1);

return [
    'environment' => 'production',
    'development_pages' => false,
    'private_root' => null,
    'hosts' => [
        'my.horselane.co.uk' => 'my',
        'app.horselane.co.uk' => 'app',
        'admin.horselane.co.uk' => 'admin',
        // Public transactional production hostname remains a product decision.
    ],
];
