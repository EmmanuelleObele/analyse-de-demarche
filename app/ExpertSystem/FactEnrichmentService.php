<?php

namespace App\ExpertSystem;

use App\Models\AnalysisSession;
use App\Models\CandidateFact;
use App\Models\CandidateFactObservation;
use App\Models\InferenceResult;
use App\Models\KnowledgeChangeLog;
use App\Models\KnowledgeFact;
use App\Models\ProblemCategory;
use Illuminate\Support\Facades\DB;

class FactEnrichmentService
{
    private const AUTO_ACCEPT_THRESHOLD = 3;

    /**
     * Observations never become truths on a single student answer.
     *
     * @return array{accepted: int, rejected: int, pending: int}
     */
    public function process(AnalysisSession $session, WorkingMemory $memory): array
    {
        if ($session->experiment_participant_id === null) {
            return ['accepted' => 0, 'rejected' => 0, 'pending' => 0];
        }

        $selected = $session->inferenceResults
            ->firstWhere('is_selected', true);

        if (! $selected instanceof InferenceResult || $selected->problem_category_id === null) {
            return ['accepted' => 0, 'rejected' => 0, 'pending' => 0];
        }

        if ($memory->equals('unknown_operations', true) || $memory->equals('unknown_result', true)) {
            return ['accepted' => 0, 'rejected' => 0, 'pending' => 0];
        }

        $summary = ['accepted' => 0, 'rejected' => 0, 'pending' => 0];
        $observations = [
            ['code' => 'observed.data_type', 'value' => (string) $memory->value('data_type')],
            ['code' => 'observed.result_type', 'value' => (string) $memory->value('result_type')],
            ['code' => 'observed.data_structure', 'value' => (string) $memory->value('data_structure')],
        ];

        foreach ($observations as $observation) {
            if (in_array($observation['value'], ['unknown', 'other', ''], true)) {
                continue;
            }

            $result = $this->ingest(
                $session,
                $selected->problemCategory,
                $observation['code'],
                $observation['value'],
            );
            $summary[$result]++;
        }

        return $summary;
    }

    /**
     * @return 'accepted'|'rejected'|'pending'
     */
    private function ingest(AnalysisSession $session, ProblemCategory $category, string $code, string $value): string
    {
        return DB::transaction(function () use ($session, $category, $code, $value): string {
            $fingerprint = $this->fingerprint($category->id, $code, $value);
            $existingFact = KnowledgeFact::query()->where('fingerprint', $fingerprint)->first();

            if ($existingFact !== null) {
                $this->log($session, 'duplicate_skipped', 'knowledge_fact', $existingFact->id, [
                    'fingerprint' => $fingerprint,
                ]);

                return 'rejected';
            }

            $candidate = CandidateFact::query()->firstOrNew(['fingerprint' => $fingerprint]);

            if ($candidate->status === 'rejected') {
                $this->log($session, 'rejected_candidate_observation_skipped', 'candidate_fact', $candidate->id, [
                    'fingerprint' => $fingerprint,
                ]);

                return 'rejected';
            }

            $candidate->code = $code;
            $candidate->value = $value;
            $candidate->problem_category_id = $category->id;
            $candidate->last_analysis_session_id = $session->id;
            $candidate->save();

            CandidateFactObservation::query()->firstOrCreate(
                [
                    'candidate_fact_id' => $candidate->id,
                    'experiment_participant_id' => $session->experiment_participant_id,
                ],
                ['analysis_session_id' => $session->id],
            );
            $candidate->occurrence_count = $candidate->observations()->count();

            $activeContradictionExists = KnowledgeFact::query()
                ->where('problem_category_id', $category->id)
                ->where('code', $code)
                ->where('status', 'active')
                ->where('value', '!=', $value)
                ->exists();
            $conflictingCandidates = CandidateFact::query()
                ->where('problem_category_id', $category->id)
                ->where('code', $code)
                ->where('value', '!=', $value)
                ->whereIn('status', ['pending', 'accepted', 'contradictory'])
                ->get();
            $candidateContradictionExists = $conflictingCandidates->isNotEmpty();

            if ($activeContradictionExists || $candidateContradictionExists) {
                $candidate->status = 'pending';
                $candidate->rejection_reason = 'Une réponse différente existe pour ce fait. À examiner avant tout ajout automatique.';
                $candidate->save();

                foreach ($conflictingCandidates->whereIn('status', ['pending', 'contradictory']) as $conflictingCandidate) {
                    $conflictingCandidate->status = 'pending';
                    $conflictingCandidate->rejection_reason = 'Une réponse différente existe pour ce fait. À examiner avant tout ajout automatique.';
                    $conflictingCandidate->save();

                    $this->log($session, 'candidate_fact_contradiction_pending', 'candidate_fact', $conflictingCandidate->id, [
                        'fingerprint' => $conflictingCandidate->fingerprint,
                        'conflicting_candidate_id' => $candidate->id,
                    ]);
                }

                $this->log($session, 'candidate_fact_contradiction_pending', 'candidate_fact', $candidate->id, [
                    'fingerprint' => $fingerprint,
                    'distinct_participants' => $candidate->occurrence_count,
                ]);

                return 'pending';
            }

            if ($candidate->occurrence_count < self::AUTO_ACCEPT_THRESHOLD) {
                $candidate->status = 'pending';
                $candidate->rejection_reason = null;
                $candidate->save();
                $this->log($session, 'candidate_recorded', 'candidate_fact', $candidate->id, [
                    'fingerprint' => $fingerprint,
                    'distinct_participants' => $candidate->occurrence_count,
                    'acceptance_threshold' => self::AUTO_ACCEPT_THRESHOLD,
                ]);

                return 'pending';
            }

            KnowledgeFact::query()->create([
                'code' => $candidate->code,
                'value' => $candidate->value,
                'problem_category_id' => $candidate->problem_category_id,
                'origin' => 'automatic_experiment',
                'status' => 'active',
                'fingerprint' => $candidate->fingerprint,
                'justification' => 'Observé chez '.$candidate->occurrence_count.' participants différents.',
            ]);
            $candidate->status = 'accepted';
            $candidate->rejection_reason = null;
            $candidate->save();
            $this->log($session, 'candidate_fact_auto_accepted', 'candidate_fact', $candidate->id, [
                'fingerprint' => $fingerprint,
                'distinct_participants' => $candidate->occurrence_count,
                'acceptance_threshold' => self::AUTO_ACCEPT_THRESHOLD,
            ]);

            return 'accepted';
        });
    }

    public function fingerprint(int $categoryId, string $code, string $value): string
    {
        return hash('sha256', $categoryId.'|'.$code.'|'.mb_strtolower(trim($value)));
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function log(AnalysisSession $session, string $action, string $entityType, ?int $entityId, array $payload): void
    {
        KnowledgeChangeLog::query()->create([
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'payload' => $payload,
            'analysis_session_id' => $session->id,
        ]);
    }
}
