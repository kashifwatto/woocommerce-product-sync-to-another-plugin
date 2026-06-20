<?php
/*
Plugin Name: Woo Product Sync
Description: Sync WooCommerce products to another store
Version: 1.2
Author: kashifwatto
Author URI: https://kashifwatto.com

*/

if (!defined('ABSPATH')) exit;

require_once plugin_dir_path(__FILE__) . 'includes/settings-page.php';

add_action('woocommerce_update_product', 'sync_product_to_store_b', 10, 1);
add_action('woocommerce_new_product', 'sync_product_to_store_b', 10, 1);

function sync_product_to_store_b($product_id) {

    static $already_synced = [];
    if (isset($already_synced[$product_id])) return;
    $already_synced[$product_id] = true;

    $product = wc_get_product($product_id);
    if (!$product) return;
    if ($product->get_status() !== 'publish') return;

    error_log('Syncing product: ' . $product_id);

    // --- Auto-generate SKU if missing ---
    $sku = $product->get_sku();
    if (empty($sku)) {
        $prefix = get_option('store_b_sku_prefix', 'SYNC-');
        $sku = $prefix . $product_id;
        $product->set_sku($sku);
        remove_action('woocommerce_update_product', 'sync_product_to_store_b', 10);
        $product->save();
        add_action('woocommerce_update_product', 'sync_product_to_store_b', 10, 1);
    }

    // --- Images: featured + gallery ---
    $images = [];
    $image_ids = [];
    if ($product->get_image_id()) {
        $image_ids[] = $product->get_image_id();
    }
    $image_ids = array_merge($image_ids, $product->get_gallery_image_ids());

    foreach ($image_ids as $img_id) {
        $img_url = wp_get_attachment_url($img_id);
        if ($img_url) {
            $images[] = ['src' => $img_url]; // live sites: URL works fine
        }
    }

    // --- Categories: send names, resolve on Store B ---
    $categories = [];
    $cat_terms = get_the_terms($product_id, 'product_cat');
    if ($cat_terms && !is_wp_error($cat_terms)) {
        foreach ($cat_terms as $term) {
            $remote_cat_id = get_or_create_store_b_term($term->name, 'products/categories');
            if ($remote_cat_id) {
                $categories[] = ['id' => $remote_cat_id];
            }
        }
    }

    // --- Tags: same approach ---
    $tags = [];
    $tag_terms = get_the_terms($product_id, 'product_tag');
    if ($tag_terms && !is_wp_error($tag_terms)) {
        foreach ($tag_terms as $term) {
            $remote_tag_id = get_or_create_store_b_term($term->name, 'products/tags');
            if ($remote_tag_id) {
                $tags[] = ['id' => $remote_tag_id];
            }
        }
    }

    $data = [
        'name'              => $product->get_name(),
        'type'              => 'simple',
        'regular_price'     => (string) $product->get_regular_price(),
        'sale_price'        => (string) $product->get_sale_price(),
        'description'       => $product->get_description(),
        'short_description' => $product->get_short_description(),
        'sku'               => $sku,
        'status'            => 'publish',
    ];

    if (!empty($images))     $data['images']     = $images;
    if (!empty($categories)) $data['categories'] = $categories;
    if (!empty($tags))       $data['tags']       = $tags;

    error_log(print_r($data, true));

    send_product_to_store_b($data, $product_id);
}

// --- Look up a term on Store B by name; create it if missing. Returns remote ID. ---
function get_or_create_store_b_term($name, $endpoint) {

    $ck = get_option('store_b_ck');
    $cs = get_option('store_b_cs');
    $base = rtrim(get_option('store_b_url'), '/') . '/wp-json/wc/v3/' . $endpoint;

    // 1) Search for existing term by name
    $search_url = add_query_arg(
        ['consumer_key' => $ck, 'consumer_secret' => $cs, 'search' => $name],
        $base
    );

    $res = wp_remote_get($search_url, ['sslverify' => false, 'timeout' => 30]);
    if (!is_wp_error($res)) {
        $found = json_decode(wp_remote_retrieve_body($res), true);
        if (is_array($found)) {
            foreach ($found as $item) {
                if (isset($item['name']) && strtolower($item['name']) === strtolower($name)) {
                    return $item['id'];
                }
            }
        }
    }

    // 2) Not found — create it
    $create_url = add_query_arg(
        ['consumer_key' => $ck, 'consumer_secret' => $cs],
        $base
    );

    $res = wp_remote_post($create_url, [
        'headers'   => ['Content-Type' => 'application/json'],
        'sslverify' => false,
        'timeout'   => 30,
        'body'      => wp_json_encode(['name' => $name]),
    ]);

    if (!is_wp_error($res)) {
        $created = json_decode(wp_remote_retrieve_body($res), true);
        if (isset($created['id'])) {
            return $created['id'];
        }
    }

    return null;
}

// --- Send product: PUT if already synced, POST if new ---
function send_product_to_store_b($data, $product_id) {

    $ck = get_option('store_b_ck');
    $cs = get_option('store_b_cs');
    $store_b_url = rtrim(get_option('store_b_url'), '/');

    // Did we already sync this product? Get the remote ID.
    $remote_id = get_post_meta($product_id, '_store_b_id', true);

    if ($remote_id) {
        // UPDATE existing product
        $endpoint = $store_b_url . '/wp-json/wc/v3/products/' . $remote_id;
        $method   = 'PUT';
    } else {
        // CREATE new product
        $endpoint = $store_b_url . '/wp-json/wc/v3/products';
        $method   = 'POST';
    }

    $url = add_query_arg(
        ['consumer_key' => $ck, 'consumer_secret' => $cs],
        $endpoint
    );

    error_log('METHOD: ' . $method . ' | URL: ' . $url);

    $response = wp_remote_request($url, [
        'method'    => $method,
        'headers'   => ['Content-Type' => 'application/json'],
        'sslverify' => false,
        'timeout'   => 30,
        'body'      => wp_json_encode($data),
    ]);

    if (is_wp_error($response)) {
        error_log('SYNC ERROR: ' . $response->get_error_message());
        return;
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);
    error_log(print_r($body, true));

    // Save remote ID on first create so future edits update instead of duplicate
    if (!$remote_id && isset($body['id'])) {
        update_post_meta($product_id, '_store_b_id', $body['id']);
    }
}