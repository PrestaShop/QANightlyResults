<?php

namespace App\Repository;

use App\Entity\Execution;
use App\Entity\Test;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Test>
 *
 * @method Test|null find($id, $lockMode = null, $lockVersion = null)
 * @method Test|null findOneBy(array<string, mixed> $criteria, array<string, mixed> $orderBy = null)
 * @method Test[] findAll()
 * @method Test[] findBy(array<string, mixed> $criteria, array<string, mixed> $orderBy = null, $limit = null, $offset = null)
 */
class TestRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Test::class);
    }

    /**
     * Get comparison data between current report and precedent report
     *
     * @return array<int, array{'old_test_state': string|null, 'current_test_state': string|null}>
     */
    public function findComparisonDate(Execution $current, Execution $previous): array
    {
        // Paired here and not by a SQL join: no index links an identifier to an execution,
        // so the database compares every test of a report with every test of the other one
        $previousStates = $this->findStatesByIdentifier($previous);

        $data = [];
        foreach ($this->findStatesByIdentifier($current) as $identifier => $currentStates) {
            foreach ($previousStates[$identifier] ?? [] as $previousState) {
                foreach ($currentStates as $currentState) {
                    if ($previousState === 'failed' || $currentState === 'failed') {
                        $data[] = [
                            'old_test_state' => $previousState,
                            'current_test_state' => $currentState,
                        ];
                    }
                }
            }
        }

        return $data;
    }

    /**
     * @return array<int|string, array<int, string|null>>
     */
    private function findStatesByIdentifier(Execution $execution): array
    {
        $tests = $this->createQueryBuilder('t')
            ->select(['t.identifier', 't.state'])
            ->join('t.suite', 's')
            ->where('s.execution = :execution')
            // Identifiers are prefixed by the base context of the test file (e.g. `functional_BO_login_loginBO`)
            ->andWhere('t.identifier != :loginIdentifier AND t.identifier NOT LIKE :loginIdentifierSuffix ESCAPE \'!\'')
            ->setParameter('execution', $execution)
            ->setParameter('loginIdentifier', 'loginBO')
            ->setParameter('loginIdentifierSuffix', '%!_loginBO')
            ->getQuery()
            ->getArrayResult()
        ;

        $states = [];
        foreach ($tests as $test) {
            $states[$test['identifier']][] = $test['state'];
        }

        return $states;
    }
}
