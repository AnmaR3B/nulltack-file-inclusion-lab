<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Services;

use NullTack\Lab\Repositories\Database;

/** Reveals hints strictly in order and records each reveal before returning it. */
final class HintService
{
    public function __construct(private Database $db, private ModuleCatalog $catalog) {}

    /** @return array{ok:bool,level:int,text:string,total:int,penalty:int} */
    public function reveal(int $profileId, string $moduleId, string $taskId): array
    {
        $module = $this->catalog->find($moduleId);
        $hints = [];
        foreach ($module['tasks'] ?? [] as $t) {
            if (($t['id'] ?? '') === $taskId) { $hints = $t['hints'] ?? []; break; }
        }
        $total = \count($hints);
        $used = (int) $this->db->one(
            'SELECT COUNT(*) c FROM hint_reveals WHERE profile_id=:p AND module_id=:m AND task_id=:t',
            [':p'=>$profileId,':m'=>$moduleId,':t'=>$taskId]
        )['c'];

        if ($used >= $total) {
            $last = $hints[$total - 1] ?? ['text' => ''];
            return ['ok'=>false,'level'=>$total,'text'=>(string)($last['text'] ?? ''),'total'=>$total,'penalty'=>0];
        }

        $level = $used + 1;
        $this->db->run(
            'INSERT OR IGNORE INTO hint_reveals (profile_id,module_id,task_id,level) VALUES (:p,:m,:t,:l)',
            [':p'=>$profileId,':m'=>$moduleId,':t'=>$taskId,':l'=>$level]
        );
        // mark the task as at least attempted so it shows progress
        $this->db->run(
            'INSERT INTO task_progress (profile_id,module_id,task_id,status,hints_used,max_score)
               VALUES (:p,:m,:t,\'attempted\',:l,0)
             ON CONFLICT(profile_id,module_id,task_id)
               DO UPDATE SET hints_used=:l, status=CASE WHEN status=\'completed\' THEN \'completed\' ELSE \'attempted\' END',
            [':p'=>$profileId,':m'=>$moduleId,':t'=>$taskId,':l'=>$level]
        );

        $penalties = [10, 20, 30];
        return [
            'ok'      => true,
            'level'   => $level,
            'text'    => (string) ($hints[$used]['text'] ?? ''),
            'total'   => $total,
            'penalty' => $penalties[$used] ?? 0,
        ];
    }
}
