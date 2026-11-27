<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Services;

use NullTack\Lab\Repositories\Database;
use NullTack\Lab\Support\Paths;

/** Final assessment: question bank, attempts, grading, and per-module results. */
final class AssessmentService
{
    /** @var array<int,array<string,mixed>>|null */
    private ?array $bank = null;

    public function __construct(private Database $db) {}

    /** @return array<int,array<string,mixed>> */
    public function questions(): array
    {
        if ($this->bank !== null) {
            return $this->bank;
        }
        $file = Paths::root('assessment/bank.json');
        $data = \is_file($file) ? \json_decode((string) \file_get_contents($file), true) : [];
        return $this->bank = $data['questions'] ?? [];
    }

    public function start(int $profileId): int
    {
        $this->db->run(
            'INSERT INTO assessment_attempts (profile_id, seed) VALUES (:p, :s)',
            [':p' => $profileId, ':s' => \random_int(1, 1_000_000)]
        );
        return (int) $this->db->pdo()->lastInsertId();
    }

    public function activeAttempt(int $profileId): ?array
    {
        return $this->db->one(
            'SELECT * FROM assessment_attempts WHERE profile_id=:p AND finished_at IS NULL
             ORDER BY id DESC LIMIT 1',
            [':p' => $profileId]
        );
    }

    /**
     * Grade a full submission. $answers maps question id => array of chosen option ids.
     * @param array<string,array<int,string>> $answers
     * @return array{score:int,max:int}
     */
    public function grade(int $attemptId, int $profileId, array $answers): array
    {
        $attempt = $this->db->one('SELECT * FROM assessment_attempts WHERE id=:i AND profile_id=:p',
            [':i' => $attemptId, ':p' => $profileId]);
        if ($attempt === null || $attempt['finished_at'] !== null) {
            return ['score' => (int) ($attempt['score'] ?? 0), 'max' => (int) ($attempt['max_score'] ?? 0)];
        }
        $score = 0;
        $max = 0;
        foreach ($this->questions() as $q) {
            $max++;
            $qid = $q['id'];
            $correct = $this->same($q['answer'] ?? [], $answers[$qid] ?? []);
            if ($correct) {
                $score++;
            }
            $this->db->run(
                'INSERT OR REPLACE INTO assessment_answers (attempt_id,question_id,module_id,answer,correct)
                 VALUES (:a,:q,:m,:ans,:c)',
                [':a' => $attemptId, ':q' => $qid, ':m' => $q['module'],
                 ':ans' => \implode(',', $answers[$qid] ?? []), ':c' => $correct ? 1 : 0]
            );
        }
        $this->db->run(
            'UPDATE assessment_attempts SET finished_at=:f, score=:s, max_score=:m WHERE id=:i',
            [':f' => \gmdate('c'), ':s' => $score, ':m' => $max, ':i' => $attemptId]
        );
        return ['score' => $score, 'max' => $max];
    }

    /** @return array{attempt:array,byModule:array<string,array{correct:int,total:int}>,review:array} */
    public function result(int $attemptId, int $profileId): ?array
    {
        $attempt = $this->db->one('SELECT * FROM assessment_attempts WHERE id=:i AND profile_id=:p',
            [':i' => $attemptId, ':p' => $profileId]);
        if ($attempt === null) {
            return null;
        }
        $rows = $this->db->all('SELECT * FROM assessment_answers WHERE attempt_id=:i', [':i' => $attemptId]);
        $answered = [];
        $byModule = [];
        foreach ($rows as $r) {
            $answered[$r['question_id']] = $r;
            $m = $r['module_id'];
            $byModule[$m] ??= ['correct' => 0, 'total' => 0];
            $byModule[$m]['total']++;
            $byModule[$m]['correct'] += (int) $r['correct'];
        }
        $review = [];
        foreach ($this->questions() as $q) {
            $a = $answered[$q['id']] ?? null;
            $review[] = [
                'q'       => $q,
                'given'   => $a ? \explode(',', (string) $a['answer']) : [],
                'correct' => $a ? (bool) $a['correct'] : false,
            ];
        }
        return ['attempt' => $attempt, 'byModule' => $byModule, 'review' => $review];
    }

    /** @param array<int,string> $a @param array<int,string> $b */
    private function same(array $a, array $b): bool
    {
        $n = static function (array $x): array {
            $x = \array_values(\array_unique(\array_filter(\array_map('trim', $x), 'strlen')));
            \sort($x);
            return $x;
        };
        return $n($a) === $n($b);
    }
}
