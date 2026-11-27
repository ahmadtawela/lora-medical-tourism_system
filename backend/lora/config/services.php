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
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'medical_report_ocr' => [
        'tesseract_binary' => env('MEDICAL_REPORT_OCR_TESSERACT_PATH', 'tesseract'),
        'pdfinfo_binary' => env('MEDICAL_REPORT_OCR_PDFINFO_PATH', 'pdfinfo'),
        'pdftoppm_binary' => env('MEDICAL_REPORT_OCR_PDFTOPPM_PATH', 'pdftoppm'),
        'languages' => env('MEDICAL_REPORT_OCR_LANGUAGES', 'ara+eng'),
        'timeout' => (int) env('MEDICAL_REPORT_OCR_TIMEOUT', 120),
        'max_pdf_pages' => (int) env('MEDICAL_REPORT_OCR_MAX_PDF_PAGES', 20),
    ],

];
