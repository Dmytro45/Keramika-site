<?php

if (!defined('ABSPATH')) {
    exit;
}

add_action('admin_menu', 'keramika_register_catalog_importer_page');
function keramika_register_catalog_importer_page() {
    add_submenu_page(
        'edit.php?post_type=product',
        'Імпорт каталогу',
        'Імпорт каталогу',
        'manage_woocommerce',
        'keramika-catalog-importer',
        'keramika_render_catalog_importer_page'
    );
}

function keramika_get_import_dir() {
    $upload = wp_upload_dir();
    $dir    = trailingslashit($upload['basedir']) . 'catalog-import/';
    if (!file_exists($dir)) {
        wp_mkdir_p($dir);
    }
    return $dir;
}

function keramika_load_rrc_overrides($dir) {
    $rrc_map = [];

    $xml_files = glob($dir . '*RRPrice*.xml');
    if (!$xml_files) {
        $xml_files = [];
    }
    $lower_xml = glob($dir . '*rrprice*.xml');
    if ($lower_xml) {
        $xml_files = array_unique(array_merge($xml_files, $lower_xml));
    }

    foreach ($xml_files as $xml_file) {
        $xml = @simplexml_load_file($xml_file);
        if (!$xml || !isset($xml->product)) {
            continue;
        }
        foreach ($xml->product as $item) {
            $code  = trim((string) $item->Code);
            $price = trim((string) $item->RrcPrice);
            if ($code !== '' && $price !== '') {
                $rrc_map[$code] = $price;
            }
        }
    }

    $csv_files = glob($dir . '*RRPrice*.csv');
    if (!$csv_files) {
        $csv_files = [];
    }
    $lower_csv = glob($dir . '*rrprice*.csv');
    if ($lower_csv) {
        $csv_files = array_unique(array_merge($csv_files, $lower_csv));
    }

    foreach ($csv_files as $csv_file) {
        if (($handle = fopen($csv_file, 'r')) !== false) {
            while (($row = fgetcsv($handle, 0, ';')) !== false) {
                if (count($row) < 2) {
                    continue;
                }
                $code  = trim((string) $row[0]);
                $price = trim((string) $row[1]);
                if ($code === '' || strtolower($code) === 'code') {
                    continue;
                }
                if ($price !== '') {
                    $rrc_map[$code] = $price;
                }
            }
            fclose($handle);
        }
    }

    return $rrc_map;
}

function keramika_load_extra_xml_meta($dir) {
    $extra = [];
    $path  = $dir . 'catalog_default_r2_gall.xml';
    if (!file_exists($path)) {
        return $extra;
    }

    $xml = @simplexml_load_file($path);
    if (!$xml || !isset($xml->product)) {
        return $extra;
    }

    foreach ($xml->product as $item) {
        $code = trim((string) $item->Code);
        if ($code === '') {
            continue;
        }
        $extra[$code] = [
            'Group'    => trim((string) $item->Group),
            'Category' => trim((string) $item->Category),
            'Action'   => trim((string) $item->Action),
            'Sale'     => trim((string) $item->Sale),
        ];
    }

    return $extra;
}

function keramika_ensure_categories_from_r2_gall($dir) {
    $path = $dir . 'catalog_default_r2_gall.xml';
    if (!file_exists($path)) {
        return;
    }

    $xml = @simplexml_load_file($path);
    if (!$xml || !isset($xml->product)) {
        return;
    }

    $seen_pairs = [];
    foreach ($xml->product as $item) {
        $group_raw = trim((string) $item->Group);
        $cat_raw   = trim((string) $item->Category);
        if ($group_raw === '' && $cat_raw === '') {
            continue;
        }

        $key = mb_strtolower($group_raw . '||' . $cat_raw, 'UTF-8');
        if (isset($seen_pairs[$key])) {
            continue;
        }
        $seen_pairs[$key] = true;

        keramika_resolve_product_categories([
            'Group'    => $group_raw,
            'Category' => $cat_raw,
            'Name'     => trim((string) $item->Name),
            'Material' => trim((string) $item->Material),
        ]);
    }
}

function keramika_load_base_products($dir) {
    $base_path  = $dir . 'products (1).xml';
    $extra_path = $dir . 'catalog_default_r2_gall.xml';

    $has_base  = file_exists($base_path);
    $has_extra = file_exists($extra_path);

    if (!$has_base && !$has_extra) {
        return new WP_Error('missing_xml', 'Не знайдено жодного XML-файлу (products (1).xml або catalog_default_r2_gall.xml) у папці catalog-import.');
    }

    $rrc_overrides = keramika_load_rrc_overrides($dir);
    $extra_meta    = keramika_load_extra_xml_meta($dir);

    $map_xml_item = function ($item) use ($rrc_overrides, $extra_meta) {
        $code = trim((string) $item->Code);
        if ($code === '') {
            return null;
        }

        $rrc_price = trim((string) $item->RrcPrice);
        if (isset($rrc_overrides[$code])) {
            $rrc_price = $rrc_overrides[$code];
        }

        $action = trim((string) $item->Action);
        if ($action === '' && isset($extra_meta[$code]['Action'])) {
            $action = $extra_meta[$code]['Action'];
        }

        $sale = trim((string) $item->Sale);
        if ($sale === '' && isset($extra_meta[$code]['Sale'])) {
            $sale = $extra_meta[$code]['Sale'];
        }

        return [
            'Code'              => $code,
            'Name'              => trim((string) $item->Name),
            'Articul'           => trim((string) $item->Articul),
            'Brand'             => trim((string) $item->Brand),
            'Collections'       => trim((string) $item->Collections),
            'Width'             => trim((string) $item->Width),
            'Length'            => trim((string) $item->Length),
            'Height'            => trim((string) $item->Height),
            'Measure'           => trim((string) $item->Measure),
            'Status'            => trim((string) $item->Status),
            'Images'            => trim((string) $item->Images),
            'Category'          => trim((string) $item->Category),
            'Group'             => trim((string) $item->Group),
            'MetersInPackage'   => trim((string) $item->MetersInPackage),
            'KgInPackage'       => trim((string) $item->KgInPackage),
            'PiecesInPackage'   => trim((string) $item->PiecesInPackage),
            'PackagesInPallets' => trim((string) $item->PackagesInPallets),
            'Country'           => trim((string) $item->Country),
            'Available'         => trim((string) $item->Available),
            'Material'          => trim((string) $item->Material),
            'Colors'            => trim((string) $item->Colors),
            'Surfaces'          => trim((string) $item->Surfaces),
            'Warranty'          => trim((string) $item->Warranty),
            'Installations'     => trim((string) $item->Installations),
            'Complectations'    => trim((string) $item->Complectations),
            'Variability'       => trim((string) $item->Variability),
            'Price'             => trim((string) $item->Price),
            'RrcPrice'          => $rrc_price,
            'RetailPromoPrice'  => trim((string) $item->RetailPromoPrice),
            'WhosalePromoPrice' => trim((string) $item->WhosalePromoPrice),
            'Action'            => $action,
            'Sale'              => $sale,
        ];
    };

    $products_by_code = [];

    // 1. Спочатку завантажуємо товари з products (1).xml (якщо є)
    if ($has_base) {
        $xml = @simplexml_load_file($base_path);
        if (!$xml || !isset($xml->product)) {
            return new WP_Error('invalid_base_xml', 'Помилка читання products (1).xml.');
        }
        foreach ($xml->product as $item) {
            $row = $map_xml_item($item);
            if ($row) {
                $products_by_code[$row['Code']] = $row;
            }
        }
    }

    // 2. Додаємо товари з catalog_default_r2_gall.xml або доповнюємо існуючі
    if ($has_extra) {
        $extra_xml = @simplexml_load_file($extra_path);
        if ($extra_xml && isset($extra_xml->product)) {
            foreach ($extra_xml->product as $item) {
                $row = $map_xml_item($item);
                if (!$row) {
                    continue;
                }
                $code = $row['Code'];
                if (!isset($products_by_code[$code])) { 
                    $products_by_code[$code] = $row;
                } else {
                    foreach ($row as $key => $val) {
                        if ($val !== '' && (!isset($products_by_code[$code][$key]) || $products_by_code[$code][$key] === '')) {
                            $products_by_code[$code][$key] = $val;
                        }
                    }
                    // Основа категорій — catalog_default_r2_gall.xml
                    if ($row['Group'] !== '') {
                        $products_by_code[$code]['Group'] = $row['Group'];
                    }
                    if ($row['Category'] !== '') {
                        $products_by_code[$code]['Category'] = $row['Category'];
                    }
                }
            }
        }
    }

    return array_values($products_by_code);
}

function keramika_resolve_product_categories(array $row) {
    $cat_ids       = [];
    $parent_cat_id = 0;

    $group_raw = trim((string) ($row['Group'] ?? ''));
    $cat_raw   = trim((string) ($row['Category'] ?? ''));

    $name_low = mb_strtolower(trim((string) ($row['Name'] ?? '')), 'UTF-8');
    $mat_low  = mb_strtolower(trim((string) ($row['Material'] ?? '')), 'UTF-8');

    // Якщо і Group, і Category порожні — визначаємо за назвою/матеріалом
    if ($group_raw === '' && $cat_raw === '') {
        if (
            mb_strpos($name_low, 'тумб') !== false ||
            mb_strpos($name_low, 'ящик') !== false ||
            mb_strpos($name_low, 'шаф') !== false ||
            mb_strpos($name_low, 'дзеркал') !== false ||
            mb_strpos($mat_low, 'мдф') !== false ||
            mb_strpos($mat_low, 'дсп') !== false
        ) {
            $group_raw = 'Меблі та світло';
            $cat_raw   = 'Меблі для ванної';
        } elseif (
            mb_strpos($name_low, 'змішувач') !== false ||
            mb_strpos($name_low, 'сифон') !== false ||
            mb_strpos($name_low, 'клапан') !== false ||
            mb_strpos($name_low, 'душ') !== false ||
            mb_strpos($name_low, 'раковин') !== false ||
            mb_strpos($name_low, 'унітаз') !== false
        ) {
            $group_raw = 'Сантехніка';
        } elseif (
            mb_strpos($name_low, 'плитк') !== false ||
            mb_strpos($name_low, 'керамограніт') !== false ||
            mb_strpos($mat_low, 'керамограніт') !== false
        ) {
            $group_raw = 'Плитка';
        }
    }

    if ($group_raw !== '') {
        $g_term = get_term_by('name', $group_raw, 'product_cat');
        if (!$g_term || is_wp_error($g_term)) {
            $created_g = wp_insert_term($group_raw, 'product_cat');
            if (!is_wp_error($created_g) && isset($created_g['term_id'])) {
                $parent_cat_id = (int) $created_g['term_id'];
            }
        } else {
            $parent_cat_id = (int) $g_term->term_id;
        }

        if ($parent_cat_id > 0) {
            $cat_ids[] = $parent_cat_id;
        }
    }

    if ($cat_raw !== '') {
        $terms_by_name = get_terms([
            'taxonomy'   => 'product_cat',
            'name'       => $cat_raw,
            'hide_empty' => false,
        ]);

        $matched_cat_id = 0;
        if (!is_wp_error($terms_by_name) && !empty($terms_by_name)) {
            foreach ($terms_by_name as $t) {
                if ((int) $t->parent === $parent_cat_id) {
                    $matched_cat_id = (int) $t->term_id;
                    break;
                }
            }
            if ($matched_cat_id === 0) {
                $matched_cat_id = (int) $terms_by_name[0]->term_id;
            }
        }

        if ($matched_cat_id === 0) {
            $created_c = wp_insert_term($cat_raw, 'product_cat', ['parent' => $parent_cat_id]);
            if (!is_wp_error($created_c) && isset($created_c['term_id'])) {
                $matched_cat_id = (int) $created_c['term_id'];
            }
        }

        if ($matched_cat_id > 0) {
            $cat_ids[] = $matched_cat_id;
        }
    }

    return array_values(array_unique(array_filter(array_map('intval', $cat_ids))));
}

function keramika_set_product_attribute_term($product_id, $taxonomy, $label, $value_string) {
    if ($value_string === '') {
        return;
    }

    if (!taxonomy_exists($taxonomy)) {
        $slug_base = str_replace('pa_', '', $taxonomy);
        if (function_exists('wc_create_attribute')) {
            wc_create_attribute([
                'name'         => $label,
                'slug'         => $slug_base,
                'type'         => 'select',
                'order_by'     => 'menu_order',
                'has_archives' => true,
            ]);
            register_taxonomy($taxonomy, ['product'], ['hierarchical' => false, 'label' => $label]);
        }
    }

    if (!taxonomy_exists($taxonomy)) {
        return;
    }

    $parts = array_filter(array_map('trim', explode(',', $value_string)));
    $term_ids = [];

    foreach ($parts as $part) {
        $term = term_exists($part, $taxonomy);
        if (!$term) {
            $term = wp_insert_term($part, $taxonomy);
        }
        if (!is_wp_error($term) && isset($term['term_id'])) {
            $term_ids[] = (int) $term['term_id'];
        }
    }

    if (!empty($term_ids)) {
        wp_set_object_terms($product_id, $term_ids, $taxonomy, false);

        $attributes = get_post_meta($product_id, '_product_attributes', true);
        if (!is_array($attributes)) {
            $attributes = [];
        }

        $attributes[$taxonomy] = [
            'name'         => $taxonomy,
            'value'        => '',
            'position'     => count($attributes),
            'is_visible'   => 1,
            'is_variation' => 0,
            'is_taxonomy'  => 1,
        ];

        update_post_meta($product_id, '_product_attributes', $attributes);
    }
}

function keramika_extract_product_subject($raw_name, $brand = '', $collection = '') {
    $text = trim((string) $raw_name);
    if ($text === '') {
        return '';
    }

    // 1. Прибираємо всі початкові дужки з кодами/артикулами: "(8563)", "(125617+126222)", "(аліканте)"
    while (preg_match('/^\s*\([^)]*\)\s*/u', $text)) {
        $text = preg_replace('/^\s*\([^)]*\)\s*/u', '', $text);
    }

    // 2. Прибираємо початкові тире/дефіси
    $text = preg_replace('/^[\s\-–—•·]+/u', '', $text);

    // 3. Прибираємо кодові/артикулярні префікси на початку (напр. "10426N1-00 ", "154.452.00.1 ", "90 02 ", "0005213 ")
    // але НЕ чіпаємо звичайні слова та назви моделей/лінійок на кшталт "Profi E-110" або "Harrow Inserto Stripes"
    $text = preg_replace('/^(?:[A-Z0-9]{2,}(?:[.\-\/][A-Z0-9]+)+|\d{2,}(?:\s+\d{1,3})*)\s+/u', '', $text);

    // 4. Прибираємо зайві технічні примітки про сорт
    $text = preg_replace('/\s*\(\d+\s*сорт\)\s*/iu', ' ', $text);

    // 5. Нормалізуємо пробіли
    $text = preg_replace('/\s+/', ' ', $text);
    $text = trim($text, " \t\n\r\0\x0B-–—");

    if ($text !== '') {
        $first = mb_strtoupper(mb_substr($text, 0, 1, 'UTF-8'), 'UTF-8');
        $text  = $first . mb_substr($text, 1, null, 'UTF-8');
    }

    return $text;
}

function keramika_build_clean_product_title(array $row) {
    $category   = trim((string) ($row['Category'] ?? ''));
    $material   = mb_strtolower(trim((string) ($row['Material'] ?? '')));
    $brand      = trim((string) ($row['Brand'] ?? ''));
    $collection = trim((string) ($row['Collections'] ?? ''));

    $w = trim((string) ($row['Width'] ?? ''));
    $l = trim((string) ($row['Length'] ?? ''));
    $h = trim((string) ($row['Height'] ?? ''));
    $dims_str = implode('x', array_values(array_filter([$w, $l, $h], function ($v) {
        return $v !== '' && $v !== '0';
    })));

    // 1. Для плитки формуємо чисту назву як у каталозі плитки
    if (mb_stripos($category, 'плитк') !== false) {
        $parts = [];
        $parts[] = (mb_stripos($material, 'керамограніт') !== false)
            ? 'Плитка керамогранітна'
            : 'Плитка';

        $clean_col = keramika_extract_product_subject($collection, $brand, '');
        if ($clean_col !== '') {
            $parts[] = $clean_col;
        }

        $colors = trim((string) ($row['Colors'] ?? ''));
        if ($colors !== '') {
            $first_color = trim(explode(',', $colors)[0]);
            if ($first_color !== '') {
                $parts[] = mb_convert_case($first_color, MB_CASE_TITLE, 'UTF-8');
            }
        }

        $surface = trim((string) ($row['Surfaces'] ?? ''));
        if ($surface !== '') {
            $surface_map = [
                'полірована' => 'POL',
                'матова'     => 'MATT',
                'лаппована'  => 'LAP',
                'сатинова'   => 'SAT',
                'структурна' => 'STR',
            ];
            $s_low = mb_strtolower($surface);
            $parts[] = $surface_map[$s_low] ?? mb_strtoupper($surface, 'UTF-8');
        }

        if ($dims_str !== '') {
            $parts[] = $dims_str;
        }

        if ($brand !== '') {
            $parts[] = $brand;
        }

        $title = trim(preg_replace('/\s+/', ' ', implode(' ', $parts)));
        if ($title !== '') {
            return $title;
        }
    }

    // 2. Для решти товарів беремо чисту назву без номерів/кодів на початку
    $title = keramika_extract_product_subject($row['Name'] ?? '', $brand, $collection);
    if ($title === '') {
        $title = $category !== '' ? $category : 'Товар';
    }

    // Додаємо розміри в кінці, якщо вони вказані й ще не присутні в назві
    if ($dims_str !== '' && mb_stripos($title, $dims_str) === false) {
        $title .= ' ' . $dims_str;
    }

    // Додаємо назву фірми/бренду, якщо вона ще не вказана в назві
    if ($brand !== '' && mb_stripos($title, $brand) === false) {
        $title .= ' ' . $brand;
    }

    return trim(preg_replace('/\s+/', ' ', $title));
}

function keramika_upsert_single_product(array $row, $download_images = false) {
    $sku = $row['Code'];
    if ($sku === '') {
        return ['status' => 'skipped'];
    }

    $existing_id = wc_get_product_id_by_sku($sku);
    $is_new      = false;

    if ($existing_id) {
        $product = wc_get_product($existing_id);
    } else {
        $product = new WC_Product_Simple();
        $is_new  = true;
    }

    if (!$product) {
        return ['status' => 'error'];
    }

    $raw_name = $row['Name'] !== '' ? $row['Name'] : ('Товар ' . $sku);
    $title    = keramika_build_clean_product_title($row);
    $product->set_name($title);
    $product->set_status('publish');
    $product->set_catalog_visibility('visible');

    if ($is_new) {
        $product->set_sku($sku);
    }

    $raw_price = $row['Price'] !== '' ? $row['Price'] : $row['RrcPrice'];
    $price_val = is_numeric(str_replace(',', '.', $raw_price)) ? (float) str_replace(',', '.', $raw_price) : 0;
    $product->set_regular_price((string) $price_val);

    if ($row['RetailPromoPrice'] !== '' && is_numeric(str_replace(',', '.', $row['RetailPromoPrice']))) {
        $sale_val = (float) str_replace(',', '.', $row['RetailPromoPrice']);
        if ($sale_val > 0 && $sale_val < $price_val) {
            $product->set_sale_price((string) $sale_val);
        } else {
            $product->set_sale_price('');
        }
    }

    $is_out = (mb_stripos($row['Status'], 'знято з виробництва') !== false)
        || (mb_stripos($row['Status'], 'надходжень не очікується') !== false);
    $product->set_stock_status($is_out ? 'outofstock' : 'instock');

    if ($row['KgInPackage'] !== '' && is_numeric(str_replace(',', '.', $row['KgInPackage']))) {
        $product->set_weight((string) (float) str_replace(',', '.', $row['KgInPackage']));
    }

    $desc_parts = [];
    if ($row['Articul'] !== '') {
        $desc_parts[] = 'Артикул виробника: ' . esc_html($row['Articul']);
    }
    if ($row['Brand'] !== '') {
        $desc_parts[] = 'Бренд: ' . esc_html($row['Brand']);
    }
    if ($row['Collections'] !== '') {
        $desc_parts[] = 'Колекція: ' . esc_html($row['Collections']);
    }
    if ($row['Width'] || $row['Length'] || $row['Height']) {
        $desc_parts[] = 'Розміри (Ш×Д×В): ' . esc_html($row['Width'] . ' × ' . $row['Length'] . ' × ' . $row['Height'] . ' мм');
    }
    if ($row['MetersInPackage'] !== '') {
        $desc_parts[] = 'М² в упаковці: ' . esc_html($row['MetersInPackage']);
    }
    if ($row['PiecesInPackage'] !== '') {
        $desc_parts[] = 'Шт. в упаковці: ' . esc_html($row['PiecesInPackage']);
    }
    if ($row['Country'] !== '') {
        $desc_parts[] = 'Країна: ' . esc_html($row['Country']);
    }
    $product->set_description($desc_parts ? '<p>' . implode('<br>', $desc_parts) . '</p>' : '');

    $product_id = $product->save();

    $product_id = $product->save();

        $cat_ids = keramika_resolve_product_categories($row);
        if (!empty($cat_ids)) {
            wp_set_object_terms($product_id, $cat_ids, 'product_cat', false);
        }

    keramika_set_product_attribute_term($product_id, 'pa_brand', 'Бренд', $row['Brand']);
    keramika_set_product_attribute_term($product_id, 'pa_collection', 'Колекція', $row['Collections']);
    keramika_set_product_attribute_term($product_id, 'pa_color', 'Колір', $row['Colors']);
    keramika_set_product_attribute_term($product_id, 'pa_surface', 'Поверхня', $row['Surfaces']);
    keramika_set_product_attribute_term($product_id, 'pa_material', 'Матеріал', $row['Material']);

    update_post_meta($product_id, '_catalog_code', $row['Code']);
    update_post_meta($product_id, '_catalog_articul', $row['Articul']);
    update_post_meta($product_id, '_catalog_rrc_price', $row['RrcPrice']);
    update_post_meta($product_id, '_catalog_status', $row['Status']);
    update_post_meta($product_id, '_catalog_available', $row['Available']);
    update_post_meta($product_id, '_catalog_measure', $row['Measure']);
    update_post_meta($product_id, '_catalog_meters_in_pkg', $row['MetersInPackage']);
    update_post_meta($product_id, '_catalog_pcs_in_pkg', $row['PiecesInPackage']);
    update_post_meta($product_id, '_catalog_action', $row['Action']);
    update_post_meta($product_id, '_catalog_sale', $row['Sale']);
    update_post_meta($product_id, '_catalog_images_raw', $row['Images']);
    update_post_meta($product_id, '_catalog_raw_name', $raw_name);
    update_post_meta($product_id, '_supplier_last_sync', current_time('Y-m-d H:i:s'));

    if ($download_images && $row['Images'] !== '') {
        keramika_sync_product_images($product_id, $row['Images']);
    }

    return ['status' => $is_new ? 'created' : 'updated', 'id' => $product_id];
}
function keramika_sort_product_image_urls(array $urls) {
    $is_drawing = function ($url) {
        $path = strtolower((string) parse_url($url, PHP_URL_PATH));
        $patterns = [
            'scheme', 'shema', 'draw', 'drawing', 'tech', 'plan', 'size', 'dim',
            'dimension', 'sketch', 'blueprint', 'cad', 'diagram', 'chertezh',
            'instr', 'manual', 'montazh', 'схема', 'креслен', 'чертеж', 'размер',
            'розмір', 'габарит', 'монтаж', '_s.', '_d.', '_t.'
        ];

        foreach ($patterns as $pattern) {
            if (strpos($path, $pattern) !== false) {
                return true;
            }
        }

        return false;
    };

    $main_photos = [];
    $drawings    = [];

    foreach ($urls as $url) {
        if ($is_drawing($url)) {
            $drawings[] = $url;
        } else {
            $main_photos[] = $url;
        }
    }

    return array_merge($main_photos, $drawings);
}
function keramika_sync_product_images($product_id, $images_csv) {
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    $urls = array_filter(array_map('trim', explode(',', $images_csv)));
    $urls = keramika_sort_product_image_urls($urls);
    if (empty($urls)) {
        return 0;
    }

    $attachment_ids = [];
    foreach ($urls as $url) {
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            continue;
        }

        $existing = get_posts([
            'post_type'      => 'attachment',
            'posts_per_page' => 1,
            'meta_key'       => '_source_image_url',
            'meta_value'     => $url,
            'fields'         => 'ids',
        ]);

        if (!empty($existing)) {
            $attachment_ids[] = (int) $existing[0];
            continue;
        }

        $att_id = media_sideload_image($url, $product_id, null, 'id');
        if (!is_wp_error($att_id) && $att_id) {
            update_post_meta($att_id, '_source_image_url', $url);
            $attachment_ids[] = (int) $att_id;
        }
    }

    if (!empty($attachment_ids)) {
        set_post_thumbnail($product_id, $attachment_ids[0]);
        if (count($attachment_ids) > 1) {
            update_post_meta($product_id, '_product_image_gallery', implode(',', array_slice($attachment_ids, 1)));
        }
    }

    return count($attachment_ids);
}

add_action('wp_ajax_keramika_import_batch', 'keramika_ajax_import_batch');
function keramika_ajax_import_batch() {
    
    check_ajax_referer('keramika_import_nonce', 'nonce');

    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error(['message' => 'Недостатньо прав.']);
    }

    $mode       = isset($_POST['mode']) ? sanitize_text_field($_POST['mode']) : 'products';
    $offset     = isset($_POST['offset']) ? max(0, intval($_POST['offset'])) : 0;
    $batch_size = ($mode === 'images') ? 10 : 50;

    $dir      = keramika_get_import_dir();

    if ($mode === 'products' && $offset === 0) {
        keramika_ensure_categories_from_r2_gall($dir);
    }

    $products = keramika_load_base_products($dir);
    $products = keramika_load_base_products($dir);

    if (is_wp_error($products)) {
        wp_send_json_error(['message' => $products->get_error_message()]);
    }

    $total = count($products);
    $slice = array_slice($products, $offset, $batch_size);

    $created = 0;
    $updated = 0;
    $img_ok  = 0;

    foreach ($slice as $row) {
        if ($mode === 'products') {
            $res = keramika_upsert_single_product($row, false);
            if ($res['status'] === 'created') {
                $created++;
            } elseif ($res['status'] === 'updated') {
                $updated++;
            }
        } elseif ($mode === 'images') {
            $pid = wc_get_product_id_by_sku($row['Code']);
            if ($pid && $row['Images'] !== '') {
                $count = keramika_sync_product_images($pid, $row['Images']);
                if ($count > 0) {
                    $img_ok++;
                }
            }
        } elseif ($mode === 'titles') {
            $pid = wc_get_product_id_by_sku($row['Code']);
            if ($pid) {
                $product = wc_get_product($pid);
                if ($product) {
                    $raw_name = $row['Name'] !== '' ? $row['Name'] : $product->get_name();
                    update_post_meta($pid, '_catalog_raw_name', $raw_name);

                    $new_title = keramika_build_clean_product_title($row);
                    if ($new_title !== '' && $product->get_name() !== $new_title) {
                        $product->set_name($new_title);
                        $product->save();
                        $updated++;
                    }
                }
            }
        }
    }

    $next_offset = $offset + count($slice);
    $done        = ($next_offset >= $total);

    wp_send_json_success([
        'done'        => $done,
        'next_offset' => $next_offset,
        'total'       => $total,
        'created'     => $created,
        'updated'     => $updated,
        'img_ok'      => $img_ok,
    ]);
}

function keramika_render_catalog_importer_page() {
    $dir      = keramika_get_import_dir();
    $products = keramika_load_base_products($dir);
    $count    = is_wp_error($products) ? 0 : count($products);
    $nonce    = wp_create_nonce('keramika_import_nonce');
    ?>
    <div class="wrap">
        <h1>Імпорт каталогу та зображень</h1>
        <p>Покладіть файли каталогу та прайси РРЦ у папку: <code><?php echo esc_html($dir); ?></code></p>
        <p><strong>Знайдено товарів в основному XML:</strong> <span id="total-products-count"><?php echo (int) $count; ?></span></p>

        <?php if (is_wp_error($products)) : ?>
            <div class="notice notice-error"><p><?php echo esc_html($products->get_error_message()); ?></p></div>
        <?php else : ?>
            <p>
                <button type="button" class="button button-primary" id="btn-import-products">
                    Крок 1: Імпортувати / оновити товари (пачками по 50)
                </button>
                <button type="button" class="button button-secondary" id="btn-import-images" style="margin-left:8px;">
                    Крок 2: Завантажити зображення в медіабібліотеку (пачками по 10)
                </button>
                <button type="button" class="button button-secondary" id="btn-update-titles" style="margin-left:8px;">
                    Крок 3: Оновити назви за шаблоном
                </button>
            </p>
            <div id="import-progress-box" style="margin-top:15px;padding:12px;background:#fff;border:1px solid #ccd0d4;max-width:700px;">
                <div id="import-status-text">Готово до запуску.</div>
                <progress id="import-progress-bar" value="0" max="<?php echo (int) $count; ?>" style="width:100%;height:22px;margin-top:8px;"></progress>
            </div>
        <?php endif; ?>
    </div>

    <script>
    (function() {
        const ajaxUrl = <?php echo json_encode(admin_url('admin-ajax.php')); ?>;
        const nonce   = <?php echo json_encode($nonce); ?>;
        const statusEl = document.getElementById('import-status-text');
        const barEl    = document.getElementById('import-progress-bar');

        let totals = { created: 0, updated: 0, img_ok: 0 };

        function runBatch(mode, offset) {
            const formData = new URLSearchParams();
            formData.append('action', 'keramika_import_batch');
            formData.append('nonce', nonce);
            formData.append('mode', mode);
            formData.append('offset', offset);

            fetch(ajaxUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData.toString()
            })
            .then(r => r.json())
            .then(res => {
                if (!res.success) {
                    statusEl.textContent = 'Помилка: ' + (res.data && res.data.message ? res.data.message : 'Невідома помилка');
                    return;
                }

                const d = res.data;
                totals.created += d.created || 0;
                totals.updated += d.updated || 0;
                totals.img_ok  += d.img_ok || 0;

                barEl.max   = d.total;
                barEl.value = d.next_offset;

                if (mode === 'products') {
                    statusEl.textContent = `Товари: оброблено ${d.next_offset} з ${d.total} (створено: ${totals.created}, оновлено: ${totals.updated})`;
                } else if (mode === 'images') {
                    statusEl.textContent = `Зображення: оброблено товарів ${d.next_offset} з ${d.total} (оновлено фото у товарів: ${totals.img_ok})`;
                } else if (mode === 'titles') {
                    statusEl.textContent = `Назви: оброблено ${d.next_offset} з ${d.total} (оновлено назв: ${totals.updated})`;
                }

                if (!d.done) {
                    runBatch(mode, d.next_offset);
                } else {
                    statusEl.textContent += ' — Завершено!';
                }
            })
            .catch(() => {
                statusEl.textContent = 'Мережева помилка або таймаут запиту. Спробуйте запустити знову.';
            });
        }

        const btnProd = document.getElementById('btn-import-products');
        if (btnProd) {
            btnProd.addEventListener('click', function() {
                totals = { created: 0, updated: 0, img_ok: 0 };
                barEl.value = 0;
                statusEl.textContent = 'Запуск імпорту товарів...';
                runBatch('products', 0);
            });
        }

        const btnImg = document.getElementById('btn-import-images');
        if (btnImg) {
            btnImg.addEventListener('click', function() {
                totals = { created: 0, updated: 0, img_ok: 0 };
                barEl.value = 0;
                statusEl.textContent = 'Запуск завантаження зображень...';
                runBatch('images', 0);
            });
        }

        const btnTitles = document.getElementById('btn-update-titles');
        if (btnTitles) {
            btnTitles.addEventListener('click', function() {
                totals = { created: 0, updated: 0, img_ok: 0 };
                barEl.value = 0;
                statusEl.textContent = 'Запуск оновлення назв за шаблоном...';
                runBatch('titles', 0);
            });
        }
    })();
    </script>
    <?php
}