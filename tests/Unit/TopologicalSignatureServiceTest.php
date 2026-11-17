<?php

namespace Tests\Unit;

use App\ExpertSystem\TopologicalSignatureService;
use PHPUnit\Framework\TestCase;

class TopologicalSignatureServiceTest extends TestCase
{
    public function test_it_calculates_a_persistence_signature_for_ordered_operations(): void
    {
        $signature = (new TopologicalSignatureService)->analyze([
            'read',
            'add',
            'compare',
            'condition',
            'search',
        ]);

        $this->assertSame('computed', $signature['status']);
        $this->assertSame(5, $signature['point_count']);
        $this->assertSame(1, $signature['betti_numbers']['h0']);
        $this->assertSame(1, $signature['betti_numbers']['h1']);
        $this->assertArrayHasKey('h0', $signature['diagrams']);
        $this->assertArrayHasKey('h1', $signature['diagrams']);
        $this->assertCount(1, $signature['diagrams']['h1']);
    }

    public function test_it_reports_insufficient_or_unsupported_operation_sequences(): void
    {
        $service = new TopologicalSignatureService;

        $insufficient = $service->analyze(['read', 'display']);
        $unsupported = $service->analyze(['read', 'other', 'display']);

        $this->assertSame('insufficient', $insufficient['status']);
        $this->assertSame('unsupported', $unsupported['status']);
        $this->assertSame([], $unsupported['diagrams']['h0']);
    }

    public function test_identical_signatures_have_zero_bottleneck_distance(): void
    {
        $service = new TopologicalSignatureService;
        $signature = $service->analyze(['read', 'add', 'compare', 'display']);

        $this->assertSame(0.0, $service->distance($signature, $signature));
    }

    public function test_signatures_with_different_persistence_diagrams_have_a_positive_distance(): void
    {
        $service = new TopologicalSignatureService;
        $first = $service->analyze(['read', 'add', 'compare', 'display']);
        $second = $service->analyze(['read', 'add', 'compare', 'store', 'display']);

        $distance = $service->distance($first, $second);

        $this->assertGreaterThan(0.0, $distance);
        $this->assertLessThanOrEqual(1.0, $distance);
    }
}
