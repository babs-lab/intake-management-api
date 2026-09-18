<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\ActivityLog;
use App\Models\IntakeRequest;
use App\Models\Department;
use App\Models\Traits\LogsActivity;
use Spatie\Permission\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    use LogsActivity;

    public function users(Request $request)
    {
        $query = User::with('roles');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('department', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->whereHas('roles', function ($q) use ($request) {
                $q->where('name', $request->role);
            });
        }

        $users = $query->orderBy('created_at', 'desc')->paginate(10);
        return response()->json($users);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'employee_id' => 'nullable|string|unique:users,employee_id',
            'department' => 'nullable|string|max:255',
            'role' => 'required|string|exists:roles,name',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => bcrypt($request->password),
            'employee_id' => $request->employee_id,
            'department' => $request->department,
            'lang' => 'fr',
        ]);

        $user->assignRole($request->role);

        $this->logActivity('user_created', $user, [
            'role' => $request->role,
            'created_by' => auth()->user()->name,
        ]);

        $user->load('roles');

        return response()->json($user, 201);
    }

    public function show($id)
    {
        $user = User::with('roles', 'intakeRequests')->findOrFail($id);
        $user->loadCount('intakeRequests');

        return response()->json($user);
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $id,
            'employee_id' => 'nullable|string|unique:users,employee_id,' . $id,
            'department' => 'nullable|string|max:255',
        ]);

        $oldData = $user->only(['name', 'email', 'employee_id', 'department']);

        $user->update($request->only(['name', 'email', 'employee_id', 'department']));

        $this->logActivity('user_updated', $user, [
            'old' => $oldData,
            'new' => $user->only(['name', 'email', 'employee_id', 'department']),
            'updated_by' => auth()->user()->name,
        ]);

        $user->load('roles');

        return response()->json($user);
    }

    public function destroy($id)
    {
        if ((int) $id === (int) auth()->id()) {
            return response()->json(['message' => 'Vous ne pouvez pas supprimer votre propre compte'], 422);
        }

        $user = User::findOrFail($id);

        $this->logActivity('user_deleted', $user, [
            'deleted_user' => $user->name,
            'deleted_by' => auth()->user()->name,
        ]);

        $user->delete();

        return response()->json(['message' => 'Utilisateur supprimé']);
    }

    public function verifyEmail($id)
    {
        $user = User::findOrFail($id);

        if ((int) $id === (int) auth()->id()) {
            return response()->json(['message' => 'Vous ne pouvez pas vérifier votre propre email via cette interface'], 422);
        }

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email déjà vérifié'], 422);
        }

        $user->markEmailAsVerified();

        $this->logActivity('user_verified', $user, [
            'verified_by' => auth()->user()->name,
            'email' => $user->email,
        ]);

        return response()->json(['message' => 'Email vérifié avec succès', 'user' => $user->load('roles')]);
    }

    public function updateRole(Request $request, $id)
    {
        $request->validate([
            'role' => 'required|string|exists:roles,name',
        ]);

        $user = User::findOrFail($id);
        $oldRole = $user->getRoleNames()->first();

        if ($oldRole === 'super-admin' && (int) $id !== (int) auth()->id()) {
            return response()->json(['message' => 'Vous ne pouvez pas modifier le rôle d\'un super-admin'], 422);
        }

        $user->syncRoles([$request->role]);

        $this->logActivity('role_changed', $user, [
            'old_role' => $oldRole,
            'new_role' => $request->role,
            'changed_by' => auth()->user()->name,
        ]);

        $user->load('roles');

        return response()->json($user);
    }

    public function logs(Request $request)
    {
        $query = ActivityLog::with('user')->orderBy('created_at', 'desc');

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        $logs = $query->paginate(10);
        return response()->json($logs);
    }

    public function stats()
    {
        $totalUsers = User::count();
        $totalRequests = IntakeRequest::count();
        $unverifiedUsers = User::whereNull('email_verified_at')->count();
        $totalDepartments = Department::count();
        $totalLogs = ActivityLog::count();

        $usersByRole = DB::table('model_has_roles')
            ->join('roles', 'model_has_roles.role_id', '=', 'roles.id')
            ->select('roles.name as role', DB::raw('count(*) as count'))
            ->groupBy('roles.name')
            ->get()
            ->map(fn($item) => ['role' => $item->role, 'count' => (int) $item->count]);

        $requestsByStatus = IntakeRequest::selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->get()
            ->map(function ($item) {
                return ['status' => $item->status, 'count' => (int) $item->count];
            });

        $recentLogs = ActivityLog::with('user')
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        return response()->json([
            'total_users' => $totalUsers,
            'total_requests' => $totalRequests,
            'unverified_users' => $unverifiedUsers,
            'total_departments' => $totalDepartments,
            'total_logs' => $totalLogs,
            'users_by_role' => $usersByRole,
            'requests_by_status' => $requestsByStatus,
            'recent_logs' => $recentLogs,
        ]);
    }
}
