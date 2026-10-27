<?php

namespace App\Http\Controllers\Admin\Api;

use App\Contracts\Repositories\PermissionRepositoryInterface;
use App\Http\Controllers\Controller;

class PermissionController extends Controller
{
    public function __construct(private readonly PermissionRepositoryInterface $permissions)
    {
    }

    public function index()
    {
        $grouped = collect($this->permissions->grouped())
            ->map(fn ($permissions, $module) => [
                'module' => $module,
                'permissions' => collect($permissions)->map(fn ($permission) => [
                    'id' => $permission->id,
                    'name' => $permission->name,
                    'guard_name' => $permission->guard_name,
                ])->values()->all(),
            ])
            ->values()
            ->all();

        return response()->json([
            'groups' => $grouped,
            'flat' => $this->permissions->names(),
        ]);
    }
}
