<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $fillable = [
        'user_id',
        'actor_name',
        'event',
        'auditable_type',
        'auditable_id',
        'model_label',
        'old_values',
        'new_values',
        'metadata',
        'url',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'metadata' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getAuditableLabelAttribute(): string
    {
        return class_basename((string) $this->auditable_type) . ' #' . ($this->auditable_id ?? '-');
    }

    public function getEventLabelAttribute(): string
    {
        return match ($this->event) {
            'created' => 'Dibuat',
            'updated' => 'Diubah',
            'deleted' => 'Dihapus',
            'refund.requested' => 'Refund diajukan',
            'refund.approved' => 'Refund disetujui',
            'refund.rejected' => 'Refund ditolak',
            'refund.processed' => 'Refund diproses',
            'refund.reverted' => 'Refund dibatalkan',
            default => ucfirst((string) $this->event),
        };
    }
}
