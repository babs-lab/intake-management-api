<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\IntakeRequest;
use App\Models\PmoEnrichment;
use App\Models\Score;
use App\Models\StatusHistory;
use App\Models\Notification;
use Illuminate\Http\Request;

class PmoController extends Controller
{
    public function enrich(Request $request, IntakeRequest $intakeRequest)
    {
        $request->validate([
            'feature_requirements' => 'nullable|string',
            'objectives_goals' => 'nullable|string',
            'resource_forecast' => 'nullable|string',
            'concept_note' => 'nullable|string',
        ]);

        $enrichment = PmoEnrichment::updateOrCreate(
            ['intake_request_id' => $intakeRequest->id],
            [
                'pmo_user_id' => $request->user()->id,
                'feature_requirements' => $request->feature_requirements,
                'objectives_goals' => $request->objectives_goals,
                'resource_forecast' => $request->resource_forecast,
                'concept_note' => $request->concept_note,
            ]
        );

        if ($intakeRequest->status === 'submitted') {
            $oldStatus = $intakeRequest->status;
            $intakeRequest->update(['status' => 'enriched']);
            
            StatusHistory::create([
                'intake_request_id' => $intakeRequest->id,
                'user_id' => $request->user()->id,
                'old_status' => $oldStatus,
                'new_status' => 'enriched',
                'comment' => 'Request enriched by PMO',
            ]);

            Notification::create([
                'user_id' => $intakeRequest->user_id,
                'intake_request_id' => $intakeRequest->id,
                'type' => 'status_change',
                'message' => 'Your request has been enriched by PMO',
            ]);
        }

        if ($intakeRequest->status === 'rework') {
            $oldStatus = $intakeRequest->status;

            // Check if the rework was targeted at PMO
            $lastRework = StatusHistory::where('intake_request_id', $intakeRequest->id)
                ->where('new_status', 'rework')
                ->orderBy('created_at', 'desc')
                ->first();

            $reworkTarget = $lastRework ? $lastRework->rework_target : 'requester';

            // If rework was for PMO and a score already exists, go back to 'scored'
            // so the approver can act again without re-scoring
            $hasExistingScore = Score::where('intake_request_id', $intakeRequest->id)->exists();
            $newStatus = ($reworkTarget === 'pmo' && $hasExistingScore) ? 'scored' : 'enriched';

            $intakeRequest->update(['status' => $newStatus]);

            StatusHistory::create([
                'intake_request_id' => $intakeRequest->id,
                'user_id' => $request->user()->id,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'comment' => 'PMO updated enrichment after rework',
            ]);

            // Notify approvers that PMO has updated the enrichment
            $approvers = \App\Models\User::role('approver')->get();
            foreach ($approvers as $approver) {
                Notification::create([
                    'user_id' => $approver->id,
                    'intake_request_id' => $intakeRequest->id,
                    'type' => 'status_change',
                    'message' => 'PMO has updated the enrichment. The request is ready for your review.',
                ]);
            }

            // Also notify the requester
            Notification::create([
                'user_id' => $intakeRequest->user_id,
                'intake_request_id' => $intakeRequest->id,
                'type' => 'status_change',
                'message' => 'PMO has updated the enrichment for your request',
            ]);
        }

        return response()->json($enrichment->load('pmoUser'));
    }

    public function score(Request $request, IntakeRequest $intakeRequest)
    {
        $request->validate([
            'strategic_alignment' => 'required|integer|min:1|max:5',
            'resource_availability' => 'required|integer|min:1|max:5',
            'duration' => 'required|integer|min:1|max:5',
            'complexity' => 'required|integer|min:1|max:5',
            'stakeholder_support' => 'required|integer|min:1|max:5',
        ]);

        $finalScore = Score::calculateFinalScore(
            $request->strategic_alignment,
            $request->resource_availability,
            $request->duration,
            $request->complexity,
            $request->stakeholder_support
        );

        $score = Score::updateOrCreate(
            ['intake_request_id' => $intakeRequest->id],
            [
                'scored_by' => $request->user()->id,
                'strategic_alignment' => $request->strategic_alignment,
                'resource_availability' => $request->resource_availability,
                'duration' => $request->duration,
                'complexity' => $request->complexity,
                'stakeholder_support' => $request->stakeholder_support,
                'final_score' => $finalScore,
            ]
        );

        if ($intakeRequest->status === 'enriched') {
            $oldStatus = $intakeRequest->status;
            $intakeRequest->update(['status' => 'scored']);
            
            StatusHistory::create([
                'intake_request_id' => $intakeRequest->id,
                'user_id' => $request->user()->id,
                'old_status' => $oldStatus,
                'new_status' => 'scored',
                'comment' => 'Request scored by PMO',
            ]);

            Notification::create([
                'user_id' => $intakeRequest->user_id,
                'intake_request_id' => $intakeRequest->id,
                'type' => 'status_change',
                'message' => 'Your request has been scored by PMO',
            ]);
        }

        if ($intakeRequest->status === 'scored' || $intakeRequest->status === 'rework') {
            Notification::create([
                'user_id' => $intakeRequest->user_id,
                'intake_request_id' => $intakeRequest->id,
                'type' => 'status_change',
                'message' => $intakeRequest->status === 'fr' ? 'La note de votre demande a été mise à jour par le PMO' : 'Your request score has been updated by PMO',
            ]);
        }

        return response()->json($score->load('scorer'));
    }

    public function updateStatus(Request $request, IntakeRequest $intakeRequest)
    {
        $request->validate([
            'status' => 'required|in:approved,pending,rework,rejected,rework_resubmitted',
            'comment' => 'nullable|string',
            'rework_target' => 'nullable|in:requester,pmo',
        ]);

        $oldStatus = $intakeRequest->status;
        $reworkTarget = $request->rework_target ?? 'requester';
        
        $intakeRequest->update(['status' => $request->status]);

        StatusHistory::create([
            'intake_request_id' => $intakeRequest->id,
            'user_id' => $request->user()->id,
            'old_status' => $oldStatus,
            'new_status' => $request->status,
            'comment' => $request->comment,
            'rework_target' => $reworkTarget,
        ]);

        $statusMessages = [
            'approved' => 'Your request has been approved!',
            'pending' => 'Your request is pending due to resource constraints',
            'rework' => 'Your request requires additional information',
            'rejected' => 'Your request has been rejected',
            'rework_resubmitted' => 'The request has been updated and resubmitted after rework',
        ];

        $statusMessagesFr = [
            'approved' => 'Votre demande a été approuvée!',
            'pending' => 'Votre demande est en attente en raison de contraintes de ressources',
            'rework' => 'Votre demande nécessite des informations supplémentaires',
            'rejected' => 'Votre demande a été rejetée',
            'rework_resubmitted' => 'La demande a été mise à jour et resubmitée après rework',
        ];

        $reworkMessages = [
            'requester' => $request->user()->lang === 'fr' ? 'Votre demande nécessite des modifications. Veuillez la modifier.' : 'Your request requires modifications. Please edit it.',
            'pmo' => $request->user()->lang === 'fr' ? 'L\'enrichissement de votre demande nécessite des modifications. Veuillez le modifier.' : 'The enrichment of your request requires modifications. Please edit it.',
        ];

        if ($request->status === 'rework') {
            if ($reworkTarget === 'pmo') {
                $pmoUsers = \App\Models\User::role('pmo')->get();
                foreach ($pmoUsers as $pmo) {
                    Notification::create([
                        'user_id' => $pmo->id,
                        'intake_request_id' => $intakeRequest->id,
                        'type' => 'rework',
                        'message' => $reworkMessages['pmo'],
                    ]);
                }
            } else {
                Notification::create([
                    'user_id' => $intakeRequest->user_id,
                    'intake_request_id' => $intakeRequest->id,
                    'type' => 'rework',
                    'message' => $reworkMessages['requester'],
                ]);
            }
        } elseif ($request->status === 'rework_resubmitted') {
            // Notifier l'approver que le demandeur a resubmité
            $approverUsers = \App\Models\User::role('approver')->get();
            foreach ($approverUsers as $approver) {
                $message = $request->user()->lang === 'fr'
                    ? 'Le demandeur a modifié et resubmité la demande après rework.'
                    : 'The requester has modified and resubmitted the request after rework.';
                Notification::create([
                    'user_id' => $approver->id,
                    'intake_request_id' => $intakeRequest->id,
                    'type' => 'rework_resubmitted',
                    'message' => $message,
                ]);
            }
        } else {
            $message = $request->user()->lang === 'fr' ? $statusMessagesFr[$request->status] : $statusMessages[$request->status];
            Notification::create([
                'user_id' => $intakeRequest->user_id,
                'intake_request_id' => $intakeRequest->id,
                'type' => 'status_change',
                'message' => $message,
            ]);
        }

        return response()->json($intakeRequest->load('user'));
    }
}
