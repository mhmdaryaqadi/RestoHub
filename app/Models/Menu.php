<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Menu extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'description',
        'base_price',
        'stock',
        'image',
        'badge',
        'is_available',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'integer',
            'stock' => 'integer',
            'is_available' => 'boolean',
        ];
    }

    public function hasSufficientStock(int $qty): bool
    {
        if (! $this->is_available) {
            return false;
        }

        if ($this->stock === null) {
            return true;
        }

        return $this->stock >= $qty;
    }

    public function decrementStock(int $qty): void
    {
        if ($this->stock === null) {
            return;
        }

        $nextStock = max(0, $this->stock - $qty);
        $this->update([
            'stock' => $nextStock,
            'is_available' => $nextStock > 0 ? $this->is_available : false,
        ]);
    }

    public function restoreStock(int $qty): void
    {
        if ($this->stock === null) {
            return;
        }

        $wasZero = $this->stock <= 0;
        $nextStock = $this->stock + max(0, $qty);
        $this->update([
            'stock' => $nextStock,
            'is_available' => ($wasZero && $nextStock > 0) ? true : $this->is_available,
        ]);
    }

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image) {
            return null;
        }

        if (str_starts_with($this->image, 'http://') || str_starts_with($this->image, 'https://')) {
            return $this->image;
        }

        if (Storage::disk('public')->exists($this->image)) {
            return Storage::url($this->image);
        }

        if (file_exists(public_path('images/' . $this->image))) {
            return asset('images/' . $this->image);
        }

        return null;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function modifierGroups(): BelongsToMany
    {
        return $this->belongsToMany(ModifierGroup::class, 'menu_modifier_groups')
            ->withTimestamps();
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
