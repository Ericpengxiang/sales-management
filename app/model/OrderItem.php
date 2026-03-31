<?php
declare(strict_types=1);
namespace app\model;
use think\Model;

class OrderItem extends Model
{
    protected $name = 'order_items';
    protected $autoWriteTimestamp = false;
    protected $field = ['order_id', 'product_id', 'product_name', 'price', 'qty', 'subtotal'];
    protected $type = [
        'price'    => 'float',
        'subtotal' => 'float',
        'qty'      => 'integer',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
