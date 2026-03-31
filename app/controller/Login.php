<?php
declare(strict_types=1);
namespace app\controller;

use app\BaseController;
use app\model\Admin;
use think\facade\Session;

class Login extends BaseController
{
    protected $middleware = [];

    public function index()
    {
        if (Session::get('admin_id')) {
            return redirect('/dashboard');
        }
        return view();
    }

    public function doLogin()
    {
        $username = trim((string)$this->request->post('username', ''));
        $password = (string)$this->request->post('password', '');
        if ($username === '' || $password === '') {
            return json(['code' => 1, 'msg' => '请输入账号和密码']);
        }
        $admin = Admin::where('username', $username)->find();
        if (!$admin || md5($password) !== $admin->password) {
            return json(['code' => 1, 'msg' => '账号或密码错误']);
        }
        Session::set('admin_id', (int)$admin->id);
        Session::set('admin_name', (string)($admin->real_name ?: $admin->username));
        $admin->last_login = date('Y-m-d H:i:s');
        $admin->save();
        return json(['code' => 0, 'msg' => '登录成功', 'data' => ['url' => '/dashboard']]);
    }

    public function logout()
    {
        Session::clear();
        return redirect('/login');
    }
}
