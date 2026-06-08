<?php

namespace App\Models;

use App\Domain\Ai\GenerationStatus;
use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiGeneration extends Model
{
    use HasUuids, BelongsToStore;

    protected $table = 'ai_generations';

    protected $fillable = [
        'store_id', 'user_id', 'kind', 'status', 'target_type', 'target_id',
        'prompt_input', 'output', 'input_tokens', 'output_tokens', 'error',
    ];

    protected $casts = [
        'status' => GenerationStatus::class,
        'prompt_input' => 'array',
        'input_tokens' => 'int',
        'output_tokens' => 'int',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
