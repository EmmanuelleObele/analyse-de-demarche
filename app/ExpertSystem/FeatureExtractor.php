<?php

namespace App\ExpertSystem;

class FeatureExtractor
{
    /**
     * @param  array<string, mixed>  $answers
     */
    public function extract(array $answers): WorkingMemory
    {
        $selected = $answers['operations'];
        $memory = new WorkingMemory;

        $listedDataValues = $this->listedNumericValues($answers['data']);
        $listedDataCount = $this->countListedData($answers['data']);
        $multipleValues = in_array($answers['data_structure'], ['fixed_multiple', 'variable'], true)
            || ($listedDataCount !== null && $listedDataCount > 1);

        $memory->assert('data_structure', $answers['data_structure']);
        $memory->assert('data_type', $answers['data_type']);
        $memory->assert('result_type', $answers['result_type']);
        $memory->assert('multiple_values', $multipleValues);
        $memory->assert('listed_data_count', $listedDataCount);
        $memory->assert('listed_data_values', $listedDataValues);
        $memory->assert('declared_confidence', (int) $answers['confidence']);
        $memory->assert('has_arithmetic', array_intersect($selected, ['add', 'subtract', 'multiply', 'divide']) !== []);
        $memory->assert('has_add', in_array('add', $selected, true));
        $memory->assert('has_divide', in_array('divide', $selected, true));
        $memory->assert('has_compare', in_array('compare', $selected, true));
        $memory->assert('has_store', in_array('store', $selected, true));
        $memory->assert('has_count', in_array('count', $selected, true));
        $memory->assert('has_condition', in_array('condition', $selected, true));
        $memory->assert('has_repeat', in_array('repeat', $selected, true));
        $memory->assert('unknown_operations', in_array('unknown', $selected, true));
        $memory->assert('unknown_result', $answers['result_type'] === 'unknown');
        $memory->assert('unknown_data_structure', $answers['data_structure'] === 'unknown');
        $memory->assert('display_before_compute', $this->displayBeforeCompute($answers['operation_order'] ?? []));
        $memory->assert('example_status', $this->exampleStatus($answers));

        return $memory;
    }

    public function countListedData(string $data): ?int
    {
        $trimmedData = trim($data);

        if (mb_strtolower($trimmedData) === 'je ne sais pas') {
            return null;
        }

        $numericValues = $this->listedNumericValues($trimmedData);

        if ($numericValues !== null) {
            return count($numericValues);
        }

        $lines = preg_split('/\R/u', $trimmedData, -1, PREG_SPLIT_NO_EMPTY);

        if ($lines === false) {
            return null;
        }

        return count(array_filter($lines, static fn (string $line): bool => trim($line) !== ''));
    }

    /**
     * @return array<int, string>|null
     */
    private function listedNumericValues(string $data): ?array
    {
        $trimmedData = preg_replace('/\s+\bet\b\s+/iu', ';', trim($data));

        if (! is_string($trimmedData)) {
            return null;
        }

        $trimmedData = trim($trimmedData);

        if (mb_strtolower($trimmedData) === 'je ne sais pas' || preg_match('/^[\d\s,;.+-]+$/u', $trimmedData) !== 1) {
            return null;
        }

        $groups = preg_split('/[;\r\n]+/u', $trimmedData, -1, PREG_SPLIT_NO_EMPTY);

        if ($groups === false) {
            return null;
        }

        $values = [];

        foreach ($groups as $group) {
            $group = trim($group);
            $commaCount = substr_count($group, ',');
            $isCommaSeparatedList = $commaCount > 1 || preg_match('/,\s+/u', $group) === 1;
            $groupValues = $isCommaSeparatedList
                ? preg_split('/\s*,\s*/u', $group, -1, PREG_SPLIT_NO_EMPTY)
                : preg_split('/\s+/u', $group, -1, PREG_SPLIT_NO_EMPTY);

            if ($groupValues === false) {
                return null;
            }

            foreach ($groupValues as $value) {
                if (preg_match('/^[+-]?\d+(?:[.,]\d+)?$/u', $value) !== 1) {
                    return null;
                }

                $values[] = $value;
            }
        }

        return $values === [] ? null : $values;
    }

    /**
     * @param  array<int, string>  $order
     */
    private function displayBeforeCompute(array $order): bool
    {
        $displayIndex = array_search('display', $order, true);
        $computeIndexes = array_filter([
            array_search('add', $order, true),
            array_search('divide', $order, true),
            array_search('compare', $order, true),
            array_search('count', $order, true),
        ], static fn (int|string|false $index): bool => $index !== false);

        if ($displayIndex === false || $computeIndexes === []) {
            return false;
        }

        return $displayIndex < min($computeIndexes);
    }

    /**
     * @param  array<string, mixed>  $answers
     */
    private function exampleStatus(array $answers): string
    {
        if ($answers['result_type'] !== 'source_value') {
            return 'not_applicable';
        }

        preg_match_all('/(?<![\p{L}\p{N}_])[+-]?\d+(?:[.,]\d+)?(?![\p{L}\p{N}_])/u', $answers['example_data'], $inputMatches);
        preg_match_all('/(?<![\p{L}\p{N}_])[+-]?\d+(?:[.,]\d+)?(?![\p{L}\p{N}_])/u', $answers['example_result'], $resultMatches);

        if ($inputMatches[0] === [] || count($resultMatches[0]) !== 1) {
            return 'inconclusive';
        }

        $expectedValue = (float) str_replace(',', '.', $resultMatches[0][0]);
        $isPartOfInput = collect($inputMatches[0])->contains(
            static fn (string $value): bool => (float) str_replace(',', '.', $value) === $expectedValue,
        );

        return $isPartOfInput ? 'consistent' : 'review';
    }
}
