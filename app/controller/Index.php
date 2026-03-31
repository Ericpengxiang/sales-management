<?php
declare(strict_types=1);

namespace app\controller;

/**
 * 首页控制器：跳转到客户管理列表
 */
class Index extends BaseController
{
    /**
     * 默认首页重定向到客户列表
     */
    public function index()
    {
        return redirect('/customer');
    }
}
