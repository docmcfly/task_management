<?php
declare(strict_types=1);
namespace Cylancer\CyTaskManagement\Controller;

use Cylancer\CyTaskManagement\Domain\Model\Settings;
use Cylancer\CyTaskManagement\Domain\Repository\FrontendUserRepository;
use Cylancer\CyTaskManagement\Service\FrontendUserService;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Extbase\Http\ForwardResponse;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use TYPO3\CMS\Extbase\Persistence\PersistenceManagerInterface;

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
class SettingsController extends ActionController
{
    public function __construct(
        private readonly FrontendUserService $frontendUserService,
        private readonly PersistenceManagerInterface $persistenceManager,
        private readonly FrontendUserRepository $frontendUserRepository
    ) {
    }

    public function showAction(): ResponseInterface
    {
        $frontendUser = $this->frontendUserService->getCurrentUser();
        if ($frontendUser !== null) {
            $s = new Settings();
            $s->setInfoMailWhenRepeatedTaskAdded($frontendUser->getInfoMailWhenRepeatedTaskAdded());
            $this->view->assign('settings', $s);
        }
        return $this->htmlResponse();
    }

    public function saveAction(Settings $settings): ResponseInterface
    {
        $frontendUser = $this->frontendUserService->getCurrentUser();
        if ($frontendUser !== null) {
            $frontendUser->setInfoMailWhenRepeatedTaskAdded($settings->getInfoMailWhenRepeatedTaskAdded());
            $this->frontendUserRepository->update($frontendUser);
            $this->persistenceManager->persistAll();
        }
        return new ForwardResponse('show');
    }
}
