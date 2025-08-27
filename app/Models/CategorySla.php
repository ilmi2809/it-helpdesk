<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CategorySla extends Model
{
    protected $fillable = ['category_id','priority','response_time_minutes'];

    public function category(){
        return $this->belongsTo(Category::class);
    }
}
