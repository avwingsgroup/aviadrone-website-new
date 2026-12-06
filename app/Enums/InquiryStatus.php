<?php

namespace App\Enums;

enum InquiryStatus: string
{
    case New = 'new';
    case InProgress = 'in_progress';
    case Replied = 'replied';
    case Archived = 'archived';
    case Spam = 'spam';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::InProgress => 'In progress',
            self::Replied => 'Replied',
            self::Archived => 'Archived',
            self::Spam => 'Spam',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::New => 'bg-sky-100 text-sky-800',
            self::InProgress => 'bg-amber-100 text-amber-800',
            self::Replied => 'bg-emerald-100 text-emerald-800',
            self::Archived => 'bg-slate-100 text-slate-600',
            self::Spam => 'bg-rose-100 text-rose-700',
        };
    }
}
