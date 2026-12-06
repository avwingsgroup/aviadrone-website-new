<?php

namespace App\Models;

use App\Models\Concerns\FlushesContentCache;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use FlushesContentCache;

    protected $guarded = ['id'];

    /** Editable site-wide settings and their admin labels. */
    public const FIELDS = [
        'company_name' => ['label' => 'Company display name', 'type' => 'text'],
        'legal_name' => ['label' => 'Legal company name', 'type' => 'text'],
        'primary_email' => ['label' => 'Primary public email', 'type' => 'email'],
        'secondary_email' => ['label' => 'Secondary public email', 'type' => 'email'],
        'inquiry_email' => ['label' => 'Inquiry notification recipient(s), comma separated', 'type' => 'text'],
        'whatsapp' => ['label' => 'Main WhatsApp number (international format)', 'type' => 'text'],
        'linkedin_url' => ['label' => 'LinkedIn URL', 'type' => 'url'],
        'x_url' => ['label' => 'X (Twitter) URL', 'type' => 'url'],
        'facebook_url' => ['label' => 'Facebook URL', 'type' => 'url'],
        'instagram_url' => ['label' => 'Instagram URL', 'type' => 'url'],
        'youtube_url' => ['label' => 'YouTube URL', 'type' => 'url'],
        'google_analytics_id' => ['label' => 'Google Analytics 4 measurement ID (G-XXXXXXX)', 'type' => 'text'],
        'google_site_verification' => ['label' => 'Google Search Console verification token', 'type' => 'text'],
    ];
}
