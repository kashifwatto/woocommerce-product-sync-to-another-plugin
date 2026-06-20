<?php

if (!defined('ABSPATH')) exit;

// Add menu
add_action('admin_menu', function () {
    add_menu_page(
        'Product Sync',
        'Product Sync',
        'manage_options',
        'product-sync',
        'product_sync_settings_page'
    );
});

function product_sync_settings_page() {

    if (isset($_POST['save_sync_settings'])) {
        update_option('store_b_url', sanitize_text_field($_POST['store_b_url']));
        update_option('store_b_ck', sanitize_text_field($_POST['store_b_ck']));
        update_option('store_b_cs', sanitize_text_field($_POST['store_b_cs']));
        update_option('store_b_sku_prefix', sanitize_text_field($_POST['store_b_sku_prefix']));

        echo "<div class='updated'><p>Settings Saved</p></div>";
    }

    $url = get_option('store_b_url');
    $ck  = get_option('store_b_ck');
    $cs  = get_option('store_b_cs');
        $sku_prefix = get_option('store_b_sku_prefix', 'SYNC-');


    ?>
    <div class="wrap">
        <h2>Store B Connection Settings</h2>

        <form method="post">

            <table class="form-table">

                <tr>
                    <th>Store B URL</th>
                    <td>
                        <input type="text" name="store_b_url" value="<?php echo esc_attr($url); ?>" style="width:400px;">
                    </td>
                </tr>

                <tr>
                    <th>Consumer Key</th>
                    <td>
                        <input type="text" name="store_b_ck" value="<?php echo esc_attr($ck); ?>" style="width:400px;">
                    </td>
                </tr>

                <tr>
                    <th>Consumer Secret</th>
                    <td>
                        <input type="password" name="store_b_cs" value="<?php echo esc_attr($cs); ?>" style="width:400px;">
                    </td>
                </tr>

                 <tr>
                    <th>SKU Prefix</th>
                    <td>
                        <input type="text" name="store_b_sku_prefix" value="<?php echo esc_attr($sku_prefix); ?>" style="width:400px;">
                        <p class="description">Auto-generated SKUs will look like <code><?php echo esc_html($sku_prefix); ?>34</code></p>
                    </td>
                </tr>

            </table>

            <p>
                <input type="submit" name="save_sync_settings" class="button button-primary" value="Save Settings">
            </p>

        </form>
    </div>
    <?php
}