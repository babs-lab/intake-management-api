<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\IntakeRequest;
use App\Models\StatusHistory;
use App\Models\Notification;
use App\Models\Score;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Dompdf\Dompdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class IntakeRequestController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->hasRole('pmo') || $user->hasRole('approver')) {
            $requests = IntakeRequest::with(['user', 'pmoEnrichment', 'scores'])
                ->orderBy('created_at', 'desc')
                ->get();
        } else {
            $requests = IntakeRequest::with(['pmoEnrichment', 'scores'])
                ->where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->get();
        }

        return response()->json($requests);
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'title' => 'required|string|max:255',
                'problem_statement' => 'required|string|min:1',
                'proposed_solution' => 'required|string|min:1',
                'benefits_value' => 'required|string|min:1',
                'stakeholders' => 'required|string|min:1',
                'desired_delivery_date' => 'required|date',
                'regulatory_requirement' => 'nullable|boolean',
                'estimated_budget' => 'nullable|numeric|min:0',
                'project_type' => 'required|in:strategic,innovative,process_improvement,change_request',
                'strategic_pillar' => 'nullable|string',
                'attachment' => 'nullable|file|mimes:pdf,png,jpg,jpeg|max:5120',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => collect($e->errors())->first()[0],
                'errors' => $e->errors()
            ], 422);
        }

        // Custom validation: strategic_pillar required when project_type is strategic
        if ($validated['project_type'] === 'strategic') {
            $stripped = strip_tags($validated['strategic_pillar'] ?? '');
            if (trim($stripped) === '') {
                return response()->json([
                    'message' => 'The strategic pillar field is required when project type is strategic.',
                    'errors' => ['strategic_pillar' => ['The strategic pillar field is required when project type is strategic.']]
                ], 422);
            }
        }

        $data = $validated;

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $filename = time() . '_' . $file->getClientOriginalName();
            $data['attachment_path'] = $file->storeAs('attachments', $filename, 'public');
        }

        $intakeRequest = $request->user()->intakeRequests()->create($data);

        StatusHistory::create([
            'intake_request_id' => $intakeRequest->id,
            'user_id' => $request->user()->id,
            'old_status' => null,
            'new_status' => 'submitted',
            'comment' => 'Request submitted',
        ]);

        return response()->json($intakeRequest->load('user'), 201);
    }

    public function show(IntakeRequest $intakeRequest)
    {
        $this->authorizeRequest($intakeRequest);

        return response()->json($intakeRequest->load(['user', 'pmoEnrichment', 'scores', 'statusHistory.user']));
    }

    public function update(Request $request, IntakeRequest $intakeRequest)
    {
        $this->authorizeRequest($intakeRequest);

        if ($intakeRequest->status !== 'submitted' && $intakeRequest->status !== 'rework' && $intakeRequest->status !== 'rework_resubmitted') {
            return response()->json(['message' => 'Cannot update request in current status'], 403);
        }

        $validated = $request->validate([
            'title' => 'string|max:255',
            'problem_statement' => 'string',
            'proposed_solution' => 'string',
            'benefits_value' => 'string',
            'stakeholders' => 'string',
            'desired_delivery_date' => 'date',
            'regulatory_requirement' => 'boolean',
            'estimated_budget' => 'nullable|numeric|min:0',
            'project_type' => 'in:strategic,innovative,process_improvement,change_request',
            'strategic_pillar' => 'nullable|string',
        ]);

        $intakeRequest->update($validated);

        // Si le statut actuel est rework ou rework_resubmitted, préserver le statut précédent
        if (in_array($intakeRequest->status, ['rework', 'rework_resubmitted'])) {
            // Trouver le dernier statut avant le rework dans l'historique
            $lastReworkHistory = $intakeRequest->statusHistory()
                ->where(function($query) {
                    $query->where('new_status', 'rework')
                          ->orWhere('new_status', 'rework_resubmitted');
                })
                ->orderBy('created_at', 'desc')
                ->first();

            // Au lieu de revenir au statut précédent, mettre à 'rework_resubmitted'
            // pour indiquer que le demandeur a répondu au rework
            $intakeRequest->update(['status' => 'rework_resubmitted']);
            
            $statusLabelFr = [
                'rework_resubmitted' => 'Resoumis',
            ];
            $statusLabelEn = [
                'rework_resubmitted' => 'Resubmitted',
            ];
            $statusLabel = $request->user()->lang === 'fr' 
                ? ($statusLabelFr['rework_resubmitted'] ?? 'rework_resubmitted') 
                : ($statusLabelEn['rework_resubmitted'] ?? 'rework_resubmitted');

            StatusHistory::create([
                'intake_request_id' => $intakeRequest->id,
                'user_id' => $request->user()->id,
                'old_status' => $intakeRequest->status,
                'new_status' => 'rework_resubmitted',
                'comment' => $request->user()->lang === 'fr' 
                    ? "Demande modifiée et resubmitée après rework. Statut: $statusLabel"
                    : "Request modified and resubmitted after rework. Status: $statusLabel",
            ]);
        }

        return response()->json($intakeRequest);
    }

    public function destroy(IntakeRequest $intakeRequest)
    {
        $this->authorizeRequest($intakeRequest);

        if ($intakeRequest->status !== 'submitted') {
            return response()->json(['message' => 'Cannot delete request in current status'], 403);
        }

        $intakeRequest->delete();

        return response()->json(['message' => 'Request deleted successfully']);
    }

    private function authorizeRequest(IntakeRequest $intakeRequest)
    {
        $user = auth()->user();
        
        if (!$user->hasRole('pmo') && !$user->hasRole('approver') && $intakeRequest->user_id !== $user->id) {
            abort(403, 'Unauthorized');
        }
    }

    public function downloadAttachment(IntakeRequest $intakeRequest)
    {
        $this->authorizeRequest($intakeRequest);

        if (!$intakeRequest->attachment_path || !Storage::disk('public')->exists($intakeRequest->attachment_path)) {
            abort(404, 'Attachment not found');
        }

        return Storage::disk('public')->download($intakeRequest->attachment_path);
    }

    public function generatePdf(IntakeRequest $intakeRequest)
    {
        $this->authorizeRequest($intakeRequest);

        $user = auth()->user();
        $intakeRequest->load(['user', 'pmoEnrichment', 'scores']);

        return response()->json(['message' => 'PDF generation not available'], 500);
    }

    public function stats(Request $request)
    {
        try {
            $user = $request->user();
            
            // Get all requests (for PMO and Approver)
            // $allRequests = IntakeRequest::with(['user', 'scores']);
            
            // Status counts
            $statusCounts = IntakeRequest::select('status', DB::raw('count(*) as count'))
                ->groupBy('status')
                ->pluck('count', 'status')
                ->toArray();
            
            // Project type counts
            $projectTypeCounts = IntakeRequest::select('project_type', DB::raw('count(*) as count'))
                ->whereNotNull('project_type')
                ->groupBy('project_type')
                ->pluck('count', 'project_type')
                ->toArray();
            
            // Project type by department
            $projectTypeByDept = IntakeRequest::select(
                    'users.department',
                    'intake_requests.project_type',
                    DB::raw('count(*) as count')
                )
                ->join('users', 'intake_requests.user_id', '=', 'users.id')
                ->whereNotNull('intake_requests.project_type')
                ->whereNotNull('users.department')
                ->groupBy('users.department', 'intake_requests.project_type')
                ->get()
                ->toArray();
            
            // Format for charts
            $formattedProjectTypeByDept = [];
            $departments = [];
            $projectTypes = [];
            
            foreach ($projectTypeByDept as $item) {
                $dept = $item['department'];
                $type = $item['project_type'];
                $count = $item['count'];
                
                if (!in_array($dept, $departments)) $departments[] = $dept;
                if (!in_array($type, $projectTypes)) $projectTypes[] = $type;
                
                if (!isset($formattedProjectTypeByDept[$dept])) {
                    $formattedProjectTypeByDept[$dept] = [];
                }
                $formattedProjectTypeByDept[$dept][$type] = $count;
            }

            // Department distribution
            $departmentCounts = IntakeRequest::select('users.department', DB::raw('count(*) as count'))
                ->join('users', 'intake_requests.user_id', '=', 'users.id')
                ->whereNotNull('users.department')
                ->groupBy('users.department')
                ->pluck('count', 'department')
                ->toArray();
            
            // Monthly submission trend (last 12 months) - MySQL syntax
            $monthlyData = IntakeRequest::select(
                    DB::raw("DATE_FORMAT(created_at, '%Y-%m') as month"),
                    DB::raw('count(*) as count')
                )
                ->where('created_at', '>=', Carbon::now()->subMonths(12))
                ->groupBy('month')
                ->orderBy('month')
                ->pluck('count', 'month')
                ->toArray();
            
            // Budget by status
            $budgetByStatus = IntakeRequest::select('status', DB::raw('COALESCE(sum(estimated_budget), 0) as total'))
                ->groupBy('status')
                ->pluck('total', 'status')
                ->toArray();
            
            // Average score by criteria
            $avgScores = Score::select(
                    DB::raw('AVG(strategic_alignment) as strategic_alignment'),
                    DB::raw('AVG(resource_availability) as resource_availability'),
                    DB::raw('AVG(duration) as duration'),
                    DB::raw('AVG(complexity) as complexity'),
                    DB::raw('AVG(stakeholder_support) as stakeholder_support'),
                    DB::raw('AVG(final_score) as final_score')
                )
                ->first();
            
            // Score distribution
            $scoreRanges = [
                '0-1' => Score::where('final_score', '<', 1)->count(),
                '1-2' => Score::whereBetween('final_score', [1, 2])->count(),
                '2-3' => Score::whereBetween('final_score', [2, 3])->count(),
                '3-4' => Score::whereBetween('final_score', [3, 4])->count(),
                '4-5' => Score::whereBetween('final_score', [4, 5])->count(),
            ];
            
            // Total stats
            $totalRequests = IntakeRequest::count();
            $totalBudget = IntakeRequest::sum('estimated_budget');
            $avgBudget = IntakeRequest::avg('estimated_budget');
            $pendingRequests = IntakeRequest::whereIn('status', ['submitted', 'enriched', 'scored', 'pending', 'rework'])->count();
            
            // Top requesters (users with most requests)
            $topRequesters = IntakeRequest::select('users.id', 'users.name', DB::raw('count(*) as request_count'))
                ->join('users', 'intake_requests.user_id', '=', 'users.id')
                ->groupBy('users.id', 'users.name')
                ->orderByDesc('request_count')
                ->limit(5)
                ->get();
            
            // Recent activity (last 10 status changes)
            $recentActivity = StatusHistory::with('user')
                ->orderByDesc('created_at')
                ->limit(10)
                ->get();
            
            return response()->json([
                'status_counts' => [
                    'submitted' => $statusCounts['submitted'] ?? 0,
                    'enriched' => $statusCounts['enriched'] ?? 0,
                    'scored' => $statusCounts['scored'] ?? 0,
                    'approved' => $statusCounts['approved'] ?? 0,
                    'pending' => $statusCounts['pending'] ?? 0,
                    'rework' => $statusCounts['rework'] ?? 0,
                    'rejected' => $statusCounts['rejected'] ?? 0,
                ],
                'project_type_counts' => [
                    'strategic' => $projectTypeCounts['strategic'] ?? 0,
                    'innovative' => $projectTypeCounts['innovative'] ?? 0,
                    'process_improvement' => $projectTypeCounts['process_improvement'] ?? 0,
                    'change_request' => $projectTypeCounts['change_request'] ?? 0,
                ],
                'project_type_by_department' => $formattedProjectTypeByDept,
                'department_distribution' => $departmentCounts,
                'monthly_trend' => $monthlyData,
                'budget_by_status' => [
                    'submitted' => $budgetByStatus['submitted'] ?? 0,
                    'enriched' => $budgetByStatus['enriched'] ?? 0,
                    'scored' => $budgetByStatus['scored'] ?? 0,
                    'approved' => $budgetByStatus['approved'] ?? 0,
                    'pending' => $budgetByStatus['pending'] ?? 0,
                    'rework' => $budgetByStatus['rework'] ?? 0,
                    'rejected' => $budgetByStatus['rejected'] ?? 0,
                ],
                'avg_scores' => [
                    'strategic_alignment' => round($avgScores->strategic_alignment ?? 0, 2),
                    'resource_availability' => round($avgScores->resource_availability ?? 0, 2),
                    'duration' => round($avgScores->duration ?? 0, 2),
                    'complexity' => round($avgScores->complexity ?? 0, 2),
                    'stakeholder_support' => round($avgScores->stakeholder_support ?? 0, 2),
                    'final_score' => round($avgScores->final_score ?? 0, 2),
                ],
                'score_distribution' => $scoreRanges,
                'totals' => [
                    'requests' => $totalRequests,
                    'budget' => $totalBudget,
                    'avg_budget' => round($avgBudget ?? 0, 2),
                    'pending' => $pendingRequests,
                ],
                'top_requesters' => $topRequesters,
                'recent_activity' => $recentActivity,
            ]);
        } catch (\Exception $e) {
            \Log::error('Stats API Error: ' . $e->getMessage());
            \Log::error('Stats API Trace: ' . $e->getTraceAsString());
            return response()->json([
                'error' => $e->getMessage(),
                'file' => basename($e->getFile()),
                'line' => $e->getLine()
            ], 500);
        }
    }
}
