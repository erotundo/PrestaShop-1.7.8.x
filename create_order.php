<?php

require(dirname(__FILE__).'/config/config.inc.php');
require(dirname(__FILE__).'/init.php');

$context = Context::getContext();

// Create a new customer
$customer = new Customer();
$customer->firstname = 'John';
$customer->lastname = 'Doe';
$customer->email = 'john.doe@example.com';
$customer->passwd = Tools::hash('password');
$customer->save();

// Create a new address
$address = new Address();
$address->id_customer = $customer->id;
$address->alias = 'My Address';
$address->lastname = 'Doe';
$address->firstname = 'John';
$address->address1 = '123 Main Street';
$address->city = 'Anytown';
$address->id_country = Country::getByIso('US');
$address->postcode = '12345';
$address->phone = '1234567890';
$address->save();

// Create a new cart
$cart = new Cart();
$cart->id_customer = $customer->id;
$cart->id_address_delivery = $address->id;
$cart->id_address_invoice = $address->id;
$cart->id_lang = (int)Configuration::get('PS_LANG_DEFAULT');
$cart->id_currency = (int)Configuration::get('PS_CURRENCY_DEFAULT');
$cart->secure_key = $customer->secure_key;
$cart->add();

// Add a product to the cart (replace 1 with a valid product ID)
$product_id = 1;
$cart->updateQty(1, $product_id);
$context->cart = $cart;

// Create an order
$order = new Order();
$order->id_customer = $customer->id;
$order->id_address_delivery = $address->id;
$order->id_address_invoice = $address->id;
$order->id_cart = $cart->id;
$order->id_currency = $cart->id_currency;
$order->id_lang = $cart->id_lang;
$order->id_carrier = 1; // Replace with a valid carrier ID
$order->payment = 'Custom Payment';
$order->module = 'ps_checkpayment';
$order->total_paid = $cart->getOrderTotal(true, Cart::BOTH);
$order->total_paid_tax_incl = $cart->getOrderTotal(true, Cart::BOTH);
$order->total_paid_tax_excl = $cart->getOrderTotal(false, Cart::BOTH);
$order->total_products = $cart->getOrderTotal(true, Cart::ONLY_PRODUCTS);
$order->total_products_wt = $cart->getOrderTotal(true, Cart::ONLY_PRODUCTS);
$order->conversion_rate = 1;
$order->secure_key = $customer->secure_key;
$order->current_state = (int)Configuration::get('PS_OS_PAYMENT');
$order->invoice_date = '0000-00-00 00:00:00';
$order->delivery_date = '0000-00-00 00:00:00';

// Save the order
$order->add();

// Create order details
$products = $cart->getProducts();
foreach ($products as $product) {
    $order_detail = new OrderDetail();
    $order_detail->id_order = $order->id;
    $order_detail->product_id = $product['id_product'];
    $order_detail->product_attribute_id = $product['id_product_attribute'];
    $order_detail->product_name = $product['name'];
    $order_detail->product_quantity = $product['quantity'];
    $order_detail->product_price = $product['price'];
    $order_detail->unit_price_tax_incl = $product['price_wt'];
    $order_detail->unit_price_tax_excl = $product['price'];
    $order_detail->total_price_tax_incl = $product['total_wt'];
    $order_detail->total_price_tax_excl = $product['total'];
    $order_detail->product_reference = $product['reference'];
    $order_detail->id_shop = (int)$context->shop->id;
    $order_detail->add();
}

echo "Order created successfully with ID: " . $order->id;
