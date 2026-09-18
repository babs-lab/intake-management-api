<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Demande #{{ $request->id }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Helvetica Neue', Arial, sans-serif; font-size: 12px; line-height: 1.5; color: #333; }
        .header { display: flex; justify-content: space-between; align-items: center; padding: 20px 0; border-bottom: 3px solid #CC0000; margin-bottom: 20px; }
        .logo { font-size: 24px; font-weight: bold; color: #CC0000; }
        .header-info { text-align: right; font-size: 11px; color: #666; }
        .status { display: inline-block; padding: 4px 12px; border-radius: 4px; font-weight: bold; font-size: 11px; }
        .status-approved { background: #e8f5e9; color: #2e7d32; }
        .section { margin-bottom: 20px; }
        .section-title { font-size: 14px; font-weight: bold; color: #CC0000; border-bottom: 1px solid #eee; padding-bottom: 5px; margin-bottom: 10px; }
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .info-item { margin-bottom: 8px; }
        .info-label { font-weight: bold; color: #666; font-size: 10px; text-transform: uppercase; }
        .info-value { font-size: 12px; }
        .content-box { background: #f9f9f9; padding: 10px; border-radius: 4px; border: 1px solid #eee; }
        .score-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 10px; margin-top: 10px; }
        .score-item { text-align: center; padding: 10px; background: #f5f5f5; border-radius: 4px; }
        .score-value { font-size: 20px; font-weight: bold; color: #CC0000; }
        .score-label { font-size: 9px; color: #666; text-transform: uppercase; }
        .footer { margin-top: 30px; padding-top: 15px; border-top: 1px solid #eee; font-size: 10px; color: #999; text-align: center; }
        .chip { display: inline-block; padding: 2px 8px; border-radius: 3px; font-size: 10px; font-weight: bold; }
        .chip-strategic { background: #CC0000; color: white; }
        .chip-innovative { background: #7b1fa2; color: white; }
        .chip-process { background: #ed6c02; color: white; }
        .chip-change { background: #1976d2; color: white; }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">IT Intake Portal</div>
        <div class="header-info">
            <div><strong>Demande #{{ $request->id }}</strong></div>
            <div>Créé le: {{ \Carbon\Carbon::parse($request->created_at)->format('d/m/Y') }}</div>
            <div>Statut: <span class="status status-approved">{{ strtoupper($request->status) }}</span></div>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Informations générales</div>
        <div class="info-grid">
            <div class="info-item">
                <div class="info-label">Titre du projet</div>
                <div class="info-value">{{ $request->title }}</div>
            </div>
            <div class="info-item">
                <div class="info-label">Type de projet</div>
                <div class="info-value">
                    @if($request->project_type)
                        <span class="chip chip-{{ $request->project_type }}">
                            @if($request->project_type === 'strategic') Stratégique
                            @elseif($request->project_type === 'innovative') Innovant
                            @elseif($request->project_type === 'process_improvement') Amélioration de processus
                            @else Demande de changement
                            @endif
                        </span>
                    @else - @endif
                </div>
            </div>
            <div class="info-item">
                <div class="info-label">Demandeur</div>
                <div class="info-value">{{ $request->user->name ?? '-' }}</div>
            </div>
            <div class="info-item">
                <div class="info-label">Département</div>
                <div class="info-value">{{ $request->user->department ?? '-' }}</div>
            </div>
            <div class="info-item">
                <div class="info-label">Date de livraison souhaitée</div>
                <div class="info-value">{{ $request->desired_delivery_date ? \Carbon\Carbon::parse($request->desired_delivery_date)->format('d/m/Y') : '-' }}</div>
            </div>
            <div class="info-item">
                <div class="info-label">Budget estimé</div>
                <div class="info-value">{{ $request->estimated_budget ? number_format($request->estimated_budget, 0, ',', ' ') . ' €' : 'Non spécifié' }}</div>
            </div>
        </div>
    </div>

    @if($request->project_type === 'strategic' && $request->strategic_pillar)
    <div class="section">
        <div class="section-title">Pilier stratégique</div>
        <div class="content-box">{!! $request->strategic_pillar !!}</div>
    </div>
    @endif

    <div class="section">
        <div class="section-title">Étude de cas</div>
        <div class="info-item" style="margin-bottom: 15px;">
            <div class="info-label">Problème / Opportunité</div>
            <div class="content-box">{!! $request->problem_statement !!}</div>
        </div>
        <div class="info-item" style="margin-bottom: 15px;">
            <div class="info-label">Solution proposée</div>
            <div class="content-box">{!! $request->proposed_solution !!}</div>
        </div>
        <div class="info-item" style="margin-bottom: 15px;">
            <div class="info-label">Bénéfices / Valeur</div>
            <div class="content-box">{!! $request->benefits_value !!}</div>
        </div>
        <div class="info-item">
            <div class="info-label">Parties prenantes</div>
            <div class="content-box">{!! $request->stakeholders !!}</div>
        </div>
    </div>

    @if($request->pmoEnrichment)
    <div class="section">
        <div class="section-title">Enrichissement PMO</div>
        @if($request->pmoEnrichment->feature_requirements)
        <div class="info-item" style="margin-bottom: 10px;">
            <div class="info-label">Requirements fonctionnels</div>
            <div class="content-box">{!! $request->pmoEnrichment->feature_requirements !!}</div>
        </div>
        @endif
        @if($request->pmoEnrichment->objectives_goals)
        <div class="info-item" style="margin-bottom: 10px;">
            <div class="info-label">Objectifs</div>
            <div class="content-box">{!! $request->pmoEnrichment->objectives_goals !!}</div>
        </div>
        @endif
        @if($request->pmoEnrichment->resource_forecast)
        <div class="info-item" style="margin-bottom: 10px;">
            <div class="info-label">Prévision des ressources</div>
            <div class="content-box">{!! $request->pmoEnrichment->resource_forecast !!}</div>
        </div>
        @endif
        @if($request->pmoEnrichment->concept_note)
        <div class="info-item">
            <div class="info-label">Note de concept</div>
            <div class="content-box">{!! $request->pmoEnrichment->concept_note !!}</div>
        </div>
        @endif
    </div>
    @endif

    @if($request->scores && $request->scores->count() > 0)
    <div class="section">
        <div class="section-title">Évaluation</div>
        <div class="score-grid">
            @foreach($request->scores as $score)
            <div class="score-item">
                <div class="score-value">{{ $score->score }}</div>
                <div class="score-label">
                    @if($score->criteria === 'strategic_alignment') Alignement stratégique
                    @elseif($score->criteria === 'resource_availability') Disponibilité ressources
                    @elseif($score->criteria === 'duration') Durée
                    @elseif($score->criteria === 'complexity') Complexité
                    @else Soutien parties prenantes
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    <div class="footer">
        Document généré par IT Intake Portal - {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>
