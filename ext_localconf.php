<?php
use Cylancer\CyTaskManagement\Controller\SettingsController;
use Cylancer\CyTaskManagement\Controller\TaskboardController;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') || die('Access denied.');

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

ExtensionUtility::configurePlugin(
    'CyTaskManagement',
    'Taskboard',
    [
        TaskboardController::class => 'show, create, done, remove, duplicate'
    ],
    [
        TaskboardController::class => 'show, create, done, remove, duplicate'
    ],
    ExtensionUtility::PLUGIN_TYPE_CONTENT_ELEMENT
);
ExtensionUtility::configurePlugin(
    'CyTaskManagement',
    'UserSettings',
    [
        SettingsController::class => 'show, save'
    ],
    [
        SettingsController::class => 'show, save'
    ],
    ExtensionUtility::PLUGIN_TYPE_CONTENT_ELEMENT
);

// The scheduler task is registered as TCA type: Configuration/TCA/Overrides/scheduler_cy_task_management_task.php

// E-Mail-Templates
// Numeric keys: the TemplatedEmailFactory fails with string keys if a site sets own e-mail paths
$GLOBALS['TYPO3_CONF_VARS']['MAIL']['templateRootPaths'][1796327521] = 'EXT:cy_task_management/Resources/Private/Templates/TaskManagementInfoMail/';
$GLOBALS['TYPO3_CONF_VARS']['MAIL']['layoutRootPaths'][1796327521] = 'EXT:cy_task_management/Resources/Private/Layouts/TaskManagementInfoMail/';
$GLOBALS['TYPO3_CONF_VARS']['MAIL']['partialRootPaths'][1796327521] = 'EXT:cy_task_management/Resources/Private/Partials/TaskManagementInfoMail/';

