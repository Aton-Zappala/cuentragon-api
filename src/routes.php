<?php

declare(strict_types=1);

use App\Action\AddLevelAction;
use App\Action\AddUserAction;
use App\Action\GetLevelsAction;
use App\Action\SearchBooksAction;
use App\Action\TestAction;
use App\Action\UpdateLevelAction;
use Slim\App;

return function (App $app): void {
    $app->get('/test', TestAction::class);
    $app->post('/add_level', AddLevelAction::class);
    $app->post('/update_level', UpdateLevelAction::class);
    $app->get('/get_levels', GetLevelsAction::class);
    $app->post('/add_user', AddUserAction::class);
    $app->get('/search_books', SearchBooksAction::class);
};
