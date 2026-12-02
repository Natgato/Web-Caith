<?php

namespace App\Models;

class Post extends EditorialRecord
{
    protected function casts(): array
    {
        return [...parent::casts(), 'is_featured' => 'boolean'];
    }
}
