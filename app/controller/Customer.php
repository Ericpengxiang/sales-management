<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\model\Customer as CustomerModel;
use app\validate\Customer as CustomerValidate;
use think\facade\Session;
use think\response\Json;

/**
 * 客户管理控制器
 * 提供列表、新增、编辑、删除及统计接口
 */
class Customer extends BaseController
{
    // 已引入 BaseController
    /**
     * 客户列表页
     * 支持关键词、等级、状态筛选与分页；附带统计数据与成功提示
     *
         */
    public function index()
    {
        // GET 参数：keyword、level、status
        $keyword = $this->request->get('keyword', '', 'trim');
        $level   = $this->request->get('level', '');
        $status  = $this->request->get('status', '');

        // 组装搜索条件（空字符串不传，避免搜索器误筛）
        $search = [];
        if ($keyword !== '') {
            $search['keyword'] = $keyword;
        }
        if ($level !== '' && $level !== null) {
            $search['level'] = $level;
        }
        if ($status !== '' && $status !== null) {
            $search['status'] = $status;
        }

        $query = CustomerModel::order('id', 'desc');
        if ($search !== []) {
            $query = CustomerModel::withSearch(array_keys($search), $search)->order('id', 'desc');
        }

        // 每页 10 条
        $list = $query->paginate([
            'list_rows' => 10,
            'query'     => $this->request->get(),
        ]);

        // 统计数据
        $stats = CustomerModel::getStats();

        // 读取一次性成功提示（新增/编辑后跳转）
        $success = Session::pull('customer_success');

        // 列表序号起始值（当前页第一条的序号减 1，模板中与 volist 下标相加）
        $pageStart = ($list->currentPage() - 1) * $list->listRows();

        return view('customer/index', [
            'list'      => $list,
            'page'      => $list->render(),
            'stats'     => $stats,
            'keyword'   => $keyword,
            'level'     => $level,
            'status'    => $status,
            'success'   => $success,
            'pageStart' => $pageStart,
            'listTotal' => $list->total(),
            'adminName' => Session::get('admin_name', '管理员'),
        ]);
    }

    /**
     * 新增客户
     * GET：表单页；POST：校验后写入，成功写入 Session 提示并跳转列表
     *
         */
    public function add()
    {
        if ($this->request->isGet()) {
            return view('customer/add', [
                'nav'       => 'customer',
                'adminName' => Session::get('admin_name', '管理员'),
            ]);
        }

        // POST：接收表单字段
        $data = $this->request->only([
            'name', 'gender', 'phone', 'email', 'company', 'address', 'level', 'status', 'remark',
        ]);

        $validate = new CustomerValidate();
        if (!$validate->check($data)) {
            return json(['code' => 1, 'msg' => $validate->getError()]);
        }

        CustomerModel::create($data);
        Session::set('customer_success', '客户添加成功');

        // 前端 Ajax 收到成功后跳转列表页，下一请求读取 Session 显示绿色提示条
        return json(['code' => 0, 'msg' => 'ok', 'url' => '/customer']);
    }

    /**
     * 编辑客户
     *
     * @param int|string $id 主键
         */
    public function edit($id)
    {
        $id = (int) $id;
        $row = CustomerModel::find($id);
        if (!$row) {
            if ($this->request->isPost()) {
                return json(['code' => 1, 'msg' => '客户不存在']);
            }
            return redirect('/customer');
        }

        if ($this->request->isGet()) {
            return view('customer/edit', [
                'customer'  => $row,
                'nav'       => 'customer',
                'adminName' => Session::get('admin_name', '管理员'),
            ]);
        }

        $data = $this->request->only([
            'name', 'gender', 'phone', 'email', 'company', 'address', 'level', 'status', 'remark',
        ]);

        $validate = new CustomerValidate();
        if (!$validate->check($data)) {
            return json(['code' => 1, 'msg' => $validate->getError()]);
        }

        $row->save($data);
        Session::set('customer_success', '客户信息已更新');

        return json(['code' => 0, 'msg' => 'ok', 'url' => '/customer']);
    }

    /**
     * 删除客户（物理删除）
     * 仅接受 POST，供 Ajax 调用
     *
     * @param int|string $id 主键
     * @return Json
     */
    public function delete($id): Json
    {
        if (!$this->request->isPost()) {
            return json(['code' => 1, 'msg' => '请求方式错误']);
        }

        $id = (int) $id;
        $row = CustomerModel::find($id);
        if (!$row) {
            return json(['code' => 1, 'msg' => '客户不存在']);
        }

        $row->delete();

        return json(['code' => 0, 'msg' => '删除成功']);
    }

    /**
     * 获取统计数据（可选 Ajax 接口）
     *
     * @return Json
     */
    public function getStats(): Json
    {
        return json(['code' => 0, 'data' => CustomerModel::getStats()]);
    }
}
