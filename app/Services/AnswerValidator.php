<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Services;

use NullTack\Lab\Repositories\Database;

/**
 * Validates a submitted answer against the task's predefined rule. Never by
 * execution (SR-01). Records the attempt and updates progress/score.
 */
final class AnswerValidator
{
    /** @param array<string,mixed> $appCfg */
    public function __construct(
        private Database $db,
        private ModuleCatalog $catalog,
        private array $appCfg,
    ) {}

    /** @return array{ok:bool,correct:bool,message:string,score:int,points:int} */
    public function submit(int $profileId, string $moduleId, string $taskId, string $answer): array
    {
        $module = $this->catalog->find($moduleId);
        $task = null;
        foreach ($module['tasks'] ?? [] as $t) {
            if (($t['id'] ?? '') === $taskId) { $task = $t; break; }
        }
        if ($task === null) {
            return ['ok' => false, 'correct' => false, 'message' => 'Unknown task.', 'score' => 0, 'points' => 0];
        }

        $points  = (int) ($task['points'] ?? 100);
        $correct = $this->matches($task, $answer);

        // record the attempt (bound parameter — never interpolated)
        $this->db->run(
            'INSERT INTO attempts (profile_id, module_id, task_id, submitted, correct)
             VALUES (:p,:m,:t,:s,:c)',
            [':p' => $profileId, ':m' => $moduleId, ':t' => $taskId,
             ':s' => \mb_substr($answer, 0, 512), ':c' => $correct ? 1 : 0]
        );

        $hintsUsed = (int) $this->db->one(
            'SELECT COUNT(*) c FROM hint_reveals WHERE profile_id=:p AND module_id=:m AND task_id=:t',
            [':p' => $profileId, ':m' => $moduleId, ':t' => $taskId]
        )['c'];

        $score = $correct ? $this->score($points, $hintsUsed) : 0;
        $this->upsertProgress($profileId, $moduleId, $taskId, $correct, $points, $score, $hintsUsed);

        return [
            'ok'      => true,
            'correct' => $correct,
            'message' => $correct
                ? \rtrim("Correct (+{$score} pts). " . ($task['reveal'] ?? ''))
                : 'Not quite. Review the snippets and try again.',
            'score'   => $score,
            'points'  => $points,
        ];
    }

    private function matches(array $task, string $answer): bool
    {
        $a = \trim($answer);
        return match ($task['type'] ?? 'flag') {
            'flag', 'text' => isset($task['answer_sha256'])
                && \hash_equals((string) $task['answer_sha256'], \hash('sha256', $a)),
            // set equality of comma-separated option ids (order/whitespace-insensitive)
            'multi', 'line' => $this->setEquals($task['answer'] ?? [], $a),
            default => false,
        };
    }

    /** @param array<int,string> $expected */
    private function setEquals(array $expected, string $submitted): bool
    {
        $norm = static function (array $xs): array {
            $xs = \array_values(\array_unique(\array_filter(\array_map('trim', $xs), 'strlen')));
            \sort($xs);
            return $xs;
        };
        $got = $norm(\explode(',', $submitted));
        return $norm($expected) === $got && $got !== [];
    }

    private function score(int $points, int $hintsUsed): int
    {
        $penalties = $this->appCfg['hint_penalty'] ?? [10, 20, 30];
        $pct = 0;
        for ($i = 0; $i < $hintsUsed && $i < \count($penalties); $i++) {
            $pct += (int) $penalties[$i];
        }
        $floor = (int) \round($points * ($this->appCfg['score_floor_pct'] ?? 10) / 100);
        return \max($floor, (int) \round($points * (100 - $pct) / 100));
    }

    private function upsertProgress(int $profileId, string $moduleId, string $taskId, bool $correct, int $points, int $score, int $hintsUsed): void
    {
        $existing = $this->db->one(
            'SELECT status, score FROM task_progress WHERE profile_id=:p AND module_id=:m AND task_id=:t',
            [':p' => $profileId, ':m' => $moduleId, ':t' => $taskId]
        );
        $status = $correct ? 'completed' : 'attempted';
        // keep the best score; never downgrade a completed task
        $bestScore = \max($score, (int) ($existing['score'] ?? 0));
        if (($existing['status'] ?? '') === 'completed') {
            $status = 'completed';
        }
        if ($existing === null) {
            $this->db->run(
                'INSERT INTO task_progress (profile_id,module_id,task_id,status,attempts,hints_used,score,max_score,completed_at)
                 VALUES (:p,:m,:t,:st,1,:h,:sc,:mx,:ca)',
                [':p'=>$profileId,':m'=>$moduleId,':t'=>$taskId,':st'=>$status,':h'=>$hintsUsed,
                 ':sc'=>$bestScore,':mx'=>$points,':ca'=>$correct?\gmdate('c'):null]
            );
        } else {
            $this->db->run(
                'UPDATE task_progress SET status=:st, attempts=attempts+1, hints_used=:h,
                   score=:sc, max_score=:mx, completed_at=COALESCE(completed_at,:ca), updated_at=:u
                 WHERE profile_id=:p AND module_id=:m AND task_id=:t',
                [':st'=>$status,':h'=>$hintsUsed,':sc'=>$bestScore,':mx'=>$points,
                 ':ca'=>$correct?\gmdate('c'):null,':u'=>\gmdate('c'),
                 ':p'=>$profileId,':m'=>$moduleId,':t'=>$taskId]
            );
        }
    }
}
