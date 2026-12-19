<?php
if (!defined('ABSPATH')) exit;

/** Admin tools for creating and removing clearly marked sample donation products. */
add_action('admin_menu', function () {
    add_submenu_page(
        'woocommerce',
        'المنتجات التجريبية',
        'المنتجات التجريبية',
        'manage_woocommerce',
        'donation-demo-products',
        'donation_demo_products_page'
    );
});

add_action('admin_post_donation_demo_generate', 'donation_demo_generate');
add_action('admin_post_donation_demo_delete', 'donation_demo_delete');

function donation_demo_sets() {
    return [
        'donation' => [
            'label' => 'التبرعات',
            'categories' => [
                ['name' => 'الإغاثة العاجلة', 'slug' => 'demo-donation-relief'],
                ['name' => 'الصحة والعلاج', 'slug' => 'demo-donation-health'],
                ['name' => 'تعليم المحتاجين', 'slug' => 'demo-donation-education'],
                ['name' => 'دعم الأسر', 'slug' => 'demo-donation-families'],
            ],
            'products' => [
                ['سلة غذائية لأسرة محتاجة', 'توفير الاحتياجات الغذائية الأساسية لأسرة تمر بظروف صعبة.', 'الإغاثة العاجلة'],
                ['كسوة الشتاء', 'المساهمة في توفير الملابس والبطانيات للأسر المحتاجة.', 'الإغاثة العاجلة'],
                ['علاج طفل محتاج', 'المساعدة في تغطية تكاليف العلاج والرعاية الصحية لطفل محتاج.', 'الصحة والعلاج'],
                ['دواء لمريض', 'توفير الأدوية الضرورية للمرضى من ذوي الدخل المحدود.', 'الصحة والعلاج'],
                ['حقيبة مدرسية', 'تجهيز طالب بالأدوات والقرطاسية اللازمة للعام الدراسي.', 'تعليم المحتاجين'],
                ['رسوم تعليم طالب', 'المساهمة في استمرار طالب محتاج في تعليمه.', 'تعليم المحتاجين'],
                ['مساعدة أسرة متعففة', 'دعم أسرة محتاجة لتغطية احتياجاتها الأساسية.', 'دعم الأسر'],
                ['إيجار منزل لأسرة', 'المساهمة في تأمين السكن لأسرة تمر بضائقة مالية.', 'دعم الأسر'],
            ],
        ],
        'wakf' => [
            'label' => 'الأوقاف',
            'categories' => [
                ['name' => 'سقيا الماء', 'slug' => 'demo-waqf-water'],
                ['name' => 'المساجد', 'slug' => 'demo-waqf-mosques'],
                ['name' => 'التعليم', 'slug' => 'demo-waqf-education'],
                ['name' => 'الرعاية الصحية', 'slug' => 'demo-waqf-health'],
            ],
            'products' => [
                ['وقف برادة ماء', 'المساهمة في توفير مياه الشرب للمصلين والمارة.', 'سقيا الماء'],
                ['وقف سقيا قرية', 'دعم توفير المياه النظيفة لسكان قرية محتاجة.', 'سقيا الماء'],
                ['وقف مصاحف للمسجد', 'المساهمة في توفير المصاحف للمساجد ومراكز التحفيظ.', 'المساجد'],
                ['وقف تجهيز مسجد', 'دعم صيانة وتجهيز مسجد ليستفيد منه المصلون.', 'المساجد'],
                ['وقف تعليم القرآن', 'المساهمة في دعم حلقات تعليم القرآن الكريم.', 'التعليم'],
                ['وقف منح دراسية', 'دعم فرص التعليم للطلاب من الأسر محدودة الدخل.', 'التعليم'],
                ['وقف أجهزة طبية', 'المساهمة في توفير أجهزة طبية يستفيد منها المرضى.', 'الرعاية الصحية'],
                ['وقف علاج المرضى', 'دعم الرعاية الصحية المستمرة للمرضى المحتاجين.', 'الرعاية الصحية'],
            ],
        ],
    ];
}

function donation_demo_generate() {
    if (!current_user_can('manage_woocommerce')) wp_die('غير مصرح لك بتنفيذ هذا الإجراء.');
    check_admin_referer('donation_demo_generate');
    if (!class_exists('WooCommerce')) wp_die('يجب تفعيل WooCommerce أولاً.');

    $mode = isset($_POST['demo_mode']) ? sanitize_key(wp_unslash($_POST['demo_mode'])) : '';
    $sets = donation_demo_sets();
    if (!isset($sets[$mode])) wp_die('نوع المنتجات غير صالح.');

    $set = $sets[$mode];
    $created = 0;
    foreach ($set['categories'] as $category) {
        if (!term_exists($category['slug'], 'product_cat')) {
            wp_insert_term($category['name'], 'product_cat', ['slug' => $category['slug']]);
        }
    }

    foreach ($set['products'] as $index => $data) {
        $demo_key = $mode . '-' . ($index + 1);
        $existing = get_posts([
            'post_type' => 'product', 'post_status' => ['publish', 'draft', 'private', 'pending'],
            'numberposts' => 1, 'fields' => 'ids',
            'meta_key' => '_donation_demo_key', 'meta_value' => $demo_key,
        ]);
        if ($existing) continue;

        $product = new WC_Product_Simple();
        $product->set_name($data[0]);
        $product->set_description($data[1]);
        $product->set_status('publish');
        $product->set_virtual(true);
        $product->set_regular_price('0');
        $product_id = $product->save();
        if (!$product_id) continue;

        $category_name = $data[2];
        $category = null;
        foreach ($set['categories'] as $candidate) {
            if ($candidate['name'] === $category_name) { $category = $candidate; break; }
        }
        if ($category) {
            $term = get_term_by('slug', $category['slug'], 'product_cat');
            if ($term) wp_set_object_terms($product_id, [(int) $term->term_id], 'product_cat');
        }

        update_post_meta($product_id, '_donation_demo_key', $demo_key);
        update_post_meta($product_id, '_donation_mode', $mode);
        update_post_meta($product_id, '_donation_target', 10000);
        update_post_meta($product_id, '_donation_collected', 0);
        update_post_meta($product_id, '_donation_location', 'مشروع تجريبي');
        update_post_meta($product_id, '_donation_badge', 'تجريبي');
        if ($mode === 'donation') {
            update_post_meta($product_id, '_donation_presets', [
                ['label' => '50', 'value' => 50], ['label' => '100', 'value' => 100], ['label' => '250', 'value' => 250],
            ]);
        } else {
            update_post_meta($product_id, '_waqf_options', [
                ['label' => 'مساهمة 50', 'value' => 50], ['label' => 'مساهمة 100', 'value' => 100], ['label' => 'مساهمة 250', 'value' => 250],
            ]);
        }
        $created++;
    }

    donation_demo_redirect(['created' => $created, 'type' => $mode]);
}

function donation_demo_delete() {
    if (!current_user_can('manage_woocommerce')) wp_die('غير مصرح لك بتنفيذ هذا الإجراء.');
    check_admin_referer('donation_demo_delete');
    $mode = isset($_POST['demo_mode']) ? sanitize_key(wp_unslash($_POST['demo_mode'])) : '';
    $sets = donation_demo_sets();
    if (!isset($sets[$mode])) wp_die('نوع المنتجات غير صالح.');
    $ids = get_posts([
        'post_type' => 'product', 'post_status' => 'any', 'numberposts' => -1,
        'fields' => 'ids', 'meta_key' => '_donation_demo_key',
        'meta_value' => $mode . '-', 'meta_compare' => 'LIKE',
    ]);
    foreach ($ids as $id) wp_trash_post($id);
    donation_demo_redirect(['deleted' => count($ids), 'type' => $mode]);
}

function donation_demo_redirect($args) {
    $url = add_query_arg(array_merge(['page' => 'donation-demo-products'], $args), admin_url('admin.php'));
    wp_safe_redirect($url);
    exit;
}

function donation_demo_products_page() {
    if (!current_user_can('manage_woocommerce')) return;
    ?>
    <div class="wrap">
        <h1>المنتجات التجريبية</h1>
        <p>أنشئ منتجات عربية للمعاينة. ينشئ كل زر 8 منتجات ضمن 4 تصنيفات، بواقع منتجين لكل تصنيف. الضغط مرة أخرى لا يكرر المنتجات الموجودة.</p>
        <?php if (isset($_GET['created'])): ?>
            <div class="notice notice-success is-dismissible"><p>تم إنشاء <?php echo esc_html((string) absint($_GET['created'])); ?> منتج تجريبي جديد.</p></div>
        <?php elseif (isset($_GET['deleted'])): ?>
            <div class="notice notice-success is-dismissible"><p>تم نقل <?php echo esc_html((string) absint($_GET['deleted'])); ?> من منتجات <?php echo isset($_GET['type']) && $_GET['type'] === 'wakf' ? 'الوقف' : 'التبرعات'; ?> التجريبية إلى سلة المهملات.</p></div>
        <?php endif; ?>
        <h2>إنشاء المنتجات</h2>
        <?php foreach (['donation' => 'إنشاء 8 تبرعات تجريبية', 'wakf' => 'إنشاء 8 أوقاف تجريبية'] as $mode => $label): ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline-block;margin:0 0 12px 0">
                <input type="hidden" name="action" value="donation_demo_generate">
                <input type="hidden" name="demo_mode" value="<?php echo esc_attr($mode); ?>">
                <?php wp_nonce_field('donation_demo_generate'); ?>
                <?php submit_button($label, 'primary', 'submit', false); ?>
            </form>
        <?php endforeach; ?>
        <hr>
        <h2>حذف المنتجات التجريبية</h2>
        <p>كل زر يحذف منتجات نوعه التجريبية فقط. ستُنقل المنتجات إلى سلة المهملات، ولن تُحذف التصنيفات.</p>
        <?php foreach (['donation' => 'حذف التبرعات التجريبية', 'wakf' => 'حذف الأوقاف التجريبية'] as $mode => $label): ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline-block;margin:0 0 12px 0" onsubmit="return confirm('<?php echo esc_js($label); ?>؟ سيتم نقلها إلى سلة المهملات.');">
                <input type="hidden" name="action" value="donation_demo_delete">
                <input type="hidden" name="demo_mode" value="<?php echo esc_attr($mode); ?>">
                <?php wp_nonce_field('donation_demo_delete'); ?>
                <?php submit_button($label, 'delete', 'submit', false); ?>
            </form>
        <?php endforeach; ?>
    </div>
    <?php
}
