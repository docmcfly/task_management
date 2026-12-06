<?php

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

$icons = [];
foreach (['userSettings','taskboard'] as $key) {
    $icons['cyTaskManagement-' . $key] = [
        'provider' => \TYPO3\CMS\Core\Imaging\IconProvider\SvgIconProvider::class,
        'source' => 'EXT:cy_task_management/Resources/Public/Icons/Plugins/' . $key . '.svg',
    ];

}
return $icons;
