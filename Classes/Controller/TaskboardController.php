<?php
declare(strict_types=1);
namespace Cylancer\CyTaskManagement\Controller;

use Cylancer\CyTaskManagement\Domain\Model\Task;
use Cylancer\CyTaskManagement\Domain\Model\CreationTask;
use Cylancer\CyTaskManagement\Domain\Repository\TaskRepository;
use Cylancer\CyTaskManagement\Service\FrontendUserService;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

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
class TaskboardController extends ActionController
{

    public function __construct(
        private readonly FrontendUserService $frontendUserService,
        private readonly TaskRepository $taskRepository
    ) {
    }

    public function showAction(): ResponseInterface
    {
        // Grouped by year and month (newest first): [ 'Y-m' => ['year' => ..., 'month' => ..., 'tasks' => [...]] ]
        $doneTasks = [];
        foreach ($this->taskRepository->findDoneTasks() as $task) {
            $key = $task->getDoneAt()->format('Y-m');
            $doneTasks[$key] ??= [
                'year' => $task->getDoneAt()->format('Y'),
                'month' => $task->getDoneAt()->format('m'),
                'tasks' => [],
            ];
            $doneTasks[$key]['tasks'][] = $task;
        }
        $this->view->assign('openTasks', $this->taskRepository->findOpenTasks());
        $this->view->assign('doneTasks', $doneTasks);
        $this->view->assign('newTask', new CreationTask());
        $this->view->assign('fullRenderType', ($this->settings['renderType'] ?? '') === 'full');
        return $this->htmlResponse();
    }

    public function doneAction(Task $task): ResponseInterface
    {
        $user = $this->frontendUserService->getCurrentUser();
        if ($user !== null && $task->getDoneAt() === null) {
            $now = new \DateTime();
            $task->setDoneAt($now);
            $task->setUser($user);
            if ($task->getRepeatPeriodCount() > 0) {
                $task->setNextRepetition((clone $now)
                    ->add(\DateInterval::createFromDateString($task->getRepeatPeriodCount() . ' ' . $task->getRepeatPeriodUnit())));
            }
            $this->taskRepository->update($task);
        }
        return $this->redirect('show');
    }

    public function createAction(CreationTask $newTask): ResponseInterface
    {
        $user = $this->frontendUserService->getCurrentUser();
        if ($user !== null && trim((string)$newTask->getTitle()) !== '') {
            $task = new Task();
            $task->setTitle(trim((string)$newTask->getTitle()));
            $task->setDoneAt(null);
            $task->setUser($user);
            if (!$newTask->getUseRepetition()) {
                $task->setRepeatPeriodCount(0);
                $task->setRepeatPeriodUnit('');
            } else {
                $task->setRepeatPeriodCount($newTask->getRepeatPeriodCount());
                $task->setRepeatPeriodUnit($newTask->getRepeatPeriodUnit());
            }
            if ($task->getRepeatPeriodCount() === 0 || ($task->getRepeatPeriodCount() > 0 && in_array($task->getRepeatPeriodUnit(), Task::REPEAT_PERIOD_UNITS, true))) {
                $this->taskRepository->add($task);
            }
        }
        return $this->redirect('show');
    }

    public function removeAction(Task $task): ResponseInterface
    {
        if ($this->frontendUserService->isLogged() && $task->getDoneAt() === null) {
            $this->taskRepository->remove($task);
        }
        return $this->redirect('show');
    }

    public function duplicateAction(Task $task): ResponseInterface
    {
        $newTask = new CreationTask();
        $newTask->setTitle($task->getTitle());
        if ($task->getRepeatPeriodCount() > 0) {
            $newTask->setUseRepetition(true);
            $newTask->setRepeatPeriodCount($task->getRepeatPeriodCount());
            $newTask->setRepeatPeriodUnit($task->getRepeatPeriodUnit());
        }
        // createAction() checks the login
        return $this->createAction($newTask);
    }
}
