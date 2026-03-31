<?php
declare(strict_types=1);
namespace app\controller;

use think\facade\Db;
use think\facade\Session;
use think\facade\View;

class SalesDashboard extends \app\BaseController
{
    protected function checkAuth()
    {
        if (!Session::get('sales_id')) {
            if ($this->request->isAjax()) {
                return json(['code' => 1, 'msg' => '请先登录', 'data' => new \stdClass()]);
            }
            return redirect('/salesLogin/index');
        }
        return null;
    }

    public function index()
    {
        $auth = $this->checkAuth();
        if ($auth) return $auth;

        $salesId = Session::get('sales_id');
        $salesName = Session::get('sales_name') ?: '销售员';

        $now = time();
        $monthStart = mktime(0, 0, 0, (int)date('n'), 1);
        $lastMonthStart = mktime(0, 0, 0, (int)date('n') - 1, 1);
        $lastMonthEnd = $monthStart - 1;

        $monthAmount = Db::name('orders')->where('salesperson_id', $salesId)->where('status', 'done')->where('create_time', '>=', $monthStart)->sum('total_amount') ?: 0;
        $lastMonthAmount = Db::name('orders')->where('salesperson_id', $salesId)->where('status', 'done')->where('create_time', 'between', [$lastMonthStart, $lastMonthEnd])->sum('total_amount') ?: 0;
        $monthOrders = Db::name('orders')->where('salesperson_id', $salesId)->where('create_time', '>=', $monthStart)->count();
        $totalOrders = Db::name('orders')->where('salesperson_id', $salesId)->count();
        $pendingOrders = Db::name('orders')->where('salesperson_id', $salesId)->where('status', 'pending')->count();
        $myCustomers = Db::name('orders')->where('salesperson_id', $salesId)->distinct(true)->count('customer_id');
        $newCustomers = Db::name('orders')->where('salesperson_id', $salesId)->where('create_time', '>=', $monthStart)->distinct(true)->count('customer_id');

        // 近6个月趋势
        $myTrend = [];
        for ($i = 5; $i >= 0; $i--) {
            $ts = mktime(0, 0, 0, (int)date('n') - $i, 1);
            $te = mktime(0, 0, 0, (int)date('n') - $i + 1, 1) - 1;
            $amt = Db::name('orders')->where('salesperson_id', $salesId)->where('status', 'done')->where('create_time', 'between', [$ts, $te])->sum('total_amount') ?: 0;
            $myTrend[] = ['month' => date('Y-m', $ts), 'amount' => round((float)$amt, 2)];
        }

        // 最近5条订单
        $recentOrders = Db::name('orders')->alias('o')
            ->leftJoin('customers c', 'o.customer_id = c.id')
            ->where('o.salesperson_id', $salesId)
            ->field('o.*, c.name as customer_name')
            ->order('o.id', 'desc')
            ->limit(5)
            ->select()->toArray();

        // 最新通知
        $notices = Db::name('notices')->where('target', 'all')->order('id', 'desc')->limit(5)->select()->toArray();
        foreach ($notices as &$n) {
            $n['create_time'] = date('Y-m-d H:i', is_numeric($n['create_time']) ? (int)$n['create_time'] : strtotime($n['create_time']));
        }

        // 未读通知数
        $unreadCount = Db::name('notices')->where('target', 'all')->count();

        View::assign([
            'salesName'       => $salesName,
            'today'           => date('Y年m月d日'),
            'monthAmount'     => $monthAmount,
            'lastMonthAmount' => $lastMonthAmount,
            'monthOrders'     => $monthOrders,
            'totalOrders'     => $totalOrders,
            'pendingOrders'   => $pendingOrders,
            'myCustomers'     => $myCustomers,
            'newCustomers'    => $newCustomers,
            'myTrend'         => json_encode($myTrend),
            'recentOrders'    => $recentOrders,
            'notices'         => $notices,
            'unreadCount'     => $unreadCount,
        ]);
        return View::fetch();
    }

    // 我的订单列表
    public function myOrders()
    {
        $auth = $this->checkAuth();
        if ($auth) return $auth;
        View::assign(['salesName' => Session::get('sales_name') ?: '销售员']);
        return View::fetch();
    }

    public function myOrdersJson()
    {
        if (!Session::get('sales_id')) return json(['code' => 1, 'msg' => '未登录', 'data' => []]);
        $salesId = Session::get('sales_id');
        $page = max(1, (int)$this->request->param('page', 1));
        $limit = 15;

        $query = Db::name('orders')->alias('o')
            ->leftJoin('customers c', 'o.customer_id = c.id')
            ->where('o.salesperson_id', $salesId)
            ->field('o.*, c.name as customer_name');

        $total = (clone $query)->count();
        $list = $query->order('o.id', 'desc')->page($page, $limit)->select()->toArray();
        foreach ($list as &$row) {
            $row['create_time'] = date('Y-m-d H:i', is_numeric($row['create_time']) ? (int)$row['create_time'] : strtotime($row['create_time']));
        }
        return json(['code' => 0, 'msg' => '', 'count' => $total, 'data' => $list]);
    }

    // 创建新订单
    public function createOrder()
    {
        $auth = $this->checkAuth();
        if ($auth) return $auth;
        $customers = Db::name('customers')->where('status', 1)->field('id,name,company')->select()->toArray();
        $products = Db::name('products')->where('status', 1)->where('stock', '>', 0)->field('id,name,price,stock,unit')->select()->toArray();
        View::assign([
            'customers' => $customers,
            'products'  => $products,
            'salesName' => Session::get('sales_name') ?: '销售员',
        ]);
        return View::fetch();
    }

    public function submitOrder()
    {
        if (!Session::get('sales_id')) return json(['code' => 1, 'msg' => '请先登录', 'data' => new \stdClass()]);
        $salesId = Session::get('sales_id');
        $customerId = (int)$this->request->post('customer_id', 0);
        $remark = trim((string)$this->request->post('remark', ''));
        $items = $this->request->post('items', []);

        if (!$customerId) return json(['code' => 1, 'msg' => '请选择客户', 'data' => new \stdClass()]);
        if (empty($items)) return json(['code' => 1, 'msg' => '请至少添加一个产品', 'data' => new \stdClass()]);

        Db::startTrans();
        try {
            $totalAmount = 0;
            $orderItems = [];
            foreach ($items as $item) {
                $productId = (int)($item['product_id'] ?? 0);
                $qty = max(1, (int)($item['qty'] ?? 1));
                $product = Db::name('products')->find($productId);
                if (!$product) throw new \Exception('产品不存在');
                $subtotal = round($product['price'] * $qty, 2);
                $totalAmount += $subtotal;
                $orderItems[] = [
                    'product_id'   => $productId,
                    'product_name' => $product['name'],
                    'price'        => $product['price'],
                    'qty'          => $qty,
                    'subtotal'     => $subtotal,
                ];
            }

            $orderNo = 'ORD' . date('Ymd') . str_pad((string)rand(1, 9999), 4, '0', STR_PAD_LEFT);
            $orderId = Db::name('orders')->insertGetId([
                'order_no'       => $orderNo,
                'customer_id'    => $customerId,
                'salesperson_id' => $salesId,
                'total_amount'   => $totalAmount,
                'status'         => 'pending',
                'remark'         => $remark,
                'create_time'    => time(),
                'update_time'    => time(),
            ]);

            foreach ($orderItems as &$oi) {
                $oi['order_id'] = $orderId;
            }
            Db::name('order_items')->insertAll($orderItems);

            Db::commit();
            return json(['code' => 0, 'msg' => '订单提交成功，等待管理员审核', 'data' => ['order_id' => $orderId]]);
        } catch (\Exception $e) {
            Db::rollback();
            return json(['code' => 1, 'msg' => '提交失败：' . $e->getMessage(), 'data' => new \stdClass()]);
        }
    }

    // 退货申请列表
    public function myReturns()
    {
        $auth = $this->checkAuth();
        if ($auth) return $auth;
        View::assign(['salesName' => Session::get('sales_name') ?: '销售员']);
        return View::fetch();
    }

    public function myReturnsJson()
    {
        if (!Session::get('sales_id')) return json(['code' => 1, 'msg' => '未登录', 'data' => []]);
        $salesId = Session::get('sales_id');
        $page = max(1, (int)$this->request->param('page', 1));
        $limit = 15;

        $query = Db::name('return_orders')->alias('r')
            ->leftJoin('orders o', 'r.order_id = o.id')
            ->leftJoin('customers c', 'o.customer_id = c.id')
            ->where('o.salesperson_id', $salesId)
            ->field('r.*, o.order_no, c.name as customer_name');

        $total = (clone $query)->count();
        $list = $query->order('r.id', 'desc')->page($page, $limit)->select()->toArray();
        foreach ($list as &$row) {
            $row['create_time'] = date('Y-m-d H:i', is_numeric($row['create_time']) ? (int)$row['create_time'] : strtotime($row['create_time']));
        }
        return json(['code' => 0, 'msg' => '', 'count' => $total, 'data' => $list]);
    }

    public function submitReturn()
    {
        if (!Session::get('sales_id')) return json(['code' => 1, 'msg' => '请先登录', 'data' => new \stdClass()]);
        $orderId = (int)$this->request->post('order_id', 0);
        $reason = trim((string)$this->request->post('reason', ''));
        $amount = (float)$this->request->post('amount', 0);

        if (!$orderId || !$reason) return json(['code' => 1, 'msg' => '参数不完整', 'data' => new \stdClass()]);

        $exists = Db::name('return_orders')->where('order_id', $orderId)->where('status', 'pending')->find();
        if ($exists) return json(['code' => 1, 'msg' => '该订单已有待处理的退货申请', 'data' => new \stdClass()]);

        Db::name('return_orders')->insert([
            'order_id'    => $orderId,
            'reason'      => $reason,
            'amount'      => $amount,
            'status'      => 'pending',
            'create_time' => time(),
            'update_time' => time(),
        ]);
        return json(['code' => 0, 'msg' => '退货申请已提交，等待管理员审核', 'data' => new \stdClass()]);
    }

    // 消息通知
    public function notices()
    {
        $auth = $this->checkAuth();
        if ($auth) return $auth;
        $list = Db::name('notices')->where('target', 'all')->order('id', 'desc')->select()->toArray();
        foreach ($list as &$n) {
            $n['create_time'] = date('Y-m-d H:i', is_numeric($n['create_time']) ? (int)$n['create_time'] : strtotime($n['create_time']));
        }
        View::assign([
            'list'      => $list,
            'salesName' => Session::get('sales_name') ?: '销售员',
        ]);
        return View::fetch();
    }
}
