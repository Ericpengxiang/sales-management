<?php
// +----------------------------------------------------------------------
// | 应用路由（销售管理系统完整路由）
// +----------------------------------------------------------------------
use think\facade\Route;

// 登录
Route::get('login',          'Login/index');
Route::get('login/index',    'Login/index');
Route::post('login/doLogin', 'Login/doLogin');
Route::get('login/logout',   'Login/logout');

// 首页跳转仪表盘
Route::get('/', 'Index/index');

// 仪表盘
Route::get('dashboard',       'Dashboard/index');
Route::get('dashboard/index', 'Dashboard/index');

// 客户管理
Route::group('customer', function () {
    Route::get('/',              'Customer/index');
    Route::get('/index',         'Customer/index');
    Route::get('/add',           'Customer/add');
    Route::post('/add',          'Customer/add');
    Route::get('/edit/:id',      'Customer/edit');
    Route::post('/edit/:id',     'Customer/edit');
    Route::post('/delete/:id',   'Customer/delete');
    Route::get('/stats',         'Customer/getStats');
});

// 产品管理
Route::group('product', function () {
    Route::get('/',              'Product/index');
    Route::get('/index',         'Product/index');
    Route::get('/add',           'Product/add');
    Route::post('/add',          'Product/add');
    Route::get('/edit/:id',      'Product/edit');
    Route::post('/edit/:id',     'Product/edit');
    Route::post('/delete/:id',   'Product/delete');
    Route::post('/toggle/:id',   'Product/toggleStatus');
    Route::get('/list',          'Product/getList');
});

// 订单管理
Route::group('order', function () {
    Route::get('/',              'Order/index');
    Route::get('/index',         'Order/index');
    Route::get('/add',           'Order/add');
    Route::post('/add',          'Order/add');
    Route::get('/detail/:id',    'Order/detail');
    Route::post('/status/:id',   'Order/updateStatus');
    Route::post('/delete/:id',   'Order/delete');
    Route::post('/review',       'Order/review');
    Route::get('/listJson',      'Order/listJson');
});

// 供应商管理
Route::group('supplier', function () {
    Route::get('/',              'Supplier/index');
    Route::get('/index',         'Supplier/index');
    Route::get('/listJson',      'Supplier/listJson');
    Route::post('/save',         'Supplier/save');
    Route::post('/delete',       'Supplier/delete');
});

// 库存入库管理
Route::group('stockIn', function () {
    Route::get('/',              'StockIn/index');
    Route::get('/index',         'StockIn/index');
    Route::get('/add',           'StockIn/add');
    Route::post('/add',          'StockIn/add');
    Route::get('/listJson',      'StockIn/listJson');
});

// 退货管理
Route::group('returnOrder', function () {
    Route::get('/',              'ReturnOrder/index');
    Route::get('/index',         'ReturnOrder/index');
    Route::get('/listJson',      'ReturnOrder/listJson');
    Route::post('/review',       'ReturnOrder/review');
});

// 销售报表
Route::get('report',       'Report/index');
Route::get('report/index', 'Report/index');

// 消息通知（管理员端）
Route::get('notice',        'Notice/index');
Route::get('notice/index',  'Notice/index');
Route::post('notice/add',   'Notice/add');
Route::post('notice/delete','Notice/delete');

// ===== 销售员端 =====
Route::get('salesLogin',           'SalesLogin/index');
Route::get('salesLogin/index',     'SalesLogin/index');
Route::post('salesLogin/doLogin',  'SalesLogin/doLogin');
Route::get('salesLogin/logout',    'SalesLogin/logout');

Route::get('salesDashboard',                    'SalesDashboard/index');
Route::get('salesDashboard/index',              'SalesDashboard/index');
Route::get('salesDashboard/myOrders',           'SalesDashboard/myOrders');
Route::get('salesDashboard/myOrdersJson',       'SalesDashboard/myOrdersJson');
Route::get('salesDashboard/createOrder',        'SalesDashboard/createOrder');
Route::post('salesDashboard/submitOrder',       'SalesDashboard/submitOrder');
Route::get('salesDashboard/myReturns',          'SalesDashboard/myReturns');
Route::get('salesDashboard/myReturnsJson',      'SalesDashboard/myReturnsJson');
Route::post('salesDashboard/submitReturn',      'SalesDashboard/submitReturn');
Route::get('salesDashboard/notices',            'SalesDashboard/notices');

// 管理员端：销售员管理
Route::get('salesperson',           'Salesperson/index');
Route::get('salesperson/index',     'Salesperson/index');
Route::get('salesperson/listJson',  'Salesperson/listJson');
Route::post('salesperson/save',     'Salesperson/save');
Route::post('salesperson/delete',   'Salesperson/delete');
Route::get('salesperson/detail',    'Salesperson/detail');
Route::post('salesperson/resetPwd', 'Salesperson/resetPwd');
