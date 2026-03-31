<?php
declare(strict_types=1);
namespace app\controller;

use think\facade\Db;
use think\facade\Session;
use think\facade\View;

class ReturnOrder extends \app\BaseController
{
    protected function checkAdmin()
    {
        if (!Session::get('admin_id')) {
            return redirect('/login/index');
        }
        return null;
    }

    public function index()
    {
        $auth = $this->checkAdmin();
        if ($auth) return $auth;
        View::assign('adminName', Session::get('admin_name') ?: '管理员');
        return View::fetch();
    }

    public function listJson()
    {
        if (!Session::get('admin_id')) return json(['code' => 1, 'msg' => '未登录', 'data' => []]);
        $page  = max(1, (int)$this->request->param('page', 1));
        $limit = 15;
        $status = $this->request->param('status', '');

        $query = Db::name('return_orders')->alias('r')
            ->leftJoin('orders o', 'r.order_id = o.id')
            ->leftJoin('customers c', 'o.customer_id = c.id')
            ->leftJoin('salespersons sp', 'o.salesperson_id = sp.id')
            ->field('r.*, o.order_no, c.name as customer_name, sp.name as salesperson_name');

        if ($status !== '') {
            $query->where('r.status', $status);
        }

        $total = (clone $query)->count();
        $list  = $query->order('r.id', 'desc')->page($page, $limit)->select()->toArray();
        foreach ($list as &$row) {
            $row['create_time'] = date('Y-m-d H:i', is_numeric($row['create_time']) ? (int)$row['create_time'] : strtotime($row['create_time']));
        }
        return json(['code' => 0, 'msg' => '', 'count' => $total, 'data' => $list]);
    }

    public function review()
    {
        if (!Session::get('admin_id')) return json(['code' => 1, 'msg' => '未登录', 'data' => new \stdClass()]);
        $id     = (int)$this->request->post('id', 0);
        $action = $this->request->post('action', '');

        if (!$id || !in_array($action, ['approved', 'rejected'])) {
            return json(['code' => 1, 'msg' => '参数错误', 'data' => new \stdClass()]);
        }

        $ret = Db::name('return_orders')->find($id);
        if (!$ret) return json(['code' => 1, 'msg' => '记录不存在', 'data' => new \stdClass()]);
        if ($ret['status'] !== 'pending') return json(['code' => 1, 'msg' => '该申请已处理', 'data' => new \stdClass()]);

        Db::startTrans();
        try {
            Db::name('return_orders')->where('id', $id)->update([
                'status'      => $action,
                'update_time' => time(),
            ]);
            // 批准退货时将对应订单状态改为 returned
            if ($action === 'approved') {
                Db::name('orders')->where('id', $ret['order_id'])->update([
                    'status'      => 'returned',
                    'update_time' => time(),
                ]);
            }
            Db::commit();
            return json(['code' => 0, 'msg' => $action === 'approved' ? '已批准退货' : '已驳回申请', 'data' => new \stdClass()]);
        } catch (\Exception $e) {
            Db::rollback();
            return json(['code' => 1, 'msg' => '操作失败：' . $e->getMessage(), 'data' => new \stdClass()]);
        }
    }
}
