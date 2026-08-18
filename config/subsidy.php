<?php

return [
    'default_currency' => env('SUBSIDY_DEFAULT_CURRENCY', 'HKD'),
    'attachment_max_kb' => (int) env('SUBSIDY_ATTACHMENT_MAX_KB', 10240),
    'attachment_extensions' => [
        'pdf',
        'doc',
        'docx',
        'xls',
        'xlsx',
        'jpg',
        'jpeg',
        'png',
    ],
    'locales' => [
        'en' => 'English / 英文',
        'zh_CN' => '繁體中文 / Traditional Chinese',
    ],
];
