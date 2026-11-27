<?php
declare(strict_types=1);

return [
    'name' => 'SATESEHAT',
    'tagline' => 'Segarnya Buah, Sekali Gigitan',
    'whatsapp' => getenv('APP_WHATSAPP') ?: '6281234567890',
    'instagram' => getenv('APP_INSTAGRAM') ?: 'https://instagram.com/sateshat',
    'tiktok' => getenv('APP_TIKTOK') ?: 'https://www.tiktok.com/@sateshat',
    'google_form' => getenv('APP_GOOGLE_FORM') ?: '',
    'payment_qris' => getenv('APP_QRIS') ?: '',
    'payment_bank' => getenv('APP_BANK') ?: 'Dikirim admin setelah checkout',
    'payment_ewallet' => getenv('APP_EWALLET') ?: 'Dikirim admin setelah checkout',
    'admin_password' => getenv('ADMIN_PASSWORD') ?: 'sate123',
];
