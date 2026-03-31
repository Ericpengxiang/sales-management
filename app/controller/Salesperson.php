<?php
declare(strict_types=1);
namespace app\controller;

use think\facade\Db;
use think\facade\View;

class Salesperson extends \app\BaseController
{
    public function index()
    {
        return View::fetch();
    }

    public function listJson()
    {
        $page = max(1, (int)$this->request->param('page', 1));
        $limit = 15;
        $total = Db::name('salespersons')->count();
        $list = Db::name('salespersons')->order('id', 'asc')->page($page, $limit)->select()->toArray();
        // 统计每个销售员的订单数和销售额
        foreach ($list as &$s) {
            $s['order_count'] = Db::name('orders')->where('salesperson_id', $s['id'])->count();
            $s['total_amount'] = Db::name('orders')->where('salesperson_id', $s['id'])->where('review_status', 1)->sum('total_amount');
        }
        return json(['code' => 0, 'msg' => '', 'count' => $total, 'data' => $list]);
    }

    public function save()
    {
        $id = (int)$this->request->post('id', 0);
        $name = trim((string)$this->request->post('name', ''));
        $username = trim((string)$this->request->post('username', ''));
        $password = trim((string)$this->request->post('password', ''));
        $phone = trim((string)$this->request->post('phone', ''));
        $email = trim((string)$this->request->post('email', ''));
        $region = trim((string)$this->request->post('region', ''));
        $status = (int)$this->request->post('status', 1);

        if (!$name || !$username) {
            return json(['code' => 1, 'msg' => '姓名和账号不能为空', 'data' => new \stdClass()]);
        }

        // 检查账号唯一性
        $exists = Db::name('salespersons')->where('username', $username)->when($id, function($q) use ($id) {
            $q->where('id', '<>', $id);
        })->find();
        if ($exists) return json(['code' => 1, 'msg' => '账号已存在', 'data' => new \stdClass()]);

        $data = ['name' => $name, 'username' => $username, 'phone' => $phone, 'email' => $email, 'region' => $region, 'status' => $status, 'updated_at' => date('Y-m-d H:i:s')];
        if ($password) $data['password'] = md5($password);

        if ($id) {
            Db::name('salespersons')->where('id', $id)->update($data);
        } else {
            if (!$password) return json(['code' => 1, 'msg' => '新增销售员必须设置密码', 'data' => new \stdClass()]);
            $data['created_at'] = date('Y-m-d H:i:s');
            Db::name('salespersons')->insert($data);
        }
        return json(['code' => 0, 'msg' => '保存成功', 'data' => new \stdClass()]);
    }

    public function delete()
    {
        $id = (int)$this->request->post('id', 0);
        Db::name('salespersons')->where('id', $id)->update(['status' => 0]);
        return json(['code' => 0, 'msg' => '已禁用该销售员', 'data' => new \stdClass()]);
    }

    public function detail()
    {
        $id = (int)$this->request->param('id', 0);
        $data = Db::name('salespersons')->find($id);
        if ($data) unset($data['password']);
        return json(['code' => 0, 'msg' => '', 'data' => $data ?: new \stdClass()]);
    }

    public function resetPwd()
    {
        $id = (int)$this->request->post('id', 0);
        $newPwd = trim((string)$this->request->post('password', '123456'));
        Db::name('salespersons')->where('id', $id)->update(['password' => md5($newPwd)]);
        return json(['code' => 0, 'msg' => '密码已重置为：' . $newPwd, 'data' => new \stdClass()]);
    }
}
