<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],
    'telegram' => [
        'bots' => [
            'bot_1' => [
                'token' => env('TELEGRAM_BOT_TOKEN'),
            ],
            'bot_2' => [
                'token' => env('TELEGRAM_BOT_TOKEN_2'),
            ],
            'bot_3' => [
                'token' => env('TELEGRAM_BOT_TOKEN_3'),
            ],
        ],
    ],
    'messaging' => [
        'telegram' => [
            'enabled' => env('TELEGRAM_ENABLED', 0),
        ],

        'whatsapp' => [
            'enabled' => env('WHATSAPP_ENABLED', 0),
        ],
    ],

    'book_mail' => [
        'host'       => env('SMTP_ACC_1_MAIL_HOST'),
        'port'       => env('SMTP_ACC_1_MAIL_PORT'),
        'username'   => env('SMTP_ACC_1_MAIL_USERNAME'),
        'password'   => env('SMTP_ACC_1_MAIL_PASSWORD'),
        'encryption' => env('SMTP_ACC_1_MAIL_ENCRYPTION', 'tls'),
        'from' => [
            'address' => env('SMTP_ACC_1_MAIL_FROM_ADDRESS'),
            'name'    => env('SMTP_ACC_1_MAIL_FROM_NAME', 'Book App'),
        ],
    ],

    'telegram' => [
        'bots' => [
            'bot_1' => [
                'token' => env('TELEGRAM_BOT_TOKEN'),
            ],
            'bot_2' => [
                'token' => env('TELEGRAM_BOT_TOKEN_2'),
            ],
            'bot_3' => [
                'token' => env('TELEGRAM_BOT_TOKEN_3'),
            ],
        ],
    ],

    'whatsapp' => [
        'api_instance_1' => [
            'instance_id_1'  => env('WHATSAPP_INSTANCE_ID'),
            'api_key_1'   => env('WHATSAPP_API_KEY'),
            'label_1' => env('WHATSAPP_ACCOUNT_LABEL'),

        ],
        'api_instance_2' => [
            'instance_id_2'  => env('WHATSAPP_INSTANCE_ID_2'),
            'api_key_2'   => env('WHATSAPP_API_KEY_2'),
            'label_2' => env('WHATSAPP_ACCOUNT_LABEL_2'),
        ]
    ],

    'messaging' => [
        'telegram' => [
            'enabled' => env('TELEGRAM_ENABLED', 0),
            'token' => env('TELEGRAM_SECRET_TOKEN'),
        ],

        'whatsapp' => [
            'enabled' => env('WHATSAPP_ENABLED', 0),
        ],
    ],

    'general'=> [
        'app_url' => env('APP_URL'),
        'client_url'=> env('CLIENT_URL'),
        'book_name' => env('BOOK_NAME')
    ],

    'twilio' => [
        'sid'       => env('TWILIO_SID_ACC_1'),
        'token'     => env('TWILIO_TOKEN_ACC_1'),
        'from'      => env('TWILIO_PHONE_NUMBER_ACC_1'),
    ],
];
