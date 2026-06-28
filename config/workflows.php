<?php

return [
    'telegram_message' => [
        'status_field' => 'triage_status',

        'statuses' => [
            'new' => [
                'label' => 'Новое',
                'actions' => [
                    'next',
                    'open_opportunity',
                    'ai_suggest',
                    'create_opportunity',
                    'later',
                    'manual_reply',
                    'ignore',
                ],
            ],
            'accepted' => [
                'label' => 'В работе',
                'actions' => [
                    'next',
                    'open_opportunity',
                    'create_opportunity',
                    'reply',
                    'ignore',
                ],
            ],
            'later' => [
                'label' => 'Позже',
                'actions' => [
                    'next',
                    'open_opportunity',
                    'ai_suggest',
                    'create_opportunity',
                    'manual_reply',
                    'ignore',
                ],
            ],
            'manual_reply' => [
                'label' => 'Ручной отклик',
                'actions' => [
                    'next',
                    'open_opportunity',
                    'create_opportunity',
                    'reply',
                    'later',
                    'ignore',
                ],
            ],
            'ignored' => [
                'label' => 'Пропуск',
                'actions' => [
                    'next',
                    'open_opportunity',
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
                    'create_opportunity',
                    'open_opportunity',
                    'later',
                    'manual_reply',
                    'ignore',
                    'reply',
                ],
            ],
        ],
    ],
];
