<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Every Product/Post/ProductCategory/PostCategory is 1:1 paired with a Page
 * (see each model's page() relation, and Page's product()/post()/category()
 * relations). An orphaned Page (SEO/puck-builder content for an entity that
 * no longer exists) is never useful, so deleting the entity takes its Page
 * with it. It does not work the other way round: such a Page cannot be deleted
 * on its own (see Page::isDeletable()).
 */
class PageCascade
{
    /**
     * Call when deleting a Product/Post/ProductCategory/PostCategory. Page has
     * no SoftDeletes trait, so $page->delete() is always a permanent delete —
     * leaving it merely soft-deleted would outlive an entity that's gone for
     * good, and its `cms`/`page_revisions` rows cascade with it at the DB level.
     */
    public static function deletePageFor(Model $entity): void
    {
        $entity->page?->delete();
    }
}
