<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Controllers;

use NullTack\Lab\Http\{Request, Response};
use NullTack\Lab\Services\{AnswerValidator, View};
use NullTack\Lab\Support\{Session, Flash, SafePath};

final class TaskController
{
    public function __construct(
        private AnswerValidator $validator,
        private Session $session,
        private View $view,
    ) {}

    public function submit(Request $request, array $params): Response
    {
        $lab = $params['lab'];
        $task = $params['task'];
        if (!SafePath::isModuleId($lab)) {
            return $this->view->error(404, 'Lab not found', $request);
        }
        $profile = $this->session->profile();
        // multi-select tasks post repeated opt[]; flag tasks post a single answer.
        $opts = $request->strings('opt');
        $answer = $opts !== [] ? \implode(',', $opts) : $request->string('answer');
        $result = $this->validator->submit((int) $profile['id'], $lab, $task, $answer);

        if ($request->wantsJson()) {
            return Response::json($result);
        }
        Flash::set($result['correct'] ? 'ok' : 'again', $result['message']);
        return Response::redirect('/labs/' . $lab . '#challenge');
    }
}
