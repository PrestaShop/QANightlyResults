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
        $previous = $this->createExecution('2024-01-01 00:00:00', 'passed');
        $current = $this->createExecution('2024-01-02 00:00:00', 'failed');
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

    private function createExecution(string $date, string $state): Execution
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
            ->setHasFailures($state === 'failed')
            ->setInsertionDate(new \DateTime());
        $execution->addSuite($suite);
        $this->persist($suite);

        foreach (self::IDENTIFIERS as $identifier) {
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
