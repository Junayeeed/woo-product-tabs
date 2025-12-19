<?php
/**
 * Plugin Name: Woo Product Tabs
 * Description: Create custom tabs per product and generate dynamic global shortcodes (e.g., [product_specs]) for templates.
 * Version: 1.1.0
 * Author: Muhammad Junayed
 * Author URI: https://junayed.dev
 * Text Domain: woo-product-tabs
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MJ_Woo_Product_Tabs {

    private static $instance = null;
    private $meta_key = '_mj_product_tabs_data';
    private $option_key = 'mj_all_registered_tab_slugs';

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
        add_action( 'save_post', array( $this, 'save_data' ) );
        add_action( 'admin_footer', array( $this, 'admin_scripts' ) );
        
        // Register dynamic shortcodes on init
        add_action( 'init', array( $this, 'register_dynamic_shortcodes' ) );
    }

    /**
     * 1. Register Dynamic Shortcodes based on saved slugs
     */
    public function register_dynamic_shortcodes() {
        $slugs = get_option( $this->option_key, array() );

        if ( ! empty( $slugs ) && is_array( $slugs ) ) {
            foreach ( $slugs as $slug ) {
                // Register shortcode: [product_{slug}]
                add_shortcode( 'product_' . $slug, function() use ( $slug ) {
                    return $this->render_tab_content( $slug );
                });
            }
        }
    }

    /**
     * 2. The Renderer
     */
    public function render_tab_content( $target_slug ) {
        global $product, $post;

        // Ensure we have a valid product ID
        $product_id = 0;
        if ( is_a( $product, 'WC_Product' ) ) {
            $product_id = $product->get_id();
        } elseif ( is_a( $post, 'WP_Post' ) ) {
            $product_id = $post->ID;
        }

        if ( ! $product_id ) return '';

        // Get tabs for this specific product
        $tabs = get_post_meta( $product_id, $this->meta_key, true );

        if ( empty( $tabs ) || ! is_array( $tabs ) ) return '';

        foreach ( $tabs as $tab ) {
            if ( isset( $tab['slug'] ) && $tab['slug'] === $target_slug ) {
                // Return processed content (Shortcodes allowed inside content)
                return do_shortcode( wpautop( $tab['content'] ) );
            }
        }

        return ''; // Return blank if tab doesn't exist for this product
    }

    /**
     * 3. Admin Meta Box
     */
    public function add_meta_box() {
        add_meta_box( 'mj_woo_tabs', 'Custom Product Tabs', array( $this, 'render_ui' ), 'product', 'normal', 'high' );
    }

    public function render_ui( $post ) {
        wp_nonce_field( 'mj_save_tabs', 'mj_tabs_nonce' );
        $tabs = get_post_meta( $post->ID, $this->meta_key, true );
        ?>
        <div id="mj-tabs-container">
            <?php 
            if ( ! empty( $tabs ) && is_array( $tabs ) ) {
                foreach ( $tabs as $index => $tab ) {
                    $this->render_row( $index, $tab );
                }
            } 
            ?>
        </div>
        <button type="button" class="button button-primary" id="mj-add-new">+ Add Tab</button>
        
        <div id="mj-template" style="display:none;">
            <?php $this->render_row( 'INDEX', array('title'=>'', 'slug'=>'', 'content'=>'') ); ?>
        </div>
        <style>
            .mj-tab-row { background: #fdfdfd; border: 1px solid #ccd0d4; padding: 15px; margin-bottom: 10px; border-radius: 4px; }
            .mj-tab-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
            .mj-shortcode-preview { background: #e0e0e0; padding: 3px 6px; border-radius: 3px; font-family: monospace; font-weight: bold; }
        </style>
        <?php
    }

    private function render_row( $index, $tab ) {
        $slug = isset($tab['slug']) ? esc_attr($tab['slug']) : '';
        $shortcode_display = $slug ? "[product_$slug]" : "Save to generate shortcode";
        ?>
        <div class="mj-tab-row">
            <div class="mj-tab-header">
                <input type="text" name="mj_tabs[<?php echo $index; ?>][title]" value="<?php echo esc_attr( $tab['title'] ); ?>" class="mj-title-input widefat" style="width: 40%;" placeholder="Tab Title (e.g. Dimensions)" />
                <span class="mj-shortcode-preview"><?php echo $shortcode_display; ?></span>
                <button type="button" class="button button-link-delete mj-remove">Remove</button>
            </div>
            <input type="hidden" name="mj_tabs[<?php echo $index; ?>][slug]" value="<?php echo $slug; ?>" class="mj-slug-input" />
            <textarea name="mj_tabs[<?php echo $index; ?>][content]" class="widefat" rows="4" placeholder="Tab Content"><?php echo esc_textarea( $tab['content'] ); ?></textarea>
        </div>
        <?php
    }

    /**
     * 4. Save Logic (Updates Global Index)
     */
    public function save_data( $post_id ) {
        if ( ! isset( $_POST['mj_tabs_nonce'] ) || ! wp_verify_nonce( $_POST['mj_tabs_nonce'], 'mj_save_tabs' ) ) return;
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;

        if ( isset( $_POST['mj_tabs'] ) && is_array( $_POST['mj_tabs'] ) ) {
            $clean_tabs = array();
            $all_slugs_index = get_option( $this->option_key, array() );
            $updated_global = false;

            foreach ( $_POST['mj_tabs'] as $tab ) {
                if ( ! empty( $tab['title'] ) ) {
                    // Generate Slug from Title if missing
                    $slug = ! empty( $tab['slug'] ) ? $tab['slug'] : sanitize_title( $tab['title'] );
                    $slug = str_replace( '-', '_', $slug ); // Preference: underscores for shortcodes

                    $clean_tabs[] = array(
                        'title'   => sanitize_text_field( $tab['title'] ),
                        'slug'    => $slug,
                        'content' => wp_kses_post( $tab['content'] ),
                    );

                    // Add to global index if new
                    if ( ! in_array( $slug, $all_slugs_index ) ) {
                        $all_slugs_index[] = $slug;
                        $updated_global = true;
                    }
                }
            }

            update_post_meta( $post_id, $this->meta_key, $clean_tabs );
            
            // Update global registry if we found new slugs
            if ( $updated_global ) {
                update_option( $this->option_key, array_unique( $all_slugs_index ) );
            }
        } else {
            delete_post_meta( $post_id, $this->meta_key );
        }
    }

    /**
     * 5. JS for UI
     */
    public function admin_scripts() {
        global $pagenow;
        if ( 'post.php' !== $pagenow && 'post-new.php' !== $pagenow ) return;
        ?>
        <script>
        jQuery(document).ready(function($) {
            $('#mj-add-new').click(function() {
                var idx = $('#mj-tabs-container .mj-tab-row').length;
                var html = $('#mj-template').html().replace(/INDEX/g, idx);
                $('#mj-tabs-container').append(html);
            });
            $(document).on('click', '.mj-remove', function() {
                $(this).closest('.mj-tab-row').remove();
            });
            // Slug Auto-generation preview
            $(document).on('input', '.mj-title-input', function() {
                var val = $(this).val();
                var slug = val.toLowerCase().replace(/ /g, '_').replace(/[^\w_]+/g, '');
                $(this).closest('.mj-tab-row').find('.mj-slug-input').val(slug);
                $(this).closest('.mj-tab-row').find('.mj-shortcode-preview').text('[product_' + slug + ']');
            });
        });
        </script>
        <?php
    }
}

MJ_Woo_Product_Tabs::get_instance();