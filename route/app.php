<?php
// +----------------------------------------------------------------------
// | 应用路由（销售管理系统完整路由）
// +----------------------------------------------------------------------
use think\facade\Route;

// 登录
Route::get('login',          'Login/index');
Route::post('login/doLogin', 'Login/doLogin');
Route::get('login/logout',   'Login/logout');

// 首页跳转仪表盘
Route::get('/', 'Index/index');

// 仪表盘
Route::get('dashboard', 'Dashboard/index');

// 客户管理
Route::group('customer', function () {
    Route::get('/',              'Customer/index');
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
    Route::get('/add',           'Order/add');
    Route::post('/add',          'Order/add');
    Route::get('/detail/:id',    'Order/detail');
    Route::post('/status/:id',   'Order/updateStatus');
    Route::post('/delete/:id',   'Order/delete');
});

// ===== 销售员端 =====
Route::get('salesLogin',           'SalesLogin/index');
Route::get('salesLogin/index',     'SalesLogin/index');
Route::post('salesLogin/doLogin',  'SalesLogin/doLogin');
Route::get('salesLogin/logout',    'SalesLogin/logout');

Route::get('salesDashboard',                'SalesDashboard/index');
Route::get('salesDashboard/index',          'SalesDashboard/index');
Route::get('salesDashboard/myOrders',       'SalesDashboard/myOrders');
Route::get('salesDashboard/myOrdersJson',   'SalesDashboard/myOrdersJson');
Route::get('salesDashboard/createOrder',    'SalesDashboard/createOrder');
Route::post('salesDashboard/submitOrder',   'SalesDashboard/submitOrder');

// 管理员端：销售员管理
Route::get('salesperson',           'Salesperson/index');
Route::get('salesperson/index',     'Salesperson/index');
Route::get('salesperson/listJson',  'Salesperson/listJson');
Route::post('salesperson/save',     'Salesperson/save');
Route::post('salesperson/delete',   'Salesperson/delete');
Route::get('salesperson/detail',    'Salesperson/detail');
Route::post('salesperson/resetPwd', 'Salesperson/resetPwd');

// 管理员端：审核销售员订单
Route::post('order/review',         'Order/review');
Route::get('order/listJson',        'Order/listJson');
