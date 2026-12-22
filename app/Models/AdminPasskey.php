<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A passkey (fingerprint, face, device PIN or security key) an admin can sign in with. */
class AdminPasskey extends Model
{
    use \App\Concerns\LogsActivity;

    /** Changes on every sign-in: not worth a History line. */
    protected array $activityIgnore = ['sign_count', 'last_used_at'];

    protected $guarded = [];

    protected $casts = ['last_used_at' => 'datetime', 'sign_count' => 'integer'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'admin_user_id');
    }
}
