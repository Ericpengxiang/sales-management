<?php
declare(strict_types=1);
namespace app\model;
use think\Model;

class Category extends Model
{
    protected $name = 'categories';
    protected $field = ['name', 'sort'];
    protected $autoWriteTimestamp = true;
}
