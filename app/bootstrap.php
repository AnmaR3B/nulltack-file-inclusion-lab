<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab;

use NullTack\Lab\Support\{Container, Paths, Session};
use NullTack\Lab\Http\{Router, Kernel};
use NullTack\Lab\Services\{View, ModuleCatalog, ProgressService, MarkdownRenderer, ContentRepository, AnswerValidator, HintService, AssessmentService};
use NullTack\Lab\Repositories\{Database, ProfileRepository};
use NullTack\Lab\Controllers\{DashboardController, ModuleController, TaskController, HintController, AssessmentController, PlaygroundController, ResetController};
use NullTack\Lab\Middleware\{LocalhostOnly, SecurityHeaders, StartSession, VerifyCsrf};

// --- PSR-4 autoloader (no Composer needed at runtime) ---
\spl_autoload_register(static function (string $class): void {
    $prefix = 'NullTack\\Lab\\';
    if (!\str_starts_with($class, $prefix)) {
        return;
    }
    $rel = \substr($class, \strlen($prefix));
    $file = \dirname(__DIR__) . '/app/' . \str_replace('\\', '/', $rel) . '.php';
    if (\is_file($file)) {
        require $file;
    }
});

require __DIR__ . '/Support/Html.php'; // defines e()/attr() helpers eagerly

\error_reporting(\E_ALL);
\ini_set('display_errors', '0');
\ini_set('log_errors', '1');
\ini_set('error_log', Paths::storage('logs/php_error.log'));

// --- URL helper: returns the configured base path for subfolder deployments ---
/** @var string|null cached base path */
$_basePath = null;
function base(string $path = ''): string
{
    global $_basePath;
    if ($_basePath === null) {
        $cfg = require Paths::root('config/app.php');
        $_basePath = \rtrim($cfg['base_path'] ?? '', '/');
    }
    if ($path === '') {
        return $_basePath ?: '/';
    }
    return $_basePath . '/' . \ltrim($path, '/');
}

/** @return array{container:Container,kernel:Kernel} */
function build(): array
{
    $config = [
        'app'      => require Paths::root('config/app.php'),
        'database' => require Paths::root('config/database.php'),
        'modules'  => require Paths::root('config/modules.php'),
    ];

    $c = new Container();
    $c->value('config', $config);

    $c->set(Database::class, fn() => new Database($config['database']));
    $c->set(ProfileRepository::class, fn($c) => new ProfileRepository($c->get(Database::class)));
    $c->set(ModuleCatalog::class, fn() => new ModuleCatalog($config['modules']));
    $c->set(ProgressService::class, fn($c) => new ProgressService($c->get(Database::class), $c->get(ModuleCatalog::class)));
    $c->set(MarkdownRenderer::class, fn() => new MarkdownRenderer());
    $c->set(ContentRepository::class, fn() => new ContentRepository());
    $c->set(Session::class, fn($c) => new Session($c->get(ProfileRepository::class), $config['app']['default_profile']));
    $c->set('view', fn() => new View(['app' => $config['app']]));
    $c->set(View::class, fn($c) => $c->get('view'));

    $c->set(DashboardController::class, fn($c) => new DashboardController(
        $c->get('view'), $c->get(ModuleCatalog::class), $c->get(ProgressService::class), $c->get(Session::class)));
    $c->set(ModuleController::class, fn($c) => new ModuleController(
        $c->get('view'), $c->get(ModuleCatalog::class), $c->get(ProgressService::class),
        $c->get(MarkdownRenderer::class), $c->get(ContentRepository::class), $c->get(Session::class)));
    $c->set(AnswerValidator::class, fn($c) => new AnswerValidator(
        $c->get(Database::class), $c->get(ModuleCatalog::class), $config['app']));
    $c->set(HintService::class, fn($c) => new HintService($c->get(Database::class), $c->get(ModuleCatalog::class)));
    $c->set(TaskController::class, fn($c) => new TaskController(
        $c->get(AnswerValidator::class), $c->get(Session::class), $c->get('view')));
    $c->set(HintController::class, fn($c) => new HintController(
        $c->get(HintService::class), $c->get(Session::class), $c->get('view')));
    $c->set(AssessmentService::class, fn($c) => new AssessmentService($c->get(Database::class)));
    $c->set(AssessmentController::class, fn($c) => new AssessmentController(
        $c->get(AssessmentService::class), $c->get(ModuleCatalog::class),
        $c->get(ProgressService::class), $c->get(Session::class), $c->get('view')));
    $c->set(PlaygroundController::class, fn($c) => new PlaygroundController(
        $c->get('view'), $c->get(ModuleCatalog::class), $c->get(ProgressService::class),
        $c->get(MarkdownRenderer::class), $c->get(ContentRepository::class), $c->get(Session::class)));
    $c->set(ResetController::class, fn($c) => new ResetController($c->get(Database::class), $c->get(Session::class)));

    $router = new Router();
    (function () use ($router) { require Paths::root('config/routes.php'); })();

    $middleware = [
        new LocalhostOnly(),
        new SecurityHeaders(),
        new StartSession($config['app']['session']),
        new VerifyCsrf(),
    ];

    return ['container' => $c, 'kernel' => new Kernel($c, $router, $middleware)];
}
