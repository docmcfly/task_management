<?php
namespace Cylancer\CyTaskManagement\Task;

use Cylancer\CyTaskManagement\Domain\Repository\TaskRepository;
use Cylancer\CyTaskManagement\Domain\Model\Task;
use Cylancer\CyTaskManagement\Domain\Repository\FrontendUserRepository;
use Cylancer\CyTaskManagement\Domain\Repository\FrontendUserGroupRepository;
use Cylancer\CyTaskManagement\Domain\Model\FrontendUser;
use Cylancer\CyTaskManagement\Service\FrontendUserService;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Exception\SiteNotFoundException;
use TYPO3\CMS\Core\Messaging\FlashMessage;
use TYPO3\CMS\Core\Messaging\FlashMessageService;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\CMS\Core\Utility\MathUtility;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;
use TYPO3\CMS\Scheduler\Task\AbstractTask;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Symfony\Component\Mime\Address;
use TYPO3\CMS\Core\Mail\FluidEmail;
use TYPO3\CMS\Core\Mail\TemplatedEmailFactory;
use TYPO3\CMS\Core\Log\LogManager;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Mail\MailerInterface;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Persistence\Generic\PersistenceManager;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\MailUtility;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Extbase\Mvc\ExtbaseRequestParameters;

/**
 *
 * This file is part of the "Task management" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * (c) 2025-2026 C. Gogolin <service@cylancer.net>
 *
 * Scheduler task: puts repeated tasks on the board again and informs the selected frontend user groups.
 *
 * Registered as native TCA task type (Configuration/TCA/Overrides/scheduler_cy_task_management_task.php).
 * The fields are stored in own columns of tx_scheduler_task: FIELD_PREFIX + property name.
 */
class TaskManagementInformerTask extends AbstractTask
{

    // ------------------------------------------------------
    // input fields
    public const FIELD_PREFIX = 'cy_task_management_task_';

    public const TASK_MANAGEMENT_STORAGE_UID = 'taskManagementStorageUid';

    public const INFORM_FE_USER_GROUP_UIDS = 'informFeUserGroupUids';

    public const INFO_MAIL_TARGET_PAGE_UID = 'infoMailTargetPageUid';

    public const SENDER_NAME = 'senderName';

    public const SUBJECT = 'subject';

    public const FIELDS = [
        self::TASK_MANAGEMENT_STORAGE_UID,
        self::INFORM_FE_USER_GROUP_UIDS,
        self::INFO_MAIL_TARGET_PAGE_UID,
        self::SENDER_NAME,
        self::SUBJECT,
    ];

    // The public properties and their union types are kept: old tasks (TYPO3 13.4) are stored as serialized
    // objects and are unserialized once by the scheduler migration. Other types would break this migration.
    public int|string $taskManagementStorageUid = 0;
    public array|string $informFeUserGroupUids = [];
    public int|string $infoMailTargetPageUid = 0;
    public string $senderName = '';
    public string $subject = '';

    /** @deprecated Only kept for the migration of old serialized tasks. The site is taken from the target page. */
    public string $siteIdentifier = '';

    // ------------------------------------------------------

    public const EXTENSION_NAME = 'CyTaskManagement';

    private const TRANSLATION_PREFIX = 'LLL:EXT:cy_task_management/Resources/Private/Language/locallang.xlf:task.taskManagementInformer.';

    // ------------------------------------------------------

    private ?FrontendUserService $frontendUserService = null;

    private ?PersistenceManager $persistenceManager = null;

    private ?FrontendUserRepository $frontendUserRepository = null;

    private ?TaskRepository $taskRepository = null;

    private ?PageRepository $pageRepository = null;

    private ?FrontendUserGroupRepository $frontendUserGroupRepository = null;

    /** @deprecated Unused. Only kept for the migration of old serialized tasks (avoids a dynamic property). */
    private int $now = 0;

    private function initialize(): void
    {
        $this->persistenceManager = GeneralUtility::makeInstance(PersistenceManager::class);

        $feUserStorageUids = [];
        /** @var \TYPO3\CMS\Core\Database\Query\QueryBuilder $qb */
        $qb = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable('pages');
        $s = $qb->select('uid')
            ->from('pages')
            ->where($qb->expr()
                ->eq('module', $qb->createNamedParameter('fe_users')))
            ->executeQuery();
        while ($row = $s->fetchAssociative()) {
            $feUserStorageUids[] = $row['uid'];
        }

        $this->pageRepository = GeneralUtility::makeInstance(PageRepository::class);

        $this->frontendUserRepository = GeneralUtility::makeInstance(FrontendUserRepository::class);
        $this->frontendUserRepository->injectPersistenceManager($this->persistenceManager);
        $querySettings = $this->frontendUserRepository->createQuery()->getQuerySettings();
        $querySettings->setStoragePageIds($feUserStorageUids);
        $this->frontendUserRepository->setDefaultQuerySettings($querySettings);

        $this->frontendUserGroupRepository = GeneralUtility::makeInstance(FrontendUserGroupRepository::class);
        $this->frontendUserGroupRepository->injectPersistenceManager($this->persistenceManager);
        $querySettings = $this->frontendUserGroupRepository->createQuery()->getQuerySettings();
        $querySettings->setStoragePageIds($feUserStorageUids);
        $this->frontendUserGroupRepository->setDefaultQuerySettings($querySettings);

        $this->taskRepository = GeneralUtility::makeInstance(TaskRepository::class);
        $this->taskRepository->injectPersistenceManager($this->persistenceManager);
        $querySettings = clone $this->taskRepository->createQuery()->getQuerySettings();
        $querySettings->setStoragePageIds([
            (int)$this->taskManagementStorageUid
        ]);
        $this->taskRepository->setDefaultQuerySettings($querySettings);
        $this->frontendUserService = GeneralUtility::makeInstance(
            FrontendUserService::class,
            $this->frontendUserRepository,
            $this->frontendUserGroupRepository,
            GeneralUtility::makeInstance(Context::class),
            GeneralUtility::makeInstance(ConnectionPool::class),
        );

        if (empty($this->senderName)) {
            $this->senderName = LocalizationUtility::translate(
                'task.taskManagementInformer.informMail.senderName',
                TaskManagementInformerTask::EXTENSION_NAME
            );
        }
        if (empty($this->subject)) {
            $this->subject = LocalizationUtility::translate(
                'task.taskManagementInformer.subject.default',
                TaskManagementInformerTask::EXTENSION_NAME
            );
        }
    }

    private function validate(): bool
    {
        $valid = true;
        $valid &= $this->pageRepository != null;
        $valid &= $this->taskRepository != null;
        $valid &= $this->frontendUserRepository != null;
        $valid &= $this->frontendUserGroupRepository != null;
        $valid &= $this->frontendUserService != null;

        $valid &= $this->isPageUidValid((int)$this->taskManagementStorageUid);
        $valid &= $this->areUserGroupsUidsValid($this->getInformFeUserGroupUids());
        $valid &= $this->isPageUidValid((int)$this->infoMailTargetPageUid);
        $valid &= $this->getSite() !== null;

        return (bool)$valid;
    }

    public function getAdditionalInformation()
    {
        return 'Tasks storage uid: ' . (int)$this->taskManagementStorageUid . //
            ' / sender name: "' . $this->senderName . '"' . //
            ' / subject: "' . $this->subject . '"' . //
            ' / frontend user groups: [ ' . implode(',', $this->getInformFeUserGroupUids()) . ' ]' . //
            ' / target page uid: ' . (int)$this->infoMailTargetPageUid . //
            '';
    }

    private function areUserGroupsUidsValid(array $uids): bool
    {
        if ($uids === []) {
            return false;
        }
        foreach ($uids as $uid) {
            if ($this->frontendUserGroupRepository->findByUid($uid) == null) {
                return false;
            }
        }
        return true;
    }

    private function isPageUidValid(int $id): bool
    {
        return $id > 0 && $this->pageRepository->getPage($id, true) != null;
    }

    /**
     * The site of the info mail target page (used for the absolute link in the mail).
     */
    private function getSite(): ?Site
    {
        try {
            return GeneralUtility::makeInstance(SiteFinder::class)->getSiteByPageId((int)$this->infoMailTargetPageUid);
        } catch (SiteNotFoundException) {
            return null;
        }
    }

    /**
     * @return int[]
     */
    private function getInformFeUserGroupUids(): array
    {
        return self::toUidList($this->informFeUserGroupUids);
    }

    public function execute(): bool
    {
        $this->initialize();

        /** @var Task $task */
        /** @var Task $replica */
        if ($this->validate()) {
            $sendInfoMail = false;
            foreach ($this->taskRepository->findRepeatTasks() as $task) {
                $replica = new Task();
                $replica->setTitle($task->getTitle());
                $replica->setUser($task->getUser());
                $replica->setRepeatPeriodCount($task->getRepeatPeriodCount());
                $replica->setRepeatPeriodUnit($task->getRepeatPeriodUnit());
                $replica->setPid((int)$this->taskManagementStorageUid);
                $this->taskRepository->add($replica);

                $task->setNextRepetition(null);
                $this->taskRepository->update($task);
                $sendInfoMail = true;
            }
            $this->persistenceManager->persistAll();
            if ($sendInfoMail) {
                $this->sendInfoMails();
            }

            return true;
        }
        $this->getLogger()->error(
            'Task configuration is invalid (storage page, frontend user groups, target page or site of the target page): '
            . $this->getAdditionalInformation()
        );
        return false;
    }

    private function getLogger(): LoggerInterface
    {
        return GeneralUtility::makeInstance(LogManager::class)->getLogger(self::class);
    }

    private function sendInfoMails(): void
    {
        foreach ($this->frontendUserService->getInformFrontendUser($this->getInformFeUserGroupUids()) as $userUid) {
            $this->sendInfoMail($this->frontendUserRepository->findByUid($userUid));
        }
    }

    private function sendInfoMail(FrontendUser $frontendUser): void
    {
        if (filter_var($frontendUser->getEmail(), FILTER_VALIDATE_EMAIL)) {
            $fluidEmail = GeneralUtility::makeInstance(TemplatedEmailFactory::class)->create($this->createRequest());
            $fluidEmail
                ->to(new Address($frontendUser->getEmail(), $frontendUser->getFirstName() . ' ' . $frontendUser->getLastName()))
                ->from(new Address(MailUtility::getSystemFromAddress(), $this->senderName))
                ->subject($this->subject)
                ->format(FluidEmail::FORMAT_BOTH) // send HTML and plaintext mail
                ->setTemplate('TaskManagementInfoMail')
                ->assign('user', $frontendUser)
                ->assign('pageUid', (int)$this->infoMailTargetPageUid);

            try {
                GeneralUtility::makeInstance(MailerInterface::class)->send($fluidEmail);
            } catch (\Throwable $e) {
                // One broken address or a mail server problem must not stop the mails to the others
                $this->getLogger()->error('Info mail to frontend user ' . $frontendUser->getUid() . ' failed.', ['exception' => $e]);
            }
        }
    }

    private function createRequest(): ServerRequest
    {
        $serverRequestFactory = GeneralUtility::makeInstance(ServerRequestFactoryInterface::class);
        $site = $this->getSite();
        $serverRequest = $serverRequestFactory->createServerRequest('GET', $site->getBase())
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_FE)
            ->withAttribute('site', $site)
            ->withAttribute('extbase', GeneralUtility::makeInstance(ExtbaseRequestParameters::class))
        ;
        return $serverRequest;
    }

    // ------------------------------------------------------
    // Native scheduler task parameters (TYPO3 14)

    /**
     * Values of the own fields, keyed by the database column. Also called once by the scheduler migration
     * for old serialized tasks: the values are written into the new columns.
     */
    public function getTaskParameters(): array
    {
        return [
            self::FIELD_PREFIX . self::TASK_MANAGEMENT_STORAGE_UID => (int)$this->taskManagementStorageUid,
            self::FIELD_PREFIX . self::INFORM_FE_USER_GROUP_UIDS => implode(',', $this->getInformFeUserGroupUids()),
            self::FIELD_PREFIX . self::INFO_MAIL_TARGET_PAGE_UID => (int)$this->infoMailTargetPageUid,
            self::FIELD_PREFIX . self::SENDER_NAME => $this->senderName,
            self::FIELD_PREFIX . self::SUBJECT => $this->subject,
        ];
    }

    /**
     * Fills the task from the database columns. Falls back to the old parameter names (without prefix):
     * a task migrated by the scheduler while this extension was not active only has those
     * (the frontend user groups are lost in that case, they were an array).
     */
    public function setTaskParameters(array $parameters): void
    {
        $value = static fn(string $key): mixed => $parameters[self::FIELD_PREFIX . $key] ?? $parameters[$key] ?? null;

        $this->taskManagementStorageUid = self::toUid($value(self::TASK_MANAGEMENT_STORAGE_UID));
        $this->informFeUserGroupUids = self::toUidList($value(self::INFORM_FE_USER_GROUP_UIDS));
        $this->infoMailTargetPageUid = self::toUid($value(self::INFO_MAIL_TARGET_PAGE_UID));
        $this->senderName = trim((string)($value(self::SENDER_NAME) ?? ''));
        $this->subject = trim((string)($value(self::SUBJECT) ?? ''));
    }

    /**
     * Server side validation before the task is saved. The submitted values only contain the fields of the form,
     * so they are merged with the values of the saved task. All errors are reported at once.
     */
    public function validateTaskParameters(array $parameters): bool
    {
        $model = $this->getTaskParameters();
        foreach (self::FIELDS as $field) {
            if (array_key_exists(self::FIELD_PREFIX . $field, $parameters)) {
                $model[self::FIELD_PREFIX . $field] = $parameters[self::FIELD_PREFIX . $field];
            }
        }
        $get = static fn(string $key): mixed => $model[self::FIELD_PREFIX . $key] ?? null;

        $valid = $this->validatePage($get(self::TASK_MANAGEMENT_STORAGE_UID), 'error.invalidPage.' . self::TASK_MANAGEMENT_STORAGE_UID);
        $valid = $this->validateFrontendUserGroups($get(self::INFORM_FE_USER_GROUP_UIDS)) && $valid;
        $targetPageValid = $this->validatePage($get(self::INFO_MAIL_TARGET_PAGE_UID), 'error.invalidPage.' . self::INFO_MAIL_TARGET_PAGE_UID);
        $valid = $targetPageValid && $valid;
        if ($targetPageValid) {
            try {
                GeneralUtility::makeInstance(SiteFinder::class)->getSiteByPageId(self::toUid($get(self::INFO_MAIL_TARGET_PAGE_UID)));
            } catch (SiteNotFoundException) {
                $valid = $this->addErrorMessage('error.siteNotFound.' . self::INFO_MAIL_TARGET_PAGE_UID);
            }
        }
        if (trim((string)($get(self::SUBJECT) ?? '')) === '') {
            $valid = $this->addErrorMessage('error.required.' . self::SUBJECT);
        }
        return $valid;
    }

    private function validatePage(mixed $value, string $errorKey): bool
    {
        $uids = is_array($value) ? $value : GeneralUtility::trimExplode(',', (string)$value, true);
        if (
            count($uids) !== 1
            || !MathUtility::canBeInterpretedAsInteger($uids[0])
            || (int)$uids[0] <= 0
            || BackendUtility::getRecord('pages', (int)$uids[0], 'uid') === null
        ) {
            return $this->addErrorMessage($errorKey);
        }
        return true;
    }

    private function validateFrontendUserGroups(mixed $value): bool
    {
        $uids = self::toUidList($value);
        if ($uids === []) {
            return $this->addErrorMessage('error.required.' . self::INFORM_FE_USER_GROUP_UIDS);
        }
        $valid = true;
        foreach ($uids as $uid) {
            if (BackendUtility::getRecord('fe_groups', $uid, 'uid') === null) {
                $valid = $this->addErrorMessage('error.invalidFrontendUserGroup.' . self::INFORM_FE_USER_GROUP_UIDS, (string)$uid);
            }
        }
        return $valid;
    }

    private function addErrorMessage(string $key, string $param = ''): bool
    {
        $text = str_replace('%1', $param, $this->getLanguageService()?->sL(self::TRANSLATION_PREFIX . $key) ?: $key);
        GeneralUtility::makeInstance(FlashMessageService::class)
            ->getMessageQueueByIdentifier()
            ->addMessage(GeneralUtility::makeInstance(FlashMessage::class, $text, '', ContextualFeedbackSeverity::ERROR, true));
        return false;
    }

    private static function toUid(mixed $value): int
    {
        if (is_array($value)) {
            $value = reset($value);
        }
        return MathUtility::canBeInterpretedAsInteger($value) ? (int)$value : 0;
    }

    /**
     * @return int[]
     */
    private static function toUidList(mixed $value): array
    {
        $values = is_array($value) ? $value : GeneralUtility::trimExplode(',', (string)$value, true);
        $uids = [];
        foreach ($values as $v) {
            if (MathUtility::canBeInterpretedAsInteger($v) && (int)$v > 0) {
                $uids[] = (int)$v;
            }
        }
        return array_values(array_unique($uids));
    }
}
