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
return [
    'ctrl' => [
        'title' => 'LLL:EXT:cy_task_management/Resources/Private/Language/locallang_db.xlf:tx_cytaskmanagement_domain_model_task',
        'label' => 'title',
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'default_sortby' => 'crdate DESC',
        'delete' => 'deleted',
        'enablecolumns' => [
            'disabled' => 'hidden',
            'starttime' => 'starttime',
            'endtime' => 'endtime'
        ],
        'iconfile' => 'EXT:cy_task_management/Resources/Public/Icons/tx_taskmanagement_domain_model_task.gif'
    ],
    'types' => [
        '1' => [
            'showitem' => 'title, done_at, user, repeat_period_count, repeat_period_unit, next_repetition'
        ]
    ],
    'columns' => [
        'title' => [
            'exclude' => true,
            'label' => 'LLL:EXT:cy_task_management/Resources/Private/Language/locallang_db.xlf:tx_cytaskmanagement_domain_model_task.title',
            'config' => [
                'type' => 'input',
                'size' => 30,
                'eval' => 'trim',
                'default' => '',
                'readOnly' => true,
            ]
        ],
        'done_at' => [
            'exclude' => true,
            'label' => 'LLL:EXT:cy_task_management/Resources/Private/Language/locallang_db.xlf:tx_cytaskmanagement_domain_model_task.done_at',
            'config' => [
                'type' => 'datetime',
                'format' => 'datetime',
                'searchable' => false,
                'readOnly' => true,
            ]
        ],
        'user' => [
            'label' => 'LLL:EXT:cy_task_management/Resources/Private/Language/locallang_db.xlf:tx_cytaskmanagement_domain_model_task.user',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'foreign_table' => 'fe_users',
                'minitems' => 1,
                'maxitems' => 1,
                'searchable' => false,
                'readOnly' => true,
            ]
        ],
        'repeat_period_unit' => [
            'exclude' => true,
            'label' => 'LLL:EXT:cy_task_management/Resources/Private/Language/locallang_db.xlf:tx_cytaskmanagement_domain_model_task.repeat_period_unit',
            'config' => [
                'type' => 'input',
                'size' => 6,
                'eval' => 'trim',
                'default' => 'weeks',
                'searchable' => false,
                'readOnly' => true,
            ]
        ],
        'repeat_period_count' => [
            'exclude' => true,
            'label' => 'LLL:EXT:cy_task_management/Resources/Private/Language/locallang_db.xlf:tx_cytaskmanagement_domain_model_task.repeat_period_count',
            'config' => [
                'type' => 'number',
                'size' => 6,
                'default' => 1,
                'searchable' => false,
                'readOnly' => true,
            ]
        ],
        'next_repetition' => [
            'exclude' => true,
            'label' => 'LLL:EXT:cy_task_management/Resources/Private/Language/locallang_db.xlf:tx_cytaskmanagement_domain_model_task.next_repetition',
            'config' => [
                'type' => 'datetime',
                'format' => 'date',
                'dbType' => 'date',
                'searchable' => false,
                'readOnly' => true,
            ]
        ],
    ]
];
