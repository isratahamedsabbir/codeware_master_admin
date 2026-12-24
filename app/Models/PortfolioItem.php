<?php

namespace App\Models;

use App\Concerns\HasCreator;
use App\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

/**
 * A project or a case study in the company portfolio (Admin → Portfolio). The two
 * kinds share this table; a case study also fills challenge / solution / result.
 */
class PortfolioItem extends Model
{
    use HasCreator, HasSlug, HasTranslations, SoftDeletes;

    public const TYPE_PROJECT = 'project';

    public const TYPE_CASE_STUDY = 'case_study';

    public array $translatable = ['title', 'summary', 'description', 'challenge', 'solution', 'result'];

    protected $fillable = [
        'type', 'title', 'summary', 'description', 'challenge', 'solution', 'result',
        'category', 'client', 'project_url', 'completed_on', 'featured_image',
        'status', 'is_featured', 'sort_order', 'slug', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'completed_on' => 'date',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopeProjects(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_PROJECT);
    }

    public function scopeCaseStudies(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_CASE_STUDY);
    }

    /** Storefront order: featured first, then the admin's own order. */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderByDesc('is_featured')->orderBy('sort_order')->orderByDesc('id');
    }

    public function isCaseStudy(): bool
    {
        return $this->type === self::TYPE_CASE_STUDY;
    }
}
