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
declare(strict_types = 1);

return [
    \Cylancer\CyTaskManagement\Domain\Model\FrontendUser::class => [
        'tableName' => 'fe_users'
    ],
    \Cylancer\CyTaskManagement\Domain\Model\FrontendUserGroup::class => [
        'tableName' => 'fe_groups'
    ]
];


