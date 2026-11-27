<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Controllers;

use NullTack\Lab\Http\{Request, Response};
use NullTack\Lab\Services\{View, ModuleCatalog, ProgressService, MarkdownRenderer, ContentRepository};
use NullTack\Lab\Support\Session;

final class PlaygroundController
{
    public function __construct(
        private View $view,
        private ModuleCatalog $catalog,
        private ProgressService $progress,
        private MarkdownRenderer $md,
        private ContentRepository $content,
        private Session $session,
    ) {}

    public function index(Request $request, array $params): Response
    {
        $profile = $this->session->profile();
        $theory = $this->content->section('07', 'theory');
        return $this->view->page('pages/lab', [
            'active'      => 'lab07',
            'title'       => 'Playground',
            'vulnerable'  => true,
            'module'      => $this->catalog->find('07'),
            'theoryHtml'  => $theory !== null ? $this->md->render($theory) : '',
            'modules'     => $this->catalog->all(),
            'summary'     => $this->progress->summary((int) $profile['id']),
            'profileName' => $profile['name'],
            'flash'       => [],
        ]);
    }
}
