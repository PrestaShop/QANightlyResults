<?php

namespace App\Tests\Service;

use App\Entity\Execution;
use App\Entity\Suite;
use App\Entity\Test;
use App\Service\ReportSuiteBuilder;
use PHPUnit\Framework\TestCase;

class ReportSuiteBuilderTest extends TestCase
{
    public function testErrorMessageIsEscaped(): void
    {
        $execution = (new Execution())->setId(1);
        $suite = (new Suite())
            ->setId(1)
            ->setUuid('suite-uuid')
            ->setTitle('Suite')
            ->setHasFailures(true)
            ->setTotalFailures(1)
            ->setTotalPasses(0)
            ->setTotalPending(0)
            ->setTotalSkipped(0)
            ->setHasTests(true)
            ->setInsertionDate(new \DateTime());
        $execution->addSuite($suite);
        $test = (new Test())
            ->setId(1)
            ->setUuid('test-uuid')
            ->setTitle('Test')
            ->setState('failed')
            ->setDuration(1)
            ->setErrorMessage('locator resolved to <b class="x">it\'s</b>')
            ->setInsertionDate(new \DateTime());
        $suite->addTest($test);

        $data = json_decode((string) json_encode(
            (new ReportSuiteBuilder())
                ->filterStates([ReportSuiteBuilder::FILTER_STATE_FAILED])
                ->build($execution)
                ->toArray()
        ), true);

        $this->assertSame(
            'locator resolved to &lt;b class=&quot;x&quot;&gt;it&#039;s&lt;/b&gt;',
            $data[1]['tests'][0]['error_message']
        );
    }
}
