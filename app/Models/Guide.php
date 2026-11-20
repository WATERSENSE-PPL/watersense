<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Panduan baku mutu & SOP perawatan (PBI #26). */
class Guide extends Model
{
    protected $fillable = ['category', 'title', 'content', 'sort_order'];
}
