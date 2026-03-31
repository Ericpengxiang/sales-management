<?php
declare(strict_types=1);
namespace app\model;
use think\Model;

class Product extends Model
{
    protected $name = 'products';
    protected $field = ['category_id', 'name', 'code', 'price', 'stock', 'unit', 'status', 'remark'];
    protected $autoWriteTimestamp = true;
    protected $type = [
        'price'  => 'float',
        'stock'  => 'integer',
        'status' => 'integer',
    ];
    protected $append = ['status_text', 'category_name'];

    public function getStatusTextAttr($value, $data): string
    {
        return ($data['status'] ?? 1) == 1 ? '上架' : '下架';
    }

    public function getCategoryNameAttr($value, $data): string
    {
        static $map = null;
        if ($map === null) {
            $map = Category::column('name', 'id');
        }
        return $map[$data['category_id'] ?? 0] ?? '未知';
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function searchKeywordAttr($query, $value): void
    {
        if ($value === null || $value === '') return;
        $kw = '%' . addcslashes((string)$value, '%_\\') . '%';
        $query->where(function ($q) use ($kw) {
            $q->where('name', 'like', $kw)->whereOr('code', 'like', $kw);
        });
    }

    public function searchCategoryIdAttr($query, $value): void
    {
        if ($value === null || $value === '') return;
        $query->where('category_id', (int)$value);
    }

    public function searchStatusAttr($query, $value): void
    {
        if ($value === null || $value === '') return;
        $query->where('status', (int)$value);
    }
}
