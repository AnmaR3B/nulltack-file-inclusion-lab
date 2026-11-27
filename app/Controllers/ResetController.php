<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Controllers;

use NullTack\Lab\Http\{Request, Response};
use NullTack\Lab\Repositories\Database;
use NullTack\Lab\Support\{Session, Flash, SafePath};

/** Scoped, transactional progress reset for the current profile only (SR-12). */
final class ResetController
{
    public function __construct(private Database $db, private Session $session) {}

    public function module(Request $request, array $params): Response
    {
        $lab = $params['lab'];
        if (!SafePath::isModuleId($lab)) {
            return Response::redirect('/');
        }
        $pid = (int) $this->session->profile()['id'];
        $pdo = $this->db->pdo();
        $pdo->beginTransaction();
        foreach (['task_progress', 'hint_reveals', 'attempts'] as $t) {
            $st = $pdo->prepare("DELETE FROM {$t} WHERE profile_id=:p AND module_id=:m");
            $st->execute([':p' => $pid, ':m' => $lab]);
        }
        $pdo->commit();
        Flash::set('ok', 'Lab ' . $lab . ' progress reset.');
        return Response::redirect('/labs/' . $lab);
    }

    public function all(Request $request, array $params): Response
    {
        // require the user to type the confirmation phrase
        if ($request->string('confirm') !== 'RESET') {
            Flash::set('again', 'Type RESET to confirm a full progress wipe.');
            return Response::redirect('/');
        }
        $pid = (int) $this->session->profile()['id'];
        $pdo = $this->db->pdo();
        $pdo->beginTransaction();
        foreach (['task_progress', 'hint_reveals', 'attempts', 'playground_runs',
                  'assessment_answers', 'assessment_attempts'] as $t) {
            if ($t === 'assessment_answers') {
                $pdo->prepare('DELETE FROM assessment_answers WHERE attempt_id IN
                    (SELECT id FROM assessment_attempts WHERE profile_id=:p)')->execute([':p' => $pid]);
                continue;
            }
            $pdo->prepare("DELETE FROM {$t} WHERE profile_id=:p")->execute([':p' => $pid]);
        }
        $pdo->commit();
        Flash::set('ok', 'All progress reset.');
        return Response::redirect('/');
    }
}
