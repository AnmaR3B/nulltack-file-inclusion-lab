<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Controllers;

use NullTack\Lab\Http\{Request, Response};
use NullTack\Lab\Services\{HintService, View};
use NullTack\Lab\Support\{Session, SafePath};

final class HintController
{
    public function __construct(private HintService $hints, private Session $session, private View $view) {}

    public function reveal(Request $request, array $params): Response
    {
        $lab = $params['lab'];
        $task = $params['task'];
        if (!SafePath::isModuleId($lab)) {
            return $this->view->error(404, 'Lab not found', $request);
        }
        $profile = $this->session->profile();
        $result = $this->hints->reveal((int) $profile['id'], $lab, $task);
        return Response::json($result); // hints are fetched via JS only
    }
}
