<?php

namespace App\Src\DataAccess\Models;

use App\Src\DataAccess\Enums\Copy\CopyStatus;
use Database\Factories\CopyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('copies')]
#[Fillable([
    'book_id',
    'barcode',
    'status',
])]
class Copy extends Model
{
    /** @use HasFactory<CopyFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => CopyStatus::class,
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', CopyStatus::Available);
    }

    public function scopeLoaned(Builder $query): Builder
    {
        return $query->where('status', CopyStatus::Loaned);
    }
}
