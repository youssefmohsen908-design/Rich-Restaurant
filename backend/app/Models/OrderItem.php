<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class OrderItem extends Model {protected $fillable=['product_id','product_name','product_name_en','unit_price','quantity'];
    public function getDisplayNameAttribute(): string { return app()->getLocale() === 'en' && filled($this->product_name_en) ? $this->product_name_en : (string) $this->product_name; }protected $casts=['unit_price'=>'decimal:2'];}
