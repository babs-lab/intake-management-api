<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\IntakeRequest;
use App\Models\Score;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AnalyticsController extends Controller
{
    // Middleware handled in routes/api.php

    /**
     * GET /api/analytics/overview
     * KPIs globaux et vue d'ensemble
     */
    public function overview(Request $request)
    {
        // Total stats
        $totalRequests = IntakeRequest::count();
        $totalBudget = IntakeRequest::sum('estimated_budget');
        $avgBudget = IntakeRequest::avg('estimated_budget');
        
        // Status breakdown
        $statusCounts = IntakeRequest::select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        // Project type breakdown
        $projectTypeCounts = IntakeRequest::select('project_type', DB::raw('count(*) as count'))
            ->whereNotNull('project_type')
            ->groupBy('project_type')
            ->pluck('count', 'project_type')
            ->toArray();

        // Department breakdown
        $departmentCounts = IntakeRequest::select('users.department', DB::raw('count(*) as count'))
            ->join('users', 'intake_requests.user_id', '=', 'users.id')
            ->whereNotNull('users.department')
            ->groupBy('users.department')
            ->pluck('count', 'department')
            ->toArray();

        // Average scores
        $avgScores = Score::select(
                DB::raw('AVG(final_score) as avg_final'),
                DB::raw('AVG(strategic_alignment) as avg_strategic'),
                DB::raw('AVG(resource_availability) as avg_resource'),
                DB::raw('AVG(complexity) as avg_complexity')
            )
            ->first();

        // Approval rate
        $approvedCount = IntakeRequest::where('status', 'approved')->count();
        $rejectedCount = IntakeRequest::where('status', 'rejected')->count();
        $approvalRate = $totalRequests > 0 ? round(($approvedCount / $totalRequests) * 100, 1) : 0;
        $rejectionRate = $totalRequests > 0 ? round(($rejectedCount / $totalRequests) * 100, 1) : 0;

        // Rework rate
        $reworkCount = IntakeRequest::where('status', 'rework')->count();
        $reworkRate = $totalRequests > 0 ? round(($reworkCount / $totalRequests) * 100, 1) : 0;

        // Average cycle time (days from created to last status change)
        $avgCycleTime = $this->calculateAverageCycleTime();

        // Budget by status
        $budgetByStatus = IntakeRequest::select('status', DB::raw('COALESCE(sum(estimated_budget), 0) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        return response()->json([
            'total_requests' => $totalRequests,
            'total_budget' => $totalBudget,
            'avg_budget' => round($avgBudget ?? 0, 2),
            'status_counts' => $statusCounts,
            'project_type_counts' => $projectTypeCounts,
            'department_counts' => $departmentCounts,
            'avg_scores' => [
                'final' => round($avgScores->avg_final ?? 0, 2),
                'strategic_alignment' => round($avgScores->avg_strategic ?? 0, 2),
                'resource_availability' => round($avgScores->avg_resource ?? 0, 2),
                'complexity' => round($avgScores->avg_complexity ?? 0, 2),
            ],
            'approval_rate' => $approvalRate,
            'rejection_rate' => $rejectionRate,
            'rework_rate' => $reworkRate,
            'avg_cycle_time_days' => $avgCycleTime,
            'budget_by_status' => $budgetByStatus,
            // Format for charts
            'status_distribution' => collect($statusCounts)->map(function ($count, $status) {
                return ['status' => $status, 'count' => $count];
            })->values()->toArray(),
            'project_type_distribution' => collect($projectTypeCounts)->map(function ($count, $type) {
                return ['project_type' => $type, 'count' => $count];
            })->values()->toArray(),
            'department_distribution' => collect($departmentCounts)->map(function ($count, $dept) {
                return ['department' => $dept, 'count' => $count];
            })->values()->toArray(),
            'monthly_trend' => $this->getMonthlyTrend(),
        ]);
    }

    private function getMonthlyTrend()
    {
        $requests = IntakeRequest::select('created_at', 'status')
            ->orderBy('created_at', 'desc')
            ->limit(500)
            ->get();
        
        $monthlyData = $requests->groupBy(function ($request) {
            return $request->created_at->format('Y-m');
        })->map(function ($group) {
            return [
                'submissions' => $group->count(),
                'approved' => $group->where('status', 'approved')->count(),
            ];
        })->take(12);

        $result = [];
        foreach ($monthlyData->keys()->reverse() as $month) {
            $result[] = [
                'month' => $month,
                'submissions' => $monthlyData[$month]['submissions'],
                'approved' => $monthlyData[$month]['approved'],
            ];
        }
        
        return $result;
    }

    /**
     * GET /api/analytics/priorities
     * Priorisation automatique des demandes
     */
    public function priorities(Request $request)
    {
        $department = $request->get('department');
        $projectType = $request->get('project_type');
        $statusFilter = $request->get('status');

        $query = IntakeRequest::with(['user', 'scores'])
            ->whereIn('status', ['submitted', 'enriched', 'scored', 'pending', 'rework', 'rework_resubmitted']);

        if ($department) {
            $query->whereHas('user', function($q) use ($department) {
                $q->where('department', $department);
            });
        }

        if ($projectType) {
            $query->where('project_type', $projectType);
        }

        if ($statusFilter) {
            $query->where('status', $statusFilter);
        }

        $requests = $query->get()->map(function($req) {
            $score = $req->scores->first();
            $finalScore = $score ? $score->final_score : 0;
            $budget = $req->estimated_budget ?? 0;
            
            // Calculate composite priority score
            // Formula: (score * 0.5) + (budget_normalized * 0.3) + (regulatory_bonus * 0.2)
            $budgetNormalized = $budget > 0 ? min($budget / 100000, 1) : 0;
            $regulatoryBonus = $req->regulatory_requirement ? 1 : 0;
            
            $priorityScore = round(($finalScore * 0.5) + ($budgetNormalized * 0.3) + ($regulatoryBonus * 0.2) * 5, 2);
            
            // Determine priority level
            if ($priorityScore >= 4) {
                $priorityLevel = 'high';
            } elseif ($priorityScore >= 2.5) {
                $priorityLevel = 'medium';
            } else {
                $priorityLevel = 'low';
            }

            // Calculate days since creation
            $daysCreated = Carbon::parse($req->created_at)->diffInDays(Carbon::now());
            
            // Urgency factor (older requests get higher urgency)
            $urgencyScore = min($daysCreated / 30, 2);

            return [
                'id' => $req->id,
                'title' => $req->title,
                'status' => $req->status,
                'department' => $req->user?->department,
                'project_type' => $req->project_type,
                'estimated_budget' => $req->estimated_budget,
                'final_score' => $finalScore,
                'regulatory_requirement' => $req->regulatory_requirement,
                'desired_delivery_date' => $req->desired_delivery_date,
                'created_at' => $req->created_at,
                'days_created' => $daysCreated,
                'priority_score' => $priorityScore,
                'priority_level' => $priorityLevel,
                'urgency_score' => round($urgencyScore, 2),
            ];
        });

        // Sort by priority score descending
        $requests = $requests->sortByDesc('priority_score')->values();

        // Add rank
        $requests = $requests->map(function($item, $index) {
            $item['rank'] = $index + 1;
            return $item;
        });

        return response()->json([
            'requests' => $requests,
            'total_count' => $requests->count(),
            'high_priority_count' => $requests->where('priority_level', 'high')->count(),
            'medium_priority_count' => $requests->where('priority_level', 'medium')->count(),
            'low_priority_count' => $requests->where('priority_level', 'low')->count(),
        ]);
    }

    /**
     * GET /api/analytics/relations
     * Liens entre demandes (similarités, dépendances)
     */
    public function relations(Request $request)
    {
        $minSimilarity = $request->get('min_similarity', 30); // Percentage
        
        $requests = IntakeRequest::with(['user'])
            ->whereIn('status', ['submitted', 'enriched', 'scored', 'pending', 'approved'])
            ->get();

        $relations = [];
        $processed = [];

        foreach ($requests as $req1) {
            foreach ($requests as $req2) {
                if ($req1->id >= $req2->id) continue;

                $similarity = $this->calculateSimilarity($req1, $req2);
                
                if ($similarity >= $minSimilarity) {
                    $relations[] = [
                        'request1' => [
                            'id' => $req1->id,
                            'title' => $req1->title,
                            'department' => $req1->user?->department,
                            'project_type' => $req1->project_type,
                        ],
                        'request2' => [
                            'id' => $req2->id,
                            'title' => $req2->title,
                            'department' => $req2->user?->department,
                            'project_type' => $req2->project_type,
                        ],
                        'similarity_score' => $similarity,
                        'shared_criteria' => $this->getSharedCriteria($req1, $req2),
                    ];
                }
            }
        }

        // Sort by similarity descending
        $relations = collect($relations)->sortByDesc('similarity_score')->values();

        // Group by department
        $byDepartment = $relations->groupBy(function($rel) {
            return $rel['request1']['department'];
        })->map(function($group) {
            return $group->sortByDesc('similarity_score')->values();
        });

        return response()->json([
            'relations' => $relations,
            'by_department' => $byDepartment,
            'total_relations' => $relations->count(),
        ]);
    }

    /**
     * GET /api/analytics/relations/{id}
     * Relations pour une demande spécifique
     */
    public function requestRelations($id)
    {
        $request = IntakeRequest::with(['user'])->findOrFail($id);
        
        $allRequests = IntakeRequest::with(['user'])
            ->where('id', '!=', $id)
            ->whereIn('status', ['submitted', 'enriched', 'scored', 'pending', 'approved'])
            ->get();

        $relations = $allRequests->map(function($req) use ($request) {
            $similarity = $this->calculateSimilarity($request, $req);
            
            return [
                'id' => $req->id,
                'title' => $req->title,
                'department' => $req->user?->department,
                'project_type' => $req->project_type,
                'status' => $req->status,
                'similarity_score' => $similarity,
                'shared_criteria' => $this->getSharedCriteria($request, $req),
            ];
        })->filter(function($rel) {
            return $rel['similarity_score'] >= 20;
        })->sortByDesc('similarity_score')->values();

        return response()->json([
            'current_request' => [
                'id' => $request->id,
                'title' => $request->title,
                'department' => $request->user?->department,
            ],
            'related_requests' => $relations,
            'total_related' => $relations->count(),
        ]);
    }

    /**
     * GET /api/analytics/trends
     * Tendances temporelles et analyses historiques
     */
    public function trends(Request $request)
    {
        $period = $request->get('period', 12); // months
        $lang = $request->user()->lang ?? 'en';

        // Monthly submission trend
        $monthlySubmissions = IntakeRequest::select(
                DB::raw("DATE_FORMAT(created_at, '%Y-%m') as month"),
                DB::raw('count(*) as count')
            )
            ->where('created_at', '>=', Carbon::now()->subMonths($period))
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->map(function($item) use ($lang) {
                $date = Carbon::parse($item->month . '-01');
                return [
                    'month' => $lang === 'fr' 
                        ? $date->locale('fr')->format('F Y') 
                        : $date->format('F Y'),
                    'month_raw' => $item->month,
                    'count' => $item->count,
                ];
            });

        // Monthly approval trend
        $monthlyApprovals = IntakeRequest::select(
                DB::raw("DATE_FORMAT(updated_at, '%Y-%m') as month"),
                DB::raw('count(*) as count')
            )
            ->where('status', 'approved')
            ->where('updated_at', '>=', Carbon::now()->subMonths($period))
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('count', 'month')
            ->toArray();

        // Budget trend by month
        $budgetTrend = IntakeRequest::select(
                DB::raw("DATE_FORMAT(created_at, '%Y-%m') as month"),
                DB::raw('COALESCE(sum(estimated_budget), 0) as total')
            )
            ->where('created_at', '>=', Carbon::now()->subMonths($period))
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('total', 'month')
            ->toArray();

        // Score trend by month
        $scoreTrend = Score::select(
                DB::raw("DATE_FORMAT(created_at, '%Y-%m') as month"),
                DB::raw('AVG(final_score) as avg_score')
            )
            ->where('created_at', '>=', Carbon::now()->subMonths($period))
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('avg_score', 'month')
            ->toArray();

        // Department performance (approval rate by dept)
        $departmentPerformance = IntakeRequest::select(
                'users.department',
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(CASE WHEN intake_requests.status = "approved" THEN 1 ELSE 0 END) as approved'),
                DB::raw('SUM(CASE WHEN intake_requests.status = "rejected" THEN 1 ELSE 0 END) as rejected'),
            )
            ->join('users', 'intake_requests.user_id', '=', 'users.id')
            ->whereNotNull('users.department')
            ->groupBy('users.department')
            ->get()
            ->map(function($item) {
                return [
                    'department' => $item->department,
                    'total' => $item->total,
                    'approved' => $item->approved,
                    'rejected' => $item->rejected,
                    'approval_rate' => $item->total > 0 ? round(($item->approved / $item->total) * 100, 1) : 0,
                ];
            })
            ->sortByDesc('approval_rate')
            ->values();

        // Project type performance
        $typePerformance = IntakeRequest::select(
                'project_type',
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(CASE WHEN status = "approved" THEN 1 ELSE 0 END) as approved'),
                DB::raw('AVG(estimated_budget) as avg_budget'),
            )
            ->whereNotNull('project_type')
            ->groupBy('project_type')
            ->get()
            ->map(function($item) {
                return [
                    'project_type' => $item->project_type,
                    'total' => $item->total,
                    'approved' => $item->approved,
                    'avg_budget' => round($item->avg_budget ?? 0, 2),
                    'approval_rate' => $item->total > 0 ? round(($item->approved / $item->total) * 100, 1) : 0,
                ];
            });

        // Calculate projections (simple linear trend)
        $lastThreeMonths = $monthlySubmissions->take(-3)->pluck('count')->toArray();
        $avgMonthly = count($lastThreeMonths) > 0 ? array_sum($lastThreeMonths) / count($lastThreeMonths) : 0;
        $projectionNextMonth = round($avgMonthly);

        return response()->json([
            'monthly_submissions' => $monthlySubmissions,
            'monthly_approvals' => $monthlyApprovals,
            'budget_trend' => $budgetTrend,
            'score_trend' => $scoreTrend,
            'department_performance' => $departmentPerformance,
            'type_performance' => $typePerformance,
            'projection_next_month' => $projectionNextMonth,
            'avg_monthly_submissions' => round($monthlySubmissions->avg('count') ?? 0, 1),
        ]);
    }

    /**
     * GET /api/analytics/heatmap
     * Heatmap département vs type de projet
     */
    public function heatmap(Request $request)
    {
        $data = IntakeRequest::select(
                'users.department',
                'intake_requests.project_type',
                DB::raw('count(*) as count'),
                DB::raw('COALESCE(AVG(scores.final_score), 0) as avg_score')
            )
            ->join('users', 'intake_requests.user_id', '=', 'users.id')
            ->leftJoin('scores', 'intake_requests.id', '=', 'scores.intake_request_id')
            ->whereNotNull('users.department')
            ->whereNotNull('intake_requests.project_type')
            ->groupBy('users.department', 'intake_requests.project_type')
            ->get();

        $heatmap = [];
        $departments = [];
        $projectTypes = [];

        foreach ($data as $item) {
            if (!in_array($item->department, $departments)) {
                $departments[] = $item->department;
            }
            if (!in_array($item->project_type, $projectTypes)) {
                $projectTypes[] = $item->project_type;
            }

            $heatmap[] = [
                'department' => $item->department,
                'project_type' => $item->project_type,
                'count' => $item->count,
                'avg_score' => round($item->avg_score, 2),
            ];
        }

        return response()->json([
            'heatmap' => $heatmap,
            'departments' => $departments,
            'project_types' => $projectTypes,
        ]);
    }

    /**
     * Calculate average cycle time (days)
     */
    private function calculateAverageCycleTime()
    {
        $requests = IntakeRequest::whereIn('status', ['approved', 'rejected'])
            ->where('created_at', '>=', Carbon::now()->subMonths(6))
            ->get();

        if ($requests->isEmpty()) {
            return 0;
        }

        $totalDays = 0;
        $count = 0;

        foreach ($requests as $req) {
            $days = Carbon::parse($req->created_at)->diffInDays(Carbon::parse($req->updated_at));
            $totalDays += $days;
            $count++;
        }

        return $count > 0 ? round($totalDays / $count, 1) : 0;
    }

    /**
     * Calculate similarity between two requests
     */
    private function calculateSimilarity($req1, $req2)
    {
        $score = 0;
        $maxScore = 100;

        // Same department (30 points)
        if ($req1->user?->department && $req1->user?->department === $req2->user?->department) {
            $score += 30;
        }

        // Same project type (25 points)
        if ($req1->project_type && $req1->project_type === $req2->project_type) {
            $score += 25;
        }

        // Similar budget (20 points max)
        $budget1 = $req1->estimated_budget ?? 0;
        $budget2 = $req2->estimated_budget ?? 0;
        if ($budget1 > 0 && $budget2 > 0) {
            $diff = abs($budget1 - $budget2) / max($budget1, $budget2);
            if ($diff < 0.2) {
                $score += 20;
            } elseif ($diff < 0.5) {
                $score += 10;
            }
        }

        // Similar timeframe (15 points)
        $date1 = $req1->desired_delivery_date ? Carbon::parse($req1->desired_delivery_date) : null;
        $date2 = $req2->desired_delivery_date ? Carbon::parse($req2->desired_delivery_date) : null;
        if ($date1 && $date2) {
            $monthsDiff = abs($date1->diffInMonths($date2));
            if ($monthsDiff <= 2) {
                $score += 15;
            } elseif ($monthsDiff <= 6) {
                $score += 8;
            }
        }

        // Similar problem keywords (10 points)
        $keywords1 = $this->extractKeywords($req1->problem_statement ?? '');
        $keywords2 = $this->extractKeywords($req2->problem_statement ?? '');
        $commonKeywords = array_intersect($keywords1, $keywords2);
        if (count($commonKeywords) >= 2) {
            $score += 10;
        }

        return min($score, $maxScore);
    }

    /**
     * Extract keywords from text
     */
    private function extractKeywords($text)
    {
        $text = strtolower(strip_tags($text));
        $words = preg_split('/[^a-z]+/', $text, -1, PREG_SPLIT_NO_EMPTY);
        
        // Filter common words
        $stopWords = ['le', 'la', 'les', 'un', 'une', 'des', 'de', 'du', 'et', 'est', 'en', 'pour', 'avec', 'sur', 'dans', 'the', 'a', 'an', 'and', 'or', 'is', 'to', 'for', 'with', 'in'];
        $keywords = array_filter($words, function($word) use ($stopWords) {
            return strlen($word) > 3 && !in_array($word, $stopWords);
        });

        return array_unique(array_slice($keywords, 0, 20));
    }

    /**
     * Get shared criteria between two requests
     */
    private function getSharedCriteria($req1, $req2)
    {
        $criteria = [];

        if ($req1->user?->department && $req1->user?->department === $req2->user?->department) {
            $criteria[] = 'department';
        }

        if ($req1->project_type && $req1->project_type === $req2->project_type) {
            $criteria[] = 'project_type';
        }

        $budget1 = $req1->estimated_budget ?? 0;
        $budget2 = $req2->estimated_budget ?? 0;
        if ($budget1 > 0 && $budget2 > 0 && abs($budget1 - $budget2) / max($budget1, $budget2) < 0.3) {
            $criteria[] = 'budget';
        }

        return $criteria;
    }
}