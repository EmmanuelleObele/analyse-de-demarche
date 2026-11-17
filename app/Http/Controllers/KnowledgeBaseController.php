<?php

namespace App\Http\Controllers;

use App\Models\AnalysisSession;
use App\Models\CandidateFact;
use App\Models\InferenceRule;
use App\Models\KnowledgeChangeLog;
use App\Models\KnowledgeFact;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KnowledgeBaseController extends Controller
{
    public function index(): View
    {
        return view('connaissances', [
            'facts' => KnowledgeFact::query()->with('category')->orderBy('origin')->orderBy('code')->get(),
            'rules' => InferenceRule::query()->orderBy('priority')->orderBy('code')->get(),
            'candidates' => CandidateFact::query()
                ->with('category')
                ->withCount('observations')
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
                ->orderByDesc('occurrence_count')
                ->orderBy('id')
                ->get(),
            'sessions' => AnalysisSession::query()
                ->with(['participant', 'problem', 'answers.guidedQuestion', 'inferenceResults.problemCategory'])
                ->latest('id')
                ->paginate(20),
        ]);
    }

    public function approve(CandidateFact $candidateFact, Request $request): RedirectResponse
    {
        $request->validate(['justification' => ['required', 'string', 'max:500']]);

        DB::transaction(function () use ($candidateFact, $request): void {
            $candidate = CandidateFact::query()->lockForUpdate()->findOrFail($candidateFact->id);

            if ($candidate->status !== 'pending') {
                throw ValidationException::withMessages([
                    'candidate' => 'Seules les observations en attente peuvent être validées.',
                ]);
            }

            $duplicate = KnowledgeFact::query()->where('fingerprint', $candidate->fingerprint)->exists();
            $contradiction = KnowledgeFact::query()
                ->where('problem_category_id', $candidate->problem_category_id)
                ->where('code', $candidate->code)
                ->where('status', 'active')
                ->where('value', '!=', $candidate->value)
                ->exists();

            if ($duplicate || $contradiction) {
                $candidate->update([
                    'status' => $contradiction ? 'contradictory' : 'rejected',
                    'rejection_reason' => $contradiction
                        ? 'Une connaissance active contradictoire existe au moment de la validation.'
                        : 'Cette connaissance existe déjà dans la base active.',
                ]);

                KnowledgeChangeLog::query()->create([
                    'action' => $contradiction ? 'approval_blocked_contradiction' : 'approval_blocked_duplicate',
                    'entity_type' => 'candidate_fact',
                    'entity_id' => $candidate->id,
                    'payload' => ['admin_user_id' => $request->user()->id],
                    'analysis_session_id' => $candidate->last_analysis_session_id,
                ]);

                return;
            }

            KnowledgeFact::query()->create([
                'code' => $candidate->code,
                'value' => $candidate->value,
                'problem_category_id' => $candidate->problem_category_id,
                'origin' => 'validated_experiment',
                'status' => 'active',
                'fingerprint' => $candidate->fingerprint,
                'justification' => $request->string('justification')->toString(),
            ]);
            $candidate->update(['status' => 'accepted', 'rejection_reason' => null]);

            KnowledgeChangeLog::query()->create([
                'action' => 'candidate_fact_validated',
                'entity_type' => 'candidate_fact',
                'entity_id' => $candidate->id,
                'payload' => [
                    'admin_user_id' => $request->user()->id,
                    'justification' => $request->string('justification')->toString(),
                ],
                'analysis_session_id' => $candidate->last_analysis_session_id,
            ]);
        });

        return back()->with('status', 'La vérification de cette observation est terminée.');
    }

    public function reject(CandidateFact $candidateFact, Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($candidateFact, $request, $validated): void {
            $candidate = CandidateFact::query()->lockForUpdate()->findOrFail($candidateFact->id);

            if ($candidate->status !== 'pending') {
                throw ValidationException::withMessages([
                    'candidate' => 'Seules les observations en attente peuvent être rejetées.',
                ]);
            }

            $candidate->update([
                'status' => 'rejected',
                'rejection_reason' => $validated['rejection_reason'],
            ]);

            KnowledgeChangeLog::query()->create([
                'action' => 'candidate_fact_rejected',
                'entity_type' => 'candidate_fact',
                'entity_id' => $candidate->id,
                'payload' => [
                    'admin_user_id' => $request->user()->id,
                    'reason' => $validated['rejection_reason'],
                ],
                'analysis_session_id' => $candidate->last_analysis_session_id,
            ]);
        });

        return back()->with('status', 'L’observation a été rejetée et la décision a été journalisée.');
    }

    public function toggleRule(InferenceRule $inferenceRule, Request $request): RedirectResponse
    {
        $inferenceRule->update(['is_active' => ! $inferenceRule->is_active]);

        KnowledgeChangeLog::query()->create([
            'action' => $inferenceRule->is_active ? 'rule_activated' : 'rule_deactivated',
            'entity_type' => 'inference_rule',
            'entity_id' => $inferenceRule->id,
            'payload' => ['admin_user_id' => $request->user()->id],
        ]);

        return back()->with('status', 'L’état de la règle a été modifié.');
    }
}
