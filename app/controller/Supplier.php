<?php
declare(strict_types=1);
namespace app\controller;

use think\facade\Db;
use think\facade\Session;

class Supplier extends \app\BaseController
{
    protected function checkAuth()
    {
        if (!Session::get('admin_id')) {
            if ($this->request->isAjax()) {
                return json(['code' => 1, 'msg' => '请先登录', 'data' => new \stdClass()]);
            }
            return redirect('/login/index');
        }
        return null;
    }

    public function index()
    {
        $auth = $this->checkAuth(); if ($auth) return $auth;
        $keyword = $this->request->get('keyword', '');
        $status  = $this->request->get('status', '');
        $query = Db::name('suppliers');
        if ($keyword) $query = $query->whereLike('name|contact|phone', "%{$keyword}%");
        if ($status !== '') $query = $query->where('status', (int)$status);
        $list = $query->order('id', 'desc')->paginate(15);
        return view('supplier/index', [
            'list'     => $list,
            'keyword'  => $keyword,
            'status'   => $status,
            'adminName'=> Session::get('admin_name', '管理员'),
        ]);
    }

    public function add()
    {
        $auth = $this->checkAuth(); if ($auth) return $auth;
        if ($this->request->isPost()) {
            $data = [
                'name'    => trim($this->request->post('name', '')),
                'contact' => trim($this->request->post('contact', '')),
                'phone'   => trim($this->request->post('phone', '')),
                'email'   => trim($this->request->post('email', '')),
                'address' => trim($this->request->post('address', '')),
                'remark'  => trim($this->request->post('remark', '')),
                'status'  => (int)$this->request->post('status', 1),
            ];
            if (!$data['name']) return json(['code' => 1, 'msg' => '供应商名称不能为空', 'data' => new \stdClass()]);
            Db::name('suppliers')->insert($data);
            return json(['code' => 0, 'msg' => '添加成功', 'data' => new \stdClass()]);
        }
        return view('supplier/add', ['adminName' => Session::get('admin_name', '管理员')]);
    }

    public function edit($id = 0)
    {
        $auth = $this->checkAuth(); if ($auth) return $auth;
        $supplier = Db::name('suppliers')->find((int)$id);
        if (!$supplier) return redirect('/supplier/index');
        if ($this->request->isPost()) {
            $data = [
                'name'    => trim($this->request->post('name', '')),
                'contact' => trim($this->request->post('contact', '')),
                'phone'   => trim($this->request->post('phone', '')),
                'email'   => trim($this->request->post('email', '')),
                'address' => trim($this->request->post('address', '')),
                'remark'  => trim($this->request->post('remark', '')),
                'status'  => (int)$this->request->post('status', 1),
            ];
            if (!$data['name']) return json(['code' => 1, 'msg' => '供应商名称不能为空', 'data' => new \stdClass()]);
            Db::name('suppliers')->where('id', (int)$id)->update($data);
            return json(['code' => 0, 'msg' => '更新成功', 'data' => new \stdClass()]);
        }
        return view('supplier/edit', ['supplier' => $supplier, 'adminName' => Session::get('admin_name', '管理员')]);
    }

    public function delete()
    {
        $auth = $this->checkAuth(); if ($auth) return $auth;
        $id = (int)$this->request->post('id', 0);
        Db::name('suppliers')->where('id', $id)->delete();
        return json(['code' => 0, 'msg' => '删除成功', 'data' => new \stdClass()]);
    }

    public function toggle()
    {
        $auth = $this->checkAuth(); if ($auth) return $auth;
        $id = (int)$this->request->post('id', 0);
        $s = Db::name('suppliers')->where('id', $id)->value('status');
        Db::name('suppliers')->where('id', $id)->update(['status' => $s ? 0 : 1]);
        return json(['code' => 0, 'msg' => '操作成功', 'data' => new \stdClass()]);
    }

    public function getList()
    {
        $auth = $this->checkAuth(); if ($auth) return $auth;
        $list = Db::name('suppliers')->where('status', 1)->field('id,name')->select();
        return json(['code' => 0, 'msg' => 'ok', 'data' => $list]);
    }
}
