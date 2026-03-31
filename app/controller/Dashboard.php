<?php
declare(strict_types=1);
namespace app\controller;

use app\BaseController;
use app\model\Customer;
use app\model\Order;
use app\model\Product;

class Dashboard extends BaseController
{
    public function index()
    {
        $orderStats   = Order::getStats();
        $customerStats = Customer::getStats();
        $trend        = Order::getMonthlyTrend();
        $productCount = (int)Product::count();
        $lowStock     = (int)Product::where('stock', '<', 10)->where('status', 1)->count();

        // 近期订单（最新8条）
        $recentOrders = Order::with('customer')
            ->order('create_time', 'desc')
            ->limit(8)
            ->select();

        // 产品销量 Top5
        $topProducts = \think\facade\Db::name('order_items')
            ->field('product_name, SUM(qty) as total_qty, SUM(subtotal) as total_amount')
            ->group('product_name')
            ->order('total_qty', 'desc')
            ->limit(5)
            ->select()
            ->toArray();

        return view('dashboard/index', [
            'orderStats'    => $orderStats,
            'customerStats' => $customerStats,
            'productCount'  => $productCount,
            'lowStock'      => $lowStock,
            'trend'         => json_encode($trend, JSON_UNESCAPED_UNICODE),
            'topProducts'   => json_encode($topProducts, JSON_UNESCAPED_UNICODE),
            'recentOrders'  => $recentOrders,
            'adminName'     => \think\facade\Session::get('admin_name', '管理员'),
        ]);
    }
}
