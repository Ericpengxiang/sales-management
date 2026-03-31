<?php
declare(strict_types=1);
namespace app\model;
use think\Model;

class Admin extends Model
{
    protected $name = 'admins';
    protected $field = ['username', 'password', 'real_name', 'last_login'];
    protected $autoWriteTimestamp = true;
    protected $hidden = ['password'];
}
