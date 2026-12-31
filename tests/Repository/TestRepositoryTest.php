<?php

namespace App\Tests\Repository;

use App\Entity\Execution;
use App\Entity\Suite;
use App\Entity\Test;
use App\Repository\TestRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class TestRepositoryTest extends KernelTestCase
{
    private const IDENTIFIERS = [
        'loginBO',
        'functional_BO_login_loginBO',
        'functional_BO_customers_myloginBO',
        'functional_BO_orders_filterOrders',
    ];

    private EntityManagerInterface $entityManager;

    /** @var array<int, object> */
    private array $entities = [];

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
    }

    protected function tearDown(): void
    {
        foreach (array_reverse($this->entities) as $entity) {
            $this->entityManager->remove($entity);
        }
        $this->entityManager->flush();

        parent::tearDown();
    }

    public function testFindComparisonDateExcludesLoginSteps(): void
    {
        $previous = $this->createExecution('2024-01-01 00:00:00', array_fill_keys(self::IDENTIFIERS, 'passed'));
        $current = $this->createExecution('2024-01-02 00:00:00', array_fill_keys(self::IDENTIFIERS, 'failed'));
        $this->entityManager->flush();

        /** @var TestRepository $repository */
        $repository = $this->entityManager->getRepository(Test::class);
        $data = $repository->findComparisonDate($current, $previous);

        // Only `myloginBO` and `filterOrders` remain: `_` must not act as a LIKE wildcard
        $this->assertCount(2, $data);
        foreach ($data as $datum) {
            $this->assertSame('passed', $datum['old_test_state']);
            $this->assertSame('failed', $datum['current_test_state']);
        }
    }

    public function testFindComparisonDatePairsTestsByIdentifier(): void
    {
        $previous = $this->createExecution('2024-01-01 00:00:00', [
            'functional_BO_orders_fixed' => 'failed',
            'functional_BO_orders_broken' => 'passed',
            'functional_BO_orders_stillFailing' => 'failed',
            'functional_BO_orders_stillPassing' => 'passed',
            'functional_BO_orders_removed' => 'failed',
        ]);
        $current = $this->createExecution('2024-01-02 00:00:00', [
            'functional_BO_orders_fixed' => 'passed',
            'functional_BO_orders_broken' => 'failed',
            'functional_BO_orders_stillFailing' => 'failed',
            'functional_BO_orders_stillPassing' => 'passed',
            'functional_BO_orders_added' => 'failed',
        ]);
        $this->entityManager->flush();

        /** @var TestRepository $repository */
        $repository = $this->entityManager->getRepository(Test::class);
        $transitions = array_map(
            fn (array $datum): string => $datum['old_test_state'] . ' > ' . $datum['current_test_state'],
            $repository->findComparisonDate($current, $previous)
        );
        sort($transitions);

        // A test present in one report only, or passing in both, is left out
        $this->assertSame(['failed > failed', 'failed > passed', 'passed > failed'], $transitions);
    }

    /**
     * @param array<string, string> $states State of each test, by identifier
     */
    private function createExecution(string $date, array $states): Execution
    {
        $execution = (new Execution())
            ->setRef(date('YmdHis', (int) strtotime($date)))
            ->setStartDate(new \DateTime($date))
            ->setDuration(1)
            ->setVersion('comparison_test')
            ->setCampaign('functional')
            ->setInsertionStartDate(new \DateTime());
        $this->persist($execution);

        $suite = (new Suite())
            ->setUuid(uniqid())
            ->setTitle('Suite')
            ->setHasFailures(in_array('failed', $states, true))
            ->setInsertionDate(new \DateTime());
        $execution->addSuite($suite);
        $this->persist($suite);

        foreach ($states as $identifier => $state) {
            $test = (new Test())
                ->setUuid(uniqid())
                ->setIdentifier($identifier)
                ->setTitle($identifier)
                ->setState($state)
                ->setDuration(1)
                ->setInsertionDate(new \DateTime());
            $suite->addTest($test);
            $this->persist($test);
        }

        return $execution;
    }

    private function persist(object $entity): void
    {
        $this->entityManager->persist($entity);
        $this->entities[] = $entity;
    }
}
