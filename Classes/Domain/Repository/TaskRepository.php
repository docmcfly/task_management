<?php
declare(strict_types = 1);
namespace Cylancer\CyTaskManagement\Domain\Repository;

use TYPO3\CMS\Extbase\Persistence\QueryInterface;
use TYPO3\CMS\Extbase\Persistence\QueryResultInterface;
use TYPO3\CMS\Extbase\Persistence\Repository;

/**
 *
 * This file is part of the "Task management" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * (c) 2025-2026 C. Gogolin <service@cylancer.net>
 *
 */
class TaskRepository extends Repository
{

    public function findOpenTasks(): QueryResultInterface
    {
        $query = $this->createQuery();
        $query->matching($query->equals('doneAt', 0));
        return $query->execute();
    }

    /**
     * Tasks done in the last 14 months, newest first.
     */
    public function findDoneTasks(): QueryResultInterface
    {
        $before = (new \DateTime('NOW'))->sub(new \DateInterval('P14M'));
        $query = $this->createQuery();
        $query->matching($query->logicalAnd($query->logicalNot($query->equals('doneAt', 0)), $query->greaterThan('doneAt', $before)));
        $query->setOrderings([
            'doneAt' => QueryInterface::ORDER_DESCENDING
        ]);
        return $query->execute();
    }

    /**
     * Done tasks whose next repetition is today or earlier.
     */
    public function findRepeatTasks(): QueryResultInterface
    {
        $today = (new \DateTime('NOW'))->format('Y-m-d');
        $query = $this->createQuery();
        $query->matching(
            $query->logicalAnd(
                $query->logicalNot($query->equals('doneAt', 0)),
                $query->logicalNot($query->equals('nextRepetition', 0)),
                $query->lessThanOrEqual('nextRepetition', $today)
            )
        );
        return $query->execute();
    }
}
