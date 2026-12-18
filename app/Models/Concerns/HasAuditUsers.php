<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

trait HasAuditUsers
{
    public static function bootHasAuditUsers(): void
    {
        static::creating(static function (Model $model): void {
            $authenticatedUserId = Auth::id();

            if ($authenticatedUserId !== null && $model->getAttribute('create_by') === null) {
                $model->setAttribute('create_by', (int) $authenticatedUserId);
            }
        });

        static::updating(static function (Model $model): void {
            $authenticatedUserId = Auth::id();

            if ($authenticatedUserId !== null) {
                $model->setAttribute('update_by', (int) $authenticatedUserId);
            }
        });
    }

    public function initializeHasAuditUsers(): void
    {
        $this->mergeCasts([
            'create_by' => 'integer',
            'update_by' => 'integer',
        ]);
    }

    /**
     * Get the user who created this record.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'create_by');
    }

    /**
     * Get the user who last updated this record.
     *
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'update_by');
    }
}
