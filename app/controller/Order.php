<?php
declare(strict_types=1);
namespace app\controller;

use app\BaseController;
use app\model\Order as OrderModel;
use app\model\OrderItem;
use app\model\Customer;
use app\model\Product;
use think\facade\Session;
use think\facade\Db;

class Order extends BaseController
{
    public function index()
    {
        $keyword  = $this->request->get('keyword', '');
        $status   = $this->request->get('status', '');

        $query = OrderModel::with('customer')->order('create_time', 'desc');
        if ($keyword !== '') {
            $kw = '%' . addcslashes($keyword, '%_\\') . '%';
            $query->where(function ($q) use ($kw) {
                $q->where('order_no', 'like', $kw);
            });
        }
        if ($status !== '') {
            $query->where('status', (int)$status);
        }

        $list = $query->paginate(10);

        return view('order/index', [
            'list'      => $list,
            'listTotal' => $list->total(),
            'page'      => $list->render(),
            'pageStart' => ($list->currentPage() - 1) * $list->listRows(),
            'keyword'   => $keyword,
            'status'    => $status,
            'statusMap' => OrderModel::$statusMap,
            'statusClass' => OrderModel::$statusClass,
            'adminName' => Session::get('admin_name', '管理员'),
        ]);
    }

    public function add()
    {
        $customers = Customer::where('status', 1)->field('id,name,company')->order('name')->select();
        $products  = Product::where('status', 1)->field('id,name,price,stock,unit')->order('name')->select();

        if ($this->request->isPost()) {
            $customerId = (int)$this->request->post('customer_id');
            $remark     = $this->request->post('remark', '');
            $items      = $this->request->post('items', []);

            if (empty($items)) {
                return json(['code' => 1, 'msg' => '请至少添加一个产品']);
            }

            Db::startTrans();
            try {
                $totalAmount = 0;
                $orderNo = OrderModel::generateOrderNo();
                $order = OrderModel::create([
                    'order_no'     => $orderNo,
                    'customer_id'  => $customerId,
                    'total_amount' => 0,
                    'status'       => 0,
                    'remark'       => $remark,
                    'created_by'   => Session::get('admin_id', 1),
                ]);

                foreach ($items as $item) {
                    $product = Product::find((int)$item['product_id']);
                    if (!$product) continue;
                    $qty      = max(1, (int)$item['qty']);
                    $price    = (float)$product->price;
                    $subtotal = round($price * $qty, 2);
                    $totalAmount += $subtotal;
                    OrderItem::create([
                        'order_id'     => $order->id,
                        'product_id'   => $product->id,
                        'product_name' => $product->name,
                        'price'        => $price,
                        'qty'          => $qty,
                        'subtotal'     => $subtotal,
                    ]);
                }
                $order->total_amount = $totalAmount;
                $order->save();
                Db::commit();
                return json(['code' => 0, 'msg' => '创建成功', 'data' => ['url' => '/order']]);
            } catch (\Exception $e) {
                Db::rollback();
                return json(['code' => 1, 'msg' => '创建失败：' . $e->getMessage()]);
            }
        }

        return view('order/add', [
            'customers' => $customers,
            'products'  => $products,
            'adminName' => Session::get('admin_name', '管理员'),
        ]);
    }

    public function detail($id)
    {
        $order = OrderModel::with(['customer', 'items'])->findOrFail((int)$id);
        return view('order/detail', [
            'order'      => $order,
            'statusMap'  => OrderModel::$statusMap,
            'statusClass' => OrderModel::$statusClass,
            'adminName'  => Session::get('admin_name', '管理员'),
        ]);
    }

    public function updateStatus($id)
    {
        if (!$this->request->isPost()) {
            return json(['code' => 1, 'msg' => '请求方式错误']);
        }
        $order  = OrderModel::find((int)$id);
        if (!$order) return json(['code' => 1, 'msg' => '订单不存在']);
        $status = (int)$this->request->post('status');
        if (!array_key_exists($status, OrderModel::$statusMap)) {
            return json(['code' => 1, 'msg' => '无效状态']);
        }
        $order->status = $status;
        $order->save();
        return json(['code' => 0, 'msg' => '状态更新成功']);
    }

    public function delete($id)
    {
        if (!$this->request->isPost()) {
            return json(['code' => 1, 'msg' => '请求方式错误']);
        }
        $order = OrderModel::find((int)$id);
        if (!$order) return json(['code' => 1, 'msg' => '订单不存在']);
        OrderItem::where('order_id', $order->id)->delete();
        $order->delete();
        return json(['code' => 0, 'msg' => '删除成功']);
    }

    // 管理员审核销售员提交的订单
    public function review()
    {
        $id = (int)$this->request->post('id', 0);
        $action = (int)$this->request->post('action', 1); // 1批准 2驳回
        $remark = trim((string)$this->request->post('remark', ''));
        $adminId = Session::get('admin_id', 1);

        $order = Db::name('orders')->find($id);
        if (!$order) return json(['code' => 1, 'msg' => '订单不存在']);

        Db::name('orders')->where('id', $id)->update([
            'review_status' => $action,
            'review_remark' => $remark,
            'reviewed_at'   => date('Y-m-d H:i:s'),
            'update_time'   => time(),
        ]);
        $msg = $action === 1 ? '订单已批准' : '订单已驳回';
        return json(['code' => 0, 'msg' => $msg, 'data' => new \stdClass()]);
    }

    // 订单列表JSON（支持按销售员筛选）
    public function listJson()
    {
        $page = max(1, (int)$this->request->param('page', 1));
        $limit = 15;
        $reviewStatus = $this->request->param('review_status', '');
        $salesId = $this->request->param('salesperson_id', '');

        $query = Db::name('orders')->alias('o')
            ->leftJoin('customers c', 'o.customer_id = c.id')
            ->leftJoin('salespersons s', 'o.salesperson_id = s.id')
            ->field('o.*, c.name as customer_name, s.name as salesperson_name');

        if ($reviewStatus !== '') $query->where('o.review_status', (int)$reviewStatus);
        if ($salesId !== '') $query->where('o.salesperson_id', (int)$salesId);

        $total = (clone $query)->count();
        $list = $query->order('o.id', 'desc')->page($page, $limit)->select()->toArray();
        return json(['code' => 0, 'msg' => '', 'count' => $total, 'data' => $list]);
    }
}
