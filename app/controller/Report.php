<?php
declare(strict_types=1);
namespace app\controller;

use think\facade\Db;
use think\facade\Session;

class Report extends \app\BaseController
{
    protected function checkAuth()
    {
        if (!Session::get('admin_id')) {
            if ($this->request->isAjax()) return json(['code' => 1, 'msg' => '请先登录', 'data' => new \stdClass()]);
            return redirect('/login/index');
        }
        return null;
    }

    // 销售总报表
    public function index()
    {
        $auth = $this->checkAuth(); if ($auth) return $auth;
        $year  = (int)$this->request->get('year', date('Y'));
        $month = $this->request->get('month', '');

        // 按月统计年度销售额
        $monthlyData = Db::name('orders')
            ->whereYear('create_time', $year)
            ->whereIn('status', [1, 2, 3])
            ->field("DATE_FORMAT(create_time,'%m') as month, SUM(total_amount) as amount, COUNT(*) as cnt")
            ->group("DATE_FORMAT(create_time,'%m')")
            ->order('month', 'asc')
            ->select()->toArray();

        // 按销售员统计
        $salesData = Db::name('orders')
            ->whereYear('create_time', $year)
            ->whereIn('status', [1, 2, 3])
            ->field("salesperson_name, SUM(total_amount) as amount, COUNT(*) as cnt")
            ->group('salesperson_name')
            ->order('amount', 'desc')
            ->select()->toArray();

        // 按产品统计
        $productData = Db::name('order_items')
            ->alias('oi')
            ->join('orders o', 'oi.order_id = o.id')
            ->whereYear('o.create_time', $year)
            ->whereIn('o.status', [1, 2, 3])
            ->field("oi.product_name, SUM(oi.qty) as total_qty, SUM(oi.subtotal) as total_amount")
            ->group('oi.product_name')
            ->order('total_amount', 'desc')
            ->limit(10)
            ->select()->toArray();

        // 按客户统计
        $customerData = Db::name('orders')
            ->whereYear('create_time', $year)
            ->whereIn('status', [1, 2, 3])
            ->field("customer_name, SUM(total_amount) as amount, COUNT(*) as cnt")
            ->group('customer_name')
            ->order('amount', 'desc')
            ->limit(10)
            ->select()->toArray();

        // 年度汇总
        $summary = Db::name('orders')
            ->whereYear('create_time', $year)
            ->whereIn('status', [1, 2, 3])
            ->field("SUM(total_amount) as total, COUNT(*) as cnt, AVG(total_amount) as avg_amount")
            ->find();

        return view('report/index', [
            'year'         => $year,
            'monthlyData'  => json_encode($monthlyData, JSON_UNESCAPED_UNICODE),
            'salesData'    => json_encode($salesData, JSON_UNESCAPED_UNICODE),
            'productData'  => json_encode($productData, JSON_UNESCAPED_UNICODE),
            'customerData' => json_encode($customerData, JSON_UNESCAPED_UNICODE),
            'summary'      => $summary,
            'adminName'    => Session::get('admin_name', '管理员'),
        ]);
    }
}
