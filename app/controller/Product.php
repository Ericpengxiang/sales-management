<?php
declare(strict_types=1);
namespace app\controller;

use app\BaseController;
use app\model\Product as ProductModel;
use app\model\Category;
use think\facade\Session;

class Product extends BaseController
{
    public function index()
    {
        $keyword    = $this->request->get('keyword', '');
        $categoryId = $this->request->get('category_id', '');
        $status     = $this->request->get('status', '');

        $query = ProductModel::withSearch(['keyword', 'category_id', 'status'], [
            'keyword'     => $keyword,
            'category_id' => $categoryId,
            'status'      => $status,
        ])->order('id', 'desc');

        $list       = $query->paginate(12);
        $categories = Category::order('sort')->select();

        return view('product/index', [
            'list'       => $list,
            'listTotal'  => $list->total(),
            'page'       => $list->render(),
            'pageStart'  => ($list->currentPage() - 1) * $list->listRows(),
            'categories' => $categories,
            'keyword'    => $keyword,
            'categoryId' => $categoryId,
            'status'     => $status,
            'adminName'  => Session::get('admin_name', '管理员'),
        ]);
    }

    public function add()
    {
        $categories = Category::order('sort')->select();
        if ($this->request->isPost()) {
            $data = $this->request->post();
            $data['code'] = $data['code'] ?: 'P' . date('YmdHis');
            ProductModel::create($data);
            return redirect('/product?success=1');
        }
        return view('product/add', [
            'categories' => $categories,
            'adminName'  => Session::get('admin_name', '管理员'),
        ]);
    }

    public function edit($id)
    {
        $product    = ProductModel::findOrFail((int)$id);
        $categories = Category::order('sort')->select();
        if ($this->request->isPost()) {
            $data = $this->request->post();
            $product->save($data);
            return redirect('/product?success=1');
        }
        return view('product/edit', [
            'product'    => $product,
            'categories' => $categories,
            'adminName'  => Session::get('admin_name', '管理员'),
        ]);
    }

    public function delete($id)
    {
        if (!$this->request->isPost()) {
            return json(['code' => 1, 'msg' => '请求方式错误']);
        }
        $product = ProductModel::find((int)$id);
        if (!$product) {
            return json(['code' => 1, 'msg' => '产品不存在']);
        }
        $product->delete();
        return json(['code' => 0, 'msg' => '删除成功']);
    }

    public function toggleStatus($id)
    {
        if (!$this->request->isPost()) {
            return json(['code' => 1, 'msg' => '请求方式错误']);
        }
        $product = ProductModel::find((int)$id);
        if (!$product) {
            return json(['code' => 1, 'msg' => '产品不存在']);
        }
        $product->status = $product->status == 1 ? 0 : 1;
        $product->save();
        return json(['code' => 0, 'msg' => '操作成功', 'data' => ['status' => $product->status]]);
    }

    public function getList()
    {
        $list = ProductModel::where('status', 1)->field('id,name,price,stock,unit')->order('name')->select();
        return json(['code' => 0, 'data' => $list]);
    }
}
