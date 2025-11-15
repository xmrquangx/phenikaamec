<?php
// Add custom Theme Functions here

/**
 * Shortcode kiểm tra trang danh mục sản phẩm và danh mục con
 * Sử dụng: [category_check]
 */
function category_check_shortcode( $atts ) {
    // Kiểm tra xem có phải trang danh mục sản phẩm không
    if ( ! is_product_category() ) {
        return '<div class="category-check-info">Đây không phải là trang danh mục sản phẩm.</div>';
    }

    // Lấy thông tin danh mục hiện tại
    $current_category = get_queried_object();

    if ( ! $current_category ) {
        return '<div class="category-check-info">Không thể lấy thông tin danh mục.</div>';
    }

    // Kiểm tra xem danh mục hiện tại có danh mục con không
    $term_id = $current_category->term_id;
    $child_categories = get_terms( array(
        'taxonomy'   => 'product_cat',
        'parent'     => $term_id,
        'hide_empty' => false,
    ) );

    // Tạo output
    $output = '<div class="category-check-result">';
    $output .= '<h3>Thông tin danh mục</h3>';
    $output .= '<p><strong>Tên danh mục:</strong> ' . esc_html( $current_category->name ) . '</p>';
    $output .= '<p><strong>ID danh mục:</strong> ' . esc_html( $term_id ) . '</p>';

    if ( ! empty( $child_categories ) && ! is_wp_error( $child_categories ) ) {
        $output .= '<p><strong>Trạng thái:</strong> <span style="color: green;">Có ' . count( $child_categories ) . ' danh mục con</span></p>';
        $output .= '<div class="child-categories">';
        $output .= '<h4>Danh sách danh mục con:</h4>';
        $output .= '<ul>';
        foreach ( $child_categories as $child ) {
            $output .= '<li><a href="' . get_term_link( $child ) . '">' . esc_html( $child->name ) . '</a> (ID: ' . $child->term_id . ')</li>';
        }
        $output .= '</ul>';
        $output .= '</div>';
    } else {
        $output .= '<p><strong>Trạng thái:</strong> <span style="color: orange;">Không có danh mục con</span></p>';
    }

    $output .= '</div>';

    // Thêm CSS cơ bản
    $output .= '<style>
        .category-check-result {
            background: #f5f5f5;
            padding: 20px;
            border-radius: 5px;
            margin: 20px 0;
            border-left: 4px solid #0073aa;
        }
        .category-check-result h3 {
            margin-top: 0;
            color: #0073aa;
        }
        .category-check-result h4 {
            margin-top: 15px;
            color: #333;
        }
        .child-categories ul {
            list-style: disc;
            margin-left: 20px;
        }
        .child-categories li {
            margin: 5px 0;
        }
        .category-check-info {
            background: #fff3cd;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #ffc107;
            color: #856404;
        }
    </style>';

    return $output;
}
add_shortcode( 'category_check', 'category_check_shortcode' );

/**
 * Tự động chèn shortcode vào trang danh mục sản phẩm
 * Hook vào woocommerce_archive_description để hiển thị sau phần mô tả danh mục
 */
function auto_display_category_check() {
    // Chỉ hiển thị trên trang danh mục sản phẩm
    if ( is_product_category() ) {
        echo do_shortcode( '[category_check]' );
    }
}
add_action( 'woocommerce_archive_description', 'auto_display_category_check', 20 );