<?php

namespace App\Models;

class Page extends EditorialRecord
{
    public function publicUrl(): string
    {
        return array_key_exists($this->slug, config('site.pages', []))
            ? route($this->slug)
            : route('page', ['slug' => $this->slug]);
    }

    public function isPublished(): bool
    {
        return $this->status === 'published' && $this->reviewed_at !== null
            && $this->published_at !== null && $this->published_at->lte(now());
    }
}
