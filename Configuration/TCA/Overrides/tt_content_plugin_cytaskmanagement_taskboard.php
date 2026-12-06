<?php

use TYPO3\CMS\Core\Schema\Struct\SelectItem;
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

$extension = 'cyTaskManagement';
$extensionDir = 'cy_task_management';
$plugin = 'taskboard';

$signature = strtolower("{$extension}_{$plugin}");
$iconIdentifier = "{$extension}-{$plugin}";

$translationPath = "LLL:EXT:{$extensionDir}/Resources/Private/Language/locallang_be_{$plugin}.xlf:";

// Register the plugin as content type (no FlexForm argument: the own tab "Common settings" is added below)
ExtensionManagementUtility::addPlugin(
    new SelectItem(
        'select',
        "{$translationPath}plugin.name",
        $signature,
        $iconIdentifier,
        $extension,
        "{$translationPath}plugin.description",
    )
);

// FlexForm data structure of this content type
$GLOBALS['TCA']['tt_content']['types'][$signature]['columnsOverrides']['pi_flexform']['config']['ds']
    = "FILE:EXT:{$extensionDir}/Configuration/Flexforms/{$plugin}.xml";

// Own tab "Common settings" with the FlexForm and the record storage page
ExtensionManagementUtility::addToAllTCAtypes(
    'tt_content',
    "--div--;{$translationPath}flexforms_general.title,pi_flexform,pages",
    $signature,
    'after:palette:headers'
);
