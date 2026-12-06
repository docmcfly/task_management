<?php
declare(strict_types=1);
namespace Cylancer\CyTaskManagement\Service;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\SingletonInterface;
use TYPO3\CMS\Core\Context\Context;
use Cylancer\CyTaskManagement\Domain\Repository\FrontendUserRepository;
use Cylancer\CyTaskManagement\Domain\Model\FrontendUser;
use Cylancer\CyTaskManagement\Domain\Repository\FrontendUserGroupRepository;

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
class FrontendUserService implements SingletonInterface
{

    public function __construct(
        private readonly FrontendUserRepository $frontendUserRepository,
        private readonly FrontendUserGroupRepository $frontendUserGroupRepository,
        private readonly Context $context,
        private readonly ConnectionPool $connectionPool
    ) {
    }

    public function getCurrentUser(): ?FrontendUser
    {
        $uid = $this->getCurrentUserUid();
        return $uid === null ? null : $this->frontendUserRepository->findByUid($uid);
    }

    /**
     * The uid of the logged in frontend user, null if nobody is logged in.
     */
    public function getCurrentUserUid(): ?int
    {
        if (!$this->isLogged()) {
            return null;
        }
        return (int)$this->context->getPropertyFromAspect('frontend.user', 'id');
    }

    public function isLogged(): bool
    {
        return (bool)$this->context->getPropertyFromAspect('frontend.user', 'isLoggedIn');
    }

    /**
     * The given group and all groups above it (groups that contain it as subgroup, recursively).
     *
     * @return int[]
     */
    private function getTopGroups(int $groupUid, array &$return = []): array
    {
        if (in_array($groupUid, $return, true)) {
            return $return;
        }
        $return[] = $groupUid;
        $qb = $this->connectionPool->getQueryBuilderForTable('fe_groups');
        $s = $qb->select('uid')
            ->from('fe_groups')
            ->where($qb->expr()->inSet('subgroup', (string)$groupUid))
            ->executeQuery();
        while ($row = $s->fetchAssociative()) {
            $this->getTopGroups((int)$row['uid'], $return);
        }
        return $return;
    }

    /**
     * Uids of the frontend users that want the info mail and are member of one of the given groups
     * or of a group above them.
     *
     * @param int[] $frontendUserGroupUids
     * @return int[]
     */
    public function getInformFrontendUser(array $frontendUserGroupUids): array
    {
        $groupUids = [];
        foreach ($frontendUserGroupUids as $groupUid) {
            if ($this->frontendUserGroupRepository->findByUid((int)$groupUid) !== null) {
                $this->getTopGroups((int)$groupUid, $groupUids);
            }
        }
        if ($groupUids === []) {
            return [];
        }

        $qb = $this->connectionPool->getQueryBuilderForTable('fe_users');
        $groupConstraints = [];
        foreach ($groupUids as $groupUid) {
            $groupConstraints[] = $qb->expr()->inSet('usergroup', (string)$groupUid);
        }
        $s = $qb->select('uid')
            ->from('fe_users')
            ->where(
                $qb->expr()->or(...$groupConstraints),
                $qb->expr()->eq('info_mail_when_repeated_task_added', $qb->createNamedParameter(1, Connection::PARAM_INT))
            )
            ->executeQuery();
        $return = [];
        while ($row = $s->fetchAssociative()) {
            $return[] = (int)$row['uid'];
        }
        return $return;
    }
}
