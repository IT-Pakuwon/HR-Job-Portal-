<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;

class HrApprovalIdentity
{
    public static function npks(Collection $values): Collection
    {
        $values = $values->filter(fn ($v) => trim((string) $v) !== '')->map(fn ($v) => (string) $v)->unique();
        $users = User::whereIn('username', $values)->get(['username', 'npk']);
        $map = $users->groupBy('username')->map(fn ($rows) => $rows->pluck('npk')->filter()->unique());
        return $values->map(fn ($value) => isset($map[$value]) && $map[$value]->count() === 1 ? (string) $map[$value]->first() : $value)->unique()->values();
    }

    public static function identifiers(Collection $npks): Collection
    {
        $npks = $npks->filter()->map(fn ($v) => (string) $v)->unique();
        return $npks->merge(self::usernames($npks)->values())->unique()->values();
    }

    public static function usernames(Collection $npks): Collection
    {
        $users = User::whereIn('npk', $npks->filter()->unique())->get(['npk', 'username']);
        $unique = $users->groupBy('npk')->map(fn ($rows) => $rows->pluck('username')->filter()->unique())
            ->filter(fn ($names) => $names->count() === 1)->map(fn ($names) => (string) $names->first());
        $reverse = User::whereIn('username', $unique->values())->get(['npk', 'username'])->groupBy('username');
        return $unique->filter(fn ($username, $npk) => ($reverse[$username] ?? collect())->pluck('npk')->filter()->unique()->count() === 1);
    }
}
