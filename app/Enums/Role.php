<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Editor = 'editor';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Editor => 'Content editor',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Admin => 'Full access, including users, settings and deleting inquiries.',
            self::Editor => 'Manages website content, media, SEO and inquiries.',
        };
    }
}
