<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use Illuminate\Http\Request;

class PermissionManagementController extends Controller
{
    public function index(Request $request)
    {
        $selectedModule = $request->string('module')->trim()->value();
        $permissions = Permission::orderBy('module')->orderBy('slug')->get()->toBase()->groupBy('module');
        $modules = $permissions->keys();
        if ($selectedModule !== '') {
            $permissions = $permissions->only([$selectedModule]);
        }

        return view('admin.permissions.index', compact('permissions', 'modules', 'selectedModule'));
    }
}
