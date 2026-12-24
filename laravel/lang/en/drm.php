<?php

return [
    'drm_free_badge' => 'DRM-Free · Free / Public Domain',
    'drm_free_download_btn' => 'Download DRM-Free EPUB (No Watermark)',
    'drm_free_notice' => 'This book is free / public domain — DRM-free by design, downloadable with no watermark and no device restrictions.',
    'social_drm_notice' => 'Offline downloads for paid books include a personal social-DRM ex-libris page and watermarked chapters tied to your account.',
    'watermarked_download_btn' => 'Prepare Personal Watermarked EPUB',
    'download_ready_btn' => 'Download Watermarked EPUB',

    'devices' => [
        'title' => 'Registered Devices',
        'subtitle' => 'LearnVow allows up to :max active reading devices per account for paid streaming and offline downloads.',
        'active_counter' => ':active of :max active devices used',
        'status_active' => 'Active',
        'status_revoked' => 'Revoked',
        'remove_btn' => 'Remove Device',
        'removed_flash' => 'Device removed. It can no longer stream paid chapters or download offline copies.',
        'empty' => 'No reading devices registered on your account yet.',
        'last_seen' => 'Last active',
        'manage_link' => 'My Devices',
    ],

    'errors' => [
        'access_denied' => 'Access denied. Your account is suspended, banned, or not permitted for this book.',
        'device_limit_exceeded' => 'Device limit reached (maximum 3 active devices). Remove an old device from Account Devices to continue reading.',
        'device_revoked' => 'This device has been revoked. Sign in again or manage your registered devices.',
        'not_free_book' => 'Direct unwatermarked EPUB download is only available for free and public-domain books.',
        'entitlement_required' => 'An active purchase or LearnVow Premium subscription is required for offline download.',
        'pdf_entitlement_required' => 'This is a fixed-layout book. Buy this book once or start LearnVow Premium to read it. A free text sample is available on the book page.',
        'download_revoked' => 'This offline download grant has been revoked.',
        'download_limit_reached' => 'Maximum download count reached for this offline copy.',
        'download_not_ready' => 'Your personalized EPUB is still being prepared. Please retry in a moment.',
    ],
];
