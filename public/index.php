<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
// Front controller — the single PHP entry point for the secure platform shell.
declare(strict_types=1);

require \dirname(__DIR__) . '/app/bootstrap.php';

use NullTack\Lab\Http\Request;
use function NullTack\Lab\build;

$app    = build();
$config = $app['container']->get('config');

$request  = Request::capture($config['app']['max_input_bytes']);
$response = $app['kernel']->handle($request);
$response->send();
