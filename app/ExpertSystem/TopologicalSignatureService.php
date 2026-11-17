<?php

namespace App\ExpertSystem;

class TopologicalSignatureService
{
    private const MAX_SQUARED_DISTANCE = 5;

    private const OPERATION_FEATURES = [
        'read' => [1, 0, 0, 0, 0, 0],
        'add' => [0, 1, 0, 0, 0, 0],
        'subtract' => [0, 1, 0, 0, 0, 0],
        'multiply' => [0, 1, 0, 0, 0, 0],
        'divide' => [0, 1, 0, 0, 0, 0],
        'remainder' => [0, 1, 0, 0, 0, 0],
        'compare' => [0, 0, 1, 0, 0, 0],
        'store' => [0, 0, 0, 1, 0, 0],
        'count' => [0, 1, 0, 1, 0, 0],
        'condition' => [0, 0, 1, 0, 0, 0],
        'repeat' => [0, 0, 0, 0, 1, 0],
        'search' => [1, 0, 1, 0, 0, 0],
        'display' => [0, 0, 0, 0, 0, 1],
    ];

    /**
     * @param  array<int, string>  $operationOrder
     * @return array{
     *     version: int,
     *     status: string,
     *     method: string,
     *     point_count: int,
     *     betti_numbers: array{h0: int, h1: int}|null,
     *     diagrams: array{h0: array<int, array{birth: float, death: float}>, h1: array<int, array{birth: float, death: float}>},
     *     message: string|null
     * }
     */
    public function analyze(array $operationOrder): array
    {
        $operationOrder = array_values($operationOrder);
        $method = 'Vietoris–Rips, homologie persistante H0/H1 sur F2';
        $emptyDiagrams = ['h0' => [], 'h1' => []];

        if (count($operationOrder) < 3) {
            return [
                'version' => 1,
                'status' => 'insufficient',
                'method' => $method,
                'point_count' => count($operationOrder),
                'betti_numbers' => null,
                'diagrams' => $emptyDiagrams,
                'message' => 'Il faut au moins trois étapes ordonnées pour calculer une signature expérimentale.',
            ];
        }

        foreach ($operationOrder as $operation) {
            if (! isset(self::OPERATION_FEATURES[$operation])) {
                return [
                    'version' => 1,
                    'status' => 'unsupported',
                    'method' => $method,
                    'point_count' => count($operationOrder),
                    'betti_numbers' => null,
                    'diagrams' => $emptyDiagrams,
                    'message' => 'Une opération choisie n’a pas encore de représentation dans le modèle expérimental.',
                ];
            }
        }

        $points = $this->pointsFor($operationOrder);
        $distances = $this->distanceMatrix($points);
        $diagrams = $this->persistenceDiagrams($distances);

        return [
            'version' => 1,
            'status' => 'computed',
            'method' => $method,
            'point_count' => count($points),
            'betti_numbers' => [
                'h0' => 1,
                'h1' => count($diagrams['h1']),
            ],
            'diagrams' => $diagrams,
            'message' => null,
        ];
    }

    /**
     * Compare two signatures using the maximum bottleneck distance over H0 and H1.
     *
     * @param  array<string, mixed>  $first
     * @param  array<string, mixed>  $second
     */
    public function distance(array $first, array $second): float
    {
        if (($first['status'] ?? null) !== 'computed' || ($second['status'] ?? null) !== 'computed') {
            throw new \InvalidArgumentException('Only computed topological signatures can be compared.');
        }

        $firstDiagrams = $first['diagrams'];
        $secondDiagrams = $second['diagrams'];

        return max(
            $this->bottleneckDistance($firstDiagrams['h0'], $secondDiagrams['h0']),
            $this->bottleneckDistance($firstDiagrams['h1'], $secondDiagrams['h1']),
        );
    }

    /**
     * @param  array<int, string>  $operationOrder
     * @return array<int, array<int, float>>
     */
    private function pointsFor(array $operationOrder): array
    {
        $lastIndex = count($operationOrder) - 1;
        $points = [];

        foreach ($operationOrder as $index => $operation) {
            $semanticFeatures = array_map(
                static fn (int $value): float => (float) $value,
                self::OPERATION_FEATURES[$operation],
            );
            $semanticFeatures[] = $lastIndex === 0 ? 0.0 : $index / $lastIndex;
            $points[] = $semanticFeatures;
        }

        return $points;
    }

    /**
     * @param  array<int, array<int, float>>  $points
     * @return array<int, array<int, float>>
     */
    private function distanceMatrix(array $points): array
    {
        $matrix = [];

        foreach ($points as $firstIndex => $firstPoint) {
            foreach ($points as $secondIndex => $secondPoint) {
                $squaredDistance = 0.0;

                foreach ($firstPoint as $coordinate => $value) {
                    $difference = $value - $secondPoint[$coordinate];
                    $squaredDistance += $difference ** 2;
                }

                $matrix[$firstIndex][$secondIndex] = sqrt($squaredDistance / self::MAX_SQUARED_DISTANCE);
            }
        }

        return $matrix;
    }

    /**
     * @param  array<int, array<int, float>>  $distances
     * @return array{h0: array<int, array{birth: float, death: float}>, h1: array<int, array{birth: float, death: float}>}
     */
    private function persistenceDiagrams(array $distances): array
    {
        $pointCount = count($distances);
        $simplices = [];

        for ($first = 0; $first < $pointCount; $first++) {
            $simplices[] = [
                'vertices' => [$first],
                'dimension' => 0,
                'filtration' => 0.0,
            ];

            for ($second = $first + 1; $second < $pointCount; $second++) {
                $simplices[] = [
                    'vertices' => [$first, $second],
                    'dimension' => 1,
                    'filtration' => $distances[$first][$second],
                ];

                for ($third = $second + 1; $third < $pointCount; $third++) {
                    $simplices[] = [
                        'vertices' => [$first, $second, $third],
                        'dimension' => 2,
                        'filtration' => max(
                            $distances[$first][$second],
                            $distances[$first][$third],
                            $distances[$second][$third],
                        ),
                    ];
                }
            }
        }

        usort($simplices, static function (array $first, array $second): int {
            $filtrationOrder = $first['filtration'] <=> $second['filtration'];

            if ($filtrationOrder !== 0) {
                return $filtrationOrder;
            }

            $dimensionOrder = $first['dimension'] <=> $second['dimension'];

            if ($dimensionOrder !== 0) {
                return $dimensionOrder;
            }

            return $first['vertices'] <=> $second['vertices'];
        });

        $simplexIndexes = [];

        foreach ($simplices as $index => $simplex) {
            $simplexIndexes[$this->simplexKey($simplex['vertices'])] = $index;
        }

        $reducedColumns = [];
        $pivotColumns = [];
        $births = [];
        $deaths = [];

        foreach ($simplices as $columnIndex => $simplex) {
            $boundary = $this->boundaryRows($simplex['vertices'], $simplexIndexes);

            while ($boundary !== []) {
                $pivot = $boundary[array_key_last($boundary)];

                if (! isset($pivotColumns[$pivot])) {
                    break;
                }

                $boundary = $this->symmetricDifference($boundary, $reducedColumns[$pivotColumns[$pivot]]);
            }

            $reducedColumns[$columnIndex] = $boundary;

            if ($boundary === []) {
                if ($simplex['dimension'] < 2) {
                    $births[$columnIndex] = $simplex;
                }

                continue;
            }

            $pivot = $boundary[array_key_last($boundary)];
            $pivotColumns[$pivot] = $columnIndex;
            $deaths[$pivot] = $simplex['filtration'];
        }

        $diagrams = ['h0' => [], 'h1' => []];

        foreach ($births as $birthIndex => $simplex) {
            $dimension = $simplex['dimension'];

            if (! array_key_exists($birthIndex, $deaths)) {
                continue;
            }

            $birth = $simplex['filtration'];
            $death = $deaths[$birthIndex];

            if ($death - $birth <= 1.0e-9) {
                continue;
            }

            $diagram = $dimension === 0 ? 'h0' : 'h1';
            $diagrams[$diagram][] = [
                'birth' => round($birth, 6),
                'death' => round($death, 6),
            ];
        }

        return $diagrams;
    }

    /**
     * @param  array<int, int>  $vertices
     * @param  array<string, int>  $simplexIndexes
     * @return array<int, int>
     */
    private function boundaryRows(array $vertices, array $simplexIndexes): array
    {
        if (count($vertices) === 1) {
            return [];
        }

        if (count($vertices) === 2) {
            return [
                $simplexIndexes[$this->simplexKey([$vertices[0]])],
                $simplexIndexes[$this->simplexKey([$vertices[1]])],
            ];
        }

        $rows = [];

        for ($index = 0; $index < count($vertices); $index++) {
            $face = $vertices;
            array_splice($face, $index, 1);
            $rows[] = $simplexIndexes[$this->simplexKey($face)];
        }

        sort($rows, SORT_NUMERIC);

        return $rows;
    }

    /**
     * @param  array<int, int>  $first
     * @param  array<int, int>  $second
     * @return array<int, int>
     */
    private function symmetricDifference(array $first, array $second): array
    {
        $values = [];

        foreach (array_merge($first, $second) as $value) {
            if (isset($values[$value])) {
                unset($values[$value]);
            } else {
                $values[$value] = true;
            }
        }

        $result = array_keys($values);
        sort($result, SORT_NUMERIC);

        return $result;
    }

    /**
     * @param  array<int, int>  $vertices
     */
    private function simplexKey(array $vertices): string
    {
        return implode(',', $vertices);
    }

    /**
     * @param  array<int, array{birth: float, death: float}>  $first
     * @param  array<int, array{birth: float, death: float}>  $second
     */
    private function bottleneckDistance(array $first, array $second): float
    {
        $firstCount = count($first);
        $secondCount = count($second);
        $size = $firstCount + $secondCount;

        if ($size === 0) {
            return 0.0;
        }

        $costs = [];
        $candidateThresholds = [0.0];

        for ($left = 0; $left < $size; $left++) {
            for ($right = 0; $right < $size; $right++) {
                if ($left < $firstCount && $right < $secondCount) {
                    $cost = max(
                        abs($first[$left]['birth'] - $second[$right]['birth']),
                        abs($first[$left]['death'] - $second[$right]['death']),
                    );
                } elseif ($left < $firstCount) {
                    $cost = ($first[$left]['death'] - $first[$left]['birth']) / 2;
                } elseif ($right < $secondCount) {
                    $cost = ($second[$right]['death'] - $second[$right]['birth']) / 2;
                } else {
                    $cost = 0.0;
                }

                $costs[$left][$right] = $cost;
                $candidateThresholds[] = $cost;
            }
        }

        sort($candidateThresholds, SORT_NUMERIC);
        $candidateThresholds = array_values(array_unique($candidateThresholds, SORT_REGULAR));
        $low = 0;
        $high = count($candidateThresholds) - 1;

        while ($low < $high) {
            $middle = intdiv($low + $high, 2);

            if ($this->hasPerfectMatching($costs, $candidateThresholds[$middle])) {
                $high = $middle;
            } else {
                $low = $middle + 1;
            }
        }

        return $candidateThresholds[$low];
    }

    /**
     * @param  array<int, array<int, float>>  $costs
     */
    private function hasPerfectMatching(array $costs, float $threshold): bool
    {
        $size = count($costs);
        $matchedLeft = array_fill(0, $size, -1);

        for ($right = 0; $right < $size; $right++) {
            $seen = array_fill(0, $size, false);

            if (! $this->matchRight($right, $costs, $threshold, $matchedLeft, $seen)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, array<int, float>>  $costs
     * @param  array<int, int>  $matchedLeft
     * @param  array<int, bool>  $seen
     */
    private function matchRight(
        int $right,
        array $costs,
        float $threshold,
        array &$matchedLeft,
        array &$seen,
    ): bool {
        foreach ($costs as $left => $row) {
            if ($row[$right] > $threshold || $seen[$left]) {
                continue;
            }

            $seen[$left] = true;

            if ($matchedLeft[$left] === -1
                || $this->matchRight($matchedLeft[$left], $costs, $threshold, $matchedLeft, $seen)) {
                $matchedLeft[$left] = $right;

                return true;
            }
        }

        return false;
    }
}
