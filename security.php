<?php
if (!defined('ABSPATH')) exit;

/*
================================================================
امنیت بخش مدیریت
- رمز حذف: ذخیره‌ی هش‌شده، قابل تغییر، قفل موقت بعد از ۵ بار اشتباه
- CSRF: همه‌ی فرم‌های POST صفحات افزونه باید nonce معتبر داشته باشند
- هشدار تا وقتی رمز حذف پیش‌فرض است
================================================================
*/

function kp_pass_is_default() {
    return !get_option('kp_del_pass_hash');
}

/* بررسی رمز حذف (با محدودیت تلاش برای هر کاربر) */
function kp_check_delete_pass($pass) {

    $key   = 'kp_pf_' . get_current_user_id();
    $fails = (int) get_transient($key);
    if ($fails >= 5) return false;                       // ۱۰ دقیقه قفل

    $hash = get_option('kp_del_pass_hash');
    $ok   = $hash ? wp_check_password((string) $pass, $hash) : hash_equals('1234', (string) $pass);

    if ($ok) { delete_transient($key); return true; }

    set_transient($key, $fails + 1, 10 * MINUTE_IN_SECONDS);
    return false;
}

function kp_is_plugin_page() {
    return isset($_GET['page']) && strpos((string) $_GET['page'], 'karton-') === 0;
}

/* ---------- CSRF + دسترسی برای هر POST صفحات افزونه ---------- */
add_action('admin_init', function () {

    if (!kp_is_plugin_page()) return;
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') return;

    if (!current_user_can('manage_options')) wp_die('دسترسی ندارید', 'دسترسی', ['response' => 403]);

    $ok = (isset($_POST['_kpn']) && wp_verify_nonce(wp_unslash($_POST['_kpn']), 'kp_admin'))
       || (isset($_POST['kp_sn']) && wp_verify_nonce(wp_unslash($_POST['kp_sn']), 'kp_sched'))
       || (isset($_REQUEST['_wpnonce']) && wp_verify_nonce(wp_unslash($_REQUEST['_wpnonce']), 'kp_rb_export'));

    if (!$ok) {
        wp_die('درخواست نامعتبر است یا منقضی شده. صفحه را تازه کنید و دوباره تلاش کنید.', 'خطای امنیتی', ['response' => 403, 'back_link' => true]);
    }
}, 1);

/* ---------- تغییر رمز حذف ---------- */
add_action('admin_init', function () {

    if (!kp_is_plugin_page() || empty($_POST['kp_set_pass'])) return;
    if (!current_user_can('manage_options')) return;

    $cur = isset($_POST['cur_pass']) ? trim(wp_unslash($_POST['cur_pass'])) : '';
    $new = isset($_POST['new_pass']) ? trim(wp_unslash($_POST['new_pass'])) : '';
    $rep = isset($_POST['new_pass2']) ? trim(wp_unslash($_POST['new_pass2'])) : '';

    $msg = 'pass_bad';
    if (!kp_check_delete_pass($cur))                 $msg = 'pass_cur';
    elseif (strlen($new) < 6 || $new === '1234')     $msg = 'pass_weak';
    elseif ($new !== $rep)                           $msg = 'pass_mismatch';
    else { update_option('kp_del_pass_hash', wp_hash_password($new), false); $msg = 'pass_ok'; }

    wp_safe_redirect(add_query_arg(['page' => sanitize_key($_GET['page']), 'kp_sec' => $msg], admin_url('admin.php')));
    exit;
}, 5);

/* ---------- پیام‌ها و هشدار رمز پیش‌فرض ---------- */
add_action('admin_notices', function () {

    if (!kp_is_plugin_page()) return;

    $msgs = [
        'pass_ok'       => ['success', 'رمز حذف تغییر کرد.'],
        'pass_cur'      => ['error',   'رمز فعلی اشتباه است (بعد از ۵ بار اشتباه، ۱۰ دقیقه قفل می‌شود).'],
        'pass_weak'     => ['error',   'رمز جدید باید حداقل ۶ کاراکتر و غیر از 1234 باشد.'],
        'pass_mismatch' => ['error',   'تکرار رمز جدید یکسان نیست.'],
    ];
    if (isset($_GET['kp_sec']) && isset($msgs[$_GET['kp_sec']])) {
        $m = $msgs[$_GET['kp_sec']];
        echo '<div class="notice notice-' . esc_attr($m[0]) . '"><p>' . esc_html($m[1]) . '</p></div>';
    }

    if (kp_pass_is_default()) {
        echo '<div class="notice notice-error"><p><b>هشدار امنیتی:</b> رمز حذف هنوز پیش‌فرض (1234) است. از دکمه‌ی «🔐 رمز حذف» در نوار بالا آن را تغییر دهید.</p></div>';
    }
});
