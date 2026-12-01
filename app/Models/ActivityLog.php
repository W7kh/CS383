<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Log;

class ActivityLog extends Model
{
    protected $fillable = ['user_id', 'action', 'description', 'ip_address'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Records an important action in the activity_logs table (shown to admins)
     * and in the daily log file in storage/logs (Log facade, PSR-3 "info" level).
     * Usage: ActivityLog::record('car.created', 'Created car Toyota Camry');
     */
    public static function record(string $action, string $description): self
    {
        Log::info($action.': '.$description, ['user_id' => auth()->id()]);

        return self::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'description' => $description,
            'ip_address' => request()->ip(),
        ]);
    }
}
