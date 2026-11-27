<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Controllers;

use NullTack\Lab\Http\{Request, Response};
use NullTack\Lab\Services\{View, ModuleCatalog, ProgressService, MarkdownRenderer, ContentRepository};
use NullTack\Lab\Support\{Session, Flash};

final class ModuleController
{
    public function __construct(
        private View $view,
        private ModuleCatalog $catalog,
        private ProgressService $progress,
        private MarkdownRenderer $md,
        private ContentRepository $content,
        private Session $session,
    ) {}

    public function show(Request $request, array $params): Response
    {
        $id = $params['lab'];
        $module = $this->catalog->find($id);
        if ($module === null) {
            return $this->view->error(404, 'Lab not found', $request);
        }
        $profile = $this->session->profile();
        $theory = $this->content->section($id, 'theory');
        return $this->view->page('pages/lab', [
            'active'      => 'lab' . $id,
            'title'       => 'Lab ' . $id,
            'vulnerable'  => true,
            'module'      => $module,
            'theoryHtml'  => $theory !== null ? $this->md->render($theory) : '',
            'modules'     => $this->catalog->all(),
            'summary'     => $this->progress->summary((int) $profile['id']),
            'profileName' => $profile['name'],
            'flash'       => Flash::pull(),
        ]);
    }
}
