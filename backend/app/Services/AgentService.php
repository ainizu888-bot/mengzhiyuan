<?php

namespace App\Services;

use App\Models\User;

class AgentService
{
    public function getUplineChain(int $userId, int $maxDepth = 9): array
    {
        $chain = [];
        $currentUser = User::find($userId);

        if (! $currentUser) {
            return $chain;
        }

        $path = trim((string) $currentUser->invite_path, '/');
        if ($path === '') {
            return $chain;
        }

        $ancestorIds = array_reverse(array_slice(explode('/', $path), -$maxDepth));

        foreach ($ancestorIds as $index => $ancestorId) {
            $ancestor = User::find((int) $ancestorId);
            if (! $ancestor) {
                continue;
            }

            $chain[] = [
                'user' => $ancestor,
                'level' => $index + 1,
            ];
        }

        return $chain;
    }
}
