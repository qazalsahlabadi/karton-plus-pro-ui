<?php
if (!defined('ABSPATH')) exit;

/* ================= INSTALL / UPGRADE ================= */

if (!defined('KP_DB_VERSION')) define('KP_DB_VERSION', '2.9.0');

function kp_run_install() {

    global $wpdb;

    $charset = $wpdb->get_charset_collate();

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');

    /* ---- t_karton ---- */
    $t = $wpdb->prefix . "t_karton";

    dbDelta("CREATE TABLE $t (
        id BIGINT AUTO_INCREMENT,
        id_code BIGINT,
        apartment_name VARCHAR(255),
        phone VARCHAR(50),
        area VARCHAR(255),
        district_number INT,
        address TEXT,
        plaque VARCHAR(100),
        floors_count INT,
        units_count INT,
        total_units INT,
        location VARCHAR(255),
        postal_code VARCHAR(20),
        collection_day VARCHAR(20),
        polygon_number INT DEFAULT NULL,
        photo_id BIGINT DEFAULT NULL,
        trainer_name VARCHAR(255) DEFAULT NULL,
        trainer_phone VARCHAR(50) DEFAULT NULL,

        bin_height_cm INT DEFAULT 100,
        fill_level INT DEFAULT NULL,
        fill_updated_at DATETIME DEFAULT NULL,

        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY(id),
        KEY id_code (id_code),
        KEY polygon_number (polygon_number)
    ) $charset;");

    /* ---- t_contacts ---- */
    $t2 = $wpdb->prefix . "t_contacts";

    dbDelta("CREATE TABLE $t2 (
        id BIGINT AUTO_INCREMENT,
        idbox BIGINT NOT NULL,
        contact_name VARCHAR(255),
        contact_phone VARCHAR(50),
        complex_name VARCHAR(255),
        floor_number VARCHAR(50),
        unit_number VARCHAR(50),
        full_address TEXT,
        description TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idbox (idbox)
    ) $charset;");

    /* ---- t_drivers ---- */
    $t3 = $wpdb->prefix . "t_drivers";

    dbDelta("CREATE TABLE $t3 (
        id BIGINT AUTO_INCREMENT,

        national_code VARCHAR(20) UNIQUE,
        full_name VARCHAR(255),
        father_name VARCHAR(255),
        mobile VARCHAR(50),

        address TEXT,

        block_name VARCHAR(255),
        floor_number VARCHAR(50),
        unit_number VARCHAR(50),
        complex_name VARCHAR(255),

        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

        PRIMARY KEY (id)
    ) $charset;");

    /* ---- t_actions ---- */
    $t4 = $wpdb->prefix . "t_actions";

    dbDelta("CREATE TABLE $t4 (
        id BIGINT AUTO_INCREMENT,

        idbox BIGINT NOT NULL,

        driver_id BIGINT NOT NULL,

        vehicle_id BIGINT NULL,

        action_date DATE,
        action_time TIME,

        status ENUM(
            'در انتظار',
            'تخلیه شده',
            'مسترد شده',
            'خراب',
            'نیاز به تعویض',
            'نیاز به تماس',
            'نیاز به پیگیری'
        ) DEFAULT 'در انتظار',

        description TEXT,

        PRIMARY KEY (id),
        KEY idbox (idbox),
        KEY driver_id (driver_id),
        KEY vehicle_id (vehicle_id),
        KEY action_date (action_date),
        KEY status (status),
        KEY idbox_date (idbox, action_date),
        KEY date_status (action_date, status),
        KEY drv_date (driver_id, action_date),
        KEY drv_status (driver_id, status)

    ) $charset;");

    /* ---- t_vehicles ---- */
    $t5 = $wpdb->prefix . "t_vehicles";

    dbDelta("CREATE TABLE $t5 (
        id BIGINT AUTO_INCREMENT,

        vehicle_name VARCHAR(255),
        plate_number VARCHAR(50),
        vehicle_type VARCHAR(50) NULL,
        vehicle_code VARCHAR(50) NULL,
        driver_id BIGINT NULL,
        capacity_kg DECIMAL(10,2) NULL,

        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

        PRIMARY KEY (id),
        KEY driver_id (driver_id)
    ) $charset;");

    /* ---- t_complaints ---- */
    $t6 = $wpdb->prefix . "t_complaints";

    dbDelta("CREATE TABLE $t6 (
        id BIGINT AUTO_INCREMENT,

        idbox BIGINT NOT NULL,
        driver_id BIGINT NULL,

        complaint_date DATE,
        complaint_text TEXT,
        follow_up_person VARCHAR(255),
        result TEXT,
        status VARCHAR(50) DEFAULT 'در حال بررسی',
        reporter_type VARCHAR(10) DEFAULT NULL,
        reporter_name VARCHAR(255) DEFAULT NULL,

        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

        PRIMARY KEY (id),
        KEY idbox (idbox),
        KEY driver_id (driver_id)
    ) $charset;");

    /* ---- t_replacements ---- */
    $t7 = $wpdb->prefix . "t_replacements";

    dbDelta("CREATE TABLE $t7 (
        id BIGINT AUTO_INCREMENT,

        id_code BIGINT NOT NULL,

        request_date DATE DEFAULT NULL,
        request_time TIME DEFAULT NULL,

        status ENUM(
            'درخواست شده',
            'در حال بررسی',
            'تعویض شد',
            'رد شد'
        ) DEFAULT 'درخواست شده',

        description TEXT,

        completed_date DATE DEFAULT NULL,
        completed_time TIME DEFAULT NULL,

        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

        PRIMARY KEY (id),
        KEY id_code (id_code),
        KEY status (status)

    ) $charset;");

    /* ---- t_polygons (مرز پلیگون‌ها که کاربر روی نقشه می‌کشد) ---- */
    $t9 = $wpdb->prefix . "t_polygons";

    dbDelta("CREATE TABLE $t9 (
        id BIGINT AUTO_INCREMENT,
        polygon_number INT NOT NULL,
        name VARCHAR(255),
        color VARCHAR(16),
        points LONGTEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY polygon_number (polygon_number)
    ) $charset;");

    /* ---- کارگران ---- */
    $tw = $wpdb->prefix . "t_workers";
    dbDelta("CREATE TABLE $tw (
        id BIGINT AUTO_INCREMENT,
        full_name VARCHAR(255),
        father_name VARCHAR(255),
        national_code VARCHAR(20),
        mobile VARCHAR(50),
        address TEXT,
        driver_id BIGINT NULL,
        notes TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY driver_id (driver_id)
    ) $charset;");

    /* ---- اختصاص پلیگون به راننده/خودرو ---- */
    $ta = $wpdb->prefix . "t_assign";
    dbDelta("CREATE TABLE $ta (
        id BIGINT AUTO_INCREMENT,
        polygon_number INT NOT NULL,
        driver_id BIGINT NOT NULL,
        vehicle_id BIGINT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY poly_driver (polygon_number, driver_id),
        KEY driver_id (driver_id)
    ) $charset;");

    /* ---- برنامه‌ی تخلیه‌ی خودکار ---- */
    $tpl = $wpdb->prefix . "t_plan";
    dbDelta("CREATE TABLE $tpl (
        id BIGINT AUTO_INCREMENT,
        idbox BIGINT NOT NULL,
        day_index TINYINT NOT NULL DEFAULT 0,
        driver_id BIGINT NULL,
        polygon_number INT NULL,
        seq INT NOT NULL DEFAULT 0,
        locked TINYINT(1) NOT NULL DEFAULT 0,
        PRIMARY KEY (id),
        UNIQUE KEY idbox (idbox),
        KEY day_driver (day_index, driver_id)
    ) $charset;");

    /* ---- وزن بار ---- */
    $twt = $wpdb->prefix . "t_weights";
    dbDelta("CREATE TABLE $twt (
        id BIGINT AUTO_INCREMENT,
        driver_id BIGINT NOT NULL,
        weight_kg DECIMAL(10,2) NOT NULL,
        note VARCHAR(255) DEFAULT NULL,
        source VARCHAR(10) DEFAULT 'driver',
        created_at DATETIME NOT NULL,
        PRIMARY KEY (id),
        KEY driver_id (driver_id),
        KEY created_at (created_at),
        KEY drv_created (driver_id, created_at)
    ) $charset;");

    /* ---- برنامه‌ی تخلیه (نسخه‌ی پلیگونی): خانه‌های جدول هفتگی + برنامه‌ی کارتن‌ها ---- */
    $tpc = $wpdb->prefix . "t_pcells";
    dbDelta("CREATE TABLE $tpc (
        id BIGINT AUTO_INCREMENT,
        day_index TINYINT NOT NULL,
        driver_id BIGINT NULL,
        polygon_number INT NOT NULL,
        locked TINYINT(1) DEFAULT 0,
        PRIMARY KEY (id),
        UNIQUE KEY day_poly (day_index, polygon_number),
        KEY driver_day (driver_id, day_index)
    ) $charset;");
    $tpx = $wpdb->prefix . "t_planx";
    dbDelta("CREATE TABLE $tpx (
        id BIGINT AUTO_INCREMENT,
        idbox BIGINT NOT NULL,
        day_index TINYINT NOT NULL,
        driver_id BIGINT NULL,
        polygon_number INT NULL,
        seq INT DEFAULT 0,
        locked TINYINT(1) DEFAULT 0,
        PRIMARY KEY (id),
        UNIQUE KEY idbox_day (idbox, day_index),
        KEY day_driver (day_index, driver_id)
    ) $charset;");

    /* ---- شروع و پایان کار کارگران ---- */
    $twk = $wpdb->prefix . "t_wshifts";
    dbDelta("CREATE TABLE $twk (
        id BIGINT AUTO_INCREMENT,
        worker_id BIGINT NOT NULL,
        start_at DATETIME NOT NULL,
        end_at DATETIME DEFAULT NULL,
        note VARCHAR(255) DEFAULT NULL,
        source VARCHAR(10) DEFAULT 'worker',
        driver_id BIGINT DEFAULT NULL,
        PRIMARY KEY (id),
        KEY worker_id (worker_id),
        KEY start_at (start_at),
        KEY wk_start (worker_id, start_at)
    ) $charset;");

    /* ---- شروع و پایان کار ---- */
    $ts = $wpdb->prefix . "t_shifts";
    dbDelta("CREATE TABLE $ts (
        id BIGINT AUTO_INCREMENT,
        driver_id BIGINT NOT NULL,
        start_at DATETIME NOT NULL,
        end_at DATETIME NULL,
        source VARCHAR(10) DEFAULT 'driver',
        note VARCHAR(255) DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY driver_id (driver_id),
        KEY start_at (start_at),
        KEY drv_start (driver_id, start_at)
    ) $charset;");

    if (function_exists('kp_sms_install')) kp_sms_install();

    update_option('kp_db_version', KP_DB_VERSION);
}


/* اجرای خودکار آپگرید دیتابیس در صورت تغییر نسخه، بدون نیاز به غیرفعال/فعال کردن پلاگین */
add_action('admin_init', function () {

    if (get_option('kp_db_version') !== KP_DB_VERSION) {
        kp_run_install();
    }
});







/* ================= MENU ================= */
add_action('admin_menu', function () {

    add_menu_page(
        'کارتن پلاست',
        'کارتن پلاست',
        'manage_options',
        'karton-plus',
        'kp_page',
        'dashicons-building',
        26
    );



  add_submenu_page(
        'options.php',
        'مدیریت رابط ها',
        'مدیریت رابط ها',
        'manage_options',
        'karton-contacts',
        'kp_contacts_page'
    );

   add_submenu_page(
    'karton-plus',
    'مدیریت راننده ها',
    'مدیریت راننده ها',
    'manage_options',
    'karton-drivers',
    'kp_drivers_page'
);

add_submenu_page(
    'karton-plus',
    'مدیریت اکشن ها',
    'مدیریت اکشن ها',
    'manage_options',
    'karton-actions',
    'kp_actions_page'
);

add_submenu_page(
    'karton-plus',
    'مدیریت خودروها',
    'مدیریت خودروها',
    'manage_options',
    'karton-vehicles',
    'kp_vehicles_page'
);

add_submenu_page(
    'karton-plus',
    'شکایات و پیگیری',
    'شکایات و پیگیری',
    'manage_options',
    'karton-complaints',
    'kp_complaints_page'
);

add_submenu_page(
    'karton-plus',
    'درخواست‌های تعویض',
    'درخواست‌های تعویض',
    'manage_options',
    'karton-replacements',
    'kp_replacements_page'
);


 add_menu_page(
        'گزارش‌ها',
        'گزارش‌ها',
        'manage_options',
        'karton-reports',
        'kp_reports_hub_page',
        'dashicons-chart-bar',
        30
    );

    // زیرمنوی اول (همنام منوی اصلی) = صفحه‌ی یکپارچه‌ی گزارش‌ها؛ حذف نمی‌شود

	
});



/* ================= CONTACTS PAGE ================= */





/* ================= MAP LIB (ONLY ON PAGE) ================= */
add_action('admin_enqueue_scripts', function($hook){

    if($hook !== 'toplevel_page_karton-plus') return;

    kp_enqueue_leaflet();
    wp_enqueue_script('kp-qr', kp_asset_url('assets/vendor/qrcode.js'), [], '1.0', true);
});

/* ================= AUTO CODE ================= */
function kp_code(){
    global $wpdb;
    $t = $wpdb->prefix."t_karton";
    $last = (int) $wpdb->get_var("SELECT MAX(id_code) FROM $t");
    /* شمارنده‌ی ثابت: کدی که یک‌بار داده شده، حتی اگر کارتنش پاک شود، دوباره به کارتن دیگری داده نمی‌شود
       (QR چاپ‌شده و سابقه‌ی اکشن/شکایت قدیمی به کارتن جدید نمی‌چسبد) */
    $saved = (int) get_option('kp_next_code', 0);
    $next  = max($last + 1, $saved, 10001);
    update_option('kp_next_code', $next + 1, false);
    return $next;
}


/* ================= عکس ساختمان ================= */
/* آپلود از فیلد فایل به کتابخانه‌ی رسانه‌ی وردپرس؛ شناسه‌ی پیوست را برمی‌گرداند (۰ = چیزی آپلود نشد) */
function kp_photo_upload($field = 'bin_photo') {
    if (empty($_FILES[$field]['name']) || !empty($_FILES[$field]['error'])) return 0;
    if (!current_user_can('manage_options')) return 0;
    $ft = wp_check_filetype_and_ext($_FILES[$field]['tmp_name'], $_FILES[$field]['name']);
    if (empty($ft['type']) || strpos($ft['type'], 'image/') !== 0) { $GLOBALS['kp_flash'] = ['err', 'فایل عکس معتبر نیست (فقط JPG، PNG یا WebP).']; return 0; }
    if ($_FILES[$field]['size'] > 15 * 1024 * 1024) { $GLOBALS['kp_flash'] = ['err', 'حجم عکس بیشتر از ۱۵ مگابایت است.']; return 0; }
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    $id = media_handle_upload($field, 0);
    if (is_wp_error($id)) { $GLOBALS['kp_flash'] = ['err', 'آپلود عکس ناموفق بود: ' . $id->get_error_message()]; return 0; }
    return (int) $id;
}

function kp_photo_url($photo_id, $size = 'large') {
    if (!$photo_id) return '';
    $u = wp_get_attachment_image_url((int) $photo_id, $size);
    return $u ? (string) $u : (string) wp_get_attachment_url((int) $photo_id);
}

/* ================= ADD ================= */
function kp_add(){
    if(!isset($_POST['kp_add'])) return;

    global $wpdb;

    $new_code = kp_code();

    $ok = $wpdb->insert($wpdb->prefix."t_karton",[
        'id_code'=>$new_code,
        'apartment_name'=>sanitize_text_field($_POST['apartment_name']),
        'phone'=>sanitize_text_field($_POST['phone']),
        'area'=>sanitize_text_field($_POST['area']),
		'district_number'=>intval($_POST['district_number']),
        'address'=>sanitize_textarea_field($_POST['address']),
        'plaque'=>sanitize_text_field($_POST['plaque']),
        'floors_count'=>intval($_POST['floors_count']),
        'total_units'=>intval($_POST['total_units']),
        'units_count'=>intval($_POST['units_count']),
        'location'=>sanitize_text_field($_POST['location']),
        'postal_code'=>sanitize_text_field($_POST['postal_code']),
        'collection_day'=>sanitize_text_field(isset($_POST['collection_day']) ? $_POST['collection_day'] : ''),
        'polygon_number'=>(isset($_POST['polygon_number']) && $_POST['polygon_number']!=='' ? intval($_POST['polygon_number']) : (function_exists('kp_poly_for_location') ? kp_poly_for_location(isset($_POST['location']) ? $_POST['location'] : '') : null)),
        'bin_height_cm'=>100,
        'trainer_name'=>sanitize_text_field(wp_unslash($_POST['trainer_name'] ?? '')),
        'trainer_phone'=>sanitize_text_field(wp_unslash($_POST['trainer_phone'] ?? '')),
    ]);

    $new_row_id = (int) $wpdb->insert_id;   /* قبل از آپلود بگیر؛ آپلود خودش insert_id را عوض می‌کند */
    if ($ok && $new_row_id && ($pid = kp_photo_upload())) $wpdb->update($wpdb->prefix."t_karton", ['photo_id' => $pid], ['id' => $new_row_id]);

    if ($ok && $new_row_id && function_exists('kp_plan_sync_carton_day')) kp_plan_sync_carton_day($new_code);   /* روز تخلیه از برنامه‌ی پلیگون */

    /* رابط مجتمع (اگر در همین فرم پر شده باشد) */
    if ($ok) {
        $ctn = sanitize_text_field(wp_unslash($_POST['ct_name'] ?? ''));
        $ctp = sanitize_text_field(wp_unslash($_POST['ct_phone'] ?? ''));
        if ($ctn !== '' || $ctp !== '') {
            $wpdb->insert($wpdb->prefix . 't_contacts', [
                'idbox'         => $new_code,
                'contact_name'  => $ctn,
                'contact_phone' => $ctp,
                'complex_name'  => sanitize_text_field($_POST['apartment_name']),
                'floor_number'  => sanitize_text_field(wp_unslash($_POST['ct_floor'] ?? '')),
                'unit_number'   => sanitize_text_field(wp_unslash($_POST['ct_unit'] ?? '')),
                'full_address'  => sanitize_textarea_field($_POST['address']),
                'description'   => sanitize_textarea_field(wp_unslash($_POST['ct_desc'] ?? '')),
            ]);
        }
    }

    $GLOBALS['kp_flash'] = $ok
        ? ['ok', 'کارتن جدید با کد ' . $new_code . ' ثبت شد.']
        : ['err', 'ثبت انجام نشد؛ اطلاعات را بررسی کنید.'];
}


/* ================= UPDATE ================= */
function kp_update(){

    if(!isset($_POST['kp_update'])) return;

    global $wpdb;

    /* رابط مجتمع: اگر پر شده بود، رابط اصلی همین کارتن به‌روز یا ساخته می‌شود (خالی گذاشتن چیزی را پاک نمی‌کند) */
    $old_day = (string) $wpdb->get_var($wpdb->prepare("SELECT collection_day FROM {$wpdb->prefix}t_karton WHERE id=%d", intval($_POST['id'] ?? 0)));
    $kp_upd_after = function () use ($wpdb, $old_day) {
        $code = (int) $wpdb->get_var($wpdb->prepare("SELECT id_code FROM {$wpdb->prefix}t_karton WHERE id=%d", intval($_POST['kp_id'] ?? ($_POST['id'] ?? 0))));
        $ctn = sanitize_text_field(wp_unslash($_POST['ct_name'] ?? ''));
        $ctp = sanitize_text_field(wp_unslash($_POST['ct_phone'] ?? ''));
        $kid = intval($_POST['kp_id'] ?? ($_POST['id'] ?? 0));
        $old_pid = (int) $wpdb->get_var($wpdb->prepare("SELECT photo_id FROM {$wpdb->prefix}t_karton WHERE id=%d", $kid));
        if (!empty($_POST['remove_photo']) && $old_pid) { wp_delete_attachment($old_pid, true); $wpdb->update($wpdb->prefix.'t_karton', ['photo_id' => null], ['id' => $kid]); $old_pid = 0; }
        if ($npid = kp_photo_upload()) {
            if ($old_pid) wp_delete_attachment($old_pid, true);
            $wpdb->update($wpdb->prefix.'t_karton', ['photo_id' => $npid], ['id' => $kid]);
        }
        if ($code && function_exists('kp_plan_sync_carton_day')) kp_plan_sync_carton_day($code);   /* پلیگون ممکن است عوض شده باشد */
        if (!$code || ($ctn === '' && $ctp === '')) return;
        $row = [
            'contact_name'  => $ctn,
            'contact_phone' => $ctp,
            'floor_number'  => sanitize_text_field(wp_unslash($_POST['ct_floor'] ?? '')),
            'unit_number'   => sanitize_text_field(wp_unslash($_POST['ct_unit'] ?? '')),
            'description'   => sanitize_textarea_field(wp_unslash($_POST['ct_desc'] ?? '')),
        ];
        $cid = (int) $wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}t_contacts WHERE idbox=%d ORDER BY id ASC LIMIT 1", $code));
        if ($cid) $wpdb->update($wpdb->prefix . 't_contacts', $row, ['id' => $cid]);
        else $wpdb->insert($wpdb->prefix . 't_contacts', $row + ['idbox' => $code, 'complex_name' => sanitize_text_field(wp_unslash($_POST['apartment_name'] ?? '')), 'full_address' => sanitize_textarea_field(wp_unslash($_POST['address'] ?? ''))]);
    };

    $result = $wpdb->update(
        $wpdb->prefix."t_karton",
        [
            'apartment_name'=>sanitize_text_field($_POST['apartment_name']),
            'phone'=>sanitize_text_field($_POST['phone']),
            'area'=>sanitize_text_field($_POST['area']),
	    	'district_number'=>intval($_POST['district_number']),
            'address'=>sanitize_textarea_field($_POST['address']),
            'plaque'=>sanitize_text_field($_POST['plaque']),
            'floors_count'=>intval($_POST['floors_count']),
            'total_units'=>intval($_POST['total_units']),
            'units_count'=>intval($_POST['units_count']),
            'location'=>sanitize_text_field($_POST['location']),
            'postal_code'=>sanitize_text_field($_POST['postal_code']),
            'trainer_name'=>sanitize_text_field(wp_unslash($_POST['trainer_name'] ?? '')),
            'trainer_phone'=>sanitize_text_field(wp_unslash($_POST['trainer_phone'] ?? '')),
        'polygon_number'=>(isset($_POST['polygon_number']) && $_POST['polygon_number']!=='' ? intval($_POST['polygon_number']) : (function_exists('kp_poly_for_location') ? kp_poly_for_location(isset($_POST['location']) ? $_POST['location'] : '') : null)),
        ],
        [
            'id'=>intval($_POST['id'])
        ]
    );

    if($result !== false){
        $kp_upd_after();
        echo "<script>
        window.location.href = window.location.pathname + '?page=karton-plus';
       </script>";
exit;
    }
}


/* ================= DELETE ================= */
function kp_delete(){

    if(!isset($_POST['kp_delete_btn'])) return;

    if(!isset($_POST['kp_del_id'])) return;

    if(!kp_check_delete_pass(trim(wp_unslash($_POST['pass'])))){
        $GLOBALS['kp_flash'] = ['err', 'رمز حذف اشتباه است.'];
        return;
    }

    global $wpdb;

    $del_pid = (int) $wpdb->get_var($wpdb->prepare("SELECT photo_id FROM {$wpdb->prefix}t_karton WHERE id=%d", intval($_POST['kp_del_id'])));
    if ($del_pid) wp_delete_attachment($del_pid, true);
    $wpdb->delete($wpdb->prefix."t_karton",[
        'id'=>intval($_POST['kp_del_id'])
    ]);

    $GLOBALS['kp_flash'] = ['ok', 'کارتن حذف شد.'];
}


/* ================= PAGE ================= */

/* فیلدهای مشترک فرم افزودن/ویرایش ($r = ردیف کارتن یا null) */
function kp_bin_fields($r, $suffix) {

    $v = function ($k, $d = '') use ($r) { return $r && isset($r->$k) && $r->$k !== null ? esc_attr($r->$k) : esc_attr($d); };
    $days = ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه'];
    ?>
    <div class="kb-sec">اطلاعات اصلی</div>
    <div class="kb-grid">
        <label>نام مجتمع<input name="apartment_name" value="<?php echo $v('apartment_name'); ?>"></label>
        <label>کد پسماند<input name="phone" value="<?php echo $v('phone'); ?>"></label>
        <label>پلاک<input name="plaque" value="<?php echo $v('plaque'); ?>"></label>
        <label>منطقه *<input name="area" required value="<?php echo $v('area'); ?>"></label>
        <label>شماره پلیگون *<input name="district_number" required value="<?php echo $v('district_number'); ?>"></label>
        <label>کد پستی *<input name="postal_code" required value="<?php echo $v('postal_code'); ?>"></label>
    </div>

    <div class="kb-sec">ساختمان</div>
    <div class="kb-grid">
        <label>طبقات *<input name="floors_count" required value="<?php echo $v('floors_count'); ?>"></label>
        <label>کل واحد *<input name="total_units" required value="<?php echo $v('total_units'); ?>"></label>
        <label>واحد *<input name="units_count" required value="<?php echo $v('units_count'); ?>"></label>
    </div>

    <div class="kb-sec">جمع‌آوری و GIS</div>
    <div class="kb-grid">
        <label>روز تخلیه
            <select name="collection_day" disabled title="از برنامه‌ی تخلیه‌ی پلیگون خودکار تعیین می‌شود">
                <option value="">— از برنامه تخلیه —</option>
                <?php foreach ($days as $dn) : ?><option value="<?php echo esc_attr($dn); ?>" <?php selected($r ? (string) $r->collection_day : '', $dn); ?>><?php echo esc_html($dn); ?></option><?php endforeach; ?>
            </select>
            <small class="kb-mut">روز تخلیه خودکار از «برنامه تخلیه» (روزهای هفته‌ی پلیگون) پر می‌شود و اینجا قابل تغییر نیست.</small>
        </label>
        <label>پلیگون
            <select name="polygon_number"><?php echo kp_ui_poly_options($r ? $r->polygon_number : null, '— خودکار از روی مرز نقشه —'); ?></select>
        </label>
    </div>

    <label class="kb-full">آدرس *<textarea name="address" required rows="2"><?php echo $r ? esc_textarea($r->address) : ''; ?></textarea></label>

    <div class="kb-sec">عکس ساختمان <small>(اختیاری)</small></div>
    <div class="kb-grid">
        <label style="grid-column:1/-1">عکس
            <input type="file" name="bin_photo" accept="image/*">
        </label>
        <div class="kb-photo-cur" style="grid-column:1/-1;display:none">
            <img class="kb-photo-img" src="" alt="" style="max-width:220px;max-height:160px;border-radius:10px;border:1px solid #e2e8f0;display:block;margin-bottom:6px">
            <label style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="remove_photo" value="1"> حذف عکس فعلی</label>
        </div>
    </div>

    <div class="kb-sec">آموزشگر <small>(اختیاری)</small></div>
    <div class="kb-grid">
        <label>نام آموزشگر<input name="trainer_name" value="<?php echo $v('trainer_name'); ?>" placeholder="مثلاً خانم محمدی"></label>
        <label>شماره تماس آموزشگر<input name="trainer_phone" value="<?php echo $v('trainer_phone'); ?>" inputmode="tel" placeholder="۰۹۱۲…"></label>
    </div>

    <div class="kb-sec">رابط مجتمع <small>(اختیاری؛ رابط‌های بیشتر را از صفحه‌ی «مدیریت رابط‌ها» اضافه کنید)</small></div>
    <div class="kb-grid">
        <label>نام رابط<input name="ct_name" placeholder="مثلاً آقای احمدی"></label>
        <label>شماره تماس رابط<input name="ct_phone" inputmode="tel" placeholder="۰۹۱۲…"></label>
        <label>طبقه رابط<input name="ct_floor"></label>
        <label>واحد رابط<input name="ct_unit"></label>
    </div>
    <label class="kb-full">توضیحات رابط<textarea name="ct_desc" rows="2" placeholder="مثلاً ساعت پاسخگویی، سمت (مدیر ساختمان/سرایدار)…"></textarea></label>

    <div class="kb-sec">موقعیت روی نقشه <small>(روی نقشه کلیک کنید یا نشانگر را بکشید)</small></div>
    <div class="kb-map" id="kbMap<?php echo esc_attr($suffix); ?>"></div>
    <input name="location" id="kbLoc<?php echo esc_attr($suffix); ?>" readonly required placeholder="مختصات (از نقشه انتخاب می‌شود)" value="<?php echo $v('location'); ?>">
    <?php
}

/* آدرس QR: کارتن با idbox پیدا می‌شود؛ کد پسماند و شماره‌ی پلیگون هم داخل خود QR هستند */
function kp_qr_url($id_code, $waste, $poly) {
    $args = ['idbox' => (int) $id_code];
    if ((string) $waste !== '') $args['kpw'] = (string) $waste;
    if ((int) $poly > 0) $args['kpp'] = (int) $poly;
    return add_query_arg(array_map('rawurlencode', $args), home_url('/pagestuts/'));
}

function kp_page(){

kp_add();
kp_update();
kp_delete();

/* ---- منبع نقشه‌ی زمینه (برای شبکه‌ی ملی/آفلاین) ---- */
if(isset($_POST['kp_save_tiles']) && current_user_can('manage_options')){
    $m = isset($_POST['kp_tile_mode']) ? sanitize_text_field(wp_unslash($_POST['kp_tile_mode'])) : 'osm';
    if(!in_array($m, ['osm','custom','none'], true)) $m = 'osm';
    $u = isset($_POST['kp_tile_url']) ? trim(sanitize_text_field(wp_unslash($_POST['kp_tile_url']))) : '';
    if($m === 'custom' && !preg_match('#^(https?:)?//|^/#', $u)) { $m = 'osm'; $u = ''; }
    update_option('kp_tile_mode', $m);
    update_option('kp_tile_url', $u);
    $GLOBALS['kp_flash'] = ['ok', 'تنظیم نقشه ذخیره شد؛ صفحه دوباره بارگذاری می‌شود.'];
    echo '<script>setTimeout(function(){location.replace(location.href);},900);</script>';
}

/* ---- کلید ثبت خودکار «تخلیه شده» با اسکن QR ---- */
if(isset($_POST['kp_save_auto']) && current_user_can('manage_options')){
    update_option('kp_auto_unload', isset($_POST['kp_auto_unload']) ? '1' : '0');
    $GLOBALS['kp_flash'] = ['ok', 'تنظیم ثبت خودکار ذخیره شد.'];
}

global $wpdb;
$t = $wpdb->prefix."t_karton";

/* ---------- فیلترها ---------- */
$g = function ($k) { return isset($_GET[$k]) ? sanitize_text_field(wp_unslash($_GET[$k])) : ''; };

$f_s    = $g('s');
$f_area = $g('area');
$f_poly = $g('poly');      /* '' | 'none' | عدد */
$f_day  = $g('day');
$f_only = $g('only');      /* '' | nogeo | nopoly | full */

$where = ['1=1']; $params = [];

if ($f_s !== '') {
    $pfx = $wpdb->prefix; $K = $pfx . 't_karton';
    list($sq, $sp) = kp_search_sql($f_s,
        ["CAST($K.id_code AS CHAR)", "$K.apartment_name", "$K.phone", "$K.address", "$K.postal_code", "$K.plaque", "$K.area", "$K.trainer_name", "$K.trainer_phone", "CAST($K.district_number AS CHAR)", "CAST($K.polygon_number AS CHAR)", "$K.collection_day"],
        [
            ["SELECT 1 FROM {$pfx}t_contacts ct WHERE ct.idbox = $K.id_code AND", ['ct.contact_name', 'ct.contact_phone', 'ct.full_address', 'ct.description', 'ct.complex_name', 'ct.floor_number', 'ct.unit_number']],
            ["SELECT 1 FROM {$pfx}t_assign sa JOIN {$pfx}t_drivers sd ON sd.id = sa.driver_id WHERE sa.polygon_number = $K.polygon_number AND", ['sd.full_name']],
        ]);
    $where[] = $sq;
    foreach ($sp as $x) $params[] = $x;
}
if ($f_area !== '') { $where[] = 'area = %s'; $params[] = $f_area; }
if ($f_day  !== '') { $where[] = 'collection_day = %s'; $params[] = $f_day; }
if ($f_poly === 'none') { $where[] = 'polygon_number IS NULL'; }
elseif ($f_poly !== '' && ctype_digit($f_poly)) { $where[] = 'polygon_number = %d'; $params[] = (int) $f_poly; }
if ($f_only === 'nogeo')  $where[] = "(location IS NULL OR location = '')";
if ($f_only === 'nopoly') $where[] = 'polygon_number IS NULL';

$where_sql = implode(' AND ', $where);
$prep = function ($sql) use ($wpdb, $params) { return $params ? $wpdb->prepare($sql, $params) : $sql; };

$per   = 50;
$paged = max(1, intval(isset($_GET['paged']) ? $_GET['paged'] : 1));
$total = (int) $wpdb->get_var($prep("SELECT COUNT(*) FROM $t WHERE $where_sql"));
$pages = max(1, (int) ceil($total / $per));
if ($paged > $pages) $paged = $pages;

$rows = $wpdb->get_results($prep("SELECT * FROM $t WHERE $where_sql ORDER BY id DESC LIMIT $per OFFSET " . (($paged - 1) * $per)));
$kp_qr_all = $wpdb->get_results($prep("SELECT id_code, phone, polygon_number FROM $t WHERE $where_sql ORDER BY id_code ASC LIMIT 5000"));

/* رابط اصلی هر کارتن (برای فرم ویرایش) */
$kp_ct = [];
if ($rows) {
    $ids = array_map(function ($x) { return (int) $x->id_code; }, $rows);
    foreach ((array) $wpdb->get_results("SELECT idbox, contact_name, contact_phone, floor_number, unit_number, description FROM {$wpdb->prefix}t_contacts WHERE idbox IN (" . implode(',', $ids) . ') ORDER BY id DESC') as $c) {
        $kp_ct[(int) $c->idbox] = $c;   /* قدیمی‌ترین رابط می‌ماند (ORDER BY id DESC و بازنویسی) */
    }
}

/* تیم هر پلیگون (راننده + کارگر) برای نمایش زیر نشان پلیگون در جدول */
$kp_poly_team = [];
foreach ((array) $wpdb->get_results("SELECT s.polygon_number, d.full_name AS dn, s.driver_id FROM {$wpdb->prefix}t_assign s LEFT JOIN {$wpdb->prefix}t_drivers d ON d.id = s.driver_id ORDER BY d.full_name") as $x) {
    $w = kp_ui_workers($x->driver_id);
    $txt = '🚚 ' . $x->dn . ($w ? ' · 👷 ' . $w : '');
    $n = (int) $x->polygon_number;
    $kp_poly_team[$n] = isset($kp_poly_team[$n]) ? $kp_poly_team[$n] . ' | ' . $txt : $txt;
}

$st = $wpdb->get_row("SELECT COUNT(*) AS total,
        COALESCE(SUM(polygon_number IS NOT NULL),0) AS with_poly,
        COALESCE(SUM(location IS NULL OR location = ''),0) AS no_geo
        FROM $t");

$areas = $wpdb->get_col("SELECT DISTINCT area FROM $t WHERE area IS NOT NULL AND area <> '' ORDER BY area ASC");
$polys = $wpdb->get_col("SELECT DISTINCT polygon_number FROM $t WHERE polygon_number IS NOT NULL ORDER BY polygon_number ASC");

$edit = null;
if (isset($_GET['edit'])) {
    $edit = $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE id=%d", intval($_GET['edit'])));
}
$kb_edit_json = $edit ? wp_json_encode($edit, JSON_UNESCAPED_UNICODE) : 'null';

$base = admin_url('admin.php?page=karton-plus');
$keep = array_filter(['s' => $f_s, 'area' => $f_area, 'poly' => $f_poly, 'day' => $f_day, 'only' => $f_only], function ($x) { return $x !== ''; });
$flash = isset($GLOBALS['kp_flash']) ? $GLOBALS['kp_flash'] : null;

$days = ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه'];
$has_filter = (bool) $keep;
?>
<?php kp_ui_fontface(); ?>

<div id="kpb" dir="rtl">

  <!-- سربرگ -->
  <div class="kb-head">
    <div>
      <div class="kb-title">📦 مدیریت کارتن‌پلاست‌ها</div>
      <div class="kb-sub">ثبت، ویرایش سریع، نقشه و QR تمام کارتن‌ها</div>
    </div>
    <div class="kb-head-actions">
      <form method="post" class="kb-auto">
        <label class="kb-switch">
          <input type="checkbox" name="kp_auto_unload" value="1" <?php checked(get_option('kp_auto_unload', '1'), '1'); ?> onchange="this.form.submit()">
          <span class="kb-slider"></span>
          <span class="kb-switch-t">⚡ ثبت خودکار «تخلیه شده» با اسکن</span>
        </label>
        <input type="hidden" name="kp_save_auto" value="1">
        <div class="kb-hint">روشن: به‌محض اسکن QR توسط راننده‌ی واردشده، «تخلیه شده» خودکار ثبت می‌شود. خاموش: راننده باید دکمه را بزند.</div>
      </form>
    </div>
  </div>

  <?php if ($flash) : ?>
    <div class="kb-flash <?php echo esc_attr($flash[0]); ?>"><?php echo esc_html($flash[1]); ?></div>
  <?php endif; ?>

  <!-- نوار فرمان -->
  <div class="kb-cmd">
    <button class="kb-add" type="button" onclick="kbOpen('kbAdd')">＋ افزودن کارتن‌پلاست</button>
    <button class="kb-btn kb-maptoggle" type="button" id="kbMapBtn" onclick="kbToggleMap()">نقشه <span id="kbMapArrow">▾</span></button>
    <span class="kb-cmd-sp"></span>
    <button class="kb-btn" type="button" onclick="kbOpen('kbTiles')" title="منبع نقشه‌ی زمینه (شبکه‌ی ملی)">⚙ منبع نقشه</button>
    <a class="kb-btn" href="<?php echo esc_url(admin_url('admin.php?page=karton-polygons')); ?>">⬡ مدیریت پلیگون‌ها</a>
    <a class="kb-btn" href="<?php echo esc_url(admin_url('admin.php?page=karton-reports')); ?>">📊 گزارش‌ها</a>
  </div>

  <!-- نقشه‌ی بازشو -->
  <div class="kb-card kb-mappanel" id="kbMapPanel" style="display:none">
    <div class="kb-maptop">
      <b>نقشه‌ی همه‌ی کارتن‌ها</b>
      <span class="kb-mut" id="kbMapInfo">در حال بارگذاری…</span>
      <span class="kb-cmd-sp"></span>
      <span class="kb-mut"><i style="display:inline-block;width:12px;height:12px;border-radius:50%;background:#16a34a;vertical-align:middle"></i> تخلیه شده · <i style="display:inline-block;width:12px;height:12px;border-radius:50%;background:#eab308;vertical-align:middle"></i> مسترد · <i style="display:inline-block;width:12px;height:12px;border-radius:50%;background:#dc2626;vertical-align:middle"></i> تخلیه نشده (امروز)</span>
      <label class="kb-mut"><input type="checkbox" id="kbMapColor" checked style="height:auto;width:auto"> حلقه‌ی رنگی پلیگون دور هر کارتن</label>
    </div>
    <div id="kbBigMap"></div>
  </div>

  <!-- آمار -->
  <div class="kb-stats">
    <a class="kb-stat" href="<?php echo esc_url($base); ?>" style="--c:#2563eb"><small>کل کارتن‌ها</small><b><?php echo number_format_i18n($st->total); ?></b></a>
    <a class="kb-stat" href="<?php echo esc_url(add_query_arg('only', 'nopoly', $base)); ?>" style="--c:#7c3aed"><small>بدون پلیگون</small><b><?php echo number_format_i18n($st->total - $st->with_poly); ?></b></a>
    <a class="kb-stat" href="<?php echo esc_url(add_query_arg('only', 'nogeo', $base)); ?>" style="--c:#d97706"><small>بدون مختصات</small><b><?php echo number_format_i18n($st->no_geo); ?></b></a>
  </div>

  <!-- فیلتر -->
  <form method="get" class="kb-card kb-filter">
    <input type="hidden" name="page" value="karton-plus">
    <input class="kb-search" type="search" name="s" value="<?php echo esc_attr($f_s); ?>" placeholder="جستجو در همه‌چیز: کد، نام مجتمع، کد پسماند، آدرس، رابط، تلفن، راننده، پلیگون…">
    <select name="area">
      <option value="">همه مناطق</option>
      <?php foreach ($areas as $a) : ?><option value="<?php echo esc_attr($a); ?>" <?php selected($f_area, $a); ?>><?php echo esc_html($a); ?></option><?php endforeach; ?>
    </select>
    <select name="poly">
      <option value="">همه پلیگون‌ها</option>
      <option value="none" <?php selected($f_poly, 'none'); ?>>بدون پلیگون</option>
      <?php foreach (kp_ui_polys() as $pn => $pp) : ?><option value="<?php echo (int) $pn; ?>" <?php selected($f_poly, (string) $pn); ?>><?php echo esc_html(kp_ui_poly_label($pn)); ?></option><?php endforeach; ?>
    </select>
    <select name="day">
      <option value="">همه روزها</option>
      <?php foreach ($days as $d) : ?><option value="<?php echo esc_attr($d); ?>" <?php selected($f_day, $d); ?>><?php echo esc_html($d); ?></option><?php endforeach; ?>
    </select>
    <?php if ($f_only) : ?><input type="hidden" name="only" value="<?php echo esc_attr($f_only); ?>"><?php endif; ?>
    <button class="kb-btn pri" type="submit">اعمال</button>
    <?php if ($has_filter) : ?><a class="kb-btn" href="<?php echo esc_url($base); ?>">پاک‌کردن</a><?php endif; ?>
  </form>

  <!-- جدول -->
  <div class="kb-card kb-tablecard">
    <div class="kb-tablehead">
      <b><?php echo number_format_i18n($total); ?> کارتن<?php echo $has_filter ? ' (فیلترشده)' : ''; ?></b>
      <span class="noprint" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
        <label style="display:flex;align-items:center;gap:5px;font-weight:700;cursor:pointer"><input type="checkbox" id="kbSelAll" onchange="kbSelAll(this.checked)"> انتخاب همه‌ی این صفحه</label>
        <button class="kb-btn" type="button" onclick="kbQrBatch('sel')">چاپ QR انتخاب‌شده‌ها (۸ تا در A4)</button>
        <button class="kb-btn" type="button" onclick="kbQrBatch('all')">چاپ QR همه‌ی نتیجه (<?php echo number_format_i18n(count($kp_qr_all)); ?>)</button>
        <span>صفحه <?php echo number_format_i18n($paged); ?> از <?php echo number_format_i18n($pages); ?></span>
      </span>
    </div>
    <script>window.KP_QR_ALL = <?php echo wp_json_encode(array_map(function ($x) { return [(string) $x->id_code, (string) $x->phone, $x->polygon_number ? kp_poly_text($x->polygon_number) : '', kp_qr_url($x->id_code, $x->phone, $x->polygon_number)]; }, (array) $kp_qr_all)); ?>; window.KP_QR_BASE = <?php echo wp_json_encode(home_url('/pagestuts/?idbox=')); ?>;</script>
    <div class="kb-scroll">
    <table class="kb-table">
      <thead>
        <tr>
          <th>کد</th><th>مجتمع</th><th>منطقه</th><th>واحد</th><th>پلیگون</th><th>روز تخلیه</th>
          <th>آدرس</th><th>موقعیت</th><th class="kb-act-h">عملیات</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$rows) : ?>
        <tr><td colspan="10" class="kb-empty">موردی پیدا نشد.</td></tr>
      <?php endif; ?>
      <?php
      /* یک‌جا کش عکس‌های این صفحه را پر کن تا برای هر ردیف کوئری جدا نزند */
      $__pids = array_values(array_filter(array_map(function ($x) { return (int) $x->photo_id; }, (array) $rows)));
      if ($__pids && function_exists('_prime_post_caches')) _prime_post_caches($__pids, false, true);
      foreach ($rows as $r) :
          $url = kp_qr_url($r->id_code, $r->phone, $r->polygon_number);
          $geo = trim((string) $r->location);
      ?>
        <tr ondblclick="kbEditRow(this.querySelector('[data-row]'))">
          <td><label style="display:flex;align-items:center;gap:6px"><input type="checkbox" class="kb-sel" value="<?php echo esc_attr($r->id_code); ?>" data-waste="<?php echo esc_attr($r->phone); ?>" data-poly="<?php echo esc_attr($r->polygon_number ? kp_poly_text($r->polygon_number) : ''); ?>" data-url="<?php echo esc_attr($url); ?>"><span class="kb-code"><?php echo esc_html($r->id_code); ?></span></label></td>
          <td>
            <?php if (!empty($r->photo_id) && ($pu = kp_photo_url($r->photo_id, 'thumbnail'))) : ?><a href="<?php echo esc_url(kp_photo_url($r->photo_id, 'full')); ?>" target="_blank" rel="noopener"><img src="<?php echo esc_url($pu); ?>" alt="" loading="lazy" style="width:54px;height:54px;object-fit:cover;border-radius:8px;border:1px solid #e2e8f0;float:right;margin-left:8px"></a><?php endif; ?>
            <b><?php echo esc_html($r->apartment_name ?: '—'); ?></b>
            <?php if ($r->phone) : ?><div class="kb-mut">کد پسماند: <?php echo esc_html($r->phone); ?></div><?php endif; ?>
            <?php if (!empty($r->trainer_name)) : ?><div class="kb-mut">آموزشگر: <?php echo esc_html($r->trainer_name . ($r->trainer_phone ? ' — ' . $r->trainer_phone : '')); ?></div><?php endif; ?>
          </td>
          <td><?php echo esc_html($r->area); ?><div class="kb-mut">شماره پلیگون <?php echo esc_html($r->district_number); ?></div></td>
          <td><?php echo esc_html($r->units_count); ?></td>
          <td><?php echo kp_ui_poly_badge($r->polygon_number);
            if($r->polygon_number && !empty($kp_poly_team[(int)$r->polygon_number])){ echo '<div class="kb-mut" style="margin-top:4px">'.esc_html($kp_poly_team[(int)$r->polygon_number]).'</div>'; } ?></td>
          <td><?php echo $r->collection_day ? '<span class="kb-badge" style="--c:#0891b2">' . esc_html($r->collection_day) . '</span>' : '<span class="kb-mut">—</span>'; ?></td>
          <td class="kb-addr" title="<?php echo esc_attr($r->address); ?>"><?php echo esc_html($r->address); ?></td>
          <td>
            <?php if ($geo !== '') : $pp = explode(',', str_replace(' ', '', $geo)); $la = $pp[0]; $lo = isset($pp[1]) ? $pp[1] : ''; ?>
              <a class="kb-geo" href="#kbMapPanel" onclick="kbShowOnMap(<?php echo (int) $r->id_code; ?>, <?php echo (float) $la; ?>, <?php echo (float) $lo; ?>); return false;">📍 نمایش روی نقشه</a>
            <?php else : ?><span class="kb-warn">ندارد</span><?php endif; ?>
          </td>
          <td class="kb-actions">
            <button class="kb-ic" type="button" title="ویرایش سریع" data-row="<?php $__c = isset($kp_ct[(int) $r->id_code]) ? $kp_ct[(int) $r->id_code] : null; echo esc_attr(wp_json_encode(array_merge((array) $r, ['ct_name' => $__c ? $__c->contact_name : '', 'ct_phone' => $__c ? $__c->contact_phone : '', 'ct_floor' => $__c ? $__c->floor_number : '', 'ct_unit' => $__c ? $__c->unit_number : '', 'ct_desc' => $__c ? $__c->description : '', 'photo_url' => kp_photo_url($r->photo_id, 'medium')]), JSON_UNESCAPED_UNICODE)); ?>" onclick="kbEditRow(this)">✏️ ویرایش</button>
            <button class="kb-ic" type="button" title="QR" data-code="<?php echo esc_attr($r->id_code); ?>" data-url="<?php echo esc_attr($url); ?>" data-name="<?php echo esc_attr($r->apartment_name); ?>" data-waste="<?php echo esc_attr($r->phone); ?>" data-poly="<?php echo esc_attr($r->polygon_number ? kp_poly_text($r->polygon_number) : ''); ?>" onclick="kbQr(this)">▦ QR</button>
            <button class="kb-ic danger" type="button" title="حذف" onclick="kbDel(<?php echo (int) $r->id; ?>, '<?php echo esc_js($r->id_code); ?>')">🗑</button>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>

    <?php if ($pages > 1) :
        $link = function ($n) use ($base, $keep) { return esc_url(add_query_arg(array_merge($keep, ['paged' => $n]), $base)); };
        $s = max(1, $paged - 3); $e = min($pages, $paged + 3);
    ?>
    <div class="kb-pager">
      <?php if ($paged > 1) : ?><a href="<?php echo $link($paged - 1); ?>">‹ قبلی</a><?php endif; ?>
      <?php if ($s > 1) : ?><a href="<?php echo $link(1); ?>">1</a><?php if ($s > 2) echo '<span>…</span>'; endif; ?>
      <?php for ($i = $s; $i <= $e; $i++) : ?><a class="<?php echo $i === $paged ? 'on' : ''; ?>" href="<?php echo $link($i); ?>"><?php echo $i; ?></a><?php endfor; ?>
      <?php if ($e < $pages) : if ($e < $pages - 1) echo '<span>…</span>'; ?><a href="<?php echo $link($pages); ?>"><?php echo $pages; ?></a><?php endif; ?>
      <?php if ($paged < $pages) : ?><a href="<?php echo $link($paged + 1); ?>">بعدی ›</a><?php endif; ?>
    </div>
    <?php endif; ?>
  </div>

  <!-- مودال افزودن -->
  <div class="kb-modal" id="kbAdd">
    <div class="kb-dialog">
      <div class="kb-dh"><b>افزودن کارتن‌پلاست</b><button type="button" class="kb-x" onclick="kbClose('kbAdd')">×</button></div>
      <form method="post" enctype="multipart/form-data">
        <?php kp_bin_fields(null, 'Add'); ?>
        <div class="kb-df"><button class="kb-btn pri" name="kp_add">ثبت کارتن</button><button class="kb-btn" type="button" onclick="kbClose('kbAdd')">انصراف</button></div>
      </form>
    </div>
  </div>

  <!-- مودال ویرایش (بدون بارگذاری مجدد صفحه) -->
  <div class="kb-modal" id="kbEdit">
    <div class="kb-dialog">
      <div class="kb-dh"><b>ویرایش کارتن <span id="kbEditCode"></span></b><button type="button" class="kb-x" onclick="kbClose('kbEdit')">×</button></div>
      <form method="post" id="kbEditForm" enctype="multipart/form-data">
        <input type="hidden" name="id" id="kbEditId">
        <?php kp_bin_fields(null, 'Edit'); ?>
        <div class="kb-df">
          <button class="kb-btn pri" name="kp_update">ذخیره تغییرات</button>
          <button class="kb-btn" type="button" onclick="kbClose('kbEdit')">انصراف</button>
        </div>
      </form>
    </div>
  </div>

  <!-- مودال منبع نقشه -->
  <?php $kt = kp_tile_config(); ?>
  <div class="kb-modal" id="kbTiles">
    <div class="kb-dialog kb-small">
      <div class="kb-dh"><b>منبع نقشه‌ی زمینه</b><button type="button" class="kb-x" onclick="kbClose('kbTiles')">×</button></div>
      <p class="kb-mut" style="line-height:1.9">همه‌ی بخش‌های سیستم روی سرور خودتان کار می‌کنند؛ فقط تصویر پس‌زمینه‌ی نقشه از بیرون می‌آید. اگر اینترنت بین‌الملل قطع است یکی از حالت‌های پایین را انتخاب کنید.</p>
      <form method="post">
        <label style="flex-direction:row;align-items:center;gap:8px;font-size:14px;color:var(--ink);margin:8px 0"><input type="radio" name="kp_tile_mode" value="osm" <?php checked($kt['mode'], 'osm'); ?> style="width:auto;height:auto"> OpenStreetMap (نیازمند اینترنت)</label>
        <label style="flex-direction:row;align-items:center;gap:8px;font-size:14px;color:var(--ink);margin:8px 0"><input type="radio" name="kp_tile_mode" value="custom" <?php checked($kt['mode'], 'custom'); ?> style="width:auto;height:auto"> سرور کاشی نقشه‌ی داخلی (آدرس دلخواه)</label>
        <input type="text" name="kp_tile_url" dir="ltr" placeholder="https://tiles.example.ir/{z}/{x}/{y}.png" value="<?php echo esc_attr($kt['url']); ?>">
        <label style="flex-direction:row;align-items:center;gap:8px;font-size:14px;color:var(--ink);margin:12px 0 4px"><input type="radio" name="kp_tile_mode" value="none" <?php checked($kt['mode'], 'none'); ?> style="width:auto;height:auto"> بدون نقشه‌ی زمینه (کاملاً آفلاین؛ فقط کارتن‌ها و پلیگون‌ها)</label>
        <div class="kb-mut" style="margin-top:8px">اگر نقشه‌ی زمینه بالا نیاید، سیستم خودکار به حالت آفلاین می‌رود.</div>
        <div class="kb-df"><button class="kb-btn pri" name="kp_save_tiles" value="1">ذخیره</button><button type="button" class="kb-btn" onclick="kbClose('kbTiles')">انصراف</button></div>
      </form>
    </div>
  </div>

  <!-- مودال QR -->
  <div class="kb-modal" id="kbQr">
    <div class="kb-dialog kb-small" style="text-align:center">
      <div class="kb-dh"><b id="qrTitle">QR</b><button type="button" class="kb-x" onclick="kbClose('kbQr')">×</button></div>
      <img id="qrImg" alt="QR" width="260" height="260" style="margin:10px auto;display:block">
      <div id="qrWaste" style="text-align:center;font-size:30px;font-weight:900;color:#0f172a;margin-bottom:6px"></div>
      <div class="kb-mut" id="qrUrl" style="word-break:break-all;direction:ltr;font-size:11px;margin-bottom:12px"></div>
      <div class="kb-df" style="justify-content:center">
        <button class="kb-btn pri" type="button" onclick="kbQrPrint()">🖨 چاپ</button>
        <button class="kb-btn" type="button" onclick="kbQrCopy()">کپی لینک</button>
      </div>
    </div>
  </div>

  <!-- مودال حذف -->
  <div class="kb-modal" id="kbDel">
    <div class="kb-dialog kb-small" style="text-align:center">
      <div class="kb-dh"><b>حذف کارتن <span id="delCode"></span></b><button type="button" class="kb-x" onclick="kbClose('kbDel')">×</button></div>
      <p class="kb-mut">این عمل قابل بازگشت نیست. رمز حذف را وارد کنید.</p>
      <form method="post">
        <input type="hidden" name="kp_del_id" id="del_id">
        <input type="password" name="pass" placeholder="رمز حذف" style="text-align:center;margin-bottom:12px">
        <div class="kb-df" style="justify-content:center">
          <button class="kb-btn danger" name="kp_delete_btn">تأیید حذف</button>
          <button class="kb-btn" type="button" onclick="kbClose('kbDel')">انصراف</button>
        </div>
      </form>
    </div>
  </div>

</div>

<style>
#kpb{--line:#e6eaf2;--ink:#172033;--mut:#6b7a90;--pri:#2563eb;font-family:Vazirmatn,Tahoma,sans-serif;color:var(--ink);margin:18px 20px 40px 8px;font-size:15px}
#kpb *{box-sizing:border-box}
#kpb .kb-head{background:linear-gradient(135deg,#0f172a,#1e3a8a);color:#fff;border-radius:18px;padding:20px 24px;display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:16px}
#kpb .kb-title{font-size:26px;font-weight:800}
#kpb .kb-sub{opacity:.7;margin-top:5px}
#kpb .kb-head-actions{display:flex;gap:14px;align-items:center;flex-wrap:wrap}
#kpb .kb-auto{margin:0}
#kpb .kb-switch{display:flex;align-items:center;gap:8px;cursor:pointer;font-size:14px;color:#e2e8f0}
#kpb .kb-switch input{display:none}
#kpb .kb-slider{width:38px;height:22px;background:#475569;border-radius:99px;position:relative;transition:.2s;flex-shrink:0}
#kpb .kb-slider:after{content:"";position:absolute;top:3px;right:3px;width:16px;height:16px;background:#fff;border-radius:50%;transition:.2s}
#kpb .kb-switch input:checked+.kb-slider{background:#16a34a}
#kpb .kb-switch input:checked+.kb-slider:after{right:19px}
#kpb .kb-flash{padding:11px 16px;border-radius:12px;margin-bottom:14px;font-weight:700}
#kpb .kb-flash.ok{background:#dcfce7;color:#166534;border:1px solid #bbf7d0}
#kpb .kb-flash.err{background:#fee2e2;color:#991b1b;border:1px solid #fecaca}
#kpb .kb-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin-bottom:14px}
#kpb .kb-stat{background:#fff;border:1px solid var(--line);border-top:4px solid var(--c);border-radius:14px;padding:12px 16px;text-decoration:none;color:var(--ink);transition:.15s}
#kpb .kb-stat:hover{box-shadow:0 6px 18px rgba(15,23,42,.08);transform:translateY(-1px)}
#kpb .kb-stat small{display:block;color:var(--mut);margin-bottom:3px}
#kpb .kb-stat b{font-size:28px;font-weight:800}
#kpb .kb-card{background:#fff;border:1px solid var(--line);border-radius:16px;margin-bottom:14px;box-shadow:0 2px 10px rgba(15,23,42,.04)}
#kpb .kb-filter{display:flex;gap:10px;flex-wrap:wrap;padding:12px;align-items:center}
#kpb .kb-search{flex:1 1 280px}
#kpb input:not([type=checkbox]),#kpb select,#kpb textarea{height:46px;border:1px solid var(--line);border-radius:10px;padding:0 12px;background:#f8fafc;font:inherit;font-size:15px;color:var(--ink);width:100%;box-shadow:none}
#kpb .kb-filter select,#kpb .kb-filter input{width:auto}
#kpb .kb-filter .kb-search{width:auto}
#kpb textarea{height:auto;padding:10px 12px}
#kpb input:focus,#kpb select:focus,#kpb textarea:focus{outline:2px solid #bfdbfe;border-color:var(--pri)}
#kpb .kb-btn{display:inline-block;border:1px solid var(--line);background:#fff;border-radius:10px;padding:9px 18px;cursor:pointer;font:inherit;font-size:15px;color:var(--ink);text-decoration:none}
#kpb .kb-btn.pri{background:var(--pri);border-color:var(--pri);color:#fff;font-weight:700}
#kpb .kb-btn.pri:hover{background:#1d4ed8}
#kpb .kb-btn.danger{background:#dc2626;border-color:#dc2626;color:#fff}
#kpb .kb-tablecard{overflow:hidden}
#kpb .kb-tablehead{display:flex;justify-content:space-between;padding:12px 16px;border-bottom:1px solid var(--line);color:var(--mut)}
#kpb .kb-tablehead b{color:var(--ink)}
#kpb .kb-scroll{overflow-x:auto}
#kpb .kb-table{width:100%;border-collapse:collapse}
#kpb .kb-table th{background:#f8fafc;color:var(--mut);font-size:13px;font-weight:700;padding:11px 12px;text-align:right;white-space:nowrap;border-bottom:1px solid var(--line)}
#kpb .kb-table td{padding:12px;border-bottom:1px solid #f0f2f6;vertical-align:middle}
#kpb .kb-table tr:hover td{background:#fafcff}
#kpb .kb-code{background:#eef2ff;color:#3730a3;font-weight:800;padding:4px 9px;border-radius:8px;display:inline-block}
#kpb .kb-mut{color:var(--mut);font-size:13px;margin-top:2px}
#kpb .kb-badge{display:inline-block;background:color-mix(in srgb,var(--c) 14%,#fff);color:var(--c);padding:3px 10px;border-radius:99px;font-size:13px;font-weight:700;white-space:nowrap}
#kpb .kb-bar{height:6px;width:70px;background:#e8edf5;border-radius:6px;overflow:hidden;margin-bottom:3px}
#kpb .kb-bar i{display:block;height:100%}
#kpb .kb-addr{max-width:240px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
#kpb .kb-geo{color:var(--pri);text-decoration:none;white-space:nowrap}
#kpb .kb-warn{color:#d97706;font-size:13px;background:#fef3c7;padding:3px 8px;border-radius:8px}
#kpb .kb-actions{white-space:nowrap}
#kpb .kb-act-h{text-align:left}
#kpb .kb-ic{display:inline-block;border:1px solid var(--line);background:#fff;border-radius:9px;padding:6px 11px;cursor:pointer;font:inherit;font-size:14px;color:var(--ink);text-decoration:none;margin-left:4px}
#kpb .kb-ic:hover{border-color:var(--pri);color:var(--pri)}
#kpb .kb-ic.danger:hover{border-color:#dc2626;color:#dc2626;background:#fef2f2}
#kpb .kb-empty{text-align:center;color:var(--mut);padding:40px!important}
#kpb .kb-pager{display:flex;gap:5px;justify-content:center;padding:14px;flex-wrap:wrap}
#kpb .kb-pager a,#kpb .kb-pager span{min-width:36px;height:36px;display:inline-flex;align-items:center;justify-content:center;border:1px solid var(--line);border-radius:9px;text-decoration:none;color:var(--ink);padding:0 10px;background:#fff}
#kpb .kb-pager span{border:0;background:none}
#kpb .kb-pager a.on{background:var(--pri);border-color:var(--pri);color:#fff}
#kpb .kb-modal{display:none;position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:100000;align-items:flex-start;justify-content:center;overflow:auto;padding:30px 12px}
#kpb .kb-modal.open{display:flex}
#kpb .kb-dialog{background:#fff;border-radius:18px;width:min(820px,100%);padding:20px 22px;box-shadow:0 30px 80px rgba(0,0,0,.3);max-height:calc(100vh - 60px);overflow-y:scroll;overscroll-behavior:contain;scrollbar-width:auto;scrollbar-color:#94a3b8 #e2e8f0}
#kpb .kb-dialog::-webkit-scrollbar{width:12px}
#kpb .kb-dialog::-webkit-scrollbar-track{background:#e2e8f0;border-radius:8px}
#kpb .kb-dialog::-webkit-scrollbar-thumb{background:#94a3b8;border-radius:8px;border:2px solid #e2e8f0}
#kpb .kb-dh{position:sticky;top:-20px;background:#fff;z-index:5;padding:6px 0}
#kpb .kb-dialog.kb-small{width:min(420px,100%)}
#kpb .kb-dh{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;font-size:18px}
#kpb .kb-x{border:0;background:#f1f5f9;border-radius:9px;width:34px;height:34px;font-size:26px;cursor:pointer;text-decoration:none;color:var(--ink);display:inline-flex;align-items:center;justify-content:center}
#kpb .kb-sec{font-weight:800;margin:16px 0 8px;color:#1e3a8a}
#kpb .kb-sec small{font-weight:400;color:var(--mut)}
#kpb .kb-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}
#kpb .kb-dialog label{display:flex;flex-direction:column;gap:5px;font-size:13px;color:var(--mut)}
#kpb .kb-full{margin-top:10px}
#kpb .leaflet-control-zoom{border:0!important;box-shadow:0 2px 10px rgba(0,0,0,.3)!important;border-radius:12px!important;overflow:hidden}#kpb .leaflet-control-zoom a{width:40px!important;height:40px!important;line-height:40px!important;font-size:24px!important;font-weight:800!important;color:#0f172a!important}#kpb .leaflet-control-zoom a:hover{background:#e0f2fe!important}
#kpb .kb-map{height:280px;border-radius:12px;margin-bottom:8px;z-index:1}
#kpb .kb-df{display:flex;gap:8px;margin-top:16px;flex-wrap:wrap}
#kpb .kb-note{background:#f1f5f9;border-radius:10px;padding:9px 12px;margin-bottom:6px}
@media(max-width:800px){#kpb .kb-grid{grid-template-columns:1fr 1fr}#kpb{margin-right:8px}}
@media(max-width:520px){#kpb .kb-grid{grid-template-columns:1fr}}
#kpb .kb-add{display:inline-flex;align-items:center;gap:8px;background:linear-gradient(135deg,#ef4444,#b91c1c);color:#fff;border:0;border-radius:14px;padding:13px 26px;font:inherit;font-size:17px;font-weight:800;cursor:pointer;box-shadow:0 6px 18px rgba(185,28,28,.35);white-space:nowrap}
#kpb .kb-add:hover{filter:brightness(1.08)}
#kpb .kb-cmd{display:flex;gap:12px;align-items:center;flex-wrap:wrap;margin-bottom:14px}
#kpb .kb-cmd-sp{flex:1}
#kpb .kb-btn{padding:11px 20px}
#kpb .kb-hint{color:#cbd5e1;font-size:12px;max-width:340px;margin-top:6px;line-height:1.7}
#kpb .kb-table td{font-size:15px;padding:14px 12px}
#kpb .kb-ic{padding:8px 13px;font-size:14px}
#kpb .kb-maptop{display:flex;gap:14px;align-items:center;padding:12px 16px;border-bottom:1px solid var(--line);flex-wrap:wrap}
#kpb #kbBigMap{height:480px;border-radius:0 0 16px 16px;z-index:1}
#kpb .kb-table tbody tr{cursor:default}
</style>

<script>
(function(){
const $ = id => document.getElementById(id);
const maps = {}, markers = {};
const KB_NONCE = '<?php echo esc_js(wp_create_nonce('kp_bins')); ?>';
window.kbPickerSet = function(suffix, loc){
  const map=maps[suffix], mk=markers[suffix]; if(!map||!mk) return;
  const m=(loc||'').split(','); if(m.length>=2 && parseFloat(m[0]) && parseFloat(m[1])){ const ll=[parseFloat(m[0]),parseFloat(m[1])]; mk.setLatLng(ll); map.setView(ll,16); }
  map.invalidateSize();
};

function initPicker(suffix){
  const el = $('kbMap'+suffix), inp = $('kbLoc'+suffix);
  if(!el || typeof L === 'undefined'){ return; }
  if(maps[suffix]){ setTimeout(()=>maps[suffix].invalidateSize(),50); return; }
  let lat = 34.4279, lng = 49.688, zoom = 6, has = false;
  const m = (inp.value||'').split(',');
  if(m.length>=2 && parseFloat(m[0]) && parseFloat(m[1])){ lat=parseFloat(m[0]); lng=parseFloat(m[1]); zoom=16; has=true; }
  const map = L.map(el,{zoomControl:true,scrollWheelZoom:true,doubleClickZoom:true,boxZoom:true,touchZoom:true,zoomSnap:0.5,wheelPxPerZoomLevel:80,maxZoom:19}).setView([lat,lng],zoom);
  L.control.scale({imperial:false}).addTo(map);
  kpAddTiles(map);
  const marker = L.marker([lat,lng],{draggable:true}).addTo(map);
  const set = p => { inp.value = p.lat.toFixed(6)+','+p.lng.toFixed(6); };
  map.on('click',e=>{ marker.setLatLng(e.latlng); set(e.latlng); });
  marker.on('dragend',()=>set(marker.getLatLng()));
  maps[suffix]=map; markers[suffix]=marker;
  setTimeout(()=>map.invalidateSize(),80);
}

window.kbOpen = function(id){
  $(id).classList.add('open');
  if(id==='kbAdd'||id==='kbEdit') initPicker(id==='kbAdd'?'Add':'Edit');
};
window.kbClose = function(id){ $(id).classList.remove('open'); };

window.kbDel = function(id, code){
  $('del_id').value = id; $('delCode').textContent = code; kbOpen('kbDel');
};

let qrUrl = '', qrCode = '', qrWaste = '', qrPoly = '';
window.kbQr = function(btn){
  qrUrl = btn.dataset.url; qrCode = btn.dataset.code; qrWaste = btn.dataset.waste || ''; qrPoly = btn.dataset.poly || '';
  $('qrTitle').textContent = 'QR کارتن ' + qrCode + (btn.dataset.name ? ' — ' + btn.dataset.name : '');
  try{ const q = qrcode(0,'M'); q.addData(qrUrl); q.make(); $('qrImg').src = q.createDataURL(10,4); }catch(e){ $('qrImg').removeAttribute('src'); }
  $('qrUrl').textContent = qrUrl;
  const w = $('qrWaste'); if(w) w.textContent = (qrWaste ? ('کد پسماند: ' + qrWaste) : '') + (qrPoly ? ('   |   شماره پلیگون: ' + qrPoly) : '');
  kbOpen('kbQr');
};
window.kbQrCopy = function(){
  if(navigator.clipboard){ navigator.clipboard.writeText(qrUrl).then(()=>alert('لینک کپی شد')); }
  else { prompt('لینک:', qrUrl); }
};

window.kbSelAll = function(on){ document.querySelectorAll('.kb-sel').forEach(c => c.checked = on); };
window.kbQrBatch = function(mode){
  let items = [];
  if(mode === 'sel'){
    document.querySelectorAll('.kb-sel:checked').forEach(c => items.push([c.value, c.dataset.waste || '', c.dataset.poly || '', c.dataset.url || (window.KP_QR_BASE + c.value)]));
    if(!items.length){ alert('اول کارتن‌ها را تیک بزنید، یا «چاپ QR همه‌ی نتیجه» را بزنید.'); return; }
  } else {
    items = (window.KP_QR_ALL || []).slice();
    if(!items.length){ alert('کارتنی برای چاپ نیست.'); return; }
    if(items.length > 200 && !confirm(items.length + ' QR چاپ می‌شود (حدود ' + Math.ceil(items.length/8) + ' برگ A4). ادامه بدهم؟')) return;
  }
  const esc = s => String(s).replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
  let cells = '';
  try{
    items.forEach(it => {
      const q = qrcode(0,'M'); q.addData(it[3] || (window.KP_QR_BASE + it[0])); q.make();
      const label = it[1] ? 'کد پسماند' : 'کد کارتن';
      const val = it[1] || it[0];
      cells += '<div class="c"><img src="'+q.createDataURL(6,2)+'"><div class="t"><div class="l" style="margin-top:0">'+label+'</div><div class="v">'+esc(val)+'</div>'+(it[2]?'<div class="l">شماره پلیگون</div><div class="v2">'+esc(it[2])+'</div>':'')+'</div></div>';
    });
  }catch(e){ alert('ساخت QR ناموفق بود.'); return; }
  const css = '@page{size:A4;margin:0}*{box-sizing:border-box}html,body{margin:0;padding:0;font-family:Tahoma,sans-serif;direction:rtl}'
    + '.p{width:210mm;height:296mm;padding:7mm 6mm;display:grid;grid-template-columns:repeat(2,99mm);grid-template-rows:repeat(4,70.5mm);justify-content:center;align-content:center;overflow:hidden;page-break-after:always;break-after:page}'
    + '.p:last-child{page-break-after:auto;break-after:auto}'
    + '.c{width:99mm;height:70.5mm;border:.3mm dashed #999;display:flex;flex-direction:row;align-items:center;justify-content:center;gap:2mm;padding:2.5mm;overflow:hidden}'
    + '.c img{width:40mm;height:40mm;flex:none}.t{flex:1;min-width:0;text-align:center}'
    + '.l{font-size:18pt;font-weight:800;color:#111;margin-top:3mm}.v{font-size:28pt;font-weight:900;line-height:1.1;color:#000;white-space:nowrap}.v2{font-size:26pt;font-weight:900;line-height:1.1;color:#000;white-space:nowrap}';
  let pages = '';
  for(let i=0;i<items.length;i+=8){
    const chunk = cells.split('<div class="c">').slice(1).slice(i,i+8).map(x=>'<div class="c">'+x).join('');
    pages += '<div class="p">'+chunk+'</div>';
  }
  let f = document.getElementById('kbQrFrame');
  if(!f){ f = document.createElement('iframe'); f.id = 'kbQrFrame'; f.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0'; document.body.appendChild(f); }
  const d = f.contentWindow.document;
  d.open(); d.write('<html dir="rtl"><head><meta charset="utf-8"><style>'+css+'</style></head><body>'+pages+'</body></html>'); d.close();
  setTimeout(() => { f.contentWindow.focus(); f.contentWindow.print(); }, 400);
};
window.kbQrPrint = function(){
  /* چاپ داخل همین صفحه (بدون باز شدن پنجره‌ی جدید) */
  let f = document.getElementById('kbQrFrame');
  if(!f){ f = document.createElement('iframe'); f.id = 'kbQrFrame'; f.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0'; document.body.appendChild(f); }
  const esc = s => String(s).replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
  const d = f.contentWindow.document;
  d.open(); d.write('<html dir="rtl"><body style="font-family:Tahoma;text-align:center;margin:30px"><img src="'+$('qrImg').src+'" width="380" height="380">'+(qrWaste?'<div style="font-size:30px;font-weight:800;margin-top:16px;color:#111">کد پسماند</div><div style="font-size:64px;font-weight:900;line-height:1.2;letter-spacing:2px;color:#000">'+esc(qrWaste)+'</div>':'')+(qrPoly?'<div style="font-size:30px;font-weight:800;margin-top:14px;color:#111">شماره پلیگون</div><div style="font-size:56px;font-weight:900;line-height:1.2;color:#000">'+esc(qrPoly)+'</div>':'')+'</body></html>'); d.close();
  const img = d.querySelector('img'); const go = () => { f.contentWindow.focus(); f.contentWindow.print(); };
  if(img && !img.complete) img.onload = go; else setTimeout(go, 100);
};


/* ---- ویرایش فوری از روی داده‌ی همان ردیف ---- */
window.kbEditRow = function(btn){
  if(!btn) return;
  let r; try{ r = JSON.parse(btn.dataset.row); }catch(e){ return; }
  const f = $('kbEditForm');
  $('kbEditId').value = r.id;
  $('kbEditCode').textContent = r.id_code;
  ['apartment_name','phone','plaque','area','district_number','postal_code','floors_count','total_units','units_count','collection_day','polygon_number','address','trainer_name','trainer_phone','ct_name','ct_phone','ct_floor','ct_unit','ct_desc'].forEach(k=>{
    const el = f.elements[k]; if(el) el.value = (r[k]===null||r[k]===undefined) ? '' : r[k];
  });
  $('kbLocEdit').value = r.location || '';
  { const box = f.querySelector('.kb-photo-cur'); if(box){ const im = box.querySelector('img'); if(r.photo_url){ im.src = r.photo_url; box.style.display = ''; } else { im.removeAttribute('src'); box.style.display = 'none'; } const rm = box.querySelector('input[name=remove_photo]'); if(rm) rm.checked = false; const fi = f.querySelector('input[name=bin_photo]'); if(fi) fi.value = ''; } }
  kbOpen('kbEdit');
  setTimeout(()=>{ if(window.kbPickerSet) window.kbPickerSet('Edit', r.location); }, 120);
};

/* ---- نقشه‌ی بازشو ---- */
let bigMap=null, bigLayer=null, bigData=null, polyLayer=null; const bigMarkers={};
const escH = x => String(x==null?'':x).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const ST_FILL={done:'#16a34a',ret:'#eab308',not:'#dc2626'}, ST_R={done:9,ret:7.5,not:6};
const polyPal=['#2563eb','#7c3aed','#db2777','#ea580c','#0891b2','#16a34a','#ca8a04','#475569'];
window.kbToggleMap = function(force){
  const p=$('kbMapPanel'); const open = (typeof force==='boolean') ? force : p.style.display==='none';
  p.style.display = open ? 'block' : 'none';
  $('kbMapArrow').textContent = open ? '▴' : '▾';
  try{ localStorage.setItem('kbMapOpen', open?'1':'0'); }catch(e){}
  if(open) loadBigMap();
};
function loadBigMap(){
  if(typeof L==='undefined'){ $('kbMapInfo').textContent='کتابخانه‌ی نقشه بارگذاری نشد'; return; }
  if(!bigMap){
    bigMap = L.map('kbBigMap',{preferCanvas:true,zoomControl:true,scrollWheelZoom:true,doubleClickZoom:true,boxZoom:true,zoomSnap:0.5,wheelPxPerZoomLevel:80,maxZoom:19}).setView([34.64,50.88],12);
    kpAddTiles(bigMap);
    L.control.scale({imperial:false}).addTo(bigMap);
    bigLayer = L.layerGroup().addTo(bigMap); polyLayer = L.layerGroup().addTo(bigMap);
    $('kbMapColor').addEventListener('change',paintBig);
  }
  setTimeout(()=>bigMap.invalidateSize(),60);
  if(bigData){ paintBig(); return; }
  const fd = new FormData(); fd.append('action','kp_bins_geo'); fd.append('nonce', KB_NONCE);
  fetch(ajaxurl,{method:'POST',body:fd,credentials:'same-origin'}).then(r=>r.json()).then(r=>{
    if(!r.success){ $('kbMapInfo').textContent='خطا در دریافت اطلاعات'; return; }
    bigData=r.data; paintBig(true);
  }).catch(()=>{ $('kbMapInfo').textContent='خطا در ارتباط'; });
}
function paintBig(fit){
  bigLayer.clearLayers(); polyLayer.clearLayers();
  const byPoly = $('kbMapColor').checked, pts=[];
  (bigData.regions||[]).forEach(g=>{
    const c = g.color || polyPal[g.number%8];
    L.polygon(g.points,{color:c,weight:2,fillOpacity:.07}).addTo(polyLayer).bindTooltip(escH('پلیگون '+(g.name?g.name+'-':'')+g.number),{sticky:true});
  });
  bigData.boxes.forEach(b=>{
    const fill = ST_FILL[b.st] || ST_FILL.not, rad = ST_R[b.st] || 6;
    const ring = byPoly && b.polygon ? polyPal[b.polygon%8] : '#fff';
    const m = bigMarkers[b.id] = L.circleMarker([b.lat,b.lng],{radius:rad,color:ring,weight:byPoly&&b.polygon?3.5:1.5,fillColor:fill,fillOpacity:.95}).addTo(bigLayer);
    m._kbBase = {radius:rad,color:ring,weight:byPoly&&b.polygon?3.5:1.5};
    m.bindPopup('<div style="direction:rtl;font-family:Vazirmatn,Tahoma;min-width:170px"><b>'+b.id+'</b> — '+(b.name||'')+'<br>'+(b.polygon?'⬡ پلیگون '+b.polygon:'بدون پلیگون')+'<br><a href="?page=karton-plus&s='+b.id+'">نمایش در جدول</a></div>');
    pts.push([b.lat,b.lng]);
  });
  $('kbMapInfo').textContent = bigData.boxes.length+' کارتن روی نقشه'+(bigData.nogeo?' · '+bigData.nogeo+' بدون مختصات':'');
  if(fit===true && pts.length) bigMap.fitBounds(pts,{padding:[30,30]});
}
window.kbShowOnMap = function(id, lat, lng){
  kbToggleMap(true);
  $('kbMapPanel').scrollIntoView({behavior:'smooth',block:'start'});
  const go = function(){
    if(!bigMap){ return setTimeout(go,150); }
    bigMap.invalidateSize(); bigMap.setView([lat,lng],18);
    const m = bigMarkers[id]; if(m){ m.setStyle({radius:11,color:'#ef4444',weight:3}); m.openPopup(); setTimeout(()=>m.setStyle(m._kbBase||{radius:6,color:'#fff',weight:1.5}),4000); }
    else { L.popup().setLatLng([lat,lng]).setContent('<div style="direction:rtl">کارتن '+escH(id)+'</div>').openOn(bigMap); }
  };
  setTimeout(go,300);
};
document.addEventListener('DOMContentLoaded',function(){  });
document.addEventListener('keydown',e=>{ if(e.key==='Escape') document.querySelectorAll('#kpb .kb-modal.open').forEach(m=>{ m.classList.remove('open'); }); });
document.addEventListener('DOMContentLoaded',function(){ const e=<?php echo $kb_edit_json; ?>; if(e){ const b=document.createElement('button'); b.dataset.row=JSON.stringify(e); kbEditRow(b); } });
})();
</script>
<?php }


/* ================= داده‌ی نقشه‌ی صفحه‌ی کارتن‌ها ================= */
add_action('wp_ajax_kp_bins_geo', function () {

    if (!current_user_can('manage_options') || !wp_verify_nonce(isset($_POST['nonce']) ? $_POST['nonce'] : '', 'kp_bins')) {
        wp_send_json_error('دسترسی غیرمجاز');
    }

    global $wpdb;
    $boxes = []; $nogeo = 0;

    $states = function_exists('kp_today_states') ? kp_today_states() : [];
    foreach ($wpdb->get_results("SELECT id_code, apartment_name, polygon_number, location FROM {$wpdb->prefix}t_karton") as $b) {
        $pp  = preg_split('/\s*,\s*/', trim((string) $b->location));
        $lat = count($pp) >= 2 ? floatval($pp[0]) : 0;
        $lng = count($pp) >= 2 ? floatval($pp[1]) : 0;
        if (!$lat || !$lng) { $nogeo++; continue; }
        $boxes[] = ['id' => (int) $b->id_code, 'name' => $b->apartment_name, 'polygon' => $b->polygon_number ? (int) $b->polygon_number : 0, 'lat' => $lat, 'lng' => $lng, 'st' => isset($states[(int) $b->id_code]) ? $states[(int) $b->id_code] : 'not'];
    }

    wp_send_json_success([
        'boxes'   => $boxes,
        'nogeo'   => $nogeo,
        'regions' => function_exists('kp_poly_regions') ? kp_poly_regions() : [],
    ]);
});
