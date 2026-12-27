<?php

declare(strict_types=1);

/**
 * Entry point root untuk server yang mengarahkan document root ke direktori utama (/).
 * Meneruskan seluruh permintaan ke front controller public/index.php.
 */
require __DIR__ . '/public/index.php';
