<?php

return [
    'telegram_message' => [
        'status_field' => 'triage_status',

        'statuses' => [
            'new' => [
                'label' => 'Новое',
                'actions' => [
                    'next',
                    'ai_suggest',
                    'accept',
                    'later',
                    'manual_reply',
                    'ignore',
                ],
            ],
            'accepted' => [
                'label' => 'В работе',
                'actions' => [
                    'next',
                    'reply',
                ],
            ],
            'later' => [
                'label' => 'Позже',
                'actions' => [
                    'next',
                    'ai_suggest',
                    'accept',
                    'manual_reply',
                    'ignore',
                ],
            ],
            'manual_reply' => [
                'label' => 'Ручной отклик',
                'actions' => [
                    'next',
                ],
            ],
            'ignored' => [
                'label' => 'Пропуск',
                'actions' => [
                    'next',
                ],
            ],
        ],

        'overlays' => [
            'pending_ai_suggestion' => [
                'actions' => [
                    'next',
                    'accept_ai_suggestion',
                    'reject_ai_suggestion',
                ],
                'hide' => [
                    'ai_suggest',
                    'accept',
                    'later',
                    'manual_reply',
                    'ignore',
                    'reply',
                ],
            ],
        ],
    ],
];
