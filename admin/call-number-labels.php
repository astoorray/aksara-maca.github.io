<?php
declare(strict_types=1);
require dirname(__DIR__) . "/app/bootstrap.php";
(new App\Controllers\Admin\BookLabelController())->handle('call-numbers');
