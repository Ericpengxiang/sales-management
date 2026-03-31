<?php
declare(strict_types=1);
namespace app\controller;

use think\facade\Db;
use think\facade\Session;

class ReturnOrder extends \app\BaseController
{
    protected function checkAdminAuth()
    {
        if (!Session::get('admin_id')) {
            if ($this->request->isAjax()) return json(['code' => 1, 'msg' => '请先登录', 'data' => new \stdClass()]);
            return redirect('/login/index');
        }
        return null;
    }

    protected function checkSalesAuth()
    {
        if (!Session::get('sales_id')) {
            if ($this->request->isAjax()) return json(['code' => 1, 'msg' => '请先登录', 'data' => new \stdClass()]);
            return redirect('/salesLogin/index');
        }
        return null;
    }

    // 管理员：查看所有退货申请
    public function index()
    {
        $auth = $this->checkAdminAuth(); if ($auth) return $auth;
        $status  = $this->request->get('status', '');
        $keyword = $this->request->get('keyword', '');
        $query = Db::name('returns');
        if ($status !== '') $query = $query->where('status', (int)$status);
        if ($keyword) $query = $query->whereLike('order_no|customer_name|salesperson_name', "%{$keyword}%");
        $list = $query->order('id', 'desc')->paginate(15);
        return view('return_order/index', [
            'list'      => $list,
            'status'    => $status,
            'keyword'   => $keyword,
            'adminName' => Session::get('admin_name', '管理员'),
        ]);
    }

    // 管理员：审核退货
    public function review()
    {
        $auth = $this->checkAdminAuth(); if ($auth) return $auth;
        $id     = (int)$this->request->post('id', 0);
        $action = (int)$this->request->post('action', 0); // 1批准 2拒绝
        $remark = trim($this->request->post('remark', ''));
        if (!in_array($action, [1, 2])) return json(['code' => 1, 'msg' => '无效操作', 'data' => new \stdClass()]);
        $ret = Db::name('returns')->find($id);
        if (!$ret || $ret['status'] != 0) return json(['code' => 1, 'msg' => '申请不存在或已处理', 'data' => new \stdClass()]);
        Db::name('returns')->where('id', $id)->update([
            'status'       => $action,
            'admin_remark' => $remark,
            'review_time'  => date('Y-m-d H:i:s'),
        ]);
        return json(['code' => 0, 'msg' => $action == 1 ? '已批准' : '已拒绝', 'data' => new \stdClass()]);
    }

    // 销售员：提交退货申请
    public function apply()
    {
        $auth = $this->checkSalesAuth(); if ($auth) return $auth;
        if ($this->request->isPost()) {
            $orderId  = (int)$this->request->post('order_id', 0);
            $reason   = trim($this->request->post('reason', ''));
            if (!$orderId || !$reason) return json(['code' => 1, 'msg' => '请填写完整信息', 'data' => new \stdClass()]);
            $salesId = (int)Session::get('sales_id');
            $order = Db::name('orders')->where('id', $orderId)->where('salesperson_id', $salesId)->find();
            if (!$order) return json(['code' => 1, 'msg' => '订单不存在或无权操作', 'data' => new \stdClass()]);
            $exists = Db::name('returns')->where('order_id', $orderId)->where('status', 0)->find();
            if ($exists) return json(['code' => 1, 'msg' => '该订单已有待审核的退货申请', 'data' => new \stdClass()]);
            Db::name('returns')->insert([
                'order_id'        => $orderId,
                'order_no'        => $order['order_no'],
                'salesperson_id'  => $salesId,
                'salesperson_name'=> Session::get('sales_name', ''),
                'customer_id'     => $order['customer_id'],
                'customer_name'   => $order['customer_name'],
                'return_amount'   => $order['total_amount'],
                'reason'          => $reason,
                'status'          => 0,
                'apply_time'      => date('Y-m-d H:i:s'),
            ]);
            return json(['code' => 0, 'msg' => '退货申请已提交，等待管理员审核', 'data' => new \stdClass()]);
        }
        $salesId = (int)Session::get('sales_id');
        $orders = Db::name('orders')
            ->where('salesperson_id', $salesId)
            ->whereIn('status', [2, 3])
            ->field('id,order_no,customer_name,total_amount,create_time')
            ->order('id', 'desc')
            ->select();
        return view('return_order/apply', [
            'orders'    => $orders,
            'salesName' => Session::get('sales_name', ''),
        ]);
    }

    // 销售员：查看自己的退货申请
    public function myReturns()
    {
        $auth = $this->checkSalesAuth(); if ($auth) return $auth;
        $salesId = (int)Session::get('sales_id');
        $list = Db::name('returns')->where('salesperson_id', $salesId)->order('id', 'desc')->paginate(15);
        return view('return_order/my_returns', [
            'list'      => $list,
            'salesName' => Session::get('sales_name', ''),
        ]);
    }
}
