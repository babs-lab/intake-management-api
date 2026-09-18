<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Traits\LogsActivity;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    use LogsActivity;

    public function index()
    {
        return response()->json(Department::orderBy('name')->get());
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:departments,name',
            'name_en' => 'required|string|max:255',
        ]);

        $department = Department::create($request->only(['name', 'name_en']));

        $this->logActivity('department_created', $department, [
            'name' => $department->name,
            'created_by' => auth()->user()?->name,
        ]);

        return response()->json($department, 201);
    }

    public function update(Request $request, Department $department)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:departments,name,' . $department->id,
            'name_en' => 'required|string|max:255',
            'is_active' => 'boolean',
        ]);

        $old = $department->only(['name', 'name_en', 'is_active']);
        $department->update($request->only(['name', 'name_en', 'is_active']));

        $this->logActivity('department_updated', $department, [
            'old' => $old,
            'new' => $department->only(['name', 'name_en', 'is_active']),
            'updated_by' => auth()->user()?->name,
        ]);

        return response()->json($department);
    }

    public function destroy(Department $department)
    {
        $this->logActivity('department_deleted', $department, [
            'name' => $department->name,
            'deleted_by' => auth()->user()?->name,
        ]);

        $department->delete();

        return response()->json(['message' => 'Département supprimé']);
    }
}
