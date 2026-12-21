<?php

namespace App\Tests\Entity;

use App\Entity\Execution;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ExecutionTest extends TestCase
{
    #[DataProvider('dataProviderPassRate')]
    public function testPassRate(?int $tests, ?int $pending, ?int $skipped, ?int $passes, float $expected): void
    {
        $execution = (new Execution())
            ->setTests($tests)
            ->setPending($pending)
            ->setSkipped($skipped)
            ->setPasses($passes);

        $this->assertSame($expected, $execution->getPassRate());
    }

    /**
     * @return array<string, array{?int, ?int, ?int, ?int, float}>
     */
    public static function dataProviderPassRate(): array
    {
        return [
            'all passed' => [10, 0, 0, 10, 100.0],
            'pending tests are left out' => [10, 2, 0, 8, 100.0],
            'skipped tests count as not passed' => [10, 2, 3, 5, 62.5],
            'rounded to two decimals' => [3, 0, 0, 2, 66.67],
            'only pending tests' => [5, 5, 0, 0, 0.0],
            'no tests' => [0, 0, 0, 0, 0.0],
            'no data' => [null, null, null, null, 0.0],
        ];
    }
}
