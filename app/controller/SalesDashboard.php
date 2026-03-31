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

        // 我的订单统计
        $totalOrders = Db::name('orders')->where('salesperson_id', $salesId)->count();
        $pendingOrders = Db::name('orders')->where('salesperson_id', $salesId)->where('review_status', 0)->count();
        $approvedOrders = Db::name('orders')->where('salesperson_id', $salesId)->where('review_status', 1)->count();
        $totalAmount = Db::name('orders')->where('salesperson_id', $salesId)->where('review_status', 1)->sum('total_amount');

        // 最近5条订单
        $recentOrders = Db::name('orders')->alias('o')
            ->leftJoin('customers c', 'o.customer_id = c.id')
            ->where('o.salesperson_id', $salesId)
            ->field('o.*, c.name as customer_name')
            ->order('o.id', 'desc')
            ->limit(5)
            ->select()->toArray();

        View::assign([
            'totalOrders'   => $totalOrders,
            'pendingOrders' => $pendingOrders,
            'approvedOrders'=> $approvedOrders,
            'totalAmount'   => number_format((float)$totalAmount, 2),
            'recentOrders'  => $recentOrders,
        ]);
        return View::fetch();
    }

    // 我的订单列表
    public function myOrders()
    {
        $auth = $this->checkAuth();
        if ($auth) return $auth;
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
        return json(['code' => 0, 'msg' => '', 'count' => $total, 'data' => $list]);
    }

    // 创建新订单
    public function createOrder()
    {
        $auth = $this->checkAuth();
        if ($auth) return $auth;
        $customers = Db::name('customers')->where('status', 1)->field('id,name,company')->select()->toArray();
        $products = Db::name('products')->where('status', 1)->where('stock', '>', 0)->field('id,name,price,stock,unit')->select()->toArray();
        View::assign(['customers' => $customers, 'products' => $products]);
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
                'status'         => 0,
                'review_status'  => 0,
                'remark'         => $remark,
                'created_by'     => $salesId,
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
}
