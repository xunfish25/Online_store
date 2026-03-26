<?php
include $_SERVER['DOCUMENT_ROOT'] . '/online_store/config/config.php';
$request = str_replace('/online_store', '', $_SERVER['REQUEST_URI']);

switch ($request) {
    case '':
    case '/':
        include $_SERVER['DOCUMENT_ROOT'] . '/online_store/app/controllers/ProductController.php';
        $ctrl = new ProductController($conn);
        $ctrl->index();
        break;
    case '/cart':
        include $_SERVER['DOCUMENT_ROOT'] . '/online_store/app/controllers/CartController.php';
        $ctrl = new CartController($conn);
        $ctrl->view();
        break;    case '/cart/add':
        include $_SERVER['DOCUMENT_ROOT'] . '/online_store/app/controllers/CartController.php';
        $ctrl = new CartController($conn);
        $ctrl->add();
        break;    case '/cart/remove':
        include $_SERVER['DOCUMENT_ROOT'] . '/online_store/app/controllers/CartController.php';
        $ctrl = new CartController($conn);
        $ctrl->remove();
        break;    case '/checkout/process':
        include $_SERVER['DOCUMENT_ROOT'] . '/online_store/app/controllers/CheckoutController.php';
        $ctrl = new CheckoutController($conn);
        $ctrl->process();
        break;    default:
        http_response_code(404);
        echo "Page not found";
        break;
}