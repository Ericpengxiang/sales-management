<?php
declare(strict_types=1);
namespace app\controller;

use think\facade\Db;
use think\facade\Session;

class StockIn extends \app\BaseController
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
        $keyword   = $this->request->get('keyword', '');
        $startDate = $this->request->get('start_date', '');
        $endDate   = $this->request->get('end_date', '');
        $query = Db::name('stock_in');
        if ($keyword) $query = $query->whereLike('product_name|supplier_name|batch_no', "%{$keyword}%");
        if ($startDate) $query = $query->whereTime('create_time', '>=', $startDate);
        if ($endDate)   $query = $query->whereTime('create_time', '<=', $endDate . ' 23:59:59');
        $list = $query->order('id', 'desc')->paginate(15);

        // 当前库存概览
        $products = Db::name('products')->where('status', 1)->field('id,name,stock,unit')->order('stock', 'asc')->select();

        return view('stock_in/index', [
            'list'       => $list,
            'products'   => $products,
            'keyword'    => $keyword,
            'start_date' => $startDate,
            'end_date'   => $endDate,
            'adminName'  => Session::get('admin_name', '管理员'),
        ]);
    }

    public function add()
    {
        $auth = $this->checkAuth(); if ($auth) return $auth;
        if ($this->request->isPost()) {
            $productId = (int)$this->request->post('product_id', 0);
            $qty       = (int)$this->request->post('qty', 0);
            $unitPrice = (float)$this->request->post('unit_price', 0);
            $supplierId = (int)$this->request->post('supplier_id', 0);
            $batchNo   = trim($this->request->post('batch_no', ''));
            $remark    = trim($this->request->post('remark', ''));

            if (!$productId || $qty <= 0) {
                return json(['code' => 1, 'msg' => '请选择产品并填写有效数量', 'data' => new \stdClass()]);
            }
            $product = Db::name('products')->find($productId);
            if (!$product) return json(['code' => 1, 'msg' => '产品不存在', 'data' => new \stdClass()]);

            $supplierName = '';
            if ($supplierId) {
                $supplierName = Db::name('suppliers')->where('id', $supplierId)->value('name') ?? '';
            }

            Db::startTrans();
            try {
                Db::name('stock_in')->insert([
                    'product_id'    => $productId,
                    'product_name'  => $product['name'],
                    'supplier_id'   => $supplierId,
                    'supplier_name' => $supplierName,
                    'qty'           => $qty,
                    'unit_price'    => $unitPrice,
                    'total_price'   => $qty * $unitPrice,
                    'batch_no'      => $batchNo ?: 'BN' . date('YmdHis'),
                    'remark'        => $remark,
                    'operator'      => Session::get('admin_name', '管理员'),
                ]);
                Db::name('products')->where('id', $productId)->inc('stock', $qty)->update();
                Db::commit();
                return json(['code' => 0, 'msg' => '入库成功，库存已更新', 'data' => new \stdClass()]);
            } catch (\Exception $e) {
                Db::rollback();
                return json(['code' => 1, 'msg' => '入库失败：' . $e->getMessage(), 'data' => new \stdClass()]);
            }
        }
        $products  = Db::name('products')->where('status', 1)->field('id,name,stock,unit')->select();
        $suppliers = Db::name('suppliers')->where('status', 1)->field('id,name')->select();
        return view('stock_in/add', [
            'products'  => $products,
            'suppliers' => $suppliers,
            'adminName' => Session::get('admin_name', '管理员'),
        ]);
    }
}
