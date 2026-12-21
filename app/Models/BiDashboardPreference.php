<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BiDashboardPreference extends Model
{
    protected $table = 'bi_dashboard_preferences';

    public const DEFAULT_WIDGET_ORDER = [
        'kpi_cards',
        'period_compare',
        'industry_chart',
        'district_chart',
        'capital_chart',
    ];

    protected $fillable = [
        'user_id',
        'widget_order',
        'hidden_widgets',
        'priority_kpis',
        'email_digest_enabled',
        'email_digest_frequency',
        'email_digest_recipient',
        'last_digest_sent_at',
    ];

    protected $casts = [
        'widget_order' => 'array',
        'hidden_widgets' => 'array',
        'priority_kpis' => 'array',
        'email_digest_enabled' => 'boolean',
        'last_digest_sent_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
