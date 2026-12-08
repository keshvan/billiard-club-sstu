<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
class BarItem extends Model
{
    protected $fillable = ['name', 'description', 'price', 'image_path'];
}