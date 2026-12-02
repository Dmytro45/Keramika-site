<?php

if (!defined('ABSPATH')) {
    exit;
}

add_action('woocommerce_product_options_inventory_product_data', 'keramika_add_supplier_fields');
function keramika_add_supplier_fields() {
    echo '<div class="options_group">';

    woocommerce_wp_text_input([
        'id'          => '_supplier_code',
        'label'       => 'Код постачальника',
        'placeholder' => 'Наприклад: supplier_1',
        'desc_tip'    => true,
        'description' => 'Ідентифікатор постачальника для майбутнього XML/API оновлення цін та залишків.',
    ]);

    woocommerce_wp_text_input([
        'id'                => '_supplier_last_sync',
        'label'             => 'Останнє оновлення з прайсу',
        'placeholder'       => 'Ще не синхронізовано',
        'custom_attributes' => ['readonly' => 'readonly'],
        'desc_tip'          => true,
        'description'       => 'Заповнюється автоматично при імпорті або синхронізації.',
    ]);

    echo '</div>';
}

add_action('woocommerce_process_product_meta', 'keramika_save_supplier_fields');
function keramika_save_supplier_fields($post_id) {
    if (isset($_POST['_supplier_code'])) {
        update_post_meta($post_id, '_supplier_code', sanitize_text_field($_POST['_supplier_code']));
    }
}

function keramika_update_product_from_feed($sku, $new_price, $stock_qty, $supplier_code = '') {
    $product_id = wc_get_product_id_by_sku($sku);

    if (!$product_id) {
        return false;
    }

    $product = wc_get_product($product_id);
    if (!$product) {
        return false;
    }

    if ($new_price !== null && $new_price !== '') {
        $product->set_regular_price((string) floatval($new_price));
    }

    if ($stock_qty !== null && $stock_qty !== '') {
        $qty = intval($stock_qty);
        $product->set_manage_stock(true);
        $product->set_stock_quantity($qty);
        $product->set_stock_status($qty > 0 ? 'instock' : 'outofstock');
    }

    $product->save();

    if ($supplier_code !== '') {
        update_post_meta($product_id, '_supplier_code', sanitize_text_field($supplier_code));
    }
    update_post_meta($product_id, '_supplier_last_sync', current_time('Y-m-d H:i:s'));

    return true;
}