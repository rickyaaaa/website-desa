<?php

namespace App\Models;

use App\Enums\ComplaintCategory;
use App\Enums\ComplaintStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Complaint extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'category', 'body', 'attachment_path', 'attachment_name'];

    protected $hidden = ['email', 'phone', 'attachment_path', 'attachment_name'];

    protected function casts(): array
    {
        return ['category' => ComplaintCategory::class, 'status' => ComplaintStatus::class];
    }

    public function subject(): string
    {
        return Str::limit(Str::squish($this->body), 75);
    }
}
