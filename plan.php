<?php
if (!defined('ABSPATH')) exit;

/*
================================================================
برنامه‌ی تخلیه‌ی خودکار
- هر کارتن هفته‌ای یک بار (حدود ۴ بار در ماه) تخلیه می‌شود.
- سیستم کارتن‌ها را بر اساس پلیگون، اختصاص پلیگون به راننده و موقعیت مکانی
  بین رانندگان و روزهای کاری هفته می‌چیند (هر روز یک ناحیه‌ی فشرده).
- با تغییر راننده‌ها، اختصاص پلیگون، کارتن‌ها یا روزهای کاری، برنامه
  خودکار دوباره چیده می‌شود؛ کارتن‌های «قفل‌شده» (دستی) جابه‌جا نمی‌شوند.
- صفحه‌ی برنامه نشان می‌دهد امروز کدام کارتن، کجا، با کدام راننده و چه کرده شده است.
================================================================
*/

add_action('admin_menu', function () {
    add_menu_page('برنامه تخلیه', 'برنامه تخلیه', 'manage_options', 'karton-plan', 'kp_plan_page', 'dashicons-calendar-alt', 26);
});

/* روز تخلیه‌ی یک کارتن را از برنامه‌ی تخلیه‌ی پلیگونش می‌نویسد (برای کارتن جدید یا بعد از عوض شدن پلیگون) */
function kp_plan_sync_carton_day($id_code) {
    global $wpdb;
    $id_code = (int) $id_code;
    if ($id_code <= 0) return;
    $p = $wpdb->prefix;
    $names = kp_sc_days();
    $d = $wpdb->get_var($wpdb->prepare("SELECT MIN(day_index) FROM {$p}t_planx WHERE idbox=%d", $id_code));
    if ($d === null) {
        $pn = (int) $wpdb->get_var($wpdb->prepare("SELECT polygon_number FROM {$p}t_karton WHERE id_code=%d", $id_code));
        $d = $pn ? $wpdb->get_var($wpdb->prepare("SELECT MIN(day_index) FROM {$p}t_pcells WHERE polygon_number=%d", $pn)) : null;
    }
    $wpdb->update($p . 't_karton', ['collection_day' => ($d !== null && isset($names[(int) $d])) ? $names[(int) $d] : ''], ['id_code' => $id_code]);
    delete_option('kp_plan_sig');
}

/* ---------- تنظیمات ---------- */
/* توابع کمکی روز/هفته (از صفحه‌ی قدیمی «برنامه هفتگی» منتقل شده) */
function kp_sc_days() { return ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه']; }

function kp_sc_kinds() {
    return ['جمع‌آوری' => '#16a34a', 'پیگیری' => '#db2777', 'تعویض' => '#7c3aed', 'شکایت' => '#ea580c', 'سایر' => '#64748b'];
}

/* شنبه‌ی هفته‌ی شامل تاریخ داده‌شده */
function kp_sc_week_start($date = '') {
    $ts = strtotime($date ?: current_time('Y-m-d'));
    if (!$ts) $ts = strtotime(current_time('Y-m-d'));
    $off = ((int) date('w', $ts) + 1) % 7;
    return date('Y-m-d', strtotime("-$off days", $ts));
}

function kp_sc_add_days($date, $n) { return date('Y-m-d', strtotime(($n >= 0 ? '+' : '') . $n . ' days', strtotime($date))); }


function kp_plan_days_cfg() {
    $d = get_option('kp_plan_days');
    $d = is_array($d) ? array_values(array_unique(array_filter(array_map('intval', $d), function ($x) { return $x >= 0 && $x <= 6; }))) : [];
    if (!$d) $d = [0, 1, 2, 3, 4, 5];
    sort($d);
    return $d;
}
function kp_plan_cap() { return max(10, (int) get_option('kp_plan_cap', 150)); }

/* شماره‌ی روز هفته با شروع از شنبه = ۰ */
function kp_plan_day_of($date) { return ((int) date('w', strtotime($date)) + 1) % 7; }

/* تعداد کارتن هر پلیگون (0 = بدون پلیگون) */
function kp_plan_poly_counts() {
    global $wpdb;
    $o = [];
    foreach ((array) $wpdb->get_results("SELECT IFNULL(polygon_number,0) pn, COUNT(*) c FROM {$wpdb->prefix}t_karton WHERE id_code IS NOT NULL GROUP BY IFNULL(polygon_number,0) ORDER BY pn") as $r) $o[(int) $r->pn] = (int) $r->c;
    return $o;
}
function kp_plan_visits_opt() { $v = get_option('kp_plan_visits'); return is_array($v) ? $v : []; }
function kp_plan_visits($pn) { $v = kp_plan_visits_opt(); return max(1, min(3, (int) ($v[$pn] ?? 1))); }

/* امضای وضعیت فعلی؛ اگر عوض شود، برنامه دوباره چیده می‌شود */
function kp_plan_signature() {
    global $wpdb;
    $p = $wpdb->prefix;
    $pc = []; foreach (kp_plan_poly_counts() as $k => $v) $pc[] = $k . ':' . $v;
    $b = $wpdb->get_row("SELECT COALESCE(MAX(id),0) m FROM {$p}t_karton");
    $dr = $wpdb->get_col("SELECT id FROM {$p}t_drivers ORDER BY id");
    $as = $wpdb->get_col("SELECT CONCAT(polygon_number,'-',driver_id) FROM {$p}t_assign ORDER BY polygon_number, driver_id");
    $lk = $wpdb->get_col("SELECT CONCAT(day_index,'-',polygon_number,'-',IFNULL(driver_id,0)) FROM {$p}t_pcells WHERE locked=1 ORDER BY day_index, polygon_number");
    $vo = kp_plan_visits_opt(); ksort($vo);
    return md5(implode('|', [implode(',', $pc), $b ? $b->m : 0, implode(',', $dr), implode(',', $as), implode(',', $lk), json_encode($vo), implode(',', kp_plan_days_cfg())]));
}

/* ---------- مرتب‌سازی مکانی (نزدیک‌ترین همسایه) ---------- */
function kp_plan_order($pts) {
    /* $pts: [[id, lat|null, lng|null], ...] ← آرایه‌ی id ها به ترتیب مسیر */
    $with = []; $without = [];
    foreach ($pts as $p) { if ($p[1] !== null && $p[2] !== null) $with[] = $p; else $without[] = $p; }
    $n = count($with);
    $out = [];
    if ($n > 0) {
        $kx = cos(deg2rad(array_sum(array_column($with, 1)) / $n));
        $x = []; $y = [];
        foreach ($with as $i => $p) { $x[$i] = $p[2] * $kx; $y[$i] = $p[1]; }
        if ($n > 5000) {
            /* خیلی بزرگ: نوارهای افقی مارپیچ */
            $idx = range(0, $n - 1);
            $bands = max(1, (int) round(sqrt($n / 8)));
            $minY = min($y); $maxY = max($y); $h = max(1e-9, ($maxY - $minY) / $bands);
            usort($idx, function ($a, $b) use ($x, $y, $minY, $h, $bands) {
                $ba = min($bands - 1, (int) floor(($y[$a] - $minY) / $h)); $bb = min($bands - 1, (int) floor(($y[$b] - $minY) / $h));
                if ($ba !== $bb) return $ba <=> $bb;
                return ($ba % 2 === 0) ? ($x[$a] <=> $x[$b]) : ($x[$b] <=> $x[$a]);
            });
            foreach ($idx as $i) $out[] = $with[$i][0];
        } else {
            $cur = 0;
            for ($i = 1; $i < $n; $i++) if ($x[$i] < $x[$cur]) $cur = $i;
            $used = array_fill(0, $n, false);
            $used[$cur] = true; $out[] = $with[$cur][0];
            for ($step = 1; $step < $n; $step++) {
                $best = -1; $bd = INF; $cx = $x[$cur]; $cy = $y[$cur];
                for ($j = 0; $j < $n; $j++) {
                    if ($used[$j]) continue;
                    $dx = $x[$j] - $cx; $dy = $y[$j] - $cy; $d = $dx * $dx + $dy * $dy;
                    if ($d < $bd) { $bd = $d; $best = $j; }
                }
                $used[$best] = true; $cur = $best; $out[] = $with[$best][0];
            }
        }
    }
    foreach ($without as $p) $out[] = $p[0];
    return $out;
}

/* ---------- حل‌کننده‌ی خالص (بدون دیتابیس؛ قابل تست) ----------
   ورودی: رانندگان، روزهای کاری، تعداد کارتن هر پلیگون، تعداد دفعات هفتگی هر پلیگون،
          ترجیح راننده برای پلیگون (اختصاص صریح)، خانه‌های قفل‌شده [[day, poly, driver], ...]
   خروجی: [[day, driver|null, poly], ...] و فهرست پوششی هر روز                         */
function kp_plan_solve($drivers, $days, $counts, $visits, $explicit, $locked) {
    $nD = count($days); $D = count($drivers);
    $virtual = false;
    if ($D === 0) { $drivers = [0]; $D = 1; $virtual = true; }
    $drvLoad = array_fill_keys($drivers, 0.0);
    $dayLoad = array_fill_keys($days, 0.0);
    $dayCnt  = array_fill_keys($days, 0);
    $used = []; foreach ($days as $d) $used[$d] = array_fill_keys($drivers, 0);
    $placed = []; $cells = [];

    $items = [];
    foreach ($counts as $pn => $c) {
        $v = max(1, min(3, (int) ($visits[$pn] ?? 1), $nD));
        for ($k = 0; $k < $v; $k++) $items[] = ['p' => (int) $pn, 'size' => $c / $v, 'v' => $v];
    }
    foreach ($locked as $l) {
        list($day, $pn, $drv) = $l;
        if (!in_array($day, $days, true) || !isset($counts[$pn])) continue;
        if ($drv !== null && !in_array($drv, $drivers, true)) continue;      /* راننده‌اش حذف شده ← قفل بی‌اثر */
        $v = max(1, min(3, (int) ($visits[$pn] ?? 1), $nD)); $sz = $counts[$pn] / $v;
        foreach ($items as $i => $it) if ($it['p'] === $pn) { unset($items[$i]); break; }
        $key = $drv === null ? $drivers[0] : $drv;
        $cells[] = [$day, $drv, $pn, 1];
        $dayLoad[$day] += $sz; $dayCnt[$day]++; $drvLoad[$key] += $sz; $used[$day][$key]++; $placed[$pn][$day] = 1;
    }
    $items = array_values($items);
    usort($items, function ($a, $b) { return $b['size'] <=> $a['size']; });
    $total = count($items) + count($cells);
    $active = max(1, min($D, (int) ceil($total / max(1, $nD))));
    $off = $D - $active;

    /* پوششی هر روز: چرخشی بین رانندگان */
    $offs = [];
    foreach ($days as $i => $day) {
        $o = [];
        for ($k = 0; $k < $off; $k++) { $cand = $drivers[($i * $off + $k) % $D]; if (empty($used[$day][$cand])) $o[] = $cand; }
        $offs[$day] = $o;
    }
    $act = [];
    foreach ($days as $day) $act[$day] = array_values(array_diff($drivers, $offs[$day]));

    /* توزیع روزانه (متعادل از نظر تعداد کارتن) */
    $dayItems = array_fill_keys($days, []);
    foreach ($items as $it) {
        $best = null; $bs = INF;
        foreach ($days as $di => $day) {
            if (!$act[$day] || isset($placed[$it['p']][$day])) continue;
            $slots = count($act[$day]);
            $sc = $dayLoad[$day] + ($dayCnt[$day] >= $slots ? 1e9 : 0);
            if ($it['v'] > 1 && !empty($placed[$it['p']])) {          /* دفعات هفتگی باید از هم دور باشند */
                foreach (array_keys($placed[$it['p']]) as $pd) { $gap = abs(array_search($pd, $days, true) - $di); $gap = min($gap, $nD - $gap); if ($gap < max(1, intdiv($nD, $it['v']))) $sc += 5e8; }
            }
            if ($sc < $bs) { $bs = $sc; $best = $day; }
        }
        if ($best === null) { foreach ($days as $day) if (!isset($placed[$it['p']][$day])) { $best = $day; break; } }
        if ($best === null) continue;
        $dayItems[$best][] = $it; $dayLoad[$best] += $it['size']; $dayCnt[$best]++; $placed[$it['p']][$best] = 1;
    }
    /* راننده‌ی هر پلیگون در هر روز */
    $avg = array_sum($dayLoad) / max(1, $D);
    foreach ($days as $day) {
        $its = $dayItems[$day]; usort($its, function ($a, $b) { return $b['size'] <=> $a['size']; });
        foreach ($its as $it) {
            $cand = $act[$day] ?: $drivers;
            usort($cand, function ($a, $b) use ($used, $day, $drvLoad) { return [$used[$day][$a], $drvLoad[$a]] <=> [$used[$day][$b], $drvLoad[$b]]; });
            $pick = $cand[0]; $minUsed = $used[$day][$pick];
            foreach ((array) ($explicit[$it['p']] ?? []) as $e) {
                if (in_array($e, $cand, true) && $used[$day][$e] <= $minUsed && $drvLoad[$e] <= $avg * 1.35 + $it['size']) { $pick = $e; break; }
            }
            $used[$day][$pick]++; $drvLoad[$pick] += $it['size'];
            $cells[] = [$day, $virtual ? null : $pick, $it['p'], 0];
        }
    }
    $cover = [];
    foreach ($days as $day) $cover[$day] = $virtual ? [] : array_values(array_filter($drivers, function ($d) use ($used, $day) { return empty($used[$day][$d]); }));
    return ['cells' => $cells, 'cover' => $cover];
}

/* ---------- چیدن برنامه (ذخیره‌ی خانه‌ها و برنامه‌ی کارتن‌ها) ---------- */
function kp_plan_build() {

    global $wpdb;
    @set_time_limit(180);
    $p  = $wpdb->prefix;
    $tp = $p . 't_planx';
    $tc = $p . 't_pcells';
    $days = kp_plan_days_cfg();
    $names = kp_sc_days();

    $counts = kp_plan_poly_counts();
    $drivers = array_map('intval', $wpdb->get_col("SELECT id FROM {$p}t_drivers ORDER BY id"));
    $explicit = [];
    foreach ((array) $wpdb->get_results("SELECT polygon_number, driver_id FROM {$p}t_assign") as $r) $explicit[(int) $r->polygon_number][] = (int) $r->driver_id;
    $visits = []; foreach ($counts as $pn => $_c) $visits[$pn] = kp_plan_visits($pn);
    $locked = [];
    foreach ((array) $wpdb->get_results("SELECT day_index, polygon_number, driver_id FROM $tc WHERE locked=1") as $r) $locked[] = [(int) $r->day_index, (int) $r->polygon_number, $r->driver_id !== null ? (int) $r->driver_id : null];

    $res = kp_plan_solve($drivers, $days, $counts, $visits, $explicit, $locked);

    /* خانه‌ها */
    $wpdb->query("DELETE FROM $tc");
    foreach (array_chunk($res['cells'], 200) as $chunk) {
        $vals = [];
        foreach ($chunk as $c) $vals[] = sprintf('(%d,%s,%d,%d)', $c[0], $c[1] === null ? 'NULL' : (int) $c[1], $c[2], $c[3]);
        $wpdb->query("INSERT INTO $tc (day_index, driver_id, polygon_number, locked) VALUES " . implode(',', $vals) . " ON DUPLICATE KEY UPDATE driver_id=VALUES(driver_id), locked=VALUES(locked)");
    }

    /* کارتن‌ها */
    $bins = [];
    foreach ((array) $wpdb->get_results("SELECT id_code, polygon_number, location FROM {$p}t_karton WHERE id_code IS NOT NULL") as $r) {
        $lat = $lng = null;
        $pp = preg_split('/\s*,\s*/', trim((string) $r->location));
        if (count($pp) >= 2 && floatval($pp[0]) && floatval($pp[1])) { $lat = floatval($pp[0]); $lng = floatval($pp[1]); }
        $bins[(int) $r->polygon_number][] = [(int) $r->id_code, $lat, $lng];
    }
    $lockedBins = array_map('intval', $wpdb->get_col("SELECT DISTINCT idbox FROM $tp WHERE locked=1"));
    $lockedBins = array_flip($lockedBins);
    $orderCache = []; $seq = []; $rows = [];
    $cellsSorted = $res['cells'];
    usort($cellsSorted, function ($a, $b) { return [$a[0], (int) $a[1], $a[2]] <=> [$b[0], (int) $b[1], $b[2]]; });
    foreach ($cellsSorted as $c) {
        list($day, $drv, $pn) = $c;
        if (!isset($orderCache[$pn])) $orderCache[$pn] = kp_plan_order($bins[$pn] ?? []);
        foreach ($orderCache[$pn] as $id) {
            if (isset($lockedBins[$id])) continue;
            $k = (int) $drv . '|' . $day;
            $seq[$k] = isset($seq[$k]) ? $seq[$k] + 1 : 1;
            $rows[] = [$id, $day, $drv, $pn ?: null, $seq[$k]];
        }
    }
    $wpdb->query("DELETE FROM $tp WHERE locked=0");
    foreach (array_chunk($rows, 400) as $chunk) {
        $vals = [];
        foreach ($chunk as $r) $vals[] = sprintf('(%d,%d,%s,%s,%d,0)', $r[0], $r[1], $r[2] === null ? 'NULL' : (int) $r[2], $r[3] === null ? 'NULL' : (int) $r[3], $r[4]);
        $wpdb->query("INSERT INTO $tp (idbox, day_index, driver_id, polygon_number, seq, locked) VALUES " . implode(',', $vals) . " ON DUPLICATE KEY UPDATE driver_id=VALUES(driver_id), polygon_number=VALUES(polygon_number), seq=VALUES(seq)");
    }
    $wpdb->query("DELETE FROM $tp WHERE idbox NOT IN (SELECT id_code FROM {$p}t_karton)");

    /* روز تخلیه‌ی هر کارتن همیشه از برنامه‌ی تخلیه می‌آید: اولین روزِ نوبتِ واقعی‌اش در برنامه */
    $ph = implode(',', array_fill(0, 7, '%s'));
    $wpdb->query($wpdb->prepare(
        "UPDATE {$p}t_karton k
           JOIN (SELECT idbox, MIN(day_index) d FROM $tp GROUP BY idbox) x ON x.idbox = k.id_code
           SET k.collection_day = ELT(x.d + 1, $ph)",
        $names));

    /* سابقه‌ی برنامه: هر چیدمان با زمانش نگه داشته می‌شود تا بشود تاریخ‌های گذشته را دید */
    $hist = get_option('kp_plan_hist', []);
    if (!is_array($hist)) $hist = [];
    $cs = [];
    foreach ($res['cells'] as $c) $cs[] = [(int) $c[0], $c[1] === null ? 0 : (int) $c[1], (int) $c[2]];
    $last = end($hist);
    if (!$last || $last['c'] !== $cs) $hist[] = ['t' => current_time('Y-m-d H:i:s'), 'c' => $cs];
    update_option('kp_plan_hist', array_slice($hist, -40), false);
    update_option('kp_plan_sig', kp_plan_signature(), false);
    update_option('kp_plan_built_at', current_time('mysql'), false);
    update_option('kp_plan_cover', $res['cover'], false);
    return ['bins' => array_sum(array_map('count', $bins)), 'drivers' => count($drivers), 'polys' => count($counts), 'cells' => count($res['cells'])];
}

/* ---------- جدول هفتگی «برنامه کاری خودروها» ---------- */
function kp_plan_poly_info() {
    global $wpdb;
    static $info = null;
    if ($info !== null) return $info;
    $counts = kp_plan_poly_counts();
    $names = kp_ui_polys();
    $desc = get_option('kp_plan_desc'); $desc = is_array($desc) ? $desc : [];
    $auto = [];
    foreach ((array) $wpdb->get_results("SELECT IFNULL(polygon_number,0) pn, area, COUNT(*) c FROM {$wpdb->prefix}t_karton WHERE area IS NOT NULL AND area <> '' GROUP BY IFNULL(polygon_number,0), area ORDER BY pn, c DESC") as $r) {
        if (!isset($auto[(int) $r->pn])) $auto[(int) $r->pn] = [];
        if (count($auto[(int) $r->pn]) < 3) $auto[(int) $r->pn][] = $r->area;
    }
    $info = [];
    foreach ($counts as $pn => $c) {
        $nm = $pn ? 'پلیگون ' . kp_poly_text($pn) : 'بدون پلیگون';
        $info[$pn] = ['n' => $c, 'name' => $nm, 'desc' => isset($desc[$pn]) && $desc[$pn] !== '' ? $desc[$pn] : implode(' - ', $auto[$pn] ?? []), 'visits' => kp_plan_visits($pn)];
    }
    return $info;
}
function kp_plan_grid_data() {
    global $wpdb;
    $p = $wpdb->prefix;
    $days = kp_plan_days_cfg();
    $drivers = [];
    foreach ((array) $wpdb->get_results("SELECT id, full_name FROM {$p}t_drivers ORDER BY id") as $r) $drivers[(int) $r->id] = $r->full_name;
    $info = kp_plan_poly_info();
    $cells = []; $locked = [];
    foreach ((array) $wpdb->get_results("SELECT day_index, driver_id, polygon_number, locked FROM {$p}t_pcells ORDER BY day_index, polygon_number") as $r) {
        $cells[(int) $r->day_index][(int) $r->driver_id][] = (int) $r->polygon_number;
        if ($r->locked) $locked[(int) $r->day_index . '-' . (int) $r->polygon_number] = 1;
    }
    $dtot = []; $rtot = []; $cover = [];
    foreach ($days as $d) {
        $dtot[$d] = 0;
        foreach ($drivers ?: [0 => 'بدون راننده'] as $id => $nm) {
            $sum = 0; foreach ($cells[$d][$id] ?? [] as $pn) $sum += $info[$pn]['n'] ?? 0;
            $dtot[$d] += $sum; $rtot[$id] = ($rtot[$id] ?? 0) + $sum;
            if (empty($cells[$d][$id])) $cover[$d][] = $nm;
        }
    }
    return ['days' => $days, 'drivers' => $drivers ?: [0 => 'بدون راننده'], 'cells' => $cells, 'locked' => $locked, 'dtot' => $dtot, 'rtot' => $rtot, 'cover' => $cover, 'info' => $info];
}
/* متن هر خانه برای خروجی (CSV/Excel/Word/PDF) */
function kp_plan_grid_matrix($fa = true) {
    $g = kp_plan_grid_data(); $names = kp_sc_days();
    $f = function ($x) use ($fa) { return $fa ? kp_fa_digits((string) $x) : (string) $x; };
    $head = ['ایام هفته'];
    foreach ($g['drivers'] as $id => $nm) { $w = $id ? kp_ui_workers($id) : ''; $head[] = $nm . ($w ? ' / کارگر: ' . $w : ''); }
    $head[] = 'جمع روز'; $head[] = 'توضیحات';
    $rows = [];
    foreach ($g['days'] as $d) {
        $row = [$names[$d]];
        foreach ($g['drivers'] as $id => $nm) {
            $ps = $g['cells'][$d][$id] ?? [];
            if (!$ps) { $row[] = 'پوششی'; continue; }
            $row[] = implode(' | ', array_map(function ($pn) use ($g, $f) { $i = $g['info'][$pn]; return $i['name'] . ($i['desc'] !== '' ? ' — ' . $i['desc'] : '') . ' (' . $f($i['n']) . ' کارتن)'; }, $ps));
        }
        $row[] = $f($g['dtot'][$d]);
        $row[] = !empty($g['cover'][$d]) ? 'پوششی: ' . implode('، ', $g['cover'][$d]) : '';
        $rows[] = $row;
    }
    $foot = ['جمع هفته'];
    foreach ($g['drivers'] as $id => $nm) $foot[] = $f($g['rtot'][$id] ?? 0);
    $foot[] = $f(array_sum($g['dtot'])); $foot[] = '';
    $rows[] = $foot;
    return [$head, $rows];
}

/* ---------- خروجی CSV برنامه‌ی یک روز ---------- */
function kp_plan_day_query($day, $driver, $poly, $limit = 100000, $offset = 0) {
    global $wpdb;
    $p = $wpdb->prefix;
    $w = ['p.day_index = %d']; $a = [$day];
    if ($driver === -1) { $w[] = 'p.driver_id IS NULL'; }
    elseif ($driver > 0) { $w[] = 'p.driver_id = %d'; $a[] = $driver; }
    if ($poly > 0) { $w[] = 'p.polygon_number = %d'; $a[] = $poly; }
    $sql = "SELECT p.*, k.phone AS waste_code, k.apartment_name, k.area, k.address, k.plaque, k.location, k.phone, d.full_name AS driver_name
            FROM {$p}t_planx p JOIN {$p}t_karton k ON k.id_code = p.idbox LEFT JOIN {$p}t_drivers d ON d.id = p.driver_id
            WHERE " . implode(' AND ', $w) . " ORDER BY (p.driver_id IS NULL), d.full_name, p.seq LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
    return $wpdb->get_results($wpdb->prepare($sql, $a));
}

add_action('admin_init', function () {
    if (!isset($_GET['page']) || $_GET['page'] !== 'karton-plan' || empty($_GET['kp_plan_csv'])) return;
    if (!current_user_can('manage_options')) return;
    check_admin_referer('kp_plan_csv');
    global $wpdb;
    if (!empty($_GET['grid'])) {
        $fmt = in_array($_GET['fmt'] ?? 'csv', ['csv', 'xlsx', 'docx', 'pdf'], true) ? $_GET['fmt'] : 'csv';
        list($head, $data) = kp_plan_grid_matrix($fmt === 'docx' || $fmt === 'pdf');
        $g = kp_plan_grid_data();
        $items = []; foreach ($g['drivers'] as $id => $nm) $items[] = [$nm, (int) ($g['rtot'][$id] ?? 0), ''];
        $dn = kp_sc_days(); $it2 = []; foreach ($g['days'] as $d) $it2[] = [$dn[$d], (int) $g['dtot'][$d], ''];
        $charts = [['title' => 'تعداد کارتن هفتگی هر راننده', 'type' => 'bar', 'items' => $items, 'color' => '2563EB'], ['title' => 'تعداد کارتن هر روز هفته', 'type' => 'bar', 'items' => $it2, 'color' => '16A34A']];
        $sum = ['برنامه کاری خودروهای جمع‌آوری پسماند خشک — توسعه محوران پاکداد', 'تاریخ بروزرسانی: ' . kp_jdate(substr((string) get_option('kp_plan_built_at', current_time('mysql')), 0, 10))];
        $stamp = 'program-kari-khodroha';
        if ($fmt === 'csv' || !function_exists('kp_rb_xlsx')) {
            nocache_headers(); header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="' . $stamp . '.csv"'); echo "\xEF\xBB\xBF";
            $o = fopen('php://output', 'w'); fputcsv($o, $head); foreach ($data as $l) fputcsv($o, $l); fclose($o); exit;
        }
        if ($fmt === 'pdf') kp_rb_print_page($head, $data, $sum, count($data) - 1, $charts);
        if (!class_exists('ZipArchive')) wp_die('افزونه‌ی zip در PHP این هاست فعال نیست؛ CSV یا PDF بگیرید.');
        if ($fmt === 'xlsx') kp_rb_send_file(kp_rb_xlsx($head, $data, $charts), $stamp . '.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        kp_rb_send_file(kp_rb_docx($head, $data, $sum, $charts), $stamp . '.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    }
    $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['d'] ?? '') ? $_GET['d'] : current_time('Y-m-d');
    $fmt  = in_array($_GET['fmt'] ?? 'csv', ['csv', 'xlsx', 'docx', 'pdf'], true) ? $_GET['fmt'] : 'csv';
    $rows = kp_plan_day_query(kp_plan_day_of($date), intval($_GET['driver'] ?? 0), intval($_GET['poly'] ?? 0));
    $names = kp_sc_days();
    $fa = $fmt === 'docx' || $fmt === 'pdf';
    $safe = function ($v) { $v = (string) $v; return ($v !== '' && strpbrk($v[0], "=+-@\t\r") !== false) ? "'" . $v : $v; };
    $head = ['ردیف', 'کد کارتن (QR)', 'کد پسماند', 'مجتمع', 'منطقه', 'آدرس', 'پلاک', 'پلیگون', 'راننده', 'کارگر', 'تاریخ (شمسی)'];
    $data = []; $perdrv = [];
    foreach ($rows as $r) {
        $dn = $r->driver_name ?: 'بدون راننده';
        $perdrv[$dn] = ($perdrv[$dn] ?? 0) + 1;
        $line = [(int) $r->seq, (int) $r->idbox, (string) $r->waste_code, (string) $r->apartment_name, (string) $r->area, (string) $r->address, (string) $r->plaque, (int) $r->polygon_number,
                 $dn, $r->driver_id ? kp_ui_workers($r->driver_id) : '', kp_jdate($date, $fa)];
        if ($fa) $line = array_map(function ($v) { return kp_fa_digits((string) $v); }, $line);
        $data[] = $line;
    }
    $stamp = 'plan-' . $date;
    if ($fmt === 'csv' || !function_exists('kp_rb_xlsx')) {
        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $stamp . '.csv"');
        echo "\xEF\xBB\xBF";
        $o = fopen('php://output', 'w');
        fputcsv($o, $head);
        foreach ($data as $l) fputcsv($o, array_map($safe, $l));
        fclose($o);
        exit;
    }
    $items = []; arsort($perdrv);
    foreach ($perdrv as $n => $c) $items[] = [$n, $c, ''];
    $charts = $items ? [['title' => 'تعداد کارتن برنامه‌ریزی‌شده برای هر راننده', 'type' => 'bar', 'items' => $items, 'color' => '2563EB']] : [];
    if (count($items) > 1) $charts[] = ['title' => 'سهم هر راننده از برنامه‌ی این روز', 'type' => 'pie', 'items' => $items];
    $sum = ['برنامه‌ی تخلیه — ' . $names[kp_plan_day_of($date)] . ' ' . kp_jdate($date), 'تعداد کارتن: ' . kp_fa_digits(count($data))];
    if ($fmt === 'pdf') kp_rb_print_page($head, $data, $sum, count($data), $charts);
    if (!class_exists('ZipArchive')) wp_die('افزونه‌ی zip در PHP این هاست فعال نیست؛ CSV یا PDF بگیرید.');
    if ($fmt === 'xlsx') kp_rb_send_file(kp_rb_xlsx(array_map('kp_rb_safe_cell', $head), kp_rb_safe_rows($data), $charts), $stamp . '.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    kp_rb_send_file(kp_rb_docx($head, $data, $sum, $charts), $stamp . '.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
});

/* ---------- صفحه ---------- */

/* برنامه‌ای که در یک تاریخ مشخص معتبر بود: آخرین چیدمانِ ثبت‌شده تا پایان همان روز */
function kp_plan_hist_at($date) {
    $hist = get_option('kp_plan_hist', []);
    if (!is_array($hist) || !$hist) return null;
    $pick = null;
    foreach ($hist as $h) { if (substr($h['t'], 0, 10) <= $date) $pick = $h; }
    $early = false;
    if (!$pick) { $pick = $hist[0]; $early = true; }
    return ['t' => $pick['t'], 'c' => $pick['c'], 'early' => $early];
}

function kp_plan_page() {

    if (!current_user_can('manage_options')) return;
    global $wpdb;
    $p = $wpdb->prefix;
    $tp = $p . 't_planx';
    $names = kp_sc_days();

    /* --- عملیات --- */
    if (isset($_POST['kp_plan_settings'])) {
        $d = array_map('intval', (array) ($_POST['days'] ?? []));
        update_option('kp_plan_days', $d ?: [0, 1, 2, 3, 4, 5], false);
        update_option('kp_plan_cap', max(10, intval($_POST['cap'] ?? 150)), false);
        kp_ui_flash('ok', 'تنظیمات ذخیره شد؛ برنامه دوباره چیده می‌شود.');
    }
    if (isset($_POST['kp_plan_rebuild'])) {
        if (!empty($_POST['reset_locks'])) { $wpdb->query("UPDATE $tp SET locked=0"); $wpdb->query("UPDATE {$p}t_pcells SET locked=0"); }
        update_option('kp_plan_sig', '', false);
        kp_ui_flash('ok', 'برنامه دوباره چیده شد.');
    }
    if (isset($_POST['kp_plan_move'])) {
        $id = intval($_POST['idbox']); $day = intval($_POST['day']); $dr = intval($_POST['driver']);
        if ($id > 0 && $day >= 0 && $day <= 6) {
            $drv_sql = $dr > 0 ? (int) $dr : 'NULL';
            $wpdb->query($wpdb->prepare("DELETE FROM $tp WHERE idbox=%d", $id));
            $wpdb->query($wpdb->prepare("INSERT INTO $tp (idbox, day_index, driver_id, polygon_number, seq, locked) VALUES (%d, %d, $drv_sql, NULL, 9999, 1)", $id, $day));
            $wpdb->query($wpdb->prepare("UPDATE $tp pl JOIN {$p}t_karton k ON k.id_code=pl.idbox SET pl.polygon_number=k.polygon_number WHERE pl.idbox=%d", $id));
            $wpdb->query($wpdb->prepare("UPDATE {$p}t_karton SET collection_day=%s WHERE id_code=%d", $names[$day], $id));
            kp_ui_flash('ok', 'کارتن ' . $id . ' جابه‌جا و قفل شد.');
        }
    }
    /* جابه‌جایی یک پلیگون در جدول هفتگی (روز/راننده) — قفل می‌شود */
    if (isset($_POST['kp_plan_cell_move'])) {
        $pn = intval($_POST['poly']); $day = intval($_POST['day']); $dr = intval($_POST['driver']);
        if ($day >= 0 && $day <= 6 && isset(kp_plan_poly_counts()[$pn])) {
            $dsql = $dr > 0 ? (int) $dr : 'NULL';
            $from = isset($_POST['from_day']) && $_POST['from_day'] !== '' ? intval($_POST['from_day']) : null;
            if ($from !== null && $from !== $day) $wpdb->query($wpdb->prepare("DELETE FROM {$p}t_pcells WHERE polygon_number=%d AND day_index=%d", $pn, $from));
            elseif ($from === null && kp_plan_visits($pn) <= 1) $wpdb->query($wpdb->prepare("DELETE FROM {$p}t_pcells WHERE polygon_number=%d AND day_index<>%d", $pn, $day));
            $wpdb->query($wpdb->prepare("INSERT INTO {$p}t_pcells (day_index, driver_id, polygon_number, locked) VALUES (%d, $dsql, %d, 1) ON DUPLICATE KEY UPDATE driver_id=VALUES(driver_id), locked=1", $day, $pn));
            update_option('kp_plan_sig', '', false);
            kp_ui_flash('ok', 'پلیگون جابه‌جا و قفل شد؛ بقیه‌ی جدول با آن هماهنگ می‌شود.');
        }
    }
    if (isset($_POST['kp_plan_cell_unlock'])) {
        $wpdb->update($p . 't_pcells', ['locked' => 0], ['polygon_number' => intval($_POST['poly']), 'day_index' => intval($_POST['day'])]);
        update_option('kp_plan_sig', '', false);
        kp_ui_flash('ok', 'قفل برداشته شد؛ در چیدمان خودکار جابه‌جا می‌شود.');
    }
    /* تنظیم پلیگون‌ها: دفعات هفتگی + توضیح محدوده */
    if (isset($_POST['kp_plan_polyset'])) {
        $vis = []; $desc = [];
        foreach ((array) ($_POST['visits'] ?? []) as $pn => $v) { $v = max(1, min(3, (int) $v)); if ($v > 1) $vis[(int) $pn] = $v; }
        foreach ((array) ($_POST['desc'] ?? []) as $pn => $t) { $t = trim(sanitize_text_field(wp_unslash($t))); if ($t !== '') $desc[(int) $pn] = mb_substr($t, 0, 200); }
        update_option('kp_plan_visits', $vis, false);
        update_option('kp_plan_desc', $desc, false);
        update_option('kp_plan_sig', '', false);
        kp_ui_flash('ok', 'تنظیمات پلیگون‌ها ذخیره شد.');
    }
    if (isset($_POST['kp_plan_unlock'])) {
        $wpdb->update($tp, ['locked' => 0], ['idbox' => intval($_POST['idbox'])]);
        update_option('kp_plan_sig', '', false);
        kp_ui_flash('ok', 'قفل برداشته شد؛ در چیدمان بعدی خودکار جابه‌جا می‌شود.');
    }

    /* --- چیدمان خودکار در صورت تغییر --- */
    $built = null;
    if (get_option('kp_plan_sig') !== kp_plan_signature()) {
        $built = kp_plan_build();
    }

    /* --- پارامترها --- */
    $today = current_time('Y-m-d');
    $date  = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['d'] ?? '') ? $_GET['d'] : $today;
    if (!empty($_GET['jd']) && ($g = kp_jstr_to_g(wp_unslash($_GET['jd'])))) $date = $g;
    $day   = kp_plan_day_of($date);
    $fdrv  = intval($_GET['driver'] ?? 0);
    $fpoly = intval($_GET['poly'] ?? 0);
    $fst   = sanitize_key($_GET['st'] ?? '');
    $paged = max(1, intval($_GET['pg'] ?? 1));
    $per   = 100;
    $base  = admin_url('admin.php?page=karton-plan');
    $qs    = ['d' => $date, 'driver' => $fdrv, 'poly' => $fpoly, 'st' => $fst];
    $url   = function ($extra = []) use ($base, $qs) { return add_query_arg(array_merge($qs, $extra), $base); };

    $drivers = $wpdb->get_results("SELECT id, full_name FROM {$p}t_drivers ORDER BY full_name ASC");
    $dname = []; foreach ($drivers as $d) $dname[(int) $d->id] = $d->full_name;
    $total_bins = (int) $wpdb->get_var("SELECT COUNT(*) FROM $tp");
    $nodriver   = (int) $wpdb->get_var("SELECT COUNT(*) FROM $tp WHERE driver_id IS NULL");
    $days_cfg   = kp_plan_days_cfg();
    $cap        = kp_plan_cap();
    $polys      = kp_ui_polys();

    /* --- آمار روز --- */
    $dw = ['day_index = %d']; $da = [$day];
    $day_rows = $wpdb->get_results($wpdb->prepare(
        "SELECT p.driver_id, COUNT(*) planned,
                COUNT(DISTINCT CASE WHEN a.status = 'تخلیه شده' THEN p.idbox END) done
         FROM $tp p LEFT JOIN {$p}t_actions a ON a.idbox = p.idbox AND a.action_date = %s
         WHERE p.day_index = %d GROUP BY p.driver_id ORDER BY planned DESC", $date, $day));
    $planned = 0; $done = 0; foreach ($day_rows as $r) { $planned += (int) $r->planned; $done += (int) $r->done; }

    if ($built) {
        kp_ui_flash('ok', 'برنامه به‌طور خودکار چیده شد: ' . kp_fa_digits($built['bins']) . ' کارتن در ' . kp_fa_digits($built['polys']) . ' پلیگون بین ' . kp_fa_digits($built['drivers']) . ' راننده و ' . kp_fa_digits(count($days_cfg)) . ' روز کاری.');
    }
    if (!$drivers) kp_ui_flash('err', 'هنوز راننده‌ای ثبت نشده؛ بعد از ثبت راننده، برنامه خودکار بین آن‌ها تقسیم می‌شود.');

    $avg_day = $drivers && $days_cfg ? $total_bins / count($drivers) / count($days_cfg) : 0;
    if ($avg_day > $cap) kp_ui_flash('err', 'بار هر راننده در روز (' . kp_fa_digits(round($avg_day)) . ') از ظرفیت تنظیم‌شده (' . kp_fa_digits($cap) . ') بیشتر است؛ راننده‌ی بیشتری اضافه کنید یا روز کاری را بیشتر کنید.');
    kp_ui_open('برنامه‌ی تخلیه', 'هر کارتن هفته‌ای یک بار (حدود ۴ بار در ماه) · چیدمان خودکار بر اساس راننده‌ها و پلیگون‌ها',
        '<form method="post" style="display:inline"><button class="kb-btn" name="kp_plan_rebuild" value="1" onclick="return confirm(\'برنامه از نو چیده شود؟ کارتن‌های قفل‌شده (دستی) سر جایشان می‌مانند.\')">⚙️ چیدمان مجدد</button></form> '
        . '<button type="button" class="kb-btn" onclick="kpxOpen(\'plSet\')">تنظیمات</button>');

    kp_ui_stats([
        ['کل کارتن‌های برنامه', kp_fa_digits($total_bins), '#2563eb'],
        ['روزهای کاری هفته', kp_fa_digits(count($days_cfg)), '#7c3aed'],
        ['میانگین هر راننده در روز', $avg_day ? kp_fa_digits(round($avg_day)) . ' کارتن' : '—', $avg_day > $cap ? '#dc2626' : '#16a34a'],
        ['بدون راننده', kp_fa_digits($nodriver), $nodriver ? '#ea580c' : '#16a34a'],
    ]);

    /* --- جدول «برنامه کاری خودروها» (مثل برگه‌ی کاغذی) --- */
    $G = kp_plan_grid_data();
    $built_at = (string) get_option('kp_plan_built_at', '');
    $gx = function ($fmt) use ($url) { return esc_url(wp_nonce_url($url(['kp_plan_csv' => 1, 'grid' => 1, 'fmt' => $fmt]), 'kp_plan_csv')); };
    ?>
<style>
.plgrid{width:100%;border-collapse:collapse;min-width:900px;text-align:center}
.plgrid th,.plgrid td{border:1px solid #d6dbe4;padding:8px 6px;vertical-align:middle}
.plgrid thead th{background:#f9d5c9;font-weight:800;color:#1f2937}
.plgrid .day{background:#f9d5c9;font-weight:800;font-size:16px;width:80px}
.plgrid .off{background:#fde047;color:#dc2626;font-weight:900;font-size:18px;cursor:pointer}
.plgrid .cell{cursor:pointer}.plgrid .cell:hover{background:#eff6ff}
.plgrid .pn{font-size:18px;font-weight:800;color:#0f172a}.plgrid .pd{font-size:12px;color:#475569;margin:2px 0}.plgrid .pc{font-weight:900;color:#dc2626;font-size:16px}
.plgrid .tot{font-weight:900;color:#16a34a;font-size:17px}.plgrid .cov{font-size:12px;color:#334155;text-align:right}
.plgrid tfoot td{background:#eef2ff;font-weight:900;color:#1d4ed8}
.plgrid .pv{display:inline-block;border-top:1px dashed #e2e8f0;padding-top:4px;margin-top:4px}.plgrid .pv:first-child{border-top:0;margin-top:0;padding-top:0}
@media print{body *{visibility:hidden}.plgridcard,.plgridcard *{visibility:visible}.plgridcard{position:absolute;inset:0;width:100%}.noprint{display:none!important}}
</style>
<div class="kb-card plgridcard" style="padding:14px 16px;margin-bottom:14px">
  <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:10px">
    <div style="font-size:21px;font-weight:900;color:#1d4ed8">برنامه کاری خودروهای جمع‌آوری پسماند خشک</div>
    <div style="font-weight:800;color:#a21caf">تاریخ بروزرسانی: <?php echo esc_html($built_at ? kp_jdate(substr($built_at, 0, 10)) : '—'); ?></div>
  </div>
  <div class="kb-scroll"><table class="plgrid">
    <thead><tr><th>ایام هفته</th>
      <?php foreach ($G['drivers'] as $id => $nm) { $w = $id ? kp_ui_workers($id) : ''; echo '<th>' . esc_html($nm) . ($w ? '<div style="font-weight:500;font-size:12px">کارگر: ' . esc_html($w) . '</div>' : '') . '</th>'; } ?>
      <th>جمع روز</th><th>توضیحات</th></tr></thead>
    <tbody>
    <?php foreach ($G['days'] as $d) { ?>
      <tr><td class="day"><?php echo esc_html($names[$d]); ?></td>
      <?php foreach ($G['drivers'] as $id => $nm) {
          $ps = $G['cells'][$d][$id] ?? [];
          if (!$ps) { echo '<td class="off noprint-hover" onclick="plCell(0,\'\',' . (int) $d . ',' . (int) $id . ')" title="برای قرار دادن پلیگون کلیک کنید">پوششی</td>'; continue; }
          echo '<td class="cell">';
          foreach ($ps as $pn) { $i = $G['info'][$pn] ?? ['name' => '?', 'desc' => '', 'n' => 0];
              $lk = !empty($G['locked'][$d . '-' . $pn]);
              echo '<div class="pv" onclick="plCell(' . (int) $pn . ',' . (int) $d . ',' . (int) $d . ',' . (int) $id . ',' . ($lk ? 1 : 0) . ')"><div class="pn">' . esc_html($i['name']) . ($lk ? ' 🔒' : '') . '</div><div class="pd">' . esc_html($i['desc']) . '</div><div class="pc">' . esc_html(kp_fa_digits($i['n'])) . '</div></div>';
          }
          echo '</td>';
      } ?>
      <td class="tot"><?php echo esc_html(kp_fa_digits($G['dtot'][$d])); ?></td>
      <td class="cov"><?php echo !empty($G['cover'][$d]) ? 'پوششی: ' . esc_html(implode('، ', $G['cover'][$d])) : ''; ?></td></tr>
    <?php } ?>
    </tbody>
    <tfoot><tr><td>تعداد کارتن پلاست</td>
      <?php foreach ($G['drivers'] as $id => $nm) echo '<td>' . esc_html(kp_fa_digits($G['rtot'][$id] ?? 0)) . '</td>'; ?>
      <td><?php echo esc_html(kp_fa_digits(array_sum($G['dtot']))); ?></td><td>مجموع</td></tr></tfoot>
  </table></div>
  <div class="noprint" style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px">
    <button type="button" class="kb-btn" onclick="window.print()">🖨 چاپ برنامه</button>
    <a class="kb-btn" href="<?php echo $gx('csv'); ?>">⬇ CSV</a><a class="kb-btn" href="<?php echo $gx('xlsx'); ?>">⬇ Excel</a><a class="kb-btn" href="<?php echo $gx('docx'); ?>">⬇ Word</a><a class="kb-btn" target="_blank" href="<?php echo $gx('pdf'); ?>">⬇ PDF</a>
    <button type="button" class="kb-btn" onclick="kpxOpen('plPoly')">⬡ تنظیم پلیگون‌ها (دفعات هفتگی و محدوده)</button>
    <span class="kb-mut" style="align-self:center">برای جابه‌جایی، روی هر پلیگون یا خانه‌ی «پوششی» کلیک کنید. با اضافه یا حذف راننده/پلیگون، جدول خودکار دوباره چیده می‌شود.</span>
  </div>
</div>
    <?php


    /* --- نوبت در تاریخ دلخواه --- */
    $hq  = trim(wp_unslash($_GET['hq'] ?? ''));
    $hjd = trim(wp_unslash($_GET['hjd'] ?? ''));
    $hd  = $hjd !== '' ? kp_jstr_to_g($hjd) : '';
    ?>
<div class="kb-card" style="padding:14px 16px;margin-bottom:14px">
  <div style="font-size:18px;font-weight:900;margin-bottom:4px">نوبت در تاریخ دلخواه</div>
  <div class="kb-mut" style="margin-bottom:10px">تاریخ (مثلاً ۱۴۰۵/۰۸/۲۰) و کد پسماند، کد کارتن، نام ساختمان، آدرس یا هر چیز دیگر را بنویسید تا ببینید آن روز نوبت کدام راننده بود و واقعاً چه اتفاقی افتاد.</div>
  <form method="get" class="noprint" style="display:flex;gap:8px;flex-wrap:wrap;align-items:end">
    <input type="hidden" name="page" value="karton-plan">
    <label>تاریخ (شمسی)<br><input name="hjd" value="<?php echo esc_attr($hjd); ?>" placeholder="۱۴۰۵/۰۸/۲۰" style="min-width:140px"></label>
    <label>جستجو<br><input name="hq" value="<?php echo esc_attr($hq); ?>" placeholder="کد پسماند، کد کارتن، ساختمان، آدرس..." style="min-width:260px"></label>
    <button class="kb-btn pri">نمایش</button>
  </form>
    <?php
    if ($hjd !== '' && !$hd) echo '<div class="kb-mut" style="margin-top:10px;color:#dc2626">تاریخ معتبر نیست؛ به شکل ۱۴۰۵/۰۸/۲۰ بنویسید.</div>';
    if ($hd) {
        $hday = kp_plan_day_of($hd);
        $H = kp_plan_hist_at($hd);
        $K = $p . 't_karton';
        $w = ['k.id_code IS NOT NULL']; $wa = [];
        if ($hq !== '') {
            list($sq, $sp) = kp_search_sql($hq,
                ["CAST(k.id_code AS CHAR)", "k.apartment_name", "k.phone", "k.address", "k.postal_code", "k.plaque", "CAST(k.polygon_number AS CHAR)"],
                [["SELECT 1 FROM {$p}t_contacts ct WHERE ct.idbox = k.id_code AND", ['ct.contact_name', 'ct.contact_phone', 'ct.full_address', 'ct.complex_name']]]);
            $w[] = $sq; $wa = $sp;
        }
        $sql = "SELECT k.id_code, k.phone, k.apartment_name, k.address, k.polygon_number FROM $K k WHERE " . implode(' AND ', $w) . " ORDER BY k.polygon_number, k.id_code LIMIT 300";
        $rows = $wa ? $wpdb->get_results($wpdb->prepare($sql, $wa)) : $wpdb->get_results($sql);
        /* پلیگون → راننده در آن روز هفته (از سابقه یا برنامه‌ی فعلی) */
        $pd = [];
        if ($H) { foreach ($H['c'] as $c) if ($c[0] === $hday) $pd[$c[2]][] = $c[1]; }
        else { foreach ((array) $wpdb->get_results($wpdb->prepare("SELECT polygon_number, driver_id FROM {$p}t_pcells WHERE day_index=%d", $hday)) as $r) $pd[(int) $r->polygon_number][] = (int) $r->driver_id; }
        $act = [];
        foreach ((array) $wpdb->get_results($wpdb->prepare("SELECT idbox, driver_id, status, action_time FROM {$p}t_actions WHERE action_date=%s ORDER BY id", $hd)) as $r) $act[(int) $r->idbox][] = $r;
        echo '<div style="margin:12px 0 8px;font-weight:800">' . esc_html($names[$hday]) . ' ' . esc_html(kp_jdate($hd)) . ' — ' . esc_html(kp_fa_digits(count($rows))) . ' کارتن</div>';
        if ($H) echo '<div class="kb-mut" style="margin-bottom:8px">بر اساس چیدمان ثبت‌شده در ' . esc_html(kp_jdate(substr($H['t'], 0, 10))) . ($H['early'] ? ' (قدیمی‌ترین سابقه‌ی موجود؛ قبل از آن سابقه‌ای ثبت نشده بود)' : '') . '</div>';
        else echo '<div class="kb-mut" style="margin-bottom:8px">هنوز سابقه‌ای ثبت نشده؛ بر اساس برنامه‌ی فعلی نمایش داده شد. از این به بعد هر تغییر برنامه نگه داشته می‌شود.</div>';
        echo '<div class="kb-scroll"><table class="kb-table"><thead><tr><th>کد کارتن</th><th>کد پسماند</th><th>ساختمان</th><th>آدرس</th><th>شماره پلیگون</th><th>راننده‌ی نوبت</th><th>اقدام ثبت‌شده در آن روز</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            $ids = array_unique($pd[(int) $r->polygon_number] ?? []);
            $nm = [];
            foreach ($ids as $i) $nm[] = $i ? ($dname[$i] ?? ('راننده ' . $i)) : 'بدون راننده';
            $ac = [];
            foreach ($act[(int) $r->id_code] ?? [] as $a) $ac[] = $a->status . ' — ' . ($dname[(int) $a->driver_id] ?? '') . ($a->action_time ? ' (' . substr($a->action_time, 0, 5) . ')' : '');
            echo '<tr><td>' . esc_html($r->id_code) . '</td><td>' . esc_html($r->phone) . '</td><td>' . esc_html($r->apartment_name) . '</td><td>' . esc_html($r->address) . '</td><td>' . esc_html($r->polygon_number ?: '—') . '</td><td>' . esc_html($nm ? implode('، ', $nm) : 'در این روز نوبتی نداشت') . '</td><td>' . esc_html($ac ? implode('؛ ', $ac) : '—') . '</td></tr>';
        }
        if (!$rows) echo '<tr><td colspan="7" class="kb-mut">کارتنی پیدا نشد.</td></tr>';
        echo '</tbody></table></div>';
    }
    echo '</div>';
    /* --- ماتریس هفته --- */
    $ws = kp_sc_week_start($date);
    $mx = [];
    foreach ((array) $wpdb->get_results("SELECT driver_id, day_index, COUNT(*) c FROM $tp GROUP BY driver_id, day_index") as $r) $mx[(int) $r->driver_id][(int) $r->day_index] = (int) $r->c;
    $dn = [];
    foreach ((array) $wpdb->get_results($wpdb->prepare(
        "SELECT p.driver_id, DAYOFWEEK(a.action_date) % 7 AS di, COUNT(DISTINCT a.idbox) c
         FROM {$p}t_actions a JOIN $tp p ON p.idbox = a.idbox
         WHERE a.status = 'تخلیه شده' AND a.action_date BETWEEN %s AND %s AND (DAYOFWEEK(a.action_date) % 7) = p.day_index
         GROUP BY p.driver_id, di", $ws, kp_sc_add_days($ws, 6))) as $r) $dn[(int) $r->driver_id][(int) $r->di] = (int) $r->c;
    ?>
<div class="kb-card kb-tablecard" style="margin-bottom:14px">
  <div class="kb-tablehead"><b>برنامه‌ی هفته (<?php echo esc_html(kp_jdate($ws)); ?> تا <?php echo esc_html(kp_jdate(kp_sc_add_days($ws, 6))); ?>)</b>
    <span class="kb-mut">هر خانه: انجام‌شده / برنامه — برای دیدن فهرست روی روز کلیک کنید</span></div>
  <div class="kb-scroll"><table class="kb-table">
    <thead><tr><th>راننده</th><?php foreach ($days_cfg as $di) { $dd = kp_sc_add_days($ws, $di); echo '<th style="text-align:center"><a href="' . esc_url($url(['d' => $dd, 'pg' => 1])) . '" style="text-decoration:none' . ($dd === $date ? ';font-weight:900;color:#1976d2' : '') . '">' . esc_html($names[$di]) . '<div class="kb-mut">' . esc_html(kp_jdate($dd)) . '</div></a></th>'; } ?><th>جمع هفته</th></tr></thead>
    <tbody>
    <?php
    $ids = array_keys($mx);
    usort($ids, function ($a, $b) use ($dname) { return strcmp($a ? ($dname[$a] ?? '') : 'ی', $b ? ($dname[$b] ?? '') : 'ی'); });
    if (!$ids) echo '<tr><td colspan="' . (count($days_cfg) + 2) . '" class="kb-empty">برنامه‌ای نیست؛ ابتدا کارتن و راننده ثبت کنید.</td></tr>';
    foreach ($ids as $id) { $sumP = 0; $sumD = 0; ?>
      <tr><td><b><?php echo esc_html($id ? ($dname[$id] ?? '—') : 'بدون راننده'); ?></b><?php if ($id && kp_ui_workers($id)) echo '<div class="kb-mut">👷 ' . esc_html(kp_ui_workers($id)) . '</div>'; ?></td>
      <?php foreach ($days_cfg as $di) {
          $pl = $mx[$id][$di] ?? 0; $dd = $dn[$id][$di] ?? 0; $sumP += $pl; $sumD += $dd;
          $past = kp_sc_add_days($ws, $di) <= $today;
          $col = !$pl ? '#94a3b8' : ($dd >= $pl ? '#16a34a' : ($past ? ($dd ? '#ea580c' : '#dc2626') : '#475569'));
          echo '<td style="text-align:center"><a href="' . esc_url($url(['d' => kp_sc_add_days($ws, $di), 'driver' => $id ?: -1, 'pg' => 1])) . '" style="text-decoration:none;font-weight:700;color:' . $col . '">' . ($pl ? kp_fa_digits($dd) . ' / ' . kp_fa_digits($pl) : '—') . '</a></td>';
      } ?>
      <td style="text-align:center"><b><?php echo kp_fa_digits($sumD) . ' / ' . kp_fa_digits($sumP); ?></b></td></tr>
    <?php } ?>
    </tbody></table></div>
</div>

<div class="kb-card" style="padding:14px 16px;margin-bottom:14px">
  <form method="get" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
    <input type="hidden" name="page" value="karton-plan">
    <div style="display:flex;gap:6px;align-items:flex-end">
      <a class="kb-btn" href="<?php echo esc_url($url(['d' => kp_sc_add_days($date, -1), 'pg' => 1])); ?>">‹ روز قبل</a>
      <a class="kb-btn" href="<?php echo esc_url($url(['d' => $today, 'pg' => 1])); ?>">امروز</a>
      <a class="kb-btn" href="<?php echo esc_url($url(['d' => kp_sc_add_days($date, 1), 'pg' => 1])); ?>">روز بعد ›</a>
    </div>
    <label>تاریخ (شمسی)<input name="jd" value="<?php echo esc_attr(kp_jdate($date, false)); ?>" style="width:130px"></label>
    <label>راننده<select name="driver"><option value="0">همه</option><option value="-1"<?php selected($fdrv, -1); ?>>بدون راننده</option><?php foreach ($drivers as $d) echo '<option value="' . (int) $d->id . '"' . selected($fdrv, (int) $d->id, false) . '>' . esc_html($d->full_name) . '</option>'; ?></select></label>
    <label>پلیگون<select name="poly"><option value="0">همه</option><?php foreach ($polys as $n => $pp) echo '<option value="' . (int) $n . '"' . selected($fpoly, (int) $n, false) . '>' . esc_html('پلیگون ' . $n . ($pp['name'] !== '' ? ' — ' . $pp['name'] : '')) . '</option>'; ?></select></label>
    <label>وضعیت<select name="st"><option value="">همه</option><option value="todo"<?php selected($fst, 'todo'); ?>>انجام نشده</option><option value="done"<?php selected($fst, 'done'); ?>>تخلیه شده</option></select></label>
    <button class="kb-btn pri" style="height:40px">نمایش</button>
    <?php foreach (['csv' => '⬇ CSV', 'xlsx' => '⬇ Excel', 'docx' => '⬇ Word', 'pdf' => '⬇ PDF'] as $fm => $fl) echo '<a class="kb-btn" style="height:40px;display:inline-flex;align-items:center"' . ($fm === 'pdf' ? ' target="_blank"' : '') . ' href="' . esc_url(wp_nonce_url($url(['kp_plan_csv' => 1, 'fmt' => $fm]), 'kp_plan_csv')) . '">' . $fl . '</a>'; ?>
  </form>
</div>
    <?php

    /* --- جدول روز --- */
    $all_rows = kp_plan_day_query($day, $fdrv, $fpoly, 100000, 0);
    $ids = array_map(function ($r) { return (int) $r->idbox; }, $all_rows);
    $acts = []; $month = []; $last = [];
    if ($ids) {
        $in = implode(',', $ids);
        foreach ((array) $wpdb->get_results($wpdb->prepare(
            "SELECT a.idbox, a.status, a.action_time, a.driver_id, d.full_name FROM {$p}t_actions a LEFT JOIN {$p}t_drivers d ON d.id = a.driver_id
             WHERE a.action_date = %s AND a.idbox IN ($in) ORDER BY a.action_time ASC", $date)) as $r) $acts[(int) $r->idbox][] = $r;
        /* ماه شمسی تاریخ انتخابی */
        list($jy, $jm) = kp_g2j((int) substr($date, 0, 4), (int) substr($date, 5, 2), (int) substr($date, 8, 2));
        $a = kp_j2g($jy, $jm, 1); $ny = $jm == 12 ? $jy + 1 : $jy; $nm = $jm == 12 ? 1 : $jm + 1; $b = kp_j2g($ny, $nm, 1);
        $m1 = sprintf('%04d-%02d-%02d', $a[0], $a[1], $a[2]); $m2 = date('Y-m-d', strtotime('-1 day', strtotime(sprintf('%04d-%02d-%02d', $b[0], $b[1], $b[2]))));
        foreach ((array) $wpdb->get_results($wpdb->prepare(
            "SELECT idbox, COUNT(DISTINCT action_date) c FROM {$p}t_actions WHERE status='تخلیه شده' AND action_date BETWEEN %s AND %s AND idbox IN ($in) GROUP BY idbox", $m1, $m2)) as $r) $month[(int) $r->idbox] = (int) $r->c;
        foreach ((array) $wpdb->get_results(
            "SELECT a.idbox, a.status, a.action_date FROM {$p}t_actions a JOIN (SELECT idbox, MAX(id) mid FROM {$p}t_actions WHERE idbox IN ($in) GROUP BY idbox) m ON a.id = m.mid") as $r) $last[(int) $r->idbox] = $r;
    }
    $isdone = function ($id) use ($acts) { foreach ($acts[$id] ?? [] as $x) if ($x->status === 'تخلیه شده') return true; return false; };
    $list = [];
    foreach ($all_rows as $r) {
        $d = $isdone((int) $r->idbox);
        if ($fst === 'done' && !$d) continue;
        if ($fst === 'todo' && $d) continue;
        $list[] = $r;
    }
    $count = count($list);
    $page_rows = array_slice($list, ($paged - 1) * $per, $per);
    $pages = max(1, (int) ceil($count / $per));

    $stat_color = ['تخلیه شده' => '#16a34a', 'مسترد شده' => '#eab308', 'نیاز به پیگیری' => '#db2777', 'خراب' => '#475569'];
    ?>
<div class="kb-card" style="padding:14px 16px;margin-bottom:14px">
  <div style="font-size:18px;font-weight:800;margin-bottom:8px"><?php echo esc_html($names[$day] . ' ' . kp_jdate($date)); ?><?php if ($date === $today) echo ' ' . kp_ui_badge('امروز', '#1976d2'); ?>
    <span style="font-weight:600;color:#475569;font-size:15px"> — برنامه: <?php echo kp_fa_digits($planned); ?> · تخلیه‌شده: <?php echo kp_fa_digits($done); ?> (<?php echo $planned ? kp_fa_digits(round($done * 100 / $planned)) : '۰'; ?>٪) · مانده: <?php echo kp_fa_digits($planned - $done); ?></span></div>
  <?php if (!in_array($day, $days_cfg, true)) echo '<div class="kb-mut">این روز جزو روزهای کاری نیست.</div>'; ?>
  <div style="display:flex;gap:10px;flex-wrap:wrap">
    <?php foreach ($day_rows as $r) { $pc = $r->planned ? round($r->done * 100 / $r->planned) : 0; $id = (int) $r->driver_id; ?>
      <a href="<?php echo esc_url($url(['driver' => $id ?: -1, 'pg' => 1])); ?>" style="text-decoration:none;color:inherit;flex:1 1 200px;border:1px solid #e2e8f0;border-radius:14px;padding:10px 12px;background:#f8fafc">
        <b><?php echo esc_html($id ? ($dname[$id] ?? '—') : 'بدون راننده'); ?></b><?php if ($id && kp_ui_workers($id)) echo '<div class="kb-mut">👷 ' . esc_html(kp_ui_workers($id)) . '</div>'; ?>
        <div style="margin:6px 0;height:8px;background:#e2e8f0;border-radius:6px;overflow:hidden"><div style="width:<?php echo (int) $pc; ?>%;height:100%;background:#16a34a"></div></div>
        <span class="kb-mut"><?php echo kp_fa_digits($r->done) . ' از ' . kp_fa_digits($r->planned) . ' (' . kp_fa_digits($pc) . '٪)'; ?></span>
      </a>
    <?php } ?>
  </div>
</div>

<div class="kb-card kb-tablecard">
  <div class="kb-tablehead"><b><?php echo kp_fa_digits($count); ?> کارتن</b><span class="kb-mut">صفحه <?php echo kp_fa_digits($paged) . ' از ' . kp_fa_digits($pages); ?></span></div>
  <div class="kb-scroll"><table class="kb-table">
    <thead><tr><th>ردیف</th><th>کد</th><th>مجتمع / آدرس</th><th>پلیگون</th><th>راننده</th><th>وضعیت در این روز</th><th>این ماه</th><th>آخرین اقدام</th><th class="kb-act-h">عملیات</th></tr></thead>
    <tbody>
    <?php if (!$page_rows) echo '<tr><td colspan="9" class="kb-empty">کارتنی برای این روز و فیلتر نیست.</td></tr>'; ?>
    <?php foreach ($page_rows as $r) {
        $id = (int) $r->idbox; $xs = $acts[$id] ?? []; $m = $month[$id] ?? 0; $l = $last[$id] ?? null; ?>
      <tr>
        <td><?php echo kp_fa_digits((int) $r->seq); ?></td>
        <td><span class="kb-key"><?php echo (int) $id; ?></span><?php if ($r->locked) echo ' <span title="جابه‌جایی دستی">🔒</span>'; ?><?php if ($r->waste_code) echo '<div class="kb-mut">پسماند: ' . esc_html($r->waste_code) . '</div>'; ?></td>
        <td class="kb-cell-wrap"><b><?php echo esc_html($r->apartment_name ?: '—'); ?></b><div class="kb-mut"><?php echo esc_html(trim($r->area . ' ' . $r->address . ($r->plaque ? ' پلاک ' . $r->plaque : ''))); ?></div></td>
        <td><?php echo $r->polygon_number ? kp_ui_poly_badge($r->polygon_number) : '<span class="kb-mut">—</span>'; ?></td>
        <td><?php echo $r->driver_id ? esc_html($r->driver_name) : kp_ui_badge('بدون راننده', '#ea580c'); ?></td>
        <td><?php
            if (!$xs) echo $date > $today ? '<span class="kb-mut">در انتظار</span>' : kp_ui_badge($date === $today ? 'هنوز انجام نشده' : 'انجام نشد', '#dc2626');
            foreach ($xs as $x) echo kp_ui_badge($x->status . ' ' . kp_fa_digits(substr($x->action_time, 0, 5)) . ($x->full_name ? ' · ' . $x->full_name : ''), $stat_color[$x->status] ?? '#0891b2') . ' ';
        ?></td>
        <td><b style="color:<?php echo $m >= 4 ? '#16a34a' : ($m >= 1 ? '#ea580c' : '#64748b'); ?>"><?php echo kp_fa_digits($m); ?> از ۴</b></td>
        <td><?php echo $l ? kp_ui_badge($l->status, $stat_color[$l->status] ?? '#0891b2') . '<div class="kb-mut">' . esc_html(kp_jdate($l->action_date)) . '</div>' : '<span class="kb-mut">—</span>'; ?></td>
        <td class="kb-actions">
          <button type="button" class="kb-ic" onclick="plMove(<?php echo $id; ?>,<?php echo (int) $r->day_index; ?>,<?php echo (int) $r->driver_id; ?>)">↔ جابه‌جایی</button>
          <?php if ($r->locked) { ?><form method="post" style="display:inline"><input type="hidden" name="idbox" value="<?php echo $id; ?>"><button class="kb-ic" name="kp_plan_unlock" title="برداشتن قفل">🔓</button></form><?php } ?>
        </td>
      </tr>
    <?php } ?>
    </tbody></table></div>
  <?php if ($pages > 1) { ?><div style="padding:12px;display:flex;gap:6px;flex-wrap:wrap;justify-content:center">
    <?php for ($i = 1; $i <= $pages; $i++) echo '<a class="kb-btn' . ($i === $paged ? ' pri' : '') . '" href="' . esc_url($url(['pg' => $i])) . '">' . kp_fa_digits($i) . '</a>'; ?></div><?php } ?>
</div>
    <?php
    kp_ui_modal_open('plSet', 'تنظیمات برنامه‌ی تخلیه'); ?>
      <form method="post">
        <div style="font-weight:700;margin-bottom:6px">روزهای کاری هفته</div>
        <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:14px">
          <?php foreach ($names as $i => $nm) echo '<label style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="days[]" value="' . $i . '"' . (in_array($i, $days_cfg, true) ? ' checked' : '') . '> ' . esc_html($nm) . '</label>'; ?>
        </div>
        <label>ظرفیت هر راننده در روز (کارتن، فقط برای هشدار)<input type="number" name="cap" min="10" value="<?php echo (int) $cap; ?>"></label>
        <div class="kb-mut" style="margin:10px 0">هر کارتن هفته‌ای یک بار تخلیه می‌شود (ماه‌های ۳۰ و ۳۱ روزه ۴ تا ۵ بار). با تغییر راننده‌ها، اختصاص پلیگون، کارتن‌ها یا این تنظیمات، برنامه خودکار دوباره چیده می‌شود. «روز جمع‌آوری» هر کارتن هم با برنامه هم‌خوان می‌شود.</div>
        <div class="kb-df"><button class="kb-btn pri" name="kp_plan_settings">ذخیره</button><button type="button" class="kb-btn" onclick="kpxClose('plSet')">انصراف</button></div>
      </form>
      <form method="post" style="margin-top:10px"><label style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="reset_locks" value="1"> هنگام چیدمان مجدد، قفل‌های دستی هم پاک شود</label>
        <button class="kb-btn" name="kp_plan_rebuild" value="1" style="margin-top:8px">⚙️ چیدمان مجدد با این گزینه</button></form>
    <?php kp_ui_modal_close();

    kp_ui_modal_open('plCell', 'جابه‌جایی پلیگون در جدول هفتگی'); ?>
      <form method="post">
        <input type="hidden" name="from_day" id="plcFrom">
        <div class="kb-grid3">
          <label>پلیگون<select name="poly" id="plcPoly"><?php foreach ($G['info'] as $pn => $i) echo '<option value="' . (int) $pn . '">' . esc_html($i['name'] . ' — ' . kp_fa_digits($i['n']) . ' کارتن') . '</option>'; ?></select></label>
          <label>روز<select name="day" id="plcDay"><?php foreach ($G['days'] as $d) echo '<option value="' . (int) $d . '">' . esc_html($names[$d]) . '</option>'; ?></select></label>
          <label>راننده<select name="driver" id="plcDrv"><option value="0">— بدون راننده —</option><?php foreach ($drivers as $d) echo '<option value="' . (int) $d->id . '">' . esc_html($d->full_name) . '</option>'; ?></select></label>
        </div>
        <div class="kb-mut" style="margin:8px 0">خانه قفل می‌شود و در چیدمان‌های بعدی سر جایش می‌ماند.</div>
        <div class="kb-df"><button class="kb-btn pri" name="kp_plan_cell_move" value="1">ذخیره</button>
          <button class="kb-btn" id="plcUnlock" name="kp_plan_cell_unlock" value="1" style="display:none">🔓 برداشتن قفل</button>
          <button type="button" class="kb-btn" onclick="kpxClose('plCell')">انصراف</button></div>
      </form>
    <?php kp_ui_modal_close();

    kp_ui_modal_open('plPoly', 'تنظیم پلیگون‌ها'); ?>
      <form method="post">
        <div class="kb-mut" style="margin-bottom:8px">«دفعات در هفته»: پلیگون‌های پرکارتن می‌توانند هفته‌ای ۲ یا ۳ بار تخلیه شوند (در روزهای دور از هم). «محدوده»: متنی که در جدول زیر نام پلیگون چاپ می‌شود؛ اگر خالی باشد از مناطق کارتن‌ها ساخته می‌شود.</div>
        <div style="max-height:55vh;overflow:auto"><table class="kb-table">
          <thead><tr><th>پلیگون</th><th>کارتن</th><th>دفعات در هفته</th><th>محدوده</th></tr></thead><tbody>
          <?php $dsc = get_option('kp_plan_desc'); $dsc = is_array($dsc) ? $dsc : [];
          foreach ($G['info'] as $pn => $i) { echo '<tr><td><b>' . esc_html($i['name']) . '</b></td><td>' . esc_html(kp_fa_digits($i['n'])) . '</td><td><select name="visits[' . (int) $pn . ']">';
              for ($v = 1; $v <= 3; $v++) echo '<option value="' . $v . '"' . selected($i['visits'], $v, false) . '>' . esc_html(kp_fa_digits($v)) . '</option>';
              echo '</select></td><td><input name="desc[' . (int) $pn . ']" value="' . esc_attr($dsc[$pn] ?? '') . '" placeholder="' . esc_attr($i['desc']) . '" style="width:100%"></td></tr>'; } ?>
          </tbody></table></div>
        <div class="kb-df"><button class="kb-btn pri" name="kp_plan_polyset" value="1">ذخیره و چیدمان مجدد</button><button type="button" class="kb-btn" onclick="kpxClose('plPoly')">انصراف</button></div>
      </form>
    <?php kp_ui_modal_close();

    kp_ui_modal_open('plMove', 'جابه‌جایی کارتن (قفل می‌شود)'); ?>
      <form method="post">
        <input type="hidden" name="idbox" id="plId">
        <div class="kb-grid3">
          <label>روز<select name="day" id="plDay"><?php foreach ($names as $i => $nm) echo '<option value="' . $i . '">' . esc_html($nm) . '</option>'; ?></select></label>
          <label>راننده<select name="driver" id="plDrv"><option value="0">— بدون راننده —</option><?php foreach ($drivers as $d) echo '<option value="' . (int) $d->id . '">' . esc_html($d->full_name) . '</option>'; ?></select></label>
        </div>
        <div class="kb-mut" style="margin:8px 0">کارتن قفل می‌شود و در چیدمان‌های بعدی سر جایش می‌ماند.</div>
        <div class="kb-df"><button class="kb-btn pri" name="kp_plan_move" value="1">ذخیره</button><button type="button" class="kb-btn" onclick="kpxClose('plMove')">انصراف</button></div>
      </form>
    <?php kp_ui_modal_close(); ?>
<script>
window.plCell=function(pn,from,day,drv,lk){document.getElementById('plcPoly').value=pn||document.getElementById('plcPoly').options[0].value;document.getElementById('plcFrom').value=pn?from:'';document.getElementById('plcDay').value=day;document.getElementById('plcDrv').value=drv||0;document.getElementById('plcUnlock').style.display=lk?'':'none';kpxOpen('plCell');};
window.plMove=function(id,day,drv){document.getElementById('plId').value=id;document.getElementById('plDay').value=day;document.getElementById('plDrv').value=drv||0;kpxOpen('plMove');};
</script>
<?php
    kp_ui_close();
}
