<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use think\facade\Session;

class Index extends BaseController
{
    public function index()
    {
        if (!Session::get('admin_id')) {
            return redirect('/login');
        }
        return redirect('/dashboard');
    }
}
