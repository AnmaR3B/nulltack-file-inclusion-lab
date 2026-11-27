<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Controllers;

use NullTack\Lab\Http\{Request, Response};
use NullTack\Lab\Services\{AssessmentService, ModuleCatalog, ProgressService, View};
use NullTack\Lab\Support\Session;

final class AssessmentController
{
    public function __construct(
        private AssessmentService $assess,
        private ModuleCatalog $catalog,
        private ProgressService $progress,
        private Session $session,
        private View $view,
    ) {}

    public function index(Request $request, array $params): Response
    {
        $profile = $this->session->profile();
        $active = $this->assess->activeAttempt((int) $profile['id']);
        return $this->view->page('pages/assessment', [
            'active'      => 'assessment',
            'title'       => 'Final Assessment',
            'modules'     => $this->catalog->all(),
            'summary'     => $this->progress->summary((int) $profile['id']),
            'profileName' => $profile['name'],
            'attempt'     => $active,
            'questions'   => $active ? $this->assess->questions() : [],
        ]);
    }

    public function start(Request $request, array $params): Response
    {
        $profile = $this->session->profile();
        if ($this->assess->activeAttempt((int) $profile['id']) === null) {
            $this->assess->start((int) $profile['id']);
        }
        return Response::redirect('/assessment');
    }

    public function finish(Request $request, array $params): Response
    {
        $profile = $this->session->profile();
        $active = $this->assess->activeAttempt((int) $profile['id']);
        if ($active === null) {
            return Response::redirect('/assessment');
        }
        $answers = [];
        foreach ($this->assess->questions() as $q) {
            $answers[$q['id']] = $request->strings('q_' . $q['id']);
        }
        $this->assess->grade((int) $active['id'], (int) $profile['id'], $answers);
        return Response::redirect('/assessment/result/' . (int) $active['id']);
    }

    public function result(Request $request, array $params): Response
    {
        $profile = $this->session->profile();
        $data = $this->assess->result((int) $params['attempt'], (int) $profile['id']);
        if ($data === null) {
            return $this->view->error(404, 'Result not found', $request);
        }
        return $this->view->page('pages/assessment_result', [
            'active'      => 'assessment',
            'title'       => 'Assessment Result',
            'modules'     => $this->catalog->all(),
            'summary'     => $this->progress->summary((int) $profile['id']),
            'profileName' => $profile['name'],
            'result'      => $data,
        ]);
    }
}
