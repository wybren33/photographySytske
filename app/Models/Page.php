<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'content', 'password'];

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    /** De eerste foto van de collectie, als omslag in het overzicht. */
    public function cover()
    {
        return $this->hasOne(Product::class)->oldestOfMany();
    }
}
