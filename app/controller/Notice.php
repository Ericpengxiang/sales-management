<?php
declare(strict_types=1);
namespace app\controller;

use think\facade\Db;
use think\facade\Session;

class Notice extends \app\BaseController
{
    protected function checkAdminAuth()
    {
        if (!Session::get('admin_id')) {
            if ($this->request->isAjax()) return json(['code' => 1, 'msg' => '请先登录', 'data' => new \stdClass()]);
            return redirect('/login/index');
        }
        return null;
    }

    // 管理员：通知列表
    public function index()
    {
        $auth = $this->checkAdminAuth(); if ($auth) return $auth;
        $list = Db::name('notices')->order('id', 'desc')->paginate(15);
        return view('notice/index', [
            'list'      => $list,
            'adminName' => Session::get('admin_name', '管理员'),
        ]);
    }

    // 管理员：发布通知
    public function add()
    {
        $auth = $this->checkAdminAuth(); if ($auth) return $auth;
        if ($this->request->isPost()) {
            $data = [
                'title'    => trim($this->request->post('title', '')),
                'content'  => trim($this->request->post('content', '')),
                'type'     => (int)$this->request->post('type', 1),
                'target'   => (int)$this->request->post('target', 0),
                'target_id'=> (int)$this->request->post('target_id', 0),
                'admin_id' => (int)Session::get('admin_id', 1),
            ];
            if (!$data['title'] || !$data['content']) {
                return json(['code' => 1, 'msg' => '标题和内容不能为空', 'data' => new \stdClass()]);
            }
            Db::name('notices')->insert($data);
            return json(['code' => 0, 'msg' => '发布成功', 'data' => new \stdClass()]);
        }
        $salespersons = Db::name('salespersons')->where('status', 1)->field('id,name')->select();
        return view('notice/add', [
            'salespersons' => $salespersons,
            'adminName'    => Session::get('admin_name', '管理员'),
        ]);
    }

    // 管理员：删除通知
    public function delete()
    {
        $auth = $this->checkAdminAuth(); if ($auth) return $auth;
        $id = (int)$this->request->post('id', 0);
        Db::name('notices')->where('id', $id)->delete();
        return json(['code' => 0, 'msg' => '删除成功', 'data' => new \stdClass()]);
    }

    // 销售员：查看通知
    public function salesList()
    {
        if (!Session::get('sales_id')) return redirect('/salesLogin/index');
        $salesId = (int)Session::get('sales_id');
        $list = Db::name('notices')
            ->where(function($q) use ($salesId) {
                $q->where('target', 0)->whereOr(function($q2) use ($salesId) {
                    $q2->where('target', 1)->where('target_id', $salesId);
                });
            })
            ->order('id', 'desc')
            ->paginate(15);
        return view('notice/sales_list', [
            'list'      => $list,
            'salesName' => Session::get('sales_name', ''),
        ]);
    }
}
