<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
// Static route table. Controllers are resolved from the container by class name.
declare(strict_types=1);

use NullTack\Lab\Controllers\{DashboardController, ModuleController, TaskController,
    HintController, AssessmentController, PlaygroundController, ResetController};

/** @var \NullTack\Lab\Http\Router $router */
$router->add('GET',  '/', [DashboardController::class, 'index']);
$router->add('GET',  '/labs/{lab}', [ModuleController::class, 'show']);
$router->add('POST', '/labs/{lab}/tasks/{task}/submit', [TaskController::class, 'submit']);
$router->add('POST', '/labs/{lab}/tasks/{task}/hint',   [HintController::class, 'reveal']);
$router->add('POST', '/labs/{lab}/reset', [ResetController::class, 'module']);

$router->add('GET',  '/playground', [PlaygroundController::class, 'index']);

$router->add('GET',  '/assessment', [AssessmentController::class, 'index']);
$router->add('POST', '/assessment/start',  [AssessmentController::class, 'start']);
$router->add('POST', '/assessment/finish', [AssessmentController::class, 'finish']);
$router->add('GET',  '/assessment/result/{attempt:\d+}', [AssessmentController::class, 'result']);

$router->add('POST', '/progress/reset', [ResetController::class, 'all']);
