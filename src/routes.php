<?php

declare(strict_types=1);

use App\Action\AddLevelAction;
use App\Action\TestAction;
use Slim\App;

return function (App $app): void {
    $app->get('/test', TestAction::class);
    $app->post('/add_level', AddLevelAction::class);
};
