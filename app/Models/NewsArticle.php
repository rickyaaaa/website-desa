<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NewsArticle extends Model
{
    protected $table = 'news';

    protected $fillable = ['news_category_id', 'slug', 'title', 'summary', 'body', 'image_path', 'image_alt', 'published_at'];

    protected function casts(): array
    {
        return ['published_at' => 'immutable_date'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(NewsCategory::class, 'news_category_id');
    }

    public function media(): HasMany
    {
        return $this->hasMany(NewsMedia::class)->orderBy('position')->orderBy('id');
    }
}
