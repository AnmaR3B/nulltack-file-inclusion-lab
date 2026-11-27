<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Services;

use NullTack\Lab\Repositories\Database;

/** Per-profile progress: task state, module completion, overall percentage. */
final class ProgressService
{
    public function __construct(private Database $db, private ModuleCatalog $catalog) {}

    /** @return array<string,array{status:string,score:int,max_score:int,hints_used:int}> module_id|task_id => row */
    public function forProfile(int $profileId): array
    {
        $rows = $this->db->all(
            'SELECT module_id, task_id, status, score, max_score, hints_used
             FROM task_progress WHERE profile_id = :p',
            [':p' => $profileId]
        );
        $out = [];
        foreach ($rows as $r) {
            $out[$r['module_id'] . '|' . $r['task_id']] = [
                'status'     => $r['status'],
                'score'      => (int) $r['score'],
                'max_score'  => (int) $r['max_score'],
                'hints_used' => (int) $r['hints_used'],
            ];
        }
        return $out;
    }

    /** @return array{done:int,total:int,percent:int,by_module:array<string,array{done:int,total:int,complete:bool}>} */
    public function summary(int $profileId): array
    {
        $progress = $this->forProfile($profileId);
        $byModule = [];
        $done = 0; $total = 0;
        foreach ($this->catalog->all() as $id => $mod) {
            $tasks = $mod['tasks'] ?? [];
            $mDone = 0;
            foreach ($tasks as $t) {
                $total++;
                $state = $progress[$id . '|' . ($t['id'] ?? '')] ?? null;
                if ($state && $state['status'] === 'completed') {
                    $done++; $mDone++;
                }
            }
            $byModule[$id] = [
                'done'     => $mDone,
                'total'    => \count($tasks),
                'complete' => \count($tasks) > 0 && $mDone === \count($tasks),
            ];
        }
        return [
            'done'      => $done,
            'total'     => $total,
            'percent'   => $total > 0 ? (int) \round($done / $total * 100) : 0,
            'by_module' => $byModule,
        ];
    }
}
