<?php
declare(strict_types=1);
namespace app\controller;

use think\facade\Db;
use think\facade\Session;
use think\facade\View;

class SalesLogin extends \app\BaseController
{
    public function index()
    {
        if (Session::get('sales_id')) {
            return redirect('/salesDashboard/index');
        }
        return View::fetch();
    }

    public function doLogin()
    {
        $username = trim((string)$this->request->post('username', ''));
        $password = trim((string)$this->request->post('password', ''));
        if (!$username || !$password) {
            return json(['code' => 1, 'msg' => '账号和密码不能为空', 'data' => new \stdClass()]);
        }
        $person = Db::name('salespersons')
            ->where('username', $username)
            ->where('status', 1)
            ->find();
        if (!$person || $person['password'] !== md5($password)) {
            return json(['code' => 1, 'msg' => '账号或密码错误', 'data' => new \stdClass()]);
        }
        Db::name('salespersons')->where('id', $person['id'])->update(['last_login' => date('Y-m-d H:i:s')]);
        Session::set('sales_id', $person['id']);
        Session::set('sales_name', $person['name']);
        Session::set('sales_region', $person['region']);
        return json(['code' => 0, 'msg' => '登录成功', 'data' => ['url' => '/salesDashboard/index']]);
    }

    public function logout()
    {
        Session::delete('sales_id');
        Session::delete('sales_name');
        Session::delete('sales_region');
        return redirect('/salesLogin/index');
    }
}
