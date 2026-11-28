<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use Illuminate\View\View;

class AccessReviewController extends Controller
{
    public function index(): View
    {
        $users = User::query()->with('departmentRecord')->orderBy('name')->get();
        $usersByRoleAndDepartment = $users->groupBy('role')->map(
            fn ($roleUsers) => $roleUsers->groupBy(
                fn (User $user) => $user->departmentRecord?->name ?: $user->department ?: 'No department'
            )->sortKeys()
        );

        $departmentsWithoutHead = Department::query()
            ->where('is_active', true)
            ->whereDoesntHave('users', fn ($query) => $query
                ->where('role', 'department_head')
                ->where('is_active', true))
            ->orderBy('name')
            ->get();

        return view('users.access-review', compact('users', 'usersByRoleAndDepartment', 'departmentsWithoutHead'));
    }
}
