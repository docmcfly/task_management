<?php

declare(strict_types=1);

use Cylancer\CyTaskManagement\Task\TaskManagementInformerTask;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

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

if (isset($GLOBALS['TCA']['tx_scheduler_task'])) {

    $translationPrefix = 'LLL:EXT:cy_task_management/Resources/Private/Language/locallang.xlf:task.taskManagementInformer.';
    $fieldPrefix = TaskManagementInformerTask::FIELD_PREFIX;

    $pageTreeConfig = [
        'type' => 'select',
        'renderType' => 'selectTree',
        'required' => true,
        'foreign_table' => 'pages',
        'foreign_table_where' => 'ORDER BY pages.sorting',
        'size' => 10,
        'treeConfig' => [
            'parentField' => 'pid',
        ],
        'minitems' => 1,
        'maxitems' => 1,
    ];

    // Own fields of the task (the database columns are created automatically from the TCA)
    ExtensionManagementUtility::addTCAcolumns(
        'tx_scheduler_task',
        [
            $fieldPrefix . TaskManagementInformerTask::TASK_MANAGEMENT_STORAGE_UID => [
                'label' => $translationPrefix . TaskManagementInformerTask::TASK_MANAGEMENT_STORAGE_UID,
                'config' => $pageTreeConfig,
            ],
            $fieldPrefix . TaskManagementInformerTask::INFORM_FE_USER_GROUP_UIDS => [
                'label' => $translationPrefix . TaskManagementInformerTask::INFORM_FE_USER_GROUP_UIDS,
                'config' => [
                    'type' => 'select',
                    'renderType' => 'selectMultipleSideBySide',
                    'foreign_table' => 'fe_groups',
                    'foreign_table_where' => 'ORDER BY fe_groups.title',
                    'size' => 8,
                    'minitems' => 1,
                    'maxitems' => 100,
                ],
            ],
            $fieldPrefix . TaskManagementInformerTask::INFO_MAIL_TARGET_PAGE_UID => [
                'label' => $translationPrefix . TaskManagementInformerTask::INFO_MAIL_TARGET_PAGE_UID,
                'config' => $pageTreeConfig,
            ],
            $fieldPrefix . TaskManagementInformerTask::SENDER_NAME => [
                'label' => $translationPrefix . TaskManagementInformerTask::SENDER_NAME,
                'config' => [
                    'type' => 'input',
                    'eval' => 'trim',
                ],
            ],
            $fieldPrefix . TaskManagementInformerTask::SUBJECT => [
                'label' => $translationPrefix . TaskManagementInformerTask::SUBJECT,
                'config' => [
                    'type' => 'input',
                    'eval' => 'trim',
                    'required' => true,
                ],
            ],
        ]
    );

    // Readable name of the group in the "new task" wizard
    ExtensionManagementUtility::addTcaSelectItemGroup(
        'tx_scheduler_task',
        'tasktype',
        'cy_task_management',
        $translationPrefix . 'group'
    );

    // Register the task type
    ExtensionManagementUtility::addRecordType(
        [
            'label' => $translationPrefix . 'title',
            'description' => $translationPrefix . 'description',
            'value' => TaskManagementInformerTask::class,
            'icon' => 'mimetypes-x-tx_scheduler_task_group',
            'iconOverlay' => 'content-clock',
            'group' => 'cy_task_management',
        ],
        '
            --div--;core.form.tabs:general,
                tasktype,
                task_group,
                description,
                ' . $fieldPrefix . TaskManagementInformerTask::TASK_MANAGEMENT_STORAGE_UID . ',
                ' . $fieldPrefix . TaskManagementInformerTask::INFORM_FE_USER_GROUP_UIDS . ',
                ' . $fieldPrefix . TaskManagementInformerTask::INFO_MAIL_TARGET_PAGE_UID . ',
                ' . $fieldPrefix . TaskManagementInformerTask::SENDER_NAME . ',
                ' . $fieldPrefix . TaskManagementInformerTask::SUBJECT . ',
            --div--;core.form.tabs:timing,
                --palette--;;execution,
            --div--;core.form.tabs:access,
                disable,
            --div--;core.form.tabs:extended,',
        [],
        '',
        'tx_scheduler_task'
    );
}
