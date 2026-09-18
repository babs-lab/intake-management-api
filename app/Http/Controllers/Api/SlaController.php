<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SlaConfiguration;
use App\Models\Holiday;
use App\Models\IntakeRequest;
use App\Models\StatusHistory;
use Illuminate\Http\Request;
use Carbon\Carbon;

class SlaController extends Controller
{
    public function __construct()
    {
        // Middleware handled in routes
    }

    /**
     * GET /api/sla/config
     * Liste des configurations SLA
     */
    public function index()
    {
        $configs = SlaConfiguration::orderBy('status_from')->get()->map(function($config) {
            return [
                'id' => $config->id,
                'status_from' => $config->status_from,
                'status_to' => $config->status_to,
                'max_hours' => $config->max_hours,
                'max_days' => $config->max_days,
                'is_active' => $config->is_active,
            ];
        });

        return response()->json($configs);
    }

    /**
     * POST /api/sla/config
     * Créer ou mettre à jour une configuration SLA
     */
    public function store(Request $request)
    {
        $request->validate([
            'status_from' => 'required|string',
            'status_to' => 'required|string',
            'max_hours' => 'required|integer|min:1',
            'is_active' => 'boolean',
        ]);

        $config = SlaConfiguration::updateOrCreate(
            ['status_from' => $request->status_from, 'status_to' => $request->status_to],
            [
                'max_hours' => $request->max_hours,
                'is_active' => $request->is_active ?? true,
            ]
        );

        return response()->json([
            'message' => 'Configuration SLA mise à jour',
            'config' => $config,
        ]);
    }

    /**
     * GET /api/sla/status/{id}
     * Statut SLA d'une demande spécifique
     */
    public function status(IntakeRequest $intakeRequest)
    {
        $result = $this->calculateSlaStatus($intakeRequest);
        
        return response()->json($result);
    }

    /**
     * GET /api/sla/breaches
     * Liste des SLA dépassés et à risque
     */
    public function breaches(Request $request)
    {
        $status = $request->get('status', 'all'); // all, breached, at_risk
        
        $requests = IntakeRequest::whereIn('status', ['submitted', 'enriched', 'scored', 'pending', 'rework', 'rework_resubmitted'])
            ->with(['user', 'statusHistory'])
            ->get();

        $breaches = [];
        $atRisk = [];
        $onTrack = [];

        foreach ($requests as $request) {
            $slaInfo = $this->calculateSlaStatus($request);
            
            if ($slaInfo['is_breached']) {
                $breaches[] = $slaInfo;
            } elseif ($slaInfo['percentage'] >= 80) {
                $atRisk[] = $slaInfo;
            } else {
                $onTrack[] = $slaInfo;
            }
        }

        if ($status === 'breached') {
            return response()->json($breaches);
        } elseif ($status === 'at_risk') {
            return response()->json($atRisk);
        }

        return response()->json([
            'breached' => $breaches,
            'at_risk' => $atRisk,
            'on_track' => $onTrack,
            'summary' => [
                'total' => count($breaches) + count($atRisk) + count($onTrack),
                'breached_count' => count($breaches),
                'at_risk_count' => count($atRisk),
                'on_track_count' => count($onTrack),
            ],
        ]);
    }

    /**
     * GET /api/sla/overview
     * Vue d'ensemble des SLA (stats globales)
     */
    public function overview()
    {
        $requests = IntakeRequest::whereIn('status', ['submitted', 'enriched', 'scored', 'pending', 'rework', 'rework_resubmitted'])
            ->with(['user', 'statusHistory'])
            ->get();

        $breached = 0;
        $atRisk = 0;
        $onTrack = 0;
        $totalHours = 0;
        $totalOverdueHours = 0;

        foreach ($requests as $request) {
            $slaInfo = $this->calculateSlaStatus($request);
            
            if ($slaInfo['is_breached']) {
                $breached++;
                $totalOverdueHours += abs($slaInfo['remaining_hours']);
            } elseif ($slaInfo['percentage'] >= 80) {
                $atRisk++;
            } else {
                $onTrack++;
            }
            $totalHours += $slaInfo['max_hours'];
        }

        return response()->json([
            'total_active' => $requests->count(),
            'breached' => $breached,
            'at_risk' => $atRisk,
            'on_track' => $onTrack,
            'compliance_rate' => $requests->count() > 0 ? round(($onTrack / $requests->count()) * 100, 1) : 0,
            'total_overdue_hours' => $totalOverdueHours,
        ]);
    }

    /**
     * GET /api/holidays
     * Liste des jours fériés
     */
    public function holidays(Request $request)
    {
        $year = $request->get('year', Carbon::now()->year);
        
        $holidays = Holiday::whereYear('date', $year)
            ->orderBy('date')
            ->get()
            ->map(function($holiday) {
                return [
                    'id' => $holiday->id,
                    'date' => $holiday->date,
                    'name' => $holiday->name,
                    'name_en' => $holiday->name_en,
                ];
            });

        return response()->json($holidays);
    }

    /**
     * POST /api/holidays
     * Créer un jour férié
     */
    public function storeHoliday(Request $request)
    {
        $request->validate([
            'date' => 'required|date|unique:holidays,date',
            'name' => 'required|string',
            'name_en' => 'required|string',
        ]);

        $holiday = Holiday::create($request->all());

        return response()->json([
            'message' => 'Jour férié créé',
            'holiday' => $holiday,
        ]);
    }

    /**
     * PUT /api/holidays/{id}
     * Mettre à jour un jour férié
     */
    public function updateHoliday(Request $request, Holiday $holiday)
    {
        $request->validate([
            'date' => 'sometimes|date|unique:holidays,date,' . $holiday->id,
            'name' => 'sometimes|string',
            'name_en' => 'sometimes|string',
        ]);

        $holiday->update($request->all());

        return response()->json([
            'message' => 'Jour férié mis à jour',
            'holiday' => $holiday,
        ]);
    }

    /**
     * DELETE /api/holidays/{id}
     * Supprimer un jour férié
     */
    public function destroyHoliday(Holiday $holiday)
    {
        $holiday->delete();

        return response()->json(['message' => 'Jour férié supprimé']);
    }

    /**
     * Calcul du statut SLA pour une demande
     */
    private function calculateSlaStatus(IntakeRequest $request)
    {
        $currentStatus = $request->status;
        
        // Trouver le statut précédent et la transition
        $lastHistory = $request->statusHistory()
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$lastHistory) {
            return $this->defaultSlaInfo($request, null);
        }

        $transition = SlaConfiguration::getSlaForTransition($lastHistory->old_status, $currentStatus);
        
        // Pour les rework, chercher la transition depuis rework
        if (!$transition && in_array($currentStatus, ['rework_resubmitted'])) {
            $reworkHistory = $request->statusHistory()
                ->where('new_status', 'rework')
                ->orderBy('created_at', 'desc')
                ->first();
            
            if ($reworkHistory) {
                $transition = SlaConfiguration::getSlaForTransition('rework', 'rework_resubmitted');
                if ($transition) {
                    $lastHistory = $reworkHistory;
                }
            }
        }

        if (!$transition) {
            return $this->defaultSlaInfo($request, $lastHistory);
        }

        $statusChangedAt = Carbon::parse($lastHistory->created_at);
        $now = Carbon::now();
        
        // Calculer les heures ouvrables
        $businessHours = $this->calculateBusinessHours($statusChangedAt, $now);
        $maxHours = $transition->max_hours;
        $remainingHours = $maxHours - $businessHours;
        $percentage = ($businessHours / $maxHours) * 100;

        return [
            'request_id' => $request->id,
            'title' => $request->title,
            'current_status' => $currentStatus,
            'status_from' => $lastHistory->old_status,
            'status_to' => $currentStatus,
            'status_changed_at' => $statusChangedAt->toIso8601String(),
            'max_hours' => $maxHours,
            'max_days' => round($maxHours / 24, 1),
            'business_hours_used' => $businessHours,
            'remaining_hours' => $remainingHours,
            'percentage' => round($percentage, 1),
            'is_breached' => $remainingHours < 0,
            'is_at_risk' => $percentage >= 80 && !$this->isTerminalStatus($currentStatus),
            'is_on_track' => $percentage < 80 && !$this->isTerminalStatus($currentStatus),
            'is_terminal' => $this->isTerminalStatus($currentStatus),
        ];
    }

    private function defaultSlaInfo(IntakeRequest $request, $lastHistory)
    {
        $createdAt = Carbon::parse($request->created_at);
        $now = Carbon::now();
        $businessHours = $this->calculateBusinessHours($createdAt, $now);
        
        return [
            'request_id' => $request->id,
            'title' => $request->title,
            'current_status' => $request->status,
            'status_from' => 'created',
            'status_to' => $request->status,
            'status_changed_at' => $createdAt->toIso8601String(),
            'max_hours' => 0,
            'max_days' => 0,
            'business_hours_used' => $businessHours,
            'remaining_hours' => 0,
            'percentage' => 0,
            'is_breached' => false,
            'is_at_risk' => false,
            'is_on_track' => true,
            'is_terminal' => $this->isTerminalStatus($request->status),
        ];
    }

    private function isTerminalStatus($status)
    {
        return in_array($status, ['approved', 'rejected']);
    }

    /**
     * Calcul des heures ouvrables (hors weekends et jours fériés)
     */
    private function calculateBusinessHours(Carbon $start, Carbon $end)
    {
        $hours = 0;
        $current = $start->copy();
        
        while ($current->lt($end)) {
            if ($current->isWeekday() && !Holiday::isHoliday($current->toDateString())) {
                // Si on est dans la même journée, ajouter les heures restantes
                if ($current->isSameDay($start)) {
                    $hours += max(0, 17 - $current->hour); // Fin de journée à 17h
                } elseif ($current->isSameDay($end)) {
                    $hours += min(8, $end->hour); // Heures jusqu'à maintenant
                } else {
                    $hours += 8; // Journée complète
                }
            }
            $current->addHour();
        }
        
        // Alternative plus simple : nombre de jours ouvrables * 8
        return $this->countBusinessDaysSimple($start, $end) * 8;
    }

    private function countBusinessDaysSimple(Carbon $start, Carbon $end)
    {
        $days = 0;
        $current = $start->copy();
        
        while ($current->lte($end)) {
            if ($current->isWeekday() && !Holiday::isHoliday($current->toDateString())) {
                $days++;
            }
            $current->addDay();
        }
        
        return $days;
    }
}