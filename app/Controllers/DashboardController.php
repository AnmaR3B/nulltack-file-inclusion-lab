<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Controllers;

use NullTack\Lab\Http\{Request, Response};
use NullTack\Lab\Services\{View, ModuleCatalog, ProgressService};
use NullTack\Lab\Support\Session;

final class DashboardController
{
    public function __construct(
        private View $view,
        private ModuleCatalog $catalog,
        private ProgressService $progress,
        private Session $session,
    ) {}

    public function index(Request $request, array $params): Response
    {
        $profile = $this->session->profile();
        return $this->view->page('pages/dashboard', [
            'active'      => 'dashboard',
            'title'       => 'Dashboard',
            'modules'     => $this->catalog->all(),
            'summary'     => $this->progress->summary((int) $profile['id']),
            'profileName' => $profile['name'],
        ]);
    }
}
