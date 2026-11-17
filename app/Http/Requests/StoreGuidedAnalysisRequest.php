<?php

namespace App\Http\Requests;

use App\ExpertSystem\GuidedQuestionChoices;
use App\Models\Problem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreGuidedAnalysisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $problem = Problem::query()->find($this->input('problem_id'));

        if ($problem === null) {
            return;
        }

        $choices = app(GuidedQuestionChoices::class)->for($problem);
        $operationChoice = collect($choices['plans'])->firstWhere('value', $this->input('operation_choice'));
        $orderChoice = collect($choices['order_choices'])->firstWhere('value', $this->input('operation_order_choice'));

        if ($operationChoice !== null) {
            $this->merge(['operations' => $operationChoice['operations']]);
        }

        if ($orderChoice !== null) {
            $this->merge(['operation_order' => $orderChoice['order']]);
        }

        $this->merge(['example_data' => $this->input('data')]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $problem = Problem::query()->find($this->input('problem_id'));
        $choices = $problem === null
            ? ['fields' => [], 'operations' => [], 'coherent_operations' => [], 'plans' => [], 'order_choices' => []]
            : app(GuidedQuestionChoices::class)->for($problem);
        $choiceValues = array_map(
            static fn (array $options): array => array_column($options, 'value'),
            $choices['fields'],
        );
        $orderedOperationKeys = array_values(array_diff($choices['operations'], ['unknown']));

        return [
            'problem_id' => ['required', 'integer', Rule::exists('problems', 'id')],
            'consent' => ['required', 'accepted'],
            'education_level' => ['required', Rule::in(['debutant', 'intermediaire', 'avance'])],
            'reformulation' => ['required', 'string', Rule::in($choiceValues['reformulation'] ?? [])],
            'data' => ['required', 'string', Rule::in($choiceValues['data'] ?? [])],
            'data_structure' => ['required', 'string', Rule::in($choiceValues['data_structure'] ?? [])],
            'data_type' => ['required', 'string', Rule::in($choiceValues['data_type'] ?? [])],
            'objective' => ['required', 'string', Rule::in($choiceValues['objective'] ?? [])],
            'result_type' => ['required', 'string', Rule::in($choiceValues['result_type'] ?? [])],
            'operations' => ['required', 'array', 'min:1'],
            'operations.*' => ['required', 'string', Rule::in($choices['operations'])],
            'operation_order' => ['sometimes', 'array'],
            'operation_order.*' => ['required', 'string', Rule::in($orderedOperationKeys), 'distinct'],
            'operation_choice' => ['sometimes', 'string', Rule::in(array_column($choices['plans'], 'value'))],
            'operation_order_choice' => ['sometimes', 'string', Rule::in(array_column($choices['order_choices'], 'value'))],
            'example_data' => ['required', 'string', Rule::in($choiceValues['example_data'] ?? [])],
            'example_result' => ['required', 'string', Rule::in($choiceValues['example_result'] ?? [])],
            'confidence' => ['required', 'integer', 'between:1,5'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'consent.required' => 'Le consentement est nécessaire pour participer à cette expérimentation.',
            'consent.accepted' => 'Coche la case de consentement pour participer.',
            'education_level.required' => 'Indique ton niveau d’expérience en algorithmique.',
            'education_level.in' => 'Choisis un niveau proposé.',
            'reformulation.required' => 'Choisis la reformulation qui correspond le mieux au problème.',
            'reformulation.in' => 'Choisis une reformulation proposée pour ce problème.',
            'data.required' => 'Choisis les données qui correspondent au problème.',
            'data.in' => 'Choisis les données proposées pour ce problème.',
            'data_structure.required' => 'Choisis la structure des données, ou « Je ne sais pas ».',
            'data_structure.in' => 'Choisis une structure proposée pour ce problème.',
            'data_type.required' => 'Choisis le type de données, ou « Je ne sais pas ».',
            'data_type.in' => 'Choisis un type de données proposé pour ce problème.',
            'objective.required' => 'Choisis le résultat recherché.',
            'objective.in' => 'Choisis un résultat proposé pour ce problème.',
            'result_type.required' => 'Choisis la nature du résultat, ou « Je ne sais pas ».',
            'result_type.in' => 'Choisis une nature de résultat proposée pour ce problème.',
            'operations.required' => 'Choisis une démarche parmi les propositions.',
            'operations.*.in' => 'Choisis uniquement une démarche proposée pour ce problème.',
            'operation_choice.in' => 'Choisis une démarche proposée pour ce problème.',
            'operation_order_choice.in' => 'Choisis un ordre proposé pour ce problème.',
            'example_data.required' => 'Choisis un exemple de données.',
            'example_data.in' => 'Choisis un exemple proposé pour ce problème.',
            'example_result.required' => 'Choisis le résultat de cet exemple.',
            'example_result.in' => 'Choisis un résultat proposé pour cet exemple.',
            'confidence.required' => 'Indique ton degré de confiance.',
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $selectedOperations = $this->input('operations', []);

                if (in_array('unknown', $selectedOperations, true) && count($selectedOperations) > 1) {
                    $validator->errors()->add('operations', '« Je ne sais pas » ne peut pas être coché avec une autre opération.');
                }

                if ($this->filled('operation_choice') || $this->filled('operation_order_choice')) {
                    if (! $this->filled('operation_choice') || ! $this->filled('operation_order_choice')) {
                        $validator->errors()->add('operation_choice', 'Choisis une démarche et un ordre parmi les propositions.');
                    }

                    return;
                }

                $submittedOrder = $this->input('operation_order', []);
                $expectedOrderItems = array_values(array_diff($selectedOperations, ['unknown']));

                if ($submittedOrder !== [] && (
                    count($submittedOrder) !== count($expectedOrderItems)
                    || array_diff($expectedOrderItems, $submittedOrder) !== []
                    || array_diff($submittedOrder, $expectedOrderItems) !== []
                )) {
                    $validator->errors()->add('operation_order', 'L’ordre doit contenir une fois chacune des opérations cochées.');
                }
            },
        ];
    }
}
