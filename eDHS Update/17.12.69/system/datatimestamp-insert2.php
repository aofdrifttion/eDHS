<?php

if (!function_exists('cleanNum')) {
    function cleanNum($val) {
        if ($val === null || $val === '') return 0.0;
        if (is_numeric($val)) return (float)$val;
        if (is_string($val)) {
            $val = trim(str_replace([',', ' '], '', $val));
            if (is_numeric($val)) return (float)$val;
        }
        return 0.0;
    }
}

if (!function_exists('formatMoney')) {
    function formatMoney($val, $decimals = 2) {
        return number_format(cleanNum($val), $decimals);
    }
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
ignore_user_abort(true);
set_time_limit(0); // No time limit

require './database_config/config.php';
require_once './database_config/db_helper.php';
require_once './includes/cr_migration_helper.php';
require_once './includes/sss_migration_helper.php';
if (file_exists(__DIR__ . '/includes/plugin_rehab_hook.php')) {
    require_once __DIR__ . '/includes/plugin_rehab_hook.php';
} elseif (file_exists('./includes/plugin_rehab_hook.php')) {
    require_once './includes/plugin_rehab_hook.php';
}

if (!function_exists('rehab_hook_sync_vns')) {
    function rehab_hook_sync_vns($conn, $targets, $visit_type = 'AUTO') {
        return 0;
    }
}

// รับประกันว่าตารางประวัติการแบ่งจ่าย (imr_tb_payment_history) มีอยู่เสมอ (Zero-Config Auto-Migration)
if (function_exists('ensure_payment_history_table')) {
    ensure_payment_history_table($conn);
}
if (function_exists('ensure_cr_tables')) {
    ensure_cr_tables($conn);
}

if (!function_exists('parseToThaiDateRange')) {
    function parseToThaiDateRange($startDate, $endDate) {
        if (empty($startDate) || empty($endDate)) return null;
        $parseDate = function($d) {
            $d = trim($d);
            if (strpos($d, '-') !== false) {
                $parts = explode('-', $d);
                if (count($parts) == 3) {
                    $y = intval($parts[0]);
                    $m = str_pad(intval($parts[1]), 2, '0', STR_PAD_LEFT);
                    $day = str_pad(intval($parts[2]), 2, '0', STR_PAD_LEFT);
                    if ($y < 2400) $y += 543;
                    return "$y-$m-$day";
                }
            } elseif (strpos($d, '/') !== false) {
                $parts = explode('/', $d);
                if (count($parts) == 3) {
                    $day = str_pad(intval($parts[0]), 2, '0', STR_PAD_LEFT);
                    $m = str_pad(intval($parts[1]), 2, '0', STR_PAD_LEFT);
                    $y = intval($parts[2]);
                    if ($y < 2400) $y += 543;
                    return "$y-$m-$day";
                }
            }
            return null;
        };
        $start_th = $parseDate($startDate);
        $end_th = $parseDate($endDate);
        if ($start_th && $end_th) {
            return ['start_th' => $start_th, 'end_th' => $end_th];
        }
        return null;
    }
}

if (!function_exists('getMonthsInRange')) {
    function getMonthsInRange($startDate, $endDate) {
        $months = [];
        $ts_curr = strtotime($startDate);
        $ts_end = strtotime($endDate);
        if ($ts_curr && $ts_end) {
            while ($ts_curr <= $ts_end) {
                $m_txt = intval(date('n', $ts_curr)) . '-' . date('Y', $ts_curr);
                $months[$m_txt] = true;
                $ts_curr = strtotime('+1 month', strtotime(date('Y-m-01', $ts_curr)));
            }
        }
        return !empty($months) ? array_keys($months) : [];
    }
}

if (!function_exists('thai_date_short')) {
    function thai_date_short($time){   // 19  ธ.ค. 2556a   2022-05-24
        $y = substr($time,0,4);
        $yyyy = $y+543;
        $d = substr($time,8,2);
        $m = substr($time,5,2);

        if($m == '01'){
            $mtxt = 'ม.ค.';
        }elseif ($m == '02') {
            $mtxt = 'ก.พ.';
        }elseif ($m == '03') {
            $mtxt = 'มี.ค.';
        }elseif ($m == '04') {
            $mtxt = 'เม.ย.';
        }elseif ($m == '05') {
            $mtxt = 'พ.ค.';
        }elseif ($m == '06') {
            $mtxt = 'มิ.ย.';
        }elseif ($m == '07') {
            $mtxt = 'ก.ค.';
        }elseif ($m == '08') {
            $mtxt = 'ส.ค.';
        }elseif ($m == '09') {
            $mtxt = 'ก.ย.';
        }elseif ($m == '10') {
            $mtxt = 'ต.ค.';
        }elseif ($m == '11') {
            $mtxt = 'พ.ย.';
        }elseif ($m == '12') {
            $mtxt = 'ธ.ค.';
        }else{
            $mtxt = '';
        }

        $thai_date_return = $d.' '.$mtxt.' '.$yyyy;
        return $thai_date_return;
    }
}

        if (!function_exists('parseThaiDate')) {
            function parseThaiDate($dateStr) {
                $dateStr = trim((string)$dateStr);
                if (empty($dateStr) || $dateStr === '-') return null;

                // Extract DD/MM/YYYY pattern if surrounded by other characters (e.g. mobile field or receipt info)
                if (preg_match('/(\d{1,2})\/(\d{1,2})\/(\d{4})/', $dateStr, $matches)) {
                    $d = (int)$matches[1];
                    $m = (int)$matches[2];
                    $y = (int)$matches[3];
                    if ($y > 2400) {
                        $y -= 543;
                    }
                    if ($d >= 1 && $d <= 31 && $m >= 1 && $m <= 12 && $y > 1900) {
                        try {
                            return new DateTime(sprintf('%04d-%02d-%02d', $y, $m, $d));
                        } catch (Exception $e) {
                            return null;
                        }
                    }
                }

                // Format YYYY-MM-DD or YYYY-MM-DD HH:MM:SS
                if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $dateStr, $matches)) {
                    $y = (int)$matches[1];
                    $m = (int)$matches[2];
                    $d = (int)$matches[3];
                    if ($y > 2400) {
                        $y -= 543;
                    }
                    if ($d >= 1 && $d <= 31 && $m >= 1 && $m <= 12 && $y > 1900) {
                        try {
                            return new DateTime(sprintf('%04d-%02d-%02d', $y, $m, $d));
                        } catch (Exception $e) {
                            return null;
                        }
                    }
                }

                return null;
            }
        }

if (!function_exists('fundLabel')) {
    function fundLabel($source) {
        if (strpos($source, 'UCS') !== false) {
            return 'UCS';
        } elseif (strpos($source, 'SSS') !== false) {
            return 'SSS';
        } elseif (strpos($source, 'OFC') !== false) {
            return 'OFC';
        } elseif (strpos($source, 'LGO') !== false) {
            return 'LGO';
        } else {
            return '';
        }
    }
}

if (!function_exists('getSourceShort')) {
    function getSourceShort($source) {
        if (strpos($source, 'UCS') !== false) return 'UCS';
        if (strpos($source, 'SSS') !== false) return 'SSS';
        if (strpos($source, 'OFC') !== false) return 'OFC';
        if (strpos($source, 'LGO') !== false) return 'LGO';
        return 'ไม่ระบุ';
    }
}

        if (isset($_POST['action']) && $_POST['action'] == 'save_new_debtor') {

            // รับค่าจากฟอร์ม
            $patient_type = $_POST['patient_type'];
            $accountcode = $_POST['accountcode'];
            $accountname = $_POST['accountname'];
            $hospcode = $_POST['hospcode'];
            $monthtxt = $_POST['monthtxt'];
            $totalall = !empty($_POST['totalall']) ? floatval($_POST['totalall']) : 0.00;

            // ---------------------------------------------------------
            // 💡 ระบบแปลงวันที่ (เช่น "1-2018" -> "1/01/2561")
            // ---------------------------------------------------------
            $formatted_date = "";
            if (!empty($monthtxt)) {
                $date_parts = explode('-', $monthtxt); // แยกเดือนกับปีด้วยขีด (-)
                if (count($date_parts) == 2) {
                    $m = str_pad($date_parts[0], 2, "0", STR_PAD_LEFT); // เติม 0 ให้เดือนถ้าเป็นเลขตัวเดียว เช่น 1 -> 01
                    $y = (int)$date_parts[1] + 543; // บวก 543 ให้กลายเป็นปี พ.ศ.
                    $formatted_date = "01/" . $m . "/" . $y; // ประกอบร่างให้กลายเป็น 1/MM/YYYY
                }
            }

            // 💡 สุ่มเลข 12 หลักสำหรับ vn (ปีเดือนวันชั่วโมงนาทีวินาที) ป้องกันการซ้ำ
            $vn = date('ymdHis');

            // 💡 สุ่มเลข 3 หลัก สำหรับฟิลด์ no
            $no = rand(100, 999); // จะได้เลข 100 - 999

            $hn = $_POST['hn'];
            $cid = $_POST['cid'];
            $mobile = $_POST['mobile'];

            if ($patient_type === 'OPD') {
                $table = 'imr_tb_debtor_rights_opd';
                $date_col = 'vstdate'; // คอลัมน์สำหรับ OPD
            } else {
                $table = 'imr_tb_debtor_rights_ipd';
                $date_col = 'dchdate'; // คอลัมน์สำหรับ IPD
            }

            $income = $totalall;
            $uc_money = $totalall;
            $debit = $totalall;

            $sql = "INSERT INTO $table (no, vn, hn, cid, accountcode, accountname, income, uc_money, debit, totalall, mobile, hospcode, monthtxt, $date_col)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);

            if ($stmt) {

                $stmt->bind_param("ssssssdddsssss", $no, $vn, $hn, $cid, $accountcode, $accountname, $income, $uc_money, $debit, $totalall, $mobile, $hospcode, $monthtxt, $formatted_date);

                if ($stmt->execute()) {
                    if (function_exists('system_log')) {
                        system_log($conn, 'ตั้งลูกหนี้/รับชำระ', 'CREATE', "เพิ่มลูกหนี้ใหม่ (ประเภท: $patient_type, รหัสผังบัญชี: $accountcode)");
                    }
                    echo json_encode(['status' => 'success', 'message' => 'เพิ่มข้อมูลผังบัญชีใหม่เรียบร้อยแล้ว']);
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'บันทึกไม่สำเร็จ: ' . $stmt->error]);
                }
                $stmt->close();
            } else {
                echo json_encode(['status' => 'error', 'message' => 'เตรียมคำสั่ง SQL ไม่สำเร็จ: ' . $conn->error]);
            }

            exit();
        }





        if (isset($_POST['action_delete_partial'])) {

            if (function_exists('ensure_payment_history_table')) {
                ensure_payment_history_table($conn);
            }

            // รับค่าตัวแปร
            $id = mysqli_real_escape_string($conn, (string)($_POST['id'] ?? ''));
            $vn = mysqli_real_escape_string($conn, (string)($_POST['vn'] ?? ''));
            $type = mysqli_real_escape_string($conn, (string)($_POST['type'] ?? 'OPD'));

            $main_table = ($type == 'OPD') ? 'imr_tb_debtor_rights_opd' : 'imr_tb_debtor_rights_ipd';
            $pk_col = ($type == 'OPD') ? 'vn' : 'an';

            try {
                // 1. สั่งลบข้อมูล
                $sql_del = "DELETE FROM imr_tb_payment_history WHERE id = '$id'";
                if (!mysqli_query($conn, $sql_del)) {
                    echo "Error deleting: " . mysqli_error($conn);
                    exit;
                }

                // 2. คำนวณยอดรวมใหม่
                $sql_sum = "SELECT SUM(pay_amount) as total FROM imr_tb_payment_history WHERE ref_vn_an = '$vn'";
                $res_sum = mysqli_query($conn, $sql_sum);
                $row_sum = ($res_sum) ? mysqli_fetch_assoc($res_sum) : null;
                $total_paid = ($row_sum && $row_sum['total']) ? floatval(cleanNum($row_sum['total'])) : 0.0;

                // ตรวจสอบยอดหนี้ตั้งต้น
                $chk_debt = mysqli_query($conn, "SELECT debit FROM $main_table WHERE $pk_col = '$vn'");
                $row_debt = ($chk_debt) ? mysqli_fetch_assoc($chk_debt) : null;
                $debit_val = ($row_debt && isset($row_debt['debit'])) ? floatval(cleanNum($row_debt['debit'])) : 0.0;

                // ค้นหาใบเสร็จงวดสุดท้ายที่เหลืออยู่ (Last Receipt Rule)
                $last_receipt_q = mysqli_query($conn, "SELECT bill_no, bill_date FROM imr_tb_payment_history WHERE ref_vn_an = '$vn' AND bill_no != '' ORDER BY id DESC LIMIT 1");
                $last_bill_no = '';
                $last_bill_date = '';
                if ($last_receipt_q && $lr = mysqli_fetch_assoc($last_receipt_q)) {
                    $last_bill_no = mysqli_real_escape_string($conn, (string)$lr['bill_no']);
                    if (!empty($lr['bill_date']) && $lr['bill_date'] !== '0000-00-00') {
                        $ts_lr = strtotime($lr['bill_date']);
                        if ($ts_lr) {
                            $d_lr = date('d', $ts_lr);
                            $m_lr = date('m', $ts_lr);
                            $y_lr = (int)date('Y', $ts_lr) + 543;
                            $last_bill_date = "$d_lr/$m_lr/$y_lr";
                        }
                    }
                }

                // 3. อัปเดตตารางหลัก: ถ้าจ่ายครบให้ใช้บิลงวดสุดท้าย ถ้าไม่ครบเคลียร์ bill/billdate เพื่อคืนสถานะค้างชำระ
                if (($debit_val - $total_paid) <= 0.01 && $total_paid > 0) {
                    $sql_update = "UPDATE $main_table SET follow_money = '$total_paid', bill = '$last_bill_no', billdate = '$last_bill_date' WHERE $pk_col = '$vn'";
                } else {
                    $sql_update = "UPDATE $main_table SET follow_money = '$total_paid', bill = '', billdate = '' WHERE $pk_col = '$vn'";
                }
                mysqli_query($conn, $sql_update);

                // ส่งค่ากลับไปบอก JS ว่าลบเสร็จแล้ว
                if (function_exists('system_log')) {
                    system_log($conn, 'ตั้งลูกหนี้/รับชำระ', 'DELETE', "ลบประวัติรับชำระเงินงวดบางส่วน (ID: $id, VN/AN: $vn)");
                }
                echo "deleted";
            } catch (\Throwable $e) {
                error_log("delete_partial error: " . $e->getMessage());
                echo "error_delete: " . $e->getMessage();
            }
            exit; // จบการทำงานทันที (สำคัญมาก)
        }






        if (isset($_POST['action_save_partial'])) {

            if (function_exists('ensure_payment_history_table')) {
                ensure_payment_history_table($conn);
            }

            try {
                $vn = mysqli_real_escape_string($conn, (string)($_POST['vn'] ?? ''));
                $amount = str_replace(',', '', (string)($_POST['amount'] ?? '0')); // เอาลูกน้ำออก
                $bill_no = mysqli_real_escape_string($conn, format_debtor_bill_no($_POST['bill_no'] ?? ''));
                $type = mysqli_real_escape_string($conn, (string)($_POST['type'] ?? 'OPD')); // OPD หรือ IPD
                $note = isset($_POST['note']) ? mysqli_real_escape_string($conn, (string)$_POST['note']) : '';
                $target_accountcode = isset($_POST['accountcode']) ? mysqli_real_escape_string($conn, (string)$_POST['accountcode']) : '';

                // รับค่า ID สำหรับกรณีแก้ไข (ถ้ามี)
                $history_id = isset($_POST['history_id']) ? mysqli_real_escape_string($conn, (string)$_POST['history_id']) : '';

                // แปลงวันที่ไทย/สากลเป็น Y-m-d เพื่อเก็บลงฐานข้อมูล (รองรับทั้ง / และ - ป้องกัน Strict Mode Crash)
                $bill_date_sql = function_exists('parse_bill_date_to_sql') 
                    ? parse_bill_date_to_sql($_POST['bill_date'] ?? '') 
                    : null;
                $bill_date_clause = ($bill_date_sql !== null) 
                    ? "'" . mysqli_real_escape_string($conn, $bill_date_sql) . "'" 
                    : "NULL";

                // กำหนดตารางหลักที่จะไปอัปเดตยอดรวม
                $main_table = ($type == 'OPD') ? 'imr_tb_debtor_rights_opd' : 'imr_tb_debtor_rights_ipd';
                $pk_col = ($type == 'OPD') ? 'vn' : 'an';

                // ตัวแปรเก็บ SQL ที่จะรัน (Insert หรือ Update)
                $sql_action = "";

                // =========================================================
                // ตรวจสอบเงื่อนไข: เป็นการ "แก้ไข" หรือ "เพิ่มใหม่"
                // =========================================================
                if (!empty($history_id)) {
                    // --- กรณีแก้ไข (Update) ---
                    $sql_action = "UPDATE imr_tb_payment_history SET
                                   pay_amount = '$amount',
                                   bill_no = '$bill_no',
                                   bill_date = $bill_date_clause,
                                   note = '$note'
                                   WHERE id = '$history_id'";
                } else {
                    // --- กรณีเพิ่มใหม่ (Insert) ---

                    // 1. เช็คก่อนว่าเคยมีประวัติการแบ่งจ่ายในตารางใหม่หรือยัง?
                    $chk_history = mysqli_query($conn, "SELECT id FROM imr_tb_payment_history WHERE ref_vn_an = '$vn' LIMIT 1");

                    // ถ้ายังไม่เคยมีประวัติเลย แต่ในตารางหลักมียอดเงินอยู่ (ยอดเก่า) ให้ย้ายยอดเก่ามาเป็นงวดแรกก่อน
                    if ($chk_history && mysqli_num_rows($chk_history) == 0) {
                        $chk_main = mysqli_query($conn, "SELECT follow_money, bill FROM $main_table WHERE $pk_col = '$vn'");
                        if ($chk_main && $row_main = mysqli_fetch_assoc($chk_main)) {
                            $legacy_money = isset($row_main['follow_money']) ? floatval(cleanNum($row_main['follow_money'])) : 0.0;

                            if ($legacy_money > 0) {
                                 $old_bill = !empty($row_main['bill']) ? mysqli_real_escape_string($conn, (string)$row_main['bill']) : 'ยอดยกมา';
                                 $sql_migrate = "INSERT INTO imr_tb_payment_history
                                                 (ref_vn_an, patient_type, accountcode, pay_amount, bill_no, note)
                                                 VALUES ('$vn', '$type', '$target_accountcode', '$legacy_money', '$old_bill', 'ยอดเดิมก่อนเริ่มแบ่งจ่าย')";
                                 mysqli_query($conn, $sql_migrate);
                            }
                        }
                    }

                    // 2. คำสั่ง Insert รายการใหม่ (ใช้ $bill_date_clause เพื่อส่ง NULL อย่างถูกต้องใน Strict Mode)
                    $sql_action = "INSERT INTO imr_tb_payment_history
                                   (ref_vn_an, patient_type, accountcode, pay_amount, bill_no, bill_date, note)
                                   VALUES ('$vn', '$type', '$target_accountcode', '$amount', '$bill_no', $bill_date_clause, '$note')";
                }

                // =========================================================
                // เริ่มทำงาน SQL (Insert/Update) และคำนวณยอดรวมใหม่
                // =========================================================
                if (mysqli_query($conn, $sql_action)) {

                    // 3. คำนวณยอดรวมทั้งหมดจากประวัติ เพื่อเอาไปอัปเดตตารางหลัก
                    $sql_sum = "SELECT SUM(pay_amount) as total FROM imr_tb_payment_history WHERE ref_vn_an = '$vn'";
                    $res_sum = mysqli_query($conn, $sql_sum);
                    $row_sum = ($res_sum) ? mysqli_fetch_assoc($res_sum) : null;
                    $total_paid = ($row_sum && $row_sum['total']) ? floatval(cleanNum($row_sum['total'])) : 0.0;

                    // ตรวจสอบยอดหนี้ตั้งต้น
                    $chk_debt = mysqli_query($conn, "SELECT debit FROM $main_table WHERE $pk_col = '$vn'");
                    $row_debt = ($chk_debt) ? mysqli_fetch_assoc($chk_debt) : null;
                    $debit_val = ($row_debt && isset($row_debt['debit'])) ? floatval(cleanNum($row_debt['debit'])) : 0.0;

                    // ค้นหาใบเสร็จงวดสุดท้าย (Last Receipt Rule)
                    $last_receipt_q = mysqli_query($conn, "SELECT bill_no, bill_date FROM imr_tb_payment_history WHERE ref_vn_an = '$vn' AND bill_no != '' ORDER BY id DESC LIMIT 1");
                    $last_bill_no = '';
                    $last_bill_date = '';
                    if ($last_receipt_q && $lr = mysqli_fetch_assoc($last_receipt_q)) {
                        $last_bill_no = mysqli_real_escape_string($conn, (string)$lr['bill_no']);
                        if (!empty($lr['bill_date']) && $lr['bill_date'] !== '0000-00-00') {
                            $ts_lr = strtotime($lr['bill_date']);
                            if ($ts_lr) {
                                $d_lr = date('d', $ts_lr);
                                $m_lr = date('m', $ts_lr);
                                $y_lr = (int)date('Y', $ts_lr) + 543;
                                $last_bill_date = "$d_lr/$m_lr/$y_lr";
                            }
                        }
                    }

                    // หากเป็นการบันทึกรับชำระของผังลูก CR หรือ SSS ให้อัปเดตสถานะในตาราง breakdown ด้วย
                    $is_cr_child = (strpos($target_accountcode, '1102050101.216') !== false || strpos($target_accountcode, '1102050101.217') !== false);
                    $is_sss_child = (strpos($target_accountcode, '1102050101.309') !== false || strpos($target_accountcode, '1102050101.310') !== false);

                    if ($is_cr_child) {
                        $sql_sum_cr = "SELECT SUM(pay_amount) as total FROM imr_tb_payment_history WHERE ref_vn_an = '$vn' AND accountcode LIKE '%1102050101.21%'";
                        $res_sum_cr = mysqli_query($conn, $sql_sum_cr);
                        $row_sum_cr = ($res_sum_cr) ? mysqli_fetch_assoc($res_sum_cr) : null;
                        $cr_paid = ($row_sum_cr && $row_sum_cr['total']) ? floatval(cleanNum($row_sum_cr['total'])) : $total_paid;

                        mysqli_query($conn, "UPDATE imr_tb_debtor_cr_breakdown 
                            SET compensated = '$cr_paid', bill = '$last_bill_no', billdate = '$last_bill_date',
                                settle_status = (CASE WHEN '$cr_paid' >= item_amount THEN 'SETTLED' ELSE 'PARTIAL' END)
                            WHERE visit_type = '$type' AND vn = '$vn'");
                    } elseif ($is_sss_child) {
                        $sql_sum_sss = "SELECT SUM(pay_amount) as total FROM imr_tb_payment_history WHERE ref_vn_an = '$vn' AND accountcode LIKE '%1102050101.3%'";
                        $res_sum_sss = mysqli_query($conn, $sql_sum_sss);
                        $row_sum_sss = ($res_sum_sss) ? mysqli_fetch_assoc($res_sum_sss) : null;
                        $sss_paid = ($row_sum_sss && $row_sum_sss['total']) ? floatval(cleanNum($row_sum_sss['total'])) : $total_paid;

                        mysqli_query($conn, "UPDATE imr_tb_debtor_sss_breakdown 
                            SET compensated = '$sss_paid', bill = '$last_bill_no', billdate = '$last_bill_date',
                                settle_status = (CASE WHEN '$sss_paid' >= item_amount THEN 'SETTLED' ELSE 'PARTIAL' END)
                            WHERE visit_type = '$type' AND vn = '$vn'");
                    }

                    // 4. อัปเดตตารางหลัก: ถ้าจ่ายครบใช้บิลงวดสุดท้าย ถ้ายังไม่ครบปล่อยว่าง bill/billdate
                    if (($debit_val - $total_paid) <= 0.01 && $total_paid > 0) {
                        $sql_update = "UPDATE $main_table SET
                                       follow_money = '$total_paid',
                                       bill = '$last_bill_no',
                                       billdate = '$last_bill_date'
                                       WHERE $pk_col = '$vn'";
                    } else {
                        $sql_update = "UPDATE $main_table SET
                                       follow_money = '$total_paid',
                                       bill = '',
                                       billdate = ''
                                       WHERE $pk_col = '$vn'";
                    }

                    if(mysqli_query($conn, $sql_update)){
                         if (function_exists('system_log')) {
                             $action_type = (!empty($history_id)) ? 'UPDATE' : 'CREATE';
                             $action_text = (!empty($history_id)) ? "แก้ไข" : "เพิ่ม";
                             system_log($conn, 'ตั้งลูกหนี้/รับชำระ', $action_type, "$action_text ประวัติรับชำระเงินบางส่วน (VN/AN: $vn, จำนวน: $amount)");
                         }
                         echo "success";
                    } else {
                         echo "error_update_main: " . mysqli_error($conn);
                    }

                } else {
                    echo "error_action: " . mysqli_error($conn);
                }
            } catch (\Throwable $e) {
                error_log("save_partial error: " . $e->getMessage());
                echo "error_exception: " . $e->getMessage();
            }
            exit;
        }


if (isset($_POST['action'])) {

    $mn = mysqli_real_escape_string($conn, $_POST['action']); // ป้องกัน SQL Injection
    $start_date_opd = isset($_POST['start_date_opd']) ? mysqli_real_escape_string($conn, $_POST['start_date_opd']) : '';
    $end_date_opd = isset($_POST['end_date_opd']) ? mysqli_real_escape_string($conn, $_POST['end_date_opd']) : '';

    $has_date_range = (!empty($start_date_opd) && !empty($end_date_opd));
    $date_condition_o = "";
    $date_condition = "";
    $months_to_process = [$mn];

    if ($has_date_range) {
        $range_info = parseToThaiDateRange($start_date_opd, $end_date_opd);
        if ($range_info) {
            $start_date_th = $range_info['start_th'];
            $end_date_th = $range_info['end_th'];

            $date_condition_o = " STR_TO_DATE(o.vstdate, '%d/%m/%Y') BETWEEN '$start_date_th' AND '$end_date_th' ";
            $date_condition = " STR_TO_DATE(vstdate, '%d/%m/%Y') BETWEEN '$start_date_th' AND '$end_date_th' ";
            $months_to_process = getMonthsInRange($start_date_opd, $end_date_opd);
        } else {
            $has_date_range = false;
        }
    }

    if (!$has_date_range) {
        $date_condition_o = " o.monthtxt = '$mn' ";
        $date_condition = " monthtxt = '$mn' ";
    }

    $target_vns_str = "''";
    $target_vns_11504_str = "''";
    $target_vns_14429_str = "''";
    $target_vns_23576_str = "''";
    $vn_q = mysqli_query($conn, "SELECT vn FROM imr_tb_debtor_rights_opd WHERE accountcode = '1102050101.203' AND $date_condition");
    if($vn_q && mysqli_num_rows($vn_q) > 0) {
        $vn_list = [];
        while ($v = mysqli_fetch_assoc($vn_q)) {
    if (isset($v['cid'])) $v['cid'] = decrypt_data($v['cid']);
    if (isset($v['tel'])) $v['tel'] = decrypt_data($v['tel']);
            $vn_list[] = "'" . mysqli_real_escape_string($conn2, $v['vn']) . "'";
        }
        $in_vns = implode(",", $vn_list);
        $hosp_q = mysqli_query($conn2, "SELECT vn, hospmain FROM ovst WHERE vn IN ($in_vns) AND hospmain IN ('11504', '14429', '23576')");
        if($hosp_q) {
            $target_vns = [];
            $vns_11504 = [];
            $vns_14429 = [];
            $vns_23576 = [];
            while ($h = mysqli_fetch_assoc($hosp_q)) {
    if (isset($h['cid'])) $h['cid'] = decrypt_data($h['cid']);
    if (isset($h['tel'])) $h['tel'] = decrypt_data($h['tel']);
                $target_vns[] = "'" . $h['vn'] . "'";
                if ($h['hospmain'] == '11504') $vns_11504[] = "'" . $h['vn'] . "'";
                elseif ($h['hospmain'] == '14429') $vns_14429[] = "'" . $h['vn'] . "'";
                elseif ($h['hospmain'] == '23576') $vns_23576[] = "'" . $h['vn'] . "'";
            }
            if(count($target_vns) > 0) $target_vns_str = implode(",", $target_vns);
            if(count($vns_11504) > 0) $target_vns_11504_str = implode(",", $vns_11504);
            if(count($vns_14429) > 0) $target_vns_14429_str = implode(",", $vns_14429);
            if(count($vns_23576) > 0) $target_vns_23576_str = implode(",", $vns_23576);
        }
    }

    // 💡 ปรับปรุง SQL: ปลดล็อกเงื่อนไขผัง .216 ออก เพื่อให้ดักจับและแตกแถวไตย่อยได้ใน 'ทุกผังบัญชี'
    $sql = "
            SELECT
                main.accountcode_key,
                main.accountcode,
                main.accountname,
                main.cvn,
                main.rcpt_money,
                main.debit,
                main.compensated,
                main.seamless_dckd,
                main.seamless_dckd_ofc,
                main.sort_type
            FROM (
                SELECT
                    -- 1. ทุกผังบัญชีถ้าเป็นเคสไต ให้พ่วง _KIDNEY ต่อท้ายรหัสเพื่อแยกแถวรายการย่อย
                    CASE
                        WHEN (o.pttypename LIKE '%ฟอกไต%' OR o.pttypename LIKE '%ไต%') THEN CONCAT(o.accountcode, '_KIDNEY')
                        WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_11504_str)) THEN CONCAT(o.accountcode, '_HOSP_11504')
                        WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_14429_str)) THEN CONCAT(o.accountcode, '_HOSP_14429')
                        WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_23576_str)) THEN CONCAT(o.accountcode, '_HOSP_23576')
                        ELSE o.accountcode
                    END AS accountcode_key,
                    o.accountcode,
                    -- 2. เปลี่ยนชื่อสิทธิย่อยอัตโนมัติตามสิทธิหลัก: เปลี่ยน 'ลูกหนี้ค่ารักษา' เป็น '- ผู้ป่วยไตวายเรื้อรัง'
                    CASE
                        WHEN (o.pttypename LIKE '%ฟอกไต%' OR o.pttypename LIKE '%ไต%') THEN
                            REPLACE(o.accountname, 'ลูกหนี้ค่ารักษา', '- ผู้ป่วยไตวายเรื้อรัง')
                        WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_11504_str)) THEN
                            REPLACE(o.accountname, 'ลูกหนี้ค่ารักษา', '- ลูกหนี้ รพ.ค่าย เบิก นค.')
                        WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_14429_str)) THEN
                            REPLACE(o.accountname, 'ลูกหนี้ค่ารักษา', '- ลูกหนี้ เทศบาล 1 วัดเหนือ เบิก นค.')
                        WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_23576_str)) THEN
                            REPLACE(o.accountname, 'ลูกหนี้ค่ารักษา', '- ลูกหนี้ เทศบาล 2 สระสิม เบิก นค.')
                        ELSE o.accountname
                    END AS accountname,
                    COUNT(o.vn) AS cvn,
                    SUM(IFNULL(o.rcpt_money, 0)) AS rcpt_money,
                    SUM(IFNULL(o.debit, 0)) AS debit,
                    SUM(
                        IF(o.accountcode = '1102050101.203', 0, IFNULL((SELECT SUM(compensated) FROM imr_tb_check_invoice WHERE vn = o.vn), 0))
                        + IFNULL(o.follow_money, 0)
                    ) AS compensated,
                    SUM(
                        IF(o.accountcode = '1102050101.203', 0, IFNULL((SELECT SUM(compensated) FROM imr_tb_seamless_dckd WHERE vn = o.vn), 0))
                    ) AS seamless_dckd,
                    SUM(CASE WHEN o.accountcode = '1102050101.401' THEN
                        IFNULL((SELECT SUM(amount) FROM imr_tb_seamless_dckd_ofc WHERE vn = o.vn), 0)
                    ELSE 0 END) AS seamless_dckd_ofc,
                    -- 3. กำหนดค่าน้ำหนักเพื่อล็อกตำแหน่งการเรียงลำดับ (สิทธิหลัก=1 ขึ้นก่อน, สิทธิย่อยโรคไต=2 ตามท้ายใต้กลุ่ม)
                    CASE
                        WHEN (o.pttypename LIKE '%ฟอกไต%' OR o.pttypename LIKE '%ไต%') THEN 2
                        WHEN (o.accountcode = '1102050101.203' AND (o.vn IN ($target_vns_11504_str) OR o.vn IN ($target_vns_14429_str) OR o.vn IN ($target_vns_23576_str))) THEN 2
                        ELSE 1
                    END AS sort_type
                FROM imr_tb_debtor_rights_opd o
                WHERE $date_condition_o
                GROUP BY
                    CASE
                        WHEN (o.pttypename LIKE '%ฟอกไต%' OR o.pttypename LIKE '%ไต%') THEN CONCAT(o.accountcode, '_KIDNEY')
                        WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_11504_str)) THEN CONCAT(o.accountcode, '_HOSP_11504')
                        WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_14429_str)) THEN CONCAT(o.accountcode, '_HOSP_14429')
                        WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_23576_str)) THEN CONCAT(o.accountcode, '_HOSP_23576')
                        ELSE o.accountcode
                    END,
                    o.accountcode,
                    CASE
                        WHEN (o.pttypename LIKE '%ฟอกไต%' OR o.pttypename LIKE '%ไต%') THEN
                            REPLACE(o.accountname, 'ลูกหนี้ค่ารักษา', '- ผู้ป่วยไตวายเรื้อรัง')
                        WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_11504_str)) THEN
                            REPLACE(o.accountname, 'ลูกหนี้ค่ารักษา', '- ลูกหนี้ รพ.ค่าย เบิก นค.')
                        WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_14429_str)) THEN
                            REPLACE(o.accountname, 'ลูกหนี้ค่ารักษา', '- ลูกหนี้ เทศบาล 1 วัดเหนือ เบิก นค.')
                        WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_23576_str)) THEN
                            REPLACE(o.accountname, 'ลูกหนี้ค่ารักษา', '- ลูกหนี้ เทศบาล 2 สระสิม เบิก นค.')
                        ELSE o.accountname
                    END
            ) AS main
            JOIN (
                -- หาผลรวมยอดจำนวนสถิติรายผังบัญชี เพื่อจัดกลุ่มให้ผังหลักและผังย่อยโรคไตเกาะติดเรียงไปด้วยกัน
                SELECT accountcode, COUNT(vn) AS total_cvn
                FROM imr_tb_debtor_rights_opd
                WHERE $date_condition
                GROUP BY accountcode
            ) AS ordering ON main.accountcode = ordering.accountcode
            ORDER BY
                ordering.total_cvn DESC,   -- เรียงกลุ่มผังบัญชีที่มียอดคนไข้มากไปน้อย
                main.accountcode ASC,      -- เรียงตามรหัสผังบัญชีภายในกลุ่ม
                main.sort_type ASC         -- ล็อกแถวปกติขึ้นก่อน แล้วตามด้วยแถวโรคไตของผังนั้นๆ เสมอ
        ";

    $result = mysqli_query($conn, $sql);

    if (!$result) {
        echo "<div style='color:red; font-weight:bold;'>เกิดข้อผิดพลาดในการดึงข้อมูล: " . mysqli_error($conn) . "</div>";
        exit;
    }

    echo '<script>
    if (typeof openDebtorTrendModal !== "function") {
        window.openDebtorTrendModal = function(accCode, accName, type) {
            if ($("#modalDebtorTrend").length === 0) {
                $.get("includes/modal_debtor_trend.php?v=" + Date.now(), function(html) {
                    $("body").append(html);
                    if (typeof openDebtorTrendModal === "function") {
                        openDebtorTrendModal(accCode, accName, type);
                    }
                });
            } else {
                $("#modalDebtorTrend").appendTo("body").css("z-index", "1100");
                if (typeof openDebtorTrendModal === "function") {
                    openDebtorTrendModal(accCode, accName, type);
                }
            }
        };
    }
    </script>';

    echo '<div class="d-flex justify-content-between align-items-center mb-2 px-1">
            <span class="fw-semibold text-secondary small"><i class="bx bx-table text-primary me-1"></i> สรุปลูกหนี้รายผังบัญชี ผู้ป่วยนอก (OPD)</span>
            <button type="button" class="btn btn-sm btn-outline-primary shadow-sm py-1 px-3" onclick="openDebtorTrendModal(\'1102050101.203\', \'ลูกหนี้ค่ารักษา UC - OP นอก CUP (ในจังหวัดสังกัด สธ.)\', \'OPD\')">
              <i class="bx bx-line-chart me-1"></i> วิเคราะห์แนวโน้มรายผัง
            </button>
          </div>';

    echo '<table class="table table-striped table-bordered">
            <thead>
                <tr>
                    <th>รหัสผังบัญชี</th>
                    <th>ชื่อผังบัญชี</th>
                    <th>จำนวน</th>
                    <th>ภาระหนี้</th>
                    <th>ชดเชย STM</th>
                    <th>ชดเชย DCKD</th>
                    <th>ส่วนต่าง</th>
                </tr>
            </thead>
            <tbody>';

    $cr_config = get_active_cr_config($conn);
    $auto_split = is_cr_auto_split_enabled($cr_config, 'OPD');
    $my_hospcode = isset($configData['hospcode']) ? $configData['hospcode'] : '';

    $cr_summary = [
        'is_effective' => false,
        'auto_split' => $auto_split,
        'transfers_by_account' => [],
        'target_account' => '1102050101.216',
        'cr_received_total' => 0.0,
        'cr_non_kidney_count' => 0,
        'cr_kidney_count' => 0,
        'cr_non_kidney_received_total' => 0.0,
        'cr_kidney_received_total' => 0.0,
        'cr_visits' => []
    ];
    $has_any_cr = false;

    $sss_config = get_active_sss_config($conn);
    $auto_split_sss = is_sss_auto_split_enabled($sss_config, 'OPD');
    $sss_summary = [
        'is_effective' => false,
        'auto_split' => $auto_split_sss,
        'transfers_by_account' => [],
        'target_account' => '1102050101.309',
        'sss_received_total' => 0.0,
        'sss_count' => 0,
        'sss_visits' => []
    ];
    $has_any_sss = false;

    $inactive_cr_months = [];
    $inactive_sss_months = [];

    foreach ($months_to_process as $m_txt) {
        if (is_cr_effective_for_month($cr_config, $m_txt) && $auto_split) {
            $vn_filter_arg = null;
            if ($has_date_range) {
                $vns_m_q = mysqli_query($conn, "SELECT vn FROM imr_tb_debtor_rights_opd WHERE monthtxt = '$m_txt' AND $date_condition AND accountcode IN ('1102050101.201','1102050101.209','1102050101.203','1102050101.216')");
                $vn_filter_arg = [];
                if ($vns_m_q) {
                    while ($vr = mysqli_fetch_assoc($vns_m_q)) {
                        $vn_filter_arg[] = $vr['vn'];
                    }
                }
            }
            if (!$has_date_range || !empty($vn_filter_arg)) {
                $s_cr = get_cr_splitting_summary_for_month($conn, $conn2, $m_txt, 'OPD', $cr_config, $my_hospcode, $vn_filter_arg);
                if ($s_cr && !empty($s_cr['auto_split'])) {
                    $has_any_cr = true;
                    $cr_summary['is_effective'] = true;
                    $cr_summary['cr_received_total'] += $s_cr['cr_received_total'];
                    $cr_summary['cr_non_kidney_received_total'] += $s_cr['cr_non_kidney_received_total'];
                    $cr_summary['cr_non_kidney_count'] += $s_cr['cr_non_kidney_count'];
                    $cr_summary['cr_kidney_count'] += $s_cr['cr_kidney_count'];
                    $cr_summary['cr_kidney_received_total'] += $s_cr['cr_kidney_received_total'];
                    if (!isset($cr_summary['cr_non_kidney_received_comp'])) $cr_summary['cr_non_kidney_received_comp'] = 0.0;
                    $cr_summary['cr_non_kidney_received_comp'] += cleanNum($s_cr['cr_non_kidney_received_comp'] ?? 0);
                    foreach ($s_cr['cr_visits'] as $v_k => $v_val) {
                        $cr_summary['cr_visits'][$v_k] = $v_val;
                    }
                    foreach ($s_cr['transfers_by_account'] as $acc => $tr) {
                        if (!isset($cr_summary['transfers_by_account'][$acc])) {
                            $cr_summary['transfers_by_account'][$acc] = [
                                'original_debit' => 0.0,
                                'transfer_out' => 0.0,
                                'comp_out' => 0.0,
                                'remain_debit' => 0.0,
                                'cases' => 0,
                                'cr_cases' => 0,
                                'full_transfer_cases' => 0,
                                'partial_transfer_cases' => 0
                            ];
                        }
                        $cr_summary['transfers_by_account'][$acc]['original_debit'] += $tr['original_debit'];
                        $cr_summary['transfers_by_account'][$acc]['transfer_out'] += $tr['transfer_out'];
                        $cr_summary['transfers_by_account'][$acc]['comp_out'] += cleanNum($tr['comp_out'] ?? 0);
                        $cr_summary['transfers_by_account'][$acc]['remain_debit'] += $tr['remain_debit'];
                        $cr_summary['transfers_by_account'][$acc]['cases'] += $tr['cases'];
                        $cr_summary['transfers_by_account'][$acc]['cr_cases'] += $tr['cr_cases'];
                        $cr_summary['transfers_by_account'][$acc]['full_transfer_cases'] += $tr['full_transfer_cases'];
                        $cr_summary['transfers_by_account'][$acc]['partial_transfer_cases'] += $tr['partial_transfer_cases'];
                    }
                    if (!$has_date_range) {
                        sync_cr_breakdown_records($conn, $s_cr, $m_txt, 'OPD');
                    }
                }
            }
        } else {
            $inactive_cr_months[] = $m_txt;
        }

        if (is_sss_effective_for_month($sss_config, $m_txt) && $auto_split_sss) {
            $vn_filter_sss = null;
            if ($has_date_range) {
                $vns_sss_q = mysqli_query($conn, "SELECT vn FROM imr_tb_debtor_rights_opd WHERE monthtxt = '$m_txt' AND $date_condition AND accountcode IN ('1102050101.301','1102050101.303','1102050101.307','1102050101.309')");
                $vn_filter_sss = [];
                if ($vns_sss_q) {
                    while ($vr = mysqli_fetch_assoc($vns_sss_q)) {
                        $vn_filter_sss[] = $vr['vn'];
                    }
                }
            }
            if (!$has_date_range || !empty($vn_filter_sss)) {
                $s_sss = get_sss_splitting_summary_for_month($conn, $conn2, $m_txt, 'OPD', $sss_config, $my_hospcode, $vn_filter_sss);
                if ($s_sss) {
                    $has_any_sss = true;
                    $sss_summary['is_effective'] = true;
                    $sss_summary['sss_received_total'] += $s_sss['sss_received_total'];
                    $sss_summary['sss_count'] += $s_sss['sss_count'];
                    if (!isset($sss_summary['sss_received_comp'])) $sss_summary['sss_received_comp'] = 0.0;
                    $sss_summary['sss_received_comp'] += cleanNum($s_sss['sss_received_comp'] ?? 0);
                    foreach ($s_sss['sss_visits'] as $v_k => $v_val) {
                        $sss_summary['sss_visits'][$v_k] = $v_val;
                    }
                    foreach ($s_sss['transfers_by_account'] as $acc => $tr) {
                        if (!isset($sss_summary['transfers_by_account'][$acc])) {
                            $sss_summary['transfers_by_account'][$acc] = [
                                'original_debit' => 0.0,
                                'transfer_out' => 0.0,
                                'comp_out' => 0.0,
                                'remain_debit' => 0.0,
                                'cases' => 0,
                                'sss_cases' => 0,
                                'full_transfer_cases' => 0,
                                'partial_transfer_cases' => 0
                            ];
                        }
                        $sss_summary['transfers_by_account'][$acc]['original_debit'] += $tr['original_debit'];
                        $sss_summary['transfers_by_account'][$acc]['transfer_out'] += $tr['transfer_out'];
                        $sss_summary['transfers_by_account'][$acc]['comp_out'] += cleanNum($tr['comp_out'] ?? 0);
                        $sss_summary['transfers_by_account'][$acc]['remain_debit'] += $tr['remain_debit'];
                        $sss_summary['transfers_by_account'][$acc]['cases'] += $tr['cases'];
                        $sss_summary['transfers_by_account'][$acc]['sss_cases'] += $tr['sss_cases'];
                        $sss_summary['transfers_by_account'][$acc]['full_transfer_cases'] += $tr['full_transfer_cases'];
                        $sss_summary['transfers_by_account'][$acc]['partial_transfer_cases'] += $tr['partial_transfer_cases'];
                    }
                    if (!$has_date_range) {
                        sync_sss_breakdown_records($conn, $s_sss, $m_txt, 'OPD');
                    }
                }
            }
        } else {
            $inactive_sss_months[] = $m_txt;
        }
    }

    // รวมยอดลูกหนี้เดิมของผัง .216 จากเดือนที่ยังไม่ได้เปิดระบบ CR ในช่วงเวลาที่เลือก
    if (!empty($inactive_cr_months) && $has_any_cr) {
        $in_m_str = "'" . implode("','", array_map(function($m) use ($conn) { return mysqli_real_escape_string($conn, $m); }, $inactive_cr_months)) . "'";
        $q_inact = mysqli_query($conn, "SELECT COUNT(o.vn) as c, COALESCE(SUM(o.debit), 0) as d,
                                         COALESCE(SUM(IFNULL(o.follow_money, 0) + IFNULL(stm.compensated, 0) + IFNULL(ckd_ofc.amount, 0) + IFNULL(ckd.compensated, 0)), 0) as comp
                                         FROM imr_tb_debtor_rights_opd o
                                         LEFT JOIN imr_tb_check_invoice stm ON stm.vn = o.vn
                                         LEFT JOIN imr_tb_seamless_dckd ckd ON ckd.vn = o.vn
                                         LEFT JOIN imr_tb_seamless_dckd_ofc ckd_ofc ON ckd_ofc.vn = o.vn
                                         WHERE o.accountcode = '1102050101.216' 
                                         AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%') 
                                         AND o.monthtxt IN ($in_m_str) AND $date_condition");
        if ($q_inact && $r_inact = mysqli_fetch_assoc($q_inact)) {
            $cr_summary['cr_non_kidney_count'] += intval($r_inact['c']);
            $cr_summary['cr_non_kidney_received_total'] += floatval($r_inact['d']);
            $cr_summary['cr_received_total'] += floatval($r_inact['d']);
            if (!isset($cr_summary['cr_non_kidney_received_comp'])) $cr_summary['cr_non_kidney_received_comp'] = 0.0;
            $cr_summary['cr_non_kidney_received_comp'] += floatval($r_inact['comp']);
            if (!isset($cr_summary['cr_received_comp'])) $cr_summary['cr_received_comp'] = 0.0;
            $cr_summary['cr_received_comp'] += floatval($r_inact['comp']);
        }
    }

    // รวมยอดลูกหนี้เดิมของผัง .309 จากเดือนที่ยังไม่ได้เปิดระบบ SSS ในช่วงเวลาที่เลือก
    if (!empty($inactive_sss_months) && $has_any_sss) {
        $in_m_str_s = "'" . implode("','", array_map(function($m) use ($conn) { return mysqli_real_escape_string($conn, $m); }, $inactive_sss_months)) . "'";
        $q_inact_s = mysqli_query($conn, "SELECT COUNT(vn) as c, COALESCE(SUM(debit), 0) as d 
                                           FROM imr_tb_debtor_rights_opd 
                                           WHERE accountcode = '1102050101.309' 
                                           AND (pttypename NOT LIKE '%ฟอกไต%' AND pttypename NOT LIKE '%ไต%') 
                                           AND monthtxt IN ($in_m_str_s) AND $date_condition");
        if ($q_inact_s && $r_inact_s = mysqli_fetch_assoc($q_inact_s)) {
            $sss_summary['sss_count'] += intval($r_inact_s['c']);
            $sss_summary['sss_received_total'] += floatval($r_inact_s['d']);
        }
    }

    if (!$has_any_cr) $cr_summary = null;
    if (!$has_any_sss) $sss_summary = null;

    if ($result && mysqli_num_rows($result) > 0) {
        $svn = $sdebit = $compensated = $seamless_dckd = $diffstms = 0;
        $rendered_216 = false;
        $rendered_309 = false;

        while ($row = mysqli_fetch_assoc($result)) {
            if (isset($row['cid'])) $row['cid'] = decrypt_data($row['cid']);
            if (isset($row['tel'])) $row['tel'] = decrypt_data($row['tel']);
            $seamless_dckd_final = $row["seamless_dckd"];
            $accountcode = $row["accountcode"];

            // รวมยอดสิทธิข้าราชการ/หน่วยงานต้นสังกัด
            if ($row["accountcode"] === '1102050101.401') {
                $seamless_dckd_final += $row["seamless_dckd_ofc"];
            }

            // 💡 ปรับปรุงส่วนตรวจสอบสถานะบิล: แยกเงื่อนไขคัดกรองเคสไตและเคสปกติของแต่ละผังออกจากกันอย่างเด่นชัด ยอดสรุปถึงจะตรงกัน
            $is_kidney = (strpos($row["accountcode_key"], '_KIDNEY') !== false);
            $is_hosp_11504 = (strpos($row["accountcode_key"], '_HOSP_11504') !== false);
            $is_hosp_14429 = (strpos($row["accountcode_key"], '_HOSP_14429') !== false);
            $is_hosp_23576 = (strpos($row["accountcode_key"], '_HOSP_23576') !== false);
            $is_hospmain = ($is_hosp_11504 || $is_hosp_14429 || $is_hosp_23576);

            // ปรับยอด CR Cross-Account Splitting (ลดผังแม่ .201, .209, .203 และเพิ่มผัง .216)
            if ($cr_summary && !$is_kidney && !$is_hospmain) {
                if (isset($cr_summary['transfers_by_account'][$accountcode])) {
                    $tr = $cr_summary['transfers_by_account'][$accountcode];
                    $row["debit"] = max(0, cleanNum($row["debit"]) - $tr['transfer_out']);
                    $row["cvn"] = max(0, intval($row["cvn"]) - $tr['full_transfer_cases']);
                    if (isset($tr['comp_out'])) {
                        $row["compensated"] = max(0, cleanNum($row["compensated"]) - $tr['comp_out']);
                    }
                } elseif ($accountcode === '1102050101.216') {
                    $rendered_216 = true;
                    $row["debit"] = $cr_summary['cr_non_kidney_received_total'];
                    $row["cvn"] = $cr_summary['cr_non_kidney_count'];
                    if (!empty($cr_summary['cr_non_kidney_received_comp'])) {
                        $row["compensated"] = cleanNum($cr_summary['cr_non_kidney_received_comp']);
                    }
                }
            }

            // ปรับยอด SSS Instrument Cross-Account Splitting (ลดผังแม่ .301, .303, .307 และเพิ่มผัง .309)
            if ($sss_summary && !$is_kidney && !$is_hospmain) {
                if (isset($sss_summary['transfers_by_account'][$accountcode])) {
                    $tr_sss = $sss_summary['transfers_by_account'][$accountcode];
                    $row["debit"] = max(0, cleanNum($row["debit"]) - $tr_sss['transfer_out']);
                    $row["cvn"] = max(0, intval($row["cvn"]) - $tr_sss['full_transfer_cases']);
                    if (isset($tr_sss['comp_out'])) {
                        $row["compensated"] = max(0, cleanNum($row["compensated"]) - $tr_sss['comp_out']);
                    }
                } elseif ($accountcode === '1102050101.309') {
                    $rendered_309 = true;
                    $row["debit"] = cleanNum($row["debit"]) + cleanNum($sss_summary['sss_received_total'] ?? 0);
                    $row["cvn"] = intval($row["cvn"]) + intval($sss_summary['transfer_in_cases'] ?? 0);
                    if (!empty($sss_summary['sss_received_comp'])) {
                        $row["compensated"] = cleanNum($row["compensated"]) + cleanNum($sss_summary['sss_received_comp']);
                    }
                }
            }

            if ($is_kidney) {
                $sub_condition = "AND (pttypename LIKE '%ฟอกไต%' OR pttypename LIKE '%ไต%')";
            } elseif ($is_hosp_11504) {
                $sub_condition = "AND (pttypename NOT LIKE '%ฟอกไต%' AND pttypename NOT LIKE '%ไต%') AND vn IN ($target_vns_11504_str)";
            } elseif ($is_hosp_14429) {
                $sub_condition = "AND (pttypename NOT LIKE '%ฟอกไต%' AND pttypename NOT LIKE '%ไต%') AND vn IN ($target_vns_14429_str)";
            } elseif ($is_hosp_23576) {
                $sub_condition = "AND (pttypename NOT LIKE '%ฟอกไต%' AND pttypename NOT LIKE '%ไต%') AND vn IN ($target_vns_23576_str)";
            } else {
                if ($accountcode == '1102050101.203') {
                    $sub_condition = "AND (pttypename NOT LIKE '%ฟอกไต%' AND pttypename NOT LIKE '%ไต%') AND vn NOT IN ($target_vns_str)";
                } else {
                    $sub_condition = "AND (pttypename NOT LIKE '%ฟอกไต%' AND pttypename NOT LIKE '%ไต%')";
                }
            }

            $sqlzz = "SELECT
                        COUNT(accountcode) AS qqq,
                        COUNT(bill) AS www,
                        CASE
                            WHEN COUNT(accountcode) = COUNT(bill) THEN 'Y'
                            ELSE 'N'
                        END AS status_check
                    FROM imr_tb_debtor_rights_opd
                    WHERE accountcode='$accountcode'
                    AND $date_condition $sub_condition";

            $resultzz = $conn->query($sqlzz);

            if ($resultzz) {
                $rowzz = $resultzz->fetch_assoc();
                if ($accountcode == '1102050101.201' || $accountcode == '1102050101.209') {
                    $diffstm = 0;
                } else {
                    if ($rowzz['status_check'] == 'Y') {
                        if ((cleanNum($row["compensated"]) + cleanNum($seamless_dckd_final)) > 0) {
                            $diffstm = cleanNum($row["debit"]) - (cleanNum($row["compensated"]) + cleanNum($seamless_dckd_final));
                        } else {
                            $diffstm = 0;
                        }
                    } else {
                        $diffstm = cleanNum($row["debit"]) - (cleanNum($row["compensated"]) + cleanNum($seamless_dckd_final));
                    }
                }
            } else {
                echo "Error: " . $conn->error;
            }

            // 💡 [แก้ไขสำเร็จ] ฝังการสลับสีข้อความลิงก์: ถ้าเป็นก้อนแถวย่อยโรคไต สั่งเปลี่ยนสีตัวหนังสือเป็นส้มอิฐทันทีคราบบบ
            $link_style = ($is_kidney || $is_hospmain) ? 'style="color: #cd641f; font-weight: bold;"' : '';

            $raw_acc = htmlspecialchars(!empty($row["accountcode_key"]) ? $row["accountcode_key"] : $row["accountcode"], ENT_QUOTES, 'UTF-8');
            $raw_name_escaped = htmlspecialchars(addslashes($row["accountname"]), ENT_QUOTES, 'UTF-8');
            $trend_icon = '<a href="javascript:void(0)" onclick="openDebtorTrendModal(\'' . $raw_acc . '\', \'' . $raw_name_escaped . '\', \'OPD\')" class="ms-1 text-primary text-decoration-none" title="คลิกวิเคราะห์แนวโน้มผัง ' . $raw_acc . '"><i class="bx bx-line-chart"></i></a>';

            echo '<tr>
                <td><a href="#" onclick="stmgeto(\'' . $row["accountcode_key"] . '\', \'' . $row["accountname"] . '\')">' . htmlspecialchars($row["accountcode"]) . '</a></td>

                <td><a href="#" ' . $link_style . ' onclick="stmgeto(\'' . $row["accountcode_key"] . '\', \'' . $row["accountname"] . '\')">' . htmlspecialchars($row["accountname"]) . '</a> ' . $trend_icon . '</td>

                <td>' . number_format((float)$row["cvn"], 0) . '</td>
                <td style="color: blue; font-weight: bold;">' . formatMoney($row["debit"], 2) . '</td>
                <td style="color: #00b215; font-weight: bold;">' . formatMoney($row["compensated"], 2) . '</td>
                <td style="color: #a49822; font-weight: bold;">' . formatMoney($seamless_dckd_final, 2) . '</td>
                <td style="color: #cd641f; font-weight: bold;">' . formatMoney($diffstm, 2) . '</td>
            </tr>';

            $svn += $row["cvn"];
            $sdebit += $row["debit"];
            $compensated += $row["compensated"];
            $seamless_dckd += $seamless_dckd_final;
            $diffstms += $diffstm;
        }

        // 💡 [CR OPD Engine Standard] แสดงแถวผังลูกจำลอง 1102050101.216 อัตโนมัติหากไม่มีในฐานข้อมูลดิบ
        if (!$rendered_216 && $cr_summary && !empty($cr_summary['cr_non_kidney_count'])) {
            $acc216 = '1102050101.216';
            $accname216 = 'ลูกหนี้ค่ารักษา UC - OP บริการเฉพาะ (CR)';
            $cnt216 = $cr_summary['cr_non_kidney_count'];
            $tot216 = $cr_summary['cr_non_kidney_received_total'];
            $comp216 = cleanNum($cr_summary['cr_non_kidney_received_comp'] ?? 0);
            $diff216 = max(0, $tot216 - $comp216);

            $trend_icon_216 = '<a href="javascript:void(0)" onclick="openDebtorTrendModal(\'' . $acc216 . '\', \'' . htmlspecialchars(addslashes($accname216), ENT_QUOTES, 'UTF-8') . '\', \'OPD\')" class="ms-1 text-primary text-decoration-none" title="คลิกวิเคราะห์แนวโน้มผัง ' . $acc216 . '"><i class="bx bx-line-chart"></i></a>';

            echo '<tr>
                <td><a href="#" onclick="stmgeto(\'' . $acc216 . '\', \'' . $accname216 . '\')">' . $acc216 . '</a></td>
                <td><a href="#" onclick="stmgeto(\'' . $acc216 . '\', \'' . $accname216 . '\')">' . $accname216 . '</a> ' . $trend_icon_216 . '</td>
                <td>' . number_format((float)$cnt216, 0) . '</td>
                <td style="color: blue; font-weight: bold;">' . formatMoney($tot216, 2) . '</td>
                <td style="color: #00b215; font-weight: bold;">' . formatMoney($comp216, 2) . '</td>
                <td style="color: #a49822; font-weight: bold;">0.00</td>
                <td style="color: #cd641f; font-weight: bold;">' . formatMoney($diff216, 2) . '</td>
            </tr>';

            $svn += $cnt216;
            $sdebit += $tot216;
            $compensated += $comp216;
            $diffstms += $diff216;
        }

        // 💡 [SSS OPD Engine Standard] แสดงแถวผังลูกจำลอง 1102050101.309 อัตโนมัติหากไม่มีในฐานข้อมูลดิบ
        if (!$rendered_309 && $sss_summary && !empty($sss_summary['sss_count'])) {
            $acc309 = '1102050101.309';
            $accname309 = 'ลูกหนี้ค่ารักษาประกันสังคม - ค่าใช้จ่ายสูง/อุบัติเหตุ/ฉุกเฉิน OP';
            $cnt309 = $sss_summary['sss_count'];
            $tot309 = $sss_summary['sss_received_total'];
            $comp309 = cleanNum($sss_summary['sss_received_comp'] ?? 0);
            $diff309 = max(0, $tot309 - $comp309);

            $trend_icon_309 = '<a href="javascript:void(0)" onclick="openDebtorTrendModal(\'' . $acc309 . '\', \'' . htmlspecialchars(addslashes($accname309), ENT_QUOTES, 'UTF-8') . '\', \'OPD\')" class="ms-1 text-primary text-decoration-none" title="คลิกวิเคราะห์แนวโน้มผัง ' . $acc309 . '"><i class="bx bx-line-chart"></i></a>';

            echo '<tr>
                <td><a href="#" onclick="stmgeto(\'' . $acc309 . '\', \'' . $accname309 . '\')">' . $acc309 . '</a></td>
                <td><a href="#" onclick="stmgeto(\'' . $acc309 . '\', \'' . $accname309 . '\')">' . $accname309 . '</a> ' . $trend_icon_309 . '</td>
                <td>' . number_format((float)$cnt309, 0) . '</td>
                <td style="color: blue; font-weight: bold;">' . formatMoney($tot309, 2) . '</td>
                <td style="color: #00b215; font-weight: bold;">' . formatMoney($comp309, 2) . '</td>
                <td style="color: #a49822; font-weight: bold;">0.00</td>
                <td style="color: #cd641f; font-weight: bold;">' . formatMoney($diff309, 2) . '</td>
            </tr>';

            $svn += $cnt309;
            $sdebit += $tot309;
            $compensated += $comp309;
            $diffstms += $diff309;
        }

        echo '<tr style="background:#f5f5f5;">
                <td colspan="2" style="text-align:center; font-weight:bold; color:blue;">รวม</td>
                <td>' . number_format((float)$svn, 0) . '</td>
                <td style="color: blue; font-weight: bold;">' . formatMoney($sdebit, 2) . '</td>
                <td style="color: #00b215; font-weight: bold;">' . formatMoney($compensated, 2) . '</td>
                <td style="color: #a49822; font-weight: bold;">' . formatMoney($seamless_dckd, 2) . '</td>
                <td style="color: #cd641f; font-weight: bold;">' . formatMoney($diffstms, 2) . '</td>
            </tr>';
    } else {
        echo '<tr><td colspan="7" style="text-align:center;">ไม่พบข้อมูลในเดือนที่เลือก</td></tr>';
    }

    echo '</tbody></table>';
}





if (isset($_POST['action2'])) {

    $mn = mysqli_real_escape_string($conn, $_POST['action2']);
    $start_date_ipd = isset($_POST['start_date_ipd']) ? mysqli_real_escape_string($conn, $_POST['start_date_ipd']) : '';
    $end_date_ipd = isset($_POST['end_date_ipd']) ? mysqli_real_escape_string($conn, $_POST['end_date_ipd']) : '';

    $has_date_range_ipd = (!empty($start_date_ipd) && !empty($end_date_ipd));
    $date_condition_i = "";
    $date_condition_plain_i = "";
    $months_to_process_ipd = [$mn];

    if ($has_date_range_ipd) {
        $range_ipd = parseToThaiDateRange($start_date_ipd, $end_date_ipd);
        if ($range_ipd) {
            $start_date_th_i = $range_ipd['start_th'];
            $end_date_th_i = $range_ipd['end_th'];

            $date_condition_i = " STR_TO_DATE(i.dchdate, '%d/%m/%Y') BETWEEN '$start_date_th_i' AND '$end_date_th_i' ";
            $date_condition_plain_i = " STR_TO_DATE(dchdate, '%d/%m/%Y') BETWEEN '$start_date_th_i' AND '$end_date_th_i' ";
            $months_to_process_ipd = getMonthsInRange($start_date_ipd, $end_date_ipd);
        } else {
            $has_date_range_ipd = false;
        }
    }

    if (!$has_date_range_ipd) {
        $date_condition_i = " i.monthtxt = '$mn' ";
        $date_condition_plain_i = " monthtxt = '$mn' ";
    }

    $sql = "
        SELECT
            i.accountcode,
            i.accountname,
            COUNT(i.an) AS can,
            SUM(IFNULL(i.rcpt_money, 0)) AS rcpt_money,
            SUM(IFNULL(i.debit, 0)) AS debit,
            SUM(
                IFNULL((SELECT SUM(compensated) FROM imr_tb_check_invoice WHERE vn = i.an), 0)
                + IFNULL(i.follow_money, 0)
            ) AS compensated
        FROM imr_tb_debtor_rights_ipd AS i
        WHERE $date_condition_i
        GROUP BY i.accountcode, i.accountname
        ORDER BY i.accountcode ASC
    ";

    $result = mysqli_query($conn, $sql);

    echo '<div class="d-flex justify-content-between align-items-center mb-2 px-1">
            <span class="fw-semibold text-secondary small"><i class="bx bx-table text-danger me-1"></i> สรุปลูกหนี้รายผังบัญชี ผู้ป่วยใน (IPD)</span>
            <button type="button" class="btn btn-sm btn-outline-danger shadow-sm py-1 px-3" onclick="openDebtorTrendModal(\'\', \'\', \'IPD\')">
              <i class="bx bx-line-chart me-1"></i> วิเคราะห์แนวโน้มรายผัง
            </button>
          </div>';

    echo '<table class="table table-striped table-bordered">
            <thead>
                <tr>
                    <th>รหัสผังบัญชี</th>
                    <th>ชื่อผังบัญชี</th>
                    <th>จำนวน</th>
                    <th>ภาระหนี้</th>
                    <th>ชดเชย STM</th>
                    <th>ชดเชย DCKD</th>
                    <th>ส่วนต่าง</th>
                </tr>
            </thead>
            <tbody>';

    $cr_config_ipd = get_active_cr_config($conn);
    $auto_split_ipd = is_cr_auto_split_enabled($cr_config_ipd, 'IPD');
    $my_hospcode = isset($configData['hospcode']) ? $configData['hospcode'] : '';

    $cr_summary_ipd = [
        'is_effective' => false,
        'auto_split' => $auto_split_ipd,
        'transfers_by_account' => [],
        'target_account' => '1102050101.217',
        'cr_received_total' => 0.0,
        'cr_non_kidney_count' => 0,
        'cr_kidney_count' => 0,
        'cr_non_kidney_received_total' => 0.0,
        'cr_kidney_received_total' => 0.0,
        'cr_visits' => []
    ];
    $has_any_cr_ipd = false;

    $sss_config_ipd = get_active_sss_config($conn);
    $auto_split_sss_ipd = is_sss_auto_split_enabled($sss_config_ipd, 'IPD');
    $sss_summary_ipd = [
        'is_effective' => false,
        'auto_split' => $auto_split_sss_ipd,
        'transfers_by_account' => [],
        'target_account' => '1102050101.310',
        'sss_received_total' => 0.0,
        'sss_count' => 0,
        'sss_visits' => []
    ];
    $has_any_sss_ipd = false;

    $inactive_cr_months_ipd = [];
    $inactive_sss_months_ipd = [];

    foreach ($months_to_process_ipd as $m_txt_i) {
        if (is_cr_effective_for_month($cr_config_ipd, $m_txt_i) && $auto_split_ipd) {
            $an_filter_cr = null;
            if ($has_date_range_ipd) {
                $ans_cr_q = mysqli_query($conn, "SELECT an FROM imr_tb_debtor_rights_ipd WHERE monthtxt = '$m_txt_i' AND $date_condition_plain_i AND accountcode IN ('1102050101.202', '1102050101.217')");
                $an_filter_cr = [];
                if ($ans_cr_q) {
                    while ($ar = mysqli_fetch_assoc($ans_cr_q)) {
                        $an_filter_cr[] = $ar['an'];
                    }
                }
            }
            if (!$has_date_range_ipd || !empty($an_filter_cr)) {
                $s_cr_i = get_cr_splitting_summary_for_month($conn, $conn2, $m_txt_i, 'IPD', $cr_config_ipd, $my_hospcode, $an_filter_cr);
                if ($s_cr_i && !empty($s_cr_i['auto_split'])) {
                    $has_any_cr_ipd = true;
                    $cr_summary_ipd['is_effective'] = true;
                    $cr_summary_ipd['cr_received_total'] += $s_cr_i['cr_received_total'];
                    $cr_summary_ipd['cr_non_kidney_received_total'] += $s_cr_i['cr_non_kidney_received_total'];
                    $cr_summary_ipd['cr_non_kidney_count'] += $s_cr_i['cr_non_kidney_count'];
                    $cr_summary_ipd['cr_kidney_count'] += $s_cr_i['cr_kidney_count'];
                    $cr_summary_ipd['cr_kidney_received_total'] += $s_cr_i['cr_kidney_received_total'];
                    if (!isset($cr_summary_ipd['cr_received_comp'])) $cr_summary_ipd['cr_received_comp'] = 0.0;
                    $cr_summary_ipd['cr_received_comp'] += cleanNum($s_cr_i['cr_received_comp'] ?? 0);
                    foreach ($s_cr_i['cr_visits'] as $v_k => $v_val) {
                        $cr_summary_ipd['cr_visits'][$v_k] = $v_val;
                    }
                    foreach ($s_cr_i['transfers_by_account'] as $acc => $tr) {
                        if (!isset($cr_summary_ipd['transfers_by_account'][$acc])) {
                            $cr_summary_ipd['transfers_by_account'][$acc] = [
                                'original_debit' => 0.0,
                                'transfer_out' => 0.0,
                                'comp_out' => 0.0,
                                'remain_debit' => 0.0,
                                'cases' => 0,
                                'cr_cases' => 0,
                                'full_transfer_cases' => 0,
                                'partial_transfer_cases' => 0
                            ];
                        }
                        $cr_summary_ipd['transfers_by_account'][$acc]['original_debit'] += $tr['original_debit'];
                        $cr_summary_ipd['transfers_by_account'][$acc]['transfer_out'] += $tr['transfer_out'];
                        $cr_summary_ipd['transfers_by_account'][$acc]['comp_out'] += cleanNum($tr['comp_out'] ?? 0);
                        $cr_summary_ipd['transfers_by_account'][$acc]['remain_debit'] += $tr['remain_debit'];
                        $cr_summary_ipd['transfers_by_account'][$acc]['cases'] += $tr['cases'];
                        $cr_summary_ipd['transfers_by_account'][$acc]['cr_cases'] += $tr['cr_cases'];
                        $cr_summary_ipd['transfers_by_account'][$acc]['full_transfer_cases'] += $tr['full_transfer_cases'];
                        $cr_summary_ipd['transfers_by_account'][$acc]['partial_transfer_cases'] += $tr['partial_transfer_cases'];
                    }
                    if (!$has_date_range_ipd) {
                        sync_cr_breakdown_records($conn, $s_cr_i, $m_txt_i, 'IPD');
                    }
                }
            }
        } else {
            $inactive_cr_months_ipd[] = $m_txt_i;
        }

        if (is_sss_effective_for_month($sss_config_ipd, $m_txt_i) && $auto_split_sss_ipd) {
            $an_filter_sss = null;
            if ($has_date_range_ipd) {
                $ans_sss_q = mysqli_query($conn, "SELECT an FROM imr_tb_debtor_rights_ipd WHERE monthtxt = '$m_txt_i' AND $date_condition_plain_i AND accountcode IN ('1102050101.302', '1102050101.304', '1102050101.308', '1102050101.310')");
                $an_filter_sss = [];
                if ($ans_sss_q) {
                    while ($ar = mysqli_fetch_assoc($ans_sss_q)) {
                        $an_filter_sss[] = $ar['an'];
                    }
                }
            }
            if (!$has_date_range_ipd || !empty($an_filter_sss)) {
                $s_sss_i = get_sss_splitting_summary_for_month($conn, $conn2, $m_txt_i, 'IPD', $sss_config_ipd, $my_hospcode, $an_filter_sss);
                if ($s_sss_i) {
                    $has_any_sss_ipd = true;
                    $sss_summary_ipd['is_effective'] = true;
                    $sss_summary_ipd['sss_received_total'] += $s_sss_i['sss_received_total'];
                    $sss_summary_ipd['sss_count'] += $s_sss_i['sss_count'];
                    if (!isset($sss_summary_ipd['sss_received_comp'])) $sss_summary_ipd['sss_received_comp'] = 0.0;
                    $sss_summary_ipd['sss_received_comp'] += cleanNum($s_sss_i['sss_received_comp'] ?? 0);
                    foreach ($s_sss_i['sss_visits'] as $v_k => $v_val) {
                        $sss_summary_ipd['sss_visits'][$v_k] = $v_val;
                    }
                    foreach ($s_sss_i['transfers_by_account'] as $acc => $tr) {
                        if (!isset($sss_summary_ipd['transfers_by_account'][$acc])) {
                            $sss_summary_ipd['transfers_by_account'][$acc] = [
                                'original_debit' => 0.0,
                                'transfer_out' => 0.0,
                                'comp_out' => 0.0,
                                'remain_debit' => 0.0,
                                'cases' => 0,
                                'sss_cases' => 0,
                                'full_transfer_cases' => 0,
                                'partial_transfer_cases' => 0
                            ];
                        }
                        $sss_summary_ipd['transfers_by_account'][$acc]['original_debit'] += $tr['original_debit'];
                        $sss_summary_ipd['transfers_by_account'][$acc]['transfer_out'] += $tr['transfer_out'];
                        $sss_summary_ipd['transfers_by_account'][$acc]['comp_out'] += cleanNum($tr['comp_out'] ?? 0);
                        $sss_summary_ipd['transfers_by_account'][$acc]['remain_debit'] += $tr['remain_debit'];
                        $sss_summary_ipd['transfers_by_account'][$acc]['cases'] += $tr['cases'];
                        $sss_summary_ipd['transfers_by_account'][$acc]['sss_cases'] += $tr['sss_cases'];
                        $sss_summary_ipd['transfers_by_account'][$acc]['full_transfer_cases'] += $tr['full_transfer_cases'];
                        $sss_summary_ipd['transfers_by_account'][$acc]['partial_transfer_cases'] += $tr['partial_transfer_cases'];
                    }
                    if (!$has_date_range_ipd) {
                        sync_sss_breakdown_records($conn, $s_sss_i, $m_txt_i, 'IPD');
                    }
                }
            }
        } else {
            $inactive_sss_months_ipd[] = $m_txt_i;
        }
    }

    // รวมยอดลูกหนี้เดิมของผัง .217 จากเดือนที่ยังไม่ได้เปิดระบบ CR ในช่วงเวลาที่เลือก
    if (!empty($inactive_cr_months_ipd) && $has_any_cr_ipd) {
        $in_m_str_i = "'" . implode("','", array_map(function($m) use ($conn) { return mysqli_real_escape_string($conn, $m); }, $inactive_cr_months_ipd)) . "'";
        $q_inact_i = mysqli_query($conn, "SELECT COUNT(o.an) as c, COALESCE(SUM(o.debit), 0) as d,
                                           COALESCE(SUM(IFNULL(o.follow_money, 0) + IFNULL(stm.compensated, 0)), 0) as comp 
                                           FROM imr_tb_debtor_rights_ipd o
                                           LEFT JOIN imr_tb_check_invoice stm ON stm.vn = o.an
                                           WHERE o.accountcode = '1102050101.217' 
                                           AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%')
                                           AND o.monthtxt IN ($in_m_str_i) AND $date_condition_plain_i");
        if ($q_inact_i && $r_inact_i = mysqli_fetch_assoc($q_inact_i)) {
            $cr_summary_ipd['cr_non_kidney_count'] += intval($r_inact_i['c']);
            $cr_summary_ipd['cr_non_kidney_received_total'] += floatval($r_inact_i['d']);
            $cr_summary_ipd['cr_received_total'] += floatval($r_inact_i['d']);
            if (!isset($cr_summary_ipd['cr_received_comp'])) $cr_summary_ipd['cr_received_comp'] = 0.0;
            $cr_summary_ipd['cr_received_comp'] += floatval($r_inact_i['comp']);
        }
    }

    // รวมยอดลูกหนี้เดิมของผัง .310 จากเดือนที่ยังไม่ได้เปิดระบบ SSS ในช่วงเวลาที่เลือก
    if (!empty($inactive_sss_months_ipd) && $has_any_sss_ipd) {
        $in_m_str_si = "'" . implode("','", array_map(function($m) use ($conn) { return mysqli_real_escape_string($conn, $m); }, $inactive_sss_months_ipd)) . "'";
        $q_inact_si = mysqli_query($conn, "SELECT COUNT(an) as c, COALESCE(SUM(debit), 0) as d 
                                            FROM imr_tb_debtor_rights_ipd 
                                            WHERE accountcode = '1102050101.310' 
                                            AND monthtxt IN ($in_m_str_si) AND $date_condition_plain_i");
        if ($q_inact_si && $r_inact_si = mysqli_fetch_assoc($q_inact_si)) {
            $sss_summary_ipd['sss_count'] += intval($r_inact_si['c']);
            $sss_summary_ipd['sss_received_total'] += floatval($r_inact_si['d']);
        }
    }

    if (!$has_any_cr_ipd) $cr_summary_ipd = null;
    if (!$has_any_sss_ipd) $sss_summary_ipd = null;

    $summary_rows_ipd = [];
    $rendered_217 = false;
    $rendered_310 = false;

    if ($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            if (isset($row['cid'])) $row['cid'] = decrypt_data($row['cid']);
            if (isset($row['tel'])) $row['tel'] = decrypt_data($row['tel']);

            // ปรับยอด CR Cross-Account Splitting (ลดผังแม่ .202 และเพิ่มผัง .217)
            if ($cr_summary_ipd) {
                if (isset($cr_summary_ipd['transfers_by_account'][$row['accountcode']])) {
                    $tr_ipd = $cr_summary_ipd['transfers_by_account'][$row['accountcode']];
                    $row["debit"] = max(0, cleanNum($row["debit"]) - $tr_ipd['transfer_out']);
                    $row["can"] = max(0, intval($row["can"]) - $tr_ipd['full_transfer_cases']);
                    if (isset($tr_ipd['comp_out'])) {
                        $row["compensated"] = max(0, cleanNum($row["compensated"]) - $tr_ipd['comp_out']);
                    }
                } elseif ($row['accountcode'] === '1102050101.217') {
                    $rendered_217 = true;
                    $row["debit"] = cleanNum($cr_summary_ipd['cr_non_kidney_received_total']);
                    $row["can"] = $cr_summary_ipd['cr_non_kidney_count'];
                    if (!empty($cr_summary_ipd['cr_received_comp'])) {
                        $row["compensated"] = cleanNum($cr_summary_ipd['cr_received_comp']);
                    }
                }
            }

            // ปรับยอด SSS Instrument Cross-Account Splitting (ลดผังแม่ .302, .304, .308 และเพิ่มผัง .310)
            if ($sss_summary_ipd) {
                if (isset($sss_summary_ipd['transfers_by_account'][$row['accountcode']])) {
                    $tr_sss_ipd = $sss_summary_ipd['transfers_by_account'][$row['accountcode']];
                    $row["debit"] = max(0, cleanNum($row["debit"]) - $tr_sss_ipd['transfer_out']);
                    $row["can"] = max(0, intval($row["can"]) - $tr_sss_ipd['full_transfer_cases']);
                    if (isset($tr_sss_ipd['comp_out'])) {
                        $row["compensated"] = max(0, cleanNum($row["compensated"]) - $tr_sss_ipd['comp_out']);
                    }
                } elseif ($row['accountcode'] === '1102050101.310') {
                    $rendered_310 = true;
                    $row["debit"] = cleanNum($row["debit"]) + cleanNum($sss_summary_ipd['sss_received_total']);
                    $row["can"] = $sss_summary_ipd['sss_count'];
                    if (!empty($sss_summary_ipd['sss_received_comp'])) {
                        $row["compensated"] = cleanNum($row["compensated"]) + cleanNum($sss_summary_ipd['sss_received_comp']);
                    }
                }
            }

            if ($row["accountcode"] == '1102050101.201' || $row["accountcode"] == '1102050101.209') {
                $row["diffstm"] = 0;
            } else {
                $row["diffstm"] = cleanNum($row["debit"]) - cleanNum($row["compensated"]);
            }

            if (intval($row["can"]) <= 0 && cleanNum($row["debit"]) <= 0) {
                continue;
            }

            $summary_rows_ipd[] = $row;
        }
    }

    // 💡 [CR IPD Engine Standard] แสดงแถวผังลูกจำลอง 1102050101.217 อัตโนมัติหากไม่มีในฐานข้อมูลดิบ
    if (!$rendered_217 && $cr_summary_ipd && count($cr_summary_ipd['cr_visits']) > 0) {
        $acc217 = '1102050101.217';
        $accname217 = 'ลูกหนี้ค่ารักษา UC - IP บริการเฉพาะ (CR)';
        $cnt217 = count($cr_summary_ipd['cr_visits']);
        $tot217 = cleanNum($cr_summary_ipd['cr_received_total']);
        $comp217 = cleanNum($cr_summary_ipd['cr_received_comp'] ?? 0);
        $diff217 = max(0, $tot217 - $comp217);

        $summary_rows_ipd[] = [
            'accountcode' => $acc217,
            'accountname' => $accname217,
            'can' => $cnt217,
            'rcpt_money' => 0,
            'debit' => $tot217,
            'compensated' => $comp217,
            'diffstm' => $diff217
        ];
    }

    // 💡 [SSS IPD Engine Standard] แสดงแถวผังลูกจำลอง 1102050101.310 อัตโนมัติหากไม่มีในฐานข้อมูลดิบ
    if (!$rendered_310 && $sss_summary_ipd && count($sss_summary_ipd['sss_visits']) > 0) {
        $acc310 = '1102050101.310';
        $accname310 = 'ลูกหนี้ค่ารักษาประกันสังคม - ค่าใช้จ่ายสูง IP';
        $cnt310 = count($sss_summary_ipd['sss_visits']);
        $tot310 = cleanNum($sss_summary_ipd['sss_received_total']);
        $comp310 = cleanNum($sss_summary_ipd['sss_received_comp'] ?? 0);
        $diff310 = max(0, $tot310 - $comp310);

        $summary_rows_ipd[] = [
            'accountcode' => $acc310,
            'accountname' => $accname310,
            'can' => $cnt310,
            'rcpt_money' => 0,
            'debit' => $tot310,
            'compensated' => $comp310,
            'diffstm' => $diff310
        ];
    }

    // 💡 เรียงลำดับจากรหัส accountcode จากน้อยไปมาก (accountcode ASC เช่น .202 -> .217 -> .302 -> .308 -> .310 -> .402 -> .802)
    usort($summary_rows_ipd, function($a, $b) {
        return strcmp($a['accountcode'], $b['accountcode']);
    });

    if (!empty($summary_rows_ipd)) {
        $san = $sdebit = $compensated = $diffstms = 0;

        foreach ($summary_rows_ipd as $row) {
            $raw_acc_i = htmlspecialchars($row["accountcode"], ENT_QUOTES, 'UTF-8');
            $raw_name_escaped_i = htmlspecialchars(addslashes($row["accountname"]), ENT_QUOTES, 'UTF-8');
            $trend_icon_i = '<a href="javascript:void(0)" onclick="openDebtorTrendModal(\'' . $raw_acc_i . '\', \'' . $raw_name_escaped_i . '\', \'IPD\')" class="ms-1 text-danger text-decoration-none" title="คลิกวิเคราะห์แนวโน้มผัง ' . $raw_acc_i . '"><i class="bx bx-line-chart"></i></a>';

            echo '<tr>
                    <td><a href="#" onclick="stmgeti(\'' . $row["accountcode"] . '\', \'' . $row["accountname"] . '\')">' . htmlspecialchars($row["accountcode"]) . '</a></td>
                    <td><a href="#" onclick="stmgeti(\'' . $row["accountcode"] . '\', \'' . $row["accountname"] . '\')">' . htmlspecialchars($row["accountname"]) . '</a> ' . $trend_icon_i . '</td>
                    <td>' . number_format((float)$row["can"], 0) . '</td>
                    <td style="color: blue; font-weight: bold;">' . formatMoney($row["debit"], 2) . '</td>
                    <td style="color: #00b215; font-weight: bold;">' . formatMoney($row["compensated"], 2) . '</td>
                    <td style="color: #a49822; font-weight: bold;">-</td>
                    <td style="color: #cd641f; font-weight: bold;">' . formatMoney($row["diffstm"], 2) . '</td>
                </tr>';

            $san += $row["can"];
            $sdebit += $row["debit"];
            $compensated += $row["compensated"];
            $diffstms += $row["diffstm"];
        }

        echo '</tbody>
              <tfoot>
                <tr style="background:#f5f5f5;">
                    <td colspan="2" style="text-align:center; color:blue; font-weight:bold;">รวม</td>
                    <td>' . number_format((float)$san, 0) . '</td>
                    <td style="color: blue; font-weight: bold;">' . formatMoney($sdebit, 2) . '</td>
                    <td style="color: #00b215; font-weight: bold;">' . formatMoney($compensated, 2) . '</td>
                    <td style="color: #a49822; font-weight: bold;">0.00</td>
                    <td style="color: #cd641f; font-weight: bold;">' . formatMoney($diffstms, 2) . '</td>
                </tr>
              </tfoot>';
    } else {
        echo '<tr><td colspan="7" style="text-align:center;">ไม่พบข้อมูลในเดือนที่เลือก</td></tr>';
    }

    echo '</table>';
}





        if(isset($_POST['actionrep'])){
          $sql = "SELECT maininscl,department,COUNT(rep) as rep,sum(uc_money) as uc_money,sum(collected) as collected ,sum(compensated) as compensated
                  FROM imr_tb_check_rep
                  GROUP BY  maininscl
                  ORDER BY rep desc";

          $result = mysqli_query($conn, $sql);

    echo '<table class="table table-striped table-bordered">
                  <thead>
                    <tr>
                      <th>สิทธิหลัก</th>
                      <th>ลูกหนี้สิทธิ</th>
                      <th>เรียกเก็บ</th>
                      <th>เงินชดเชย</th>
                    </tr>
                  </thead>
                  <tbody>';

            if ($result && mysqli_num_rows($result) > 0) {
              // output data of each row
              $i=1;$uc_money=0;$collected=0;$compensated=0;
              while ($row = mysqli_fetch_assoc($result)) {
    if (isset($row['cid'])) $row['cid'] = decrypt_data($row['cid']);
    if (isset($row['tel'])) $row['tel'] = decrypt_data($row['tel']);

                echo'<tr>
                      <td>'.$row["maininscl"].'</td>
                      <td>'.number_format((float)$row["uc_money"],0).'</td>
                      <td>'.formatMoney($row["collected"], 2).'</td>
                      <td>'.formatMoney($row["compensated"], 2).'</td>
                    </tr>
                ';

                $uc_money = $uc_money + cleanNum($row["uc_money"]);
                $collected = $collected + cleanNum($row["collected"]);
                $compensated = $compensated + cleanNum($row["compensated"]);

                $i++;
                }

                echo'<tr>
                      <td style="text-align:center;color: blue;font-weight: bold;" colspan="1">รวม</td>
                      <td style="color: blue;font-weight: bold;" >'.number_format((float)$uc_money,0).'</td>
                      <td style="color: blue;font-weight: bold;" >'.formatMoney($collected, 2).'</td>
                      <td style="color: blue;font-weight: bold;" >'.formatMoney($compensated, 2).'</td>
                    </tr>';

              }

              echo'</tbody>
                  </table>';
        }





        if (isset($_POST['actionckd'])) {

          $sql = "(
          SELECT
          stm_doc AS doc_no,
          SUM(amount) AS compensated,
          'OFC' AS fund,
          'ฟอกไต OFC-สิทธิข้าราชการ/สิทธิหน่วยงานต้นสังกัด' AS source
          FROM imr_tb_seamless_dckd_summary_ofc
          GROUP BY stm_doc
          )
          UNION ALL
          (
          SELECT
          rep AS doc_no,
          SUM(compensated) AS compensated,
          fund,
          CASE
          WHEN fund = 'UCS' THEN 'ฟอกไต UCS-สิทธิบัตรทอง'
          WHEN fund = 'SSS' THEN 'ฟอกไต SSS-สิทธิประกันสังคม'
          WHEN fund = 'LGO' THEN 'ฟอกไต LGO-สิทธิ อปท.'
          ELSE CONCAT('ฟอกไต ', fund, ' - สิทธิ')
          END AS source
          FROM imr_tb_seamless_dckd
          GROUP BY rep, fund
          )
          ORDER BY FIELD(source,
          'ฟอกไต UCS-สิทธิบัตรทอง',
          'ฟอกไต SSS-สิทธิประกันสังคม',
          'ฟอกไต OFC-สิทธิข้าราชการ/สิทธิหน่วยงานต้นสังกัด',
          'ฟอกไต LGO-สิทธิ อปท.'
        ), doc_no DESC";

        $result = mysqli_query($conn, $sql);

    echo '<table class="table table-striped table-bordered">
        <thead>
        <tr>
        <th style="background-color: #ededed;">กองทุน</th>
        <th style="background-color: #ededed;">เลขหนังสือ</th>
        <th style="background-color: #ededed;">เงินชดเชย DCKD</th>
        </tr>
        </thead>
        <tbody>';

        if ($result && mysqli_num_rows($result) > 0) {
          $group_total = 0;
          $compensated_total = 0;
          $ucstotal = 0;
          $ssstotal = 0;
          $ofctotal = 0;

          $current_source = '';
          $first_row = true;

          while ($row = mysqli_fetch_assoc($result)) {
    if (isset($row['cid'])) $row['cid'] = decrypt_data($row['cid']);
    if (isset($row['tel'])) $row['tel'] = decrypt_data($row['tel']);
            // เปลี่ยนกลุ่ม
            if ($current_source !== $row["source"]) {
                // แสดงรวมกลุ่มก่อนหน้า
              if (!$first_row) {
                echo '<tr>
                <td colspan="2" style="text-align:right; font-weight:bold; color:green;">รวมชดเชย ' . fundLabel($current_source) . '</td>
                <td style="font-weight:bold; color:green;">' . formatMoney($group_total, 2) . '</td>
                </tr>';
              }

              $current_source = $row["source"];
              $group_total = 0;

              echo '<tr>
              <td colspan="3" style="background-color:#f0f0f0;font-weight:bold;">' . $current_source . '</td>
              </tr>';

              $first_row = false;
            }

            echo '<tr>
            <td>' . $row["fund"] . '</td>
            <td>' . $row["doc_no"] . '</td>
            <td>' . formatMoney($row["compensated"], 2) . '</td>
            </tr>';

            $group_total += $row["compensated"];
            $compensated_total += $row["compensated"];

            // รวมแยกกองทุน
            if ($row["fund"] === "UCS") {
              $ucstotal += $row["compensated"];
            } elseif ($row["fund"] === "SSS") {
              $ssstotal += $row["compensated"];
            } elseif ($row["fund"] === "OFC") {
              $ofctotal += $row["compensated"];
            }
          }

        // รวมกลุ่มสุดท้าย
          echo '<tr>
          <td colspan="2" style="text-align:right; font-weight:bold; color:green;">รวมชดเชย ' . fundLabel($current_source) . '</td>
          <td style="font-weight:bold; color:green;">' . formatMoney($group_total, 2) . '</td>
          </tr>';


        // 🔷 รวมทั้งหมด
          echo '<tr>
          <td colspan="2" style="text-align:center;color: blue;font-weight: bold;">รวมทั้งหมดทุกกองทุน</td>
          <td style="color: blue;font-weight: bold;">' . formatMoney($compensated_total, 2) . '</td>
          </tr>';
        }

        echo '</tbody></table>';
      }








        if(isset($_POST['actionstm'])){
          $sql = "SELECT accountcode,accountname,COUNT(vn) as cvn,sum(debit) as debit,sum(compensated) as compensated,sum(diff) as diff,sum(down) as down,sum(up) as up
                  FROM imr_tb_check_invoice

                  GROUP BY  accountname
                  ORDER BY cvn desc";

          $result = mysqli_query($conn, $sql);

    echo '<table class="table table-striped table-bordered">
                  <thead>
                    <tr>
                      <th style="background-color: #ededed;">รหัสผังบัญชี</th>
                      <th style="background-color: #ededed;">ชื่อผังบัญชี</th>
                      <th style="background-color: #ededed;">จำนวน</th>
                      <th style="background-color: #ededed;">ภาระหนี้</th>
                      <th style="background-color: #ededed;">เงินชดเชย</th>
                      <th style="background-color: #ededed;">ผลต่าง</th>
                      <th style="background-color: #ededed;">ส่วนต่ำ</th>
                      <th style="background-color: #ededed;">ส่วนสูง</th>
                    </tr>
                  </thead>
                  <tbody>';


        if ($result && mysqli_num_rows($result) > 0) {
          // output data of each row
          $i=1;$san=0;$srcpt_money=0;$sdebit=0;$diff=0;$down=0;$up=0;
          while ($row = mysqli_fetch_assoc($result)) {
    if (isset($row['cid'])) $row['cid'] = decrypt_data($row['cid']);
    if (isset($row['tel'])) $row['tel'] = decrypt_data($row['tel']);

            echo'<tr>
                  <td>'.$row["accountcode"].'</td>
                  <td>'.$row["accountname"].'</td>
                  <td>'.number_format((float)$row["cvn"],0).'</td>
                  <td>'.formatMoney($row["debit"], 2).'</td>
                  <td>'.formatMoney($row["compensated"], 2).'</td>
                  <td>'.formatMoney($row["diff"], 2).'</td>
                  <td>'.formatMoney($row["down"], 2).'</td>
                  <td>'.formatMoney($row["up"], 2).'</td>

                </tr>
            ';

            $san = $san + cleanNum($row["cvn"]);
            $sdebit = $sdebit + cleanNum($row["debit"]);
            $srcpt_money = $srcpt_money + cleanNum($row["compensated"]);
            $diff = $diff + cleanNum($row["diff"]);
            $down = $down + cleanNum($row["down"]);
            $up = $up + cleanNum($row["up"]);

            $i++;
            }

            echo'<tr>
                  <td style="text-align:center;color: blue;font-weight: bold;" colspan="2">รวม</td>
                  <td>'.number_format((float)$san,0).'</td>
                  <td>'.formatMoney($sdebit, 2).'</td>
                  <td style="color: blue;font-weight: bold;" >'.formatMoney($srcpt_money, 2).'</td>
                  <td style="color: #ff6d07;font-weight: bold;" >'.formatMoney($diff, 2).'</td>
                  <td style="color: #34b300;font-weight: bold;" >'.formatMoney($down, 2).'</td>
                  <td style="color: #ff2800;font-weight: bold;" >'.formatMoney($up, 2).'</td>

                </tr>';

          }

          echo'</tbody>
              </table>';
        }


        // =========================================================================
        // [อัปเดตอัจฉริยะ] ชุดแสดงผลเมื่อคลิกผังบัญชีสรุป ผู้ป่วยนอก (stmgeto)
        // ดึงข้อมูลสถานพยาบาลหลัก (Hospmain) "ปัจจุบันล่าสุด" ของคนไข้รายบุคคลผ่าน $conn2
        // =========================================================================
        if(isset($_POST['stmgeto'])){
            $stmget = mysqli_real_escape_string($conn, $_POST['stmgeto']);
            $mn = mysqli_real_escape_string($conn, $_POST['yyy']);

            $start_date_opd = isset($_POST['start_date_opd']) ? mysqli_real_escape_string($conn, $_POST['start_date_opd']) : '';
            $end_date_opd = isset($_POST['end_date_opd']) ? mysqli_real_escape_string($conn, $_POST['end_date_opd']) : '';

            $has_date_range_opd = (!empty($start_date_opd) && !empty($end_date_opd));
            $date_condition_stm_o = "";
            $months_to_process_opd = [$mn];

            if ($has_date_range_opd) {
                $range_info_opd = parseToThaiDateRange($start_date_opd, $end_date_opd);
                if ($range_info_opd) {
                    $start_date_th_stm = $range_info_opd['start_th'];
                    $end_date_th_stm = $range_info_opd['end_th'];

                    $date_condition_stm_o = " STR_TO_DATE(o.vstdate, '%d/%m/%Y') BETWEEN '$start_date_th_stm' AND '$end_date_th_stm' ";
                    $months_to_process_opd = getMonthsInRange($start_date_opd, $end_date_opd);
                } else {
                    $has_date_range_opd = false;
                }
            }

            if (!$has_date_range_opd) {
                $date_condition_stm_o = " o.monthtxt = '$mn' ";
            }

            $target_vns_str = "''";
            $target_vns_11504_str = "''";
            $target_vns_14429_str = "''";
            $target_vns_23576_str = "''";
            $vn_q = mysqli_query($conn, "SELECT o.vn FROM imr_tb_debtor_rights_opd o WHERE o.accountcode = '1102050101.203' AND $date_condition_stm_o");
            if($vn_q && mysqli_num_rows($vn_q) > 0) {
                $vn_list = [];
                while ($v = mysqli_fetch_assoc($vn_q)) {
                    if (isset($v['cid'])) $v['cid'] = decrypt_data($v['cid']);
                    if (isset($v['tel'])) $v['tel'] = decrypt_data($v['tel']);
                    $vn_list[] = "'" . mysqli_real_escape_string($conn2, $v['vn']) . "'";
                }
                $in_vns = implode(",", $vn_list);
                $hosp_q = mysqli_query($conn2, "SELECT vn, hospmain FROM ovst WHERE vn IN ($in_vns) AND hospmain IN ('11504', '14429', '23576')");
                if($hosp_q) {
                    $target_vns = [];
                    $vns_11504 = [];
                    $vns_14429 = [];
                    $vns_23576 = [];
                    while ($h = mysqli_fetch_assoc($hosp_q)) {
                        if (isset($h['cid'])) $h['cid'] = decrypt_data($h['cid']);
                        if (isset($h['tel'])) $h['tel'] = decrypt_data($h['tel']);
                        $target_vns[] = "'" . $h['vn'] . "'";
                        if ($h['hospmain'] == '11504') $vns_11504[] = "'" . $h['vn'] . "'";
                        elseif ($h['hospmain'] == '14429') $vns_14429[] = "'" . $h['vn'] . "'";
                        elseif ($h['hospmain'] == '23576') $vns_23576[] = "'" . $h['vn'] . "'";
                    }
                    if(count($target_vns) > 0) $target_vns_str = implode(",", $target_vns);
                    if(count($vns_11504) > 0) $target_vns_11504_str = implode(",", $vns_11504);
                    if(count($vns_14429) > 0) $target_vns_14429_str = implode(",", $vns_14429);
                    if(count($vns_23576) > 0) $target_vns_23576_str = implode(",", $vns_23576);
                }
            }

            // 1. ดึงการตั้งค่า CR Splitting สำหรับ OPD
            $cr_config = get_active_cr_config($conn);
            $auto_split_opd = is_cr_auto_split_enabled($cr_config, 'OPD');
            $my_hospcode = isset($configData['hospcode']) ? $configData['hospcode'] : '';
            $all_cr_visits = [];
            $is_cr_effective = false;

            // 1.1 ดึงการตั้งค่า SSS Splitting สำหรับ OPD
            $sss_config = get_active_sss_config($conn);
            $auto_split_sss_opd = is_sss_auto_split_enabled($sss_config, 'OPD');
            $all_sss_visits = [];
            $is_sss_effective = false;

            foreach ($months_to_process_opd as $m_stm_txt) {
                if (is_cr_effective_for_month($cr_config, $m_stm_txt) && $auto_split_opd) {
                    $is_cr_effective = true;
                    $vn_filter_cr = null;
                    if ($has_date_range_opd) {
                        $vns_m_q = mysqli_query($conn, "SELECT vn FROM imr_tb_debtor_rights_opd o WHERE monthtxt = '$m_stm_txt' AND $date_condition_stm_o AND accountcode IN ('1102050101.201','1102050101.209','1102050101.203','1102050101.216')");
                        $vn_filter_cr = [];
                        if ($vns_m_q) {
                            while ($vr = mysqli_fetch_assoc($vns_m_q)) {
                                $vn_filter_cr[] = $vr['vn'];
                            }
                        }
                    }
                    if (!$has_date_range_opd || !empty($vn_filter_cr)) {
                        $s = get_cr_splitting_summary_for_month($conn, $conn2, $m_stm_txt, 'OPD', $cr_config, $my_hospcode, $vn_filter_cr);
                        if ($s && !empty($s['cr_visits'])) {
                            foreach ($s['cr_visits'] as $v_k => $v_v) {
                                $all_cr_visits[$v_k] = $v_v;
                            }
                        }
                    }
                }

                if (is_sss_effective_for_month($sss_config, $m_stm_txt) && $auto_split_sss_opd) {
                    $is_sss_effective = true;
                    $vn_filter_sss = null;
                    if ($has_date_range_opd) {
                        $vns_sss_q = mysqli_query($conn, "SELECT vn FROM imr_tb_debtor_rights_opd o WHERE monthtxt = '$m_stm_txt' AND $date_condition_stm_o AND accountcode IN ('1102050101.301','1102050101.303','1102050101.307','1102050101.309')");
                        $vn_filter_sss = [];
                        if ($vns_sss_q) {
                            while ($vr = mysqli_fetch_assoc($vns_sss_q)) {
                                $vn_filter_sss[] = $vr['vn'];
                            }
                        }
                    }
                    if (!$has_date_range_opd || !empty($vn_filter_sss)) {
                        $s_sss = get_sss_splitting_summary_for_month($conn, $conn2, $m_stm_txt, 'OPD', $sss_config, $my_hospcode, $vn_filter_sss);
                        if ($s_sss && !empty($s_sss['sss_visits'])) {
                            foreach ($s_sss['sss_visits'] as $v_k => $v_v) {
                                $all_sss_visits[$v_k] = $v_v;
                            }
                        }
                    }
                }
            }

            $is_kidney_click = (strpos($stmget, '_KIDNEY') !== false);
            $is_target_216 = ($stmget === '1102050101.216' || (strpos($stmget, '1102050101.216') !== false && !$is_kidney_click));
            $is_target_309 = ($stmget === '1102050101.309' || (strpos($stmget, '1102050101.309') !== false && !$is_kidney_click));
            $is_hosp_11504_click = (strpos($stmget, '_HOSP_11504') !== false);
            $is_hosp_14429_click = (strpos($stmget, '_HOSP_14429') !== false);
            $is_hosp_23576_click = (strpos($stmget, '_HOSP_23576') !== false);
            $is_hospmain_click = ($is_hosp_11504_click || $is_hosp_14429_click || $is_hosp_23576_click);
            $is_sss_parent_opd = $is_sss_effective && $auto_split_sss_opd && in_array(explode('_', $stmget)[0], ['1102050101.301', '1102050101.303', '1102050101.307']) && is_sss_parent_account_enabled($sss_config, explode('_', $stmget)[0]) && !$is_kidney_click && !$is_hospmain_click;
            $is_cr_parent_opd = $is_cr_effective && $auto_split_opd && in_array(explode('_', $stmget)[0], ['1102050101.201', '1102050101.209', '1102050101.203']) && is_cr_parent_account_enabled($cr_config, explode('_', $stmget)[0]) && !$is_kidney_click && !$is_hospmain_click;

            if ($is_kidney_click) {
                $base_account = str_replace('_KIDNEY', '', $stmget);
                $condition = "o.accountcode = '$base_account' AND (o.pttypename LIKE '%ฟอกไต%' OR o.pttypename LIKE '%ไต%')";
            } elseif ($is_hosp_11504_click) {
                $base_account = str_replace('_HOSP_11504', '', $stmget);
                $condition = "o.accountcode = '$base_account' AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%') AND o.vn IN ($target_vns_11504_str)";
            } elseif ($is_hosp_14429_click) {
                $base_account = str_replace('_HOSP_14429', '', $stmget);
                $condition = "o.accountcode = '$base_account' AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%') AND o.vn IN ($target_vns_14429_str)";
            } elseif ($is_hosp_23576_click) {
                $base_account = str_replace('_HOSP_23576', '', $stmget);
                $condition = "o.accountcode = '$base_account' AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%') AND o.vn IN ($target_vns_23576_str)";
            } else {
                if ($is_target_216 && !empty($all_cr_visits)) {
                    $transfer_vns = array_keys($all_cr_visits);
                    $transfer_vns_quoted = !empty($transfer_vns) ? "'" . implode("','", array_map(function($v) use ($conn) { return mysqli_real_escape_string($conn, $v); }, $transfer_vns)) . "'" : "''";
                    $condition = "((o.accountcode = '1102050101.216') OR (o.vn IN ($transfer_vns_quoted))) AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%')";
                } elseif ($is_target_309 && !empty($all_sss_visits)) {
                    $transfer_sss_vns = array_keys($all_sss_visits);
                    $transfer_sss_vns_quoted = !empty($transfer_sss_vns) ? "'" . implode("','", array_map(function($v) use ($conn) { return mysqli_real_escape_string($conn, $v); }, $transfer_sss_vns)) . "'" : "''";
                    $condition = "((o.accountcode = '1102050101.309') OR (o.vn IN ($transfer_sss_vns_quoted))) AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%')";
                } elseif ($stmget == '1102050101.203') {
                    $condition = "o.accountcode = '$stmget' AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%') AND o.vn NOT IN ($target_vns_str)";
                } else {
                    $condition = "o.accountcode = '$stmget' AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%')";
                }
            }

            $is_stmget_203_only = (!$is_target_216 && strpos($stmget, '1102050101.203') !== false);
            $sql = "
                SELECT
                    " . ($is_stmget_203_only ? "o.bill" : "CASE WHEN o.accountcode = '1102050101.203' THEN o.bill ELSE COALESCE(stm.rep, ckd.rep, ckd_ofc.stm_doc, o.bill) END") . " AS bookno,
                    o.accountcode,
                    CASE
                        WHEN (o.pttypename LIKE '%ฟอกไต%' OR o.pttypename LIKE '%ไต%') THEN REPLACE(o.accountname, 'ลูกหนี้ค่ารักษา', 'ผู้ป่วยไตวายเรื้อรัง')
                        WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_11504_str)) THEN REPLACE(o.accountname, 'ลูกหนี้ค่ารักษา', '- ลูกหนี้ รพ.ค่าย เบิก นค.')
                        WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_14429_str)) THEN REPLACE(o.accountname, 'ลูกหนี้ค่ารักษา', '- ลูกหนี้ เทศบาล 1 วัดเหนือ เบิก นค.')
                        WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_23576_str)) THEN REPLACE(o.accountname, 'ลูกหนี้ค่ารักษา', '- ลูกหนี้ เทศบาล 2 สระสิม เบิก นค.')
                        ELSE o.accountname
                    END AS accountname,
                    o.vn, o.hn, o.vstdate, o.cid, o.ptname, o.debit, o.income, (o.income - COALESCE(o.original_debit, o.debit)) as incomediff,
                    " . ($is_stmget_203_only ? "0" : "IF(o.accountcode = '1102050101.203', 0, stm.compensated)") . " AS compensated,
                    " . ($is_stmget_203_only ? "0" : "IF(o.accountcode = '1102050101.203', 0, ckd.compensated)") . " AS ckd_compensated,
                    " . ($is_stmget_203_only ? "0" : "IF(o.accountcode = '1102050101.203', 0, ckd_ofc.amount)") . " AS ofc_compensated,
                    o.bill, o.follow_money, o.totalall,
                    o.mobile, o.billdate, o.pttypename, o.monthtxt
                FROM imr_tb_debtor_rights_opd o
                LEFT JOIN imr_tb_check_invoice stm ON stm.vn = o.vn
                LEFT JOIN imr_tb_seamless_dckd ckd ON ckd.vn = o.vn
                LEFT JOIN imr_tb_seamless_dckd_ofc ckd_ofc ON ckd_ofc.vn = o.vn
                WHERE $condition AND $date_condition_stm_o
                GROUP BY o.vn
                ORDER BY o.accountcode ASC, o.vstdate ASC
            ";

            $result = mysqli_query($conn, $sql);
            $raw_rows = [];
            $vns_to_detect = [];
            if ($result && mysqli_num_rows($result) > 0) {
                while ($r = mysqli_fetch_assoc($result)) {
                    $raw_rows[] = $r;
                    if (!empty($r['vn'])) $vns_to_detect[] = $r['vn'];
                }
            }

            $is_cr_target_account_opd = $is_cr_effective && $auto_split_opd && ($is_target_216 || strpos($stmget, '1102050101.216') !== false) && !$is_kidney_click;
            $is_sss_target_account_opd = $is_sss_effective && $auto_split_sss_opd && ($is_target_309 || strpos($stmget, '1102050101.309') !== false) && !$is_kidney_click;

            $cr_map = [];
            $sss_map = [];
            $subgroup_stats = [];

            $check_stm_m = !empty($mn) ? $mn : (!empty($months_to_process_opd) ? $months_to_process_opd : null);

            if ($is_cr_target_account_opd || $is_cr_parent_opd) {
                if (!empty($vns_to_detect) && $conn2) {
                    $cr_map = detect_cr_types_for_visit_list($conn2, $vns_to_detect, 'OPD', $cr_config, $my_hospcode, $check_stm_m);
                }

                $subgroup_stats = [
                    'ALL' => [
                        'id' => 'ALL',
                        'title' => 'ทั้งหมด (All CR)',
                        'short_name' => 'ทั้งหมด',
                        'count' => 0,
                        'debit' => 0.0
                    ]
                ];
                $sg_source_opd = isset($cr_config['subgroups_opd']) ? $cr_config['subgroups_opd'] : (isset($cr_config['subgroups']) ? $cr_config['subgroups'] : []);
                if (!empty($sg_source_opd)) {
                    foreach ($sg_source_opd as $sg_id => $sg) {
                        if (!is_cr_subgroup_enabled($cr_config, $sg_id, 'OPD', $check_stm_m)) continue;
                        $subgroup_stats[$sg_id] = [
                            'id' => $sg_id,
                            'title' => $sg['title'] ?? $sg_id,
                            'short_name' => $sg['short_name'] ?? $sg_id,
                            'count' => 0,
                            'debit' => 0.0
                        ];
                    }
                }
            } elseif ($is_sss_target_account_opd || $is_sss_parent_opd) {
                if (!empty($vns_to_detect) && $conn2) {
                    $sss_map = detect_sss_types_for_visit_list($conn2, $vns_to_detect, 'OPD', $sss_config, $my_hospcode, $check_stm_m);
                }

                $subgroup_stats = [
                    'ALL' => [
                        'id' => 'ALL',
                        'title' => 'ทั้งหมด (All SSS)',
                        'short_name' => 'ทั้งหมด',
                        'count' => 0,
                        'debit' => 0.0
                    ]
                ];
                $sg_source_sss_opd = isset($sss_config['subgroups_opd']) ? $sss_config['subgroups_opd'] : [];
                if (!empty($sg_source_sss_opd)) {
                    foreach ($sg_source_sss_opd as $sg_id => $sg) {
                        if (!is_sss_subgroup_enabled($sss_config, $sg_id, 'OPD', $check_stm_m)) continue;
                        $subgroup_stats[$sg_id] = [
                            'id' => $sg_id,
                            'title' => $sg['title'] ?? $sg_id,
                            'short_name' => $sg['short_name'] ?? $sg_id,
                            'count' => 0,
                            'debit' => 0.0
                        ];
                    }
                }
            }

            $cr_bd_map = [];
            $sss_bd_map = [];
            if (!empty($vns_to_detect)) {
                $safe_det_vns = "'" . implode("','", array_map(function($v) use ($conn) { return mysqli_real_escape_string($conn, $v); }, $vns_to_detect)) . "'";
                $q_cr_bd = mysqli_query($conn, "SELECT vn, item_amount, general_remain_amount, cr_type, items_data, compensated, bill, billdate, settle_status FROM imr_tb_debtor_cr_breakdown WHERE visit_type = 'OPD' AND vn IN ($safe_det_vns) ORDER BY CASE WHEN bill IS NOT NULL AND TRIM(bill) != '' AND TRIM(bill) != '-' THEN 1 ELSE 2 END ASC, CASE WHEN compensated IS NOT NULL AND compensated > 0 THEN 1 ELSE 2 END ASC, id DESC");
                if ($q_cr_bd) {
                    while ($bd = mysqli_fetch_assoc($q_cr_bd)) {
                        $v = $bd['vn'];
                        if (!isset($cr_bd_map[$v]) || (!empty($bd['bill']) && empty($cr_bd_map[$v]['bill']))) {
                            $cr_bd_map[$v] = $bd;
                        }
                    }
                }
                $q_sss_bd = mysqli_query($conn, "SELECT vn, item_amount, general_remain_amount, sss_type, items_data, compensated, bill, billdate, settle_status FROM imr_tb_debtor_sss_breakdown WHERE visit_type = 'OPD' AND vn IN ($safe_det_vns) ORDER BY CASE WHEN bill IS NOT NULL AND TRIM(bill) != '' AND TRIM(bill) != '-' THEN 1 ELSE 2 END ASC, CASE WHEN compensated IS NOT NULL AND compensated > 0 THEN 1 ELSE 2 END ASC, id DESC");
                if ($q_sss_bd) {
                    while ($bd = mysqli_fetch_assoc($q_sss_bd)) {
                        $v = $bd['vn'];
                        if (!isset($sss_bd_map[$v]) || (!empty($bd['bill']) && empty($sss_bd_map[$v]['bill']))) {
                            $sss_bd_map[$v] = $bd;
                        }
                    }
                }
            }

            $all_display_rows = [];

            foreach ($raw_rows as $row) {
                $vn = $row['vn'];
                $row['income_original'] = floatval(cleanNum($row['income']));
                $row['incomediff_original'] = floatval(cleanNum($row['incomediff']));
                $is_transferred_visit = isset($all_cr_visits[$vn]);
                $is_sss_transferred_visit = isset($all_sss_visits[$vn]);

                if ($is_target_216 && !empty($all_cr_visits)) {
                    if ($is_transferred_visit) {
                        $vinfo = $all_cr_visits[$vn];
                        if (!empty($vinfo['is_kidney'])) continue;
                        $row['debit'] = $vinfo['cr_amount'];
                        $row['income'] = $vinfo['cr_amount'];
                        $row['incomediff'] = 0.0;
                        $row['cr_origin_acc'] = $vinfo['origin_accountcode'] ?? ($vinfo['origin_account'] ?? '1102050101.201');

                        $saved_cr_items = !empty($cr_bd_map[$vn]['items_data']) ? json_decode($cr_bd_map[$vn]['items_data'], true) : (!empty($vinfo['items']) ? $vinfo['items'] : null);
                        $saved_cr_types = !empty($cr_bd_map[$vn]['cr_type']) ? array_values(array_filter(array_map('trim', explode(',', $cr_bd_map[$vn]['cr_type'])))) : (!empty($vinfo['cr_types']) ? $vinfo['cr_types'] : null);
                        $row['cr_types'] = (!empty($saved_cr_types) && is_array($saved_cr_types)) ? $saved_cr_types : (isset($cr_map[$vn]['cr_types']) ? $cr_map[$vn]['cr_types'] : []);
                        $row['items'] = (!empty($saved_cr_items) && is_array($saved_cr_items)) ? $saved_cr_items : (isset($cr_map[$vn]['items']) ? $cr_map[$vn]['items'] : []);

                        if (isset($cr_bd_map[$vn])) {
                            $row['follow_money'] = cleanNum($cr_bd_map[$vn]['compensated']);
                            $row['bill'] = $cr_bd_map[$vn]['bill'];
                            $row['billdate'] = $cr_bd_map[$vn]['billdate'];
                            if (!empty($cr_bd_map[$vn]['bill'])) $row['bookno'] = $cr_bd_map[$vn]['bill'];
                        } else {
                            $row['follow_money'] = min(cleanNum($row['follow_money']), floatval($vinfo['cr_amount']));
                        }
                    } else {
                        $row['cr_origin_acc'] = '1102050101.216';
                        $saved_cr_items = !empty($cr_bd_map[$vn]['items_data']) ? json_decode($cr_bd_map[$vn]['items_data'], true) : null;
                        $saved_cr_types = !empty($cr_bd_map[$vn]['cr_type']) ? array_values(array_filter(array_map('trim', explode(',', $cr_bd_map[$vn]['cr_type'])))) : null;
                        $row['cr_types'] = (!empty($saved_cr_types) && is_array($saved_cr_types)) ? $saved_cr_types : (isset($cr_map[$vn]['cr_types']) ? $cr_map[$vn]['cr_types'] : []);
                        $row['items'] = (!empty($saved_cr_items) && is_array($saved_cr_items)) ? $saved_cr_items : (isset($cr_map[$vn]['items']) ? $cr_map[$vn]['items'] : []);
                        $v_month = !empty($row['monthtxt']) ? $row['monthtxt'] : '';
                        if (empty($v_month) && !empty($row['vstdate'])) {
                            $p_v = explode('/', $row['vstdate']);
                            if (count($p_v) === 3) {
                                $y = intval($p_v[2]);
                                if ($y > 2400) $y -= 543;
                                $v_month = intval($p_v[1]) . '-' . $y;
                            }
                        }
                        if (is_cr_effective_for_month($cr_config, $v_month) && isset($cr_bd_map[$vn])) {
                            $row['follow_money'] = cleanNum($cr_bd_map[$vn]['compensated']);
                            $row['bill'] = $cr_bd_map[$vn]['bill'];
                            $row['billdate'] = $cr_bd_map[$vn]['billdate'];
                            if (!empty($cr_bd_map[$vn]['bill'])) $row['bookno'] = $cr_bd_map[$vn]['bill'];
                        }
                    }
                    $all_display_rows[] = $row;

                } elseif ($is_target_309 && !empty($all_sss_visits)) {
                    if ($is_sss_transferred_visit) {
                        $vinfo = $all_sss_visits[$vn];
                        $row['debit'] = $vinfo['sss_amount'];
                        $row['income'] = $vinfo['sss_amount'];
                        $row['incomediff'] = 0.0;
                        $row['sss_origin_acc'] = $vinfo['origin_accountcode'] ?? '1102050101.301';

                        $saved_sss_items = !empty($sss_bd_map[$vn]['items_data']) ? json_decode($sss_bd_map[$vn]['items_data'], true) : (!empty($vinfo['items']) ? $vinfo['items'] : null);
                        $saved_sss_types = !empty($sss_bd_map[$vn]['sss_type']) ? array_values(array_filter(array_map('trim', explode(',', $sss_bd_map[$vn]['sss_type'])))) : (!empty($vinfo['sss_types']) ? $vinfo['sss_types'] : null);
                        $row['sss_types'] = (!empty($saved_sss_types) && is_array($saved_sss_types)) ? $saved_sss_types : (isset($sss_map[$vn]['sss_types']) ? $sss_map[$vn]['sss_types'] : ['SSS-Instrument']);
                        $row['sss_items'] = (!empty($saved_sss_items) && is_array($saved_sss_items)) ? $saved_sss_items : (isset($sss_map[$vn]['items']) ? $sss_map[$vn]['items'] : []);

                        if (isset($sss_bd_map[$vn])) {
                            $row['follow_money'] = cleanNum($sss_bd_map[$vn]['compensated']);
                            $row['bill'] = $sss_bd_map[$vn]['bill'];
                            $row['billdate'] = $sss_bd_map[$vn]['billdate'];
                            if (!empty($sss_bd_map[$vn]['bill'])) $row['bookno'] = $sss_bd_map[$vn]['bill'];
                        } else {
                            $row['follow_money'] = min(cleanNum($row['follow_money']), floatval($vinfo['sss_amount']));
                        }
                    } else {
                        $row['sss_origin_acc'] = '1102050101.309';
                        $saved_sss_items = !empty($sss_bd_map[$vn]['items_data']) ? json_decode($sss_bd_map[$vn]['items_data'], true) : null;
                        $saved_sss_types = !empty($sss_bd_map[$vn]['sss_type']) ? array_values(array_filter(array_map('trim', explode(',', $sss_bd_map[$vn]['sss_type'])))) : null;
                        $row['sss_types'] = (!empty($saved_sss_types) && is_array($saved_sss_types)) ? $saved_sss_types : (isset($sss_map[$vn]['sss_types']) ? $sss_map[$vn]['sss_types'] : ['SSS-Instrument']);
                        $row['sss_items'] = (!empty($saved_sss_items) && is_array($saved_sss_items)) ? $saved_sss_items : (isset($sss_map[$vn]['items']) ? $sss_map[$vn]['items'] : []);
                        $v_month = !empty($row['monthtxt']) ? $row['monthtxt'] : '';
                        if (empty($v_month) && !empty($row['vstdate'])) {
                            $p_v = explode('/', $row['vstdate']);
                            if (count($p_v) === 3) {
                                $y = intval($p_v[2]);
                                if ($y > 2400) $y -= 543;
                                $v_month = intval($p_v[1]) . '-' . $y;
                            }
                        }
                        if (is_sss_effective_for_month($sss_config, $v_month) && isset($sss_bd_map[$vn])) {
                            $row['follow_money'] = cleanNum($sss_bd_map[$vn]['compensated']);
                            $row['bill'] = $sss_bd_map[$vn]['bill'];
                            $row['billdate'] = $sss_bd_map[$vn]['billdate'];
                            if (!empty($sss_bd_map[$vn]['bill'])) $row['bookno'] = $sss_bd_map[$vn]['bill'];
                        }
                    }
                    $all_display_rows[] = $row;

                } elseif (!empty($all_cr_visits) && !$is_kidney_click && $is_cr_parent_opd) {
                    if ($is_transferred_visit) {
                        $vinfo = $all_cr_visits[$vn];
                        if ($vinfo['is_full_transfer']) {
                            continue;
                        } else {
                            $row['debit'] = isset($cr_bd_map[$vn]['general_remain_amount']) ? floatval(cleanNum($cr_bd_map[$vn]['general_remain_amount'])) : $vinfo['general_remain_amount'];
                            $row['cr_transferred_out'] = isset($cr_bd_map[$vn]['item_amount']) ? floatval(cleanNum($cr_bd_map[$vn]['item_amount'])) : $vinfo['cr_amount'];

                            $saved_cr_items = !empty($cr_bd_map[$vn]['items_data']) ? json_decode($cr_bd_map[$vn]['items_data'], true) : (!empty($vinfo['items']) ? $vinfo['items'] : null);
                            $saved_cr_types = !empty($cr_bd_map[$vn]['cr_type']) ? array_values(array_filter(array_map('trim', explode(',', $cr_bd_map[$vn]['cr_type'])))) : (!empty($vinfo['cr_types']) ? $vinfo['cr_types'] : null);
                            $row['cr_types'] = (!empty($saved_cr_types) && is_array($saved_cr_types)) ? $saved_cr_types : (isset($cr_map[$vn]['cr_types']) ? $cr_map[$vn]['cr_types'] : []);
                            $row['items'] = (!empty($saved_cr_items) && is_array($saved_cr_items)) ? $saved_cr_items : (isset($cr_map[$vn]['items']) ? $cr_map[$vn]['items'] : []);

                            // หักเงินชดเชยที่โอนไปผังลูกออก
                            $cr_comp = isset($cr_bd_map[$vn]) ? cleanNum($cr_bd_map[$vn]['compensated']) : min(cleanNum($row['follow_money']), floatval($vinfo['cr_amount']));
                            $mother_comp = max(0, cleanNum($row['follow_money']) - $cr_comp);
                            $row['follow_money'] = $mother_comp;

                            // ถ้าเลขใบเสร็จในตารางหลักตรงกับใบเสร็จของผังลูก และหนี้ผังแม่ยังไม่จบ ให้เคลียร์เพื่อรอตัดหนี้ผังแม่
                            $child_cr_bill = trim($cr_bd_map[$vn]['bill'] ?? ($vinfo['bill'] ?? ''));
                            $is_mother_debt_settled = ($mother_comp > 0 && ($row['debit'] - $mother_comp) <= 0.01);
                            if (!empty($child_cr_bill) && trim($row['bill']) === $child_cr_bill && !$is_mother_debt_settled) {
                                $row['bill'] = '';
                                $row['billdate'] = '';
                                if (isset($row['bookno']) && trim($row['bookno']) === $child_cr_bill) {
                                    $row['bookno'] = '';
                                }
                            }
                            $all_display_rows[] = $row;
                        }
                    } else {
                        $all_display_rows[] = $row;
                    }
                } elseif (!empty($all_sss_visits) && !$is_kidney_click && $is_sss_parent_opd) {
                    if ($is_sss_transferred_visit) {
                        $vinfo = $all_sss_visits[$vn];
                        if ($vinfo['is_full_transfer']) {
                            continue;
                        } else {
                            $row['debit'] = isset($sss_bd_map[$vn]['general_remain_amount']) ? floatval(cleanNum($sss_bd_map[$vn]['general_remain_amount'])) : $vinfo['general_remain_amount'];
                            $row['sss_transferred_out'] = isset($sss_bd_map[$vn]['item_amount']) ? floatval(cleanNum($sss_bd_map[$vn]['item_amount'])) : $vinfo['sss_amount'];

                            $saved_sss_items = !empty($sss_bd_map[$vn]['items_data']) ? json_decode($sss_bd_map[$vn]['items_data'], true) : (!empty($vinfo['items']) ? $vinfo['items'] : null);
                            $saved_sss_types = !empty($sss_bd_map[$vn]['sss_type']) ? array_values(array_filter(array_map('trim', explode(',', $sss_bd_map[$vn]['sss_type'])))) : (!empty($vinfo['sss_types']) ? $vinfo['sss_types'] : null);
                            $row['sss_types'] = (!empty($saved_sss_types) && is_array($saved_sss_types)) ? $saved_sss_types : (isset($sss_map[$vn]['sss_types']) ? $sss_map[$vn]['sss_types'] : ['SSS-Instrument']);
                            $row['sss_items'] = (!empty($saved_sss_items) && is_array($saved_sss_items)) ? $saved_sss_items : (isset($sss_map[$vn]['items']) ? $sss_map[$vn]['items'] : []);

                            // หักเงินชดเชยที่โอนไปผังลูกออก
                            $sss_comp = isset($sss_bd_map[$vn]) ? cleanNum($sss_bd_map[$vn]['compensated']) : min(cleanNum($row['follow_money']), floatval($vinfo['sss_amount']));
                            $mother_comp = max(0, cleanNum($row['follow_money']) - $sss_comp);
                            $row['follow_money'] = $mother_comp;

                            // ถ้าเลขใบเสร็จในตารางหลักตรงกับใบเสร็จของผังลูก และหนี้ผังแม่ยังไม่จบ ให้เคลียร์เพื่อรอตัดหนี้ผังแม่
                            $child_sss_bill = trim($sss_bd_map[$vn]['bill'] ?? ($vinfo['bill'] ?? ''));
                            $is_mother_debt_settled = ($mother_comp > 0 && ($row['debit'] - $mother_comp) <= 0.01);
                            if (!empty($child_sss_bill) && trim($row['bill']) === $child_sss_bill && !$is_mother_debt_settled) {
                                $row['bill'] = '';
                                $row['billdate'] = '';
                                if (isset($row['bookno']) && trim($row['bookno']) === $child_sss_bill) {
                                    $row['bookno'] = '';
                                }
                            }
                            $all_display_rows[] = $row;
                        }
                    } else {
                        $all_display_rows[] = $row;
                    }
                } else {
                    $all_display_rows[] = $row;
                }
            }

            echo '<div class="table-scroll">';
            echo '<table class="table table-striped table-bordered stmgetovlookup" border="1">
                      <thead>
                        <tr>
                            <th style="font-weight: bold; background-color: #188b13; color: #fff; vertical-align: middle;" colspan="15">
                                📑 ตารางแจกแจงรายการลูกหนี้รายคน
                            </th>
                        </tr>
                        <tr style="font-weight: bold;">
                          <th class="sortable-header" data-column="0">ลำดับ</th>
                          <th class="sortable-header" data-column="1">เลขหนังสือ/บิล</th>
                          <th class="sortable-header" data-column="2">VN</th>
                          <th class="sortable-header" data-column="3">วันที่รับบริการ</th>
                          <th class="sortable-header" data-column="4">CID</th>
                          <th class="sortable-header" data-column="5">ชื่อผู้ป่วย</th>
                          <th class="sortable-header" data-column="6">สิทธิ Hos</th>
                          <th class="sortable-header" data-column="7">ระยะเวลาหนี้</th>
                          <th class="sortable-header" data-column="8">ค่าใช้จ่าย</th>
                          <th class="sortable-header" data-column="9">ชำระแล้ว</th>
                          <th class="sortable-header" data-column="10">ภาระหนี้</th>
                          <th class="sortable-header" data-column="11">ชดเชย STM</th>
                          <th class="sortable-header" data-column="12">ชดเชย DCKD</th>
                          <th class="sortable-header" data-column="13">ส่วนต่าง</th>
                          <th class="sortable-header" data-column="14">Hospmain</th>
                        </tr>
                      </thead>
                      <tbody id="data_tabel_listview" style="font-size: 14px;">';

            $i = 0;
            $srcpt_money = 0;
            $income_money = 0;
            $income_moneyd = 0;
            $stm_total = 0;
            $seamless_dckd = 0;
            $diff_total = 0;

            $parseThaiDate = function($dateStr) {
                return parseThaiDate($dateStr);
            };

            foreach ($all_display_rows as $row) {
                $i++;
                $vn = $row['vn'];
                if (isset($row['cid'])) $row['cid'] = decrypt_data($row['cid']);
                if (isset($row['tel'])) $row['tel'] = decrypt_data($row['tel']);

                $is_row_kidney = ($is_kidney_click || strpos($row["pttypename"], 'ฟอกไต') !== false || strpos($row["pttypename"], 'ไต') !== false);
                $row_color = $is_row_kidney ? 'style="color: #cd641f;"' : '';

                $seamless_dckd_total = cleanNum($row["ckd_compensated"] ?? 0) + cleanNum($row["ofc_compensated"] ?? 0);
                $isMissingAll = empty($row["bookno"]) && empty($row["compensated"]) && empty($seamless_dckd_total);
                $style = $isMissingAll ? 'style="color:red;"' : '';
                if ($row["debit"] == '0') {
                    $style = 'style="color:#000;"';
                }
                if ($is_row_kidney) {
                    $style = 'style="color: #cd641f;"';
                }

                // --- ส่วนคำนวณวันค้างชำระ (Aging) ---
                $days_count = 0;
                $status_text = " วัน";
                if (!empty($row["vstdate"])) {
                    $startDate = $parseThaiDate($row["vstdate"]);
                    $endDate = new DateTime();
                    if (!empty($row['billdate'])) {
                        $parsed = $parseThaiDate($row['billdate']);
                        if ($parsed) $endDate = $parsed;
                    } elseif (!empty($row['mobile'])) {
                        $parsed = $parseThaiDate($row['mobile']);
                        if ($parsed) $endDate = $parsed;
                    }
                    if ($startDate) {
                        $diff = $startDate->diff($endDate);
                        $days_count = $diff->days;
                    }
                }

                // คำนวณค่าชดเชย STM
                $stm_compensation_value = !empty($row["follow_money"]) ? cleanNum($row["follow_money"]) : cleanNum($row["compensated"] ?? 0);


                $diff_amount = cleanNum($row["debit"]) - cleanNum($stm_compensation_value) - cleanNum($seamless_dckd_total);

                // 💡 Hospmain lookup (ดึงของ Visit นั้นโดยตรง เพื่อความถูกต้องสูงสุด)
                $hosp_detail = "-";
                $current_vn = mysqli_real_escape_string($conn2, $row["vn"]);
                $sql_hosp = "SELECT CONCAT(o.hospmain, ' (', ho.`name`, ')') AS hosp_detail
                                FROM ovst o
                                LEFT JOIN hospcode ho ON ho.hospcode = o.hospmain
                                WHERE o.vn = '$current_vn'
                                AND o.hospmain IS NOT NULL
                                AND o.hospmain <> ''
                                LIMIT 1;";
                $result_hosp = mysqli_query($conn2, $sql_hosp);
                if ($result_hosp && mysqli_num_rows($result_hosp) > 0) {
                    $row_hosp = mysqli_fetch_assoc($result_hosp);
                    $hosp_detail = $row_hosp["hosp_detail"];
                } else {
                    // หากไม่มีข้อมูลใน Visit ให้ค้นหาจาก Visit ล่าสุดของคนไข้
                    $sql_hosp_fb = "SELECT CONCAT(o.hospmain, ' (', ho.`name`, ')') AS hosp_detail
                                    FROM ovst o
                                    LEFT JOIN hospcode ho ON ho.hospcode = o.hospmain
                                    WHERE o.hn = (
                                        SELECT hn
                                        FROM ovst
                                        WHERE vn = '$current_vn'
                                        LIMIT 1
                                    )
                                    AND o.hospmain IS NOT NULL
                                    AND o.hospmain <> ''
                                    ORDER BY o.vstdate DESC, o.vsttime DESC
                                    LIMIT 1;";
                    $result_hosp_fb = mysqli_query($conn2, $sql_hosp_fb);
                    if ($result_hosp_fb && mysqli_num_rows($result_hosp_fb) > 0) {
                        $row_hosp_fb = mysqli_fetch_assoc($result_hosp_fb);
                        $hosp_detail = $row_hosp_fb["hosp_detail"];
                    }
                }

                $cr_types = (!empty($row['cr_types'])) ? $row['cr_types'] : (isset($cr_map[$vn]['cr_types']) ? $cr_map[$vn]['cr_types'] : []);
                $cr_items = (!empty($row['items'])) ? $row['items'] : (isset($cr_map[$vn]['items']) ? $cr_map[$vn]['items'] : []);
                $sss_types = (!empty($row['sss_types'])) ? $row['sss_types'] : (isset($sss_map[$vn]['sss_types']) ? $sss_map[$vn]['sss_types'] : []);
                $sss_items = (!empty($row['sss_items'])) ? $row['sss_items'] : (isset($sss_map[$vn]['items']) ? $sss_map[$vn]['items'] : []);

                $all_subtypes = array_unique(array_merge($cr_types, $sss_types));
                $cr_type_str = implode(',', $all_subtypes);

                // 🌟 คำนวณยอดเงินแยกตามกลุ่มย่อย CR จากรายการ items จริง เพื่อป้องกันการปนกันของยอดเงิน
                $cr_subgroup_amounts = [];
                if (!empty($cr_items)) {
                    foreach ($cr_items as $cit) {
                        $ctype = trim((string)($cit['cr_type'] ?? ''));
                        if (!empty($ctype)) {
                            if (!isset($cr_subgroup_amounts[$ctype])) {
                                $cr_subgroup_amounts[$ctype] = 0.0;
                            }
                            $cr_subgroup_amounts[$ctype] += floatval(cleanNum($cit['amount'] ?? 0));
                        }
                    }
                }
                if (!empty($cr_types)) {
                    $allocated_sum = array_sum($cr_subgroup_amounts);
                    $unallocated = max(0, floatval(cleanNum($row['debit'])) - $allocated_sum);
                    $zero_types = [];
                    foreach ($cr_types as $ct) {
                        if (!isset($cr_subgroup_amounts[$ct]) || $cr_subgroup_amounts[$ct] <= 0.001) {
                            $zero_types[] = $ct;
                        }
                    }
                    if ($unallocated > 0 && !empty($zero_types)) {
                        $each_amt = $unallocated / count($zero_types);
                        foreach ($zero_types as $zt) {
                            $cr_subgroup_amounts[$zt] = $each_amt;
                        }
                    }
                }

                // คำนวณยอดเงินแยกตามกลุ่มย่อย SSS
                $sss_subgroup_amounts = [];
                if (!empty($sss_items)) {
                    foreach ($sss_items as $sit) {
                        $stype = trim((string)($sit['cr_type'] ?? ''));
                        if (!empty($stype)) {
                            if (!isset($sss_subgroup_amounts[$stype])) {
                                $sss_subgroup_amounts[$stype] = 0.0;
                            }
                            $sss_subgroup_amounts[$stype] += floatval(cleanNum($sit['amount'] ?? 0));
                        }
                    }
                }
                if (!empty($sss_types)) {
                    $allocated_sum_s = array_sum($sss_subgroup_amounts);
                    $unallocated_s = max(0, floatval(cleanNum($row['debit'])) - $allocated_sum_s);
                    $zero_types_s = [];
                    foreach ($sss_types as $st) {
                        if (!isset($sss_subgroup_amounts[$st]) || $sss_subgroup_amounts[$st] <= 0.001) {
                            $zero_types_s[] = $st;
                        }
                    }
                    if ($unallocated_s > 0 && !empty($zero_types_s)) {
                        $each_amt_s = $unallocated_s / count($zero_types_s);
                        foreach ($zero_types_s as $zs) {
                            $sss_subgroup_amounts[$zs] = $each_amt_s;
                        }
                    }
                }

                if ($is_cr_target_account_opd || $is_cr_parent_opd) {
                    $subgroup_stats['ALL']['count']++;
                    $subgroup_stats['ALL']['debit'] += cleanNum($row['debit']);
                    foreach ($cr_types as $ct) {
                        if (isset($subgroup_stats[$ct])) {
                            $subgroup_stats[$ct]['count']++;
                            $sg_amt = isset($cr_subgroup_amounts[$ct]) && $cr_subgroup_amounts[$ct] > 0 
                                ? $cr_subgroup_amounts[$ct] 
                                : cleanNum($row['debit']);
                            $subgroup_stats[$ct]['debit'] += $sg_amt;
                        }
                    }
                } elseif ($is_sss_target_account_opd || $is_sss_parent_opd) {
                    $subgroup_stats['ALL']['count']++;
                    $subgroup_stats['ALL']['debit'] += cleanNum($row['debit']);
                    foreach ($sss_types as $st) {
                        if (isset($subgroup_stats[$st])) {
                            $subgroup_stats[$st]['count']++;
                            $sg_amt = isset($sss_subgroup_amounts[$st]) && $sss_subgroup_amounts[$st] > 0 
                                ? $sss_subgroup_amounts[$st] 
                                : cleanNum($row['debit']);
                            $subgroup_stats[$st]['debit'] += $sg_amt;
                        }
                    }
                }

                $cr_badge_html = '';
                if ($is_cr_target_account_opd || $is_cr_parent_opd) {
                    $original_debit_display = floatval(cleanNum($row['debit']));
                    $cr_amt_display = floatval(cleanNum($row['debit']));
                    $remain_debit_display = 0.0;

                    if ($is_cr_parent_opd) {
                        $cr_amt_display = isset($cr_bd_map[$vn]['item_amount']) ? floatval(cleanNum($cr_bd_map[$vn]['item_amount'])) : floatval(cleanNum($row['cr_transferred_out'] ?? 0));
                        $original_debit_display = $original_debit_display + $cr_amt_display;
                        $remain_debit_display = isset($cr_bd_map[$vn]['general_remain_amount']) ? floatval(cleanNum($cr_bd_map[$vn]['general_remain_amount'])) : floatval(cleanNum($row['debit']));
                    } elseif ($is_cr_target_account_opd && isset($all_cr_visits[$vn])) {
                        $vinfo = $all_cr_visits[$vn];
                        $cr_amt_display = isset($cr_bd_map[$vn]['item_amount']) ? floatval(cleanNum($cr_bd_map[$vn]['item_amount'])) : floatval(cleanNum($vinfo['cr_amount']));
                        $remain_debit_display = isset($cr_bd_map[$vn]['general_remain_amount']) ? floatval(cleanNum($cr_bd_map[$vn]['general_remain_amount'])) : floatval(cleanNum($vinfo['general_remain_amount'] ?? 0));
                        $original_debit_display = floatval(cleanNum($cr_amt_display + $remain_debit_display));
                    }

                    $cr_payload_data = [
                        'vn' => (string)$row['vn'],
                        'hn' => (string)($row['hn'] ?? ''),
                        'ptname' => (string)($row['ptname'] ?? ''),
                        'vstdate' => (string)($row['vstdate'] ?? ''),
                        'pttypename' => (string)($row['pttypename'] ?? ''),
                        'hospmain' => (string)$hosp_detail,
                        'income' => floatval(cleanNum($row['income_original'] ?? $row['income'])),
                        'paid' => floatval(cleanNum($row['incomediff_original'] ?? ($row['incomediff'] ?? 0))),
                        'debit' => $original_debit_display,
                        'origin_acc' => (string)($row['cr_origin_acc'] ?? ($is_cr_target_account_opd ? '1102050101.216' : $stmget)),
                        'target_acc' => '1102050101.216',
                        'cr_types' => $cr_types,
                        'cr_amount' => $cr_amt_display,
                        'remain_debit' => $remain_debit_display,
                        'items' => $cr_items
                    ];
                    $payload_json_str = htmlspecialchars(json_encode($cr_payload_data, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');

                    foreach ($cr_types as $ct) {
                        $ct_amt = isset($cr_subgroup_amounts[$ct]) ? floatval($cr_subgroup_amounts[$ct]) : 0;
                        $ct_amt_label = ($ct_amt > 0) ? ' (฿' . number_format($ct_amt, 2) . ')' : '';
                        $cr_badge_html .= ' <span class="badge bg-label-primary font-monospace py-0 px-1 cr-item-badge-click cr-subgroup-badge" data-cr-subgroup="' . htmlspecialchars($ct) . '" data-filter-subgroup="' . htmlspecialchars($ct) . '" style="font-size:11px; cursor:pointer;" data-cr-payload="' . $payload_json_str . '" onclick="openCrPatientBreakdownModal(this, \'' . htmlspecialchars($ct, ENT_QUOTES) . '\')" title="คลิกดูรายการเฉพาะกลุ่ม ' . htmlspecialchars($ct) . $ct_amt_label . '">' . htmlspecialchars($ct) . '</span>';
                    }

                    if (!empty($row['cr_origin_acc']) && $row['cr_origin_acc'] !== '1102050101.216') {
                        $orig_short = str_replace('1102050101.', '.', $row['cr_origin_acc']);
                        $cr_badge_html .= ' <span class="badge bg-label-info font-monospace py-0 px-1 cr-item-badge-click cr-subgroup-badge cr-badge-all" data-filter-subgroup="ALL" style="font-size:10px; cursor:pointer;" data-cr-payload="' . $payload_json_str . '" onclick="openCrPatientBreakdownModal(this, \'ALL\')" title="โอนมาจากผัง ' . htmlspecialchars($row['cr_origin_acc']) . ' (คลิกเพื่อดูทุกกลุ่มย่อยที่โอนมา)"><i class="bx bx-transfer-alt"></i> โอนจาก ' . htmlspecialchars($orig_short) . '</span>';
                    } elseif (!empty($row['cr_transferred_out']) && $row['cr_transferred_out'] > 0) {
                        $cr_badge_html .= ' <span class="badge bg-label-warning font-monospace py-0 px-1 cr-item-badge-click cr-subgroup-badge cr-badge-all" data-filter-subgroup="ALL" style="font-size:10px; cursor:pointer;" data-cr-payload="' . $payload_json_str . '" onclick="openCrPatientBreakdownModal(this, \'ALL\')" title="ตัดยอด CR ออกไปผัง .216 จำนวน ฿' . number_format($row['cr_transferred_out'], 2) . ' (คลิกเพื่อดูรายการ)"><i class="bx bx-cut"></i> ตัด CR -฿' . number_format($row['cr_transferred_out'], 2) . '</span>';
                    }
                } elseif ($is_sss_target_account_opd || $is_sss_parent_opd) {
                    $original_debit_display = floatval(cleanNum($row['debit']));
                    $sss_amt_display = floatval(cleanNum($row['debit']));
                    $remain_debit_display = 0.0;

                    if ($is_sss_parent_opd) {
                        $sss_amt_display = isset($sss_bd_map[$vn]['item_amount']) ? floatval(cleanNum($sss_bd_map[$vn]['item_amount'])) : floatval(cleanNum($row['sss_transferred_out'] ?? 0));
                        $original_debit_display = $original_debit_display + $sss_amt_display;
                        $remain_debit_display = isset($sss_bd_map[$vn]['general_remain_amount']) ? floatval(cleanNum($sss_bd_map[$vn]['general_remain_amount'])) : floatval(cleanNum($row['debit']));
                    } elseif ($is_sss_target_account_opd && isset($all_sss_visits[$vn])) {
                        $vinfo = $all_sss_visits[$vn];
                        $sss_amt_display = isset($sss_bd_map[$vn]['item_amount']) ? floatval(cleanNum($sss_bd_map[$vn]['item_amount'])) : floatval(cleanNum($vinfo['sss_amount']));
                        $remain_debit_display = isset($sss_bd_map[$vn]['general_remain_amount']) ? floatval(cleanNum($sss_bd_map[$vn]['general_remain_amount'])) : floatval(cleanNum($vinfo['general_remain_amount'] ?? 0));
                        $original_debit_display = floatval(cleanNum($sss_amt_display + $remain_debit_display));
                    }

                    $sss_payload_data = [
                        'vn' => (string)$row['vn'],
                        'hn' => (string)($row['hn'] ?? ''),
                        'ptname' => (string)($row['ptname'] ?? ''),
                        'vstdate' => (string)($row['vstdate'] ?? ''),
                        'pttypename' => (string)($row['pttypename'] ?? ''),
                        'hospmain' => (string)$hosp_detail,
                        'income' => floatval(cleanNum($row['income_original'] ?? $row['income'])),
                        'paid' => floatval(cleanNum($row['incomediff_original'] ?? ($row['incomediff'] ?? 0))),
                        'debit' => $original_debit_display,
                        'origin_acc' => (string)($row['sss_origin_acc'] ?? ($is_sss_target_account_opd ? '1102050101.309' : $stmget)),
                        'target_acc' => '1102050101.309',
                        'sss_types' => $sss_types,
                        'sss_amount' => $sss_amt_display,
                        'remain_debit' => $remain_debit_display,
                        'items' => $sss_items
                    ];
                    $payload_json_str = htmlspecialchars(json_encode($sss_payload_data, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');

                    foreach ($sss_types as $st) {
                        $st_amt = isset($sss_subgroup_amounts[$st]) ? floatval($sss_subgroup_amounts[$st]) : 0;
                        $st_amt_label = ($st_amt > 0) ? ' (฿' . number_format($st_amt, 2) . ')' : '';
                        $cr_badge_html .= ' <span class="badge bg-label-success font-monospace py-0 px-1 sss-item-badge-click cr-subgroup-badge" data-cr-subgroup="' . htmlspecialchars($st) . '" data-filter-subgroup="' . htmlspecialchars($st) . '" style="font-size:11px; cursor:pointer;" data-sss-payload="' . $payload_json_str . '" onclick="openSssPatientBreakdownModal(this)" title="คลิกดูรายการอุปกรณ์ SSS ' . htmlspecialchars($st) . $st_amt_label . '">' . htmlspecialchars($st) . '</span>';
                    }

                    if (!empty($row['sss_origin_acc']) && $row['sss_origin_acc'] !== '1102050101.309') {
                        $orig_short = str_replace('1102050101.', '.', $row['sss_origin_acc']);
                        $cr_badge_html .= ' <span class="badge bg-label-info font-monospace py-0 px-1 sss-item-badge-click cr-subgroup-badge cr-badge-all" data-filter-subgroup="ALL" style="font-size:10px; cursor:pointer;" data-sss-payload="' . $payload_json_str . '" onclick="openSssPatientBreakdownModal(this)" title="โอนมาจากผัง ' . htmlspecialchars($row['sss_origin_acc']) . ' (คลิกเพื่อดูรายการ)"><i class="bx bx-transfer-alt"></i> โอนจาก ' . htmlspecialchars($orig_short) . '</span>';
                    } elseif (!empty($row['sss_transferred_out']) && $row['sss_transferred_out'] > 0) {
                        $cr_badge_html .= ' <span class="badge bg-label-warning font-monospace py-0 px-1 sss-item-badge-click cr-subgroup-badge cr-badge-all" data-filter-subgroup="ALL" style="font-size:10px; cursor:pointer;" data-sss-payload="' . $payload_json_str . '" onclick="openSssPatientBreakdownModal(this)" title="ตัดยอด SSS ออกไปผัง .309 จำนวน ฿' . number_format($row['sss_transferred_out'], 2) . ' (คลิกเพื่อดูรายการ)"><i class="bx bx-cut"></i> ตัด SSS -฿' . number_format($row['sss_transferred_out'], 2) . '</span>';
                    }
                }

                $all_subgroup_amounts = array_merge($cr_subgroup_amounts, $sss_subgroup_amounts);
                $amounts_json = htmlspecialchars(json_encode($all_subgroup_amounts, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');

                echo '<tr class="main-patient-row" data-cr-type="' . htmlspecialchars($cr_type_str) . '" data-cr-amounts="' . $amounts_json . '" data-full-debit="' . floatval(cleanNum($row['debit'])) . '">';
                echo "<td class='text-center' $style>" . $i . "</td>";
                echo "<td class='text-center' $style>" . htmlspecialchars($row["bookno"] ?? ($row["bill"] ?? '')) . "</td>";
                echo "<td class='text-center fw-semibold' $style>" . htmlspecialchars($row["vn"]) . "</td>";
                echo "<td class='text-center' $style>" . htmlspecialchars($row["vstdate"]) . "</td>";
                echo "<td class='text-center' $style>" . htmlspecialchars($row["cid"]) . "</td>";
                echo "<td class='text-start' $style>" . htmlspecialchars($row["ptname"]) . $cr_badge_html . "</td>";
                echo "<td class='text-start' $style>" . htmlspecialchars($row["pttypename"]) . "</td>";
                echo "<td class='text-center' $style>" . number_format($days_count) . $status_text . "</td>";

                echo "<td class='text-end' $style>" . formatMoney($row["income"], 2) . "</td>";
                echo "<td class='text-end' $style>" . formatMoney($row["incomediff"], 2) . "</td>";
                echo "<td class='text-end' $style>" . formatMoney($row["debit"], 2) . "</td>";
                echo "<td class='text-end' $style>" . formatMoney($stm_compensation_value, 2) . "</td>";
                echo "<td class='text-end' $style>" . formatMoney($seamless_dckd_total, 2) . "</td>";
                echo "<td class='text-end' $style>" . formatMoney($diff_amount, 2) . "</td>";

                echo "<td class='text-start' $style>" . htmlspecialchars($hosp_detail) . "</td>";
                echo "</tr>";

                $srcpt_money += cleanNum($row["debit"]);
                $income_money += cleanNum($row["income"]);
                $income_moneyd += cleanNum($row["incomediff"]);
                $stm_total += cleanNum($stm_compensation_value);
                $seamless_dckd += cleanNum($seamless_dckd_total);
                $diff_total += cleanNum($diff_amount);
            }

            echo '<span id="total_patient_count" data-count="'.$i.'" style="display:none;"></span>';
            echo '<tr class="spacer-row"><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>';
            echo '</tbody>';

            if (!empty($all_display_rows)) {
                echo '<tfoot>
                    <tr class="summary-total-row" style="background: linear-gradient(268deg, #2a3d5d 0%, #1e2b4b 100%) !important; color: #ffffff !important;">
                        <td colspan="8" class="text-center fw-bold" style="background: transparent !important; color: #ffffff !important;">รวมทั้งสิ้น</td>
                        <td class="text-end fw-bold" style="background: transparent !important; color: #ffffff !important;">' . formatMoney($income_money, 2) . '</td>
                        <td class="text-end fw-bold" style="background: transparent !important; color: #ffffff !important;">' . formatMoney($income_moneyd, 2) . '</td>
                        <td class="text-end fw-bold" id="o1" style="background: transparent !important; color: #ffffff !important;">' . formatMoney($srcpt_money, 2) . '</td>
                        <td class="text-end fw-bold" id="o2" style="background: transparent !important; color: #ffffff !important;">' . formatMoney($stm_total, 2) . '</td>
                        <td class="text-end fw-bold" id="o4" style="background: transparent !important; color: #ffffff !important;">' . formatMoney($seamless_dckd, 2) . '</td>
                        <td class="text-end fw-bold" id="o3" style="background: transparent !important; color: #ffffff !important;">' . formatMoney($diff_total, 2) . '</td>
                        <td style="background: transparent !important; color: #ffffff !important;"></td>
                    </tr>
                </tfoot>';
            }
            echo '</table></div>';
            if ($is_cr_target_account_opd || $is_cr_parent_opd || $is_sss_target_account_opd || $is_sss_parent_opd) {
                echo '<script id="cr_subgroup_summary_json" type="application/json">' . json_encode($subgroup_stats, JSON_UNESCAPED_UNICODE) . '</script>';
            } else {
                echo '<script id="cr_subgroup_summary_json" type="application/json">{}</script>';
            }
        }

        if(isset($_POST['stmgeti'])){

            $stmget = mysqli_real_escape_string($conn, $_POST['stmgeti']);
            $mn = mysqli_real_escape_string($conn, $_POST['yyy']);

            $start_date_ipd = isset($_POST['start_date_ipd']) ? mysqli_real_escape_string($conn, $_POST['start_date_ipd']) : '';
            $end_date_ipd = isset($_POST['end_date_ipd']) ? mysqli_real_escape_string($conn, $_POST['end_date_ipd']) : '';

            $has_date_range_ipd = (!empty($start_date_ipd) && !empty($end_date_ipd));
            $date_condition_stm_i = "";
            $months_to_process_ipd = [$mn];

            if ($has_date_range_ipd) {
                $range_info_ipd = parseToThaiDateRange($start_date_ipd, $end_date_ipd);
                if ($range_info_ipd) {
                    $start_date_th_stm_i = $range_info_ipd['start_th'];
                    $end_date_th_stm_i = $range_info_ipd['end_th'];

                    $date_condition_stm_i = " STR_TO_DATE(o.dchdate, '%d/%m/%Y') BETWEEN '$start_date_th_stm_i' AND '$end_date_th_stm_i' ";
                    $months_to_process_ipd = getMonthsInRange($start_date_ipd, $end_date_ipd);
                } else {
                    $has_date_range_ipd = false;
                }
            }

            if (!$has_date_range_ipd) {
                $date_condition_stm_i = " o.monthtxt = '$mn' ";
            }

            // 1. ดึงการตั้งค่า CR Splitting สำหรับ IPD
            $cr_config = get_active_cr_config($conn);
            $my_hospcode = isset($configData['hospcode']) ? $configData['hospcode'] : '';
            $auto_split_ipd = is_cr_auto_split_enabled($cr_config, 'IPD');
            $all_cr_visits_ipd = [];
            $is_cr_effective_ipd = false;

            // 1.1 ดึงการตั้งค่า SSS Splitting สำหรับ IPD
            $sss_config = get_active_sss_config($conn);
            $auto_split_sss_ipd = is_sss_auto_split_enabled($sss_config, 'IPD');
            $all_sss_visits_ipd = [];
            $is_sss_effective_ipd = false;

            foreach ($months_to_process_ipd as $m_stm_i) {
                if (is_cr_effective_for_month($cr_config, $m_stm_i) && $auto_split_ipd) {
                    $is_cr_effective_ipd = true;
                    $an_filter_cr = null;
                    if ($has_date_range_ipd) {
                        $ans_q = mysqli_query($conn, "SELECT an FROM imr_tb_debtor_rights_ipd o WHERE monthtxt = '$m_stm_i' AND $date_condition_stm_i AND accountcode IN ('1102050101.202', '1102050101.217')");
                        $an_filter_cr = [];
                        if ($ans_q) {
                            while ($ar = mysqli_fetch_assoc($ans_q)) {
                                $an_filter_cr[] = $ar['an'];
                            }
                        }
                    }
                    if (!$has_date_range_ipd || !empty($an_filter_cr)) {
                        $s_ipd = get_cr_splitting_summary_for_month($conn, $conn2, $m_stm_i, 'IPD', $cr_config, $my_hospcode, $an_filter_cr);
                        if ($s_ipd && !empty($s_ipd['cr_visits'])) {
                            foreach ($s_ipd['cr_visits'] as $v_k => $v_v) {
                                $all_cr_visits_ipd[$v_k] = $v_v;
                            }
                        }
                    }
                }

                if (is_sss_effective_for_month($sss_config, $m_stm_i) && $auto_split_sss_ipd) {
                    $is_sss_effective_ipd = true;
                    $an_filter_sss = null;
                    if ($has_date_range_ipd) {
                        $ans_s_q = mysqli_query($conn, "SELECT an FROM imr_tb_debtor_rights_ipd o WHERE monthtxt = '$m_stm_i' AND $date_condition_stm_i AND accountcode IN ('1102050101.302', '1102050101.304', '1102050101.308', '1102050101.310')");
                        $an_filter_sss = [];
                        if ($ans_s_q) {
                            while ($ar = mysqli_fetch_assoc($ans_s_q)) {
                                $an_filter_sss[] = $ar['an'];
                            }
                        }
                    }
                    if (!$has_date_range_ipd || !empty($an_filter_sss)) {
                        $s_sss_ipd = get_sss_splitting_summary_for_month($conn, $conn2, $m_stm_i, 'IPD', $sss_config, $my_hospcode, $an_filter_sss);
                        if ($s_sss_ipd && !empty($s_sss_ipd['sss_visits'])) {
                            foreach ($s_sss_ipd['sss_visits'] as $v_k => $v_v) {
                                $all_sss_visits_ipd[$v_k] = $v_v;
                            }
                        }
                    }
                }
            }

            $is_kidney_click_ipd = (strpos($stmget, '_KIDNEY') !== false);
            $is_cr_target_217 = ($stmget === '1102050101.217' || (strpos($stmget, '1102050101.217') !== false && !$is_kidney_click_ipd));
            $is_sss_target_310 = ($stmget === '1102050101.310' || (strpos($stmget, '1102050101.310') !== false && !$is_kidney_click_ipd));
            $base_stmget = explode('_', $stmget)[0];
            $is_cr_parent_ipd = $is_cr_effective_ipd && $auto_split_ipd && in_array($base_stmget, ['1102050101.202']) && is_cr_parent_account_enabled($cr_config, $base_stmget) && !$is_kidney_click_ipd;
            $is_sss_parent_ipd = $is_sss_effective_ipd && $auto_split_sss_ipd && in_array($base_stmget, ['1102050101.302', '1102050101.304', '1102050101.308']) && is_sss_parent_account_enabled($sss_config, $base_stmget) && !$is_kidney_click_ipd;

            if ($is_kidney_click_ipd) {
                $base_account = str_replace('_KIDNEY', '', $stmget);
                $condition_ipd = "o.accountcode = '$base_account' AND (o.pttypename LIKE '%ฟอกไต%' OR o.pttypename LIKE '%ไต%')";
            } else {
                if ($is_cr_target_217 && !empty($all_cr_visits_ipd)) {
                    $transfer_ans = array_keys($all_cr_visits_ipd);
                    $transfer_ans_quoted = !empty($transfer_ans) ? "'" . implode("','", array_map(function($v) use ($conn) { return mysqli_real_escape_string($conn, $v); }, $transfer_ans)) . "'" : "''";
                    $condition_ipd = "((o.accountcode = '1102050101.217') OR (o.an IN ($transfer_ans_quoted))) AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%')";
                } elseif ($is_sss_target_310 && !empty($all_sss_visits_ipd)) {
                    $transfer_sss_ans = array_keys($all_sss_visits_ipd);
                    $transfer_sss_ans_quoted = !empty($transfer_sss_ans) ? "'" . implode("','", array_map(function($v) use ($conn) { return mysqli_real_escape_string($conn, $v); }, $transfer_sss_ans)) . "'" : "''";
                    $condition_ipd = "((o.accountcode = '1102050101.310') OR (o.an IN ($transfer_sss_ans_quoted))) AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%')";
                } else {
                    $condition_ipd = "o.accountcode = '$stmget' AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%')";
                }
            }

            $sql = "SELECT
                        COALESCE(stm.rep, o.bill) AS rep,
                        o.accountcode, o.accountname,
                        o.an, o.hn, o.dchdate, o.cid, o.ptname,
                        o.uc_money, o.debit, o.income, o.admdate,
                        stm.mother_comp,
                        stm.compensated,
                        (o.uc_money - COALESCE(stm.mother_comp, stm.compensated, 0)) as diff,
                        (o.income - COALESCE(o.original_debit, o.debit)) as incomediff,
                        o.billdate, o.mobile, o.pttypename, o.follow_money, o.monthtxt
                    FROM imr_tb_debtor_rights_ipd o
                    LEFT JOIN (
                        SELECT vn, MAX(rep) as rep,
                               SUM(CASE WHEN accountcode NOT IN ('1102050101.216', '1102050101.217') THEN compensated ELSE 0 END) as mother_comp,
                               SUM(compensated) as compensated
                        FROM imr_tb_check_invoice
                        GROUP BY vn
                    ) stm on stm.vn = o.an
                    WHERE $condition_ipd AND $date_condition_stm_i
                    GROUP BY o.an
                    ORDER BY o.accountcode ASC, o.dchdate ASC";

            $result = mysqli_query($conn, $sql);
            $raw_rows_ipd = [];
            $ans_to_detect = [];
            if ($result && mysqli_num_rows($result) > 0) {
                while ($r = mysqli_fetch_assoc($result)) {
                    $raw_rows_ipd[] = $r;
                    if (!empty($r['an'])) $ans_to_detect[] = $r['an'];
                }
            }

            $is_cr_target_account_ipd = $is_cr_effective_ipd && $auto_split_ipd && ($is_cr_target_217 || strpos($stmget, '1102050101.217') !== false) && !$is_kidney_click_ipd;
            $is_sss_target_account_ipd = $is_sss_effective_ipd && $auto_split_sss_ipd && ($is_sss_target_310 || strpos($stmget, '1102050101.310') !== false) && !$is_kidney_click_ipd;

            $cr_map_ipd = [];
            $sss_map_ipd = [];
            $subgroup_stats_ipd = [];

            $check_stm_i = !empty($mn) ? $mn : (!empty($months_to_process_ipd) ? $months_to_process_ipd : null);

            if ($is_cr_target_account_ipd || $is_cr_parent_ipd) {
                if (!empty($ans_to_detect) && $conn2) {
                    $cr_map_ipd = detect_cr_types_for_visit_list($conn2, $ans_to_detect, 'IPD', $cr_config, $my_hospcode, $check_stm_i);
                }

                $subgroup_stats_ipd = [
                    'ALL' => [
                        'id' => 'ALL',
                        'title' => 'ทั้งหมด (All CR)',
                        'short_name' => 'ทั้งหมด',
                        'count' => 0,
                        'debit' => 0.0
                    ]
                ];
                $sg_source_ipd = isset($cr_config['subgroups_ipd']) ? $cr_config['subgroups_ipd'] : [];
                if (!empty($sg_source_ipd)) {
                    foreach ($sg_source_ipd as $sg_id => $sg) {
                        if (!is_cr_subgroup_enabled($cr_config, $sg_id, 'IPD', $check_stm_i)) continue;
                        $subgroup_stats_ipd[$sg_id] = [
                            'id' => $sg_id,
                            'title' => $sg['title'] ?? $sg_id,
                            'short_name' => $sg['short_name'] ?? $sg_id,
                            'count' => 0,
                            'debit' => 0.0
                        ];
                    }
                }
            } elseif ($is_sss_target_account_ipd || $is_sss_parent_ipd) {
                if (!empty($ans_to_detect) && $conn2) {
                    $sss_map_ipd = detect_sss_types_for_visit_list($conn2, $ans_to_detect, 'IPD', $sss_config, $my_hospcode, $check_stm_i);
                }

                $subgroup_stats_ipd = [
                    'ALL' => [
                        'id' => 'ALL',
                        'title' => 'ทั้งหมด (All SSS)',
                        'short_name' => 'ทั้งหมด',
                        'count' => 0,
                        'debit' => 0.0
                    ]
                ];
                $sg_source_sss_ipd = isset($sss_config['subgroups_ipd']) ? $sss_config['subgroups_ipd'] : [];
                if (!empty($sg_source_sss_ipd)) {
                    foreach ($sg_source_sss_ipd as $sg_id => $sg) {
                        if (!is_sss_subgroup_enabled($sss_config, $sg_id, 'IPD', $check_stm_i)) continue;
                        $subgroup_stats_ipd[$sg_id] = [
                            'id' => $sg_id,
                            'title' => $sg['title'] ?? $sg_id,
                            'short_name' => $sg['short_name'] ?? $sg_id,
                            'count' => 0,
                            'debit' => 0.0
                        ];
                    }
                }
            }

            $cr_bd_map_i = [];
            $sss_bd_map_i = [];
            if (!empty($ans_to_detect)) {
                $safe_det_ans = "'" . implode("','", array_map(function($v) use ($conn) { return mysqli_real_escape_string($conn, $v); }, $ans_to_detect)) . "'";
                $q_cr_bd_i = mysqli_query($conn, "SELECT vn, item_amount, general_remain_amount, cr_type, items_data, compensated, bill, billdate, settle_status FROM imr_tb_debtor_cr_breakdown WHERE visit_type = 'IPD' AND vn IN ($safe_det_ans) ORDER BY CASE WHEN bill IS NOT NULL AND TRIM(bill) != '' AND TRIM(bill) != '-' THEN 1 ELSE 2 END ASC, CASE WHEN compensated IS NOT NULL AND compensated > 0 THEN 1 ELSE 2 END ASC, id DESC");
                if ($q_cr_bd_i) {
                    while ($bd = mysqli_fetch_assoc($q_cr_bd_i)) {
                        $v = $bd['vn'];
                        if (!isset($cr_bd_map_i[$v]) || (!empty($bd['bill']) && empty($cr_bd_map_i[$v]['bill']))) {
                            $cr_bd_map_i[$v] = $bd;
                        }
                    }
                }
                $q_sss_bd_i = mysqli_query($conn, "SELECT vn, item_amount, general_remain_amount, sss_type, items_data, compensated, bill, billdate, settle_status FROM imr_tb_debtor_sss_breakdown WHERE visit_type = 'IPD' AND vn IN ($safe_det_ans) ORDER BY CASE WHEN bill IS NOT NULL AND TRIM(bill) != '' AND TRIM(bill) != '-' THEN 1 ELSE 2 END ASC, CASE WHEN compensated IS NOT NULL AND compensated > 0 THEN 1 ELSE 2 END ASC, id DESC");
                if ($q_sss_bd_i) {
                    while ($bd = mysqli_fetch_assoc($q_sss_bd_i)) {
                        $v = $bd['vn'];
                        if (!isset($sss_bd_map_i[$v]) || (!empty($bd['bill']) && empty($sss_bd_map_i[$v]['bill']))) {
                            $sss_bd_map_i[$v] = $bd;
                        }
                    }
                }
            }

            $all_display_rows_ipd = [];

            foreach ($raw_rows_ipd as $row) {
                $an = $row['an'];
                $row['income_original'] = floatval(cleanNum($row['income']));
                $row['incomediff_original'] = floatval(cleanNum($row['incomediff']));
                $is_transferred_visit = isset($all_cr_visits_ipd[$an]);
                $is_sss_transferred_visit = isset($all_sss_visits_ipd[$an]);

                if ($is_cr_target_217 && !empty($all_cr_visits_ipd)) {
                    if ($is_transferred_visit) {
                        $vinfo = $all_cr_visits_ipd[$an];
                        if (!empty($vinfo['is_kidney'])) continue;
                        $row['debit'] = $vinfo['cr_amount'];
                        $row['income'] = $vinfo['cr_amount'];
                        $row['uc_money'] = $vinfo['cr_amount'];
                        $row['incomediff'] = 0.0;
                        $row['cr_origin_acc'] = $vinfo['origin_accountcode'] ?? '1102050101.202';

                        $saved_cr_items = !empty($cr_bd_map_i[$an]['items_data']) ? json_decode($cr_bd_map_i[$an]['items_data'], true) : (!empty($vinfo['items']) ? $vinfo['items'] : null);
                        $saved_cr_types = !empty($cr_bd_map_i[$an]['cr_type']) ? array_values(array_filter(array_map('trim', explode(',', $cr_bd_map_i[$an]['cr_type'])))) : (!empty($vinfo['cr_types']) ? $vinfo['cr_types'] : null);
                        $row['cr_types'] = (!empty($saved_cr_types) && is_array($saved_cr_types)) ? $saved_cr_types : (isset($cr_map_ipd[$an]['cr_types']) ? $cr_map_ipd[$an]['cr_types'] : []);
                        $row['items'] = (!empty($saved_cr_items) && is_array($saved_cr_items)) ? $saved_cr_items : (isset($cr_map_ipd[$an]['items']) ? $cr_map_ipd[$an]['items'] : []);

                        if (isset($cr_bd_map_i[$an])) {
                            $row['follow_money'] = cleanNum($cr_bd_map_i[$an]['compensated']);
                            $row['compensated'] = cleanNum($cr_bd_map_i[$an]['compensated']);
                            $row['bill'] = $cr_bd_map_i[$an]['bill'];
                            $row['billdate'] = $cr_bd_map_i[$an]['billdate'];
                            if (!empty($cr_bd_map_i[$an]['bill'])) $row['bookno'] = $cr_bd_map_i[$an]['bill'];
                            $row['mobile'] = $cr_bd_map_i[$an]['bill'];
                        } else {
                            // เคสโอนเข้าผังลูก (1102050101.217): ต้องตัดฝั่งแม่ก่อนเสมอ ฝั่งลูกจะมี STM มาตัดอีกที
                            $row['follow_money'] = 0.0;
                            $row['compensated'] = 0.0;
                            $row['bill'] = '';
                            $row['billdate'] = '';
                            $row['bookno'] = '';
                            $row['mobile'] = '';
                        }
                    } else {
                        $row['cr_origin_acc'] = '1102050101.217';
                        $saved_cr_items = !empty($cr_bd_map_i[$an]['items_data']) ? json_decode($cr_bd_map_i[$an]['items_data'], true) : null;
                        $saved_cr_types = !empty($cr_bd_map_i[$an]['cr_type']) ? array_values(array_filter(array_map('trim', explode(',', $cr_bd_map_i[$an]['cr_type'])))) : null;
                        $row['cr_types'] = (!empty($saved_cr_types) && is_array($saved_cr_types)) ? $saved_cr_types : (isset($cr_map_ipd[$an]['cr_types']) ? $cr_map_ipd[$an]['cr_types'] : []);
                        $row['items'] = (!empty($saved_cr_items) && is_array($saved_cr_items)) ? $saved_cr_items : (isset($cr_map_ipd[$an]['items']) ? $cr_map_ipd[$an]['items'] : []);
                        $v_month_i = !empty($row['monthtxt']) ? $row['monthtxt'] : '';
                        if (empty($v_month_i) && !empty($row['dchdate'])) {
                            $p_v = explode('/', $row['dchdate']);
                            if (count($p_v) === 3) {
                                $y = intval($p_v[2]);
                                if ($y > 2400) $y -= 543;
                                $v_month_i = intval($p_v[1]) . '-' . $y;
                            }
                        }
                        if (is_cr_effective_for_month($cr_config, $v_month_i) && isset($cr_bd_map_i[$an])) {
                            $row['follow_money'] = cleanNum($cr_bd_map_i[$an]['compensated']);
                            $row['compensated'] = cleanNum($cr_bd_map_i[$an]['compensated']);
                            $row['bill'] = $cr_bd_map_i[$an]['bill'];
                            $row['billdate'] = $cr_bd_map_i[$an]['billdate'];
                            if (!empty($cr_bd_map_i[$an]['bill'])) $row['bookno'] = $cr_bd_map_i[$an]['bill'];
                        }
                    }
                    $all_display_rows_ipd[] = $row;

                } elseif ($is_sss_target_310 && !empty($all_sss_visits_ipd)) {
                    if ($is_sss_transferred_visit) {
                        $vinfo = $all_sss_visits_ipd[$an];
                        $row['debit'] = $vinfo['sss_amount'];
                        $row['income'] = $vinfo['sss_amount'];
                        $row['uc_money'] = $vinfo['sss_amount'];
                        $row['incomediff'] = 0.0;
                        $row['sss_origin_acc'] = $vinfo['origin_accountcode'] ?? '1102050101.302';

                        $saved_sss_items = !empty($sss_bd_map_i[$an]['items_data']) ? json_decode($sss_bd_map_i[$an]['items_data'], true) : (!empty($vinfo['items']) ? $vinfo['items'] : null);
                        $saved_sss_types = !empty($sss_bd_map_i[$an]['sss_type']) ? array_values(array_filter(array_map('trim', explode(',', $sss_bd_map_i[$an]['sss_type'])))) : (!empty($vinfo['sss_types']) ? $vinfo['sss_types'] : null);
                        $row['sss_types'] = (!empty($saved_sss_types) && is_array($saved_sss_types)) ? $saved_sss_types : (isset($sss_map_ipd[$an]['sss_types']) ? $sss_map_ipd[$an]['sss_types'] : ['SSS-Instrument']);
                        $row['sss_items'] = (!empty($saved_sss_items) && is_array($saved_sss_items)) ? $saved_sss_items : (isset($sss_map_ipd[$an]['items']) ? $sss_map_ipd[$an]['items'] : []);

                        if (isset($sss_bd_map_i[$an])) {
                            $row['follow_money'] = cleanNum($sss_bd_map_i[$an]['compensated']);
                            $row['compensated'] = cleanNum($sss_bd_map_i[$an]['compensated']);
                            $row['bill'] = $sss_bd_map_i[$an]['bill'];
                            $row['billdate'] = $sss_bd_map_i[$an]['billdate'];
                            if (!empty($sss_bd_map_i[$an]['bill'])) $row['bookno'] = $sss_bd_map_i[$an]['bill'];
                        } else {
                            $row['follow_money'] = min(cleanNum($row['follow_money'] ?? 0), floatval($vinfo['sss_amount']));
                            $row['compensated'] = $row['follow_money'];
                        }
                    } else {
                        $row['sss_origin_acc'] = '1102050101.310';
                        $saved_sss_items = !empty($sss_bd_map_i[$an]['items_data']) ? json_decode($sss_bd_map_i[$an]['items_data'], true) : null;
                        $saved_sss_types = !empty($sss_bd_map_i[$an]['sss_type']) ? array_values(array_filter(array_map('trim', explode(',', $sss_bd_map_i[$an]['sss_type'])))) : null;
                        $row['sss_types'] = (!empty($saved_sss_types) && is_array($saved_sss_types)) ? $saved_sss_types : (isset($sss_map_ipd[$an]['sss_types']) ? $sss_map_ipd[$an]['sss_types'] : ['SSS-Instrument']);
                        $row['sss_items'] = (!empty($saved_sss_items) && is_array($saved_sss_items)) ? $saved_sss_items : (isset($sss_map_ipd[$an]['items']) ? $sss_map_ipd[$an]['items'] : []);
                        $v_month_i = !empty($row['monthtxt']) ? $row['monthtxt'] : '';
                        if (empty($v_month_i) && !empty($row['dchdate'])) {
                            $p_v = explode('/', $row['dchdate']);
                            if (count($p_v) === 3) {
                                $y = intval($p_v[2]);
                                if ($y > 2400) $y -= 543;
                                $v_month_i = intval($p_v[1]) . '-' . $y;
                            }
                        }
                        if (is_sss_effective_for_month($sss_config, $v_month_i) && isset($sss_bd_map_i[$an])) {
                            $row['follow_money'] = cleanNum($sss_bd_map_i[$an]['compensated']);
                            $row['compensated'] = cleanNum($sss_bd_map_i[$an]['compensated']);
                            $row['bill'] = $sss_bd_map_i[$an]['bill'];
                            $row['billdate'] = $sss_bd_map_i[$an]['billdate'];
                            if (!empty($sss_bd_map_i[$an]['bill'])) $row['bookno'] = $sss_bd_map_i[$an]['bill'];
                        }
                    }
                    $all_display_rows_ipd[] = $row;

                } elseif (!empty($all_cr_visits_ipd) && !$is_kidney_click_ipd && $is_cr_parent_ipd) {
                    if ($is_transferred_visit) {
                        $vinfo = $all_cr_visits_ipd[$an];
                        if ($vinfo['is_full_transfer']) {
                            continue;
                        } else {
                            $row['debit'] = isset($cr_bd_map_i[$an]['general_remain_amount']) ? floatval(cleanNum($cr_bd_map_i[$an]['general_remain_amount'])) : $vinfo['general_remain_amount'];
                            $row['uc_money'] = $row['debit'];
                            $row['cr_transferred_out'] = isset($cr_bd_map_i[$an]['item_amount']) ? floatval(cleanNum($cr_bd_map_i[$an]['item_amount'])) : $vinfo['cr_amount'];

                            $saved_cr_items = !empty($cr_bd_map_i[$an]['items_data']) ? json_decode($cr_bd_map_i[$an]['items_data'], true) : (!empty($vinfo['items']) ? $vinfo['items'] : null);
                            $saved_cr_types = !empty($cr_bd_map_i[$an]['cr_type']) ? array_values(array_filter(array_map('trim', explode(',', $cr_bd_map_i[$an]['cr_type'])))) : (!empty($vinfo['cr_types']) ? $vinfo['cr_types'] : null);
                            $row['cr_types'] = (!empty($saved_cr_types) && is_array($saved_cr_types)) ? $saved_cr_types : (isset($cr_map_ipd[$an]['cr_types']) ? $cr_map_ipd[$an]['cr_types'] : []);
                            $row['items'] = (!empty($saved_cr_items) && is_array($saved_cr_items)) ? $saved_cr_items : (isset($cr_map_ipd[$an]['items']) ? $cr_map_ipd[$an]['items'] : []);

                            // หักเงินชดเชยที่โอนไปผังลูกออก
                            $cr_comp = isset($cr_bd_map_i[$an]) ? cleanNum($cr_bd_map_i[$an]['compensated']) : (floatval($vinfo['cr_compensated'] ?? 0));
                            if (isset($row['mother_comp']) && cleanNum($row['mother_comp']) > 0 && cleanNum($row['mother_comp']) < cleanNum($row['compensated'])) {
                                $mother_comp = cleanNum($row['mother_comp']);
                            } else {
                                $mother_comp = max(0, cleanNum($row['compensated'] ?? $row['follow_money']) - $cr_comp);
                            }
                            $row['follow_money'] = $mother_comp;
                            $row['compensated'] = $mother_comp;

                            // ถ้าเลขใบเสร็จในตารางหลักตรงกับใบเสร็จของผังลูก และหนี้ผังแม่ยังไม่จบ ให้เคลียร์เพื่อรอตัดหนี้ผังแม่
                            $child_cr_bill = trim($cr_bd_map_i[$an]['bill'] ?? ($vinfo['bill'] ?? ''));
                            $is_mother_debt_settled = ($mother_comp > 0 && ($row['debit'] - $mother_comp) <= 0.01);
                            if (!empty($child_cr_bill) && trim($row['bill']) === $child_cr_bill && !$is_mother_debt_settled) {
                                $row['bill'] = '';
                                $row['billdate'] = '';
                                if (isset($row['bookno']) && trim($row['bookno']) === $child_cr_bill) {
                                    $row['bookno'] = '';
                                }
                            }
                            $all_display_rows_ipd[] = $row;
                        }
                    } else {
                        $all_display_rows_ipd[] = $row;
                    }
                } elseif (!empty($all_sss_visits_ipd) && !$is_kidney_click_ipd && $is_sss_parent_ipd) {
                    if ($is_sss_transferred_visit) {
                        $vinfo = $all_sss_visits_ipd[$an];
                        if ($vinfo['is_full_transfer']) {
                            continue;
                        } else {
                            $row['debit'] = isset($sss_bd_map_i[$an]['general_remain_amount']) ? floatval(cleanNum($sss_bd_map_i[$an]['general_remain_amount'])) : $vinfo['general_remain_amount'];
                            $row['uc_money'] = $row['debit'];
                            $row['sss_transferred_out'] = isset($sss_bd_map_i[$an]['item_amount']) ? floatval(cleanNum($sss_bd_map_i[$an]['item_amount'])) : $vinfo['sss_amount'];

                            $saved_sss_items = !empty($sss_bd_map_i[$an]['items_data']) ? json_decode($sss_bd_map_i[$an]['items_data'], true) : (!empty($vinfo['items']) ? $vinfo['items'] : null);
                            $saved_sss_types = !empty($sss_bd_map_i[$an]['sss_type']) ? array_values(array_filter(array_map('trim', explode(',', $sss_bd_map_i[$an]['sss_type'])))) : (!empty($vinfo['sss_types']) ? $vinfo['sss_types'] : null);
                            $row['sss_types'] = (!empty($saved_sss_types) && is_array($saved_sss_types)) ? $saved_sss_types : (isset($sss_map_ipd[$an]['sss_types']) ? $sss_map_ipd[$an]['sss_types'] : ['SSS-Instrument']);
                            $row['sss_items'] = (!empty($saved_sss_items) && is_array($saved_sss_items)) ? $saved_sss_items : (isset($sss_map_ipd[$an]['items']) ? $sss_map_ipd[$an]['items'] : []);

                            // หักเงินชดเชยที่โอนไปผังลูกออก
                            $sss_comp = isset($sss_bd_map_i[$an]) ? cleanNum($sss_bd_map_i[$an]['compensated']) : min(cleanNum($row['compensated'] ?? $row['follow_money']), floatval($vinfo['sss_amount']));
                            $mother_comp = max(0, cleanNum($row['compensated'] ?? $row['follow_money']) - $sss_comp);
                            $row['follow_money'] = $mother_comp;
                            $row['compensated'] = $mother_comp;

                            // ถ้าเลขใบเสร็จในตารางหลักตรงกับใบเสร็จของผังลูก และหนี้ผังแม่ยังไม่จบ ให้เคลียร์เพื่อรอตัดหนี้ผังแม่
                            $child_sss_bill = trim($sss_bd_map_i[$an]['bill'] ?? ($vinfo['bill'] ?? ''));
                            $is_mother_debt_settled = ($mother_comp > 0 && ($row['debit'] - $mother_comp) <= 0.01);
                            if (!empty($child_sss_bill) && trim($row['bill']) === $child_sss_bill && !$is_mother_debt_settled) {
                                $row['bill'] = '';
                                $row['billdate'] = '';
                                if (isset($row['bookno']) && trim($row['bookno']) === $child_sss_bill) {
                                    $row['bookno'] = '';
                                }
                            }
                            $all_display_rows_ipd[] = $row;
                        }
                    } else {
                        $all_display_rows_ipd[] = $row;
                    }
                } else {
                    $all_display_rows_ipd[] = $row;
                }
            }

            echo '<div class="table-scroll">';
            echo '<table class="table table-striped table-bordered stmgetovlookup" border="1">
                      <thead>
                        <tr>
                            <th style="font-weight: bold; background-color: #188b13; color: #fff; vertical-align: middle;" colspan="15">
                                📑 ตารางแจกแจงรายการลูกหนี้รายคน
                            </th>
                        </tr>
                        <tr style="font-weight: bold;">
                          <th class="sortable-header" data-column="0">ลำดับ</th>
                          <th class="sortable-header" data-column="1">เลขหนังสือ/บิล</th>
                          <th class="sortable-header" data-column="2">AN</th>
                          <th class="sortable-header" data-column="3">วันที่จำหน่าย</th>
                          <th class="sortable-header" data-column="4">CID</th>
                          <th class="sortable-header" data-column="5">ชื่อผู้ป่วย</th>
                          <th class="sortable-header" data-column="6">สิทธิ Hos</th>
                          <th class="sortable-header" data-column="7">ระยะเวลาหนี้</th>
                          <th class="sortable-header" data-column="8">ค่าใช้จ่าย</th>
                          <th class="sortable-header" data-column="9">ชำระแล้ว</th>
                          <th class="sortable-header" data-column="10">ภาระหนี้</th>
                          <th class="sortable-header" data-column="11">ชดเชย STM</th>
                          <th class="sortable-header" data-column="12">ส่วนต่าง</th>
                          <th class="sortable-header" data-column="13">วันที่นอน รพ.</th>
                          <th class="sortable-header" data-column="14">Hospmain</th>
                        </tr>
                      </thead>
                      <tbody id="data_tabel_listview_ipd" style="font-size: 14px;">';

            $i = 0;
            $srcpt_money = 0;
            $income_money = 0;
            $income_moneyd = 0;
            $stm_total = 0;
            $diff_total = 0;

            $parseThaiDate = function($dateStr) {
                return parseThaiDate($dateStr);
            };

            foreach ($all_display_rows_ipd as $row) {
                $i++;
                $an = $row['an'];
                if (isset($row['cid'])) $row['cid'] = decrypt_data($row['cid']);
                if (isset($row['tel'])) $row['tel'] = decrypt_data($row['tel']);

                $is_row_kidney = ($is_kidney_click_ipd || strpos($row["pttypename"], 'ฟอกไต') !== false || strpos($row["pttypename"], 'ไต') !== false);
                $isMissingAll = empty($row["rep"]) && empty($row["compensated"]);
                $style = $isMissingAll ? 'style="color:red;"' : '';
                if ($row["debit"] == '0') {
                    $style = 'style="color:#000;"';
                }
                if ($is_row_kidney) {
                    $style = 'style="color: #cd641f;"';
                }

                // --- ส่วนคำนวณวันค้างชำระ (Aging) ---
                $days_count = 0;
                $status_text = " วัน";
                if (!empty($row["dchdate"])) {
                    $startDate = $parseThaiDate($row["dchdate"]);
                    $endDate = new DateTime();
                    if (!empty($row['billdate'])) {
                        $parsed = $parseThaiDate($row['billdate']);
                        if ($parsed) $endDate = $parsed;
                    } elseif (!empty($row['mobile'])) {
                        $parsed = $parseThaiDate($row['mobile']);
                        if ($parsed) $endDate = $parsed;
                    }
                    if ($startDate) {
                        $diff = $startDate->diff($endDate);
                        $days_count = $diff->days;
                    }
                }

                $stm_compensation_value = !empty($row["follow_money"]) ? cleanNum($row["follow_money"]) : cleanNum($row["compensated"] ?? 0);
                $diff_amount = cleanNum($row["debit"]) - cleanNum($stm_compensation_value);

                // 💡 Hospmain lookup
                $hosp_detail = "-";
                $current_an = mysqli_real_escape_string($conn2, $row["an"]);
                $sql_hosp = "SELECT CONCAT(o.hospmain, ' (', ho.`name`, ')') AS hosp_detail
                                FROM ovst o
                                LEFT JOIN hospcode ho ON ho.hospcode = o.hospmain
                                WHERE o.an = '$current_an'
                                AND o.hospmain IS NOT NULL
                                AND o.hospmain <> ''
                                ORDER BY o.vstdate DESC, o.vsttime DESC
                                LIMIT 1;";
                $result_hosp = mysqli_query($conn2, $sql_hosp);
                if ($result_hosp && mysqli_num_rows($result_hosp) > 0) {
                    $row_hosp = mysqli_fetch_assoc($result_hosp);
                    $hosp_detail = $row_hosp["hosp_detail"];
                }

                $cr_types = (!empty($row['cr_types'])) ? $row['cr_types'] : (isset($cr_map_ipd[$an]['cr_types']) ? $cr_map_ipd[$an]['cr_types'] : []);
                $cr_items = (!empty($row['items'])) ? $row['items'] : (isset($cr_map_ipd[$an]['items']) ? $cr_map_ipd[$an]['items'] : []);
                $sss_types = (!empty($row['sss_types'])) ? $row['sss_types'] : (isset($sss_map_ipd[$an]['sss_types']) ? $sss_map_ipd[$an]['sss_types'] : []);
                $sss_items = (!empty($row['sss_items'])) ? $row['sss_items'] : (isset($sss_map_ipd[$an]['items']) ? $sss_map_ipd[$an]['items'] : []);

                $all_subtypes = array_unique(array_merge($cr_types, $sss_types));
                $cr_type_str = implode(',', $all_subtypes);

                // 🌟 คำนวณยอดเงินแยกตามกลุ่มย่อย CR จากรายการ items จริง (IPD)
                $cr_subgroup_amounts_i = [];
                if (!empty($cr_items)) {
                    foreach ($cr_items as $cit) {
                        $ctype = trim((string)($cit['cr_type'] ?? ''));
                        if (!empty($ctype)) {
                            if (!isset($cr_subgroup_amounts_i[$ctype])) {
                                $cr_subgroup_amounts_i[$ctype] = 0.0;
                            }
                            $cr_subgroup_amounts_i[$ctype] += floatval(cleanNum($cit['amount'] ?? 0));
                        }
                    }
                }
                if (!empty($cr_types)) {
                    $allocated_sum_i = array_sum($cr_subgroup_amounts_i);
                    $unallocated_i = max(0, floatval(cleanNum($row['debit'])) - $allocated_sum_i);
                    $zero_types_i = [];
                    foreach ($cr_types as $ct) {
                        if (!isset($cr_subgroup_amounts_i[$ct]) || $cr_subgroup_amounts_i[$ct] <= 0.001) {
                            $zero_types_i[] = $ct;
                        }
                    }
                    if ($unallocated_i > 0 && !empty($zero_types_i)) {
                        $each_amt_i = $unallocated_i / count($zero_types_i);
                        foreach ($zero_types_i as $zt) {
                            $cr_subgroup_amounts_i[$zt] = $each_amt_i;
                        }
                    }
                }

                // คำนวณยอดเงินแยกตามกลุ่มย่อย SSS (IPD)
                $sss_subgroup_amounts_i = [];
                if (!empty($sss_items)) {
                    foreach ($sss_items as $sit) {
                        $stype = trim((string)($sit['cr_type'] ?? ''));
                        if (!empty($stype)) {
                            if (!isset($sss_subgroup_amounts_i[$stype])) {
                                $sss_subgroup_amounts_i[$stype] = 0.0;
                            }
                            $sss_subgroup_amounts_i[$stype] += floatval(cleanNum($sit['amount'] ?? 0));
                        }
                    }
                }
                if (!empty($sss_types)) {
                    $allocated_sum_si = array_sum($sss_subgroup_amounts_i);
                    $unallocated_si = max(0, floatval(cleanNum($row['debit'])) - $allocated_sum_si);
                    $zero_types_si = [];
                    foreach ($sss_types as $st) {
                        if (!isset($sss_subgroup_amounts_i[$st]) || $sss_subgroup_amounts_i[$st] <= 0.001) {
                            $zero_types_si[] = $st;
                        }
                    }
                    if ($unallocated_si > 0 && !empty($zero_types_si)) {
                        $each_amt_si = $unallocated_si / count($zero_types_si);
                        foreach ($zero_types_si as $zs) {
                            $sss_subgroup_amounts_i[$zs] = $each_amt_si;
                        }
                    }
                }

                if ($is_cr_target_account_ipd || $is_cr_parent_ipd) {
                    $subgroup_stats_ipd['ALL']['count']++;
                    $subgroup_stats_ipd['ALL']['debit'] += cleanNum($row['debit']);
                    foreach ($cr_types as $ct) {
                        if (isset($subgroup_stats_ipd[$ct])) {
                            $subgroup_stats_ipd[$ct]['count']++;
                            $sg_amt = isset($cr_subgroup_amounts_i[$ct]) && $cr_subgroup_amounts_i[$ct] > 0 
                                ? $cr_subgroup_amounts_i[$ct] 
                                : cleanNum($row['debit']);
                            $subgroup_stats_ipd[$ct]['debit'] += $sg_amt;
                        }
                    }
                } elseif ($is_sss_target_account_ipd || $is_sss_parent_ipd) {
                    $subgroup_stats_ipd['ALL']['count']++;
                    $subgroup_stats_ipd['ALL']['debit'] += cleanNum($row['debit']);
                    foreach ($sss_types as $st) {
                        if (isset($subgroup_stats_ipd[$st])) {
                            $subgroup_stats_ipd[$st]['count']++;
                            $sg_amt = isset($sss_subgroup_amounts_i[$st]) && $sss_subgroup_amounts_i[$st] > 0 
                                ? $sss_subgroup_amounts_i[$st] 
                                : cleanNum($row['debit']);
                            $subgroup_stats_ipd[$st]['debit'] += $sg_amt;
                        }
                    }
                }

                $cr_badge_html = '';
                if ($is_cr_target_account_ipd || $is_cr_parent_ipd) {
                    $original_debit_display = floatval(cleanNum($row['debit']));
                    $cr_amt_display = floatval(cleanNum($row['debit']));
                    $remain_debit_display = 0.0;

                    if ($is_cr_parent_ipd) {
                        $cr_amt_display = isset($cr_bd_map_i[$an]['item_amount']) ? floatval(cleanNum($cr_bd_map_i[$an]['item_amount'])) : floatval(cleanNum($row['cr_transferred_out'] ?? 0));
                        $original_debit_display = $original_debit_display + $cr_amt_display;
                        $remain_debit_display = isset($cr_bd_map_i[$an]['general_remain_amount']) ? floatval(cleanNum($cr_bd_map_i[$an]['general_remain_amount'])) : floatval(cleanNum($row['debit']));
                    } elseif ($is_cr_target_account_ipd && isset($all_cr_visits_ipd[$an])) {
                        $vinfo = $all_cr_visits_ipd[$an];
                        $cr_amt_display = isset($cr_bd_map_i[$an]['item_amount']) ? floatval(cleanNum($cr_bd_map_i[$an]['item_amount'])) : floatval(cleanNum($vinfo['cr_amount']));
                        $remain_debit_display = isset($cr_bd_map_i[$an]['general_remain_amount']) ? floatval(cleanNum($cr_bd_map_i[$an]['general_remain_amount'])) : floatval(cleanNum($vinfo['general_remain_amount'] ?? 0));
                        $original_debit_display = floatval(cleanNum($cr_amt_display + $remain_debit_display));
                    }

                    $cr_payload_data = [
                        'vn' => (string)$row['an'],
                        'hn' => (string)($row['hn'] ?? ''),
                        'ptname' => (string)($row['ptname'] ?? ''),
                        'vstdate' => (string)($row['dchdate'] ?? ''),
                        'pttypename' => (string)($row['pttypename'] ?? ''),
                        'hospmain' => (string)$hosp_detail,
                        'income' => floatval(cleanNum($row['income_original'] ?? $row['income'])),
                        'paid' => floatval(cleanNum($row['incomediff_original'] ?? ($row['incomediff'] ?? 0))),
                        'debit' => $original_debit_display,
                        'origin_acc' => (string)($row['cr_origin_acc'] ?? ($is_cr_target_account_ipd ? '1102050101.217' : $stmget)),
                        'target_acc' => '1102050101.217',
                        'cr_types' => $cr_types,
                        'cr_amount' => $cr_amt_display,
                        'remain_debit' => $remain_debit_display,
                        'items' => $cr_items
                    ];
                    $payload_json_str = htmlspecialchars(json_encode($cr_payload_data, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');

                    foreach ($cr_types as $ct) {
                        $ct_amt = isset($cr_subgroup_amounts_i[$ct]) ? floatval($cr_subgroup_amounts_i[$ct]) : 0;
                        $ct_amt_label = ($ct_amt > 0) ? ' (฿' . number_format($ct_amt, 2) . ')' : '';
                        $cr_badge_html .= ' <span class="badge bg-label-primary font-monospace py-0 px-1 cr-item-badge-click cr-subgroup-badge" data-cr-subgroup="' . htmlspecialchars($ct) . '" data-filter-subgroup="' . htmlspecialchars($ct) . '" style="font-size:11px; cursor:pointer;" data-cr-payload="' . $payload_json_str . '" onclick="openCrPatientBreakdownModal(this, \'' . htmlspecialchars($ct, ENT_QUOTES) . '\')" title="คลิกดูรายการเฉพาะกลุ่ม ' . htmlspecialchars($ct) . $ct_amt_label . '">' . htmlspecialchars($ct) . '</span>';
                    }

                    if (!empty($row['cr_origin_acc']) && $row['cr_origin_acc'] !== '1102050101.217') {
                        $orig_short = str_replace('1102050101.', '.', $row['cr_origin_acc']);
                        $cr_badge_html .= ' <span class="badge bg-label-info font-monospace py-0 px-1 cr-item-badge-click cr-subgroup-badge cr-badge-all" data-filter-subgroup="ALL" style="font-size:10px; cursor:pointer;" data-cr-payload="' . $payload_json_str . '" onclick="openCrPatientBreakdownModal(this, \'ALL\')" title="โอนมาจากผัง ' . htmlspecialchars($row['cr_origin_acc']) . ' (คลิกเพื่อดูทุกกลุ่มย่อยที่โอนมา)"><i class="bx bx-transfer-alt"></i> โอนจาก ' . htmlspecialchars($orig_short) . '</span>';
                    } elseif (!empty($row['cr_transferred_out']) && $row['cr_transferred_out'] > 0) {
                        $cr_badge_html .= ' <span class="badge bg-label-warning font-monospace py-0 px-1 cr-item-badge-click cr-subgroup-badge cr-badge-all" data-filter-subgroup="ALL" style="font-size:10px; cursor:pointer;" data-cr-payload="' . $payload_json_str . '" onclick="openCrPatientBreakdownModal(this, \'ALL\')" title="ตัดยอด CR ออกไปผัง .217 จำนวน ฿' . number_format($row['cr_transferred_out'], 2) . ' (คลิกเพื่อดูรายการ)"><i class="bx bx-cut"></i> ตัด CR -฿' . number_format($row['cr_transferred_out'], 2) . '</span>';
                    }
                } elseif ($is_sss_target_account_ipd || $is_sss_parent_ipd) {
                    $original_debit_display = floatval(cleanNum($row['debit']));
                    $sss_amt_display = floatval(cleanNum($row['debit']));
                    $remain_debit_display = 0.0;

                    if ($is_sss_parent_ipd) {
                        $sss_amt_display = isset($sss_bd_map_i[$an]['item_amount']) ? floatval(cleanNum($sss_bd_map_i[$an]['item_amount'])) : floatval(cleanNum($row['sss_transferred_out'] ?? 0));
                        $original_debit_display = $original_debit_display + $sss_amt_display;
                        $remain_debit_display = isset($sss_bd_map_i[$an]['general_remain_amount']) ? floatval(cleanNum($sss_bd_map_i[$an]['general_remain_amount'])) : floatval(cleanNum($row['debit']));
                    } elseif ($is_sss_target_account_ipd && isset($all_sss_visits_ipd[$an])) {
                        $vinfo = $all_sss_visits_ipd[$an];
                        $sss_amt_display = isset($sss_bd_map_i[$an]['item_amount']) ? floatval(cleanNum($sss_bd_map_i[$an]['item_amount'])) : floatval(cleanNum($vinfo['sss_amount']));
                        $remain_debit_display = isset($sss_bd_map_i[$an]['general_remain_amount']) ? floatval(cleanNum($sss_bd_map_i[$an]['general_remain_amount'])) : floatval(cleanNum($vinfo['general_remain_amount'] ?? 0));
                        $original_debit_display = floatval(cleanNum($sss_amt_display + $remain_debit_display));
                    }

                    $sss_payload_data = [
                        'vn' => (string)$row['an'],
                        'hn' => (string)($row['hn'] ?? ''),
                        'ptname' => (string)($row['ptname'] ?? ''),
                        'vstdate' => (string)($row['dchdate'] ?? ''),
                        'pttypename' => (string)($row['pttypename'] ?? ''),
                        'hospmain' => (string)$hosp_detail,
                        'income' => floatval(cleanNum($row['income_original'] ?? $row['income'])),
                        'paid' => floatval(cleanNum($row['incomediff_original'] ?? ($row['incomediff'] ?? 0))),
                        'debit' => $original_debit_display,
                        'origin_acc' => (string)($row['sss_origin_acc'] ?? ($is_sss_target_account_ipd ? '1102050101.310' : $stmget)),
                        'target_acc' => '1102050101.310',
                        'sss_types' => $sss_types,
                        'sss_amount' => $sss_amt_display,
                        'remain_debit' => $remain_debit_display,
                        'items' => $sss_items
                    ];
                    $payload_json_str = htmlspecialchars(json_encode($sss_payload_data, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');

                    foreach ($sss_types as $st) {
                        $st_amt = isset($sss_subgroup_amounts_i[$st]) ? floatval($sss_subgroup_amounts_i[$st]) : 0;
                        $st_amt_label = ($st_amt > 0) ? ' (฿' . number_format($st_amt, 2) . ')' : '';
                        $cr_badge_html .= ' <span class="badge bg-label-success font-monospace py-0 px-1 sss-item-badge-click cr-subgroup-badge" data-cr-subgroup="' . htmlspecialchars($st) . '" data-filter-subgroup="' . htmlspecialchars($st) . '" style="font-size:11px; cursor:pointer;" data-sss-payload="' . $payload_json_str . '" onclick="openSssPatientBreakdownModal(this)" title="คลิกดูรายการอุปกรณ์ SSS ' . htmlspecialchars($st) . $st_amt_label . '">' . htmlspecialchars($st) . '</span>';
                    }

                    if (!empty($row['sss_origin_acc']) && $row['sss_origin_acc'] !== '1102050101.310') {
                        $orig_short = str_replace('1102050101.', '.', $row['sss_origin_acc']);
                        $cr_badge_html .= ' <span class="badge bg-label-info font-monospace py-0 px-1 sss-item-badge-click cr-subgroup-badge cr-badge-all" data-filter-subgroup="ALL" style="font-size:10px; cursor:pointer;" data-sss-payload="' . $payload_json_str . '" onclick="openSssPatientBreakdownModal(this)" title="โอนมาจากผัง ' . htmlspecialchars($row['sss_origin_acc']) . ' (คลิกเพื่อดูรายการ)"><i class="bx bx-transfer-alt"></i> โอนจาก ' . htmlspecialchars($orig_short) . '</span>';
                    } elseif (!empty($row['sss_transferred_out']) && $row['sss_transferred_out'] > 0) {
                        $cr_badge_html .= ' <span class="badge bg-label-warning font-monospace py-0 px-1 sss-item-badge-click cr-subgroup-badge cr-badge-all" data-filter-subgroup="ALL" style="font-size:10px; cursor:pointer;" data-sss-payload="' . $payload_json_str . '" onclick="openSssPatientBreakdownModal(this)" title="ตัดยอด SSS ออกไปผัง .310 จำนวน ฿' . number_format($row['sss_transferred_out'], 2) . ' (คลิกเพื่อดูรายการ)"><i class="bx bx-cut"></i> ตัด SSS -฿' . number_format($row['sss_transferred_out'], 2) . '</span>';
                    }
                }

                $all_subgroup_amounts_i = array_merge($cr_subgroup_amounts_i, $sss_subgroup_amounts_i);
                $amounts_json_i = htmlspecialchars(json_encode($all_subgroup_amounts_i, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');

                echo '<tr class="main-patient-row" data-cr-type="' . htmlspecialchars($cr_type_str) . '" data-cr-amounts="' . $amounts_json_i . '" data-full-debit="' . floatval(cleanNum($row['debit'])) . '">';
                echo "<td class='text-center' $style>" . $i . "</td>";
                echo "<td class='text-center' $style>" . htmlspecialchars($row["rep"] ?? '') . "</td>";
                echo "<td class='text-center fw-semibold' $style>" . htmlspecialchars($row["an"]) . "</td>";
                echo "<td class='text-center' $style>" . htmlspecialchars($row["dchdate"]) . "</td>";
                echo "<td class='text-center' $style>" . htmlspecialchars($row["cid"]) . "</td>";
                echo "<td class='text-start' $style>" . htmlspecialchars($row["ptname"]) . $cr_badge_html . "</td>";
                echo "<td class='text-start' $style>" . htmlspecialchars($row["pttypename"]) . "</td>";
                echo "<td class='text-center' $style>" . number_format($days_count) . $status_text . "</td>";

                echo "<td class='text-end' $style>" . formatMoney($row["income"], 2) . "</td>";
                echo "<td class='text-end' $style>" . formatMoney($row["incomediff"], 2) . "</td>";
                echo "<td class='text-end' $style>" . formatMoney($row["debit"], 2) . "</td>";
                echo "<td class='text-end' $style>" . formatMoney($stm_compensation_value, 2) . "</td>";
                echo "<td class='text-end' $style>" . formatMoney($diff_amount, 2) . "</td>";
                echo "<td class='text-center' $style>" . htmlspecialchars($row["admdate"] ?? '') . "</td>";
                echo "<td class='text-start' $style>" . htmlspecialchars($hosp_detail) . "</td>";
                echo "</tr>";

                $srcpt_money += cleanNum($row["debit"]);
                $income_money += cleanNum($row["income"]);
                $income_moneyd += cleanNum($row["incomediff"]);
                $stm_total += cleanNum($stm_compensation_value);
                $diff_total += cleanNum($diff_amount);
            }

            echo '<span id="total_patient_count" data-count="'.$i.'" style="display:none;"></span>';
            echo '<tr class="spacer-row"><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>';
            echo '</tbody>';

            if (!empty($all_display_rows_ipd)) {
                echo '<tfoot>
                    <tr class="summary-total-row" style="background: linear-gradient(268deg, #2a3d5d 0%, #1e2b4b 100%) !important; color: #ffffff !important;">
                        <td colspan="8" class="text-center fw-bold" style="background: transparent !important; color: #ffffff !important;">รวมทั้งสิ้น</td>
                        <td class="text-end fw-bold" style="background: transparent !important; color: #ffffff !important;">' . formatMoney($income_money, 2) . '</td>
                        <td class="text-end fw-bold" style="background: transparent !important; color: #ffffff !important;">' . formatMoney($income_moneyd, 2) . '</td>
                        <td class="text-end fw-bold" id="i1" style="background: transparent !important; color: #ffffff !important;">' . formatMoney($srcpt_money, 2) . '</td>
                        <td class="text-end fw-bold" id="i2" style="background: transparent !important; color: #ffffff !important;">' . formatMoney($stm_total, 2) . '</td>
                        <td class="text-end fw-bold" id="i3" style="background: transparent !important; color: #ffffff !important;">' . formatMoney($diff_total, 2) . '</td>
                        <td colspan="2" style="background: transparent !important; color: #ffffff !important;"></td>
                    </tr>
                </tfoot>';
            }
            echo '</table></div>';
            if ($is_cr_target_account_ipd || $is_cr_parent_ipd || $is_sss_target_account_ipd || $is_sss_parent_ipd) {
                echo '<script id="cr_subgroup_summary_json" type="application/json">' . json_encode($subgroup_stats_ipd, JSON_UNESCAPED_UNICODE) . '</script>';
            } else {
                echo '<script id="cr_subgroup_summary_json" type="application/json">{}</script>';
            }
        }

        if(isset($_POST['actionstmvlookup'])){

          $sql = "SELECT stm.yearbudget, MAX(stm.bill) as stm_bill, MAX(stm.billdate) as stm_billdate, o.mobile as mobileo, i.mobile as mobilei, stm.rep, SUM(stm.compensated) as compensated, stm.accountname, stm.fund, count(DISTINCT stm.vn) as ccall, stm.accountcode
          FROM imr_tb_check_invoice stm
          LEFT JOIN  imr_tb_debtor_rights_opd o on o.vn=stm.vn
          LEFT JOIN  imr_tb_debtor_rights_ipd i on i.an=stm.vn
          WHERE (UPPER(TRIM(stm.fund)) = 'UCS' OR (stm.compensated != '0' AND stm.compensated != '0.0' AND stm.compensated != '0.00'))
          GROUP BY stm.rep, stm.accountcode
          ORDER BY stm.rep desc, stm.accountcode asc";

          $result = mysqli_query($conn, $sql);

    echo '<table class="table table-striped table-bordered">
                  <thead>
                    <tr>
                      <th style="background-color: #f9fafb;">ปีงบ</th>
                      <th style="background-color: #f9fafb;">เลขที่ใบเสร็จ</th>
                      <th style="background-color: #f9fafb;">เลขที่หนังสือ</th>
                      <th style="background-color: #f9fafb;">ชื่อสิทธิ</th>
                      <th style="background-color: #f9fafb;">กองทุน</th>
                      <th style="background-color: #f9fafb;">เงินชดเชย</th>
                      <th style="background-color: #f9fafb;">จำนวนคน</th>
                    </tr>
                  </thead>
                  <tbody id="myTablev">';


        if ($result && mysqli_num_rows($result) > 0) {
          // output data of each row
          $i=1;$san=0;$srcpt_money=0;$ccall=0;
          while ($row = mysqli_fetch_assoc($result)) {
            if (isset($row['cid'])) $row['cid'] = decrypt_data($row['cid']);
            if (isset($row['tel'])) $row['tel'] = decrypt_data($row['tel']);

            $billText = '';
            if (!empty($row["stm_bill"])) {
                $billText = $row["stm_bill"];
                if (!empty($row["stm_billdate"])) {
                    $billText .= '-' . $row["stm_billdate"];
                }
            } elseif (!empty($row["mobileo"]) && $row["mobileo"] !== '-') {
                $billText = $row["mobileo"];
            } elseif (!empty($row["mobilei"]) && $row["mobilei"] !== '-') {
                $billText = $row["mobilei"];
            }

            $is_billed = (!empty($billText));
            $style = $is_billed ? 'style="color: green;"' : '';
            $link_style = $is_billed ? 'style="color: green;"' : '';

            echo '<tr>
                    <td ' . $style . '>' . $row["yearbudget"] . '</td>
                    <td ' . $style . '>' . ($is_billed ? $billText : '-') . '</td>
                    <td><a ' . $link_style . ' href="#" onclick="stmgeto(\'' . $row["rep"] . '\', \'' . $row["accountcode"] . '\')">' . $row["rep"] . '</a></td>
                    <td><a ' . $link_style . ' href="#" onclick="stmgeto(\'' . $row["rep"] . '\', \'' . $row["accountcode"] . '\')">' . $row["accountname"] . '</a></td>
                    <td ' . $style . '>' . $row["fund"] . '</td>
                    <td ' . $style . '>' . formatMoney($row["compensated"], 2) . '</td>
                    <td ' . $style . '>' . $row["ccall"] . '</td>
                  </tr>';

            $srcpt_money = $srcpt_money + cleanNum($row["compensated"]);
            $ccall = $ccall + cleanNum($row["ccall"]);

            $i++;
          }

            echo'<tr style="background: #cecece;">
                  <td style="text-align:center;color: blue;font-weight: bold;" colspan="5">รวม</td>
                  <td style="color: blue;font-weight: bold;" >'.formatMoney($srcpt_money, 2).'</td>
                  <td style="color: blue;font-weight: bold;" >'.number_format((float)$ccall,0).' คน</td>

                </tr>';

          }

          echo'</tbody>
              </table>';
        }



        if(isset($_POST['actionckdvlookup'])){

          $sql = "
              (
                  -- กรณี LGO/UCS/SSS
                  SELECT
                      rep AS doc_no,
                      SUM(compensated) AS compensated,
                      COUNT(rep) AS ccpayno,
                      COALESCE(
                          NULLIF(MAX(CASE WHEN dc.bill != '' AND dc.bill != '-' THEN CONCAT(dc.bill, IF(dc.billdate != '' AND dc.billdate != '-', CONCAT('-', dc.billdate), '')) ELSE NULL END), ''),
                          NULLIF(MAX(CASE WHEN o.mobile != '' AND o.mobile != '-' THEN o.mobile ELSE NULL END), ''),
                          NULLIF(MAX(CASE WHEN o.bill != '' AND o.bill != '-' THEN CONCAT(o.bill, IF(o.billdate != '' AND o.billdate != '-', CONCAT('-', o.billdate), '')) ELSE NULL END), ''),
                          '-'
                      ) AS mobile,
                      CASE dc.fund
                          WHEN 'LGO' THEN 'ฟอกไต LGO-สิทธิอปท.'
                          WHEN 'UCS' THEN 'ฟอกไต UCS-สิทธิบัตรทอง'
                          WHEN 'SSS' THEN 'ฟอกไต SSS-สิทธิประกันสังคม'
                          ELSE 'ฟอกไต - อื่นๆ'
                      END AS source,
                      dc.fund
                  FROM imr_tb_seamless_dckd dc
                  LEFT JOIN imr_tb_debtor_rights_opd o ON o.vn = dc.vn
                  WHERE dc.fund IN ('LGO', 'UCS', 'SSS')
                  GROUP BY rep, dc.fund
              )
              UNION ALL
              (
                  -- กรณี OFC แยกตาราง
                  SELECT
                      stm_doc AS doc_no,
                      SUM(amount) AS compensated,
                      COUNT(stm_doc) AS ccpayno,
                      COALESCE(
                          NULLIF(MAX(CASE WHEN o.mobile != '' AND o.mobile != '-' THEN o.mobile ELSE NULL END), ''),
                          NULLIF(MAX(CASE WHEN o.bill != '' AND o.bill != '-' THEN CONCAT(o.bill, IF(o.billdate != '' AND o.billdate != '-', CONCAT('-', o.billdate), '')) ELSE NULL END), ''),
                          '-'
                      ) AS mobile,
                      'ฟอกไต OFC-สิทธิข้าราชการ/สิทธิหน่วยงานต้นสังกัด' AS source,
                      'OFC' AS fund
                  FROM imr_tb_seamless_dckd_ofc ofc
                  LEFT JOIN imr_tb_debtor_rights_opd o ON o.vn = ofc.vn
                  GROUP BY stm_doc
              )
              ORDER BY source DESC, doc_no DESC
          ";

          $result = mysqli_query($conn, $sql);

    echo '<table class="table table-striped table-bordered">
                  <thead>
                    <tr>
                      <th style="background-color: #f9fafb;">กองทุน</th>
                      <th style="background-color: #f9fafb;">เลขที่ใบเสร็จ</th>
                      <th style="background-color: #f9fafb;">เลขหนังสือ</th>
                      <th style="background-color: #f9fafb;">เงินชดเชย DCKD</th>
                    </tr>
                  </thead>
                  <tbody>';

          if ($result && mysqli_num_rows($result) > 0) {
              $compensated_total = 0;
              $group_total = 0;
              $current_source = '';
              $first_row = true;

              while ($row = mysqli_fetch_assoc($result)) {
    if (isset($row['cid'])) $row['cid'] = decrypt_data($row['cid']);
    if (isset($row['tel'])) $row['tel'] = decrypt_data($row['tel']);
                  if ($current_source !== $row["source"]) {
                      if (!$first_row) {
                          echo '<tr>
                                  <td colspan="3" style="text-align:right; font-weight:bold; color:green;">รวมชดเชย ' . getSourceShort($current_source) . '</td>
                                  <td style="font-weight:bold; color:green;">' . formatMoney($group_total, 2) . '</td>
                                </tr>';
                      }

                      $current_source = $row["source"];
                      $group_total = 0;

                      echo '<tr>
                              <td colspan="4" style="background-color:#f0f0f0;font-weight:bold;">' . strtoupper($current_source) . '</td>
                            </tr>';

                      $first_row = false;
                  }

                  $mobile_display = ($row["mobile"] != '' && $row["mobile"] != '-') ? '<span style="color:green;">' . $row["mobile"] . '</span>' : $row["mobile"];
                  $doc_link = '<a href="#" onclick="ckdgeto(\'' . $row["doc_no"] . '\')" style="' . (($row["mobile"] != '' && $row["mobile"] != '-') ? 'color:green;' : '') . '">' . $row["doc_no"] . '</a>';
                  $compensated_display = '<span style="' . (($row["mobile"] != '' && $row["mobile"] != '-') ? 'color:green;' : '') . '">' . formatMoney($row["compensated"], 2) . '</span>';

                  echo '<tr>
                          <td>' . $row["fund"] . '</td>
                          <td>' . $mobile_display . '</td>
                          <td>' . $doc_link . '</td>
                          <td>' . $compensated_display . '</td>
                        </tr>';

                  $group_total += $row["compensated"];
                  $compensated_total += $row["compensated"];
              }

              echo '<tr>
                      <td colspan="3" style="text-align:right; font-weight:bold; color:green;">รวมชดเชย ' . getSourceShort($current_source) . '</td>
                      <td style="font-weight:bold; color:green;">' . formatMoney($group_total, 2) . '</td>
                    </tr>';

              echo '<tr>
                      <td colspan="3" style="text-align:center;color: blue;font-weight: bold;">รวมทั้งหมด</td>
                      <td style="color: blue;font-weight: bold;">' . formatMoney($compensated_total, 2) . '</td>
                    </tr>';
          }

          echo '</tbody></table>';

          }







    if(isset($_POST['stmgetovlookup'])){

          // ป้องกัน SQL Injection ก่อนนำไปใช้
          $stmgetovlookup = mysqli_real_escape_string($conn, $_POST['stmgetovlookup']);
          $acc_filter = "";
          if (isset($_POST['accountcode']) && !empty($_POST['accountcode'])) {
              $post_acc = mysqli_real_escape_string($conn, trim($_POST['accountcode']));
              $acc_filter = " AND stm.accountcode = '$post_acc' ";
          }

          // ปรับ Query ให้ GROUP BY stm.rep, stm.vn เพื่อรวมรายการที่ชื่อ/VN ซ้ำกันเหลือ 1 แถวต่อคน พร้อมรวมยอดเงินชดเชย
          $sql = "SELECT 
                    MAX(stm.yearbudget) as yearbudget,
                    stm.rep,
                    stm.vn,
                    o.vn as opd_vn,
                    COALESCE(MAX(o.ptname), MAX(stm.ptname)) as ptname,
                    IF(COUNT(stm.debit) > 0 AND MAX(stm.debit) IS NOT NULL, SUM(stm.debit), MAX(o.debit)) as debit,
                    MAX(o.follow_money) as follow_money_o,
                    i.an,
                    COALESCE(MAX(i.ptname), MAX(stm.ptname)) as ptnamei,
                    IF(COUNT(stm.debit) > 0 AND MAX(stm.debit) IS NOT NULL, SUM(stm.debit), MAX(i.debit)) as debiti,
                    MAX(i.follow_money) as follow_money_i,
                    SUM(stm.compensated) as compensated,
                    IF(COUNT(stm.diff) > 0 AND MAX(stm.diff) IS NOT NULL, SUM(stm.diff), SUM(stm.compensated) - IFNULL(MAX(o.debit), 0)) as diff,
                    SUM(stm.compensated) - IFNULL(MAX(i.debit), 0) as diffi,
                    MAX(stm.accountname) as accountname,
                    MAX(stm.fund) as fund,
                    COALESCE(MAX(o.vstdate), MAX(stm.admdate)) as vstdate,
                    MAX(i.admdate) as admdate,
                    MAX(i.dchdate) as dchdate,
                    MAX(stm.accountcode) as accountcode,
                    MAX(i.mobile) as mobilei,
                    MAX(o.mobile) as mobileo,
                    MAX(stm.bill) as stm_bill,
                    MAX(stm.billdate) as stm_billdate,
                    MAX(stm.paidtype) as paidtype,
                    COALESCE(MAX(o.cid), MAX(stm.pid)) as cido,
                    COALESCE(MAX(i.cid), MAX(stm.pid)) as cidi,
                    MAX(o.bill) as billo,
                    MAX(i.bill) as billi,
                    COUNT(stm.vn) as item_count
            FROM imr_tb_check_invoice stm
            LEFT JOIN  imr_tb_debtor_rights_opd o on o.vn=stm.vn
            LEFT JOIN  imr_tb_debtor_rights_ipd i on i.an=stm.vn
            WHERE stm.rep = '$stmgetovlookup' $acc_filter AND (UPPER(TRIM(stm.fund)) = 'UCS' OR (stm.compensated != '0' AND stm.compensated != '0.0' AND stm.compensated != '0.00'))
            GROUP BY stm.rep, stm.vn
            ORDER BY diff desc ";

          $result = mysqli_query($conn, $sql);

          echo '<table class="table table-striped table-bordered stmgetovlookup">
                  <thead>
                    <tr>
                      <th>ลำดับ</th>
                      <th>เลขที่ใบเสร็จ</th>
                      <th>ปีงบ</th>
                      <th>เลขหนังสือ</th>
                      <th>VN/AN</th>
                      <th>cid</th>
                      <th>ชื่อ-สกุล</th>
                      <th>ชื่อสิทธิ</th>
                      <th>วันที่</th>
                      <th>ลูกหนี้สิทธิ</th>
                      <th>เงินชดเชย</th>
                      <th>ส่วนต่าง</th>
                    </tr>
                  </thead>
                  <tbody>';

        // สร้าง Array ไว้เก็บชื่อคนที่มีเลขที่ใบเสร็จแล้ว
        $billed_patients = [];

        if ($result && mysqli_num_rows($result) > 0) {
          $all_rows = [];
          $opd_checks = [];
          $ipd_checks = [];

          while ($row = mysqli_fetch_assoc($result)) {
    if (isset($row['cid'])) $row['cid'] = decrypt_data($row['cid']);
    if (isset($row['tel'])) $row['tel'] = decrypt_data($row['tel']);
              $all_rows[] = $row;
              if (!empty($row["cido"]) && !empty($row["vstdate"])) {
                  $opd_checks[] = "('" . mysqli_real_escape_string($conn, $row["cido"]) . "','" . mysqli_real_escape_string($conn, $row["vstdate"]) . "')";
              }
              if (!empty($row["cidi"]) && !empty($row["dchdate"])) {
                  $ipd_checks[] = "('" . mysqli_real_escape_string($conn, $row["cidi"]) . "','" . mysqli_real_escape_string($conn, $row["dchdate"]) . "')";
              }
          }

          $dup_opd_map = [];
          if (!empty($opd_checks)) {
              $opd_checks_str = implode(",", array_unique($opd_checks));
              $q_opd = "SELECT cid, vstdate, COUNT(vn) as cnt FROM imr_tb_debtor_rights_opd WHERE (cid, vstdate) IN ($opd_checks_str) GROUP BY cid, vstdate HAVING COUNT(vn) > 1";
              $r_opd = mysqli_query($conn, $q_opd);
              if($r_opd) {
                  while ($d = mysqli_fetch_assoc($r_opd)) {
    if (isset($d['tel'])) $d['tel'] = decrypt_data($d['tel']);
                      $dup_opd_map[$d['cid'].'_'.$d['vstdate']] = $d['cnt'];
                  }
              }
          }

          $dup_ipd_map = [];
          if (!empty($ipd_checks)) {
              $ipd_checks_str = implode(",", array_unique($ipd_checks));
              $q_ipd = "SELECT cid, dchdate, COUNT(an) as cnt FROM imr_tb_debtor_rights_ipd WHERE (cid, dchdate) IN ($ipd_checks_str) GROUP BY cid, dchdate HAVING COUNT(an) > 1";
              $r_ipd = mysqli_query($conn, $q_ipd);
              if($r_ipd) {
                  while ($d = mysqli_fetch_assoc($r_ipd)) {
    if (isset($d['tel'])) $d['tel'] = decrypt_data($d['tel']);
                      $dup_ipd_map[$d['cid'].'_'.$d['dchdate']] = $d['cnt'];
                  }
              }
          }

          $i=1;$compensated=0;$diff=0;$debit=0;$debiti=0;$diffi=0;

          foreach ($all_rows as $row) {

            if($row["an"]==""){
                $an=0;

                // เช็คว่า OPD มีเลขที่ใบเสร็จ (bill) หรือยัง (ยกเว้น ALREADY_BILLED_PARENT ซึ่งถูกล็อกความปลอดภัยไว้)
                if(!empty($row["billo"]) && ($row["paidtype"] ?? '') !== 'ALREADY_BILLED_PARENT') {
                    $billed_patients[] = "OPD: " . $row["ptname"] . " (เลขที่ใบเสร็จ: " . $row["billo"] . ")";
                }

                $debit_icon = '';
                if (isset($row["follow_money_o"]) && $row["follow_money_o"] > 0) {
                    $row["debit"] = cleanNum($row["debit"]) - cleanNum($row["follow_money_o"]); // ลูกหนี้สิทธิที่เหลือ
                    $row["diff"] = cleanNum($row["compensated"]) - cleanNum($row["debit"]); // คำนวณส่วนต่างใหม่
                    $debit_icon = ' <iconify-icon icon="fa6-solid:hand-holding-dollar" style="color: #f2a33c; font-size: 15px;" title="แบ่งจ่ายไปแล้ว ' . formatMoney($row["follow_money_o"], 2) . '"></iconify-icon>';
                }

                $dup_badge_o = "";
                $dup_key_o = $row["cido"].'_'.$row["vstdate"];
                if(isset($dup_opd_map[$dup_key_o]) && $dup_opd_map[$dup_key_o] > 1) {
                    $dup_badge_o = ' <span class="badge bg-danger" style="cursor:pointer; font-size: 10px; text-transform: capitalize; vertical-align: text-bottom;" onclick="viewDuplicateVisits(\''.$row["cido"].'\', \''.$row["vstdate"].'\')">'.$dup_opd_map[$dup_key_o].' visit</span>';
                }

                $disp_bill = (!empty($row["stm_bill"])) ? ($row["stm_bill"] . '-' . ($row["stm_billdate"] ?? '')) : $row["mobileo"];
                $settle_badge_o = "";
                if (empty($disp_bill) || $disp_bill === '-') {
                    if (!empty($row["billo"]) && $row["billo"] !== '-') {
                        $disp_bill = $row["billo"];
                        $settle_badge_o = ' <span class="badge bg-success" style="font-size:10px;">ตัดหนี้แล้ว</span>';
                    }
                } elseif (!empty($disp_bill) && $disp_bill !== '-') {
                    $settle_badge_o = ' <span class="badge bg-success" style="font-size:10px;">ตัดหนี้แล้ว</span>';
                }

                $item_badge_o = (isset($row["item_count"]) && $row["item_count"] > 1) ? ' <span class="badge bg-secondary" style="font-size: 10px; vertical-align: text-bottom;" title="รวม ' . $row["item_count"] . ' รายการตาม Statement">' . $row["item_count"] . ' รายการ</span>' : '';

                echo'<tr>
                  <td style="color: #212121; text-align: center;">'.$i.'</td>
                  <td style="color: #212121; text-align: center;">'.$disp_bill.$settle_badge_o.'</td>
                  <td style="color: #212121; text-align: center;">'.$row["yearbudget"].'</td>
                  <td style="color: #212121; text-align: center;">'.$row["rep"].'</td>
                  <td style="color: #212121; text-align: center;">'.$row["vn"].'</td>
                  <td style="color: #212121; text-align: center;">'.decrypt_data($row["cido"]).'</td>
                  <td style="color: #212121;">'.$row["ptname"].$dup_badge_o.$item_badge_o.'</td>
                  <td style="color: #212121;">'.$row["accountname"].'</td>
                  <td style="color: #212121; text-align: center;">'.$row["vstdate"].'</td>
                  <td style="color: blue; text-align: right;">'.formatMoney($row["debit"], 2).$debit_icon.'</td>
                  <td style="color: green; text-align: right;">'.formatMoney($row["compensated"], 2).'</td>
                  <td style="color: #ff6d07; text-align: right;">'.formatMoney($row["diff"], 2).'</td>
                </tr>';

            $debit = $debit + cleanNum($row["debit"]);
            $diff = $diff + cleanNum($row["diff"]);

            }else{
              $an=1;

              // เช็คว่า IPD มีเลขที่ใบเสร็จ (bill) หรือยัง
              if(!empty($row["billi"])) {
                  $billed_patients[] = "IPD: " . $row["ptnamei"] . " (เลขที่ใบเสร็จ: " . $row["billi"] . ")";
              }

                $is_ipd_cr = ($row["accountcode"] === '1102050101.217' || strpos($row["accountname"], 'CR') !== false);
                $row_debiti = $is_ipd_cr ? cleanNum($row["debit"]) : cleanNum($row["debiti"]);
                $row_diffi = $is_ipd_cr ? cleanNum($row["diff"]) : cleanNum($row["diffi"]);

                if (!$is_ipd_cr && isset($row["diff"]) && $row["diff"] !== '' && $row["diff"] !== null && !empty($row["debit"])) {
                    $row_debiti = cleanNum($row["debit"]);
                    $row_diffi = cleanNum($row["diff"]);
                }

                $debit_icon_i = '';
                if (isset($row["follow_money_i"]) && $row["follow_money_i"] > 0) {
                    $row_debiti = cleanNum($row_debiti) - cleanNum($row["follow_money_i"]);
                    $row_diffi = cleanNum($row["compensated"]) - cleanNum($row_debiti);
                    $debit_icon_i = ' <iconify-icon icon="fa6-solid:hand-holding-dollar" style="color: #f2a33c; font-size: 15px;" title="แบ่งจ่ายไปแล้ว ' . formatMoney($row["follow_money_i"], 2) . '"></iconify-icon>';
                }

                $dup_badge_i = "";
                $dup_key_i = encrypt_data($row["cidi"]).'_'.$row["dchdate"];
                if(isset($dup_ipd_map[$dup_key_i]) && $dup_ipd_map[$dup_key_i] > 1) {
                    $dup_badge_i = ' <span class="badge bg-danger" style="cursor:pointer; font-size: 10px; text-transform: capitalize; vertical-align: text-bottom;" onclick="viewDuplicateVisits(\''.encrypt_data($row["cidi"]).'\', \''.$row["dchdate"].'\')">'.$dup_ipd_map[$dup_key_i].' visit</span>';
                }

                $item_badge_i = (isset($row["item_count"]) && $row["item_count"] > 1) ? ' <span class="badge bg-secondary" style="font-size: 10px; vertical-align: text-bottom;" title="รวม ' . $row["item_count"] . ' รายการตาม Statement">' . $row["item_count"] . ' รายการ</span>' : '';

                $mobile_display_i = !empty($row["stm_bill"]) ? ($row["stm_bill"] . (!empty($row["stm_billdate"]) ? '-' . $row["stm_billdate"] : '')) : $row["mobilei"];
                $settle_badge_i = "";
                if (empty($mobile_display_i) || $mobile_display_i === '-') {
                    if (!empty($row["billi"]) && $row["billi"] !== '-') {
                        $mobile_display_i = $row["billi"];
                        $settle_badge_i = ' <span class="badge bg-success" style="font-size:10px;">ตัดหนี้แล้ว</span>';
                    }
                } elseif (!empty($mobile_display_i) && $mobile_display_i !== '-') {
                    $settle_badge_i = ' <span class="badge bg-success" style="font-size:10px;">ตัดหนี้แล้ว</span>';
                }

                echo'<tr>
                  <td style="color: #212121; text-align: center;">'.$i.'</td>
                  <td style="color: #212121; text-align: center;">'.$mobile_display_i.$settle_badge_i.'</td>
                  <td style="color: #212121; text-align: center;">'.$row["yearbudget"].'</td>
                  <td style="color: #212121; text-align: center;">'.$row["rep"].'</td>
                  <td style="color: #212121; text-align: center;">'.$row["an"].'</td>
                  <td style="color: #212121; text-align: center;">'.decrypt_data($row["cidi"]).'</td>
                  <td style="color: #212121;">'.$row["ptnamei"].$dup_badge_i.$item_badge_i.'</td>
                  <td style="color: #212121;">'.$row["accountname"].'</td>
                  <td style="color: #212121; text-align: center;">'.$row["dchdate"].'</td>
                  <td style="color: blue; text-align: right;">'.formatMoney($row_debiti, 2).$debit_icon_i.'</td>
                  <td style="color: green; text-align: right;">'.formatMoney($row["compensated"], 2).'</td>
                  <td style="color: #ff6d07; text-align: right;">'.formatMoney($row_diffi, 2).'</td>
                </tr>';

            $diffi = $diffi + cleanNum($row_diffi);
            $debiti = $debiti + cleanNum($row_debiti);

            }

            $compensated = $compensated + cleanNum($row["compensated"]);
            $i++;

            }

            echo '<tr class="spacer-row"><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>';
            echo '</tbody>';

            $total_debit = $debit + $debiti;
            $total_diff = $diff + $diffi;

            echo '<tfoot>
              <tr class="summary-total-row">
                <td style="text-align:center;font-weight: bold;" colspan="9">รวม</td>
                <td style="text-align: right;font-weight: bold;" id="o1">'.formatMoney($total_debit, 2).'</td>
                <td style="text-align: right;font-weight: bold;" id="o2">'.formatMoney($compensated, 2).'</td>
                <td style="text-align: right;font-weight: bold;" id="o3">'.formatMoney($total_diff, 2).'</td>
              </tr>
            </tfoot>';

          } else {
            echo '</tbody>';
          }

          echo '</table>';
    }









if (isset($_POST['ckdgetovlookup'])) {
    $ckdgetovlookup = $_POST['ckdgetovlookup'];

    if (strpos($ckdgetovlookup, 'COCD') !== false) {
        // กรณีเป็นโค้ดแบบ 11072_COCDSTM_20250301

        $sql = "SELECT ofc.namepat, ofc.stm_doc, ofc.vn, SUM(ofc.amount) AS compensated,ofc.dttran
                FROM imr_tb_seamless_dckd_ofc ofc
                WHERE ofc.stm_doc = '$ckdgetovlookup'
                GROUP BY ofc.namepat,ofc.vn
                ORDER BY ofc.namepat ASC";

        $result = mysqli_query($conn, $sql);

    echo '<table class="table table-striped table-bordered">
                <thead>
                  <tr>
                    <th>ลำดับ</th>
                    <th>เลขที่ใบเสร็จ</th>
                    <th>เลขหนังสือ</th>
                    <th>VN</th>
                    <th>HN</th>
                    <th>ชื่อ-สกุล</th>
                    <th>สิทธิการเงิน</th>
                    <th>วันที่</th>
                    <th>ลูกหนี้สิทธิ</th>
                    <th>เงินชดเชย</th>
                    <th>ส่วนต่าง</th>
                  </tr>
                </thead>
                <tbody>';

        if ($result && mysqli_num_rows($result) > 0) {
            // ดึง vn ทั้งหมดมาเช็คซ้ำรอบเดียว
            $vns = [];
            while ($row = mysqli_fetch_assoc($result)) {
    if (isset($row['cid'])) $row['cid'] = decrypt_data($row['cid']);
    if (isset($row['tel'])) $row['tel'] = decrypt_data($row['tel']);
                $vns[] = "'" . mysqli_real_escape_string($conn, $row["vn"]) . "'";
            }
            $dup_map = [];
            if(!empty($vns)) {
                $vns_str = implode(',', $vns);
                $q_cid = "SELECT cid, vstdate FROM imr_tb_debtor_rights_opd WHERE vn IN ($vns_str) AND cid IS NOT NULL AND cid != ''";
                $r_cid = mysqli_query($conn, $q_cid);
                $checks = [];
                if($r_cid) {
                    while ($d = mysqli_fetch_assoc($r_cid)) {
    if (isset($d['tel'])) $d['tel'] = decrypt_data($d['tel']);
                        $checks[] = "('" . mysqli_real_escape_string($conn, $d['cid']) . "','" . mysqli_real_escape_string($conn, $d['vstdate']) . "')";
                    }
                }
                if(!empty($checks)) {
                    $checks_str = implode(",", array_unique($checks));
                    $q_dup = "SELECT cid, vstdate, COUNT(vn) as cnt FROM imr_tb_debtor_rights_opd WHERE (cid, vstdate) IN ($checks_str) GROUP BY cid, vstdate HAVING COUNT(vn) > 1";
                    $r_dup = mysqli_query($conn, $q_dup);
                    if($r_dup) {
                        while ($d2 = mysqli_fetch_assoc($r_dup)) {
    if (isset($d2['tel'])) $d2['tel'] = decrypt_data($d2['tel']);
                            $dup_map[$d2['cid'].'_'.$d2['vstdate']] = $d2['cnt'];
                        }
                    }
                }
            }
            // รีเซ็ต pointer กลับไปเริ่มใหม่
            mysqli_data_seek($result, 0);

            // output data of each row
            $i = 1;
            $compensated = 0;
            $diff = 0;
            $debit = 0;
            $last_hn = ''; // เก็บค่า hn ก่อนหน้าเพื่อใช้ในการสลับสี
            $current_color = ''; // เก็บค่าสีพื้นหลังปัจจุบัน

            while ($row = mysqli_fetch_assoc($result)) {
    if (isset($row['cid'])) $row['cid'] = decrypt_data($row['cid']);
    if (isset($row['tel'])) $row['tel'] = decrypt_data($row['tel']);
                $vn = $row["vn"];
                $compensated1 = $row["compensated"];

                $dt = new DateTime($row["dttran"]);
                $dttran = $dt->format('d/m/') . ($dt->format('Y') + 543);

                $sql1 = "SELECT o.hn, o.ptname, o.clinic, o.debit, o.follow_money, o.mobile, o.bill, o.billdate, o.accountname, o.cid, o.vstdate
                        FROM imr_tb_debtor_rights_opd o WHERE vn ='$vn'";

                $result1 = mysqli_query($conn, $sql1);

                if ($result1 && mysqli_num_rows($result1) > 0) {
                    while ($row1 = mysqli_fetch_assoc($result1)) {
    if (isset($row1['cid'])) $row1['cid'] = decrypt_data($row1['cid']);
    if (isset($row1['tel'])) $row1['tel'] = decrypt_data($row1['tel']);
                        $diff1 = cleanNum($compensated1) - cleanNum($row1["debit"]);

                        // ตรวจสอบว่าค่า hn เปลี่ยนแปลงหรือไม่
                        if ($row["namepat"] != $last_hn) {
                            // สลับสีพื้นหลังเมื่อค่า hn เปลี่ยนแปลง
                            $current_color = ($current_color == '#07761e') ? '#0000ff' : '#07761e';
                            $last_hn = $row["namepat"]; // อัพเดตค่า hn
                        }

                        $is_already_settled = false;
                        if (!empty($row1["bill"]) && $row1["bill"] !== '-') {
                            $is_already_settled = true;
                        } elseif (!empty($row1["mobile"]) && $row1["mobile"] !== '-') {
                            $is_already_settled = true;
                        } elseif (cleanNum($row1["debit"]) > 0 && cleanNum($row1["follow_money"]) >= cleanNum($row1["debit"])) {
                            $is_already_settled = true;
                        }

                        $debit_icon = '';
                        if (isset($row1["follow_money"]) && $row1["follow_money"] > 0) {
                            $row1["debit"] = cleanNum($row1["debit"]) - cleanNum($row1["follow_money"]); // ลูกหนี้สิทธิที่เหลือ
                            $diff1 = cleanNum($compensated1) - cleanNum($row1["debit"]); // คำนวณส่วนต่างใหม่
                            $debit_icon = ' <iconify-icon icon="fa6-solid:hand-holding-dollar" style="color: #f2a33c; font-size: 15px;" title="แบ่งจ่ายไปแล้ว ' . formatMoney($row1["follow_money"], 2) . '"></iconify-icon>';
                        }

                        $disp_bill = '-';
                        if (!empty($row1["mobile"]) && $row1["mobile"] !== '-') {
                            $disp_bill = $row1["mobile"];
                        } elseif (!empty($row1["bill"]) && $row1["bill"] !== '-') {
                            $disp_bill = $row1["bill"] . (!empty($row1["billdate"]) ? '-' . $row1["billdate"] : '');
                        }

                        $settle_badge = '';
                        if ($is_already_settled) {
                            $settle_badge = ' <span class="badge bg-success" style="font-size: 10px; vertical-align: middle;" title="ตัดหนี้ไปแล้ว">ตัดหนี้แล้ว</span>';
                        }

                        $dup_badge_ckd1 = "";
                        $dup_key = encrypt_data($row1["cid"]).'_'.$row1["vstdate"];
                        if(isset($dup_map[$dup_key]) && $dup_map[$dup_key] > 1) {
                            $dup_badge_ckd1 = ' <span class="badge bg-danger" style="cursor:pointer; font-size: 10px; text-transform: capitalize; vertical-align: text-bottom;" onclick="viewDuplicateVisits(\''.$row1["cid"].'\', \''.$row1["vstdate"].'\')">'.$dup_map[$dup_key].' visit</span>';
                        }

                        echo '<tr>
                                <td style="color: ' . $current_color . '; text-align: center;">' . $i . '</td>
                                <td style="color: ' . $current_color . '; text-align: center;">' . $disp_bill . '</td>
                                <td style="color: ' . $current_color . '; text-align: center;">' . $row["stm_doc"] . '</td>
                                <td style="color: ' . $current_color . '; text-align: center;">' . $vn . '</td>
                                <td style="color: ' . $current_color . '; text-align: center;">' . $row1["hn"] . '</td>
                                <td style="color: ' . $current_color . ';">' . $row["namepat"] . $settle_badge . $dup_badge_ckd1 . '</td>
                                <td style="color: ' . $current_color . ';">' . $row1["accountname"] . '</td>
                                <td style="color: ' . $current_color . '; text-align: center;">' . $dttran . '</td>
                                <td style="color: ' . $current_color . '; text-align: right;">' . formatMoney($row1["debit"], 2) . $debit_icon . '</td>
                                <td style="color: ' . $current_color . '; text-align: right;">' . formatMoney($compensated1, 2) . '</td>
                                <td style="color: ' . $current_color . '; text-align: right;">' . formatMoney($diff1, 2) . '</td>
                              </tr>';

                        $diff = $diff + $diff1;
                        $debit = $debit + cleanNum($row1["debit"]);
                        $compensated = $compensated + cleanNum($row["compensated"]);
                    }
                }
                $i++;
            }

            echo '<tr class="spacer-row"><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>';
            echo '</tbody>';
            echo '<tfoot>
                    <tr class="summary-total-row">
                      <td style="text-align:center;font-weight: bold;" colspan="8">รวม</td>
                      <td style="text-align: right;font-weight: bold;" id="o1">' . formatMoney($debit, 2) . '</td>
                      <td style="text-align: right;font-weight: bold;" id="o2">' . formatMoney($compensated, 2) . '</td>
                      <td style="text-align: right;font-weight: bold;" id="o3">' . formatMoney($diff, 2) . '</td>
                    </tr>
                  </tfoot>';
        } else {
            echo '</tbody>';
        }

        echo '</table>';



    } else {
        // กรณีเป็นโค้ดธรรมดา เช่น DCKD6707020007

        $sql = "SELECT dc.ptname, dc.rep, dc.vn, SUM(dc.compensated) AS compensated,dc.admdate
                FROM imr_tb_seamless_dckd dc
                WHERE dc.rep = '$ckdgetovlookup'
                GROUP BY dc.ptname,dc.vn
                ORDER BY dc.ptname,dc.admdate ASC";

        $result = mysqli_query($conn, $sql);

    echo '<table class="table table-striped table-bordered">
                <thead>
                  <tr>
                    <th>ลำดับ</th>
                    <th>เลขที่ใบเสร็จ</th>
                    <th>เลขหนังสือ</th>
                    <th>VN</th>
                    <th>HN</th>
                    <th>ชื่อ-สกุล</th>
                    <th>สิทธิการเงิน</th>
                    <th>วันที่</th>
                    <th>ลูกหนี้สิทธิ</th>
                    <th>เงินชดเชย</th>
                    <th>ส่วนต่าง</th>
                  </tr>
                </thead>
                <tbody>';

        if ($result && mysqli_num_rows($result) > 0) {
            // ดึง vn ทั้งหมดมาเช็คซ้ำรอบเดียว
            $vns = [];
            while ($row = mysqli_fetch_assoc($result)) {
    if (isset($row['cid'])) $row['cid'] = decrypt_data($row['cid']);
    if (isset($row['tel'])) $row['tel'] = decrypt_data($row['tel']);
                $vns[] = "'" . mysqli_real_escape_string($conn, $row["vn"]) . "'";
            }
            $dup_map = [];
            if(!empty($vns)) {
                $vns_str = implode(',', $vns);
                $q_cid = "SELECT cid, vstdate FROM imr_tb_debtor_rights_opd WHERE vn IN ($vns_str) AND cid IS NOT NULL AND cid != ''";
                $r_cid = mysqli_query($conn, $q_cid);
                $checks = [];
                if($r_cid) {
                    while ($d = mysqli_fetch_assoc($r_cid)) {
    if (isset($d['tel'])) $d['tel'] = decrypt_data($d['tel']);
                        $checks[] = "('" . mysqli_real_escape_string($conn, $d['cid']) . "','" . mysqli_real_escape_string($conn, $d['vstdate']) . "')";
                    }
                }
                if(!empty($checks)) {
                    $checks_str = implode(",", array_unique($checks));
                    $q_dup = "SELECT cid, vstdate, COUNT(vn) as cnt FROM imr_tb_debtor_rights_opd WHERE (cid, vstdate) IN ($checks_str) GROUP BY cid, vstdate HAVING COUNT(vn) > 1";
                    $r_dup = mysqli_query($conn, $q_dup);
                    if($r_dup) {
                        while ($d2 = mysqli_fetch_assoc($r_dup)) {
    if (isset($d2['tel'])) $d2['tel'] = decrypt_data($d2['tel']);
                            $dup_map[$d2['cid'].'_'.$d2['vstdate']] = $d2['cnt'];
                        }
                    }
                }
            }
            // รีเซ็ต pointer กลับไปเริ่มใหม่
            mysqli_data_seek($result, 0);

            // output data of each row
            $i = 1;
            $compensated = 0;
            $diff = 0;
            $debit = 0;
            $last_hn = ''; // เก็บค่า hn ก่อนหน้าเพื่อใช้ในการสลับสี
            $current_color = ''; // เก็บค่าสีพื้นหลังปัจจุบัน

            while ($row = mysqli_fetch_assoc($result)) {
    if (isset($row['cid'])) $row['cid'] = decrypt_data($row['cid']);
    if (isset($row['tel'])) $row['tel'] = decrypt_data($row['tel']);
                $vn = $row["vn"];
                $compensated1 = $row["compensated"];

                $sql1 = "SELECT o.hn, o.ptname, o.clinic, o.debit, o.follow_money, o.mobile, o.bill, o.billdate, o.accountname, o.cid, o.vstdate
                        FROM imr_tb_debtor_rights_opd o WHERE vn ='$vn'";

                $result1 = mysqli_query($conn, $sql1);

                if ($result1 && mysqli_num_rows($result1) > 0) {
                    while ($row1 = mysqli_fetch_assoc($result1)) {
    if (isset($row1['cid'])) $row1['cid'] = decrypt_data($row1['cid']);
    if (isset($row1['tel'])) $row1['tel'] = decrypt_data($row1['tel']);
                        $diff1 = cleanNum($compensated1) - cleanNum($row1["debit"]);

                        // ตรวจสอบว่าค่า hn เปลี่ยนแปลงหรือไม่
                        if ($row["ptname"] != $last_hn) {
                            // สลับสีพื้นหลังเมื่อค่า hn เปลี่ยนแปลง
                            $current_color = ($current_color == '#07761e') ? '#0000ff' : '#07761e';
                            $last_hn = $row["ptname"]; // อัพเดตค่า hn
                        }

                        $is_already_settled = false;
                        if (!empty($row1["bill"]) && $row1["bill"] !== '-') {
                            $is_already_settled = true;
                        } elseif (!empty($row1["mobile"]) && $row1["mobile"] !== '-') {
                            $is_already_settled = true;
                        } elseif (cleanNum($row1["debit"]) > 0 && cleanNum($row1["follow_money"]) >= cleanNum($row1["debit"])) {
                            $is_already_settled = true;
                        }

                        $debit_icon = '';
                        if (isset($row1["follow_money"]) && $row1["follow_money"] > 0) {
                            $row1["debit"] = cleanNum($row1["debit"]) - cleanNum($row1["follow_money"]); // ลูกหนี้สิทธิที่เหลือ
                            $diff1 = cleanNum($compensated1) - cleanNum($row1["debit"]); // คำนวณส่วนต่างใหม่
                            $debit_icon = ' <iconify-icon icon="fa6-solid:hand-holding-dollar" style="color: #f2a33c; font-size: 15px;" title="แบ่งจ่ายไปแล้ว ' . formatMoney($row1["follow_money"], 2) . '"></iconify-icon>';
                        }

                        $disp_bill = '-';
                        if (!empty($row1["mobile"]) && $row1["mobile"] !== '-') {
                            $disp_bill = $row1["mobile"];
                        } elseif (!empty($row1["bill"]) && $row1["bill"] !== '-') {
                            $disp_bill = $row1["bill"] . (!empty($row1["billdate"]) ? '-' . $row1["billdate"] : '');
                        }

                        $settle_badge = '';
                        if ($is_already_settled) {
                            $settle_badge = ' <span class="badge bg-success" style="font-size: 10px; vertical-align: middle;" title="ตัดหนี้ไปแล้ว">ตัดหนี้แล้ว</span>';
                        }

                        $dup_badge_ckd2 = "";
                        $dup_key = encrypt_data($row1["cid"]).'_'.$row1["vstdate"];
                        if(isset($dup_map[$dup_key]) && $dup_map[$dup_key] > 1) {
                            $dup_badge_ckd2 = ' <span class="badge bg-danger" style="cursor:pointer; font-size: 10px; text-transform: capitalize; vertical-align: text-bottom;" onclick="viewDuplicateVisits(\''.$row1["cid"].'\', \''.$row1["vstdate"].'\')">'.$dup_map[$dup_key].' visit</span>';
                        }

                        echo '<tr>
                                <td style="color: ' . $current_color . '; text-align: center;">' . $i . '</td>
                                <td style="color: ' . $current_color . '; text-align: center;">' . $disp_bill . '</td>
                                <td style="color: ' . $current_color . '; text-align: center;">' . $row["rep"] . '</td>
                                <td style="color: ' . $current_color . '; text-align: center;">' . $vn . '</td>
                                <td style="color: ' . $current_color . '; text-align: center;">' . $row1["hn"] . '</td>
                                <td style="color: ' . $current_color . ';">' . $row["ptname"] . $settle_badge . $dup_badge_ckd2 . '</td>
                                <td style="color: ' . $current_color . ';">' . $row1["accountname"] . '</td>
                                <td style="color: ' . $current_color . '; text-align: center;">' . $row["admdate"] . '</td>
                                <td style="color: ' . $current_color . '; text-align: right;">' . formatMoney($row1["debit"], 2) . $debit_icon . '</td>
                                <td style="color: ' . $current_color . '; text-align: right;">' . formatMoney($compensated1, 2) . '</td>
                                <td style="color: ' . $current_color . '; text-align: right;">' . formatMoney($diff1, 2) . '</td>
                              </tr>';

                        $diff = $diff + $diff1;
                        $debit = $debit + cleanNum($row1["debit"]);
                        $compensated = $compensated + cleanNum($row["compensated"]);
                    }
                }
                $i++;
            }

            echo '<tr class="spacer-row"><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>';
            echo '</tbody>';
            echo '<tfoot>
                    <tr class="summary-total-row">
                      <td style="text-align:center;font-weight: bold;" colspan="8">รวม</td>
                      <td style="text-align: right;font-weight: bold;" id="o1">' . formatMoney($debit, 2) . '</td>
                      <td style="text-align: right;font-weight: bold;" id="o2">' . formatMoney($compensated, 2) . '</td>
                      <td style="text-align: right;font-weight: bold;" id="o3">' . formatMoney($diff, 2) . '</td>
                    </tr>
                  </tfoot>';
        } else {
            echo '</tbody>';
        }

        echo '</table>';
    }
}


// --- ส่วนที่ 1: ดึงใบเสร็จเดิมมาแสดงใน Dropdown ---
if (isset($_POST['action_get_old_receipt'])) {
    $rep = mysqli_real_escape_string($conn, $_POST['action_get_old_receipt']);
    $accountcode = isset($_POST['accountcode']) ? mysqli_real_escape_string($conn, trim($_POST['accountcode'])) : '';
    $acc_filter = !empty($accountcode) ? " AND stm.accountcode = '$accountcode' " : "";

    // ดึงข้อมูล mobile (ที่เก็บเลขใบเสร็จ) หรือ stm.bill
    $sql = "SELECT DISTINCT mobile FROM imr_tb_debtor_rights_opd
            JOIN imr_tb_check_invoice stm ON stm.vn = imr_tb_debtor_rights_opd.vn
            WHERE stm.rep = '$rep' $acc_filter AND mobile IS NOT NULL AND mobile != '-' AND mobile != ''
            UNION
            SELECT DISTINCT mobile FROM imr_tb_debtor_rights_ipd
            JOIN imr_tb_check_invoice stm ON stm.vn = imr_tb_debtor_rights_ipd.an
            WHERE stm.rep = '$rep' $acc_filter AND mobile IS NOT NULL AND mobile != '-' AND mobile != ''
            UNION
            SELECT DISTINCT CONCAT(stm.bill, IF(stm.billdate != '', CONCAT('-', stm.billdate), '')) as mobile
            FROM imr_tb_check_invoice stm
            WHERE stm.rep = '$rep' $acc_filter AND stm.bill IS NOT NULL AND stm.bill != ''";

    $result = mysqli_query($conn, $sql);

    echo '<option value="">-- เป็นการบันทึกใหม่ (ไม่มีใบเสร็จเดิม) --</option>';
    while ($row = mysqli_fetch_assoc($result)) {
        if (isset($row['cid'])) $row['cid'] = decrypt_data($row['cid']);
        if (isset($row['tel'])) $row['tel'] = decrypt_data($row['tel']);
        $val = $row['mobile'];
        echo '<option value="'.$val.'">แก้ไขรายการ: '.$val.'</option>';
    }
    exit;
}


// --- ส่วนที่ 2: บันทึกข้อมูล (แก้ไขให้รองรับการ Edit และแยกผังแม่/ผังลูก) ---
if (isset($_POST['reptact'])) {

    $reptact = mysqli_real_escape_string($conn, $_POST['reptact']);
    $payment = mysqli_real_escape_string($conn, $_POST['payment']);
    $paymentdate = mysqli_real_escape_string($conn, $_POST['paymentdate']);
    $old_payment = mysqli_real_escape_string($conn, $_POST['old_payment']); // รับค่าใบเสร็จเดิม
    $accountcode_act = isset($_POST['accountcode_act']) ? mysqli_real_escape_string($conn, trim($_POST['accountcode_act'])) : '';

    $textpay = $payment . "-" . $paymentdate;

    // สร้างเงื่อนไข WHERE: ถ้าเลือกใบเสร็จเดิม ให้แก้เฉพาะอันนั้น, ถ้าไม่เลือก ให้แก้พวกที่ยังไม่มีเลขใบเสร็จ (ทั้ง mobile และ bill)
    $where_condition = "";
    if ($old_payment != "") {
        // กรณีแก้ไข: แก้เฉพาะแถวที่มีเลขใบเสร็จเดิมตรงกัน
        $where_condition = " AND mobile = '$old_payment' ";
    } else {
        // กรณีใหม่: ป้องกันการตัดหนี้ซ้ำเด็ดขาด โดยตรวจเช็คทั้ง mobile และ bill จากการตัดรายตัว
        $where_condition = " AND (mobile = '-' OR mobile = '' OR mobile IS NULL) AND (bill = '' OR bill IS NULL OR bill = '-') ";
    }

    $acc_condition = "";
    if (!empty($accountcode_act)) {
        $acc_condition = " AND stm.accountcode = '$accountcode_act' ";
    }

    // ดึง VN/AN ที่เกี่ยวข้องกับ REP นี้ พร้อมสถานะการตัดหนี้
    $sql = "SELECT stm.vn, stm.paidtype, stm.accountcode as stm_accountcode, o.accountcode as opd_accountcode, i.an, i.accountcode as ipd_accountcode
            FROM imr_tb_check_invoice stm
            LEFT JOIN imr_tb_debtor_rights_opd o ON o.vn = stm.vn
            LEFT JOIN imr_tb_debtor_rights_ipd i ON i.an = stm.vn
            WHERE stm.rep = '$reptact' $acc_condition";

    $result = mysqli_query($conn, $sql);
    $success_count = 0;

    if ($result && mysqli_num_rows($result) > 0) {
        $affected_rehab_targets = [];
        while ($row = mysqli_fetch_assoc($result)) {
            if (isset($row['cid'])) $row['cid'] = decrypt_data($row['cid']);
            if (isset($row['tel'])) $row['tel'] = decrypt_data($row['tel']);
            $vn = $row["vn"] ?? '';
            $an = $row["an"] ?? '';
            $paidtype = $row["paidtype"] ?? '';
            $stmAcc = $row["stm_accountcode"] ?? '';
            $opdAcc = $row["opd_accountcode"] ?? '';
            $ipdAcc = $row["ipd_accountcode"] ?? '';

            if ($vn != '') {
                $affected_rehab_targets[] = $vn;

                // 1. Financial Safety Lock: รายการที่ตัดในผังหลักไปแล้ว ห้ามตัดลูกหนี้ซ้ำใน imr_tb_debtor_rights_opd
                if ($paidtype === 'ALREADY_BILLED_PARENT') {
                    continue;
                }

                // 2. ตัดลูกหนี้กรณี CR (READY_CR หรือบัญชี 1102050101.216 หรือเคสที่ผังหลักเป็น 1102050101.203 ซึ่งตัดรายตัวเท่านั้น)
                if ($paidtype === 'READY_CR' || strpos($stmAcc, '1102050101.216') !== false || strpos($opdAcc, '1102050101.203') !== false || strpos($stmAcc, '1102050101.203') !== false) {
                    mysqli_query($conn, "UPDATE imr_tb_debtor_cr_breakdown 
                                         SET bill = '$payment', billdate = '$paymentdate', settle_status = 'SETTLED' 
                                         WHERE visit_type = 'OPD' AND vn = '$vn'");

                    // ถ้าเป็นลูกหนี้ตรงของ 1102050101.216 ใน imr_tb_debtor_rights_opd หรือยอดคงเหลือทั่วไปหมดแล้ว (ยกเว้น 1102050101.203 ห้ามแตะตารางหลักเด็ดขาด)
                    if (strpos($opdAcc, '1102050101.203') === false) {
                        $q_bd = mysqli_query($conn, "SELECT MAX(general_remain_amount) as max_remain FROM imr_tb_debtor_cr_breakdown WHERE visit_type = 'OPD' AND vn = '$vn'");
                        $r_bd = ($q_bd && mysqli_num_rows($q_bd) > 0) ? mysqli_fetch_assoc($q_bd) : null;
                        if (strpos($opdAcc, '1102050101.216') !== false || floatval($r_bd['max_remain'] ?? 0) <= 0.01) {
                            mysqli_query($conn, "UPDATE imr_tb_debtor_rights_opd 
                                                 SET bill = '$payment', billdate = '$paymentdate', mobile = '$textpay' 
                                                 WHERE vn = '$vn' AND accountcode != '1102050101.203' AND (accountcode LIKE '%1102050101.216%' OR debit <= 0) $where_condition");
                        }
                    }
                } else {
                    // 3. กรณี OPD ทั่วไป: อัปเดตผังแม่ (ห้ามเขียนทับ 1102050101.203 ซึ่งตัดหนี้รายตัวเท่านั้น)
                    $sql1 = "UPDATE imr_tb_debtor_rights_opd SET mobile = '$textpay', bill = '$payment', billdate = '$paymentdate' WHERE vn='$vn' AND accountcode != '1102050101.203' $where_condition";
                    mysqli_query($conn, $sql1);

                    // ซิงค์ใบเสร็จไปยังผังลูก CR breakdown ของ OPD visit นี้ที่มีการชดเชยด้วย
                    mysqli_query($conn, "UPDATE imr_tb_debtor_cr_breakdown 
                                         SET bill = '$payment', billdate = '$paymentdate', settle_status = 'SETTLED' 
                                         WHERE visit_type = 'OPD' AND vn = '$vn' AND compensated > 0");
                }
            }

            if ($an != '') {
                $affected_rehab_targets[] = $an;
                
                // ตรวจสอบว่าเป็นรายการ IPD CR (.217) หรือไม่
                if ($paidtype === 'READY_CR' || strpos($stmAcc, '1102050101.217') !== false || (!empty($accountcode_act) && strpos($accountcode_act, '1102050101.217') !== false)) {
                    // 1. อัปเดตตาราง IPD CR Breakdown
                    mysqli_query($conn, "UPDATE imr_tb_debtor_cr_breakdown 
                                         SET bill = '$payment', billdate = '$paymentdate', settle_status = 'SETTLED' 
                                         WHERE visit_type = 'IPD' AND vn = '$an'");

                    // 2. ถ้ามีลูกหนี้ตรงใน imr_tb_debtor_rights_ipd ที่เป็น .217 ให้อัปเดต
                    if (strpos($ipdAcc, '1102050101.217') !== false) {
                        mysqli_query($conn, "UPDATE imr_tb_debtor_rights_ipd 
                                             SET bill = '$payment', billdate = '$paymentdate', mobile = '$textpay' 
                                             WHERE an = '$an' AND accountcode LIKE '%1102050101.217%' $where_condition");
                    }
                } else {
                    // กรณี IPD ผังแม่ / ทั่วไป: อัปเดตผังแม่ ไม่ตั้ง discount_money = 'appeal' ในการแนบปกติ
                    $sql2 = "UPDATE imr_tb_debtor_rights_ipd SET mobile = '$textpay', bill = '$payment', billdate = '$paymentdate' WHERE an='$an' $where_condition";
                    mysqli_query($conn, $sql2);

                    // ซิงค์ใบเสร็จไปยังผังลูก CR breakdown ของ visit นี้ที่มีการชดเชยด้วย
                    mysqli_query($conn, "UPDATE imr_tb_debtor_cr_breakdown 
                                         SET bill = '$payment', billdate = '$paymentdate', settle_status = 'SETTLED' 
                                         WHERE visit_type = 'IPD' AND vn = '$an' AND compensated > 0");
                }
            }
        }

        // อัพเดทเลขที่ใบเสร็จและวันที่ใน imr_tb_check_invoice สำหรับทุกรายการใน REP นี้ (เพราะใบเสร็จออกให้ทั้ง statement)
        $acc_condition_inv = !empty($accountcode_act) ? " AND accountcode = '$accountcode_act' " : "";
        mysqli_query($conn, "UPDATE imr_tb_check_invoice SET bill = '$payment', billdate = '$paymentdate' WHERE rep = '$reptact' $acc_condition_inv");

        // ซิงค์ใบเสร็จเข้า imr_tb_debtor_cr_breakdown และแถวผังลูก CR (.217) ใน imr_tb_check_invoice ของ REP เดียวกันให้ตรงกัน 100%
        if (!empty($affected_rehab_targets)) {
            $clean_targets = array_filter(array_unique($affected_rehab_targets));
            if (!empty($clean_targets)) {
                $in_targets = "'" . implode("','", array_map(function($v) use ($conn) { return mysqli_real_escape_string($conn, $v); }, $clean_targets)) . "'";
                mysqli_query($conn, "UPDATE imr_tb_debtor_cr_breakdown 
                                     SET bill = '$payment', billdate = '$paymentdate', settle_status = 'SETTLED' 
                                     WHERE vn IN ($in_targets)");
                // ป้องกันแถวผังลูก .217 ใน imr_tb_check_invoice ของ REP เดียวกันค้าง bill = NULL เมื่อตัดหนี้ผังแม่ .202
                mysqli_query($conn, "UPDATE imr_tb_check_invoice
                                     SET bill = '$payment', billdate = '$paymentdate'
                                     WHERE rep = '$reptact' AND vn IN ($in_targets)
                                       AND accountcode = '1102050101.217'
                                       AND (bill IS NULL OR bill = '')");
            }
        }

        // Real-Time Plugin Hook: ซิงค์การตัดลูกหนี้เข้าตารางติดตามอุปกรณ์ทันที
        if (function_exists('rehab_hook_sync_vns') && !empty($affected_rehab_targets)) {
            rehab_hook_sync_vns($conn, $affected_rehab_targets, 'AUTO');
        }

        // redirect กลับไป
        header('Location: VlookUP.php');
    } else {
        echo "ไม่พบข้อมูลรายการ REP นี้";
    }
}



// --- ส่วนที่ 3: ดึงใบเสร็จเดิมมาแสดง (สำหรับ CKD) ---
if (isset($_POST['action_get_old_receipt_ckd'])) {
    $rep = mysqli_real_escape_string($conn, $_POST['action_get_old_receipt_ckd']);
    $sql = "";

    // เช็คประเภท REP ว่าเป็น OFC (COCD) หรือ ปกติ
    if (strpos($rep, 'COCD') !== false) {
        // กรณี OFC
        $sql = "SELECT DISTINCT o.mobile
                FROM imr_tb_seamless_dckd_ofc ofc
                LEFT JOIN imr_tb_debtor_rights_opd o ON o.vn = ofc.vn
                WHERE ofc.stm_doc = '$rep' AND o.mobile IS NOT NULL AND o.mobile != '-' AND o.mobile != ''";
    } else {
        // กรณีปกติ (UCS, SSS, LGO)
        $sql = "SELECT DISTINCT o.mobile
                FROM imr_tb_seamless_dckd dc
                LEFT JOIN imr_tb_debtor_rights_opd o ON o.vn = dc.vn
                WHERE dc.rep = '$rep' AND o.mobile IS NOT NULL AND o.mobile != '-' AND o.mobile != ''";
    }

    $result = mysqli_query($conn, $sql);

    echo '<option value="">-- เป็นการบันทึกใหม่ (ไม่มีใบเสร็จเดิม) --</option>';
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
    if (isset($row['cid'])) $row['cid'] = decrypt_data($row['cid']);
    if (isset($row['tel'])) $row['tel'] = decrypt_data($row['tel']);
            $val = $row['mobile'];
            echo '<option value="'.$val.'">แก้ไขรายการ: '.$val.'</option>';
        }
    }
    exit;
}






// --- ส่วนที่ 4: บันทึกข้อมูล CKD (รองรับการแก้ไข) ---
if (isset($_POST['reptactckd'])) {

    $reptact = mysqli_real_escape_string($conn, $_POST['reptactckd']);
    $payment = mysqli_real_escape_string($conn, $_POST['paymentckd']);
    $paymentdate = mysqli_real_escape_string($conn, $_POST['paymentdateckd']);
    $old_payment = mysqli_real_escape_string($conn, $_POST['old_paymentckd']); // รับค่าใบเสร็จเดิม

    $textpay = $payment . "-" . $paymentdate;

    // สร้างเงื่อนไข WHERE สำหรับการ UPDATE
    $where_condition = "";
    if ($old_payment != "") {
        // กรณีแก้ไข: แก้เฉพาะ vn ที่มี mobile ตรงกับอันเก่า
        $where_condition = " AND mobile = '$old_payment' ";
    } else {
        // กรณีใหม่: แก้เฉพาะ vn ที่ยังไม่มีใบเสร็จ (ไม่เคยมี mobile และไม่เคยมี bill จากการตัดรายตัว)
        $where_condition = " AND (mobile = '-' OR mobile = '' OR mobile IS NULL) AND (bill = '' OR bill IS NULL OR bill = '-') ";
    }

    if (strpos($reptact, 'COCD') !== false) {
        // --- กรณี OFC ---
        $sql = "SELECT o.vn
                FROM imr_tb_seamless_dckd_ofc ofc
                LEFT JOIN imr_tb_debtor_rights_opd o ON o.vn = ofc.vn
                WHERE stm_doc = '$reptact' AND ofc.vn <> ''
                GROUP BY ofc.vn
                ORDER BY o.vstdate ASC";

        $result = mysqli_query($conn, $sql);
        if ($result && mysqli_num_rows($result) > 0) {
            $affected_ckd_targets = [];
            while ($row = mysqli_fetch_assoc($result)) {
    if (isset($row['cid'])) $row['cid'] = decrypt_data($row['cid']);
    if (isset($row['tel'])) $row['tel'] = decrypt_data($row['tel']);
                $vn = $row["vn"];
                if ($vn != '') $affected_ckd_targets[] = $vn;
                // เพิ่ม $where_condition ต่อท้าย (ห้ามเขียนทับ 1102050101.203 ซึ่งตัดหนี้รายตัวเท่านั้น)
                $sql1 = "UPDATE imr_tb_debtor_rights_opd SET mobile = '$textpay' WHERE vn='$vn' AND accountcode != '1102050101.203' $where_condition";
                mysqli_query($conn, $sql1);
            }
            if (function_exists('rehab_hook_sync_vns') && !empty($affected_ckd_targets)) {
                rehab_hook_sync_vns($conn, $affected_ckd_targets, 'OPD');
            }
            header('Location: VlookUP.php');
        } else {
             echo "ไม่พบข้อมูล VN สำหรับรายการนี้";
        }

    } else {
        // --- กรณีปกติ ---
        $sql = "SELECT o.vn
                FROM imr_tb_seamless_dckd dc
                LEFT JOIN imr_tb_debtor_rights_opd o ON o.vn = dc.vn
                WHERE rep = '$reptact' AND dc.vn <> ''
                GROUP BY dc.vn
                ORDER BY o.vstdate ASC";

        $result = mysqli_query($conn, $sql);
        if ($result && mysqli_num_rows($result) > 0) {
            $affected_ckd_targets = [];
            while ($row = mysqli_fetch_assoc($result)) {
    if (isset($row['cid'])) $row['cid'] = decrypt_data($row['cid']);
    if (isset($row['tel'])) $row['tel'] = decrypt_data($row['tel']);
                $vn = $row["vn"];
                if ($vn != '') $affected_ckd_targets[] = $vn;
                // เพิ่ม $where_condition ต่อท้าย (ห้ามเขียนทับ 1102050101.203 ซึ่งตัดหนี้รายตัวเท่านั้น)
                $sql1 = "UPDATE imr_tb_debtor_rights_opd SET mobile = '$textpay' WHERE vn='$vn' AND accountcode != '1102050101.203' $where_condition";
                mysqli_query($conn, $sql1);
            }
            // อัปเดตเลขที่ใบเสร็จลงในตาราง Statement DCKD ด้วย
            $update_dckd_cond = ($old_payment != "") ? "" : " AND (bill = '' OR bill IS NULL OR bill = '-')";
            mysqli_query($conn, "UPDATE imr_tb_seamless_dckd SET bill = '$payment', billdate = '$paymentdate' WHERE rep = '$reptact' $update_dckd_cond");

            if (function_exists('rehab_hook_sync_vns') && !empty($affected_ckd_targets)) {
                rehab_hook_sync_vns($conn, $affected_ckd_targets, 'OPD');
            }
            header('Location: VlookUP.php');
        } else {
            echo "ไม่พบข้อมูล VN สำหรับรายการนี้";
        }
    }
}







if(isset($_POST['actionopdlist'])){

    $actionopdlist = mysqli_real_escape_string($conn, $_POST['actionopdlist']);

    $target_vns_str = "''";
    $target_vns_11504_str = "''";
    $target_vns_14429_str = "''";
    $target_vns_23576_str = "''";
    $vn_q = mysqli_query($conn, "SELECT vn FROM imr_tb_debtor_rights_opd WHERE accountcode = '1102050101.203' AND monthtxt = '$actionopdlist'");
    if($vn_q && mysqli_num_rows($vn_q) > 0) {
        $vn_list = [];
        while ($v = mysqli_fetch_assoc($vn_q)) {
    if (isset($v['cid'])) $v['cid'] = decrypt_data($v['cid']);
    if (isset($v['tel'])) $v['tel'] = decrypt_data($v['tel']);
            $vn_list[] = "'" . mysqli_real_escape_string($conn2, $v['vn']) . "'";
        }
        $in_vns = implode(",", $vn_list);
        $hosp_q = mysqli_query($conn2, "SELECT vn, hospmain FROM ovst WHERE vn IN ($in_vns) AND hospmain IN ('11504', '14429', '23576')");
        if($hosp_q) {
            $target_vns = [];
            $vns_11504 = [];
            $vns_14429 = [];
            $vns_23576 = [];
            while ($h = mysqli_fetch_assoc($hosp_q)) {
    if (isset($h['cid'])) $h['cid'] = decrypt_data($h['cid']);
    if (isset($h['tel'])) $h['tel'] = decrypt_data($h['tel']);
                $target_vns[] = "'" . $h['vn'] . "'";
                if ($h['hospmain'] == '11504') $vns_11504[] = "'" . $h['vn'] . "'";
                elseif ($h['hospmain'] == '14429') $vns_14429[] = "'" . $h['vn'] . "'";
                elseif ($h['hospmain'] == '23576') $vns_23576[] = "'" . $h['vn'] . "'";
            }
            if(count($target_vns) > 0) $target_vns_str = implode(",", $target_vns);
            if(count($vns_11504) > 0) $target_vns_11504_str = implode(",", $vns_11504);
            if(count($vns_14429) > 0) $target_vns_14429_str = implode(",", $vns_14429);
            if(count($vns_23576) > 0) $target_vns_23576_str = implode(",", $vns_23576);
        }
    }

    // แก้ไข SQL: เปลี่ยนมาใช้ JOIN แบบมาตรฐาน เพื่อรองรับ MySQL เวอร์ชั่นเก่า
    $sql = "
        SELECT
            main.pttype_key,
            main.accountname,
            main.accountcode,
            main.visitall, main.visitdiff, main.incomeall, main.incomediff, main.incometotall, main.follow_money,
            main.sort_type,
            ordering.total_cvn AS max_group_visit
        FROM (
            SELECT
                -- 1. ทุกผังบัญชีถ้าเป็นเคสไต ให้พ่วง _KIDNEY ต่อท้ายรหัสผังบัญชีเพื่อแยกแถว
                CASE
                    WHEN (o.pttypename LIKE '%ฟอกไต%' OR o.pttypename LIKE '%ไต%') THEN CONCAT(o.accountcode, '_KIDNEY')
                    WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_11504_str)) THEN CONCAT(o.accountcode, '_HOSP_11504')
                    WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_14429_str)) THEN CONCAT(o.accountcode, '_HOSP_14429')
                    WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_23576_str)) THEN CONCAT(o.accountcode, '_HOSP_23576')
                    ELSE o.accountcode
                END AS pttype_key,

                -- 2. ดักเปลี่ยนชื่อสิทธิหลักแบบ Dynamic: เปลี่ยน 'ลูกหนี้ค่ารักษา' เป็น 'ผู้ป่วยไตวายเรื้อรัง'
                CASE
                    WHEN (o.pttypename LIKE '%ฟอกไต%' OR o.pttypename LIKE '%ไต%') THEN
                        REPLACE(o.accountname, 'ลูกหนี้ค่ารักษา', '- ผู้ป่วยไตวายเรื้อรัง')
                    WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_11504_str)) THEN
                        REPLACE(o.accountname, 'ลูกหนี้ค่ารักษา', '- ลูกหนี้ รพ.ค่าย เบิก นค.')
                    WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_14429_str)) THEN
                        REPLACE(o.accountname, 'ลูกหนี้ค่ารักษา', '- ลูกหนี้ เทศบาล 1 วัดเหนือ เบิก นค.')
                    WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_23576_str)) THEN
                        REPLACE(o.accountname, 'ลูกหนี้ค่ารักษา', '- ลูกหนี้ เทศบาล 2 สระสิม เบิก นค.')
                    ELSE o.accountname
                END AS accountname,

                o.accountcode,
                -- 3. กำหนดค่าน้ำหนัก (แถวปกติ=1 ขึ้นก่อน, แถวไต=2 อยู่ข้างล่างใต้ผังตัวเอง)
                CASE
                    WHEN (o.pttypename LIKE '%ฟอกไต%' OR o.pttypename LIKE '%ไต%') THEN 2
                    WHEN (o.accountcode = '1102050101.203' AND (o.vn IN ($target_vns_11504_str) OR o.vn IN ($target_vns_14429_str) OR o.vn IN ($target_vns_23576_str))) THEN 2
                    ELSE 1
                END AS sort_type,
                COUNT(o.income) AS visitall,
                COUNT(CASE WHEN o.income <> 0 AND (o.debit - IFNULL((SELECT SUM(ph.pay_amount) FROM imr_tb_payment_history ph WHERE ph.ref_vn_an = o.vn), 0)) > 0.01 THEN 1 END) AS visitdiff,
                SUM(o.income) AS incomeall,
                SUM(
                    (o.income - COALESCE(o.original_debit, o.debit))
                    + IFNULL((SELECT SUM(ph.pay_amount) FROM imr_tb_payment_history ph WHERE ph.ref_vn_an = o.vn), 0)
                ) AS incomediff,
                SUM(
                    GREATEST(0, o.debit - IFNULL((SELECT SUM(ph.pay_amount) FROM imr_tb_payment_history ph WHERE ph.ref_vn_an = o.vn), 0))
                ) AS incometotall,
                SUM(
                    GREATEST(0, IFNULL(o.follow_money, 0) - IFNULL((SELECT SUM(ph.pay_amount) FROM imr_tb_payment_history ph WHERE ph.ref_vn_an = o.vn), 0))
                  + IF(o.accountcode = '1102050101.203', 0, IFNULL((SELECT SUM(compensated) FROM imr_tb_check_invoice WHERE vn = o.vn), 0))
                  + IF(o.accountcode = '1102050101.203', 0, IFNULL((SELECT SUM(amount) FROM imr_tb_seamless_dckd_ofc WHERE vn = o.vn), 0))
                  + IF(o.accountcode = '1102050101.203', 0, IFNULL((SELECT SUM(compensated) FROM imr_tb_seamless_dckd WHERE vn = o.vn), 0))
                ) AS follow_money
            FROM imr_tb_debtor_rights_opd o
            WHERE o.monthtxt = '$actionopdlist'
            GROUP BY
                CASE
                    WHEN (o.pttypename LIKE '%ฟอกไต%' OR o.pttypename LIKE '%ไต%') THEN CONCAT(o.accountcode, '_KIDNEY')
                    WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_11504_str)) THEN CONCAT(o.accountcode, '_HOSP_11504')
                    WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_14429_str)) THEN CONCAT(o.accountcode, '_HOSP_14429')
                    WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_23576_str)) THEN CONCAT(o.accountcode, '_HOSP_23576')
                    ELSE o.accountcode
                END,
                CASE
                    WHEN (o.pttypename LIKE '%ฟอกไต%' OR o.pttypename LIKE '%ไต%') THEN
                        REPLACE(o.accountname, 'ลูกหนี้ค่ารักษา', '- ผู้ป่วยไตวายเรื้อรัง')
                    WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_11504_str)) THEN
                        REPLACE(o.accountname, 'ลูกหนี้ค่ารักษา', '- ลูกหนี้ รพ.ค่าย เบิก นค.')
                    WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_14429_str)) THEN
                        REPLACE(o.accountname, 'ลูกหนี้ค่ารักษา', '- ลูกหนี้ เทศบาล 1 วัดเหนือ เบิก นค.')
                    WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_23576_str)) THEN
                        REPLACE(o.accountname, 'ลูกหนี้ค่ารักษา', '- ลูกหนี้ เทศบาล 2 สระสิม เบิก นค.')
                    ELSE o.accountname
                END,
                o.accountcode
        ) AS main
        JOIN (
            -- หาผลรวมยอดจำนวนสถิติรายผังบัญชี เพื่อจัดเรียงกลุ่ม (ใช้แทน OVER PARTITION BY)
            SELECT accountcode, COUNT(vn) AS total_cvn
            FROM imr_tb_debtor_rights_opd
            WHERE monthtxt = '$actionopdlist'
            GROUP BY accountcode
        ) AS ordering ON main.accountcode = ordering.accountcode
        ORDER BY ordering.total_cvn DESC, main.accountcode ASC, main.sort_type ASC
    ";

    $result = mysqli_query($conn, $sql);

    // ดัก Error ป้องกันจอดำ
    if ($result) {

        if ($result && mysqli_num_rows($result) > 0) {

            $cr_config = get_active_cr_config($conn);
            $is_cr_effective = is_cr_effective_for_month($cr_config, $actionopdlist);
            $auto_split = is_cr_auto_split_enabled($cr_config, 'OPD');
            $my_hospcode = isset($configData['hospcode']) ? $configData['hospcode'] : '';
            $cr_summary = null;
            if ($is_cr_effective && $auto_split) {
                $cr_summary = get_cr_splitting_summary_for_month($conn, $conn2, $actionopdlist, 'OPD', $cr_config, $my_hospcode);
            }

            $sss_config = get_active_sss_config($conn);
            $is_sss_effective = is_sss_effective_for_month($sss_config, $actionopdlist);
            $auto_split_sss = is_sss_auto_split_enabled($sss_config, 'OPD');
            $sss_summary = null;
            if ($is_sss_effective && $auto_split_sss) {
                $sss_summary = get_sss_splitting_summary_for_month($conn, $conn2, $actionopdlist, 'OPD', $sss_config, $my_hospcode);
            }

            $i=1;$visitall=0;$visitdiff=0;$incomeall=0;$incomediff=0;$incometotall=0;$follow_money=0;$totaldiffa=0;
            $rendered_216 = false;
            $rendered_309 = false;

            while ($row = mysqli_fetch_assoc($result)) {
    if (isset($row['cid'])) $row['cid'] = decrypt_data($row['cid']);
    if (isset($row['tel'])) $row['tel'] = decrypt_data($row['tel']);

                $accountcode = mysqli_real_escape_string($conn, $row["accountcode"]);

                $is_kidney = (strpos($row["pttype_key"], '_KIDNEY') !== false);
                $is_hosp_11504 = (strpos($row["pttype_key"], '_HOSP_11504') !== false);
                $is_hosp_14429 = (strpos($row["pttype_key"], '_HOSP_14429') !== false);
                $is_hosp_23576 = (strpos($row["pttype_key"], '_HOSP_23576') !== false);
                $is_hospmain = ($is_hosp_11504 || $is_hosp_14429 || $is_hosp_23576);

                // ปรับยอด CR Cross-Account Splitting (ลดผังแม่ .201, .209, .203 และเพิ่มผัง .216)
                if ($cr_summary && !$is_kidney && !$is_hospmain) {
                    if (isset($cr_summary['transfers_by_account'][$accountcode])) {
                        $tr = $cr_summary['transfers_by_account'][$accountcode];
                        $row["incometotall"] = max(0, cleanNum($row["incometotall"]) - $tr['transfer_out']);
                        $row["incomeall"] = max(0, cleanNum($row["incomeall"]) - $tr['transfer_out']);
                        $row["visitall"] = max(0, intval($row["visitall"]) - $tr['full_transfer_cases']);
                        $row["visitdiff"] = max(0, intval($row["visitdiff"]) - $tr['full_transfer_cases']);
                        if (isset($tr['comp_out'])) {
                            $row["follow_money"] = max(0, cleanNum($row["follow_money"]) - $tr['comp_out']);
                        }
                    } elseif ($accountcode === '1102050101.216') {
                        $rendered_216 = true;
                        $row["incometotall"] = $cr_summary['cr_non_kidney_received_total'];
                        $row["incomeall"] = $cr_summary['cr_non_kidney_received_total'];
                        $row["incomediff"] = 0.0;
                        $row["visitall"] = $cr_summary['cr_non_kidney_count'];
                        $row["visitdiff"] = $cr_summary['cr_non_kidney_count'];
                        if (isset($cr_summary['cr_non_kidney_received_comp'])) {
                            $row["follow_money"] = $cr_summary['cr_non_kidney_received_comp'];
                        }
                    }
                }

                // ปรับยอด SSS Instrument Cross-Account Splitting (ลดผังแม่ .301, .303, .307 และเพิ่มผัง .309)
                if ($sss_summary && !$is_kidney && !$is_hospmain) {
                    if (isset($sss_summary['transfers_by_account'][$accountcode])) {
                        $tr_sss = $sss_summary['transfers_by_account'][$accountcode];
                        $row["incometotall"] = max(0, cleanNum($row["incometotall"]) - $tr_sss['transfer_out']);
                        $row["incomeall"] = max(0, cleanNum($row["incomeall"]) - $tr_sss['transfer_out']);
                        $row["visitall"] = max(0, intval($row["visitall"]) - $tr_sss['full_transfer_cases']);
                        $row["visitdiff"] = max(0, intval($row["visitdiff"]) - $tr_sss['full_transfer_cases']);
                        if (isset($tr_sss['comp_out'])) {
                            $row["follow_money"] = max(0, cleanNum($row["follow_money"]) - $tr_sss['comp_out']);
                        }
                    } elseif ($accountcode === '1102050101.309') {
                        $rendered_309 = true;
                        $row["incometotall"] = cleanNum($row["incometotall"]) + cleanNum($sss_summary['sss_received_total'] ?? 0);
                        $row["incomeall"] = cleanNum($row["incomeall"]) + cleanNum($sss_summary['sss_received_total'] ?? 0);
                        $row["incomediff"] = 0.0;
                        $transfer_in_cases = intval($sss_summary['transfer_in_cases'] ?? 0);
                        $row["visitall"] = intval($row["visitall"]) + $transfer_in_cases;
                        $row["visitdiff"] = intval($row["visitdiff"]) + $transfer_in_cases;
                        if (isset($sss_summary['sss_received_comp'])) {
                            $row["follow_money"] = cleanNum($row["follow_money"]) + cleanNum($sss_summary['sss_received_comp']);
                        }
                    }
                }

                if ($is_kidney && $accountcode === '1102050101.216' && isset($cr_summary['cr_kidney_received_comp'])) {
                    $row["follow_money"] = $cr_summary['cr_kidney_received_comp'];
                }

                if ($is_kidney) {
                    $sub_condition = "AND (pttypename LIKE '%ฟอกไต%' OR pttypename LIKE '%ไต%')";
                } elseif ($is_hosp_11504) {
                    $sub_condition = "AND (pttypename NOT LIKE '%ฟอกไต%' AND pttypename NOT LIKE '%ไต%') AND vn IN ($target_vns_11504_str)";
                } elseif ($is_hosp_14429) {
                    $sub_condition = "AND (pttypename NOT LIKE '%ฟอกไต%' AND pttypename NOT LIKE '%ไต%') AND vn IN ($target_vns_14429_str)";
                } elseif ($is_hosp_23576) {
                    $sub_condition = "AND (pttypename NOT LIKE '%ฟอกไต%' AND pttypename NOT LIKE '%ไต%') AND vn IN ($target_vns_23576_str)";
                } else {
                    if ($accountcode == '1102050101.203') {
                        $sub_condition = "AND (pttypename NOT LIKE '%ฟอกไต%' AND pttypename NOT LIKE '%ไต%') AND vn NOT IN ($target_vns_str)";
                    } else {
                        $sub_condition = "AND (pttypename NOT LIKE '%ฟอกไต%' AND pttypename NOT LIKE '%ไต%')";
                    }
                }

                $sqlzzx = "SELECT
                                COUNT(accountcode) AS qqq,
                                COUNT(CASE WHEN bill IS NOT NULL AND TRIM(bill) != '' AND TRIM(bill) != '-' AND TRIM(bill) != '0000/0000' THEN 1 END) AS www,
                                CASE
                                    WHEN COUNT(accountcode) = COUNT(CASE WHEN bill IS NOT NULL AND TRIM(bill) != '' AND TRIM(bill) != '-' AND TRIM(bill) != '0000/0000' THEN 1 END) THEN 'Y'
                                    ELSE 'N'
                                END AS status_check
                            FROM imr_tb_debtor_rights_opd
                            WHERE accountcode='$accountcode'
                            AND monthtxt='$actionopdlist' $sub_condition";

                $resultzzx = $conn->query($sqlzzx);

                if ($resultzzx) {
                    $rowzzx = $resultzzx->fetch_assoc();
                    
                    if ($accountcode == '1102050101.201') {
                        $row["follow_money"] = 0.0;
                        $totaldiff = 0;
                    } elseif ($accountcode == '1102050101.209') {
                        $totaldiff = 0;
                    } else {
                        if ($rowzzx['status_check'] == 'Y') {
                            if ($row["follow_money"] > 0) {
                                $totaldiff = cleanNum($row["incometotall"]) - cleanNum($row["follow_money"]);
                            } else {
                                $totaldiff = 0;
                            }
                        } else {
                            $totaldiff = cleanNum($row["incometotall"]) - cleanNum($row["follow_money"]);
                        }
                    }
                } else {
                    // แจ้งเตือนข้อผิดพลาด Sub query ถ้ามีปัญหา
                    echo "Error in sub-query: " . $conn->error;
                }

                $perdebit = (cleanNum($row["incometotall"]) > 0) ? (cleanNum($row["follow_money"]) / cleanNum($row["incometotall"])) * 100 : 0;
                $pertotaldiff = (cleanNum($row["incometotall"]) > 0) ? (cleanNum($totaldiff) / cleanNum($row["incometotall"])) * 100 : 0;

                $display_id = $row["accountcode"];

                $display_name = ($is_kidney || $is_hospmain) ? '&nbsp;&nbsp;&nbsp;&nbsp;' . $row["accountname"] : $row["accountname"];

                $link_style = ($is_kidney || $is_hospmain) ? 'style="color: #cd641f; font-weight: bold;"' : '';

                echo '<tr>
                <td style="width: 5%;">&nbsp;<a href="#" onclick="viewopdlist(\''.$row["pttype_key"].'\')">'.$display_id.'</a></td>

                <td style="width: 32.2%; text-align: left;">&nbsp;<a href="#" '.$link_style.' onclick="viewopdlist(\''.$row["pttype_key"].'\')">'.$display_name.'</a></td>

                <td style="text-align: right;width: 10%;">&nbsp;'.number_format((float)$row["visitall"],0).'</td>
                <td style="text-align: right;width: 10%;">&nbsp;'.number_format((float)$row["visitdiff"],0).'</td>
                <td style="text-align: right;">&nbsp;'.formatMoney($row["incomeall"], 2).'</td>
                <td style="text-align: right;">&nbsp;'.formatMoney($row["incomediff"], 2).'</td>
                <td style="text-align: right;">&nbsp;'.formatMoney($row["incometotall"], 2).'</td>
                <td style="text-align: right;color: #00b215;">&nbsp;'.formatMoney($row["follow_money"], 2).'</td>
                <td style="text-align: right;color: #cd641f;">&nbsp;'.formatMoney($totaldiff, 2).'</td>
                </tr>';

                $visitall = $visitall + cleanNum($row["visitall"]);
                $visitdiff = $visitdiff + cleanNum($row["visitdiff"]);
                $incomeall = $incomeall + cleanNum($row["incomeall"]);
                $incomediff = $incomediff + cleanNum($row["incomediff"]);
                $incometotall = $incometotall + cleanNum($row["incometotall"]);
                $follow_money = $follow_money + cleanNum($row["follow_money"]);
                $totaldiffa = $totaldiffa + cleanNum($totaldiff);
            }

            // 💡 [CR OPD Engine Standard] แสดงแถวผังลูกจำลอง 1102050101.216 อัตโนมัติหากไม่มีในฐานข้อมูลดิบ
            if (!$rendered_216 && $cr_summary && !empty($cr_summary['cr_non_kidney_count'])) {
                $acc216 = '1102050101.216';
                $accname216 = 'ลูกหนี้ค่ารักษา UC - OP บริการเฉพาะ (CR)';
                $cnt216 = intval($cr_summary['cr_non_kidney_count']);
                $tot216 = cleanNum($cr_summary['cr_non_kidney_received_total']);
                $comp216 = cleanNum($cr_summary['cr_non_kidney_received_comp'] ?? 0);
                $diff216 = max(0, $tot216 - $comp216);

                echo '<tr>
                <td style="width: 5%;">&nbsp;<a href="#" onclick="viewopdlist(\''.$acc216.'\')">'.$acc216.'</a></td>
                <td style="width: 32.2%; text-align: left;">&nbsp;<a href="#" onclick="viewopdlist(\''.$acc216.'\')">'.$accname216.'</a></td>
                <td style="text-align: right;width: 10%;">&nbsp;'.number_format((float)$cnt216,0).'</td>
                <td style="text-align: right;width: 10%;">&nbsp;'.number_format((float)$cnt216,0).'</td>
                <td style="text-align: right;">&nbsp;'.formatMoney($tot216, 2).'</td>
                <td style="text-align: right;">&nbsp;'.formatMoney(0, 2).'</td>
                <td style="text-align: right;">&nbsp;'.formatMoney($tot216, 2).'</td>
                <td style="text-align: right;color: #00b215;">&nbsp;'.formatMoney($comp216, 2).'</td>
                <td style="text-align: right;color: #cd641f;">&nbsp;'.formatMoney($diff216, 2).'</td>
                </tr>';

                $visitall += $cnt216;
                $visitdiff += $cnt216;
                $incomeall += $tot216;
                $incometotall += $tot216;
                $follow_money += $comp216;
                $totaldiffa += $diff216;
            }

            // 💡 [SSS OPD Engine Standard] แสดงแถวผังลูกจำลอง 1102050101.309 อัตโนมัติหากไม่มีในฐานข้อมูลดิบ
            $transfer_sss_cases = intval($sss_summary['transfer_in_cases'] ?? 0);
            if (!$rendered_309 && $sss_summary && $transfer_sss_cases > 0) {
                $acc309 = '1102050101.309';
                $accname309 = 'ลูกหนี้ค่ารักษาประกันสังคม - ค่าใช้จ่ายสูง/อุบัติเหตุ/ฉุกเฉิน OP';
                $cnt309 = $transfer_sss_cases;
                $tot309 = cleanNum($sss_summary['sss_received_total'] ?? 0);
                $comp309 = cleanNum($sss_summary['sss_received_comp'] ?? 0);
                $diff309 = max(0, $tot309 - $comp309);

                echo '<tr>
                <td style="width: 5%;">&nbsp;<a href="#" onclick="viewopdlist(\''.$acc309.'\')">'.$acc309.'</a></td>
                <td style="width: 32.2%; text-align: left;">&nbsp;<a href="#" onclick="viewopdlist(\''.$acc309.'\')">'.$accname309.'</a></td>
                <td style="text-align: right;width: 10%;">&nbsp;'.number_format((float)$cnt309,0).'</td>
                <td style="text-align: right;width: 10%;">&nbsp;'.number_format((float)$cnt309,0).'</td>
                <td style="text-align: right;">&nbsp;'.formatMoney($tot309, 2).'</td>
                <td style="text-align: right;">&nbsp;'.formatMoney(0, 2).'</td>
                <td style="text-align: right;">&nbsp;'.formatMoney($tot309, 2).'</td>
                <td style="text-align: right;color: #00b215;">&nbsp;'.formatMoney($comp309, 2).'</td>
                <td style="text-align: right;color: #cd641f;">&nbsp;'.formatMoney($diff309, 2).'</td>
                </tr>';

                $visitall += $cnt309;
                $visitdiff += $cnt309;
                $incomeall += $tot309;
                $incometotall += $tot309;
                $follow_money += $comp309;
                $totaldiffa += $diff309;
            }

            echo '<tr style="font-weight: bold;">
            <td style="width: 37.2%; height: 18px; text-align: center;" colspan="2">รวม</td>
            <td style="text-align: right;width: 10%;">&nbsp;'.number_format((float)$visitall,0).'</td>
            <td style="text-align: right;width: 10%;">&nbsp;'.number_format((float)$visitdiff,0).'</td>
            <td style="text-align: right;">&nbsp;'.formatMoney($incomeall, 2).'</td>
            <td style="text-align: right;">&nbsp;'.formatMoney($incomediff, 2).'</td>
            <td style="text-align: right;">&nbsp;'.formatMoney($incometotall, 2).'</td>
            <td style="text-align: right;color: #00b215; font-weight: bold;">&nbsp;'.formatMoney($follow_money, 2).'</td>
            <td style="text-align: right;color: #cd641f; font-weight: bold;">&nbsp;'.formatMoney($totaldiffa, 2).'</td>
            </tr>';

        } else {
            echo '<tr><td colspan="9" style="text-align:center;">ไม่มีข้อมูล</td></tr>';
        }
    } else {
        // ส่วนนี้จะทำงานเมื่อ SQL รันไม่ผ่าน
        echo '<tr><td colspan="9" style="text-align:center; color:red; font-weight:bold; padding: 20px;">';
        echo 'เกิดข้อผิดพลาดในการดึงข้อมูล SQL: ' . mysqli_error($conn) . '<br><br>';
        echo '<div style="text-align:left; background:#f5f5f5; padding:10px; border-radius:5px; font-weight:normal; color:#333;">';
        echo 'คำสั่ง SQL ที่มีปัญหา: <br>' . htmlspecialchars($sql) . '</div>';
        echo '</td></tr>';
    }
}










if(isset($_POST['actionipdlist'])){

    $actionipdlist = mysqli_real_escape_string($conn, $_POST['actionipdlist']);

    // ปรับ Query ให้ GROUP BY และ SELECT ตาม accountcode พร้อมเรียงตาม accountcode จากน้อยไปมาก
    $sql = "SELECT
                o.accountcode,
                o.accountname,
                COUNT(o.income) AS visitall,
                COUNT(CASE WHEN o.income <> 0 AND (o.debit - IFNULL((SELECT SUM(ph.pay_amount) FROM imr_tb_payment_history ph WHERE ph.ref_vn_an = o.an), 0)) > 0.01 THEN 1 END) AS visitdiff,
                SUM(o.income) AS incomeall,
                SUM(
                    (o.income - COALESCE(o.original_debit, o.debit))
                    + IFNULL((SELECT SUM(ph.pay_amount) FROM imr_tb_payment_history ph WHERE ph.ref_vn_an = o.an), 0)
                ) AS incomediff,
                SUM(
                    GREATEST(0, o.debit - IFNULL((SELECT SUM(ph.pay_amount) FROM imr_tb_payment_history ph WHERE ph.ref_vn_an = o.an), 0))
                ) AS incometotall,
                SUM(
                    IFNULL((SELECT SUM(compensated) FROM imr_tb_check_invoice WHERE vn = o.an), 0)
                    + GREATEST(0, IFNULL(o.follow_money, 0) - IFNULL((SELECT SUM(ph.pay_amount) FROM imr_tb_payment_history ph WHERE ph.ref_vn_an = o.an), 0))
                ) AS follow_money
            FROM imr_tb_debtor_rights_ipd o
            WHERE o.monthtxt = '$actionipdlist'
            GROUP BY o.accountcode, o.accountname
            ORDER BY o.accountcode ASC";

    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) > 0) {

        $cr_config_ipd = get_active_cr_config($conn);
        $is_cr_effective_ipd = is_cr_effective_for_month($cr_config_ipd, $actionipdlist);
        $auto_split_ipd = is_cr_auto_split_enabled($cr_config_ipd, 'IPD');
        $my_hospcode = isset($configData['hospcode']) ? $configData['hospcode'] : '';
        $cr_summary_ipd = null;
        if ($is_cr_effective_ipd && $auto_split_ipd) {
            $cr_summary_ipd = get_cr_splitting_summary_for_month($conn, $conn2, $actionipdlist, 'IPD', $cr_config_ipd, $my_hospcode);
        }

        $sss_config_ipd = get_active_sss_config($conn);
        $is_sss_effective_ipd = is_sss_effective_for_month($sss_config_ipd, $actionipdlist);
        $auto_split_sss_ipd = is_sss_auto_split_enabled($sss_config_ipd, 'IPD');
        $sss_summary_ipd = null;
        if ($is_sss_effective_ipd && $auto_split_sss_ipd) {
            $sss_summary_ipd = get_sss_splitting_summary_for_month($conn, $conn2, $actionipdlist, 'IPD', $sss_config_ipd, $my_hospcode);
        }

        // ดึงจำนวนเคสที่ออกใบเสร็จ/ชำระแล้วของแต่ละผังบัญชี เพื่อคำนวณลูกหนี้คงเหลือ (visitdiff)
        // 🛑 รวบรวมเคสที่โอนสิทธิ์เต็มจำนวน (Full Transfer) เพื่อแยกไม่นับรวมในผังแม่ ป้องกันนับเคสซ้ำซ้อน
        $full_tr_ans_ipd = [];
        if ($cr_summary_ipd && !empty($cr_summary_ipd['cr_visits'])) {
            foreach ($cr_summary_ipd['cr_visits'] as $v_an => $v_info) {
                if (!empty($v_info['is_full_transfer'])) {
                    $full_tr_ans_ipd[] = mysqli_real_escape_string($conn, $v_an);
                }
            }
        }
        if ($sss_summary_ipd && !empty($sss_summary_ipd['sss_visits'])) {
            foreach ($sss_summary_ipd['sss_visits'] as $v_an => $v_info) {
                if (!empty($v_info['is_full_transfer'])) {
                    $full_tr_ans_ipd[] = mysqli_real_escape_string($conn, $v_an);
                }
            }
        }
        $exclude_full_tr_sql = !empty($full_tr_ans_ipd) ? " AND o.an NOT IN ('" . implode("','", $full_tr_ans_ipd) . "') " : "";

        $billed_counts_ipd = [];
        $q_billed_ipd = mysqli_query($conn, "
            SELECT o.accountcode,
                   COUNT(DISTINCT o.an) as billed_cnt
            FROM imr_tb_debtor_rights_ipd o
            LEFT JOIN imr_tb_check_invoice chk ON chk.vn = o.an AND (chk.accountcode = o.accountcode OR chk.accountcode IS NULL)
            WHERE o.monthtxt = '$actionipdlist' $exclude_full_tr_sql
              AND (
                  (o.bill IS NOT NULL AND TRIM(o.bill) != '' AND TRIM(o.bill) != '-' AND TRIM(o.bill) != '0000/0000') 
                  OR (o.mobile IS NOT NULL AND TRIM(o.mobile) REGEXP '^[0-9]{2,4}/[0-9]{2,4}-[0-9]{1,2}/[0-9]{1,2}/[0-9]{3,4}$' AND TRIM(o.mobile) NOT LIKE '0000/0000%')
                  OR (chk.bill IS NOT NULL AND TRIM(chk.bill) != '' AND TRIM(chk.bill) != '-' AND TRIM(chk.bill) != '0000/0000')
              )
            GROUP BY o.accountcode
        ");
        if ($q_billed_ipd) {
            while ($bc = mysqli_fetch_assoc($q_billed_ipd)) {
                $billed_counts_ipd[$bc['accountcode']] = intval($bc['billed_cnt']);
            }
        }

        $billed_217_cnt = 0;
        if ($cr_summary_ipd && !empty($cr_summary_ipd['cr_visits'])) {
            $cr_ans = array_keys($cr_summary_ipd['cr_visits']);
            $safe_cr_ans = "'" . implode("','", array_map(function($a) use ($conn) { return mysqli_real_escape_string($conn, $a); }, $cr_ans)) . "'";
            $q_b217 = mysqli_query($conn, "
                SELECT COUNT(DISTINCT vn) as cnt FROM (
                    SELECT vn FROM imr_tb_debtor_cr_breakdown WHERE visit_type = 'IPD' AND vn IN ($safe_cr_ans) AND bill IS NOT NULL AND TRIM(bill) != '' AND TRIM(bill) != '-' AND TRIM(bill) != '0000/0000'
                    UNION
                    SELECT vn FROM imr_tb_check_invoice WHERE accountcode = '1102050101.217' AND vn IN ($safe_cr_ans) AND bill IS NOT NULL AND TRIM(bill) != '' AND TRIM(bill) != '-' AND TRIM(bill) != '0000/0000'
                ) as u
            ");
            if ($q_b217 && ($rb217 = mysqli_fetch_assoc($q_b217))) {
                $billed_217_cnt = intval($rb217['cnt']);
            }
        }

        $billed_310_cnt = 0;
        if ($sss_summary_ipd && !empty($sss_summary_ipd['sss_visits'])) {
            $sss_ans = array_keys($sss_summary_ipd['sss_visits']);
            $safe_sss_ans = "'" . implode("','", array_map(function($a) use ($conn) { return mysqli_real_escape_string($conn, $a); }, $sss_ans)) . "'";
            $q_b310 = mysqli_query($conn, "
                SELECT COUNT(DISTINCT vn) as cnt FROM (
                    SELECT vn FROM imr_tb_debtor_sss_breakdown WHERE visit_type = 'IPD' AND vn IN ($safe_sss_ans) AND bill IS NOT NULL AND TRIM(bill) != '' AND TRIM(bill) != '-' AND TRIM(bill) != '0000/0000'
                    UNION
                    SELECT vn FROM imr_tb_check_invoice WHERE accountcode = '1102050101.310' AND vn IN ($safe_sss_ans) AND bill IS NOT NULL AND TRIM(bill) != '' AND TRIM(bill) != '-' AND TRIM(bill) != '0000/0000'
                ) as u
            ");
            if ($q_b310 && ($rb310 = mysqli_fetch_assoc($q_b310))) {
                $billed_310_cnt = intval($rb310['cnt']);
            }
        }

        $summary_rows_ipd_list = [];
        $rendered_217 = false;
        $rendered_310 = false;

        while ($row = mysqli_fetch_assoc($result)) {
            if (isset($row['cid'])) $row['cid'] = decrypt_data($row['cid']);
            if (isset($row['tel'])) $row['tel'] = decrypt_data($row['tel']);

            // ปรับยอด CR Cross-Account Splitting (ลดผังแม่ .202 และเพิ่มผัง .217)
            if ($cr_summary_ipd) {
                if (isset($cr_summary_ipd['transfers_by_account'][$row['accountcode']])) {
                    $tr_ipd = $cr_summary_ipd['transfers_by_account'][$row['accountcode']];
                    $row["incometotall"] = max(0, cleanNum($row["incometotall"]) - $tr_ipd['transfer_out']);
                    $row["incomeall"] = max(0, cleanNum($row["incomeall"]) - $tr_ipd['transfer_out']);
                    $row["visitall"] = max(0, intval($row["visitall"]) - $tr_ipd['full_transfer_cases']);
                    $row["visitdiff"] = max(0, intval($row["visitdiff"]) - $tr_ipd['full_transfer_cases']);
                    if (isset($tr_ipd['comp_out'])) {
                        $row["follow_money"] = max(0, cleanNum($row["follow_money"]) - $tr_ipd['comp_out']);
                    }
                    if (!empty($tr_ipd['full_transfer_cases']) && !empty($cr_summary_ipd['cr_visits'])) {
                        $full_tr_comp = 0;
                        foreach ($cr_summary_ipd['cr_visits'] as $v_an => $v_info) {
                            if (!empty($v_info['is_full_transfer']) && ($v_info['origin_accountcode'] ?? '1102050101.202') === $row['accountcode']) {
                                $safe_v_an = mysqli_real_escape_string($conn, $v_an);
                                $q_ft = mysqli_query($conn, "SELECT SUM(compensated) as comp FROM imr_tb_check_invoice WHERE vn = '$safe_v_an' AND (accountcode = '{$row['accountcode']}' OR accountcode IS NULL)");
                                if ($q_ft && ($r_ft = mysqli_fetch_assoc($q_ft))) {
                                    $full_tr_comp += cleanNum($r_ft['comp']);
                                }
                            }
                        }
                        $row["follow_money"] = max(0, cleanNum($row["follow_money"]) - $full_tr_comp);
                    }
                } elseif ($row['accountcode'] === '1102050101.217') {
                    $rendered_217 = true;
                    $row["incometotall"] = cleanNum($cr_summary_ipd['cr_received_total']);
                    $row["incomeall"] = cleanNum($cr_summary_ipd['cr_received_total']);
                    $row["incomediff"] = 0.0;
                    $row["visitall"] = count($cr_summary_ipd['cr_visits']);
                    $row["visitdiff"] = max(0, count($cr_summary_ipd['cr_visits']) - $billed_217_cnt);
                    if (isset($cr_summary_ipd['cr_received_comp'])) {
                        $row["follow_money"] = $cr_summary_ipd['cr_received_comp'];
                    }
                }
            }

            // ปรับยอด SSS Instrument Cross-Account Splitting (ลดผังแม่ .302, .304, .308 และเพิ่มผัง .310)
            if ($sss_summary_ipd) {
                if (isset($sss_summary_ipd['transfers_by_account'][$row['accountcode']])) {
                    $tr_sss_ipd = $sss_summary_ipd['transfers_by_account'][$row['accountcode']];
                    $row["incometotall"] = max(0, cleanNum($row["incometotall"]) - $tr_sss_ipd['transfer_out']);
                    $row["incomeall"] = max(0, cleanNum($row["incomeall"]) - $tr_sss_ipd['transfer_out']);
                    $row["visitall"] = max(0, intval($row["visitall"]) - $tr_sss_ipd['full_transfer_cases']);
                    $row["visitdiff"] = max(0, intval($row["visitdiff"]) - $tr_sss_ipd['full_transfer_cases']);
                    if (isset($tr_sss_ipd['comp_out'])) {
                        $row["follow_money"] = max(0, cleanNum($row["follow_money"]) - $tr_sss_ipd['comp_out']);
                    }
                    if (!empty($tr_sss_ipd['full_transfer_cases']) && !empty($sss_summary_ipd['sss_visits'])) {
                        $full_tr_sss_comp = 0;
                        foreach ($sss_summary_ipd['sss_visits'] as $v_an => $v_info) {
                            if (!empty($v_info['is_full_transfer']) && ($v_info['origin_accountcode'] ?? '1102050101.302') === $row['accountcode']) {
                                $safe_v_an = mysqli_real_escape_string($conn, $v_an);
                                $q_ft_s = mysqli_query($conn, "SELECT SUM(compensated) as comp FROM imr_tb_check_invoice WHERE vn = '$safe_v_an' AND (accountcode = '{$row['accountcode']}' OR accountcode IS NULL)");
                                if ($q_ft_s && ($r_ft_s = mysqli_fetch_assoc($q_ft_s))) {
                                    $full_tr_sss_comp += cleanNum($r_ft_s['comp']);
                                }
                            }
                        }
                        $row["follow_money"] = max(0, cleanNum($row["follow_money"]) - $full_tr_sss_comp);
                    }
                } elseif ($row['accountcode'] === '1102050101.310') {
                    $rendered_310 = true;
                    $row["incometotall"] = cleanNum($row["incometotall"]) + cleanNum($sss_summary_ipd['sss_received_total']);
                    $row["incomeall"] = cleanNum($row["incomeall"]) + cleanNum($sss_summary_ipd['sss_received_total']);
                    $row["incomediff"] = 0.0;
                    $row["visitall"] = count($sss_summary_ipd['sss_visits']);
                    $row["visitdiff"] = max(0, count($sss_summary_ipd['sss_visits']) - $billed_310_cnt);
                    if (isset($sss_summary_ipd['sss_received_comp'])) {
                        $row["follow_money"] = cleanNum($row["follow_money"]) + cleanNum($sss_summary_ipd['sss_received_comp']);
                    }
                }
            }

            // คำนวณลูกหนี้คงเหลือ (visitdiff) ให้หักจำนวนเคสที่ออกใบเสร็จ/ชำระแล้ว
            if ($row['accountcode'] !== '1102050101.217' && $row['accountcode'] !== '1102050101.310') {
                $billed_cnt = isset($billed_counts_ipd[$row['accountcode']]) ? $billed_counts_ipd[$row['accountcode']] : 0;
                $row["visitdiff"] = max(0, intval($row["visitall"]) - $billed_cnt);
            }

            $row["totaldiff"] = cleanNum($row["incometotall"]) - cleanNum($row["follow_money"]);

            if (intval($row["visitall"]) <= 0 && cleanNum($row["incometotall"]) <= 0) {
                continue;
            }

            $summary_rows_ipd_list[] = $row;
        }

        // 💡 [CR IPD Engine Standard] แสดงแถวผังลูกจำลอง 1102050101.217 อัตโนมัติหากไม่มีในฐานข้อมูลดิบ
        if (!$rendered_217 && $cr_summary_ipd && count($cr_summary_ipd['cr_visits']) > 0) {
            $acc217 = '1102050101.217';
            $accname217 = 'ลูกหนี้ค่ารักษา UC - IP บริการเฉพาะ (CR)';
            $cnt217 = count($cr_summary_ipd['cr_visits']);
            $tot217 = cleanNum($cr_summary_ipd['cr_received_total']);
            $comp217 = cleanNum($cr_summary_ipd['cr_received_comp'] ?? 0);
            $diff217 = max(0, $tot217 - $comp217);

            $summary_rows_ipd_list[] = [
                'accountcode' => $acc217,
                'accountname' => $accname217,
                'visitall'    => $cnt217,
                'visitdiff'   => max(0, $cnt217 - $billed_217_cnt),
                'incomeall'   => $tot217,
                'incomediff'  => 0.0,
                'incometotall'=> $tot217,
                'follow_money'=> $comp217,
                'totaldiff'   => $diff217
            ];
        }

        // 💡 [SSS IPD Engine Standard] แสดงแถวผังลูกจำลอง 1102050101.310 อัตโนมัติหากไม่มีในฐานข้อมูลดิบ
        if (!$rendered_310 && $sss_summary_ipd && count($sss_summary_ipd['sss_visits']) > 0) {
            $acc310 = '1102050101.310';
            $accname310 = 'ลูกหนี้ค่ารักษาประกันสังคม - ค่าใช้จ่ายสูง IP';
            $cnt310 = count($sss_summary_ipd['sss_visits']);
            $tot310 = cleanNum($sss_summary_ipd['sss_received_total']);
            $comp310 = cleanNum($sss_summary_ipd['sss_received_comp'] ?? 0);
            $diff310 = max(0, $tot310 - $comp310);

            $summary_rows_ipd_list[] = [
                'accountcode' => $acc310,
                'accountname' => $accname310,
                'visitall'    => $cnt310,
                'visitdiff'   => max(0, $cnt310 - $billed_310_cnt),
                'incomeall'   => $tot310,
                'incomediff'  => 0.0,
                'incometotall'=> $tot310,
                'follow_money'=> $comp310,
                'totaldiff'   => $diff310
            ];
        }

        // 💡 เรียงลำดับจากรหัส accountcode จากน้อยไปมาก (accountcode ASC)
        usort($summary_rows_ipd_list, function($a, $b) {
            return strcmp($a['accountcode'], $b['accountcode']);
        });

        $visitall=0;$visitdiff=0;$incomeall=0;$incomediff=0;$incometotall=0;$follow_money=0;$totaldiffa=0;

        foreach ($summary_rows_ipd_list as $row) {
            echo '<tr>
            <td style="width: 5%;">&nbsp;<a href="#" onclick="viewipdlist(\''.$row["accountcode"].'\')">'.$row["accountcode"].'</a></td>
            <td style="width: 32.2%;text-align: left;">&nbsp;<a href="#" onclick="viewipdlist(\''.$row["accountcode"].'\')">'.$row["accountname"].'</a></td>
            <td style="text-align: right;width: 10%;">&nbsp;'.number_format((float)$row["visitall"],0).'</td>
            <td style="text-align: right;width: 10%;">&nbsp;'.number_format((float)$row["visitdiff"],0).'</td>
            <td style="text-align: right;">&nbsp;'.formatMoney($row["incomeall"], 2).'</td>
            <td style="text-align: right;">&nbsp;'.formatMoney($row["incomediff"], 2).'</td>
            <td style="text-align: right;">&nbsp;'.formatMoney($row["incometotall"], 2).'</td>
            <td style="text-align: right;color: #00b215;">&nbsp;'.formatMoney($row["follow_money"], 2).'</td>
            <td style="text-align: right;color: #cd641f;">&nbsp;'.formatMoney($row["totaldiff"], 2).'</td>
            </tr>';

            $visitall += cleanNum($row["visitall"]);
            $visitdiff += cleanNum($row["visitdiff"]);
            $incomeall += cleanNum($row["incomeall"]);
            $incomediff += cleanNum($row["incomediff"]);
            $incometotall += cleanNum($row["incometotall"]);
            $follow_money += cleanNum($row["follow_money"]);
            $totaldiffa += cleanNum($row["totaldiff"]);
        }

        $perstm = ($incometotall > 0) ? ($follow_money / $incometotall) * 100 : 0;
        $perdiff = ($incometotall > 0) ? ($totaldiffa / $incometotall) * 100 : 0;

        echo '<tr style="font-weight: bold;">
            <td style="width: 37.2%; height: 18px; text-align: center;" colspan="2">รวม</td>
            <td style="text-align: right;width: 10%;">&nbsp;'.number_format((float)$visitall,0).'</td>
            <td style="text-align: right;width: 10%;">&nbsp;'.number_format((float)$visitdiff,0).'</td>
            <td style="text-align: right;">&nbsp;'.formatMoney($incomeall, 2).'</td>
            <td style="text-align: right;">&nbsp;'.formatMoney($incomediff, 2).'</td>
            <td style="text-align: right;">&nbsp;'.formatMoney($incometotall, 2).'</td>
            <td style="text-align: right;color: #00b215; font-weight: bold;">&nbsp;'.formatMoney($follow_money, 2).'</td>
            <td style="text-align: right;color: #cd641f; font-weight: bold;">&nbsp;'.formatMoney($totaldiffa, 2).'</td>
        </tr>';

    }else{
        echo 'ไม่มีข้อมูล';
    }
}






if(isset($_POST['actionopdlistonly'])){

  $actionopdlistonly = mysqli_real_escape_string($conn, $_POST['actionopdlistonly']);
  $id = mysqli_real_escape_string($conn, $_POST['oid']); // รับค่าแบบ Dynamic (เช่น '1102050101.401' หรือ '1102050101.401_KIDNEY')

  $_SESSION['monthtxt'] = $actionopdlistonly;
  $_SESSION['oid'] = $id; // บันทึกค่าเต็มลงเซสชันเพื่อให้หน้าพิมพ์รายงานนำไปดักกรองต่อได้อย่างแม่นยำ

    $target_vns_str = "''";
    $target_vns_11504_str = "''";
    $target_vns_14429_str = "''";
    $target_vns_23576_str = "''";
    $vn_q = mysqli_query($conn, "SELECT o.vn FROM imr_tb_debtor_rights_opd o WHERE o.accountcode = '1102050101.203' AND o.monthtxt = '$actionopdlistonly'");
    if($vn_q && mysqli_num_rows($vn_q) > 0) {
        $vn_list = [];
        while ($v = mysqli_fetch_assoc($vn_q)) {
            if (isset($v['cid'])) $v['cid'] = decrypt_data($v['cid']);
            if (isset($v['tel'])) $v['tel'] = decrypt_data($v['tel']);
            $vn_list[] = "'" . mysqli_real_escape_string($conn2, $v['vn']) . "'";
        }
        $in_vns = implode(",", $vn_list);
        $hosp_q = mysqli_query($conn2, "SELECT vn, hospmain FROM ovst WHERE vn IN ($in_vns) AND hospmain IN ('11504', '14429', '23576')");
        if($hosp_q) {
            $target_vns = [];
            $vns_11504 = [];
            $vns_14429 = [];
            $vns_23576 = [];
            while ($h = mysqli_fetch_assoc($hosp_q)) {
                if (isset($h['cid'])) $h['cid'] = decrypt_data($h['cid']);
                if (isset($h['tel'])) $h['tel'] = decrypt_data($h['tel']);
                $target_vns[] = "'" . $h['vn'] . "'";
                if ($h['hospmain'] == '11504') $vns_11504[] = "'" . $h['vn'] . "'";
                elseif ($h['hospmain'] == '14429') $vns_14429[] = "'" . $h['vn'] . "'";
                elseif ($h['hospmain'] == '23576') $vns_23576[] = "'" . $h['vn'] . "'";
            }
            if(count($target_vns) > 0) $target_vns_str = implode(",", $target_vns);
            if(count($vns_11504) > 0) $target_vns_11504_str = implode(",", $vns_11504);
            if(count($vns_14429) > 0) $target_vns_14429_str = implode(",", $vns_14429);
            if(count($vns_23576) > 0) $target_vns_23576_str = implode(",", $vns_23576);
        }
    }

    // 1. ดึงการตั้งค่า CR Splitting สำหรับ OPD
    $cr_config = get_active_cr_config($conn);
    $auto_split_opd = is_cr_auto_split_enabled($cr_config, 'OPD');
    $my_hospcode = isset($configData['hospcode']) ? $configData['hospcode'] : '';
    $is_cr_effective = is_cr_effective_for_month($cr_config, $actionopdlistonly);
    $all_cr_visits = [];

    if ($is_cr_effective && $auto_split_opd) {
        $s = get_cr_splitting_summary_for_month($conn, $conn2, $actionopdlistonly, 'OPD', $cr_config, $my_hospcode);
        if ($s && !empty($s['cr_visits'])) {
            $all_cr_visits = $s['cr_visits'];
        }
    }

    // 1.1 ดึงการตั้งค่า SSS Splitting สำหรับ OPD
    $sss_config = get_active_sss_config($conn);
    $auto_split_sss_opd = is_sss_auto_split_enabled($sss_config, 'OPD');
    $is_sss_effective = is_sss_effective_for_month($sss_config, $actionopdlistonly);
    $all_sss_visits = [];

    if ($is_sss_effective && $auto_split_sss_opd) {
        $s_sss = get_sss_splitting_summary_for_month($conn, $conn2, $actionopdlistonly, 'OPD', $sss_config, $my_hospcode);
        if ($s_sss && !empty($s_sss['sss_visits'])) {
            $all_sss_visits = $s_sss['sss_visits'];
        }
    }

    $is_kidney_click = (strpos($id, '_KIDNEY') !== false);
    $is_target_216 = ($id === '1102050101.216');
    $is_target_309 = ($id === '1102050101.309');
    $is_sss_parent_opd = in_array($id, ['1102050101.301', '1102050101.303', '1102050101.307']);

    // [จัดการเงื่อนไขคัดกรองข้อมูลระดับ Dynamic]
    if ($is_kidney_click) {
        $base_account = str_replace('_KIDNEY', '', $id);
        $condition = "AND o.accountcode = '$base_account' AND (o.pttypename LIKE '%ฟอกไต%' OR o.pttypename LIKE '%ไต%')";
    } elseif (strpos($id, '_HOSP_11504') !== false) {
        $base_account = str_replace('_HOSP_11504', '', $id);
        $condition = "AND o.accountcode = '$base_account' AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%') AND o.vn IN ($target_vns_11504_str)";
    } elseif (strpos($id, '_HOSP_14429') !== false) {
        $base_account = str_replace('_HOSP_14429', '', $id);
        $condition = "AND o.accountcode = '$base_account' AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%') AND o.vn IN ($target_vns_14429_str)";
    } elseif (strpos($id, '_HOSP_23576') !== false) {
        $base_account = str_replace('_HOSP_23576', '', $id);
        $condition = "AND o.accountcode = '$base_account' AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%') AND o.vn IN ($target_vns_23576_str)";
    } else {
        if ($is_target_216 && !empty($all_cr_visits)) {
            $transfer_vns = array_keys($all_cr_visits);
            $transfer_vns_quoted = !empty($transfer_vns) ? "'" . implode("','", array_map(function($v) use ($conn) { return mysqli_real_escape_string($conn, $v); }, $transfer_vns)) . "'" : "''";
            $condition = "AND ((o.accountcode = '1102050101.216') OR (o.vn IN ($transfer_vns_quoted))) AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%')";
        } elseif ($is_target_309 && !empty($all_sss_visits)) {
            $transfer_sss_vns = array_keys($all_sss_visits);
            $transfer_sss_vns_quoted = !empty($transfer_sss_vns) ? "'" . implode("','", array_map(function($v) use ($conn) { return mysqli_real_escape_string($conn, $v); }, $transfer_sss_vns)) . "'" : "''";
            $condition = "AND ((o.accountcode = '1102050101.309') OR (o.vn IN ($transfer_sss_vns_quoted))) AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%')";
        } elseif ($id == '1102050101.203') {
            $condition = "AND o.accountcode = '$id' AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%') AND o.vn NOT IN ($target_vns_str)";
        } else {
            $condition = "AND o.accountcode = '$id' AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%')";
        }
    }

    $sql = "SELECT
              o.vn, o.hn, o.cid, o.ptname, o.vstdate, o.pttypename,
              (o.income) as income,
              (o.income - COALESCE(o.original_debit, o.debit)) as incomediff,
              (o.debit) as debit,
              o.follow_money, o.bill, o.billdate,
              CASE
                  WHEN (o.pttypename LIKE '%ฟอกไต%' OR o.pttypename LIKE '%ไต%') THEN REPLACE(o.accountname, 'ลูกหนี้ค่ารักษา', 'ผู้ป่วยไตวายเรื้อรัง')
                  WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_11504_str)) THEN REPLACE(o.accountname, 'ลูกหนี้ค่ารักษา', '- ลูกหนี้ รพ.ค่าย เบิก นค.')
                  WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_14429_str)) THEN REPLACE(o.accountname, 'ลูกหนี้ค่ารักษา', '- ลูกหนี้ เทศบาล 1 วัดเหนือ เบิก นค.')
                  WHEN (o.accountcode = '1102050101.203' AND o.vn IN ($target_vns_23576_str)) THEN REPLACE(o.accountname, 'ลูกหนี้ค่ารักษา', '- ลูกหนี้ เทศบาล 2 สระสิม เบิก นค.')
                  ELSE o.accountname
              END AS accountname,
              o.accountcode,
              o.mobile, o.pttypename
            FROM imr_tb_debtor_rights_opd o
            WHERE monthtxt = '$actionopdlistonly' $condition";

    // ดึงข้อมูลชื่อผังบัญชี / สิทธิการเงิน สำหรับแสดงที่หัวตาราง Modal
    $title_acc_name = '';
    $title_acc_code = $id;

    if ($is_target_216 || strpos($id, '1102050101.216') !== false) {
        $title_acc_code = '1102050101.216';
        $title_acc_name = 'ลูกหนี้ค่ารักษา UC - OP บริการเฉพาะ (CR)';
    } elseif ($is_target_309 || strpos($id, '1102050101.309') !== false) {
        $title_acc_code = '1102050101.309';
        $title_acc_name = 'ลูกหนี้ค่ารักษาประกันสังคม - ค่าใช้จ่ายสูง/อุบัติเหตุ/ฉุกเฉิน OP';
    } else {
        $base_code = strpos($id, '_') !== false ? explode('_', $id)[0] : $id;
        $account_info_q = mysqli_query($conn, "SELECT accountcode, accountname FROM imr_tb_debtor_rights_opd WHERE accountcode = '$base_code' LIMIT 1");
        if ($account_info_q && $acc_row = mysqli_fetch_assoc($account_info_q)) {
            $title_acc_name = $acc_row['accountname'];
            $title_acc_code = $acc_row['accountcode'];
        }
    }

    if (strpos($id, '_KIDNEY') !== false) {
        $title_acc_name = str_replace('ลูกหนี้ค่ารักษา', 'ผู้ป่วยไตวายเรื้อรัง', $title_acc_name);
    } elseif (strpos($id, '_HOSP_11504') !== false) {
        $title_acc_name = str_replace('ลูกหนี้ค่ารักษา', '- ลูกหนี้ รพ.ค่าย เบิก นค.', $title_acc_name);
    } elseif (strpos($id, '_HOSP_14429') !== false) {
        $title_acc_name = str_replace('ลูกหนี้ค่ารักษา', '- ลูกหนี้ เทศบาล 1 วัดเหนือ เบิก นค.', $title_acc_name);
    } elseif (strpos($id, '_HOSP_23576') !== false) {
        $title_acc_name = str_replace('ลูกหนี้ค่ารักษา', '- ลูกหนี้ เทศบาล 2 สระสิม เบิก นค.', $title_acc_name);
    }

    $title_suffix = '';
    if (!empty($title_acc_name)) {
        $title_suffix = " ($title_acc_name รหัส $title_acc_code)";
    } elseif (!empty($title_acc_code)) {
        $title_suffix = " (รหัส $title_acc_code)";
    }

    $modal_full_title = '📑 รายงานสรุปลูกหนี้รายตัว ตามสิทธิการเงิน' . $title_suffix;

    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) > 0) {

        $raw_rows = [];
        $vns_to_detect = [];
        while ($r = mysqli_fetch_assoc($result)) {
            if (isset($r['cid'])) $r['cid'] = decrypt_data($r['cid']);
            if (isset($r['tel'])) $r['tel'] = decrypt_data($r['tel']);
            $raw_rows[] = $r;
            $vns_to_detect[] = $r['vn'];
        }

        $base_id = explode('_', $id)[0];
        // ตรวจสอบว่าผังนี้เป็นผังเป้าหมาย CR หรือผังแม่ที่เปิดใช้งาน CR หรือไม่
        $is_cr_target_account_opd = $is_cr_effective && $auto_split_opd && !$is_kidney_click && (
            $is_target_216 ||
            (in_array($base_id, ['1102050101.201', '1102050101.209', '1102050101.203']) && is_cr_parent_account_enabled($cr_config, $base_id))
        );

        // ตรวจสอบว่าผังนี้เป็นผังประกันสังคมที่เปิดใช้งาน SSS หรือไม่
        $is_sss_target_account_opd = $is_sss_effective && $auto_split_sss_opd && !$is_kidney_click && (
            $is_target_309 ||
            (in_array($base_id, ['1102050101.301', '1102050101.303', '1102050101.307']) && is_sss_parent_account_enabled($sss_config, $base_id))
        );

        $cr_map = [];
        $sss_map = [];
        $subgroup_stats = [];

        if ($is_cr_target_account_opd) {
            if (!empty($vns_to_detect) && $conn2) {
                $cr_map = detect_cr_types_for_visit_list($conn2, $vns_to_detect, 'OPD', $cr_config, $my_hospcode, $actionopdlistonly);
            }

            $subgroup_stats = [
                'ALL' => [
                    'id' => 'ALL',
                    'title' => 'ทั้งหมด (All CR)',
                    'short_name' => 'ทั้งหมด',
                    'count' => 0,
                    'debit' => 0.0
                ]
            ];
            $sg_source_opd = isset($cr_config['subgroups_opd']) ? $cr_config['subgroups_opd'] : (isset($cr_config['subgroups']) ? $cr_config['subgroups'] : []);
            if (!empty($sg_source_opd)) {
                foreach ($sg_source_opd as $sg_id => $sg) {
                    if (!is_cr_subgroup_enabled($cr_config, $sg_id, 'OPD', $actionopdlistonly)) continue;
                    $subgroup_stats[$sg_id] = [
                        'id' => $sg_id,
                        'title' => $sg['title'] ?? $sg_id,
                        'short_name' => $sg['short_name'] ?? $sg_id,
                        'count' => 0,
                        'debit' => 0.0
                    ];
                }
            }
        } elseif ($is_sss_target_account_opd) {
            if (!empty($vns_to_detect) && $conn2) {
                $sss_map = detect_sss_types_for_visit_list($conn2, $vns_to_detect, 'OPD', $sss_config, $my_hospcode, $actionopdlistonly);
            }

            $subgroup_stats = [
                'ALL' => [
                    'id' => 'ALL',
                    'title' => 'ทั้งหมด (All SSS)',
                    'short_name' => 'ทั้งหมด',
                    'count' => 0,
                    'debit' => 0.0
                ]
            ];
            $sg_source_sss_opd = isset($sss_config['subgroups_opd']) ? $sss_config['subgroups_opd'] : [];
            if (!empty($sg_source_sss_opd)) {
                foreach ($sg_source_sss_opd as $sg_id => $sg) {
                    if (!is_sss_subgroup_enabled($sss_config, $sg_id, 'OPD', $actionopdlistonly)) continue;
                    $subgroup_stats[$sg_id] = [
                        'id' => $sg_id,
                        'title' => $sg['title'] ?? $sg_id,
                        'short_name' => $sg['short_name'] ?? $sg_id,
                        'count' => 0,
                        'debit' => 0.0
                    ];
                }
            }
        }

        $cr_bd_map = [];
        $sss_bd_map = [];
        if (!empty($vns_to_detect)) {
            $safe_det_vns = "'" . implode("','", array_map(function($v) use ($conn) { return mysqli_real_escape_string($conn, $v); }, $vns_to_detect)) . "'";
            $q_cr_bd = mysqli_query($conn, "SELECT vn, item_amount, general_remain_amount, cr_type, items_data, compensated, bill, billdate, settle_status FROM imr_tb_debtor_cr_breakdown WHERE visit_type = 'OPD' AND vn IN ($safe_det_vns) ORDER BY CASE WHEN bill IS NOT NULL AND TRIM(bill) != '' AND TRIM(bill) != '-' THEN 1 ELSE 2 END ASC, CASE WHEN compensated IS NOT NULL AND compensated > 0 THEN 1 ELSE 2 END ASC, id DESC");
            if ($q_cr_bd) {
                while ($bd = mysqli_fetch_assoc($q_cr_bd)) {
                    $v = $bd['vn'];
                    if (!isset($cr_bd_map[$v]) || (!empty($bd['bill']) && empty($cr_bd_map[$v]['bill']))) {
                        $cr_bd_map[$v] = $bd;
                    }
                }
            }
            $q_sss_bd = mysqli_query($conn, "SELECT vn, item_amount, general_remain_amount, sss_type, items_data, compensated, bill, billdate, settle_status FROM imr_tb_debtor_sss_breakdown WHERE visit_type = 'OPD' AND vn IN ($safe_det_vns) ORDER BY CASE WHEN bill IS NOT NULL AND TRIM(bill) != '' AND TRIM(bill) != '-' THEN 1 ELSE 2 END ASC, CASE WHEN compensated IS NOT NULL AND compensated > 0 THEN 1 ELSE 2 END ASC, id DESC");
            if ($q_sss_bd) {
                while ($bd = mysqli_fetch_assoc($q_sss_bd)) {
                    $v = $bd['vn'];
                    if (!isset($sss_bd_map[$v]) || (!empty($bd['bill']) && empty($sss_bd_map[$v]['bill']))) {
                        $sss_bd_map[$v] = $bd;
                    }
                }
            }
            $cr_stm_map = [];
            $q_cr_stm_opd = mysqli_query($conn, "SELECT vn, rep, bill, billdate, compensated FROM imr_tb_check_invoice WHERE accountcode = '1102050101.216' AND vn IN ($safe_det_vns) ORDER BY CASE WHEN bill IS NOT NULL AND TRIM(bill) != '' AND TRIM(bill) != '-' THEN 1 ELSE 2 END ASC, CASE WHEN compensated IS NOT NULL AND compensated > 0 THEN 1 ELSE 2 END ASC, id DESC");
            if ($q_cr_stm_opd) {
                while ($st = mysqli_fetch_assoc($q_cr_stm_opd)) {
                    $v = $st['vn'];
                    if (!isset($cr_stm_map[$v])) {
                        $cr_stm_map[$v] = $st;
                    } else {
                        if (!empty($st['bill']) && (empty($cr_stm_map[$v]['bill']) || $cr_stm_map[$v]['bill'] === '-')) {
                            $cr_stm_map[$v]['bill'] = $st['bill'];
                            $cr_stm_map[$v]['billdate'] = $st['billdate'];
                        }
                        if (!empty($st['rep']) && empty($cr_stm_map[$v]['rep'])) {
                            $cr_stm_map[$v]['rep'] = $st['rep'];
                        }
                        if (empty($cr_stm_map[$v]['compensated']) && !empty($st['compensated'])) {
                            $cr_stm_map[$v]['compensated'] = $st['compensated'];
                        }
                    }
                }
            }
            $sss_stm_map = [];
            $q_sss_stm_opd = mysqli_query($conn, "SELECT vn, rep, bill, billdate, compensated FROM imr_tb_check_invoice WHERE accountcode = '1102050101.309' AND vn IN ($safe_det_vns) ORDER BY CASE WHEN bill IS NOT NULL AND TRIM(bill) != '' AND TRIM(bill) != '-' THEN 1 ELSE 2 END ASC, CASE WHEN compensated IS NOT NULL AND compensated > 0 THEN 1 ELSE 2 END ASC, id DESC");
            if ($q_sss_stm_opd) {
                while ($st = mysqli_fetch_assoc($q_sss_stm_opd)) {
                    $v = $st['vn'];
                    if (!isset($sss_stm_map[$v])) {
                        $sss_stm_map[$v] = $st;
                    } else {
                        if (!empty($st['bill']) && (empty($sss_stm_map[$v]['bill']) || $sss_stm_map[$v]['bill'] === '-')) {
                            $sss_stm_map[$v]['bill'] = $st['bill'];
                            $sss_stm_map[$v]['billdate'] = $st['billdate'];
                        }
                        if (!empty($st['rep']) && empty($sss_stm_map[$v]['rep'])) {
                            $sss_stm_map[$v]['rep'] = $st['rep'];
                        }
                        if (empty($sss_stm_map[$v]['compensated']) && !empty($st['compensated'])) {
                            $sss_stm_map[$v]['compensated'] = $st['compensated'];
                        }
                    }
                }
            }
            // Fallback: ดึงใบเสร็จและ REP จากรายการอื่นใน imr_tb_check_invoice ของ vn เดียวกัน หรือจาก statement REP เดียวกัน
            $q_vn_bills_o = mysqli_query($conn, "SELECT vn, rep, bill, billdate, compensated FROM imr_tb_check_invoice WHERE vn IN ($safe_det_vns) AND (rep IS NOT NULL AND TRIM(rep) != '' OR (bill IS NOT NULL AND TRIM(bill) != '' AND TRIM(bill) != '-')) ORDER BY id DESC");
            if ($q_vn_bills_o) {
                while ($vb = mysqli_fetch_assoc($q_vn_bills_o)) {
                    $v = $vb['vn'];
                    if (isset($cr_stm_map[$v])) {
                        if (empty($cr_stm_map[$v]['bill']) || $cr_stm_map[$v]['bill'] === '-') {
                            $cr_stm_map[$v]['bill'] = $vb['bill'];
                            $cr_stm_map[$v]['billdate'] = $vb['billdate'];
                        }
                        if (empty($cr_stm_map[$v]['rep'])) {
                            $cr_stm_map[$v]['rep'] = $vb['rep'];
                        }
                    } else {
                        $cr_stm_map[$v] = $vb;
                    }
                    if (isset($sss_stm_map[$v])) {
                        if (empty($sss_stm_map[$v]['bill']) || $sss_stm_map[$v]['bill'] === '-') {
                            $sss_stm_map[$v]['bill'] = $vb['bill'];
                            $sss_stm_map[$v]['billdate'] = $vb['billdate'];
                        }
                        if (empty($sss_stm_map[$v]['rep'])) {
                            $sss_stm_map[$v]['rep'] = $vb['rep'];
                        }
                    } else {
                        $sss_stm_map[$v] = $vb;
                    }
                }
            }

            // Batch query ประวัติการแบ่งจ่าย (Partial Payments) สำหรับทุก VN ในหน้านี้
            $partial_payments_map_opd = [];
            $q_parts_opd = mysqli_query($conn, "SELECT ref_vn_an, SUM(pay_amount) as total_paid, COUNT(*) as pay_count FROM imr_tb_payment_history WHERE ref_vn_an IN ($safe_det_vns) GROUP BY ref_vn_an");
            if ($q_parts_opd) {
                while ($pr = mysqli_fetch_assoc($q_parts_opd)) {
                    $partial_payments_map_opd[$pr['ref_vn_an']] = [
                        'total_paid' => floatval(cleanNum($pr['total_paid'])),
                        'pay_count'  => intval($pr['pay_count'])
                    ];
                }
            }

            // Pre-query REP numbers and Statement compensation across tables for all VNs in safe_det_vns
            $all_rep_map_opd = [];
            $all_stm_comp_map_opd = [];
            $all_stm_bill_map_opd = [];
            $all_stm_billdate_map_opd = [];

            // 1. imr_tb_check_invoice
            $q_all_reps_o = mysqli_query($conn, "SELECT vn, rep, compensated, bill, billdate FROM imr_tb_check_invoice WHERE vn IN ($safe_det_vns) AND ((rep IS NOT NULL AND TRIM(rep) != '') OR (compensated IS NOT NULL AND compensated > 0) OR (bill IS NOT NULL AND TRIM(bill) != '')) ORDER BY id DESC");
            if ($q_all_reps_o) {
                while ($ar = mysqli_fetch_assoc($q_all_reps_o)) {
                    $v = $ar['vn'];
                    if (!isset($all_rep_map_opd[$v]) && !empty($ar['rep'])) {
                        $all_rep_map_opd[$v] = trim($ar['rep']);
                    }
                    if (!isset($all_stm_bill_map_opd[$v]) && !empty($ar['bill']) && trim($ar['bill']) !== '-') {
                        $all_stm_bill_map_opd[$v] = trim($ar['bill']);
                    }
                    if (!isset($all_stm_billdate_map_opd[$v]) && !empty($ar['billdate'])) {
                        $all_stm_billdate_map_opd[$v] = trim($ar['billdate']);
                    }
                    $c_val = floatval(cleanNum($ar['compensated']));
                    if (!isset($all_stm_comp_map_opd[$v])) {
                        $all_stm_comp_map_opd[$v] = $c_val;
                    } else {
                        $all_stm_comp_map_opd[$v] += $c_val;
                    }
                }
            }

            // 2. imr_tb_seamless_dckd
            $q_ckd_reps_o = mysqli_query($conn, "SELECT vn, rep, compensated, bill, billdate FROM imr_tb_seamless_dckd WHERE vn IN ($safe_det_vns) AND ((rep IS NOT NULL AND TRIM(rep) != '') OR (compensated IS NOT NULL AND compensated > 0) OR (bill IS NOT NULL AND TRIM(bill) != '')) ORDER BY id DESC");
            if ($q_ckd_reps_o) {
                while ($cr = mysqli_fetch_assoc($q_ckd_reps_o)) {
                    $v = $cr['vn'];
                    if (empty($all_rep_map_opd[$v]) && !empty($cr['rep'])) {
                        $all_rep_map_opd[$v] = trim($cr['rep']);
                    }
                    if (empty($all_stm_bill_map_opd[$v]) && !empty($cr['bill']) && trim($cr['bill']) !== '-') {
                        $all_stm_bill_map_opd[$v] = trim($cr['bill']);
                    }
                    if (empty($all_stm_billdate_map_opd[$v]) && !empty($cr['billdate'])) {
                        $all_stm_billdate_map_opd[$v] = trim($cr['billdate']);
                    }
                    $c_val = floatval(cleanNum($cr['compensated']));
                    if (!isset($all_stm_comp_map_opd[$v])) {
                        $all_stm_comp_map_opd[$v] = $c_val;
                    } elseif ($c_val > 0 && !isset($all_rep_map_opd[$v])) {
                        $all_stm_comp_map_opd[$v] += $c_val;
                    }
                }
            }

            // 3. imr_tb_seamless_dckd_ofc
            $q_ofc_reps_o = mysqli_query($conn, "SELECT vn, stm_doc, amount FROM imr_tb_seamless_dckd_ofc WHERE vn IN ($safe_det_vns) AND ((stm_doc IS NOT NULL AND TRIM(stm_doc) != '') OR (amount IS NOT NULL AND amount > 0)) ORDER BY id DESC");
            if ($q_ofc_reps_o) {
                while ($or = mysqli_fetch_assoc($q_ofc_reps_o)) {
                    $v = $or['vn'];
                    if (empty($all_rep_map_opd[$v]) && !empty($or['stm_doc'])) {
                        $all_rep_map_opd[$v] = trim($or['stm_doc']);
                    }
                    $c_val = floatval(cleanNum($or['amount']));
                    if (!isset($all_stm_comp_map_opd[$v])) {
                        $all_stm_comp_map_opd[$v] = $c_val;
                    } elseif ($c_val > 0 && empty($all_rep_map_opd[$v])) {
                        $all_stm_comp_map_opd[$v] += $c_val;
                    }
                }
            }
        }

        $all_display_rows = [];

        foreach ($raw_rows as $row) {
            $vn = $row['vn'];
            $row['income_original'] = floatval(cleanNum($row['income']));
            $row['incomediff_original'] = floatval(cleanNum($row['incomediff']));
            $is_transferred_visit = isset($all_cr_visits[$vn]);
            $is_sss_transferred_visit = isset($all_sss_visits[$vn]);

            if ($is_target_216 && !empty($all_cr_visits)) {
                if ($is_transferred_visit) {
                    $vinfo = $all_cr_visits[$vn];
                    if (!empty($vinfo['is_kidney'])) continue;
                    $row['debit'] = $vinfo['cr_amount'];
                    $row['income'] = $vinfo['cr_amount'];
                    $row['incomediff'] = 0.0;
                    $row['cr_origin_acc'] = $vinfo['origin_accountcode'] ?? ($vinfo['origin_account'] ?? '1102050101.201');

                    $saved_cr_items = !empty($cr_bd_map[$vn]['items_data']) ? json_decode($cr_bd_map[$vn]['items_data'], true) : (!empty($vinfo['items']) ? $vinfo['items'] : null);
                    $saved_cr_types = !empty($cr_bd_map[$vn]['cr_type']) ? array_values(array_filter(array_map('trim', explode(',', $cr_bd_map[$vn]['cr_type'])))) : (!empty($vinfo['cr_types']) ? $vinfo['cr_types'] : null);
                    $row['cr_types'] = (!empty($saved_cr_types) && is_array($saved_cr_types)) ? $saved_cr_types : (isset($cr_map[$vn]['cr_types']) ? $cr_map[$vn]['cr_types'] : []);
                    $row['items'] = (!empty($saved_cr_items) && is_array($saved_cr_items)) ? $saved_cr_items : (isset($cr_map[$vn]['items']) ? $cr_map[$vn]['items'] : []);

                    if (isset($cr_bd_map[$vn])) {
                        $row['follow_money'] = cleanNum($cr_bd_map[$vn]['compensated']);
                        $row['bill'] = $cr_bd_map[$vn]['bill'];
                        $row['billdate'] = $cr_bd_map[$vn]['billdate'];
                    } else {
                        $row['follow_money'] = min(cleanNum($row['follow_money']), floatval($vinfo['cr_amount']));
                    }
                } else {
                    $row['cr_origin_acc'] = '1102050101.216';
                    $saved_cr_items = !empty($cr_bd_map[$vn]['items_data']) ? json_decode($cr_bd_map[$vn]['items_data'], true) : null;
                    $saved_cr_types = !empty($cr_bd_map[$vn]['cr_type']) ? array_values(array_filter(array_map('trim', explode(',', $cr_bd_map[$vn]['cr_type'])))) : null;
                    $row['cr_types'] = (!empty($saved_cr_types) && is_array($saved_cr_types)) ? $saved_cr_types : (isset($cr_map[$vn]['cr_types']) ? $cr_map[$vn]['cr_types'] : []);
                    $row['items'] = (!empty($saved_cr_items) && is_array($saved_cr_items)) ? $saved_cr_items : (isset($cr_map[$vn]['items']) ? $cr_map[$vn]['items'] : []);
                    if (isset($cr_bd_map[$vn])) {
                        $row['follow_money'] = cleanNum($cr_bd_map[$vn]['compensated']);
                        $row['bill'] = $cr_bd_map[$vn]['bill'];
                        $row['billdate'] = $cr_bd_map[$vn]['billdate'];
                    }
                }
                $all_display_rows[] = $row;

            } elseif ($is_target_309 && !empty($all_sss_visits)) {
                if ($is_sss_transferred_visit) {
                    $vinfo = $all_sss_visits[$vn];
                    $row['debit'] = $vinfo['sss_amount'];
                    $row['income'] = $vinfo['sss_amount'];
                    $row['incomediff'] = 0.0;
                    $row['sss_origin_acc'] = $vinfo['origin_accountcode'] ?? '1102050101.301';

                    $saved_sss_items = !empty($sss_bd_map[$vn]['items_data']) ? json_decode($sss_bd_map[$vn]['items_data'], true) : (!empty($vinfo['items']) ? $vinfo['items'] : null);
                    $saved_sss_types = !empty($sss_bd_map[$vn]['sss_type']) ? array_values(array_filter(array_map('trim', explode(',', $sss_bd_map[$vn]['sss_type'])))) : (!empty($vinfo['sss_types']) ? $vinfo['sss_types'] : null);
                    $row['sss_types'] = (!empty($saved_sss_types) && is_array($saved_sss_types)) ? $saved_sss_types : (isset($sss_map[$vn]['sss_types']) ? $sss_map[$vn]['sss_types'] : ['SSS-Instrument']);
                    $row['sss_items'] = (!empty($saved_sss_items) && is_array($saved_sss_items)) ? $saved_sss_items : (isset($sss_map[$vn]['items']) ? $sss_map[$vn]['items'] : []);

                    if (isset($sss_bd_map[$vn])) {
                        $row['follow_money'] = cleanNum($sss_bd_map[$vn]['compensated']);
                        $row['bill'] = $sss_bd_map[$vn]['bill'];
                        $row['billdate'] = $sss_bd_map[$vn]['billdate'];
                    } else {
                        $row['follow_money'] = min(cleanNum($row['follow_money']), floatval($vinfo['sss_amount']));
                    }
                } else {
                    $row['sss_origin_acc'] = '1102050101.309';
                    $saved_sss_items = !empty($sss_bd_map[$vn]['items_data']) ? json_decode($sss_bd_map[$vn]['items_data'], true) : null;
                    $saved_sss_types = !empty($sss_bd_map[$vn]['sss_type']) ? array_values(array_filter(array_map('trim', explode(',', $sss_bd_map[$vn]['sss_type'])))) : null;
                    $row['sss_types'] = (!empty($saved_sss_types) && is_array($saved_sss_types)) ? $saved_sss_types : (isset($sss_map[$vn]['sss_types']) ? $sss_map[$vn]['sss_types'] : ['SSS-Instrument']);
                    $row['sss_items'] = (!empty($saved_sss_items) && is_array($saved_sss_items)) ? $saved_sss_items : (isset($sss_map[$vn]['items']) ? $sss_map[$vn]['items'] : []);
                    if (isset($sss_bd_map[$vn])) {
                        $row['follow_money'] = cleanNum($sss_bd_map[$vn]['compensated']);
                        $row['bill'] = $sss_bd_map[$vn]['bill'];
                        $row['billdate'] = $sss_bd_map[$vn]['billdate'];
                    }
                }
                $all_display_rows[] = $row;

            } elseif (!empty($all_cr_visits) && !$is_kidney_click && in_array($id, ['1102050101.201', '1102050101.209', '1102050101.203'])) {
                if ($is_transferred_visit) {
                    $vinfo = $all_cr_visits[$vn];
                    if ($vinfo['is_full_transfer']) {
                        continue;
                    } else {
                        $row['debit'] = isset($cr_bd_map[$vn]['general_remain_amount']) ? floatval(cleanNum($cr_bd_map[$vn]['general_remain_amount'])) : $vinfo['general_remain_amount'];
                        $row['cr_transferred_out'] = isset($cr_bd_map[$vn]['item_amount']) ? floatval(cleanNum($cr_bd_map[$vn]['item_amount'])) : $vinfo['cr_amount'];

                        $saved_cr_items = !empty($cr_bd_map[$vn]['items_data']) ? json_decode($cr_bd_map[$vn]['items_data'], true) : (!empty($vinfo['items']) ? $vinfo['items'] : null);
                        $saved_cr_types = !empty($cr_bd_map[$vn]['cr_type']) ? array_values(array_filter(array_map('trim', explode(',', $cr_bd_map[$vn]['cr_type'])))) : (!empty($vinfo['cr_types']) ? $vinfo['cr_types'] : null);
                        $row['cr_types'] = (!empty($saved_cr_types) && is_array($saved_cr_types)) ? $saved_cr_types : (isset($cr_map[$vn]['cr_types']) ? $cr_map[$vn]['cr_types'] : []);
                        $row['items'] = (!empty($saved_cr_items) && is_array($saved_cr_items)) ? $saved_cr_items : (isset($cr_map[$vn]['items']) ? $cr_map[$vn]['items'] : []);

                        // หักเงินชดเชยที่โอนไปผังลูกออก
                        $cr_comp = isset($cr_bd_map[$vn]) ? cleanNum($cr_bd_map[$vn]['compensated']) : min(cleanNum($row['follow_money']), floatval($vinfo['cr_amount']));
                        $mother_comp = max(0, cleanNum($row['follow_money']) - $cr_comp);
                        $row['follow_money'] = $mother_comp;

                        // ถ้าเลขใบเสร็จในตารางหลักตรงกับใบเสร็จของผังลูก และหนี้ผังแม่ยังไม่จบ ให้เคลียร์เพื่อรอตัดหนี้ผังแม่
                        $child_cr_bill = trim($cr_bd_map[$vn]['bill'] ?? ($cr_stm_map[$vn]['bill'] ?? ($vinfo['bill'] ?? '')));
                        $is_mother_debt_settled = ($mother_comp > 0 && ($row['debit'] - $mother_comp) <= 0.01);
                        if (!empty($child_cr_bill) && !$is_mother_debt_settled) {
                            if (trim($row['bill']) === $child_cr_bill) {
                                $row['bill'] = '';
                                $row['billdate'] = '';
                                if (isset($row['bookno']) && trim($row['bookno']) === $child_cr_bill) {
                                    $row['bookno'] = '';
                                }
                            }
                            if (!empty($row['mobile']) && strpos(trim($row['mobile']), $child_cr_bill) === 0) {
                                $row['mobile'] = '-';
                            }
                        }
                        $all_display_rows[] = $row;
                    }
                } else {
                    $all_display_rows[] = $row;
                }
            } elseif (!empty($all_sss_visits) && !$is_kidney_click && $is_sss_parent_opd) {
                if ($is_sss_transferred_visit) {
                    $vinfo = $all_sss_visits[$vn];
                    if ($vinfo['is_full_transfer']) {
                        continue;
                    } else {
                        $row['debit'] = isset($sss_bd_map[$vn]['general_remain_amount']) ? floatval(cleanNum($sss_bd_map[$vn]['general_remain_amount'])) : $vinfo['general_remain_amount'];
                        $row['sss_transferred_out'] = isset($sss_bd_map[$vn]['item_amount']) ? floatval(cleanNum($sss_bd_map[$vn]['item_amount'])) : $vinfo['sss_amount'];

                        $saved_sss_items = !empty($sss_bd_map[$vn]['items_data']) ? json_decode($sss_bd_map[$vn]['items_data'], true) : (!empty($vinfo['items']) ? $vinfo['items'] : null);
                        $saved_sss_types = !empty($sss_bd_map[$vn]['sss_type']) ? array_values(array_filter(array_map('trim', explode(',', $sss_bd_map[$vn]['sss_type'])))) : (!empty($vinfo['sss_types']) ? $vinfo['sss_types'] : null);
                        $row['sss_types'] = (!empty($saved_sss_types) && is_array($saved_sss_types)) ? $saved_sss_types : (isset($sss_map[$vn]['sss_types']) ? $sss_map[$vn]['sss_types'] : ['SSS-Instrument']);
                        $row['sss_items'] = (!empty($saved_sss_items) && is_array($saved_sss_items)) ? $saved_sss_items : (isset($sss_map[$vn]['items']) ? $sss_map[$vn]['items'] : []);

                        // หักเงินชดเชยที่โอนไปผังลูกออก
                        $sss_comp = isset($sss_bd_map[$vn]) ? cleanNum($sss_bd_map[$vn]['compensated']) : min(cleanNum($row['follow_money']), floatval($vinfo['sss_amount']));
                        $mother_comp = max(0, cleanNum($row['follow_money']) - $sss_comp);
                        $row['follow_money'] = $mother_comp;

                        // ถ้าเลขใบเสร็จในตารางหลักตรงกับใบเสร็จของผังลูก และหนี้ผังแม่ยังไม่จบ ให้เคลียร์เพื่อรอตัดหนี้ผังแม่
                        $child_sss_bill = trim($sss_bd_map[$vn]['bill'] ?? ($vinfo['bill'] ?? ''));
                        $is_mother_debt_settled = ($mother_comp > 0 && ($row['debit'] - $mother_comp) <= 0.01);
                        if (!empty($child_sss_bill) && trim($row['bill']) === $child_sss_bill && !$is_mother_debt_settled) {
                            $row['bill'] = '';
                            $row['billdate'] = '';
                            if (isset($row['bookno']) && trim($row['bookno']) === $child_sss_bill) {
                                $row['bookno'] = '';
                            }
                        }
                        $all_display_rows[] = $row;
                    }
                } else {
                    $all_display_rows[] = $row;
                }
            } else {
                $all_display_rows[] = $row;
            }
        }

        $i=0; $income=0; $incomediff=0; $debit=0; $follow_money=0; $compensatedaa=0;

        $parseThaiDate = function($dateStr) {
            return parseThaiDate($dateStr);
        };

        foreach ($all_display_rows as $row) {
            $i++;
            $vn = $row['vn'];

            $is_row_kidney = ($is_kidney_click || strpos($row["pttypename"], 'ฟอกไต') !== false || strpos($row["pttypename"], 'ไต') !== false);
            $row_color = $is_row_kidney ? 'style="color: #cd641f;"' : '';

            // ให้ความสำคัญกับ $row['items'] และ $row['cr_types'] ที่ล็อกจาก breakdown ก่อน
            $cr_types = !empty($row['cr_types']) ? $row['cr_types'] : (isset($cr_map[$vn]['cr_types']) ? $cr_map[$vn]['cr_types'] : []);
            $cr_items = !empty($row['items']) ? $row['items'] : (isset($cr_map[$vn]['items']) ? $cr_map[$vn]['items'] : []);
            $sss_types = !empty($row['sss_types']) ? $row['sss_types'] : (isset($sss_map[$vn]['sss_types']) ? $sss_map[$vn]['sss_types'] : []);
            $sss_items = !empty($row['sss_items']) ? $row['sss_items'] : (isset($sss_map[$vn]['items']) ? $sss_map[$vn]['items'] : []);

            $all_subtypes = array_unique(array_merge($cr_types, $sss_types));
            $cr_type_str = implode(',', $all_subtypes);

            // 🌟 คำนวณยอดเงินแยกตามกลุ่มย่อย CR จากรายการ items จริง เพื่อป้องกันการปนกันของยอดเงิน
            $cr_subgroup_amounts = [];
            if (!empty($cr_items)) {
                foreach ($cr_items as $cit) {
                    $ctype = trim((string)($cit['cr_type'] ?? ''));
                    if (!empty($ctype)) {
                        if (!isset($cr_subgroup_amounts[$ctype])) {
                            $cr_subgroup_amounts[$ctype] = 0.0;
                        }
                        $cr_subgroup_amounts[$ctype] += floatval(cleanNum($cit['amount'] ?? 0));
                    }
                }
            }
            if (!empty($cr_types)) {
                $allocated_sum = array_sum($cr_subgroup_amounts);
                $unallocated = max(0, floatval(cleanNum($row['debit'])) - $allocated_sum);
                $zero_types = [];
                foreach ($cr_types as $ct) {
                    if (!isset($cr_subgroup_amounts[$ct]) || $cr_subgroup_amounts[$ct] <= 0.001) {
                        $zero_types[] = $ct;
                    }
                }
                if ($unallocated > 0 && !empty($zero_types)) {
                    $each_amt = $unallocated / count($zero_types);
                    foreach ($zero_types as $zt) {
                        $cr_subgroup_amounts[$zt] = $each_amt;
                    }
                }
            }

            // คำนวณยอดเงินแยกตามกลุ่มย่อย SSS
            $sss_subgroup_amounts = [];
            if (!empty($sss_items)) {
                foreach ($sss_items as $sit) {
                    $stype = trim((string)($sit['cr_type'] ?? ''));
                    if (!empty($stype)) {
                        if (!isset($sss_subgroup_amounts[$stype])) {
                            $sss_subgroup_amounts[$stype] = 0.0;
                        }
                        $sss_subgroup_amounts[$stype] += floatval(cleanNum($sit['amount'] ?? 0));
                    }
                }
            }
            if (!empty($sss_types)) {
                $allocated_sum_s = array_sum($sss_subgroup_amounts);
                $unallocated_s = max(0, floatval(cleanNum($row['debit'])) - $allocated_sum_s);
                $zero_types_s = [];
                foreach ($sss_types as $st) {
                    if (!isset($sss_subgroup_amounts[$st]) || $sss_subgroup_amounts[$st] <= 0.001) {
                        $zero_types_s[] = $st;
                    }
                }
                if ($unallocated_s > 0 && !empty($zero_types_s)) {
                    $each_amt_s = $unallocated_s / count($zero_types_s);
                    foreach ($zero_types_s as $zs) {
                        $sss_subgroup_amounts[$zs] = $each_amt_s;
                    }
                }
            }

            if ($is_cr_target_account_opd) {
                $subgroup_stats['ALL']['count']++;
                $subgroup_stats['ALL']['debit'] += cleanNum($row['debit']);
                foreach ($cr_types as $ct) {
                    if (isset($subgroup_stats[$ct])) {
                        $subgroup_stats[$ct]['count']++;
                        $sg_amt = isset($cr_subgroup_amounts[$ct]) && $cr_subgroup_amounts[$ct] > 0 
                            ? $cr_subgroup_amounts[$ct] 
                            : cleanNum($row['debit']);
                        $subgroup_stats[$ct]['debit'] += $sg_amt;
                    }
                }
            } elseif ($is_sss_target_account_opd) {
                $subgroup_stats['ALL']['count']++;
                $subgroup_stats['ALL']['debit'] += cleanNum($row['debit']);
                foreach ($sss_types as $st) {
                    if (isset($subgroup_stats[$st])) {
                        $subgroup_stats[$st]['count']++;
                        $sg_amt = isset($sss_subgroup_amounts[$st]) && $sss_subgroup_amounts[$st] > 0 
                            ? $sss_subgroup_amounts[$st] 
                            : cleanNum($row['debit']);
                        $subgroup_stats[$st]['debit'] += $sg_amt;
                    }
                }
            }

            $cr_badge_html = '';
            if ($is_cr_target_account_opd && (!empty($cr_types) || !empty($row['cr_origin_acc']) || !empty($row['cr_transferred_out']))) {
                $original_debit_display = 0.0;
                $cr_amt_display = 0.0;
                $remain_debit_display = 0.0;

                // ถ้ายอดถูกบันทึกลง breakdown แล้ว ให้ล็อคยอดตาม breakdown เสมอ
                if (isset($cr_bd_map[$vn])) {
                    $cr_amt_display = floatval($cr_bd_map[$vn]['item_amount']);
                    $remain_debit_display = floatval($cr_bd_map[$vn]['general_remain_amount']);
                    $original_debit_display = $remain_debit_display + $cr_amt_display;
                } elseif ($is_target_216) {
                    $cr_amt_display = floatval(cleanNum($row['debit']));
                    if (isset($all_cr_visits[$vn])) {
                        $v_info = $all_cr_visits[$vn];
                        $original_debit_display = floatval($v_info['original_debit'] ?? ($v_info['cr_amount'] + $v_info['general_remain_amount']));
                        $remain_debit_display = floatval($v_info['general_remain_amount'] ?? 0);
                    } else {
                        $original_debit_display = $cr_amt_display;
                        $remain_debit_display = 0.0;
                    }
                } elseif (!empty($row['cr_transferred_out']) && $row['cr_transferred_out'] > 0) {
                    // ฝั่งแม่ที่มีการตัดยอด CR ออกไป
                    $cr_amt_display = floatval($row['cr_transferred_out']);
                    $remain_debit_display = floatval(cleanNum($row['debit']));
                    $original_debit_display = $remain_debit_display + $cr_amt_display;
                } else {
                    $original_debit_display = floatval(cleanNum($row['debit']));
                    $cr_amt_display = floatval(cleanNum($row['debit']));
                    $remain_debit_display = 0.0;
                }

                $cr_payload_data = [
                    'vn' => (string)$row['vn'],
                    'hn' => (string)($row['hn'] ?? ''),
                    'ptname' => (string)($row['ptname'] ?? ''),
                    'vstdate' => (string)($row['vstdate'] ?? ''),
                    'pttypename' => (string)($row['pttypename'] ?? ''),
                    'hospmain' => '',
                    'income' => floatval(cleanNum($row['income_original'] ?? ($row['income'] ?? $original_debit_display))),
                    'paid' => floatval(cleanNum($row['incomediff_original'] ?? ($row['incomediff'] ?? 0))),
                    'debit' => $original_debit_display,
                    'origin_acc' => (string)($row['cr_origin_acc'] ?? $row['accountcode']),
                    'target_acc' => '1102050101.216',
                    'cr_types' => $cr_types,
                    'cr_amount' => $cr_amt_display,
                    'remain_debit' => $remain_debit_display,
                    'items' => $cr_items
                ];
                $payload_json_str = htmlspecialchars(json_encode($cr_payload_data, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');

                foreach ($cr_types as $ct) {
                    $ct_amt = isset($cr_subgroup_amounts[$ct]) ? floatval($cr_subgroup_amounts[$ct]) : 0;
                    $ct_amt_label = ($ct_amt > 0) ? ' (฿' . number_format($ct_amt, 2) . ')' : '';
                    $cr_badge_html .= ' <span class="badge bg-label-primary font-monospace py-0 px-1 cr-item-badge-click cr-subgroup-badge" data-cr-subgroup="' . htmlspecialchars($ct) . '" data-filter-subgroup="' . htmlspecialchars($ct) . '" style="font-size:11px; cursor:pointer;" data-cr-payload="' . $payload_json_str . '" onclick="openCrPatientBreakdownModal(this, \'' . htmlspecialchars($ct, ENT_QUOTES) . '\')" title="คลิกดูรายการเฉพาะกลุ่ม ' . htmlspecialchars($ct) . $ct_amt_label . '">' . htmlspecialchars($ct) . '</span>';
                }

                if (!empty($row['cr_origin_acc']) && $row['cr_origin_acc'] !== '1102050101.216') {
                    $orig_short = str_replace('1102050101.', '.', $row['cr_origin_acc']);
                    $cr_badge_html .= ' <span class="badge bg-label-info font-monospace py-0 px-1 cr-item-badge-click cr-subgroup-badge cr-badge-all" data-filter-subgroup="ALL" style="font-size:10px; cursor:pointer;" data-cr-payload="' . $payload_json_str . '" onclick="openCrPatientBreakdownModal(this, \'ALL\')" title="โอนมาจากผัง ' . htmlspecialchars($row['cr_origin_acc']) . ' (คลิกเพื่อดูทุกกลุ่มย่อยที่โอนมา)"><i class="bx bx-transfer-alt"></i> โอนจาก ' . htmlspecialchars($orig_short) . '</span>';
                } elseif (!empty($row['cr_transferred_out']) && $row['cr_transferred_out'] > 0) {
                    $cr_badge_html .= ' <span class="badge bg-label-warning font-monospace py-0 px-1 cr-item-badge-click cr-subgroup-badge cr-badge-all" data-filter-subgroup="ALL" style="font-size:10px; cursor:pointer;" data-cr-payload="' . $payload_json_str . '" onclick="openCrPatientBreakdownModal(this, \'ALL\')" title="ตัดยอด CR ออกไปผัง .216 จำนวน ฿' . number_format($row['cr_transferred_out'], 2) . ' (คลิกเพื่อดูรายการ)"><i class="bx bx-cut"></i> ตัด CR -฿' . number_format($row['cr_transferred_out'], 2) . '</span>';
                }
            }

            // SSS Badge & Breakdown Payload
            $sss_types = !empty($row['sss_types']) ? $row['sss_types'] : (isset($sss_map[$vn]['sss_types']) ? $sss_map[$vn]['sss_types'] : []);
            $sss_items = !empty($row['sss_items']) ? $row['sss_items'] : (isset($sss_map[$vn]['items']) ? $sss_map[$vn]['items'] : []);

            if ($is_sss_target_account_opd && (!empty($sss_types) || !empty($row['sss_origin_acc']) || !empty($row['sss_transferred_out']))) {
                $original_debit_sss = 0.0;
                $sss_amt_display = 0.0;
                $remain_debit_sss = 0.0;

                // ถ้ายอดถูกบันทึกลง breakdown แล้ว ให้ล็อคยอดตาม breakdown เสมอ
                if (isset($sss_bd_map[$vn])) {
                    $sss_amt_display = floatval($sss_bd_map[$vn]['item_amount']);
                    $remain_debit_sss = floatval($sss_bd_map[$vn]['general_remain_amount']);
                    $original_debit_sss = $remain_debit_sss + $sss_amt_display;
                } elseif ($is_target_309) {
                    $sss_amt_display = floatval(cleanNum($row['debit']));
                    if (isset($all_sss_visits[$vn])) {
                        $v_info = $all_sss_visits[$vn];
                        $original_debit_sss = floatval($v_info['original_debit'] ?? ($v_info['sss_amount'] + $v_info['general_remain_amount']));
                        $remain_debit_sss = floatval($v_info['general_remain_amount'] ?? 0);
                    } else {
                        $original_debit_sss = $sss_amt_display;
                        $remain_debit_sss = 0.0;
                    }
                } elseif (!empty($row['sss_transferred_out']) && $row['sss_transferred_out'] > 0) {
                    $sss_amt_display = floatval($row['sss_transferred_out']);
                    $remain_debit_sss = floatval(cleanNum($row['debit']));
                    $original_debit_sss = $remain_debit_sss + $sss_amt_display;
                } else {
                    $original_debit_sss = floatval(cleanNum($row['debit']));
                    $sss_amt_display = floatval(cleanNum($row['debit']));
                    $remain_debit_sss = 0.0;
                }

                $sss_payload_data = [
                    'vn' => (string)$row['vn'],
                    'hn' => (string)($row['hn'] ?? ''),
                    'ptname' => (string)($row['ptname'] ?? ''),
                    'vstdate' => (string)($row['vstdate'] ?? ''),
                    'pttypename' => (string)($row['pttypename'] ?? ''),
                    'hospmain' => '',
                    'income' => floatval(cleanNum($row['income_original'] ?? ($row['income'] ?? $original_debit_sss))),
                    'paid' => floatval(cleanNum($row['incomediff_original'] ?? ($row['incomediff'] ?? 0))),
                    'debit' => $original_debit_sss,
                    'origin_acc' => (string)($row['sss_origin_acc'] ?? $row['accountcode']),
                    'target_acc' => '1102050101.309',
                    'sss_types' => $sss_types,
                    'sss_amount' => $sss_amt_display,
                    'remain_debit' => $remain_debit_sss,
                    'items' => $sss_items
                ];
                $sss_payload_json_str = htmlspecialchars(json_encode($sss_payload_data, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');

                foreach ($sss_types as $st) {
                    $st_amt = isset($sss_subgroup_amounts[$st]) ? floatval($sss_subgroup_amounts[$st]) : 0;
                    $st_amt_label = ($st_amt > 0) ? ' (฿' . number_format($st_amt, 2) . ')' : '';
                    $cr_badge_html .= ' <span class="badge bg-label-primary font-monospace py-0 px-1 sss-item-badge-click cr-subgroup-badge" data-cr-subgroup="' . htmlspecialchars($st) . '" data-filter-subgroup="' . htmlspecialchars($st) . '" style="font-size:11px; cursor:pointer;" data-sss-payload="' . $sss_payload_json_str . '" onclick="openSssPatientBreakdownModal(this)" title="คลิกดูรายการ Instrument ประกันสังคม ' . htmlspecialchars($st) . $st_amt_label . '">' . htmlspecialchars($st) . '</span>';
                }

                if (!empty($row['sss_origin_acc']) && $row['sss_origin_acc'] !== '1102050101.309') {
                    $orig_short = str_replace('1102050101.', '.', $row['sss_origin_acc']);
                    $cr_badge_html .= ' <span class="badge bg-label-info font-monospace py-0 px-1 sss-item-badge-click cr-subgroup-badge cr-badge-all" data-filter-subgroup="ALL" style="font-size:10px; cursor:pointer;" data-sss-payload="' . $sss_payload_json_str . '" onclick="openSssPatientBreakdownModal(this)" title="โอนมาจากผัง ' . htmlspecialchars($row['sss_origin_acc']) . '"><i class="bx bx-transfer-alt"></i> โอนจาก ' . htmlspecialchars($orig_short) . '</span>';
                } elseif (!empty($row['sss_transferred_out']) && $row['sss_transferred_out'] > 0) {
                    $cr_badge_html .= ' <span class="badge bg-label-warning font-monospace py-0 px-1 sss-item-badge-click cr-subgroup-badge cr-badge-all" data-filter-subgroup="ALL" style="font-size:10px; cursor:pointer;" data-sss-payload="' . $sss_payload_json_str . '" onclick="openSssPatientBreakdownModal(this)" title="ตัดยอด Instrument ออกไปผัง .309 จำนวน ฿' . number_format($row['sss_transferred_out'], 2) . '"><i class="bx bx-cut"></i> ตัด Instrument -฿' . number_format($row['sss_transferred_out'], 2) . '</span>';
                }
            }

            // 🌟 คำนวณยอดเงินชดเชยและดึงใบเสร็จแยกตามกลุ่มย่อย CR (OPD)
            $cr_subgroup_comps_o = [];
            $child_cr_total_comp_o = 0.0;
            if (isset($cr_bd_map[$vn]) && !empty($cr_bd_map[$vn]['compensated'])) {
                $child_cr_total_comp_o = floatval(cleanNum($cr_bd_map[$vn]['compensated']));
            } elseif (isset($cr_stm_map[$vn]) && !empty($cr_stm_map[$vn]['compensated'])) {
                $child_cr_total_comp_o = floatval(cleanNum($cr_stm_map[$vn]['compensated']));
            } elseif ($is_target_216) {
                $child_cr_total_comp_o = floatval(cleanNum($row['follow_money']));
            }

            if (!empty($cr_types)) {
                $exact_matched_type_o = null;
                foreach ($cr_types as $ct) {
                    $sg_amt = isset($cr_subgroup_amounts[$ct]) ? floatval($cr_subgroup_amounts[$ct]) : 0.0;
                    if ($child_cr_total_comp_o > 0 && abs($sg_amt - $child_cr_total_comp_o) < 0.01) {
                        $exact_matched_type_o = $ct;
                        break;
                    }
                }
                if ($exact_matched_type_o !== null) {
                    foreach ($cr_types as $ct) {
                        $cr_subgroup_comps_o[$ct] = ($ct === $exact_matched_type_o) ? $child_cr_total_comp_o : 0.0;
                    }
                } else {
                    $allocated_comp_so_far_o = 0.0;
                    foreach ($cr_types as $ct) {
                        $sg_amt = isset($cr_subgroup_amounts[$ct]) ? floatval($cr_subgroup_amounts[$ct]) : 0.0;
                        if (count($cr_types) === 1) {
                            $c_comp = min($child_cr_total_comp_o, $sg_amt);
                        } else {
                            $remain_comp = max(0.0, $child_cr_total_comp_o - $allocated_comp_so_far_o);
                            $c_comp = min($remain_comp, $sg_amt);
                        }
                        $cr_subgroup_comps_o[$ct] = $c_comp;
                        $allocated_comp_so_far_o += $c_comp;
                    }
                }
            }

            // ใบเสร็จและวันที่ของผังลูก CR (OPD)
            $child_cr_bill_o = '';
            $child_cr_billdate_o = '';
            $child_cr_rep_o = '';
            if (isset($cr_bd_map[$vn])) {
                $child_cr_bill_o = trim($cr_bd_map[$vn]['bill'] ?? '');
                $child_cr_billdate_o = trim($cr_bd_map[$vn]['billdate'] ?? '');
            }
            if (empty($child_cr_bill_o) || $child_cr_bill_o === '-' || $child_cr_bill_o === '0000/0000') {
                if (isset($cr_stm_map[$vn])) {
                    $child_cr_bill_o = trim($cr_stm_map[$vn]['bill'] ?? '');
                    $child_cr_billdate_o = trim($cr_stm_map[$vn]['billdate'] ?? '');
                }
            }
            if ($child_cr_bill_o === '-' || $child_cr_bill_o === '0000/0000') {
                $child_cr_bill_o = '';
                $child_cr_billdate_o = '';
            }

            // 🌟 ดึงเลขที่หนังสือ REP จาก Statement ของ CR เสมอ (ไม่ว่าจะติดบิลแล้วหรือไม่)
            if (isset($cr_stm_map[$vn]['rep']) && !empty($cr_stm_map[$vn]['rep'])) {
                $child_cr_rep_o = trim($cr_stm_map[$vn]['rep']);
            } elseif (isset($all_rep_map_opd[$vn]) && !empty($all_rep_map_opd[$vn])) {
                $child_cr_rep_o = trim($all_rep_map_opd[$vn]);
            }

            // SSS subgroup comps and bill (OPD)
            $sss_subgroup_comps_o = [];
            $child_sss_total_comp_o = 0.0;
            if (isset($sss_bd_map[$vn]) && !empty($sss_bd_map[$vn]['compensated'])) {
                $child_sss_total_comp_o = floatval(cleanNum($sss_bd_map[$vn]['compensated']));
            } elseif (isset($sss_stm_map[$vn]) && !empty($sss_stm_map[$vn]['compensated'])) {
                $child_sss_total_comp_o = floatval(cleanNum($sss_stm_map[$vn]['compensated']));
            } elseif ($is_target_309) {
                $child_sss_total_comp_o = floatval(cleanNum($row['follow_money']));
            }
            if (!empty($sss_types)) {
                foreach ($sss_types as $st) {
                    $sg_amt_so = isset($sss_subgroup_amounts[$st]) ? floatval($sss_subgroup_amounts[$st]) : 0.0;
                    $sss_subgroup_comps_o[$st] = min($child_sss_total_comp_o, $sg_amt_so);
                }
            }
            $child_sss_bill_o = trim($sss_bd_map[$vn]['bill'] ?? ($sss_stm_map[$vn]['bill'] ?? ''));
            $child_sss_billdate_o = trim($sss_bd_map[$vn]['billdate'] ?? ($sss_stm_map[$vn]['billdate'] ?? ''));
            $child_sss_rep_o = '';
            if (isset($sss_stm_map[$vn]['rep']) && !empty($sss_stm_map[$vn]['rep'])) {
                $child_sss_rep_o = trim($sss_stm_map[$vn]['rep']);
            } elseif (isset($all_rep_map_opd[$vn]) && !empty($all_rep_map_opd[$vn])) {
                $child_sss_rep_o = trim($all_rep_map_opd[$vn]);
            }
            if ($child_sss_bill_o === '-' || $child_sss_bill_o === '0000/0000') {
                $child_sss_bill_o = '';
                $child_sss_billdate_o = '';
            }

            $is_acc_203_manual_only = (!$is_target_216 && !$is_target_309 && ($base_id === '1102050101.203' || ($row['accountcode'] ?? '') === '1102050101.203'));
            $is_acc_201_capitation = (!$is_target_216 && !$is_target_309 && ($base_id === '1102050101.201' || ($row['accountcode'] ?? '') === '1102050101.201'));
            if ($is_acc_203_manual_only && cleanNum($row['follow_money']) <= 0) {
                // ป้องกันกรณีผัง 1102050101.203 มีใบเสร็จหรือ mobile จาก STM ตกค้างโดยยังไม่เคยคีย์ตัดรายตัว
                $stm_bill_chk_203 = trim($all_stm_bill_map_opd[$vn] ?? ($cr_stm_map[$vn]['bill'] ?? ''));
                if (!empty($stm_bill_chk_203)) {
                    if (trim($row['bill'] ?? '') === $stm_bill_chk_203) {
                        $row['bill'] = '';
                        $row['billdate'] = '';
                    }
                    if (!empty($row['mobile']) && strpos(trim($row['mobile']), $stm_bill_chk_203) === 0) {
                        $row['mobile'] = '-';
                    }
                }
            }

            $child_bill_final_o = !empty($child_cr_bill_o) ? $child_cr_bill_o : $child_sss_bill_o;
            $child_billdate_final_o = !empty($child_cr_billdate_o) ? $child_cr_billdate_o : $child_sss_billdate_o;

            if ($is_target_216) {
                $child_rep_final_o = !empty($child_cr_rep_o) ? $child_cr_rep_o : (isset($all_rep_map_opd[$vn]) ? trim($all_rep_map_opd[$vn]) : '');
                $rep_show_o = $child_rep_final_o;
            } elseif ($is_target_309) {
                $child_rep_final_o = !empty($child_sss_rep_o) ? $child_sss_rep_o : (isset($all_rep_map_opd[$vn]) ? trim($all_rep_map_opd[$vn]) : '');
                $rep_show_o = $child_rep_final_o;
            } elseif ($is_acc_203_manual_only || $is_acc_201_capitation) {
                // ผัง 1102050101.203 ตัดหนี้รายตัวเท่านั้น / ผัง 1102050101.201 เหมาจ่ายรายหัว ไม่แสดงเลข REP จาก STM
                $child_rep_final_o = '';
                $rep_show_o = '';
                $child_bill_final_o = '';
                $child_billdate_final_o = '';
                $cr_subgroup_comps_o = [];
            } else {
                $child_rep_final_o = !empty($child_cr_rep_o) ? $child_cr_rep_o : (!empty($child_sss_rep_o) ? $child_sss_rep_o : ($all_rep_map_opd[$vn] ?? ''));
                $rep_show_o = !empty($child_rep_final_o) ? $child_rep_final_o : (!empty($row['rep']) ? $row['rep'] : ($all_rep_map_opd[$vn] ?? ''));
            }

            $all_subgroup_amounts = array_merge($cr_subgroup_amounts, $sss_subgroup_amounts);
            $amounts_json = htmlspecialchars(json_encode($all_subgroup_amounts, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
            $all_subgroup_comps_o = array_merge($cr_subgroup_comps_o, $sss_subgroup_comps_o);
            $comps_json_o = htmlspecialchars(json_encode($all_subgroup_comps_o, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');

            $vn = $row["vn"];
            $paid_partial_o = isset($partial_payments_map_opd[$vn]) ? floatval($partial_payments_map_opd[$vn]['total_paid']) : 0.0;
            if ($paid_partial_o == 0.0) {
                $chk_p = mysqli_query($conn, "SELECT SUM(pay_amount) as total_paid FROM imr_tb_payment_history WHERE ref_vn_an = '$vn'");
                if ($chk_p && $rp = mysqli_fetch_assoc($chk_p)) {
                    $paid_partial_o = floatval(cleanNum($rp['total_paid']));
                }
            }

            $orig_income_o = floatval(cleanNum($row["income"]));
            $orig_incomediff_o = floatval(cleanNum($row["incomediff"]));
            $orig_debit_o = floatval(cleanNum($row["debit"]));

            if ($paid_partial_o > 0) {
                $display_incomediff_o = $orig_incomediff_o + $paid_partial_o;
                $display_debit_o = max(0.0, $orig_debit_o - $paid_partial_o);
            } else {
                $display_incomediff_o = $orig_incomediff_o;
                $display_debit_o = $orig_debit_o;
            }

            // ตรวจสอบสถานะการตัดหนี้ด้วย Statement (STM) - ยกเว้นผัง 1102050101.203 ที่ตัดหนี้รายตัวเท่านั้น และ 1102050101.201 เหมาจ่ายรายหัว
            $is_stm_cut_o = false;
            $stm_comp_o = null;
            if (!$is_acc_203_manual_only && !$is_acc_201_capitation) {
                if (!empty($rep_show_o)) {
                    $is_stm_cut_o = true;
                }
                if (isset($all_stm_comp_map_opd[$vn])) {
                    $stm_comp_o = $all_stm_comp_map_opd[$vn];
                    $is_stm_cut_o = true;
                } elseif (isset($cr_stm_map[$vn]['compensated']) && cleanNum($cr_stm_map[$vn]['compensated']) > 0) {
                    $stm_comp_o = floatval(cleanNum($cr_stm_map[$vn]['compensated']));
                    $is_stm_cut_o = true;
                } elseif (isset($sss_stm_map[$vn]['compensated']) && cleanNum($sss_stm_map[$vn]['compensated']) > 0) {
                    $stm_comp_o = floatval(cleanNum($sss_stm_map[$vn]['compensated']));
                    $is_stm_cut_o = true;
                }
            }

            echo '  <tr class="main-patient-row" data-cr-type="' . htmlspecialchars($cr_type_str) . '" data-cr-amounts="' . $amounts_json . '" data-cr-comps="' . $comps_json_o . '" data-cr-bill="' . htmlspecialchars($child_bill_final_o, ENT_QUOTES, 'UTF-8') . '" data-cr-billdate="' . htmlspecialchars($child_billdate_final_o, ENT_QUOTES, 'UTF-8') . '" data-cr-rep="' . htmlspecialchars($child_rep_final_o, ENT_QUOTES, 'UTF-8') . '" data-full-debit="' . $display_debit_o . '" data-orig-debit="' . $orig_debit_o . '" data-paid-partial="' . $paid_partial_o . '" data-full-income="' . $orig_income_o . '" data-stm-locked="' . ($is_stm_cut_o ? 'true' : 'false') . '" '.$row_color.'>
                      <td style="text-align: center;"><input type="checkbox" name="select[]" value="'.$row["vn"].'" style=" width: 20px; height: 20px;"></td>';

            // =================================================================
            // CASE 1: มีเลข Bill ในตารางหลักแล้ว (จบการตามหนี้เบื้องต้น)
            // =================================================================
            if($row["bill"]){

                 $days_show = "-";
                 if(!empty($row["vstdate"])){
                     $start = $parseThaiDate($row["vstdate"]);
                     $end = new DateTime();
                     $found_end_date = false;

                     if(!empty($row["billdate"])){
                         $chkDate = $parseThaiDate($row["billdate"]);
                         if($chkDate) {
                             $end = $chkDate;
                             $found_end_date = true;
                         }
                     }

                     if(!$found_end_date && !empty($row["mobile"])){
                         $chkDateMobile = $parseThaiDate($row["mobile"]);
                         if($chkDateMobile) {
                             $end = $chkDateMobile;
                         }
                     }

                     if($start){
                         $diff = $start->diff($end);
                         $days_show = number_format($diff->days) . " วัน";
                     }
                 }

                 $vn_check = $row["vn"];
                 $chk_history = mysqli_query($conn, "SELECT id FROM imr_tb_payment_history WHERE ref_vn_an = '$vn_check' LIMIT 1");
                 $is_partial = (mysqli_num_rows($chk_history) > 0);

                 if ($is_partial) {
// กรณีมีการแบ่งจ่ายชำระหนี้: ให้ตรวจสอบยอดหนี้คงเหลือจริง
                     $balance_check = $display_debit_o;
                     if ($balance_check <= 0.01) {
                         $show_bill_main = format_debtor_bill_no($row["bill"]);
                         $show_date_main = $row["billdate"];
                         $bg_color_main  = 'background: #e6ffe6;'; // เขียวอ่อน = จ่ายครบแล้ว
                     } else {
                         // จ่ายหนี้ยังไม่ครบ -> ปล่อยว่างบิลและวันที่หลักเพื่อให้แสดงเฉพาะงวดแบ่งจ่าย
                         $show_bill_main = "";
                         $show_date_main = "";
                         $bg_color_main  = 'background: #fff5e7;';
                     }
                 } else {
                     $show_bill_main = format_debtor_bill_no($row["bill"]);
                     $show_date_main = $row["billdate"];
                     $bg_color_main  = 'background: #fff5e7;';
                 }

                 if ($is_acc_201_capitation) {
                     $show_comp_main_o = 0.0;
                 } elseif ($is_stm_cut_o && $stm_comp_o !== null) {
                     $show_comp_main_o = $stm_comp_o;
                 } else {
                     $show_comp_main_o = cleanNum($row["follow_money"]);
                 }

                 if ($is_stm_cut_o) {
                     if (empty($show_bill_main) && !empty($all_stm_bill_map_opd[$vn])) {
                         $show_bill_main = format_debtor_bill_no($all_stm_bill_map_opd[$vn]);
                     }
                     if (empty($show_date_main) && !empty($all_stm_billdate_map_opd[$vn])) {
                         $show_date_main = $all_stm_billdate_map_opd[$vn];
                     }
                     $cell_comp_attr_o = 'style="text-align: center;padding: 0px;background: #ffffff;" data-stm-locked="true" title="รายการนี้ตัดหนี้ด้วย Statement REP ' . htmlspecialchars($rep_show_o, ENT_QUOTES, 'UTF-8') . ' ไม่สามารถแก้ไขได้"';
                     $cell_bill_attr_o = 'class="mask-bill" style="text-align: center;background: #ffffff;" data-stm-locked="true" title="รายการนี้ตัดหนี้ด้วย Statement REP ' . htmlspecialchars($rep_show_o, ENT_QUOTES, 'UTF-8') . ' ไม่สามารถแก้ไขได้"';
                     $cell_date_attr_o = 'class="mask-date" style="text-align: center;background: #ffffff;" data-stm-locked="true" title="รายการนี้ตัดหนี้ด้วย Statement REP ' . htmlspecialchars($rep_show_o, ENT_QUOTES, 'UTF-8') . ' ไม่สามารถแก้ไขได้"';
                     $compensatedaa += cleanNum($show_comp_main_o);
                 } else {
                     $cell_comp_attr_o = 'style="text-align: center;padding: 0px;background: #fff5e7;" contenteditable data-data1="'.$row["vn"].'"';
                     $cell_bill_attr_o = 'class="mask-bill" style="text-align: center;'.$bg_color_main.'" contenteditable data-data2="'.$row["vn"].'"';
                     $cell_date_attr_o = 'class="mask-date" style="text-align: center;'.$bg_color_main.'" contenteditable data-data3="'.$row["vn"].'"';
                     $follow_money += cleanNum($show_comp_main_o);
                 }

                 echo ' <td style="text-align: center;">'.$i.'</td>
                        <td style="text-align: center;">'.$row["vn"].'</td>
                        <td style="text-align: center;">'.$row["cid"].'</td>
                        <td>'.$row["ptname"].$cr_badge_html.'</td>
                        <td>'.$row["pttypename"].'</td>
                        <td style="text-align: center;">'.$row["vstdate"].'</td>
                        <td style="text-align: center;">'.$days_show.'</td>
                        <td style="text-align: right;">'.formatMoney($orig_income_o, 2).'</td>
                        <td style="text-align: right;">'.formatMoney($display_incomediff_o, 2).'</td>
                        <td style="text-align: right;">'.formatMoney($display_debit_o, 2).'</td>
                        <td ' . $cell_comp_attr_o . '>' . formatMoney($show_comp_main_o, 2) . '</td>
                        <td ' . $cell_bill_attr_o . '>' . $show_bill_main . '</td>
                        <td ' . $cell_date_attr_o . '>' . $show_date_main . '</td>
                        <td style="text-align: center;padding: 0px;background: #fff;" >'.$rep_show_o.'</td>
                        <td style="text-align: center;padding: 0px;background: #fff;" >'.$row["hn"].'</td>
                    </tr>';

            } else {
                // =================================================================
                // CASE 2: ยังไม่มีเลข Bill (ทำการกวาดหาสิทธิ Statement ชดเชยจากตารางเชื่อม)
                // =================================================================
                $vn =$row["vn"];
                $sql1 = "SELECT o.vn,stm.compensated,o.mobile,stm.rep,
                        SUM(dckd.compensated) as compensatedckd,
                        SUM(ckd_ofc.amount) as compensatedckd_ofc,
                        dckd.rep as repckd,
                        ckd_ofc.stm_doc as stm_doc
                        FROM imr_tb_debtor_rights_opd o
                        LEFT JOIN imr_tb_check_invoice stm on stm.vn=o.vn
                        LEFT JOIN imr_tb_seamless_dckd dckd on dckd.vn=o.vn
                        LEFT JOIN imr_tb_seamless_dckd_ofc ckd_ofc on ckd_ofc.vn=o.vn
                        WHERE o.vn='$vn' and o.mobile REGEXP '^[0-9]{2,4}/[0-9]{2,4}-[0-9]{1,2}/[0-9]{1,2}/[0-9]{3,4}$' GROUP BY o.vn ";

                $result1 = ($is_acc_203_manual_only || $is_acc_201_capitation) ? false : mysqli_query($conn, $sql1);

                if ($result1 && mysqli_num_rows($result1) > 0) {
                    while ($row1 = mysqli_fetch_assoc($result1)) {
                      if (isset($row1['cid'])) $row1['cid'] = decrypt_data($row1['cid']);
                      if (isset($row1['tel'])) $row1['tel'] = decrypt_data($row1['tel']);
                      if($row1["compensated"]){ $compensated=$row1["compensated"]; }
                      else if($row1["compensatedckd"]){ $compensated=$row1["compensatedckd"]; }
                      else{ $compensated=$row1["compensatedckd_ofc"]; }

                      if($row1["rep"]){ $rep=$row1["rep"]; }
                      else if($row1["repckd"]){ $rep=$row1["repckd"]; }
                      else if(!empty($row1["stm_doc"])){ $rep=$row1["stm_doc"]; }
                      else { $rep = $rep_show_o; }

                      list($bill1, $billdate1) = explode('-', $row1["mobile"]);

                      $days_show = "-";
                      if(!empty($row["vstdate"])){
                          $start = $parseThaiDate($row["vstdate"]);
                          $end = new DateTime();
                          if(!empty($billdate1)){
                               $chkDate = $parseThaiDate($billdate1);
                               if($chkDate) $end = $chkDate;
                          }
                          if($start){
                              $diff = $start->diff($end);
                              $days_show = number_format($diff->days) . " วัน";
                          }
                      }

                      echo '<td style="text-align: center;">'.$i.'</td>
                            <td style="text-align: center;">'.$row["vn"].'</td>
                            <td style="text-align: center;">'.$row["cid"].'</td>
                            <td>'.$row["ptname"].$cr_badge_html.'</td>
                            <td>'.$row["pttypename"].'</td>
                            <td style="text-align: center;">'.$row["vstdate"].'</td>
                            <td style="text-align: center;">'.$days_show.'</td>
                            <td style="text-align: right;">'.formatMoney($orig_income_o, 2).'</td>
                            <td style="text-align: right;">'.formatMoney($display_incomediff_o, 2).'</td>
                            <td style="text-align: right;">'.formatMoney($display_debit_o, 2).'</td>
                            <td style="text-align: center;padding: 0px;background: #ffffff;" data-stm-locked="true" title="รายการนี้ตัดหนี้ด้วย Statement REP ' . htmlspecialchars($rep, ENT_QUOTES, 'UTF-8') . ' ไม่สามารถแก้ไขได้" >'.formatMoney($compensated, 2).'</td>
                            <td style="text-align: center;padding: 0px;background: #ffffff;" data-stm-locked="true" title="รายการนี้ตัดหนี้ด้วย Statement REP ' . htmlspecialchars($rep, ENT_QUOTES, 'UTF-8') . ' ไม่สามารถแก้ไขได้" >'.$bill1.'</td>
                            <td style="text-align: center;padding: 0px;background: #ffffff;" data-stm-locked="true" title="รายการนี้ตัดหนี้ด้วย Statement REP ' . htmlspecialchars($rep, ENT_QUOTES, 'UTF-8') . ' ไม่สามารถแก้ไขได้" >'.$billdate1.'</td>
                            <td style="text-align: center;padding: 0px;" >'.$rep.'</td>
                            <td style="text-align: center;padding: 0px;background: #fff;" >'.$row["hn"].'</td>
                          </tr>';

                      $compensatedaa = $compensatedaa + cleanNum($row1["compensated"]) + cleanNum($row1["compensatedckd"]) + cleanNum($row1["compensatedckd_ofc"]);
                    }
                } else {
                     // =================================================================
                     // CASE 3: ไม่เจอข้อมูลชดเชยใดๆ (คนไข้ค้างชำระ/เป็นหนี้เต็มจำนวน)
                     // =================================================================
                     $days_show = "-";
                     if(!empty($row["vstdate"])){
                         $start = $parseThaiDate($row["vstdate"]);
                         $end = new DateTime();
                         if($start){
                             $diff = $start->diff($end);
                             $days_show = number_format($diff->days) . " วัน";
                         }
                     }

                     // [แก้ไข] ถ้ามีการแบ่งจ่ายและจ่ายครบแล้ว (follow_money >= debit) ให้ดึงเลขบิลงวดล่าสุดมาแสดง
                     $vn_c3       = $row["vn"];
                     $c3_bill     = format_debtor_bill_no($row["bill"]);     // ค่าเริ่มต้น (อาจว่าง)
                     $c3_billdate = $row["billdate"]; // ค่าเริ่มต้น (อาจว่าง)
                     $c3_bg       = 'background: #fff5e7;';
                     $c3_balance  = $display_debit_o;

                     if ($paid_partial_o > 0 && $c3_balance <= 0.01) {
                         $sql_c3 = "SELECT bill_no, bill_date FROM imr_tb_payment_history
                                    WHERE ref_vn_an = '$vn_c3' AND bill_no != ''
                                    ORDER BY id DESC LIMIT 1";
                         $res_c3 = mysqli_query($conn, $sql_c3);
                         if ($res_c3 !== false && ($row_c3 = mysqli_fetch_assoc($res_c3))) {
                             $c3_bill = format_debtor_bill_no($row_c3['bill_no']);
                             if (!empty($row_c3['bill_date']) && $row_c3['bill_date'] !== '0000-00-00') {
                                 $c3_billdate = function_exists('format_sql_date_to_th') 
                                     ? format_sql_date_to_th($row_c3['bill_date']) 
                                     : date('d/m/', strtotime($row_c3['bill_date'])) . ((int)date('Y', strtotime($row_c3['bill_date'])) + 543);
                             }
                             $c3_bg = 'background: #e6ffe6;'; // เขียวอ่อน = จ่ายครบแล้ว
                         }
                     }

                     $is_stm_cut_c3 = !$is_acc_203_manual_only && !$is_acc_201_capitation && (!empty($rep_show_o) || (isset($all_stm_comp_map_opd[$vn_c3]) && $all_stm_comp_map_opd[$vn_c3] > 0));
                     $stm_comp_c3 = (!$is_acc_203_manual_only && !$is_acc_201_capitation) ? (isset($all_stm_comp_map_opd[$vn_c3]) ? $all_stm_comp_map_opd[$vn_c3] : (isset($cr_stm_map[$vn_c3]['compensated']) ? floatval(cleanNum($cr_stm_map[$vn_c3]['compensated'])) : null)) : null;
                     if ($is_acc_201_capitation) {
                         $show_comp_c3 = 0.0;
                     } elseif ($is_stm_cut_c3 && $stm_comp_c3 !== null) {
                         $show_comp_c3 = $stm_comp_c3;
                     } else {
                         $show_comp_c3 = cleanNum($row["follow_money"]);
                     }

                     if ($is_stm_cut_c3) {
                         if (empty($c3_bill) && !empty($all_stm_bill_map_opd[$vn_c3])) {
                             $c3_bill = format_debtor_bill_no($all_stm_bill_map_opd[$vn_c3]);
                         }
                         if (empty($c3_billdate) && !empty($all_stm_billdate_map_opd[$vn_c3])) {
                             $c3_billdate = $all_stm_billdate_map_opd[$vn_c3];
                         }
                         $c3_comp_attr = 'style="text-align: center;padding: 0px;background: #ffffff;" data-stm-locked="true" title="รายการนี้ตัดหนี้ด้วย Statement REP ' . htmlspecialchars($rep_show_o, ENT_QUOTES, 'UTF-8') . ' ไม่สามารถแก้ไขได้"';
                         $c3_bill_attr = 'class="mask-bill" style="text-align: center;background: #ffffff;" data-stm-locked="true" title="รายการนี้ตัดหนี้ด้วย Statement REP ' . htmlspecialchars($rep_show_o, ENT_QUOTES, 'UTF-8') . ' ไม่สามารถแก้ไขได้"';
                         $c3_date_attr = 'class="mask-date" style="text-align: center;background: #ffffff;" data-stm-locked="true" title="รายการนี้ตัดหนี้ด้วย Statement REP ' . htmlspecialchars($rep_show_o, ENT_QUOTES, 'UTF-8') . ' ไม่สามารถแก้ไขได้"';
                         $compensatedaa += cleanNum($show_comp_c3);
                     } else {
                         $c3_comp_attr = 'style="text-align: center;padding: 0px;'.$c3_bg.'" contenteditable data-data1="'.$row["vn"].'"';
                         $c3_bill_attr = 'class="mask-bill" style="text-align: center;'.$c3_bg.'" contenteditable data-data2="'.$row["vn"].'"';
                         $c3_date_attr = 'class="mask-date" style="text-align: center;'.$c3_bg.'" contenteditable data-data3="'.$row["vn"].'"';
                         $follow_money += cleanNum($show_comp_c3);
                     }

                     echo ' <td style="text-align: center;">'.$i.'</td>
                            <td style="text-align: center;">'.$row["vn"].'</td>
                            <td style="text-align: center;">'.$row["cid"].'</td>
                            <td>'.$row["ptname"].$cr_badge_html.'</td>
                            <td>'.$row["pttypename"].'</td>
                            <td style="text-align: center;">'.$row["vstdate"].'</td>
                            <td style="text-align: center; color: red;">'.$days_show.'</td>
                            <td style="text-align: right;">'.formatMoney($orig_income_o, 2).'</td>
                            <td style="text-align: right;">'.formatMoney($display_incomediff_o, 2).'</td>
                            <td style="text-align: right;">'.formatMoney($display_debit_o, 2).'</td>
                            <td ' . $c3_comp_attr . '>' . formatMoney($show_comp_c3, 2) . '</td>
                            <td ' . $c3_bill_attr . '>' . $c3_bill . '</td>
                            <td ' . $c3_date_attr . '>' . $c3_billdate . '</td>
                            <td style="text-align: center;padding: 0px;background: #fff;" >'.$rep_show_o.'</td>
                            <td style="text-align: center;padding: 0px;background: #fff;" >'.$row["hn"].'</td>
                        </tr>';
                }
            }

            // =================================================================
            // แสดงรายการย่อยแบบแบ่งชำระ (Running Balance) พร้อมคลาสผูกกลุ่มแถวแม่-ลูก
            // =================================================================
            $vn_ref = $row["vn"];
            $sql_sub = "SELECT * FROM imr_tb_payment_history WHERE ref_vn_an = '$vn_ref' ORDER BY id ASC";
            $result_sub = mysqli_query($conn, $sql_sub);

            if (mysqli_num_rows($result_sub) > 0) {
                $count_sub = 1;
                $running_balance = $orig_debit_o;

                while ($sub = mysqli_fetch_assoc($result_sub)) {
                  if (isset($sub['cid'])) $sub['cid'] = decrypt_data($sub['cid']);
                  if (isset($sub['tel'])) $sub['tel'] = decrypt_data($sub['tel']);
                  $pay_amount = cleanNum($sub['pay_amount']);
                  $running_balance = $running_balance - cleanNum($pay_amount);

                  $sub_date_show = "-";
                  if (!empty($sub['bill_date']) && $sub['bill_date'] !== '0000-00-00') {
                      $sub_date_show = function_exists('format_sql_date_to_th') 
                          ? format_sql_date_to_th($sub['bill_date']) 
                          : date('d/m/', strtotime($sub['bill_date'])) . ((int)date('Y', strtotime($sub['bill_date'])) + 543);
                  }

                  $safe_note = htmlspecialchars($sub['note'], ENT_QUOTES, 'UTF-8');

                  // ฝังคลาส sub-payment-row ไว้ที่แถวประวัติการแบ่งจ่าย เพื่อให้ขยับสลับตำแหน่งตามแถวแม่
                  echo '<tr class="sub-payment-row" style="background-color: #f9fcff; font-size: 13px; color: #444;">';
                  echo '<td colspan="9" style="text-align: right; border-right: none; color: #0027e5;background-color: #fff;">
                          <i class="bx bx-subdirectory-right"></i> แบ่งจ่ายงวดที่ '.$count_sub.' <small class="text-muted">'.$sub['note'].'</small>
                        </td>';
                  echo '<td style="text-align: right; font-weight: bold; color: #008a0e;">'.formatMoney($pay_amount, 2).'</td>';
                  echo '<td style="text-align: right; font-weight: bold; color: #d9534f; background-color: #fff0f0;">'.formatMoney($running_balance, 2).'</td>';
                  echo '<td style="text-align: center; color: #0027e5;">'.formatMoney($pay_amount, 2).'</td>';
                  echo '<td style="text-align: center;">'.format_debtor_bill_no($sub['bill_no']).'</td>';
                  echo '<td style="text-align: center;">'.$sub_date_show.'</td>';
                  echo '<td style="text-align: center;background-color: #fff;">
                          <a href="javascript:void(0)" class="btn-edit-partial"
                             onclick="editPartial(this)"
                             data-id="'.$sub['id'].'"
                             data-vn="'.$vn_ref.'"
                             data-amount="'.$sub['pay_amount'].'"
                             data-bill="'.htmlspecialchars(format_debtor_bill_no($sub['bill_no']), ENT_QUOTES, 'UTF-8').'"
                             data-date="'.$sub_date_show.'"
                             data-note="'.$safe_note.'">
                              <i class="bx bx-edit text-warning" style="cursor: pointer;"></i>
                          </a>
                          &nbsp;
                          <a href="javascript:void(0)" class="btn-delete-partial"
                             onclick="deletePartial(this)"
                             data-id="'.$sub['id'].'"
                             data-vn="'.$vn_ref.'"
                             data-type="OPD">
                              <i class="bx bx-trash text-danger" style="cursor: pointer;"></i>
                          </a>
                        </td>';
                  echo '<td style="background-color: #fff;"></td>';
                  echo '</tr>';

                  $count_sub++;
                }
            }

            $income = $income + $orig_income_o;
            $incomediff = $incomediff + $display_incomediff_o;
            $debit = $debit + $display_debit_o;
            // follow_money และ compensatedaa คำนวณสะสมในแต่ละ CASE เรียบร้อยแล้ว
        }

        // คำนวณเปอร์เซ็นต์สรุปปิดท้ายตารางรวม
        $percen = 0;
        if($debit > 0) {
            $percen = (($follow_money+$compensatedaa)/$debit)*100;
        }

        echo '<tr class="spacer-row"><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>';
        echo '<tr class="summary-total-row" style="font-weight: bold; background: linear-gradient(268deg, #2a3d5d 0%, #1e2b4b 100%) !important; color: #ffffff !important;">
                <td style="text-align: center; background: transparent !important; color: #ffffff !important;" colspan="8">
                    รวม <span id="o0" style="display:none;">'.$i.'</span>
                    <span id="modal_report_title_data" style="display:none;" data-title="'.htmlspecialchars($modal_full_title, ENT_QUOTES, 'UTF-8').'"></span>
                    <script id="cr_subgroup_summary_json" type="application/json">' . json_encode($subgroup_stats, JSON_UNESCAPED_UNICODE) . '</script>
                </td>
                <td style="text-align: right; background: transparent !important; color: #ffffff !important;" id="o1">&nbsp;'.formatMoney($income, 2).'</td>
                <td style="text-align: right; background: transparent !important; color: #ffffff !important;" id="o2">&nbsp;'.formatMoney($incomediff, 2).'</td>
                <td style="text-align: right; background: transparent !important; color: #ffffff !important;" id="o3">&nbsp;'.formatMoney($debit, 2).'</td>
                <td style="text-align: right; background: transparent !important; color: #ffffff !important;" id="o4">&nbsp;'.number_format($follow_money+$compensatedaa,2).' ('.formatMoney($percen, 2).')</td>
                <td style="text-align: right; background: transparent !important; color: #ffffff !important;" id="o5">&nbsp;</td>
                <td style="text-align: right; background: transparent !important; color: #ffffff !important;" id="o7">&nbsp;</td>
                <td style="text-align: right; background: transparent !important; color: #ffffff !important;" id="o6">
                    <input readonly type="text" id="typecc" name="typecc" value="OPD" data-oid="'.$id.'" readonly style="border: none;width: 40px;text-align: center; background-color: transparent; color: #fff;" />
                </td>
                <td style="background: transparent !important; color: #ffffff !important;"> </td>
              </tr>';
    } else {
        echo '<tr class="summary-total-row">
                <td colspan="16" style="text-align: center; padding: 25px; color: #64748b;">
                    <i class="bx bx-info-circle fs-4 me-1"></i> ไม่พบรายการลูกหนี้รายตัวในผังบัญชีนี้
                    <span id="modal_report_title_data" style="display:none;" data-title="'.htmlspecialchars($modal_full_title, ENT_QUOTES, 'UTF-8').'"></span>
                    <script id="cr_subgroup_summary_json" type="application/json">{}</script>
                </td>
              </tr>';
    }
}





if(isset($_POST['actionipdlistonly'])){

  $actionipdlistonly = mysqli_real_escape_string($conn, $_POST['actionipdlistonly']);
  $id = mysqli_real_escape_string($conn, $_POST['iid']); // รับค่าเป็น accountcode จากหน้าตารางสรุป
  $_SESSION['monthtxt'] = $actionipdlistonly;
  $_SESSION['iid'] = $id;

  // 1. ดึงการตั้งค่า CR Splitting สำหรับ IPD
  $cr_config_ipd = get_active_cr_config($conn);
  $auto_split_ipd = is_cr_auto_split_enabled($cr_config_ipd, 'IPD');
  $my_hospcode = isset($configData['hospcode']) ? $configData['hospcode'] : '';
  $is_cr_effective_ipd = is_cr_effective_for_month($cr_config_ipd, $actionipdlistonly);
  $all_cr_visits_ipd = [];

  if ($is_cr_effective_ipd && $auto_split_ipd) {
      $s_ipd = get_cr_splitting_summary_for_month($conn, $conn2, $actionipdlistonly, 'IPD', $cr_config_ipd, $my_hospcode);
      if ($s_ipd && !empty($s_ipd['cr_visits'])) {
          $all_cr_visits_ipd = $s_ipd['cr_visits'];
      }
  }

  // 1.1 ดึงการตั้งค่า SSS Splitting สำหรับ IPD
  $sss_config_ipd = get_active_sss_config($conn);
  $auto_split_sss_ipd = is_sss_auto_split_enabled($sss_config_ipd, 'IPD');
  $is_sss_effective_ipd = is_sss_effective_for_month($sss_config_ipd, $actionipdlistonly);
  $all_sss_visits_ipd = [];

  if ($is_sss_effective_ipd && $auto_split_sss_ipd) {
      $s_sss_ipd = get_sss_splitting_summary_for_month($conn, $conn2, $actionipdlistonly, 'IPD', $sss_config_ipd, $my_hospcode);
      if ($s_sss_ipd && !empty($s_sss_ipd['sss_visits'])) {
          $all_sss_visits_ipd = $s_sss_ipd['sss_visits'];
      }
  }

  $is_kidney_click = (strpos($id, '_KIDNEY') !== false);
  $is_target_217 = ($id === '1102050101.217');
  $is_target_310 = ($id === '1102050101.310');
  $is_sss_parent_ipd = in_array($id, ['1102050101.302', '1102050101.304', '1102050101.308']);

  if ($is_kidney_click) {
      $base_account = str_replace('_KIDNEY', '', $id);
      $condition = "AND o.accountcode = '$base_account' AND (o.pttypename LIKE '%ฟอกไต%' OR o.pttypename LIKE '%ไต%')";
  } else {
      if ($is_target_217 && !empty($all_cr_visits_ipd)) {
          $transfer_ans = array_keys($all_cr_visits_ipd);
          $transfer_ans_quoted = !empty($transfer_ans) ? "'" . implode("','", array_map(function($v) use ($conn) { return mysqli_real_escape_string($conn, $v); }, $transfer_ans)) . "'" : "''";
          $condition = "AND ((o.accountcode = '1102050101.217') OR (o.an IN ($transfer_ans_quoted))) AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%')";
      } elseif ($is_target_310 && !empty($all_sss_visits_ipd)) {
          $transfer_sss_ans = array_keys($all_sss_visits_ipd);
          $transfer_sss_ans_quoted = !empty($transfer_sss_ans) ? "'" . implode("','", array_map(function($v) use ($conn) { return mysqli_real_escape_string($conn, $v); }, $transfer_sss_ans)) . "'" : "''";
          $condition = "AND ((o.accountcode = '1102050101.310') OR (o.an IN ($transfer_sss_ans_quoted))) AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%')";
      } else {
          $condition = "AND o.accountcode = '$id' AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%')";
      }
  }

  $sql = "SELECT
            o.an, o.hn, o.cid, o.ptname, o.admdate, o.dchdate,
            (o.income) as income,
            (o.income - COALESCE(o.original_debit, o.debit)) as incomediff,
            (o.debit) as debit,
            o.follow_money, o.bill, o.billdate,
            o.pttype_eclaim_name, o.accountname,
            o.accountcode,
            o.mobile ,o.pttypename
          FROM imr_tb_debtor_rights_ipd o
          WHERE monthtxt = '$actionipdlistonly' $condition";

  // ดึงข้อมูลชื่อผังบัญชี / สิทธิการเงิน สำหรับแสดงที่หัวตาราง Modal IPD
  $title_acc_name = '';
  $title_acc_code = $id;

  if ($is_target_217 || strpos($id, '1102050101.217') !== false) {
      $title_acc_code = '1102050101.217';
      $title_acc_name = 'ลูกหนี้ค่ารักษา UC - IP  บริการเฉพาะ (CR)';
  } elseif ($is_target_310 || strpos($id, '1102050101.310') !== false) {
      $title_acc_code = '1102050101.310';
      $title_acc_name = 'ลูกหนี้ค่ารักษาประกันสังคม - ค่าใช้จ่ายสูง IP';
  } else {
      $base_code = strpos($id, '_') !== false ? explode('_', $id)[0] : $id;
      $account_info_q = mysqli_query($conn, "SELECT accountcode, accountname FROM imr_tb_debtor_rights_ipd WHERE accountcode = '$base_code' LIMIT 1");
      if ($account_info_q && $acc_row = mysqli_fetch_assoc($account_info_q)) {
          $title_acc_name = $acc_row['accountname'];
          $title_acc_code = $acc_row['accountcode'];
      }
  }

  $title_suffix = '';
  if (!empty($title_acc_name)) {
      $title_suffix = " ($title_acc_name รหัส $title_acc_code)";
  } elseif (!empty($title_acc_code)) {
      $title_suffix = " (รหัส $title_acc_code)";
  }

  $modal_full_title = '📑 รายงานสรุปลูกหนี้รายตัว ตามสิทธิการเงิน' . $title_suffix;

  $result = mysqli_query($conn, $sql);

  if ($result && mysqli_num_rows($result) > 0) {

    $raw_rows = [];
    $ans_to_detect = [];
    while ($r = mysqli_fetch_assoc($result)) {
        if (isset($r['cid'])) $r['cid'] = decrypt_data($r['cid']);
        if (isset($r['tel'])) $r['tel'] = decrypt_data($r['tel']);
        $raw_rows[] = $r;
        $ans_to_detect[] = $r['an'];
    }

    $base_id = explode('_', $id)[0];
    // ตรวจสอบว่าผังนี้เป็นผังเป้าหมาย CR หรือผังแม่ที่เปิดใช้งาน CR หรือไม่
    $is_cr_target_account_ipd = $is_cr_effective_ipd && $auto_split_ipd && !$is_kidney_click && (
        $is_target_217 ||
        ($base_id === '1102050101.202' && is_cr_parent_account_enabled($cr_config_ipd, $base_id))
    );

    // ตรวจสอบว่าผังนี้เป็นผังประกันสังคม IPD ที่เปิดใช้งาน SSS หรือไม่
    $is_sss_target_account_ipd = $is_sss_effective_ipd && $auto_split_sss_ipd && !$is_kidney_click && (
        $is_target_310 ||
        (in_array($base_id, ['1102050101.302', '1102050101.304', '1102050101.308']) && is_sss_parent_account_enabled($sss_config_ipd, $base_id))
    );

    $cr_map_ipd = [];
    $sss_map_ipd = [];
    $subgroup_stats_ipd = [];

    if ($is_cr_target_account_ipd) {
        if (!empty($ans_to_detect) && $conn2) {
            $cr_map_ipd = detect_cr_types_for_visit_list($conn2, $ans_to_detect, 'IPD', $cr_config_ipd, $my_hospcode, $actionipdlistonly);
        }

        $subgroup_stats_ipd = [
            'ALL' => [
                'id' => 'ALL',
                'title' => 'ทั้งหมด (All CR)',
                'short_name' => 'ทั้งหมด',
                'count' => 0,
                'debit' => 0.0
            ]
        ];
        $sg_source_ipd = isset($cr_config_ipd['subgroups_ipd']) ? $cr_config_ipd['subgroups_ipd'] : [];
        if (!empty($sg_source_ipd)) {
            foreach ($sg_source_ipd as $sg_id => $sg) {
                if (!is_cr_subgroup_enabled($cr_config_ipd, $sg_id, 'IPD', $actionipdlistonly)) continue;
                $subgroup_stats_ipd[$sg_id] = [
                    'id' => $sg_id,
                    'title' => $sg['title'] ?? $sg_id,
                    'short_name' => $sg['short_name'] ?? $sg_id,
                    'count' => 0,
                    'debit' => 0.0
                ];
            }
        }
    } elseif ($is_sss_target_account_ipd) {
        if (!empty($ans_to_detect) && $conn2) {
            $sss_map_ipd = detect_sss_types_for_visit_list($conn2, $ans_to_detect, 'IPD', $sss_config_ipd, $my_hospcode, $actionipdlistonly);
        }

        $subgroup_stats_ipd = [
            'ALL' => [
                'id' => 'ALL',
                'title' => 'ทั้งหมด (All SSS IPD)',
                'short_name' => 'ทั้งหมด',
                'count' => 0,
                'debit' => 0.0
            ]
        ];
        $sg_source_sss_ipd = isset($sss_config_ipd['subgroups_ipd']) ? $sss_config_ipd['subgroups_ipd'] : [];
        if (!empty($sg_source_sss_ipd)) {
            foreach ($sg_source_sss_ipd as $sg_id => $sg) {
                if (!is_sss_subgroup_enabled($sss_config_ipd, $sg_id, 'IPD', $actionipdlistonly)) continue;
                $subgroup_stats_ipd[$sg_id] = [
                    'id' => $sg_id,
                    'title' => $sg['title'] ?? $sg_id,
                    'short_name' => $sg['short_name'] ?? $sg_id,
                    'count' => 0,
                    'debit' => 0.0
                ];
            }
        }
    }

    $cr_bd_map_ipd = [];
    $sss_bd_map_ipd = [];
    if (!empty($ans_to_detect)) {
        $safe_det_ans = "'" . implode("','", array_map(function($a) use ($conn) { return mysqli_real_escape_string($conn, $a); }, $ans_to_detect)) . "'";
        $q_cr_bd_i = mysqli_query($conn, "SELECT vn, item_amount, general_remain_amount, cr_type, items_data, compensated, bill, billdate, settle_status FROM imr_tb_debtor_cr_breakdown WHERE visit_type = 'IPD' AND vn IN ($safe_det_ans) ORDER BY CASE WHEN bill IS NOT NULL AND TRIM(bill) != '' AND TRIM(bill) != '-' THEN 1 ELSE 2 END ASC, CASE WHEN compensated IS NOT NULL AND compensated > 0 THEN 1 ELSE 2 END ASC, id DESC");
        if ($q_cr_bd_i) {
            while ($bd = mysqli_fetch_assoc($q_cr_bd_i)) {
                $v = $bd['vn'];
                if (!isset($cr_bd_map_ipd[$v]) || (!empty($bd['bill']) && empty($cr_bd_map_ipd[$v]['bill']))) {
                    $cr_bd_map_ipd[$v] = $bd;
                }
            }
        }
        $q_sss_bd_i = mysqli_query($conn, "SELECT vn, item_amount, general_remain_amount, sss_type, items_data, compensated, bill, billdate, settle_status FROM imr_tb_debtor_sss_breakdown WHERE visit_type = 'IPD' AND vn IN ($safe_det_ans) ORDER BY CASE WHEN bill IS NOT NULL AND TRIM(bill) != '' AND TRIM(bill) != '-' THEN 1 ELSE 2 END ASC, CASE WHEN compensated IS NOT NULL AND compensated > 0 THEN 1 ELSE 2 END ASC, id DESC");
        if ($q_sss_bd_i) {
            while ($bd = mysqli_fetch_assoc($q_sss_bd_i)) {
                $v = $bd['vn'];
                if (!isset($sss_bd_map_ipd[$v]) || (!empty($bd['bill']) && empty($sss_bd_map_ipd[$v]['bill']))) {
                    $sss_bd_map_ipd[$v] = $bd;
                }
            }
        }

        // ดึงใบเสร็จและเงินชดเชยจาก imr_tb_check_invoice สำหรับผังลูก .217 และ .310
        $cr_stm_map_ipd = [];
        $q_cr_stm = mysqli_query($conn, "SELECT vn, rep, bill, billdate, compensated, ae, inst FROM imr_tb_check_invoice WHERE accountcode = '1102050101.217' AND vn IN ($safe_det_ans) ORDER BY CASE WHEN bill IS NOT NULL AND TRIM(bill) != '' AND TRIM(bill) != '-' THEN 1 ELSE 2 END ASC, CASE WHEN compensated IS NOT NULL AND compensated > 0 THEN 1 ELSE 2 END ASC, id DESC");
        if ($q_cr_stm) {
            while ($st = mysqli_fetch_assoc($q_cr_stm)) {
                $v = $st['vn'];
                if (!isset($cr_stm_map_ipd[$v])) {
                    $cr_stm_map_ipd[$v] = $st;
                } else {
                    if (!empty($st['bill']) && (empty($cr_stm_map_ipd[$v]['bill']) || $cr_stm_map_ipd[$v]['bill'] === '-')) {
                        $cr_stm_map_ipd[$v]['bill'] = $st['bill'];
                        $cr_stm_map_ipd[$v]['billdate'] = $st['billdate'];
                    }
                    if (!empty($st['rep']) && empty($cr_stm_map_ipd[$v]['rep'])) {
                        $cr_stm_map_ipd[$v]['rep'] = $st['rep'];
                    }
                    if (empty($cr_stm_map_ipd[$v]['compensated']) && !empty($st['compensated'])) {
                        $cr_stm_map_ipd[$v]['compensated'] = $st['compensated'];
                    }
                }
            }
        }
        $sss_stm_map_ipd = [];
        $q_sss_stm = mysqli_query($conn, "SELECT vn, rep, bill, billdate, compensated FROM imr_tb_check_invoice WHERE accountcode = '1102050101.310' AND vn IN ($safe_det_ans) ORDER BY CASE WHEN bill IS NOT NULL AND TRIM(bill) != '' AND TRIM(bill) != '-' THEN 1 ELSE 2 END ASC, CASE WHEN compensated IS NOT NULL AND compensated > 0 THEN 1 ELSE 2 END ASC, id DESC");
        if ($q_sss_stm) {
            while ($st = mysqli_fetch_assoc($q_sss_stm)) {
                $v = $st['vn'];
                if (!isset($sss_stm_map_ipd[$v])) {
                    $sss_stm_map_ipd[$v] = $st;
                } else {
                    if (!empty($st['bill']) && (empty($sss_stm_map_ipd[$v]['bill']) || $sss_stm_map_ipd[$v]['bill'] === '-')) {
                        $sss_stm_map_ipd[$v]['bill'] = $st['bill'];
                        $sss_stm_map_ipd[$v]['billdate'] = $st['billdate'];
                    }
                    if (!empty($st['rep']) && empty($sss_stm_map_ipd[$v]['rep'])) {
                        $sss_stm_map_ipd[$v]['rep'] = $st['rep'];
                    }
                    if (empty($sss_stm_map_ipd[$v]['compensated']) && !empty($st['compensated'])) {
                        $sss_stm_map_ipd[$v]['compensated'] = $st['compensated'];
                    }
                }
            }
        }

        // Fallback: เติมเฉพาะเลขที่ใบเสร็จและ REP จาก REP เดียวกันให้กับแถวผังลูก .217 / .310 ที่มีอยู่ใน imr_tb_check_invoice อยู่แล้วเท่านั้น
        // 🛑 ห้ามคัดลอกยอดชดเชยหรือใบเสร็จของผังแม่ (.202) มาสร้างเป็นแถวผังลูก .217/.310 หากผังลูกไม่ได้รับชดเชยจาก STM (เช่น 690001569 ที่ AE=0, INST=0)
        $q_vn_bills_i = mysqli_query($conn, "SELECT vn, rep, bill, billdate, compensated FROM imr_tb_check_invoice WHERE vn IN ($safe_det_ans) AND (rep IS NOT NULL AND TRIM(rep) != '' OR (bill IS NOT NULL AND TRIM(bill) != '' AND TRIM(bill) != '-')) ORDER BY id DESC");
        if ($q_vn_bills_i) {
            while ($vb = mysqli_fetch_assoc($q_vn_bills_i)) {
                $v = $vb['vn'];
                if (isset($cr_stm_map_ipd[$v])) {
                    if (empty($cr_stm_map_ipd[$v]['bill']) || $cr_stm_map_ipd[$v]['bill'] === '-') {
                        $cr_stm_map_ipd[$v]['bill'] = $vb['bill'];
                        $cr_stm_map_ipd[$v]['billdate'] = $vb['billdate'];
                    }
                    if (empty($cr_stm_map_ipd[$v]['rep'])) {
                        $cr_stm_map_ipd[$v]['rep'] = $vb['rep'];
                    }
                }
                if (isset($sss_stm_map_ipd[$v])) {
                    if (empty($sss_stm_map_ipd[$v]['bill']) || $sss_stm_map_ipd[$v]['bill'] === '-') {
                        $sss_stm_map_ipd[$v]['bill'] = $vb['bill'];
                        $sss_stm_map_ipd[$v]['billdate'] = $vb['billdate'];
                    }
                    if (empty($sss_stm_map_ipd[$v]['rep'])) {
                        $sss_stm_map_ipd[$v]['rep'] = $vb['rep'];
                    }
                }
            }
        }

        // Batch query ประวัติการแบ่งจ่าย (Partial Payments) สำหรับทุก AN ในหน้านี้
        $partial_payments_map_ipd = [];
        $q_parts_ipd = mysqli_query($conn, "SELECT ref_vn_an, SUM(pay_amount) as total_paid, COUNT(*) as pay_count FROM imr_tb_payment_history WHERE ref_vn_an IN ($safe_det_ans) GROUP BY ref_vn_an");
        if ($q_parts_ipd) {
            while ($pr = mysqli_fetch_assoc($q_parts_ipd)) {
                $partial_payments_map_ipd[$pr['ref_vn_an']] = [
                    'total_paid' => floatval(cleanNum($pr['total_paid'])),
                    'pay_count'  => intval($pr['pay_count'])
                ];
            }
        }

        // Pre-query REP numbers and Statement compensation across tables for all ANs in safe_det_ans
        $all_rep_map_ipd = [];
        $all_stm_comp_map_ipd = [];
        $all_stm_bill_map_ipd = [];
        $all_stm_billdate_map_ipd = [];

        // 1. imr_tb_check_invoice (แยกผังหลัก .202 กับผังลูก .217/.310 อิสระ 100% ป้องกันดึงยอดชดเชยข้ามผังหรือรวมซ้ำ)
        if ($is_target_217) {
            $stm_acc_filter_ipd = " AND accountcode = '1102050101.217'";
        } elseif ($is_target_310) {
            $stm_acc_filter_ipd = " AND accountcode = '1102050101.310'";
        } else {
            $stm_acc_filter_ipd = " AND accountcode NOT IN ('1102050101.217', '1102050101.310')";
        }
        $q_all_reps_i = mysqli_query($conn, "SELECT vn, rep, compensated, bill, billdate FROM imr_tb_check_invoice WHERE vn IN ($safe_det_ans) $stm_acc_filter_ipd AND ((rep IS NOT NULL AND TRIM(rep) != '') OR (compensated IS NOT NULL AND compensated > 0) OR (bill IS NOT NULL AND TRIM(bill) != '')) ORDER BY id DESC");
        if ($q_all_reps_i) {
            while ($ar = mysqli_fetch_assoc($q_all_reps_i)) {
                $v = $ar['vn'];
                if (!isset($all_rep_map_ipd[$v]) && !empty($ar['rep'])) {
                    $all_rep_map_ipd[$v] = trim($ar['rep']);
                }
                if (!isset($all_stm_bill_map_ipd[$v]) && !empty($ar['bill']) && trim($ar['bill']) !== '-') {
                    $all_stm_bill_map_ipd[$v] = trim($ar['bill']);
                }
                if (!isset($all_stm_billdate_map_ipd[$v]) && !empty($ar['billdate'])) {
                    $all_stm_billdate_map_ipd[$v] = trim($ar['billdate']);
                }
                $c_val = floatval(cleanNum($ar['compensated']));
                if (!isset($all_stm_comp_map_ipd[$v])) {
                    $all_stm_comp_map_ipd[$v] = $c_val;
                } else {
                    $all_stm_comp_map_ipd[$v] += $c_val;
                }
            }
        }

        // 2. imr_tb_seamless_dckd
        $q_ckd_reps_i = mysqli_query($conn, "SELECT vn, rep, compensated, bill, billdate FROM imr_tb_seamless_dckd WHERE vn IN ($safe_det_ans) AND ((rep IS NOT NULL AND TRIM(rep) != '') OR (compensated IS NOT NULL AND compensated > 0) OR (bill IS NOT NULL AND TRIM(bill) != '')) ORDER BY id DESC");
        if ($q_ckd_reps_i) {
            while ($cr = mysqli_fetch_assoc($q_ckd_reps_i)) {
                $v = $cr['vn'];
                if (empty($all_rep_map_ipd[$v]) && !empty($cr['rep'])) {
                    $all_rep_map_ipd[$v] = trim($cr['rep']);
                }
                if (empty($all_stm_bill_map_ipd[$v]) && !empty($cr['bill']) && trim($cr['bill']) !== '-') {
                    $all_stm_bill_map_ipd[$v] = trim($cr['bill']);
                }
                if (empty($all_stm_billdate_map_ipd[$v]) && !empty($cr['billdate'])) {
                    $all_stm_billdate_map_ipd[$v] = trim($cr['billdate']);
                }
                $c_val = floatval(cleanNum($cr['compensated']));
                if (!isset($all_stm_comp_map_ipd[$v])) {
                    $all_stm_comp_map_ipd[$v] = $c_val;
                } elseif ($c_val > 0 && !isset($all_rep_map_ipd[$v])) {
                    $all_stm_comp_map_ipd[$v] += $c_val;
                }
            }
        }

        // 3. imr_tb_seamless_dckd_ofc
        $q_ofc_reps_i = mysqli_query($conn, "SELECT vn, stm_doc, amount FROM imr_tb_seamless_dckd_ofc WHERE vn IN ($safe_det_ans) AND ((stm_doc IS NOT NULL AND TRIM(stm_doc) != '') OR (amount IS NOT NULL AND amount > 0)) ORDER BY id DESC");
        if ($q_ofc_reps_i) {
            while ($or = mysqli_fetch_assoc($q_ofc_reps_i)) {
                $v = $or['vn'];
                if (empty($all_rep_map_ipd[$v]) && !empty($or['stm_doc'])) {
                    $all_rep_map_ipd[$v] = trim($or['stm_doc']);
                }
                $c_val = floatval(cleanNum($or['amount']));
                if (!isset($all_stm_comp_map_ipd[$v])) {
                    $all_stm_comp_map_ipd[$v] = $c_val;
                } elseif ($c_val > 0 && empty($all_rep_map_ipd[$v])) {
                    $all_stm_comp_map_ipd[$v] += $c_val;
                }
            }
        }
    }

    $all_display_rows_ipd = [];

    foreach ($raw_rows as $row) {
        $an = $row['an'];
        $row['income_original'] = floatval(cleanNum($row['income']));
        $row['incomediff_original'] = floatval(cleanNum($row['incomediff']));
        $is_transferred_visit = isset($all_cr_visits_ipd[$an]);
        $is_sss_transferred_visit = isset($all_sss_visits_ipd[$an]);

        if ($is_target_217 && !empty($all_cr_visits_ipd)) {
            if ($is_transferred_visit) {
                $vinfo = $all_cr_visits_ipd[$an];
                if (!empty($vinfo['is_kidney'])) continue;
                $row['debit'] = isset($cr_bd_map_ipd[$an]) ? floatval($cr_bd_map_ipd[$an]['item_amount']) : $vinfo['cr_amount'];
                $row['income'] = $row['debit'];
                $row['incomediff'] = 0.0;
                $row['cr_origin_acc'] = $vinfo['origin_accountcode'] ?? ($vinfo['origin_account'] ?? '1102050101.202');
                if (isset($cr_bd_map_ipd[$an])) {
                    $row['items'] = !empty($cr_bd_map_ipd[$an]['items_data']) ? json_decode($cr_bd_map_ipd[$an]['items_data'], true) : (isset($cr_map_ipd[$an]['items']) ? $cr_map_ipd[$an]['items'] : []);
                    $row['cr_types'] = !empty($cr_bd_map_ipd[$an]['cr_type']) ? array_filter(array_map('trim', explode(',', $cr_bd_map_ipd[$an]['cr_type']))) : (isset($cr_map_ipd[$an]['cr_types']) ? $cr_map_ipd[$an]['cr_types'] : []);
                    $row['follow_money'] = cleanNum($cr_bd_map_ipd[$an]['compensated']);
                    $row['bill'] = $cr_bd_map_ipd[$an]['bill'];
                    $row['billdate'] = $cr_bd_map_ipd[$an]['billdate'];
                    $row['mobile'] = $cr_bd_map_ipd[$an]['bill'];
                } else {
                    $row['cr_types'] = isset($cr_map_ipd[$an]['cr_types']) ? $cr_map_ipd[$an]['cr_types'] : [];
                    $row['items'] = isset($cr_map_ipd[$an]['items']) ? $cr_map_ipd[$an]['items'] : [];
                    // เคสโอนเข้าผังลูก (1102050101.217): ต้องตัดฝั่งแม่ก่อนเสมอ ฝั่งลูกจะมี STM มาตัดอีกที
                    $row['follow_money'] = 0.0;
                    $row['bill'] = '';
                    $row['billdate'] = '';
                    $row['mobile'] = '';
                }
                // Fallback check from imr_tb_check_invoice for .217 if bill is empty
                if ((empty($row['bill']) || $row['bill'] === '-') && isset($cr_stm_map_ipd[$an])) {
                    $row['bill'] = $cr_stm_map_ipd[$an]['bill'];
                    $row['billdate'] = $cr_stm_map_ipd[$an]['billdate'];
                    $row['mobile'] = $cr_stm_map_ipd[$an]['bill'];
                    if (empty($row['follow_money']) && !empty($cr_stm_map_ipd[$an]['compensated'])) {
                        $row['follow_money'] = cleanNum($cr_stm_map_ipd[$an]['compensated']);
                    }
                }
            } else {
                $row['cr_origin_acc'] = '1102050101.217';
                if (isset($cr_bd_map_ipd[$an])) {
                    $row['items'] = !empty($cr_bd_map_ipd[$an]['items_data']) ? json_decode($cr_bd_map_ipd[$an]['items_data'], true) : (isset($cr_map_ipd[$an]['items']) ? $cr_map_ipd[$an]['items'] : []);
                    $row['cr_types'] = !empty($cr_bd_map_ipd[$an]['cr_type']) ? array_filter(array_map('trim', explode(',', $cr_bd_map_ipd[$an]['cr_type']))) : (isset($cr_map_ipd[$an]['cr_types']) ? $cr_map_ipd[$an]['cr_types'] : []);
                    $row['follow_money'] = cleanNum($cr_bd_map_ipd[$an]['compensated']);
                    $row['bill'] = $cr_bd_map_ipd[$an]['bill'];
                    $row['billdate'] = $cr_bd_map_ipd[$an]['billdate'];
                } else {
                    $row['cr_types'] = isset($cr_map_ipd[$an]['cr_types']) ? $cr_map_ipd[$an]['cr_types'] : [];
                    $row['items'] = isset($cr_map_ipd[$an]['items']) ? $cr_map_ipd[$an]['items'] : [];
                }
                // Fallback check from imr_tb_check_invoice for .217 if bill is empty
                if ((empty($row['bill']) || $row['bill'] === '-') && isset($cr_stm_map_ipd[$an])) {
                    $row['bill'] = $cr_stm_map_ipd[$an]['bill'];
                    $row['billdate'] = $cr_stm_map_ipd[$an]['billdate'];
                    $row['mobile'] = $cr_stm_map_ipd[$an]['bill'];
                    if (empty($row['follow_money']) && !empty($cr_stm_map_ipd[$an]['compensated'])) {
                        $row['follow_money'] = cleanNum($cr_stm_map_ipd[$an]['compensated']);
                    }
                }
            }
            $all_display_rows_ipd[] = $row;

        } elseif ($is_target_310 && !empty($all_sss_visits_ipd)) {
            if ($is_sss_transferred_visit) {
                $vinfo = $all_sss_visits_ipd[$an];
                $row['debit'] = isset($sss_bd_map_ipd[$an]) ? floatval($sss_bd_map_ipd[$an]['item_amount']) : $vinfo['sss_amount'];
                $row['income'] = $row['debit'];
                $row['incomediff'] = 0.0;
                $row['sss_origin_acc'] = $vinfo['origin_accountcode'] ?? '1102050101.302';
                if (isset($sss_bd_map_ipd[$an])) {
                    $row['sss_items'] = !empty($sss_bd_map_ipd[$an]['items_data']) ? json_decode($sss_bd_map_ipd[$an]['items_data'], true) : (isset($sss_map_ipd[$an]['items']) ? $sss_map_ipd[$an]['items'] : []);
                    $row['sss_types'] = !empty($sss_bd_map_ipd[$an]['sss_type']) ? array_filter(array_map('trim', explode(',', $sss_bd_map_ipd[$an]['sss_type']))) : (isset($sss_map_ipd[$an]['sss_types']) ? $sss_map_ipd[$an]['sss_types'] : ['SSS-Instrument']);
                    $row['follow_money'] = cleanNum($sss_bd_map_ipd[$an]['compensated']);
                    $row['bill'] = $sss_bd_map_ipd[$an]['bill'];
                    $row['billdate'] = $sss_bd_map_ipd[$an]['billdate'];
                } else {
                    $row['sss_types'] = isset($sss_map_ipd[$an]['sss_types']) ? $sss_map_ipd[$an]['sss_types'] : ['SSS-Instrument'];
                    $row['sss_items'] = isset($sss_map_ipd[$an]['items']) ? $sss_map_ipd[$an]['items'] : [];
                    $row['follow_money'] = min(cleanNum($row['follow_money']), floatval($vinfo['sss_amount']));
                }
                // Fallback check from imr_tb_check_invoice for .310 if bill is empty
                if ((empty($row['bill']) || $row['bill'] === '-') && isset($sss_stm_map_ipd[$an])) {
                    $row['bill'] = $sss_stm_map_ipd[$an]['bill'];
                    $row['billdate'] = $sss_stm_map_ipd[$an]['billdate'];
                    $row['mobile'] = $sss_stm_map_ipd[$an]['bill'];
                    if (empty($row['follow_money']) && !empty($sss_stm_map_ipd[$an]['compensated'])) {
                        $row['follow_money'] = cleanNum($sss_stm_map_ipd[$an]['compensated']);
                    }
                }
            } else {
                $row['sss_origin_acc'] = '1102050101.310';
                if (isset($sss_bd_map_ipd[$an])) {
                    $row['sss_items'] = !empty($sss_bd_map_ipd[$an]['items_data']) ? json_decode($sss_bd_map_ipd[$an]['items_data'], true) : (isset($sss_map_ipd[$an]['items']) ? $sss_map_ipd[$an]['items'] : []);
                    $row['sss_types'] = !empty($sss_bd_map_ipd[$an]['sss_type']) ? array_filter(array_map('trim', explode(',', $sss_bd_map_ipd[$an]['sss_type']))) : (isset($sss_map_ipd[$an]['sss_types']) ? $sss_map_ipd[$an]['sss_types'] : ['SSS-Instrument']);
                    $row['follow_money'] = cleanNum($sss_bd_map_ipd[$an]['compensated']);
                    $row['bill'] = $sss_bd_map_ipd[$an]['bill'];
                    $row['billdate'] = $sss_bd_map_ipd[$an]['billdate'];
                } else {
                    $row['sss_types'] = isset($sss_map_ipd[$an]['sss_types']) ? $sss_map_ipd[$an]['sss_types'] : ['SSS-Instrument'];
                    $row['sss_items'] = isset($sss_map_ipd[$an]['items']) ? $sss_map_ipd[$an]['items'] : [];
                }
                // Fallback check from imr_tb_check_invoice for .310 if bill is empty
                if ((empty($row['bill']) || $row['bill'] === '-') && isset($sss_stm_map_ipd[$an])) {
                    $row['bill'] = $sss_stm_map_ipd[$an]['bill'];
                    $row['billdate'] = $sss_stm_map_ipd[$an]['billdate'];
                    $row['mobile'] = $sss_stm_map_ipd[$an]['bill'];
                    if (empty($row['follow_money']) && !empty($sss_stm_map_ipd[$an]['compensated'])) {
                        $row['follow_money'] = cleanNum($sss_stm_map_ipd[$an]['compensated']);
                    }
                }
            }
            $all_display_rows_ipd[] = $row;

        } elseif (!empty($all_cr_visits_ipd) && !$is_kidney_click && $id === '1102050101.202') {
            if ($is_transferred_visit) {
                $vinfo = $all_cr_visits_ipd[$an];
                if ($vinfo['is_full_transfer']) {
                    continue;
                } else {
                    $row['debit'] = isset($cr_bd_map_ipd[$an]) ? floatval($cr_bd_map_ipd[$an]['general_remain_amount']) : $vinfo['general_remain_amount'];
                    $row['cr_transferred_out'] = isset($cr_bd_map_ipd[$an]) ? floatval($cr_bd_map_ipd[$an]['item_amount']) : $vinfo['cr_amount'];
                    if (isset($cr_bd_map_ipd[$an])) {
                        $row['items'] = !empty($cr_bd_map_ipd[$an]['items_data']) ? json_decode($cr_bd_map_ipd[$an]['items_data'], true) : (isset($cr_map_ipd[$an]['items']) ? $cr_map_ipd[$an]['items'] : []);
                        $row['cr_types'] = !empty($cr_bd_map_ipd[$an]['cr_type']) ? array_filter(array_map('trim', explode(',', $cr_bd_map_ipd[$an]['cr_type']))) : (isset($cr_map_ipd[$an]['cr_types']) ? $cr_map_ipd[$an]['cr_types'] : []);
                    } else {
                        $row['cr_types'] = isset($cr_map_ipd[$an]['cr_types']) ? $cr_map_ipd[$an]['cr_types'] : [];
                        $row['items'] = isset($cr_map_ipd[$an]['items']) ? $cr_map_ipd[$an]['items'] : [];
                    }

                    // หักเงินชดเชยที่โอนไปผังลูกออก
                    $cr_comp = isset($cr_bd_map_ipd[$an]) ? cleanNum($cr_bd_map_ipd[$an]['compensated']) : (floatval($vinfo['cr_compensated'] ?? 0));
                    $mother_comp = max(0, cleanNum($row['follow_money']) - $cr_comp);
                    $row['follow_money'] = $mother_comp;

                    // ถ้าเลขใบเสร็จในตารางหลักตรงกับใบเสร็จของผังลูก และหนี้ผังแม่ยังไม่จบ ให้เคลียร์เพื่อรอตัดหนี้ผังแม่
                    $child_cr_bill = trim($cr_bd_map_ipd[$an]['bill'] ?? ($vinfo['bill'] ?? ($cr_stm_map_ipd[$an]['bill'] ?? '')));
                    $is_mother_debt_settled = ($mother_comp > 0 && ($row['debit'] - $mother_comp) <= 0.01);
                    if (!empty($child_cr_bill) && trim($row['bill']) === $child_cr_bill && !$is_mother_debt_settled) {
                        $row['bill'] = '';
                        $row['billdate'] = '';
                        if (isset($row['bookno']) && trim($row['bookno']) === $child_cr_bill) {
                            $row['bookno'] = '';
                        }
                    }
                    $all_display_rows_ipd[] = $row;
                }
            } else {
                $all_display_rows_ipd[] = $row;
            }
        } elseif (!empty($all_sss_visits_ipd) && !$is_kidney_click && $is_sss_parent_ipd) {
            if ($is_sss_transferred_visit) {
                $vinfo = $all_sss_visits_ipd[$an];
                if ($vinfo['is_full_transfer']) {
                    continue;
                } else {
                    $row['debit'] = isset($sss_bd_map_ipd[$an]) ? floatval($sss_bd_map_ipd[$an]['general_remain_amount']) : $vinfo['general_remain_amount'];
                    $row['sss_transferred_out'] = isset($sss_bd_map_ipd[$an]) ? floatval($sss_bd_map_ipd[$an]['item_amount']) : $vinfo['sss_amount'];
                    if (isset($sss_bd_map_ipd[$an])) {
                        $row['sss_items'] = !empty($sss_bd_map_ipd[$an]['items_data']) ? json_decode($sss_bd_map_ipd[$an]['items_data'], true) : (isset($sss_map_ipd[$an]['items']) ? $sss_map_ipd[$an]['items'] : []);
                        $row['sss_types'] = !empty($sss_bd_map_ipd[$an]['sss_type']) ? array_filter(array_map('trim', explode(',', $sss_bd_map_ipd[$an]['sss_type']))) : (isset($sss_map_ipd[$an]['sss_types']) ? $sss_map_ipd[$an]['sss_types'] : ['SSS-Instrument']);
                    } else {
                        $row['sss_types'] = isset($sss_map_ipd[$an]['sss_types']) ? $sss_map_ipd[$an]['sss_types'] : ['SSS-Instrument'];
                        $row['sss_items'] = isset($sss_map_ipd[$an]['items']) ? $sss_map_ipd[$an]['items'] : [];
                    }

                    // หักเงินชดเชยที่โอนไปผังลูกออก
                    $sss_comp = isset($sss_bd_map_ipd[$an]) ? cleanNum($sss_bd_map_ipd[$an]['compensated']) : min(cleanNum($row['follow_money']), floatval($vinfo['sss_amount']));
                    $mother_comp = max(0, cleanNum($row['follow_money']) - $sss_comp);
                    $row['follow_money'] = $mother_comp;

                    // ถ้าเลขใบเสร็จในตารางหลักตรงกับใบเสร็จของผังลูก และหนี้ผังแม่ยังไม่จบ ให้เคลียร์เพื่อรอตัดหนี้ผังแม่
                    $child_sss_bill = trim($sss_bd_map_ipd[$an]['bill'] ?? ($vinfo['bill'] ?? ($sss_stm_map_ipd[$an]['bill'] ?? '')));
                    if (!empty($child_sss_bill) && trim($row['bill']) === $child_sss_bill && !$is_mother_debt_settled) {
                        $row['bill'] = '';
                        $row['billdate'] = '';
                        if (isset($row['bookno']) && trim($row['bookno']) === $child_sss_bill) {
                            $row['bookno'] = '';
                        }
                    }
                    $all_display_rows_ipd[] = $row;
                }
            } else {
                $all_display_rows_ipd[] = $row;
            }
        } else {
            $all_display_rows_ipd[] = $row;
        }
    }

    $i=0;$income=0;$incomediff=0;$debit=0;$follow_money=0;$compensatedaa=0;

    $parseThaiDate = function($dateStr) {
        return parseThaiDate($dateStr);
    };

    foreach ($all_display_rows_ipd as $row) {
      $i++;
      $an = $row['an'];

      $is_row_kidney = ($is_kidney_click || strpos($row["pttypename"], 'ฟอกไต') !== false || strpos($row["pttypename"], 'ไต') !== false);
      $row_color = $is_row_kidney ? 'style="color: #cd641f;"' : '';

      // ให้ความสำคัญกับ $row['items'] และ $row['cr_types'] ที่ล็อกจาก breakdown ก่อน
      $cr_types = !empty($row['cr_types']) ? $row['cr_types'] : (isset($cr_map_ipd[$an]['cr_types']) ? $cr_map_ipd[$an]['cr_types'] : []);
      $cr_items = !empty($row['items']) ? $row['items'] : (isset($cr_map_ipd[$an]['items']) ? $cr_map_ipd[$an]['items'] : []);
      $sss_types = !empty($row['sss_types']) ? $row['sss_types'] : (isset($sss_map_ipd[$an]['sss_types']) ? $sss_map_ipd[$an]['sss_types'] : []);
      $sss_items = !empty($row['sss_items']) ? $row['sss_items'] : (isset($sss_map_ipd[$an]['items']) ? $sss_map_ipd[$an]['items'] : []);

      $all_subtypes_ipd = array_unique(array_merge($cr_types, $sss_types));
      $cr_type_str = implode(',', $all_subtypes_ipd);

      // 🌟 คำนวณยอดเงินแยกตามกลุ่มย่อย CR (IPD) จากรายการ items จริง เพื่อป้องกันการปนกันของยอดเงิน
      $cr_subgroup_amounts_i = [];
      if (!empty($cr_items)) {
          foreach ($cr_items as $cit) {
              $ctype = trim((string)($cit['cr_type'] ?? ''));
              if (!empty($ctype)) {
                  if (!isset($cr_subgroup_amounts_i[$ctype])) {
                      $cr_subgroup_amounts_i[$ctype] = 0.0;
                  }
                  $cr_subgroup_amounts_i[$ctype] += floatval(cleanNum($cit['amount'] ?? 0));
              }
          }
      }
      if (!empty($cr_types)) {
          $allocated_sum_i = array_sum($cr_subgroup_amounts_i);
          $unallocated_i = max(0, floatval(cleanNum($row['debit'])) - $allocated_sum_i);
          $zero_types_i = [];
          foreach ($cr_types as $ct) {
              if (!isset($cr_subgroup_amounts_i[$ct]) || $cr_subgroup_amounts_i[$ct] <= 0.001) {
                  $zero_types_i[] = $ct;
              }
          }
          if ($unallocated_i > 0 && !empty($zero_types_i)) {
              $each_amt_i = $unallocated_i / count($zero_types_i);
              foreach ($zero_types_i as $zt) {
                  $cr_subgroup_amounts_i[$zt] = $each_amt_i;
              }
          }
      }

      // คำนวณยอดเงินแยกตามกลุ่มย่อย SSS (IPD)
      $sss_subgroup_amounts_i = [];
      if (!empty($sss_items)) {
          foreach ($sss_items as $sit) {
              $stype = trim((string)($sit['cr_type'] ?? ''));
              if (!empty($stype)) {
                  if (!isset($sss_subgroup_amounts_i[$stype])) {
                      $sss_subgroup_amounts_i[$stype] = 0.0;
                  }
                  $sss_subgroup_amounts_i[$stype] += floatval(cleanNum($sit['amount'] ?? 0));
              }
          }
      }
      if (!empty($sss_types)) {
          $allocated_sum_si = array_sum($sss_subgroup_amounts_i);
          $unallocated_si = max(0, floatval(cleanNum($row['debit'])) - $allocated_sum_si);
          $zero_types_si = [];
          foreach ($sss_types as $st) {
              if (!isset($sss_subgroup_amounts_i[$st]) || $sss_subgroup_amounts_i[$st] <= 0.001) {
                  $zero_types_si[] = $st;
              }
          }
          if ($unallocated_si > 0 && !empty($zero_types_si)) {
              $each_amt_si = $unallocated_si / count($zero_types_si);
              foreach ($zero_types_si as $zs) {
                  $sss_subgroup_amounts_i[$zs] = $each_amt_si;
              }
          }
      }

      if ($is_cr_target_account_ipd) {
          $subgroup_stats_ipd['ALL']['count']++;
          $subgroup_stats_ipd['ALL']['debit'] += cleanNum($row['debit']);
          foreach ($cr_types as $ct) {
              if (isset($subgroup_stats_ipd[$ct])) {
                  $subgroup_stats_ipd[$ct]['count']++;
                  $sg_amt_i = isset($cr_subgroup_amounts_i[$ct]) && $cr_subgroup_amounts_i[$ct] > 0 
                      ? $cr_subgroup_amounts_i[$ct] 
                      : cleanNum($row['debit']);
                  $subgroup_stats_ipd[$ct]['debit'] += $sg_amt_i;
              }
          }
      } elseif ($is_sss_target_account_ipd) {
          $subgroup_stats_ipd['ALL']['count']++;
          $subgroup_stats_ipd['ALL']['debit'] += cleanNum($row['debit']);
          foreach ($sss_types as $st) {
              if (isset($subgroup_stats_ipd[$st])) {
                  $subgroup_stats_ipd[$st]['count']++;
                  $sg_amt_si = isset($sss_subgroup_amounts_i[$st]) && $sss_subgroup_amounts_i[$st] > 0 
                      ? $sss_subgroup_amounts_i[$st] 
                      : cleanNum($row['debit']);
                  $subgroup_stats_ipd[$st]['debit'] += $sg_amt_si;
              }
          }
      }

      $cr_badge_html = '';
      if ($is_cr_target_account_ipd && (!empty($cr_types) || !empty($row['cr_origin_acc']) || !empty($row['cr_transferred_out']))) {
          $original_debit_display_ipd = 0.0;
          $cr_amt_display_ipd = 0.0;
          $remain_debit_display_ipd = 0.0;

          // ถ้ายอดถูกบันทึกลง breakdown แล้ว ให้ล็อคยอดตาม breakdown เสมอ
          if (isset($cr_bd_map_ipd[$an])) {
              $cr_amt_display_ipd = floatval($cr_bd_map_ipd[$an]['item_amount']);
              $remain_debit_display_ipd = floatval($cr_bd_map_ipd[$an]['general_remain_amount']);
              $original_debit_display_ipd = $remain_debit_display_ipd + $cr_amt_display_ipd;
          } elseif ($is_target_217) {
              $cr_amt_display_ipd = floatval(cleanNum($row['debit']));
              if (isset($all_cr_visits_ipd[$an])) {
                  $v_info = $all_cr_visits_ipd[$an];
                  $original_debit_display_ipd = floatval($v_info['original_debit'] ?? ($v_info['cr_amount'] + $v_info['general_remain_amount']));
                  $remain_debit_display_ipd = floatval($v_info['general_remain_amount'] ?? 0);
              } else {
                  $original_debit_display_ipd = $cr_amt_display_ipd;
                  $remain_debit_display_ipd = 0.0;
              }
          } elseif (!empty($row['cr_transferred_out']) && $row['cr_transferred_out'] > 0) {
              // ฝั่งแม่ที่มีการตัดยอด CR ออกไป
              $cr_amt_display_ipd = floatval($row['cr_transferred_out']);
              $remain_debit_display_ipd = floatval(cleanNum($row['debit']));
              $original_debit_display_ipd = $remain_debit_display_ipd + $cr_amt_display_ipd;
          } else {
              $original_debit_display_ipd = floatval(cleanNum($row['debit']));
              $cr_amt_display_ipd = floatval(cleanNum($row['debit']));
              $remain_debit_display_ipd = 0.0;
          }

          $cr_payload_data = [
              'vn' => (string)$row['an'],
              'hn' => (string)($row['hn'] ?? ''),
              'ptname' => (string)($row['ptname'] ?? ''),
              'vstdate' => (string)($row['dchdate'] ?? ''),
              'pttypename' => (string)($row['pttypename'] ?? ''),
              'hospmain' => '',
              'income' => floatval(cleanNum($row['income_original'] ?? ($row['income'] ?? $original_debit_display_ipd))),
              'paid' => floatval(cleanNum($row['incomediff_original'] ?? ($row['incomediff'] ?? 0))),
              'debit' => $original_debit_display_ipd,
              'origin_acc' => (string)($row['cr_origin_acc'] ?? $row['accountcode']),
              'target_acc' => '1102050101.217',
              'cr_types' => $cr_types,
              'cr_amount' => $cr_amt_display_ipd,
              'remain_debit' => $remain_debit_display_ipd,
              'items' => $cr_items
          ];
          $payload_json_str = htmlspecialchars(json_encode($cr_payload_data, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');

          foreach ($cr_types as $ct) {
              $ct_amt = isset($cr_subgroup_amounts_i[$ct]) ? floatval($cr_subgroup_amounts_i[$ct]) : 0;
              $ct_amt_label = ($ct_amt > 0) ? ' (฿' . number_format($ct_amt, 2) . ')' : '';
              $cr_badge_html .= ' <span class="badge bg-label-primary font-monospace py-0 px-1 cr-item-badge-click cr-subgroup-badge" data-cr-subgroup="' . htmlspecialchars($ct) . '" data-filter-subgroup="' . htmlspecialchars($ct) . '" style="font-size:11px; cursor:pointer;" data-cr-payload="' . $payload_json_str . '" onclick="openCrPatientBreakdownModal(this, \'' . htmlspecialchars($ct, ENT_QUOTES) . '\')" title="คลิกดูรายการเฉพาะกลุ่ม ' . htmlspecialchars($ct) . $ct_amt_label . '">' . htmlspecialchars($ct) . '</span>';
          }

          if (!empty($row['cr_origin_acc']) && $row['cr_origin_acc'] !== '1102050101.217') {
              $orig_short = str_replace('1102050101.', '.', $row['cr_origin_acc']);
              $cr_badge_html .= ' <span class="badge bg-label-info font-monospace py-0 px-1 cr-item-badge-click cr-subgroup-badge cr-badge-all" data-filter-subgroup="ALL" style="font-size:10px; cursor:pointer;" data-cr-payload="' . $payload_json_str . '" onclick="openCrPatientBreakdownModal(this, \'ALL\')" title="โอนมาจากผัง ' . htmlspecialchars($row['cr_origin_acc']) . ' (คลิกเพื่อดูทุกกลุ่มย่อยที่โอนมา)"><i class="bx bx-transfer-alt"></i> โอนจาก ' . htmlspecialchars($orig_short) . '</span>';
          } elseif (!empty($row['cr_transferred_out']) && $row['cr_transferred_out'] > 0) {
              $cr_badge_html .= ' <span class="badge bg-label-warning font-monospace py-0 px-1 cr-item-badge-click cr-subgroup-badge cr-badge-all" data-filter-subgroup="ALL" style="font-size:10px; cursor:pointer;" data-cr-payload="' . $payload_json_str . '" onclick="openCrPatientBreakdownModal(this, \'ALL\')" title="ตัดยอด CR ออกไปผัง .217 จำนวน ฿' . number_format($row['cr_transferred_out'], 2) . ' (คลิกเพื่อดูรายการ)"><i class="bx bx-cut"></i> ตัด CR -฿' . number_format($row['cr_transferred_out'], 2) . '</span>';
          }
      }

      // SSS Badge & Breakdown Payload (IPD)
      $sss_types = !empty($row['sss_types']) ? $row['sss_types'] : (isset($sss_map_ipd[$an]['sss_types']) ? $sss_map_ipd[$an]['sss_types'] : []);
      $sss_items = !empty($row['sss_items']) ? $row['sss_items'] : (isset($sss_map_ipd[$an]['items']) ? $sss_map_ipd[$an]['items'] : []);

      if ($is_sss_target_account_ipd && (!empty($sss_types) || !empty($row['sss_origin_acc']) || !empty($row['sss_transferred_out']))) {
          $original_debit_sss_ipd = 0.0;
          $sss_amt_display_ipd = 0.0;
          $remain_debit_sss_ipd = 0.0;

          // ถ้ายอดถูกบันทึกลง breakdown แล้ว ให้ล็อคยอดตาม breakdown เสมอ
          if (isset($sss_bd_map_ipd[$an])) {
              $sss_amt_display_ipd = floatval($sss_bd_map_ipd[$an]['item_amount']);
              $remain_debit_sss_ipd = floatval($sss_bd_map_ipd[$an]['general_remain_amount']);
              $original_debit_sss_ipd = $remain_debit_sss_ipd + $sss_amt_display_ipd;
          } elseif ($is_target_310) {
              $sss_amt_display_ipd = floatval(cleanNum($row['debit']));
              if (isset($all_sss_visits_ipd[$an])) {
                  $v_info = $all_sss_visits_ipd[$an];
                  $original_debit_sss_ipd = floatval($v_info['original_debit'] ?? ($v_info['sss_amount'] + $v_info['general_remain_amount']));
                  $remain_debit_sss_ipd = floatval($v_info['general_remain_amount'] ?? 0);
              } else {
                  $original_debit_sss_ipd = $sss_amt_display_ipd;
                  $remain_debit_sss_ipd = 0.0;
              }
          } elseif (!empty($row['sss_transferred_out']) && $row['sss_transferred_out'] > 0) {
              $sss_amt_display_ipd = floatval($row['sss_transferred_out']);
              $remain_debit_sss_ipd = floatval(cleanNum($row['debit']));
              $original_debit_sss_ipd = $remain_debit_sss_ipd + $sss_amt_display_ipd;
          } else {
              $original_debit_sss_ipd = floatval(cleanNum($row['debit']));
              $sss_amt_display_ipd = floatval(cleanNum($row['debit']));
              $remain_debit_sss_ipd = 0.0;
          }

          $sss_payload_data = [
              'vn' => (string)$row['an'],
              'hn' => (string)($row['hn'] ?? ''),
              'ptname' => (string)($row['ptname'] ?? ''),
              'vstdate' => (string)($row['dchdate'] ?? ($row['admdate'] ?? '')),
              'pttypename' => (string)($row['pttypename'] ?? ($row['pttype_eclaim_name'] ?? '')),
              'hospmain' => '',
              'income' => floatval(cleanNum($row['income_original'] ?? ($row['income'] ?? $original_debit_sss_ipd))),
              'paid' => floatval(cleanNum($row['incomediff_original'] ?? ($row['incomediff'] ?? 0))),
              'debit' => $original_debit_sss_ipd,
              'origin_acc' => (string)($row['sss_origin_acc'] ?? $row['accountcode']),
              'target_acc' => '1102050101.310',
              'sss_types' => $sss_types,
              'sss_amount' => $sss_amt_display_ipd,
              'remain_debit' => $remain_debit_sss_ipd,
              'items' => $sss_items
          ];
          $sss_payload_json_str = htmlspecialchars(json_encode($sss_payload_data, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');

          foreach ($sss_types as $st) {
              $st_amt = isset($sss_subgroup_amounts_i[$st]) ? floatval($sss_subgroup_amounts_i[$st]) : 0;
              $st_amt_label = ($st_amt > 0) ? ' (฿' . number_format($st_amt, 2) . ')' : '';
              $cr_badge_html .= ' <span class="badge bg-label-primary font-monospace py-0 px-1 sss-item-badge-click cr-subgroup-badge" data-cr-subgroup="' . htmlspecialchars($st) . '" data-filter-subgroup="' . htmlspecialchars($st) . '" style="font-size:11px; cursor:pointer;" data-sss-payload="' . $sss_payload_json_str . '" onclick="openSssPatientBreakdownModal(this)" title="คลิกดูรายการ Instrument ประกันสังคม ' . htmlspecialchars($st) . $st_amt_label . '">' . htmlspecialchars($st) . '</span>';
          }

          if (!empty($row['sss_origin_acc']) && $row['sss_origin_acc'] !== '1102050101.310') {
              $orig_short = str_replace('1102050101.', '.', $row['sss_origin_acc']);
              $cr_badge_html .= ' <span class="badge bg-label-info font-monospace py-0 px-1 sss-item-badge-click cr-subgroup-badge cr-badge-all" data-filter-subgroup="ALL" style="font-size:10px; cursor:pointer;" data-sss-payload="' . $sss_payload_json_str . '" onclick="openSssPatientBreakdownModal(this)" title="โอนมาจากผัง ' . htmlspecialchars($row['sss_origin_acc']) . '"><i class="bx bx-transfer-alt"></i> โอนจาก ' . htmlspecialchars($orig_short) . '</span>';
          } elseif (!empty($row['sss_transferred_out']) && $row['sss_transferred_out'] > 0) {
              $cr_badge_html .= ' <span class="badge bg-label-warning font-monospace py-0 px-1 sss-item-badge-click cr-subgroup-badge cr-badge-all" data-filter-subgroup="ALL" style="font-size:10px; cursor:pointer;" data-sss-payload="' . $sss_payload_json_str . '" onclick="openSssPatientBreakdownModal(this)" title="ตัดยอด Instrument ออกไปผัง .310 จำนวน ฿' . number_format($row['sss_transferred_out'], 2) . '"><i class="bx bx-cut"></i> ตัด Instrument -฿' . number_format($row['sss_transferred_out'], 2) . '</span>';
          }
      }

      // 🌟 คำนวณยอดเงินชดเชยและดึงใบเสร็จแยกตามกลุ่มย่อย CR (IPD) — แยกตามคอลัมน์กองทุน STM (AE / INST) โดยไม่ Cap และไม่ไหลข้ามกลุ่มย่อย
      $cr_subgroup_comps_i = [];
      $child_cr_total_comp = 0.0;
      if (isset($cr_stm_map_ipd[$an]) && cleanNum($cr_stm_map_ipd[$an]['compensated']) > 0) {
          $child_cr_total_comp = floatval(cleanNum($cr_stm_map_ipd[$an]['compensated']));
      } elseif (isset($cr_bd_map_ipd[$an]) && cleanNum($cr_bd_map_ipd[$an]['compensated']) > 0) {
          $child_cr_total_comp = floatval(cleanNum($cr_bd_map_ipd[$an]['compensated']));
      } elseif ($is_target_217 && (!isset($row['cr_origin_acc']) || $row['cr_origin_acc'] === '1102050101.217')) {
          $child_cr_total_comp = floatval(cleanNum($row['follow_money']));
      }

      $ae_stm_val = isset($cr_stm_map_ipd[$an]['ae']) ? floatval(cleanNum($cr_stm_map_ipd[$an]['ae'])) : 0.0;
      $inst_stm_val = isset($cr_stm_map_ipd[$an]['inst']) ? floatval(cleanNum($cr_stm_map_ipd[$an]['inst'])) : 0.0;

      if (!empty($cr_types)) {
          if (count($cr_types) === 1) {
              // มีกลุ่มย่อยเดียว -> แสดงยอดชดเชย .217 เต็มจำนวนโดยไม่ Cap
              $cr_subgroup_comps_i[$cr_types[0]] = $child_cr_total_comp;
          } elseif ($ae_stm_val > 0 || $inst_stm_val > 0) {
              // มีหลายกลุ่มย่อย และมีข้อมูลแยกกองทุน AE / INST จาก STM -> จัดสรรตามกองทุนจริงโดยไม่ Cap และไม่เทข้ามกลุ่ม
              $ae_assigned = false;
              $inst_assigned = false;
              foreach ($cr_types as $ct) {
                  if (!$ae_assigned && (strpos($ct, 'รถรีเฟอร์') !== false || strpos($ct, 'AE') !== false)) {
                      $cr_subgroup_comps_i[$ct] = $ae_stm_val;
                      $ae_assigned = true;
                  } elseif (!$inst_assigned && (strpos($ct, 'Instrument') !== false || strpos($ct, 'เครื่องมือ') !== false)) {
                      $cr_subgroup_comps_i[$ct] = $inst_stm_val;
                      $inst_assigned = true;
                  } else {
                      $cr_subgroup_comps_i[$ct] = 0.0;
                  }
              }
          } else {
              // กรณีไม่มีคอลัมน์ AE/INST แยกใน STM (เช่น ข้อมูลตัดรายตัว) -> แสดงตามสัดส่วนโดยไม่ทิ้งยอด
              $allocated_comp_so_far = 0.0;
              $ct_cnt = count($cr_types);
              foreach ($cr_types as $ct_idx => $ct) {
                  $sg_amt = isset($cr_subgroup_amounts_i[$ct]) ? floatval($cr_subgroup_amounts_i[$ct]) : 0.0;
                  if ($ct_idx === $ct_cnt - 1) {
                      $c_comp = max(0.0, $child_cr_total_comp - $allocated_comp_so_far);
                  } else {
                      $remain_comp = max(0.0, $child_cr_total_comp - $allocated_comp_so_far);
                      $c_comp = min($remain_comp, $sg_amt);
                  }
                  $cr_subgroup_comps_i[$ct] = $c_comp;
                  $allocated_comp_so_far += $c_comp;
              }
          }
      }

      // ใบเสร็จและวันที่ของผังลูก CR (ไม่ดึงเลขใบเสร็จจากผังแม่ .202 มาใช้ หากผังลูก .217 ยังไม่ได้รับชดเชย/ยังไม่ได้ตัดบิลเอง)
      $child_cr_bill = '';
      $child_cr_billdate = '';
      $child_cr_rep = '';
      if (isset($cr_bd_map_ipd[$an])) {
          $child_cr_bill = trim($cr_bd_map_ipd[$an]['bill'] ?? '');
          $child_cr_billdate = trim($cr_bd_map_ipd[$an]['billdate'] ?? '');
      }
      if (empty($child_cr_bill) || $child_cr_bill === '-' || $child_cr_bill === '0000/0000') {
          if (isset($cr_stm_map_ipd[$an])) {
              $child_cr_bill = trim($cr_stm_map_ipd[$an]['bill'] ?? '');
              $child_cr_billdate = trim($cr_stm_map_ipd[$an]['billdate'] ?? '');
          }
      }
      if (empty($child_cr_bill) || $child_cr_bill === '-' || $child_cr_bill === '0000/0000') {
          // อนุญาตให้ดึงจาก $row['bill'] เฉพาะเคสที่เป็นลูกหนี้ผัง .217 โดยตรงแต่แรกเท่านั้น (ห้ามดึงบิลของผังแม่ .202 มาทับเคสที่โอนเข้า .217)
          $is_native_217_row = ($is_target_217 && (!isset($row['cr_origin_acc']) || $row['cr_origin_acc'] === '1102050101.217'));
          if ($is_native_217_row && !empty($row['bill']) && trim($row['bill']) !== '-') {
              $child_cr_bill = trim($row['bill']);
              $child_cr_billdate = trim($row['billdate'] ?? '');
          }
      }
      if ($child_cr_bill === '-' || $child_cr_bill === '0000/0000') {
          $child_cr_bill = '';
          $child_cr_billdate = '';
      }

      // 🌟 ดึงเลขที่หนังสือ REP จาก Statement ของ CR เฉพาะเมื่อมีแถว .217 จริงใน imr_tb_check_invoice
      if (isset($cr_stm_map_ipd[$an]['rep']) && !empty($cr_stm_map_ipd[$an]['rep'])) {
          $child_cr_rep = trim($cr_stm_map_ipd[$an]['rep']);
      } elseif ($is_target_217 && isset($all_rep_map_ipd[$an]) && !empty($all_rep_map_ipd[$an])) {
          $child_cr_rep = trim($all_rep_map_ipd[$an]);
      }

      // SSS subgroup comps and bill
      $sss_subgroup_comps_i = [];
      $child_sss_total_comp = 0.0;
      if (isset($sss_bd_map_ipd[$an]) && !empty($sss_bd_map_ipd[$an]['compensated'])) {
          $child_sss_total_comp = floatval(cleanNum($sss_bd_map_ipd[$an]['compensated']));
      } elseif (isset($sss_stm_map_ipd[$an]) && !empty($sss_stm_map_ipd[$an]['compensated'])) {
          $child_sss_total_comp = floatval(cleanNum($sss_stm_map_ipd[$an]['compensated']));
      } elseif ($is_target_310) {
          $child_sss_total_comp = floatval(cleanNum($row['follow_money']));
      }
      if (!empty($sss_types)) {
          foreach ($sss_types as $st) {
              $sg_amt_s = isset($sss_subgroup_amounts_i[$st]) ? floatval($sss_subgroup_amounts_i[$st]) : 0.0;
              $sss_subgroup_comps_i[$st] = min($child_sss_total_comp, $sg_amt_s);
          }
      }
      $child_sss_bill = trim($sss_bd_map_ipd[$an]['bill'] ?? ($sss_stm_map_ipd[$an]['bill'] ?? ''));
      $child_sss_billdate = trim($sss_bd_map_ipd[$an]['billdate'] ?? ($sss_stm_map_ipd[$an]['billdate'] ?? ''));
      $child_sss_rep = '';
      if (isset($sss_stm_map_ipd[$an]['rep']) && !empty($sss_stm_map_ipd[$an]['rep'])) {
          $child_sss_rep = trim($sss_stm_map_ipd[$an]['rep']);
      } elseif (isset($all_rep_map_ipd[$an]) && !empty($all_rep_map_ipd[$an])) {
          $child_sss_rep = trim($all_rep_map_ipd[$an]);
      }
      if ($child_sss_bill === '-' || $child_sss_bill === '0000/0000') {
          $child_sss_bill = '';
          $child_sss_billdate = '';
      }

      $child_bill_final = !empty($child_cr_bill) ? $child_cr_bill : $child_sss_bill;
      $child_billdate_final = !empty($child_cr_billdate) ? $child_cr_billdate : $child_sss_billdate;

      if ($is_target_217) {
          $child_rep_final = !empty($child_cr_rep) ? $child_cr_rep : (isset($all_rep_map_ipd[$an]) ? trim($all_rep_map_ipd[$an]) : '');
          $rep_show = $child_rep_final;
      } elseif ($is_target_310) {
          $child_rep_final = !empty($child_sss_rep) ? $child_sss_rep : (isset($all_rep_map_ipd[$an]) ? trim($all_rep_map_ipd[$an]) : '');
          $rep_show = $child_rep_final;
      } else {
          $child_rep_final = !empty($child_cr_rep) ? $child_cr_rep : (!empty($child_sss_rep) ? $child_sss_rep : ($all_rep_map_ipd[$an] ?? ''));
          $rep_show = !empty($child_rep_final) ? $child_rep_final : (!empty($row['rep']) ? $row['rep'] : ($all_rep_map_ipd[$an] ?? ''));
      }

      $all_subgroup_amounts_i = array_merge($cr_subgroup_amounts_i, $sss_subgroup_amounts_i);
      $amounts_json_i = htmlspecialchars(json_encode($all_subgroup_amounts_i, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
      $all_subgroup_comps_i = array_merge($cr_subgroup_comps_i, $sss_subgroup_comps_i);
      $comps_json_i = htmlspecialchars(json_encode($all_subgroup_comps_i, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');

      $an = $row['an'];
      $paid_partial_i = isset($partial_payments_map_ipd[$an]) ? floatval($partial_payments_map_ipd[$an]['total_paid']) : 0.0;
      if ($paid_partial_i == 0.0) {
          $chk_p_i = mysqli_query($conn, "SELECT SUM(pay_amount) as total_paid FROM imr_tb_payment_history WHERE ref_vn_an = '$an'");
          if ($chk_p_i && $rp_i = mysqli_fetch_assoc($chk_p_i)) {
              $paid_partial_i = floatval(cleanNum($rp_i['total_paid']));
          }
      }

      $orig_income_i = floatval(cleanNum($row["income"]));
      $orig_incomediff_i = floatval(cleanNum($row["incomediff"]));
      $orig_debit_i = floatval(cleanNum($row["debit"]));

      if ($paid_partial_i > 0) {
          $display_incomediff_i = $orig_incomediff_i + $paid_partial_i;
          $display_debit_i = max(0.0, $orig_debit_i - $paid_partial_i);
      } else {
          $display_incomediff_i = $orig_incomediff_i;
          $display_debit_i = $orig_debit_i;
      }

      // 🌟 สำหรับผังลูก .217 / .310 ที่โอนมาจากผังแม่ (.202 ฯลฯ):
      // ห้ามใช้เลขใบเสร็จ/วันที่ใบเสร็จ/follow_money ของผังแม่มาแสดงเป็นว่าผังลูกจ่ายแล้ว
      if ($is_target_217 && !empty($row['cr_origin_acc']) && $row['cr_origin_acc'] !== '1102050101.217') {
          $row['bill'] = $child_cr_bill;
          $row['billdate'] = $child_cr_billdate;
          $row['follow_money'] = $child_cr_total_comp;
      } elseif ($is_target_310 && !empty($row['sss_origin_acc']) && $row['sss_origin_acc'] !== '1102050101.310') {
          $row['bill'] = $child_sss_bill;
          $row['billdate'] = $child_sss_billdate;
          $row['follow_money'] = $child_sss_total_comp;
      }

      // ตรวจสอบสถานะการตัดหนี้ด้วย Statement (STM) — แยกตามผังบัญชี (.217 / .310 / ผังหลัก .202) อิสระ 100%
      $is_stm_cut_i = false;
      $stm_comp_i = null;
      if ($is_target_217) {
          if (!empty($child_cr_rep)) {
              $is_stm_cut_i = true;
          }
          if (isset($all_stm_comp_map_ipd[$an])) {
              $stm_comp_i = $all_stm_comp_map_ipd[$an];
              $is_stm_cut_i = true;
          } elseif (isset($cr_stm_map_ipd[$an]['compensated']) && cleanNum($cr_stm_map_ipd[$an]['compensated']) > 0) {
              $stm_comp_i = floatval(cleanNum($cr_stm_map_ipd[$an]['compensated']));
              $is_stm_cut_i = true;
          }
      } elseif ($is_target_310) {
          if (!empty($child_sss_rep)) {
              $is_stm_cut_i = true;
          }
          if (isset($all_stm_comp_map_ipd[$an])) {
              $stm_comp_i = $all_stm_comp_map_ipd[$an];
              $is_stm_cut_i = true;
          } elseif (isset($sss_stm_map_ipd[$an]['compensated']) && cleanNum($sss_stm_map_ipd[$an]['compensated']) > 0) {
              $stm_comp_i = floatval(cleanNum($sss_stm_map_ipd[$an]['compensated']));
              $is_stm_cut_i = true;
          }
      } else {
          if (!empty($rep_show)) {
              $is_stm_cut_i = true;
          }
          if (isset($all_stm_comp_map_ipd[$an])) {
              $stm_comp_i = $all_stm_comp_map_ipd[$an];
              $is_stm_cut_i = true;
          }
      }

      echo '  <tr class="main-patient-row" data-cr-type="' . htmlspecialchars($cr_type_str) . '" data-cr-amounts="' . $amounts_json_i . '" data-cr-comps="' . $comps_json_i . '" data-cr-bill="' . htmlspecialchars($child_bill_final, ENT_QUOTES, 'UTF-8') . '" data-cr-billdate="' . htmlspecialchars($child_billdate_final, ENT_QUOTES, 'UTF-8') . '" data-cr-rep="' . htmlspecialchars($child_rep_final, ENT_QUOTES, 'UTF-8') . '" data-full-debit="' . $display_debit_i . '" data-orig-debit="' . $orig_debit_i . '" data-paid-partial="' . $paid_partial_i . '" data-full-income="' . $orig_income_i . '" data-stm-locked="' . ($is_stm_cut_i ? 'true' : 'false') . '" '.$row_color.'><td style="text-align: center;"><input type="checkbox" name="select[]" value="'.$row["an"].'" style=" width: 20px; height: 20px;"></td>';

      // =================================================================
      // CASE 1: มีเลข Bill แล้ว (จบหนี้)
      // =================================================================
      if($row["bill"]){

           $days_show = "-";
           if(!empty($row["dchdate"])){
               $start = $parseThaiDate($row["dchdate"]);
               $end = new DateTime();
               $found_end_date = false;

               if(!empty($row["billdate"])){
                   $chkDate = $parseThaiDate($row["billdate"]);
                   if($chkDate) {
                       $end = $chkDate;
                       $found_end_date = true;
                   }
               }

               if(!$found_end_date && !empty($row["mobile"])){
                   $chkDateMobile = $parseThaiDate($row["mobile"]);
                   if($chkDateMobile) {
                       $end = $chkDateMobile;
                   }
               }

               if($start){
                   $diff = $start->diff($end);
                   $days_show = number_format($diff->days) . " วัน";
               }
           }

           $an_check = $row["an"];
           $chk_history = mysqli_query($conn, "SELECT id FROM imr_tb_payment_history WHERE ref_vn_an = '$an_check' LIMIT 1");
           $is_partial = (mysqli_num_rows($chk_history) > 0);

           if ($is_partial) {
               $balance_check = $display_debit_i;

               if ($balance_check <= 0.01) {
                   $show_bill_main = format_debtor_bill_no($row["bill"]);
                   $show_date_main = $row["billdate"];
                   $bg_color_main  = 'background: #e6ffe6;'; // เขียวอ่อน = จ่ายครบแล้ว
               } else {
                   $show_bill_main = "";
                   $show_date_main = "";
                   $bg_color_main  = 'background: #fff5e7;';
               }
           } else {
               $show_bill_main = format_debtor_bill_no($row["bill"]);
               $show_date_main = $row["billdate"];
               $bg_color_main  = (!empty($row["bill"]) && trim($row["bill"]) !== '-') ? 'background: #e6ffe6;' : 'background: #fff5e7;';
           }

           if ($is_stm_cut_i && $stm_comp_i !== null) {
               $show_comp_main_i = $stm_comp_i;
           } else {
               $show_comp_main_i = cleanNum($row["follow_money"]);
           }

           if ($is_stm_cut_i) {
               if (empty($show_bill_main) && !empty($all_stm_bill_map_ipd[$an])) {
                   $show_bill_main = format_debtor_bill_no($all_stm_bill_map_ipd[$an]);
               }
               if (empty($show_date_main) && !empty($all_stm_billdate_map_ipd[$an])) {
                   $show_date_main = $all_stm_billdate_map_ipd[$an];
               }
               $cell_comp_attr_i = 'style="text-align: center;padding: 0px;background: #ffffff;" data-stm-locked="true" title="รายการนี้ตัดหนี้ด้วย Statement REP ' . htmlspecialchars($rep_show, ENT_QUOTES, 'UTF-8') . ' ไม่สามารถแก้ไขได้"';
               $cell_bill_attr_i = 'class="mask-bill" style="text-align: center;background: #ffffff;" data-stm-locked="true" title="รายการนี้ตัดหนี้ด้วย Statement REP ' . htmlspecialchars($rep_show, ENT_QUOTES, 'UTF-8') . ' ไม่สามารถแก้ไขได้"';
               $cell_date_attr_i = 'class="mask-date" style="text-align: center;background: #ffffff;" data-stm-locked="true" title="รายการนี้ตัดหนี้ด้วย Statement REP ' . htmlspecialchars($rep_show, ENT_QUOTES, 'UTF-8') . ' ไม่สามารถแก้ไขได้"';
               $compensatedaa += cleanNum($show_comp_main_i);
           } else {
               $cell_comp_attr_i = 'style="text-align: center;padding: 0px;background: #fff5e7;" contenteditable data-data1i="'.$row["an"].'"';
               $cell_bill_attr_i = 'class="mask-bill" style="text-align: center;'.$bg_color_main.'" contenteditable data-data2i="'.$row["an"].'"';
               $cell_date_attr_i = 'class="mask-date" style="text-align: center;'.$bg_color_main.'" contenteditable data-data3i="'.$row["an"].'"';
               $follow_money += cleanNum($show_comp_main_i);
           }

           echo ' <td style="text-align: center;">'.$i.'</td>
                  <td style="text-align: center;">'.$row["an"].'</td>
                  <td style="text-align: center;">'.$row["cid"].'</td>
                  <td>'.$row["ptname"].$cr_badge_html.'</td>
                  <td>'.$row["pttypename"].'</td>
                  <td style="text-align: center;">'.$row["admdate"].'-'.$row["dchdate"].'</td>
                  <td style="text-align: center;">'.$days_show.'</td>
                  <td style="text-align: right;">'.formatMoney($orig_income_i, 2).'</td>
                  <td style="text-align: right;">'.formatMoney($display_incomediff_i, 2).'</td>
                  <td style="text-align: right;">'.formatMoney($display_debit_i, 2).'</td>
                  <td ' . $cell_comp_attr_i . '>' . formatMoney($show_comp_main_i, 2) . '</td>
                  <td ' . $cell_bill_attr_i . '>' . $show_bill_main . '</td>
                  <td ' . $cell_date_attr_i . '>' . $show_date_main . '</td>
                  <td style="text-align: center;padding: 0px;background: #fff;" >'.$rep_show.'</td>
                  <td style="text-align: center;padding: 0px;background: #fff;" >'.$row["hn"].'</td>
              </tr>';

      }else{
          // =================================================================
          // CASE 2: ยังไม่มี Bill แต่มีข้อมูลใน Mobile (Regex)
          // =================================================================
          $an =$row["an"];

          // 🛑 ป้องกันเคสโอนเข้าผังลูก ดึงใบเสร็จและเงินชดเชยของผังแม่มาใช้ (ฝั่งลูกจะมี STM มาตัดอีกที)
          $is_child_transferred = ($is_target_217 || $is_target_310) 
              && (
                  ($is_target_217 && isset($all_cr_visits_ipd[$an]))
                  || ($is_target_310 && isset($all_sss_visits_ipd[$an]))
              );

          $sql1 = "SELECT o.an,
                  stm.mother_comp,
                  stm.compensated,
                  o.mobile,
                  stm.rep,
                  SUM(dckd.compensated) as compensatedckd,
                  SUM(ckd_ofc.amount) as compensatedckd_ofc,
                  dckd.rep as repckd,
                  ckd_ofc.stm_doc as stm_doc
                  FROM imr_tb_debtor_rights_ipd o
                  LEFT JOIN (
                      SELECT vn, MAX(rep) as rep,
                             SUM(CASE WHEN accountcode NOT IN ('1102050101.216', '1102050101.217') THEN compensated ELSE 0 END) as mother_comp,
                             SUM(compensated) as compensated
                      FROM imr_tb_check_invoice
                      GROUP BY vn
                  ) stm on stm.vn=o.an
                  LEFT JOIN imr_tb_seamless_dckd dckd on dckd.vn=o.an
                  LEFT JOIN imr_tb_seamless_dckd_ofc ckd_ofc on ckd_ofc.vn=o.an
                  WHERE o.an='$an' and o.mobile REGEXP '^[0-9]{2,4}/[0-9]{2,4}-[0-9]{1,2}/[0-9]{1,2}/[0-9]{3,4}$' GROUP BY o.an ";

          $result1 = (!$is_child_transferred) ? mysqli_query($conn, $sql1) : false;

          if ($result1 && mysqli_num_rows($result1) > 0) {
              while ($row1 = mysqli_fetch_assoc($result1)) {
                if (isset($row1['cid'])) $row1['cid'] = decrypt_data($row1['cid']);
                if (isset($row1['tel'])) $row1['tel'] = decrypt_data($row1['tel']);

                $is_mother_acc = (!empty($row['cr_transferred_out']) || strpos($row['accountcode'], '1102050101.202') !== false);
                if ($is_mother_acc && isset($row1["mother_comp"]) && cleanNum($row1["mother_comp"]) > 0) {
                    $compensated = $row1["mother_comp"];
                } elseif($row1["compensated"]){ 
                    $compensated=$row1["compensated"]; 
                }
                else if($row1["compensatedckd"]){ $compensated=$row1["compensatedckd"]; }
                else{ $compensated=$row1["compensatedckd_ofc"]; }

                if (!empty($row['cr_transferred_out']) && isset($cr_comp) && $cr_comp > 0 && !$is_mother_acc) {
                    $compensated = max(0, cleanNum($compensated) - $cr_comp);
                }

                if($row1["rep"]){ $rep=$row1["rep"]; }
                else if($row1["repckd"]){ $rep=$row1["repckd"]; }
                else if(!empty($row1["stm_doc"])){ $rep=$row1["stm_doc"]; }
                else { $rep = $rep_show; }

                 list($bill1, $billdate1) = explode('-', $row1["mobile"]);

                 $days_show = "-";
                 if(!empty($row["dchdate"])){
                     $start = $parseThaiDate($row["dchdate"]);
                     $end = new DateTime();

                     if(!empty($billdate1)){
                          $chkDate = $parseThaiDate($billdate1);
                          if($chkDate) $end = $chkDate;
                     }

                     if($start){
                         $diff = $start->diff($end);
                         $days_show = number_format($diff->days) . " วัน";
                     }
                 }

                 echo '<td style="text-align: center;">'.$i.'</td>
                              <td style="text-align: center;">'.$row["an"].'</td>
                              <td style="text-align: center;">'.$row["cid"].'</td>
                              <td>'.$row["ptname"].$cr_badge_html.'</td>
                              <td>'.$row["pttypename"].'</td>
                              <td style="text-align: center;">'.$row["admdate"].'-'.$row["dchdate"].'</td>
                              <td style="text-align: center;">'.$days_show.'</td>
                              <td style="text-align: right;">'.formatMoney($orig_income_i, 2).'</td>
                              <td style="text-align: right;">'.formatMoney($display_incomediff_i, 2).'</td>
                              <td style="text-align: right;">'.formatMoney($display_debit_i, 2).'</td>
                              <td style="text-align: center;padding: 0px;background: #ffffff;" data-stm-locked="true" title="รายการนี้ตัดหนี้ด้วย Statement REP ' . htmlspecialchars($rep, ENT_QUOTES, 'UTF-8') . ' ไม่สามารถแก้ไขได้" >'.formatMoney($compensated, 2).'</td>
                              <td style="text-align: center;padding: 0px;background: #ffffff;" data-stm-locked="true" title="รายการนี้ตัดหนี้ด้วย Statement REP ' . htmlspecialchars($rep, ENT_QUOTES, 'UTF-8') . ' ไม่สามารถแก้ไขได้" >'.$bill1.'</td>
                              <td style="text-align: center;padding: 0px;background: #ffffff;" data-stm-locked="true" title="รายการนี้ตัดหนี้ด้วย Statement REP ' . htmlspecialchars($rep, ENT_QUOTES, 'UTF-8') . ' ไม่สามารถแก้ไขได้" >'.$billdate1.'</td>
                              <td style="text-align: center;padding: 0px;" >'.$rep.'</td>
                              <td style="text-align: center;padding: 0px;background: #fff;" >'.$row["hn"].'</td>
                          </tr>';

                $compensatedaa = $compensatedaa + cleanNum($compensated);
              }

            }else{
                 // =================================================================
                 // CASE 3: ยังไม่จ่าย (Pending)
                 // =================================================================
                 $days_show = "-";
                 if(!empty($row["dchdate"])){
                     $start = $parseThaiDate($row["dchdate"]);
                     $end = new DateTime();
                     if($start){
                         $diff = $start->diff($end);
                         $days_show = number_format($diff->days) . " วัน";
                     }
                 }

                 // [แก้ไข] IPD: ถ้ามีการแบ่งจ่ายและจ่ายครบแล้ว (follow_money >= debit) ให้ดึงเลขบิลงวดล่าสุดมาแสดง
                 $an_c3       = $row["an"];
                 $c3_bill     = format_debtor_bill_no($row["bill"]);     // ค่าเริ่มต้น (อาจว่าง)
                 $c3_billdate = $row["billdate"]; // ค่าเริ่มต้น (อาจว่าง)
                 $c3_bg       = 'background: #fff5e7;';
                 $c3_balance  = $display_debit_i;

                 if ($paid_partial_i > 0 && $c3_balance <= 0.01) {
                     $sql_c3 = "SELECT bill_no, bill_date FROM imr_tb_payment_history
                                WHERE ref_vn_an = '$an_c3' AND bill_no != ''
                                ORDER BY id DESC LIMIT 1";
                     $res_c3 = mysqli_query($conn, $sql_c3);
                     if ($res_c3 !== false && ($row_c3 = mysqli_fetch_assoc($res_c3))) {
                         $c3_bill = format_debtor_bill_no($row_c3['bill_no']);
                         if (!empty($row_c3['bill_date']) && $row_c3['bill_date'] !== '0000-00-00') {
                             $c3_billdate = function_exists('format_sql_date_to_th') 
                                 ? format_sql_date_to_th($row_c3['bill_date']) 
                                 : date('d/m/', strtotime($row_c3['bill_date'])) . ((int)date('Y', strtotime($row_c3['bill_date'])) + 543);
                         }
                         $c3_bg = 'background: #e6ffe6;'; // เขียวอ่อน = จ่ายครบแล้ว
                     }
                 }

                 $is_stm_cut_c3_i = (!empty($rep_show) || (isset($all_stm_comp_map_ipd[$an_c3]) && $all_stm_comp_map_ipd[$an_c3] > 0));
                 $stm_comp_c3_i = isset($all_stm_comp_map_ipd[$an_c3]) ? $all_stm_comp_map_ipd[$an_c3] : (isset($cr_stm_map_ipd[$an_c3]['compensated']) ? floatval(cleanNum($cr_stm_map_ipd[$an_c3]['compensated'])) : null);
                 if ($is_stm_cut_c3_i && $stm_comp_c3_i !== null) {
                     $show_comp_c3_i = $stm_comp_c3_i;
                 } else {
                     $show_comp_c3_i = cleanNum($row["follow_money"]);
                 }

                 if ($is_stm_cut_c3_i) {
                     if (empty($c3_bill) && !empty($all_stm_bill_map_ipd[$an_c3])) {
                         $c3_bill = format_debtor_bill_no($all_stm_bill_map_ipd[$an_c3]);
                     }
                     if (empty($c3_billdate) && !empty($all_stm_billdate_map_ipd[$an_c3])) {
                         $c3_billdate = $all_stm_billdate_map_ipd[$an_c3];
                     }
                     $c3_comp_attr_i = 'style="text-align: center;padding: 0px;background: #ffffff;" data-stm-locked="true" title="รายการนี้ตัดหนี้ด้วย Statement REP ' . htmlspecialchars($rep_show, ENT_QUOTES, 'UTF-8') . ' ไม่สามารถแก้ไขได้"';
                     $c3_bill_attr_i = 'class="mask-bill" style="text-align: center;background: #ffffff;" data-stm-locked="true" title="รายการนี้ตัดหนี้ด้วย Statement REP ' . htmlspecialchars($rep_show, ENT_QUOTES, 'UTF-8') . ' ไม่สามารถแก้ไขได้"';
                     $c3_date_attr_i = 'class="mask-date" style="text-align: center;background: #ffffff;" data-stm-locked="true" title="รายการนี้ตัดหนี้ด้วย Statement REP ' . htmlspecialchars($rep_show, ENT_QUOTES, 'UTF-8') . ' ไม่สามารถแก้ไขได้"';
                     $compensatedaa += cleanNum($show_comp_c3_i);
                 } else {
                     $c3_comp_attr_i = 'style="text-align: center;padding: 0px;'.$c3_bg.'" contenteditable data-data1i="'.$row["an"].'"';
                     $c3_bill_attr_i = 'class="mask-bill" style="text-align: center;'.$c3_bg.'" contenteditable data-data2i="'.$row["an"].'"';
                     $c3_date_attr_i = 'class="mask-date" style="text-align: center;'.$c3_bg.'" contenteditable data-data3i="'.$row["an"].'"';
                     $follow_money += cleanNum($show_comp_c3_i);
                 }

                 echo ' <td style="text-align: center;">'.$i.'</td>
                            <td style="text-align: center;">'.$row["an"].'</td>
                            <td style="text-align: center;">'.$row["cid"].'</td>
                            <td>'.$row["ptname"].$cr_badge_html.'</td>
                            <td>'.$row["pttypename"].'</td>
                            <td style="text-align: center;">'.$row["admdate"].'-'.$row["dchdate"].'</td>
                            <td style="text-align: center; color: red;">'.$days_show.'</td>
                            <td style="text-align: right;">'.formatMoney($orig_income_i, 2).'</td>
                            <td style="text-align: right;">'.formatMoney($display_incomediff_i, 2).'</td>
                            <td style="text-align: right;">'.formatMoney($display_debit_i, 2).'</td>
                            <td ' . $c3_comp_attr_i . '>' . formatMoney($show_comp_c3_i, 2) . '</td>
                            <td ' . $c3_bill_attr_i . '>' . $c3_bill . '</td>
                            <td ' . $c3_date_attr_i . '>' . $c3_billdate . '</td>
                            <td style="text-align: center;padding: 0px;background: #fff;" >'.$rep_show.'</td>
                            <td style="text-align: center;padding: 0px;background: #fff;" >'.$row["hn"].'</td>
                        </tr>';
            }
      }

      // =================================================================
      // แสดงรายการแบ่งชำระย่อย (Running Balance)
      // =================================================================
      $vn_ref = $row["an"];
      $sql_sub = "SELECT * FROM imr_tb_payment_history WHERE ref_vn_an = '$vn_ref' ORDER BY id ASC";
      $result_sub = mysqli_query($conn, $sql_sub);

      if (mysqli_num_rows($result_sub) > 0) {
          $count_sub = 1;
          $running_balance = $orig_debit_i;

          while ($sub = mysqli_fetch_assoc($result_sub)) {
            if (isset($sub['cid'])) $sub['cid'] = decrypt_data($sub['cid']);
            if (isset($sub['tel'])) $sub['tel'] = decrypt_data($sub['tel']);
            $pay_amount = $sub['pay_amount'];
            $running_balance = $running_balance - cleanNum($pay_amount);

            $sub_date_show = "-";
            if (!empty($sub['bill_date']) && $sub['bill_date'] !== '0000-00-00') {
                $sub_date_show = function_exists('format_sql_date_to_th') 
                    ? format_sql_date_to_th($sub['bill_date']) 
                    : date('d/m/', strtotime($sub['bill_date'])) . ((int)date('Y', strtotime($sub['bill_date'])) + 543);
            }

            $safe_note = htmlspecialchars($sub['note'], ENT_QUOTES, 'UTF-8');

            echo '<tr class="sub-payment-row" style="background-color: #f9fcff; font-size: 13px; color: #444;">';
            echo '<td colspan="9" style="text-align: right; border-right: none; color: #0027e5;">
                    <i class="bx bx-subdirectory-right"></i> แบ่งจ่ายงวดที่ '.$count_sub.' <small class="text-muted">'.$sub['note'].'</small>
                  </td>';
            echo '<td style="text-align: right; font-weight: bold; color: #008a0e;">'.formatMoney($pay_amount, 2).'</td>';
            echo '<td style="text-align: right; font-weight: bold; color: #d9534f; background-color: #fff0f0;">'.formatMoney($running_balance, 2).'</td>';
            echo '<td style="text-align: center; color: #0027e5;">'.formatMoney($pay_amount, 2).'</td>';
            echo '<td style="text-align: center;">'.format_debtor_bill_no($sub['bill_no']).'</td>';
            echo '<td style="text-align: center;">'.$sub_date_show.'</td>';
            echo '<td style="text-align: center;">
                    <a href="javascript:void(0)" class="btn-edit-partial"
                       onclick="editPartial(this)"
                       data-id="'.$sub['id'].'"
                       data-vn="'.$vn_ref.'"
                       data-amount="'.$sub['pay_amount'].'"
                       data-bill="'.htmlspecialchars(format_debtor_bill_no($sub['bill_no']), ENT_QUOTES, 'UTF-8').'"
                       data-date="'.$sub_date_show.'"
                       data-note="'.$safe_note.'">
                        <i class="bx bx-edit text-warning" style="cursor: pointer;"></i>
                    </a>
                    &nbsp;
                    <a href="javascript:void(0)" class="btn-delete-partial"
                       onclick="deletePartial(this)"
                       data-id="'.$sub['id'].'"
                       data-vn="'.$vn_ref.'"
                       data-type="IPD">
                        <i class="bx bx-trash text-danger" style="cursor: pointer;"></i>
                    </a>
                  </td>';
            echo '<td style="background-color: #fff;"></td>';
            echo '</tr>';

            $count_sub++;
          }
      }

      $income = $income + $orig_income_i;
      $incomediff = $incomediff + $display_incomediff_i;
      $debit = $debit + $display_debit_i;
      // follow_money และ compensatedaa คำนวณสะสมในแต่ละ CASE เรียบร้อยแล้ว
    }

    // คำนวณเปอเซ็นต์ยอดชดเชยท้ายตารางรวม
    $percen = 0;
    if($debit > 0) {
        $percen = (($follow_money+$compensatedaa)/$debit)*100;
    }

    echo '<tr class="spacer-row"><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>';
    echo '<tr class="summary-total-row" style="font-weight: bold; background: linear-gradient(268deg, #2a3d5d 0%, #1e2b4b 100%) !important; color: #ffffff !important;">
            <td style="text-align: center; background: transparent !important; color: #ffffff !important;" colspan="8">
                รวม <span id="i0" style="display:none;">'.$i.'</span>
                <span id="modal_report_title_data" style="display:none;" data-title="'.htmlspecialchars($modal_full_title, ENT_QUOTES, 'UTF-8').'"></span>
                <script id="cr_subgroup_summary_json" type="application/json">' . json_encode($subgroup_stats_ipd, JSON_UNESCAPED_UNICODE) . '</script>
            </td>
            <td style="text-align: right; background: transparent !important; color: #ffffff !important;" id="i1">&nbsp;'.formatMoney($income, 2).'</td>
            <td style="text-align: right; background: transparent !important; color: #ffffff !important;" id="i2">&nbsp;'.formatMoney($incomediff, 2).'</td>
            <td style="text-align: right; background: transparent !important; color: #ffffff !important;" id="i3">&nbsp;'.formatMoney($debit, 2).'</td>
            <td style="text-align: right; background: transparent !important; color: #ffffff !important;" id="i4">&nbsp;'.number_format($follow_money+$compensatedaa,2).' ('.formatMoney($percen, 2).')</td>
            <td style="text-align: right; background: transparent !important; color: #ffffff !important;" id="i5">&nbsp;</td>
            <td style="text-align: right; background: transparent !important; color: #ffffff !important;" id="i6">&nbsp;</td>
            <td style="text-align: right; background: transparent !important; color: #ffffff !important;" id="i7">
                <input readonly type="text" id="typecc" name="typecc" value="IPD" data-iid="'.$id.'" readonly style="border: none;width: 40px;text-align: center;background-color: transparent;color: #fff;" />
            </td>
            <td style="background: transparent !important; color: #ffffff !important;"></td>
          </tr>';
  } else {
    echo '<tr class="summary-total-row">
            <td colspan="16" style="text-align: center; padding: 25px; color: #64748b;">
                <i class="bx bx-info-circle fs-4 me-1"></i> ไม่พบรายการลูกหนี้รายตัวในผังบัญชีนี้
                <span id="modal_report_title_data" style="display:none;" data-title="'.htmlspecialchars($modal_full_title, ENT_QUOTES, 'UTF-8').'"></span>
                <script id="cr_subgroup_summary_json" type="application/json">{}</script>
            </td>
          </tr>';
  }
}









if(isset($_POST['follow_money'])){

  $vn= mysqli_real_escape_string($conn, $_POST['follow_moneyvn']);
  $data= mysqli_real_escape_string($conn, $_POST['follow_money']);
  $typecc= mysqli_real_escape_string($conn, $_POST['typecc'] ?? 'OPD');
  $target_accountcode = isset($_POST['accountcode']) ? mysqli_real_escape_string($conn, $_POST['accountcode']) : '';

  $_SESSION['typecc'] = ($typecc === "OPD") ? "OPD" : "IPD";

  $is_cr_child = (strpos($target_accountcode, '1102050101.216') !== false || strpos($target_accountcode, '1102050101.217') !== false);
  $is_sss_child = (strpos($target_accountcode, '1102050101.309') !== false || strpos($target_accountcode, '1102050101.310') !== false);

  $clean_amt = floatval(cleanNum($data));
  $success = true;

  if ($is_cr_child) {
      $q_bd = mysqli_query($conn, "SELECT general_remain_amount FROM imr_tb_debtor_cr_breakdown WHERE visit_type = 'OPD' AND vn = '$vn' LIMIT 1");
      if ($q_bd && mysqli_num_rows($q_bd) > 0) {
          $r_bd = mysqli_fetch_assoc($q_bd);
          $success = mysqli_query($conn, "UPDATE imr_tb_debtor_cr_breakdown 
                   SET compensated = '$clean_amt',
                       settle_status = (CASE WHEN '$clean_amt' >= item_amount THEN 'SETTLED' WHEN '$clean_amt' > 0 THEN 'PARTIAL' ELSE 'WAIT' END)
                   WHERE visit_type = 'OPD' AND vn = '$vn'");
          if (floatval($r_bd['general_remain_amount']) <= 0) {
              mysqli_query($conn, "UPDATE imr_tb_debtor_rights_opd SET follow_money = '$data' WHERE vn = '$vn'");
          }
      } else {
          // รายการที่เป็น Native ใน 1102050101.216 หรือเดือนที่ไม่ได้เปิด CR Splitting
          $success = mysqli_query($conn, "UPDATE imr_tb_debtor_rights_opd SET follow_money = '$data' WHERE vn = '$vn'");
      }
  } elseif ($is_sss_child) {
      $q_bd = mysqli_query($conn, "SELECT general_remain_amount FROM imr_tb_debtor_sss_breakdown WHERE visit_type = 'OPD' AND vn = '$vn' LIMIT 1");
      if ($q_bd && mysqli_num_rows($q_bd) > 0) {
          $r_bd = mysqli_fetch_assoc($q_bd);
          $success = mysqli_query($conn, "UPDATE imr_tb_debtor_sss_breakdown 
                   SET compensated = '$clean_amt',
                       settle_status = (CASE WHEN '$clean_amt' >= item_amount THEN 'SETTLED' WHEN '$clean_amt' > 0 THEN 'PARTIAL' ELSE 'WAIT' END)
                   WHERE visit_type = 'OPD' AND vn = '$vn'");
          if (floatval($r_bd['general_remain_amount']) <= 0) {
              mysqli_query($conn, "UPDATE imr_tb_debtor_rights_opd SET follow_money = '$data' WHERE vn = '$vn'");
          }
      } else {
          $success = mysqli_query($conn, "UPDATE imr_tb_debtor_rights_opd SET follow_money = '$data' WHERE vn = '$vn'");
      }
  } else {
      $child_comp = 0;
      $q_cr = mysqli_query($conn, "SELECT compensated FROM imr_tb_debtor_cr_breakdown WHERE visit_type = 'OPD' AND vn = '$vn' LIMIT 1");
      if ($q_cr && $r_cr = mysqli_fetch_assoc($q_cr)) {
          $child_comp += floatval(cleanNum($r_cr['compensated']));
      }
      $q_sss = mysqli_query($conn, "SELECT compensated FROM imr_tb_debtor_sss_breakdown WHERE visit_type = 'OPD' AND vn = '$vn' LIMIT 1");
      if ($q_sss && $r_sss = mysqli_fetch_assoc($q_sss)) {
          $child_comp += floatval(cleanNum($r_sss['compensated']));
      }
      $total_main_money = floatval(cleanNum($data)) + $child_comp;
      $success = mysqli_query($conn, "UPDATE imr_tb_debtor_rights_opd SET follow_money = '$total_main_money' WHERE vn='$vn'");
  }

  if ($success) {
    if (function_exists('rehab_hook_sync_vns') && !empty($vn)) {
        rehab_hook_sync_vns($conn, $vn, 'OPD');
    }
    echo 'true money = '.$data;
  } else {
    echo "ไม่สามารถทำรายการได้ : " . mysqli_error($conn);
  }

}

if(isset($_POST['bill'])){

  $vn= mysqli_real_escape_string($conn, $_POST['follow_moneyvn']);
  $data= mysqli_real_escape_string($conn, format_debtor_bill_no($_POST['bill']));
  $typecc= mysqli_real_escape_string($conn, $_POST['typecc'] ?? 'OPD');
  $target_accountcode = isset($_POST['accountcode']) ? mysqli_real_escape_string($conn, $_POST['accountcode']) : '';

  $_SESSION['typecc'] = ($typecc === "OPD") ? "OPD" : "IPD";

  $is_cr_child = (strpos($target_accountcode, '1102050101.216') !== false || strpos($target_accountcode, '1102050101.217') !== false);
  $is_sss_child = (strpos($target_accountcode, '1102050101.309') !== false || strpos($target_accountcode, '1102050101.310') !== false);
  $status = (!empty($data)) ? 'SETTLED' : 'WAIT';
  $success = true;

  if ($is_cr_child) {
      $q_bd = mysqli_query($conn, "SELECT MAX(general_remain_amount) as max_remain FROM imr_tb_debtor_cr_breakdown WHERE visit_type = 'OPD' AND vn = '$vn'");
      if ($q_bd && mysqli_num_rows($q_bd) > 0) {
          $r_bd = mysqli_fetch_assoc($q_bd);
          $success = mysqli_query($conn, "UPDATE imr_tb_debtor_cr_breakdown 
                   SET bill = '$data', settle_status = '$status'
                   WHERE visit_type = 'OPD' AND vn = '$vn'");
          if (floatval($r_bd['max_remain'] ?? 0) <= 0.01) {
              mysqli_query($conn, "UPDATE imr_tb_debtor_rights_opd SET bill = '$data' WHERE vn = '$vn' AND (accountcode LIKE '%1102050101.216%' OR debit <= 0)");
          }
      } else {
          // รายการที่เป็น Native ใน 1102050101.216 หรือเดือนที่ไม่ได้เปิด CR Splitting
          $success = mysqli_query($conn, "UPDATE imr_tb_debtor_rights_opd SET bill = '$data' WHERE vn = '$vn' AND accountcode LIKE '%1102050101.216%'");
      }
  } elseif ($is_sss_child) {
      $q_bd = mysqli_query($conn, "SELECT MAX(general_remain_amount) as max_remain FROM imr_tb_debtor_sss_breakdown WHERE visit_type = 'OPD' AND vn = '$vn'");
      if ($q_bd && mysqli_num_rows($q_bd) > 0) {
          $r_bd = mysqli_fetch_assoc($q_bd);
          $success = mysqli_query($conn, "UPDATE imr_tb_debtor_sss_breakdown 
                   SET bill = '$data', settle_status = '$status'
                   WHERE visit_type = 'OPD' AND vn = '$vn'");
          if (floatval($r_bd['max_remain'] ?? 0) <= 0.01) {
              mysqli_query($conn, "UPDATE imr_tb_debtor_rights_opd SET bill = '$data' WHERE vn = '$vn' AND (accountcode LIKE '%1102050101.309%' OR debit <= 0)");
          }
      } else {
          $success = mysqli_query($conn, "UPDATE imr_tb_debtor_rights_opd SET bill = '$data' WHERE vn = '$vn' AND accountcode LIKE '%1102050101.309%'");
      }
  } else {
      $success = mysqli_query($conn, "UPDATE imr_tb_debtor_rights_opd SET bill = '$data', mobile = IF(billdate != '' AND billdate != '-' AND (mobile = '-' OR mobile = '' OR mobile IS NULL), CONCAT('$data', '-', billdate), mobile) WHERE vn='$vn'");
  }

  if ($success) {
    if (function_exists('rehab_hook_sync_vns') && !empty($vn)) {
        rehab_hook_sync_vns($conn, $vn, 'OPD');
    }
    echo 'true bill = '.$data;
  } else {
    echo "ไม่สามารถทำรายการได้ : " . mysqli_error($conn);
  }

}

if(isset($_POST['billdate'])){

  $vn= mysqli_real_escape_string($conn, $_POST['follow_moneyvn']);
  $data= mysqli_real_escape_string($conn, $_POST['billdate']);
  $typecc= mysqli_real_escape_string($conn, $_POST['typecc'] ?? 'OPD');
  $target_accountcode = isset($_POST['accountcode']) ? mysqli_real_escape_string($conn, $_POST['accountcode']) : '';

  $_SESSION['typecc'] = ($typecc === "OPD") ? "OPD" : "IPD";

  $is_cr_child = (strpos($target_accountcode, '1102050101.216') !== false || strpos($target_accountcode, '1102050101.217') !== false);
  $is_sss_child = (strpos($target_accountcode, '1102050101.309') !== false || strpos($target_accountcode, '1102050101.310') !== false);
  $success = true;

  if ($is_cr_child) {
      $q_bd = mysqli_query($conn, "SELECT MAX(general_remain_amount) as max_remain FROM imr_tb_debtor_cr_breakdown WHERE visit_type = 'OPD' AND vn = '$vn'");
      if ($q_bd && mysqli_num_rows($q_bd) > 0) {
          $r_bd = mysqli_fetch_assoc($q_bd);
          $success = mysqli_query($conn, "UPDATE imr_tb_debtor_cr_breakdown SET billdate = '$data' WHERE visit_type = 'OPD' AND vn = '$vn'");
          if (floatval($r_bd['max_remain'] ?? 0) <= 0.01) {
              mysqli_query($conn, "UPDATE imr_tb_debtor_rights_opd SET billdate = '$data' WHERE vn = '$vn' AND (accountcode LIKE '%1102050101.216%' OR debit <= 0)");
          }
      } else {
          // รายการที่เป็น Native ใน 1102050101.216 หรือเดือนที่ไม่ได้เปิด CR Splitting
          $success = mysqli_query($conn, "UPDATE imr_tb_debtor_rights_opd SET billdate = '$data' WHERE vn = '$vn' AND accountcode LIKE '%1102050101.216%'");
      }
  } elseif ($is_sss_child) {
      $q_bd = mysqli_query($conn, "SELECT MAX(general_remain_amount) as max_remain FROM imr_tb_debtor_sss_breakdown WHERE visit_type = 'OPD' AND vn = '$vn'");
      if ($q_bd && mysqli_num_rows($q_bd) > 0) {
          $r_bd = mysqli_fetch_assoc($q_bd);
          $success = mysqli_query($conn, "UPDATE imr_tb_debtor_sss_breakdown SET billdate = '$data' WHERE visit_type = 'OPD' AND vn = '$vn'");
          if (floatval($r_bd['max_remain'] ?? 0) <= 0.01) {
              mysqli_query($conn, "UPDATE imr_tb_debtor_rights_opd SET billdate = '$data' WHERE vn = '$vn' AND (accountcode LIKE '%1102050101.309%' OR debit <= 0)");
          }
      } else {
          $success = mysqli_query($conn, "UPDATE imr_tb_debtor_rights_opd SET billdate = '$data' WHERE vn = '$vn' AND accountcode LIKE '%1102050101.309%'");
      }
  } else {
      $success = mysqli_query($conn, "UPDATE imr_tb_debtor_rights_opd SET billdate = '$data', mobile = IF(bill != '' AND bill != '-' AND (mobile = '-' OR mobile = '' OR mobile IS NULL), CONCAT(bill, '-', '$data'), mobile) WHERE vn='$vn'");
  }

  if ($success) {
    if (function_exists('rehab_hook_sync_vns') && !empty($vn)) {
        rehab_hook_sync_vns($conn, $vn, 'OPD');
    }
    echo 'true billdate = '.$data;
  } else {
    echo "ไม่สามารถทำรายการได้ : " . mysqli_error($conn);
  }

}

if(isset($_POST['follow_money_i'])){

  $vn= mysqli_real_escape_string($conn, $_POST['follow_moneyvn']);
  $data= mysqli_real_escape_string($conn, $_POST['follow_money_i']);
  $typecc= mysqli_real_escape_string($conn, $_POST['typecc'] ?? 'IPD');
  $target_accountcode = isset($_POST['accountcode']) ? mysqli_real_escape_string($conn, $_POST['accountcode']) : '';

  $_SESSION['typecc'] = ($typecc === "OPD") ? "OPD" : "IPD";

  $is_cr_child = (strpos($target_accountcode, '1102050101.216') !== false || strpos($target_accountcode, '1102050101.217') !== false);
  $is_sss_child = (strpos($target_accountcode, '1102050101.309') !== false || strpos($target_accountcode, '1102050101.310') !== false);
  $clean_amt = floatval(cleanNum($data));
  $success = true;

  if ($is_cr_child) {
      $q_bd = mysqli_query($conn, "SELECT general_remain_amount FROM imr_tb_debtor_cr_breakdown WHERE visit_type = 'IPD' AND vn = '$vn' LIMIT 1");
      if ($q_bd && mysqli_num_rows($q_bd) > 0) {
          $r_bd = mysqli_fetch_assoc($q_bd);
          $success = mysqli_query($conn, "UPDATE imr_tb_debtor_cr_breakdown 
                   SET compensated = '$clean_amt',
                       settle_status = (CASE WHEN '$clean_amt' >= item_amount THEN 'SETTLED' WHEN '$clean_amt' > 0 THEN 'PARTIAL' ELSE 'WAIT' END)
                   WHERE visit_type = 'IPD' AND vn = '$vn'");
          if (floatval($r_bd['general_remain_amount']) <= 0) {
              mysqli_query($conn, "UPDATE imr_tb_debtor_rights_ipd SET follow_money = '$data' WHERE an = '$vn'");
          }
      } else {
          // รายการที่เป็น Native ใน 1102050101.217 หรือเดือนที่ไม่ได้เปิด CR Splitting
          $success = mysqli_query($conn, "UPDATE imr_tb_debtor_rights_ipd SET follow_money = '$data' WHERE an = '$vn'");
      }
  } elseif ($is_sss_child) {
      $q_bd = mysqli_query($conn, "SELECT general_remain_amount FROM imr_tb_debtor_sss_breakdown WHERE visit_type = 'IPD' AND vn = '$vn' LIMIT 1");
      if ($q_bd && mysqli_num_rows($q_bd) > 0) {
          $r_bd = mysqli_fetch_assoc($q_bd);
          $success = mysqli_query($conn, "UPDATE imr_tb_debtor_sss_breakdown 
                   SET compensated = '$clean_amt',
                       settle_status = (CASE WHEN '$clean_amt' >= item_amount THEN 'SETTLED' WHEN '$clean_amt' > 0 THEN 'PARTIAL' ELSE 'WAIT' END)
                   WHERE visit_type = 'IPD' AND vn = '$vn'");
          if (floatval($r_bd['general_remain_amount']) <= 0) {
              mysqli_query($conn, "UPDATE imr_tb_debtor_rights_ipd SET follow_money = '$data' WHERE an = '$vn'");
          }
      } else {
          $success = mysqli_query($conn, "UPDATE imr_tb_debtor_rights_ipd SET follow_money = '$data' WHERE an = '$vn'");
      }
  } else {
      $child_comp = 0;
      $q_cr = mysqli_query($conn, "SELECT compensated FROM imr_tb_debtor_cr_breakdown WHERE visit_type = 'IPD' AND vn = '$vn' LIMIT 1");
      if ($q_cr && $r_cr = mysqli_fetch_assoc($q_cr)) {
          $child_comp += floatval(cleanNum($r_cr['compensated']));
      }
      $q_sss = mysqli_query($conn, "SELECT compensated FROM imr_tb_debtor_sss_breakdown WHERE visit_type = 'IPD' AND vn = '$vn' LIMIT 1");
      if ($q_sss && $r_sss = mysqli_fetch_assoc($q_sss)) {
          $child_comp += floatval(cleanNum($r_sss['compensated']));
      }
      $total_main_money = floatval(cleanNum($data)) + $child_comp;
      $success = mysqli_query($conn, "UPDATE imr_tb_debtor_rights_ipd SET follow_money = '$total_main_money' WHERE an='$vn'");
  }

  if ($success) {
    if (function_exists('rehab_hook_sync_vns') && !empty($vn)) {
        rehab_hook_sync_vns($conn, $vn, 'IPD');
    }
    echo 'true money_i = '.$data;
  } else {
    echo "ไม่สามารถทำรายการได้ : " . mysqli_error($conn);
  }

}

if(isset($_POST['bill_i'])){

  $vn= mysqli_real_escape_string($conn, $_POST['follow_moneyvn']);
  $data= mysqli_real_escape_string($conn, format_debtor_bill_no($_POST['bill_i']));
  $typecc= mysqli_real_escape_string($conn, $_POST['typecc'] ?? 'IPD');
  $target_accountcode = isset($_POST['accountcode']) ? mysqli_real_escape_string($conn, $_POST['accountcode']) : '';

  $_SESSION['typecc'] = ($typecc === "OPD") ? "OPD" : "IPD";

  $is_cr_child = (strpos($target_accountcode, '1102050101.216') !== false || strpos($target_accountcode, '1102050101.217') !== false);
  $is_sss_child = (strpos($target_accountcode, '1102050101.309') !== false || strpos($target_accountcode, '1102050101.310') !== false);
  $status = (!empty($data)) ? 'SETTLED' : 'WAIT';
  $success = true;

  if ($is_cr_child) {
      $q_bd = mysqli_query($conn, "SELECT MAX(general_remain_amount) as max_remain FROM imr_tb_debtor_cr_breakdown WHERE visit_type = 'IPD' AND vn = '$vn'");
      if ($q_bd && mysqli_num_rows($q_bd) > 0) {
          $r_bd = mysqli_fetch_assoc($q_bd);
          $success = mysqli_query($conn, "UPDATE imr_tb_debtor_cr_breakdown 
                   SET bill = '$data', settle_status = '$status'
                   WHERE visit_type = 'IPD' AND vn = '$vn'");
          if (floatval($r_bd['max_remain'] ?? 0) <= 0.01) {
              mysqli_query($conn, "UPDATE imr_tb_debtor_rights_ipd SET bill = '$data' WHERE an = '$vn' AND (accountcode LIKE '%1102050101.217%' OR debit <= 0)");
          }
      } else {
          // รายการที่เป็น Native ใน 1102050101.217 หรือเดือนที่ไม่ได้เปิด CR Splitting
          $success = mysqli_query($conn, "UPDATE imr_tb_debtor_rights_ipd SET bill = '$data' WHERE an = '$vn' AND accountcode LIKE '%1102050101.217%'");
      }
  } elseif ($is_sss_child) {
      $q_bd = mysqli_query($conn, "SELECT MAX(general_remain_amount) as max_remain FROM imr_tb_debtor_sss_breakdown WHERE visit_type = 'IPD' AND vn = '$vn'");
      if ($q_bd && mysqli_num_rows($q_bd) > 0) {
          $r_bd = mysqli_fetch_assoc($q_bd);
          $success = mysqli_query($conn, "UPDATE imr_tb_debtor_sss_breakdown 
                   SET bill = '$data', settle_status = '$status'
                   WHERE visit_type = 'IPD' AND vn = '$vn'");
          if (floatval($r_bd['max_remain'] ?? 0) <= 0.01) {
              mysqli_query($conn, "UPDATE imr_tb_debtor_rights_ipd SET bill = '$data' WHERE an = '$vn' AND (accountcode LIKE '%1102050101.310%' OR debit <= 0)");
          }
      } else {
          $success = mysqli_query($conn, "UPDATE imr_tb_debtor_rights_ipd SET bill = '$data' WHERE an = '$vn' AND accountcode LIKE '%1102050101.310%'");
      }
  } else {
      $success = mysqli_query($conn, "UPDATE imr_tb_debtor_rights_ipd SET bill = '$data', mobile = IF(billdate != '' AND billdate != '-' AND (mobile = '-' OR mobile = '' OR mobile IS NULL), CONCAT('$data', '-', billdate), mobile) WHERE an='$vn'");
  }

  if ($success) {
    if (function_exists('rehab_hook_sync_vns') && !empty($vn)) {
        rehab_hook_sync_vns($conn, $vn, 'IPD');
    }
    echo 'true bill_i = '.$data;
  } else {
    echo "ไม่สามารถทำรายการได้ : " . mysqli_error($conn);
  }

}

if(isset($_POST['billdate_i'])){

  $vn= mysqli_real_escape_string($conn, $_POST['follow_moneyvn']);
  $data= mysqli_real_escape_string($conn, $_POST['billdate_i']);
  $typecc= mysqli_real_escape_string($conn, $_POST['typecc'] ?? 'IPD');
  $target_accountcode = isset($_POST['accountcode']) ? mysqli_real_escape_string($conn, $_POST['accountcode']) : '';

  $_SESSION['typecc'] = ($typecc === "OPD") ? "OPD" : "IPD";

  $is_cr_child = (strpos($target_accountcode, '1102050101.216') !== false || strpos($target_accountcode, '1102050101.217') !== false);
  $is_sss_child = (strpos($target_accountcode, '1102050101.309') !== false || strpos($target_accountcode, '1102050101.310') !== false);
  $success = true;

  if ($is_cr_child) {
      $q_bd = mysqli_query($conn, "SELECT MAX(general_remain_amount) as max_remain FROM imr_tb_debtor_cr_breakdown WHERE visit_type = 'IPD' AND vn = '$vn'");
      if ($q_bd && mysqli_num_rows($q_bd) > 0) {
          $r_bd = mysqli_fetch_assoc($q_bd);
          $success = mysqli_query($conn, "UPDATE imr_tb_debtor_cr_breakdown SET billdate = '$data' WHERE visit_type = 'IPD' AND vn = '$vn'");
          if (floatval($r_bd['max_remain'] ?? 0) <= 0.01) {
              mysqli_query($conn, "UPDATE imr_tb_debtor_rights_ipd SET billdate = '$data' WHERE an = '$vn' AND (accountcode LIKE '%1102050101.217%' OR debit <= 0)");
          }
      } else {
          // รายการที่เป็น Native ใน 1102050101.217 หรือเดือนที่ไม่ได้เปิด CR Splitting
          $success = mysqli_query($conn, "UPDATE imr_tb_debtor_rights_ipd SET billdate = '$data' WHERE an = '$vn' AND accountcode LIKE '%1102050101.217%'");
      }
  } elseif ($is_sss_child) {
      $q_bd = mysqli_query($conn, "SELECT MAX(general_remain_amount) as max_remain FROM imr_tb_debtor_sss_breakdown WHERE visit_type = 'IPD' AND vn = '$vn'");
      if ($q_bd && mysqli_num_rows($q_bd) > 0) {
          $r_bd = mysqli_fetch_assoc($q_bd);
          $success = mysqli_query($conn, "UPDATE imr_tb_debtor_sss_breakdown SET billdate = '$data' WHERE visit_type = 'IPD' AND vn = '$vn'");
          if (floatval($r_bd['max_remain'] ?? 0) <= 0.01) {
              mysqli_query($conn, "UPDATE imr_tb_debtor_rights_ipd SET billdate = '$data' WHERE an = '$vn' AND (accountcode LIKE '%1102050101.310%' OR debit <= 0)");
          }
      } else {
          $success = mysqli_query($conn, "UPDATE imr_tb_debtor_rights_ipd SET billdate = '$data' WHERE an = '$vn' AND accountcode LIKE '%1102050101.310%'");
      }
  } else {
      $success = mysqli_query($conn, "UPDATE imr_tb_debtor_rights_ipd SET billdate = '$data', mobile = IF(bill != '' AND bill != '-' AND (mobile = '-' OR mobile = '' OR mobile IS NULL), CONCAT(bill, '-', '$data'), mobile) WHERE an='$vn'");
  }

  if ($success) {
    if (function_exists('rehab_hook_sync_vns') && !empty($vn)) {
        rehab_hook_sync_vns($conn, $vn, 'IPD');
    }
    echo 'true billdate_i = '.$data;
  } else {
    echo "ไม่สามารถทำรายการได้ : " . mysqli_error($conn);
  }

}






if(isset($_POST['actionopdlistpp'])){

  $actionopdlists = mysqli_real_escape_string($conn, $_POST['actionopdlists']);
  $actionopdlist = mysqli_real_escape_string($conn, $_POST['actionopdlistpp']);
  $selectTypeOptpp = isset($_POST['selectTypeOptpp']) && $_POST['selectTypeOptpp'] !== '' ? mysqli_real_escape_string($conn, $_POST['selectTypeOptpp']) : '00';

  $partss = explode('-', $actionopdlists);
  $months = $partss[0];
  $years  = $partss[1];

  $parts = explode('-', $actionopdlist);
  $month = $parts[0];
  $year  = $parts[1];

  $date_start = sprintf('%s-%02d-01', $years, $months);
  $date_end_first = sprintf('%s-%02d-01', $year, $month);
  $last_day   = date('t', strtotime($date_end_first));
  $date_end   = sprintf('%s-%02d-%s', $year, $month, $last_day);

  // 1. ดึง VN List ตามประเภทบริการที่เลือก ($selectTypeOptpp)
  $vn_list = [];
  $sql_get_vn = '';
  $connection_for_vn = null;
  $next_day = date('Y-m-d', strtotime($date_end . ' +1 day'));

  if ($selectTypeOptpp == '01') {
      $sql_get_vn = "SELECT vn FROM dental_care WHERE entry_datetime >= '$date_start 00:00:00' AND entry_datetime < '$next_day 00:00:00'";
      $connection_for_vn = $conn2;
  } elseif ($selectTypeOptpp == '02') {
      $sql_get_vn = "SELECT vn FROM physic_main WHERE vstdate BETWEEN '$date_start' AND '$date_end'";
      $connection_for_vn = $conn2;
  } elseif ($selectTypeOptpp == '03') {
      $sql_get_vn = "SELECT vn FROM health_med_service WHERE service_date BETWEEN '$date_start' AND '$date_end'";
      $connection_for_vn = $conn2;
  }

  if (!empty($sql_get_vn) && $connection_for_vn) {
      $result_vn = mysqli_query($connection_for_vn, $sql_get_vn);
      if ($result_vn) {
          while ($row_vn = mysqli_fetch_assoc($result_vn)) {
              if (isset($row_vn['cid'])) $row_vn['cid'] = decrypt_data($row_vn['cid']);
              if (isset($row_vn['tel'])) $row_vn['tel'] = decrypt_data($row_vn['tel']);
              $vn_list[] = mysqli_real_escape_string($conn, $row_vn['vn']);
          }
      }
  }

  if ($selectTypeOptpp != '00' && empty($vn_list)) {
      echo '<tr><td colspan="9" style="text-align:center;">ไม่พบข้อมูลบริการตามประเภทที่เลือกในเดือนนี้</td></tr>';
      return;
  }

  $cr_config = get_active_cr_config($conn);
  $auto_split_opd = is_cr_auto_split_enabled($cr_config, 'OPD');
  $my_hospcode = isset($configData['hospcode']) ? $configData['hospcode'] : '';
  $vn_filter_arg = ($selectTypeOptpp == '00') ? null : $vn_list;

  // 2. รวบรวมข้อมูลสรุปการโอนยอด CR สำหรับทุกเดือนในช่วงวันที่เลือก (กรองเฉพาะ VNs ที่เลือก)
  $all_cr_summaries = [];
  $accumulated_transfers = [];
  $inactive_cr_months = [];
  $total_cr_216_count = 0;
  $total_cr_216_debit = 0.0;
  $total_cr_216_comp = 0.0;

  $cur_time = strtotime($date_start);
  $end_time = strtotime($date_end);
  while ($cur_time <= $end_time) {
      $cur_m = intval(date('n', $cur_time));
      $cur_y = intval(date('Y', $cur_time));
      $m_txt = $cur_m . '-' . $cur_y;
      if (is_cr_effective_for_month($cr_config, $m_txt) && $auto_split_opd) {
          $s = get_cr_splitting_summary_for_month($conn, $conn2, $m_txt, 'OPD', $cr_config, $my_hospcode, $vn_filter_arg);
          if ($s) {
              $all_cr_summaries[$m_txt] = $s;
              $total_cr_216_count += $s['cr_non_kidney_count'];
              $total_cr_216_debit += $s['cr_non_kidney_received_total'];
              $total_cr_216_comp += cleanNum($s['cr_non_kidney_received_comp'] ?? 0);
              foreach ($s['transfers_by_account'] as $acc => $tr) {
                  if (!isset($accumulated_transfers[$acc])) {
                      $accumulated_transfers[$acc] = ['transfer_out' => 0.0, 'comp_out' => 0.0, 'full_transfer_cases' => 0];
                  }
                  $accumulated_transfers[$acc]['transfer_out'] += $tr['transfer_out'];
                  $accumulated_transfers[$acc]['comp_out'] += cleanNum($tr['comp_out'] ?? 0);
                  $accumulated_transfers[$acc]['full_transfer_cases'] += $tr['full_transfer_cases'];
              }
          }
      } else {
          $inactive_cr_months[] = $m_txt;
      }
      $cur_time = strtotime('+1 month', $cur_time);
  }

  // 🌟 รวมยอดลูกหนี้เดิมของผัง .216 จากเดือนที่ยังไม่ได้เปิดระบบ CR ในช่วงเวลาที่เลือก (กรองตามบริการที่เลือกด้วย)
  $vn_in_clause = ($selectTypeOptpp != '00' && !empty($vn_list)) ? "'" . implode("','", $vn_list) . "'" : '';
  if (!empty($inactive_cr_months) && !empty($all_cr_summaries)) {
      $in_m_str = "'" . implode("','", array_map(function($m) use ($conn) { return mysqli_real_escape_string($conn, $m); }, $inactive_cr_months)) . "'";
      $inact_vn_filter_sql = ($vn_in_clause !== '') ? " AND o.vn IN ($vn_in_clause)" : "";
      $q_inact = mysqli_query($conn, "SELECT 
          COUNT(o.vn) as c, 
          COALESCE(SUM(o.debit), 0) as d, 
          COALESCE(SUM(IF(IFNULL(o.follow_money, 0) > 0, IFNULL(o.follow_money, 0), IFNULL(stm.compensated, 0)) + IFNULL(ckd_ofc.amount, 0) + IFNULL(ckd.compensated, 0)), 0) as comp
          FROM imr_tb_debtor_rights_opd o
          LEFT JOIN imr_tb_check_invoice stm ON stm.vn = o.vn
          LEFT JOIN imr_tb_seamless_dckd ckd ON ckd.vn = o.vn
          LEFT JOIN imr_tb_seamless_dckd_ofc ckd_ofc ON ckd_ofc.vn = o.vn
          WHERE o.accountcode = '1102050101.216' 
            AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%') 
            AND o.monthtxt IN ($in_m_str) $inact_vn_filter_sql");
      if ($q_inact && $r_inact = mysqli_fetch_assoc($q_inact)) {
          $total_cr_216_count += intval($r_inact['c']);
          $total_cr_216_debit += floatval($r_inact['d']);
          $total_cr_216_comp += floatval($r_inact['comp']);
      }
  }

  // 2.1 รวบรวมข้อมูลสรุปการโอนยอด SSS Instrument สำหรับทุกเดือนในช่วงวันที่เลือก
  $sss_config = get_active_sss_config($conn);
  $auto_split_sss_opd = is_sss_auto_split_enabled($sss_config, 'OPD');
  $all_sss_summaries = [];
  $accumulated_sss_transfers = [];
  $inactive_sss_months = [];
  $total_sss_309_count = 0;
  $total_sss_309_debit = 0.0;
  $total_sss_309_comp = 0.0;

  $cur_time_sss = strtotime($date_start);
  while ($cur_time_sss <= $end_time) {
      $cur_m = intval(date('n', $cur_time_sss));
      $cur_y = intval(date('Y', $cur_time_sss));
      $m_txt = $cur_m . '-' . $cur_y;
      if (is_sss_effective_for_month($sss_config, $m_txt) && $auto_split_sss_opd) {
          $s_sss = get_sss_splitting_summary_for_month($conn, $conn2, $m_txt, 'OPD', $sss_config, $my_hospcode, $vn_filter_arg);
          if ($s_sss) {
              $all_sss_summaries[$m_txt] = $s_sss;
              $total_sss_309_count += ($s_sss['transfer_in_cases'] ?? 0);
              $total_sss_309_debit += $s_sss['sss_received_total'];
              $total_sss_309_comp += cleanNum($s_sss['sss_received_comp'] ?? 0);
              foreach ($s_sss['transfers_by_account'] as $acc => $tr) {
                  if (!isset($accumulated_sss_transfers[$acc])) {
                      $accumulated_sss_transfers[$acc] = ['transfer_out' => 0.0, 'comp_out' => 0.0, 'full_transfer_cases' => 0];
                  }
                  $accumulated_sss_transfers[$acc]['transfer_out'] += $tr['transfer_out'];
                  $accumulated_sss_transfers[$acc]['comp_out'] += cleanNum($tr['comp_out'] ?? 0);
                  $accumulated_sss_transfers[$acc]['full_transfer_cases'] += $tr['full_transfer_cases'];
              }
          }
      } else {
          $inactive_sss_months[] = $m_txt;
      }
      $cur_time_sss = strtotime('+1 month', $cur_time_sss);
  }

  $vn_in_clause = '';
  $sql = "SELECT
            main.accountcode_key,
            main.accountname,
            main.accountcode,
            main.visitall, main.visitdiff, main.incomeall, main.incomediff, main.incometotall, main.follow_money,
            main.sort_type,
            main.max_group_visit
          FROM (
              SELECT
                CASE
                    WHEN (o.pttypename LIKE '%ฟอกไต%' OR o.pttypename LIKE '%ไต%') THEN CONCAT(o.accountcode, '_KIDNEY')
                    ELSE o.accountcode
                END AS accountcode_key,
                CASE
                    WHEN (o.pttypename LIKE '%ฟอกไต%' OR o.pttypename LIKE '%ไต%') THEN REPLACE(o.accountname, 'ลูกหนี้ค่ารักษา', '- ผู้ป่วยไตวายเรื้อรัง')
                    ELSE o.accountname
                END AS accountname,
                o.accountcode,
                COUNT(o.income) AS visitall,
                COUNT(CASE WHEN o.income <> 0 AND (o.debit - IFNULL((SELECT SUM(ph.pay_amount) FROM imr_tb_payment_history ph WHERE ph.ref_vn_an = o.vn), 0)) > 0.01 THEN 1 END) AS visitdiff,
                SUM(o.income) AS incomeall,
                SUM(
                    (o.income - COALESCE(o.original_debit, o.debit))
                    + IFNULL((SELECT SUM(ph.pay_amount) FROM imr_tb_payment_history ph WHERE ph.ref_vn_an = o.vn), 0)
                ) AS incomediff,
                SUM(
                    GREATEST(0, o.debit - IFNULL((SELECT SUM(ph.pay_amount) FROM imr_tb_payment_history ph WHERE ph.ref_vn_an = o.vn), 0))
                ) AS incometotall,
                SUM(
                    CASE
                        WHEN o.accountcode = '1102050101.201' THEN 0
                        WHEN o.accountcode = '1102050101.203' THEN GREATEST(0, IFNULL(o.follow_money, 0) - IFNULL((SELECT SUM(ph.pay_amount) FROM imr_tb_payment_history ph WHERE ph.ref_vn_an = o.vn), 0))
                        ELSE (
                            IF(
                                GREATEST(0, IFNULL(o.follow_money, 0) - IFNULL((SELECT SUM(ph.pay_amount) FROM imr_tb_payment_history ph WHERE ph.ref_vn_an = o.vn), 0)) > 0,
                                GREATEST(0, IFNULL(o.follow_money, 0) - IFNULL((SELECT SUM(ph.pay_amount) FROM imr_tb_payment_history ph WHERE ph.ref_vn_an = o.vn), 0)),
                                IFNULL(stm.compensated, 0)
                            )
                            + IFNULL(ckd_ofc.amount, 0)
                            + IFNULL(ckd.compensated, 0)
                        )
                    END
                ) AS follow_money,
                CASE
                    WHEN (o.pttypename LIKE '%ฟอกไต%' OR o.pttypename LIKE '%ไต%') THEN 2
                    ELSE 1
                END AS sort_type,
                MAX(COUNT(o.income)) OVER(PARTITION BY o.accountcode) AS max_group_visit
            FROM imr_tb_debtor_rights_opd o
            LEFT JOIN imr_tb_check_invoice stm ON stm.vn = o.vn
            LEFT JOIN imr_tb_seamless_dckd ckd ON ckd.vn = o.vn
            LEFT JOIN imr_tb_seamless_dckd_ofc ckd_ofc ON ckd_ofc.vn = o.vn
            WHERE STR_TO_DATE(CONCAT('01-', o.monthtxt), '%d-%m-%Y') BETWEEN '$date_start' AND '$date_end' ";

  if ($selectTypeOptpp != '00') {
      $vn_in_clause = "'" . implode("','", $vn_list) . "'";
      $sql .= " AND o.vn IN ($vn_in_clause)";
  }

  $sql .= " GROUP BY
                CASE
                    WHEN (o.pttypename LIKE '%ฟอกไต%' OR o.pttypename LIKE '%ไต%') THEN CONCAT(o.accountcode, '_KIDNEY')
                    ELSE o.accountcode
                END,
                CASE
                    WHEN (o.pttypename LIKE '%ฟอกไต%' OR o.pttypename LIKE '%ไต%') THEN REPLACE(o.accountname, 'ลูกหนี้ค่ารักษา', '- ผู้ป่วยไตวายเรื้อรัง')
                    ELSE o.accountname
                END,
                o.accountcode
          ) AS main
          ORDER BY main.max_group_visit DESC, main.accountcode ASC, main.sort_type ASC";

  $result = mysqli_query($conn, $sql);

  if ($result && mysqli_num_rows($result) > 0) {

      $i=1;$visitall=0;$visitdiff=0;$incomeall=0;$incomediff=0;$incometotall=0;$follow_money=0;$totaldiffa=0;
      $rendered_216 = false;
      $rendered_309 = false;

      while ($row = mysqli_fetch_assoc($result)) {
          if (isset($row['cid'])) $row['cid'] = decrypt_data($row['cid']);
          if (isset($row['tel'])) $row['tel'] = decrypt_data($row['tel']);
          $accountcode = $row["accountcode"];
          $is_kidney = (strpos($row["accountcode_key"], '_KIDNEY') !== false);

          // 🌟 ปรับยอดลูกหนี้ตามระบบ CR Cross-Account Splitting (เฉพาะยอดที่กรองตามบริการ)
          if (!empty($all_cr_summaries) && !$is_kidney) {
              if ($accountcode === '1102050101.216') {
                  $rendered_216 = true;
                  $row["incometotall"] = cleanNum($total_cr_216_debit);
                  $row["incomeall"] = cleanNum($total_cr_216_debit);
                  $row["incomediff"] = 0.0;
                  $row["visitall"] = $total_cr_216_count;
                  $row["visitdiff"] = $total_cr_216_count;
                  if ($total_cr_216_comp > 0) {
                      $row["follow_money"] = $total_cr_216_comp;
                  }
              } elseif (isset($accumulated_transfers[$accountcode])) {
                  $tr = $accumulated_transfers[$accountcode];
                  $row["incometotall"] = max(0, cleanNum($row["incometotall"]) - $tr['transfer_out']);
                  $row["incomeall"] = max(0, cleanNum($row["incomeall"]) - $tr['transfer_out']);
                  $row["visitall"] = max(0, intval($row["visitall"]) - $tr['full_transfer_cases']);
                  $row["visitdiff"] = max(0, intval($row["visitdiff"]) - $tr['full_transfer_cases']);
                  if (isset($tr['comp_out'])) {
                      $row["follow_money"] = max(0, cleanNum($row["follow_money"]) - $tr['comp_out']);
                  }
              }
          }

          // 🌟 ปรับยอด SSS Instrument Cross-Account Splitting (เฉพาะยอดที่กรองตามบริการ)
          if (!empty($all_sss_summaries) && !$is_kidney) {
              if (isset($accumulated_sss_transfers[$accountcode])) {
                  $tr_sss = $accumulated_sss_transfers[$accountcode];
                  $row["incometotall"] = max(0, cleanNum($row["incometotall"]) - $tr_sss['transfer_out']);
                  $row["incomeall"] = max(0, cleanNum($row["incomeall"]) - $tr_sss['transfer_out']);
                  $row["visitall"] = max(0, intval($row["visitall"]) - $tr_sss['full_transfer_cases']);
                  $row["visitdiff"] = max(0, intval($row["visitdiff"]) - $tr_sss['full_transfer_cases']);
                  if (isset($tr_sss['comp_out'])) {
                      $row["follow_money"] = max(0, cleanNum($row["follow_money"]) - $tr_sss['comp_out']);
                  }
              } elseif ($accountcode === '1102050101.309') {
                  $rendered_309 = true;
                  $row["incometotall"] = cleanNum($row["incometotall"]) + cleanNum($total_sss_309_debit);
                  $row["incomeall"] = cleanNum($row["incomeall"]) + cleanNum($total_sss_309_debit);
                  $row["incomediff"] = 0.0;
                  $row["visitall"] = intval($row["visitall"]) + intval($total_sss_309_count);
                  $row["visitdiff"] = intval($row["visitdiff"]) + intval($total_sss_309_count);
                  if ($total_sss_309_comp > 0) {
                      $row["follow_money"] = cleanNum($row["follow_money"]) + $total_sss_309_comp;
                  }
              }
          }

          // 🚨 กฎข้อ 36: รักษาสมดุลบัญชีผังลูกเป้าหมาย ให้ incomediff = 0.00 เสมอ
          if (in_array($accountcode, ['1102050101.216', '1102050101.309'])) {
              $row["incomediff"] = 0.0;
          }

          $sub_condition = $is_kidney
              ? "AND (pttypename LIKE '%ฟอกไต%' OR pttypename LIKE '%ไต%')"
              : "AND (pttypename NOT LIKE '%ฟอกไต%' AND pttypename NOT LIKE '%ไต%')";

          if (!empty($vn_in_clause)) {
              $sub_condition .= " AND vn IN ($vn_in_clause)";
          }

          $sqlzzxy = "SELECT
                      COUNT(accountcode) AS qqq,
                      COUNT(bill) AS www,
                      CASE
                          WHEN COUNT(accountcode) = COUNT(bill) THEN 'Y'
                          ELSE 'N'
                      END AS status_check
                  FROM imr_tb_debtor_rights_opd
                  WHERE accountcode='$accountcode'
                  AND STR_TO_DATE(CONCAT('01-', monthtxt), '%d-%m-%Y') BETWEEN '$date_start' AND '$date_end' $sub_condition";

          $resultzzxy = $conn->query($sqlzzxy);

          if ($resultzzxy) {
              $rowzzxy = $resultzzxy->fetch_assoc();
              
              if ($accountcode == '1102050101.201') {
                  $row["follow_money"] = 0.0;
                  $totaldiff = 0;
              } elseif ($accountcode == '1102050101.209') {
                  $totaldiff = 0;
              } else {
                  if ($rowzzxy['status_check'] == 'Y') {
                      if ($row["follow_money"] > 0) {
                          $totaldiff = cleanNum($row["incometotall"]) - cleanNum($row["follow_money"]);
                      } else {
                          $totaldiff = 0;
                      }
                  } else {
                      $totaldiff = cleanNum($row["incometotall"]) - cleanNum($row["follow_money"]);
                  }
              }
          } else {
              $totaldiff = cleanNum($row["incometotall"]) - cleanNum($row["follow_money"]);
          }

          $link_style = $is_kidney ? 'style="color: #cd641f; font-weight: bold;"' : '';

          echo '<tr>
          <td style="width: 5%;">&nbsp;<a href="#" onclick="viewopdlist(\''.$row["accountcode_key"].'\')">'.$row["accountcode"].'</a></td>
          <td style="width: 32.2%;text-align: left;">&nbsp;<a href="#" '.$link_style.' onclick="viewopdlist(\''.$row["accountcode_key"].'\')">'.$row["accountname"].'</a></td>
          <td style="text-align: right;width: 10%;">&nbsp;'.number_format((float)$row["visitall"],0).'</td>
          <td style="text-align: right;width: 10%;">&nbsp;'.number_format((float)$row["visitdiff"],0).'</td>
          <td style="text-align: right;">&nbsp;'.formatMoney($row["incomeall"], 2).'</td>
          <td style="text-align: right;">&nbsp;'.formatMoney($row["incomediff"], 2).'</td>
          <td style="text-align: right;">&nbsp;'.formatMoney($row["incometotall"], 2).'</td>
          <td style="text-align: right;color: #00b215;">&nbsp;'.formatMoney($row["follow_money"], 2).'</td>
          <td style="text-align: right;color: #cd641f;">&nbsp;'.formatMoney($totaldiff, 2).'</td>
          </tr>';

          $visitall += cleanNum($row["visitall"]);
          $visitdiff += cleanNum($row["visitdiff"]);
          $incomeall += cleanNum($row["incomeall"]);
          $incomediff += cleanNum($row["incomediff"]);
          $incometotall += cleanNum($row["incometotall"]);
          $follow_money += cleanNum($row["follow_money"]);
          $totaldiffa += cleanNum($totaldiff);
      }

      // 🌟 กรณีเปิด CR แต่ในผลลัพธ์ของบริการนี้ยังไม่มีแถว .216 ปกติ ให้แทรกแถว .216 แสดงผลอัตโนมัติหากมีรายการ CR ในบริการนี้
      if (!$rendered_216 && !empty($all_cr_summaries) && $total_cr_216_count > 0) {
          $acc216 = '1102050101.216';
          $accname216 = 'ลูกหนี้ค่ารักษา UC - OP บริการเฉพาะ (CR)';
          $totaldiff_216 = $total_cr_216_debit - $total_cr_216_comp;

          echo '<tr>
          <td style="width: 5%;">&nbsp;<a href="#" onclick="viewopdlist(\''.$acc216.'\')">'.$acc216.'</a></td>
          <td style="width: 32.2%;text-align: left;">&nbsp;<a href="#" onclick="viewopdlist(\''.$acc216.'\')">'.$accname216.'</a></td>
          <td style="text-align: right;width: 10%;">&nbsp;'.number_format((float)$total_cr_216_count,0).'</td>
          <td style="text-align: right;width: 10%;">&nbsp;'.number_format((float)$total_cr_216_count,0).'</td>
          <td style="text-align: right;">&nbsp;'.formatMoney($total_cr_216_debit, 2).'</td>
          <td style="text-align: right;">&nbsp;'.formatMoney(0, 2).'</td>
          <td style="text-align: right;">&nbsp;'.formatMoney($total_cr_216_debit, 2).'</td>
          <td style="text-align: right;color: #00b215;">&nbsp;'.formatMoney($total_cr_216_comp, 2).'</td>
          <td style="text-align: right;color: #cd641f;">&nbsp;'.formatMoney($totaldiff_216, 2).'</td>
          </tr>';

          $visitall += $total_cr_216_count;
          $visitdiff += $total_cr_216_count;
          $incomeall += $total_cr_216_debit;
          $incometotall += $total_cr_216_debit;
          $follow_money += $total_cr_216_comp;
          $totaldiffa += $totaldiff_216;
      }

      // 🌟 กรณีเปิด SSS แต่ในผลลัพธ์ของบริการนี้ยังไม่มีแถว .309 ปกติ ให้แทรกแถว .309 แสดงผลอัตโนมัติหากมีรายการ SSS ในบริการนี้
      if (!$rendered_309 && !empty($all_sss_summaries) && $total_sss_309_count > 0) {
          $acc309 = '1102050101.309';
          $accname309 = 'ลูกหนี้ค่ารักษาประกันสังคม - ค่าใช้จ่ายสูง/อุบัติเหตุ/ฉุกเฉิน OP';
          $totaldiff_309 = $total_sss_309_debit;

          echo '<tr>
          <td style="width: 5%;">&nbsp;<a href="#" onclick="viewopdlist(\''.$acc309.'\')">'.$acc309.'</a></td>
          <td style="width: 32.2%;text-align: left;">&nbsp;<a href="#" onclick="viewopdlist(\''.$acc309.'\')">'.$accname309.'</a></td>
          <td style="text-align: right;width: 10%;">&nbsp;'.number_format((float)$total_sss_309_count,0).'</td>
          <td style="text-align: right;width: 10%;">&nbsp;'.number_format((float)$total_sss_309_count,0).'</td>
          <td style="text-align: right;">&nbsp;'.formatMoney($total_sss_309_debit, 2).'</td>
          <td style="text-align: right;">&nbsp;'.formatMoney(0, 2).'</td>
          <td style="text-align: right;">&nbsp;'.formatMoney($total_sss_309_debit, 2).'</td>
          <td style="text-align: right;color: #00b215;">&nbsp;'.formatMoney(0, 2).'</td>
          <td style="text-align: right;color: #cd641f;">&nbsp;'.formatMoney($totaldiff_309, 2).'</td>
          </tr>';

          $visitall += $total_sss_309_count;
          $visitdiff += $total_sss_309_count;
          $incomeall += $total_sss_309_debit;
          $incometotall += $total_sss_309_debit;
          $totaldiffa += $totaldiff_309;
      }

      echo '<tr style="font-weight: bold;">
      <td style="width: 37.2%; height: 18px; text-align: center;" colspan="2">รวม</td>
      <td style="text-align: right;width: 10%;">&nbsp;'.number_format((float)$visitall,0).'</td>
      <td style="text-align: right;width: 10%;">&nbsp;'.number_format((float)$visitdiff,0).'</td>
      <td style="text-align: right;">&nbsp;'.formatMoney($incomeall, 2).'</td>
      <td style="text-align: right;">&nbsp;'.formatMoney($incomediff, 2).'</td>
      <td style="text-align: right;">&nbsp;'.formatMoney($incometotall, 2).'</td>
      <td style="text-align: right;color: #00b215; font-weight: bold;">&nbsp;'.formatMoney($follow_money, 2).'</td>
      <td style="text-align: right;color: #cd641f; font-weight: bold;">&nbsp;'.formatMoney($totaldiffa, 2).'</td>
      </tr>';

  } else {
      echo '<tr><td colspan="9" style="text-align:center;">ไม่พบข้อมูลลูกหนี้ที่ตรงกับเงื่อนไข</td></tr>';
  }
}



if(isset($_POST['actionipdlistpp'])){

  $actionipdlists = mysqli_real_escape_string($conn, $_POST['actionipdlists']);
  $actionipdlist = mysqli_real_escape_string($conn, $_POST['actionipdlistpp']);
  $selectTypeOptpp = isset($_POST['selectTypeOptpp']) && $_POST['selectTypeOptpp'] !== '' ? mysqli_real_escape_string($conn, $_POST['selectTypeOptpp']) : '00';

  $partss = explode('-', $actionipdlists);
  $months = $partss[0];
  $years  = $partss[1];

  $parts = explode('-', $actionipdlist);
  $month = $parts[0];
  $year  = $parts[1];

  $date_start = sprintf('%s-%02d-01', $years, $months);
  $date_end_first = sprintf('%s-%02d-01', $year, $month);
  $last_day   = date('t', strtotime($date_end_first));
  $date_end   = sprintf('%s-%02d-%s', $year, $month, $last_day);

  // 1. ดึง AN List ตามประเภทบริการที่เลือก ($selectTypeOptpp)
  $vn_list = [];
  $sql_get_vn = '';
  $connection_for_vn = null;
  $next_day = date('Y-m-d', strtotime($date_end . ' +1 day'));

  if ($selectTypeOptpp == '01') {
      $sql_get_vn = "SELECT o.an FROM dental_care d JOIN ovst o ON o.vn = d.vn WHERE d.entry_datetime >= '$date_start 00:00:00' AND d.entry_datetime < '$next_day 00:00:00' AND o.an IS NOT NULL AND o.an != ''";
      $connection_for_vn = $conn2;
  } elseif ($selectTypeOptpp == '02') {
      $sql_get_vn = "SELECT an FROM physic_main_ipd WHERE vstdate BETWEEN '$date_start' AND '$date_end' AND an IS NOT NULL AND an != ''";
      $connection_for_vn = $conn2;
  } elseif ($selectTypeOptpp == '03') {
      $sql_get_vn = "SELECT an FROM health_med_service WHERE service_date BETWEEN '$date_start' AND '$date_end' AND an IS NOT NULL AND an != ''";
      $connection_for_vn = $conn2;
  }

  if (!empty($sql_get_vn) && $connection_for_vn) {
      $result_vn = mysqli_query($connection_for_vn, $sql_get_vn);
      if ($result_vn) {
          while ($row_vn = mysqli_fetch_assoc($result_vn)) {
              if (isset($row_vn['cid'])) $row_vn['cid'] = decrypt_data($row_vn['cid']);
              if (isset($row_vn['tel'])) $row_vn['tel'] = decrypt_data($row_vn['tel']);
              $vn_list[] = mysqli_real_escape_string($conn, $row_vn['an']);
          }
      }
  }

  if ($selectTypeOptpp != '00' && empty($vn_list)) {
      echo '<tr><td colspan="9" style="text-align:center;">ไม่พบข้อมูลบริการตามประเภทที่เลือกในเดือนนี้</td></tr>';
      return;
  }

  $cr_config_ipd = get_active_cr_config($conn);
  $auto_split_ipd = is_cr_auto_split_enabled($cr_config_ipd, 'IPD');
  $my_hospcode = isset($configData['hospcode']) ? $configData['hospcode'] : '';
  $an_filter_arg = ($selectTypeOptpp == '00') ? null : $vn_list;

  // 2. รวบรวมข้อมูลสรุปการโอนยอด CR สำหรับผู้ป่วยใน (IPD) (กรองเฉพาะ ANs ที่เลือก)
  $all_cr_summaries_ipd = [];
  $accumulated_transfers_ipd = [];
  $inactive_cr_months_ipd = [];
  $total_cr_217_count = 0;
  $total_cr_217_debit = 0.0;
  $total_cr_217_comp = 0.0;

  $cur_time = strtotime($date_start);
  $end_time = strtotime($date_end);
  while ($cur_time <= $end_time) {
      $cur_m = intval(date('n', $cur_time));
      $cur_y = intval(date('Y', $cur_time));
      $m_txt = $cur_m . '-' . $cur_y;
      if (is_cr_effective_for_month($cr_config_ipd, $m_txt) && $auto_split_ipd) {
          $s = get_cr_splitting_summary_for_month($conn, $conn2, $m_txt, 'IPD', $cr_config_ipd, $my_hospcode, $an_filter_arg);
          if ($s) {
              $all_cr_summaries_ipd[$m_txt] = $s;
              $total_cr_217_count += count($s['cr_visits']);
              $total_cr_217_debit += $s['cr_received_total'];
              $total_cr_217_comp += cleanNum($s['cr_received_comp'] ?? 0);
              foreach ($s['transfers_by_account'] as $acc => $tr) {
                  if (!isset($accumulated_transfers_ipd[$acc])) {
                      $accumulated_transfers_ipd[$acc] = ['transfer_out' => 0.0, 'comp_out' => 0.0, 'full_transfer_cases' => 0];
                  }
                  $accumulated_transfers_ipd[$acc]['transfer_out'] += $tr['transfer_out'];
                  $accumulated_transfers_ipd[$acc]['comp_out'] += cleanNum($tr['comp_out'] ?? 0);
                  $accumulated_transfers_ipd[$acc]['full_transfer_cases'] += $tr['full_transfer_cases'];
              }
          }
      } else {
          $inactive_cr_months_ipd[] = $m_txt;
      }
      $cur_time = strtotime('+1 month', $cur_time);
  }

  // 🌟 รวมยอดลูกหนี้เดิมของผัง .217 จากเดือนที่ยังไม่ได้เปิดระบบ CR ในช่วงเวลาที่เลือก (กรองตามบริการที่เลือกด้วย)
  $an_in_clause_i = ($selectTypeOptpp != '00' && !empty($vn_list)) ? "'" . implode("','", $vn_list) . "'" : '';
  if (!empty($inactive_cr_months_ipd) && !empty($all_cr_summaries_ipd)) {
      $in_m_str_i = "'" . implode("','", array_map(function($m) use ($conn) { return mysqli_real_escape_string($conn, $m); }, $inactive_cr_months_ipd)) . "'";
      $inact_an_filter_sql = ($an_in_clause_i !== '') ? " AND o.an IN ($an_in_clause_i)" : "";
      $q_inact_i = mysqli_query($conn, "SELECT 
          COUNT(o.an) as c, 
          COALESCE(SUM(o.debit), 0) as d, 
          COALESCE(SUM(IF(IFNULL(o.follow_money, 0) > 0, IFNULL(o.follow_money, 0), IFNULL(stm.compensated, 0))), 0) as comp
          FROM imr_tb_debtor_rights_ipd o
          LEFT JOIN imr_tb_check_invoice stm ON stm.vn = o.an
          WHERE o.accountcode = '1102050101.217' 
            AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%') 
            AND o.monthtxt IN ($in_m_str_i) $inact_an_filter_sql");
      if ($q_inact_i && $r_inact_i = mysqli_fetch_assoc($q_inact_i)) {
          $total_cr_217_count += intval($r_inact_i['c']);
          $total_cr_217_debit += floatval($r_inact_i['d']);
          $total_cr_217_comp += floatval($r_inact_i['comp']);
      }
  }

  // 2.1 รวบรวมข้อมูลสรุปการโอนยอด SSS Instrument IPD สำหรับทุกเดือนในช่วงวันที่เลือก
  $sss_config_ipd = get_active_sss_config($conn);
  $auto_split_sss_ipd = is_sss_auto_split_enabled($sss_config_ipd, 'IPD');
  $all_sss_summaries_ipd = [];
  $accumulated_sss_transfers_ipd = [];
  $inactive_sss_months_ipd = [];
  $total_sss_310_count = 0;
  $total_sss_310_debit = 0.0;
  $total_sss_310_comp = 0.0;

  $cur_time_sss_ipd = strtotime($date_start);
  while ($cur_time_sss_ipd <= $end_time) {
      $cur_m = intval(date('n', $cur_time_sss_ipd));
      $cur_y = intval(date('Y', $cur_time_sss_ipd));
      $m_txt = $cur_m . '-' . $cur_y;
      if (is_sss_effective_for_month($sss_config_ipd, $m_txt) && $auto_split_sss_ipd) {
          $s_sss_ipd = get_sss_splitting_summary_for_month($conn, $conn2, $m_txt, 'IPD', $sss_config_ipd, $my_hospcode, $an_filter_arg);
          if ($s_sss_ipd) {
              $all_sss_summaries_ipd[$m_txt] = $s_sss_ipd;
              $total_sss_310_count += count($s_sss_ipd['sss_visits']);
              $total_sss_310_debit += $s_sss_ipd['sss_received_total'];
              $total_sss_310_comp += cleanNum($s_sss_ipd['sss_received_comp'] ?? 0);
              foreach ($s_sss_ipd['transfers_by_account'] as $acc => $tr) {
                  if (!isset($accumulated_sss_transfers_ipd[$acc])) {
                      $accumulated_sss_transfers_ipd[$acc] = ['transfer_out' => 0.0, 'comp_out' => 0.0, 'full_transfer_cases' => 0];
                  }
                  $accumulated_sss_transfers_ipd[$acc]['transfer_out'] += $tr['transfer_out'];
                  $accumulated_sss_transfers_ipd[$acc]['comp_out'] += cleanNum($tr['comp_out'] ?? 0);
                  $accumulated_sss_transfers_ipd[$acc]['full_transfer_cases'] += $tr['full_transfer_cases'];
              }
          }
      } else {
          $inactive_sss_months_ipd[] = $m_txt;
      }
      $cur_time_sss_ipd = strtotime('+1 month', $cur_time_sss_ipd);
  }

  $vn_in_clause = '';
  $sql = "SELECT
            main.accountcode_key,
            main.accountname,
            main.accountcode,
            main.visitall, main.visitdiff, main.incomeall, main.incomediff, main.incometotall, main.follow_money,
            main.sort_type,
            main.max_group_visit
          FROM (
              SELECT
                CASE
                    WHEN (o.pttypename LIKE '%ฟอกไต%' OR o.pttypename LIKE '%ไต%') THEN CONCAT(o.accountcode, '_KIDNEY')
                    ELSE o.accountcode
                END AS accountcode_key,
                CASE
                    WHEN (o.pttypename LIKE '%ฟอกไต%' OR o.pttypename LIKE '%ไต%') THEN REPLACE(o.accountname, 'ลูกหนี้ค่ารักษา', '- ผู้ป่วยไตวายเรื้อรัง')
                    ELSE o.accountname
                END AS accountname,
                o.accountcode,
                COUNT(o.income) AS visitall,
                COUNT(CASE WHEN o.income <> 0 AND (o.debit - IFNULL((SELECT SUM(ph.pay_amount) FROM imr_tb_payment_history ph WHERE ph.ref_vn_an = o.an), 0)) > 0.01 THEN 1 END) AS visitdiff,
                SUM(o.income) AS incomeall,
                SUM(
                    (o.income - COALESCE(o.original_debit, o.debit))
                    + IFNULL((SELECT SUM(ph.pay_amount) FROM imr_tb_payment_history ph WHERE ph.ref_vn_an = o.an), 0)
                ) AS incomediff,
                SUM(
                    GREATEST(0, o.debit - IFNULL((SELECT SUM(ph.pay_amount) FROM imr_tb_payment_history ph WHERE ph.ref_vn_an = o.an), 0))
                ) AS incometotall,
                SUM(
                    IF(
                        GREATEST(0, IFNULL(o.follow_money, 0) - IFNULL((SELECT SUM(ph.pay_amount) FROM imr_tb_payment_history ph WHERE ph.ref_vn_an = o.an), 0)) > 0,
                        GREATEST(0, IFNULL(o.follow_money, 0) - IFNULL((SELECT SUM(ph.pay_amount) FROM imr_tb_payment_history ph WHERE ph.ref_vn_an = o.an), 0)),
                        IFNULL(stm.compensated, 0)
                    )
                ) AS follow_money,
                CASE
                    WHEN (o.pttypename LIKE '%ฟอกไต%' OR o.pttypename LIKE '%ไต%') THEN 2
                    ELSE 1
                END AS sort_type,
                MAX(COUNT(o.income)) OVER(PARTITION BY o.accountcode) AS max_group_visit
            FROM imr_tb_debtor_rights_ipd o
            LEFT JOIN imr_tb_check_invoice stm ON stm.vn = o.an
            WHERE STR_TO_DATE(CONCAT('01-', o.monthtxt), '%d-%m-%Y') BETWEEN '$date_start' AND '$date_end' ";

  if ($selectTypeOptpp != '00') {
      $vn_in_clause = "'" . implode("','", $vn_list) . "'";
      $sql .= " AND o.an IN ($vn_in_clause)";
  }

  $sql .= " GROUP BY
                CASE
                    WHEN (o.pttypename LIKE '%ฟอกไต%' OR o.pttypename LIKE '%ไต%') THEN CONCAT(o.accountcode, '_KIDNEY')
                    ELSE o.accountcode
                END,
                CASE
                    WHEN (o.pttypename LIKE '%ฟอกไต%' OR o.pttypename LIKE '%ไต%') THEN REPLACE(o.accountname, 'ลูกหนี้ค่ารักษา', '- ผู้ป่วยไตวายเรื้อรัง')
                    ELSE o.accountname
                END,
                o.accountcode
          ) AS main
          ORDER BY main.accountcode ASC, main.sort_type ASC";

  $result = mysqli_query($conn, $sql);

  if ($result && mysqli_num_rows($result) > 0) {

      $rendered_217 = false;
      $rendered_310 = false;
      $summary_rows_ipd_pp = [];

      while ($row = mysqli_fetch_assoc($result)) {
          if (isset($row['cid'])) $row['cid'] = decrypt_data($row['cid']);
          if (isset($row['tel'])) $row['tel'] = decrypt_data($row['tel']);
          $accountcode = $row["accountcode"];
          $is_kidney = (strpos($row["accountcode_key"], '_KIDNEY') !== false);

          // 🌟 ปรับยอดลูกหนี้ IPD ตามระบบ CR Cross-Account Splitting (เฉพาะยอดที่กรองตามบริการ)
          if (!empty($all_cr_summaries_ipd) && !$is_kidney) {
              if ($accountcode === '1102050101.217') {
                  $rendered_217 = true;
                  $row["incometotall"] = cleanNum($total_cr_217_debit);
                  $row["incomeall"] = cleanNum($total_cr_217_debit);
                  $row["incomediff"] = 0.0;
                  $row["visitall"] = $total_cr_217_count;
                  $row["visitdiff"] = $total_cr_217_count;
                  if ($total_cr_217_comp > 0) {
                      $row["follow_money"] = $total_cr_217_comp;
                  }
              } elseif (isset($accumulated_transfers_ipd[$accountcode])) {
                  $tr = $accumulated_transfers_ipd[$accountcode];
                  $row["incometotall"] = max(0, cleanNum($row["incometotall"]) - $tr['transfer_out']);
                  $row["incomeall"] = max(0, cleanNum($row["incomeall"]) - $tr['transfer_out']);
                  $row["visitall"] = max(0, intval($row["visitall"]) - $tr['full_transfer_cases']);
                  $row["visitdiff"] = max(0, intval($row["visitdiff"]) - $tr['full_transfer_cases']);
                  if (isset($tr['comp_out'])) {
                      $row["follow_money"] = max(0, cleanNum($row["follow_money"]) - $tr['comp_out']);
                  }
              }
          }

          // 🌟 ปรับยอดลูกหนี้ IPD ตามระบบ SSS Cross-Account Splitting
          if (!empty($all_sss_summaries_ipd) && !$is_kidney) {
              if ($accountcode === '1102050101.310') {
                  $rendered_310 = true;
                  $row["incometotall"] = cleanNum($row["incometotall"]) + cleanNum($total_sss_310_debit);
                  $row["incomeall"] = cleanNum($row["incomeall"]) + cleanNum($total_sss_310_debit);
                  $row["incomediff"] = 0.0;
                  $row["visitall"] = $total_sss_310_count;
                  $row["visitdiff"] = $total_sss_310_count;
                  if ($total_sss_310_comp > 0) {
                      $row["follow_money"] = cleanNum($row["follow_money"]) + cleanNum($total_sss_310_comp);
                  }
              } elseif (isset($accumulated_sss_transfers_ipd[$accountcode])) {
                  $tr_sss_ipd = $accumulated_sss_transfers_ipd[$accountcode];
                  $row["incometotall"] = max(0, cleanNum($row["incometotall"]) - $tr_sss_ipd['transfer_out']);
                  $row["incomeall"] = max(0, cleanNum($row["incomeall"]) - $tr_sss_ipd['transfer_out']);
                  $row["visitall"] = max(0, intval($row["visitall"]) - $tr_sss_ipd['full_transfer_cases']);
                  $row["visitdiff"] = max(0, intval($row["visitdiff"]) - $tr_sss_ipd['full_transfer_cases']);
                  if (isset($tr_sss_ipd['comp_out'])) {
                      $row["follow_money"] = max(0, cleanNum($row["follow_money"]) - $tr_sss_ipd['comp_out']);
                  }
              }
          }

          // 🚨 กฎข้อ 36: รักษาสมดุลบัญชีผังลูกเป้าหมาย ให้ incomediff = 0.00 เสมอ
          if (in_array($accountcode, ['1102050101.217', '1102050101.310'])) {
              $row["incomediff"] = 0.0;
          }

          if ($row["accountcode"] == '1102050101.201' || $row["accountcode"] == '1102050101.209') {
              $totaldiff = 0;
          } else {
              $totaldiff = cleanNum($row["incometotall"]) - cleanNum($row["follow_money"]);
          }

          $row['totaldiff'] = $totaldiff;
          $row['is_kidney'] = $is_kidney;
          $summary_rows_ipd_pp[] = $row;
      }

      // 🌟 กรณีเปิด CR แต่ในฐานข้อมูลยังไม่มีแถว .217 ปกติ ให้แทรกแถว .217 แสดงผลอัตโนมัติหากมีรายการ CR ในบริการนี้
      if (!$rendered_217 && !empty($all_cr_summaries_ipd) && $total_cr_217_count > 0) {
          $acc217 = '1102050101.217';
          $accname217 = 'ลูกหนี้ค่ารักษา UC - IP บริการเฉพาะ (CR)';
          $summary_rows_ipd_pp[] = [
              'accountcode_key' => $acc217,
              'accountcode' => $acc217,
              'accountname' => $accname217,
              'visitall' => $total_cr_217_count,
              'visitdiff' => $total_cr_217_count,
              'incomeall' => $total_cr_217_debit,
              'incomediff' => 0.0,
              'incometotall' => $total_cr_217_debit,
              'follow_money' => $total_cr_217_comp,
              'totaldiff' => ($total_cr_217_debit - $total_cr_217_comp),
              'sort_type' => 1,
              'is_kidney' => false
          ];
      }

      // 🌟 กรณีเปิด SSS IPD แต่ในฐานข้อมูลยังไม่มีแถว .310 ปกติ ให้แทรกแถว .310 แสดงผลอัตโนมัติหากมีรายการ SSS IPD ในบริการนี้
      if (!$rendered_310 && !empty($all_sss_summaries_ipd) && $total_sss_310_count > 0) {
          $acc310 = '1102050101.310';
          $accname310 = 'ลูกหนี้ค่ารักษาประกันสังคม - ค่าใช้จ่ายสูง IP';
          $summary_rows_ipd_pp[] = [
              'accountcode_key' => $acc310,
              'accountcode' => $acc310,
              'accountname' => $accname310,
              'visitall' => $total_sss_310_count,
              'visitdiff' => $total_sss_310_count,
              'incomeall' => $total_sss_310_debit,
              'incomediff' => 0.0,
              'incometotall' => $total_sss_310_debit,
              'follow_money' => 0.0,
              'totaldiff' => $total_sss_310_debit,
              'sort_type' => 1,
              'is_kidney' => false
          ];
      }

      // 💡 เรียงลำดับจากรหัส accountcode จากน้อยไปมาก (accountcode ASC เช่น .202 -> .217 -> .302 -> .308 -> .310 -> .402 -> .802)
      usort($summary_rows_ipd_pp, function($a, $b) {
          $cmp = strcmp($a['accountcode'], $b['accountcode']);
          if ($cmp !== 0) return $cmp;
          $stA = isset($a['sort_type']) ? $a['sort_type'] : 1;
          $stB = isset($b['sort_type']) ? $b['sort_type'] : 1;
          return $stA - $stB;
      });

      $i=1;$visitall=0;$visitdiff=0;$incomeall=0;$incomediff=0;$incometotall=0;$follow_money=0;$totaldiffa=0;

      foreach ($summary_rows_ipd_pp as $row) {
          $link_style = !empty($row['is_kidney']) ? 'style="color: #cd641f; font-weight: bold;"' : '';

          echo '<tr>
          <td style="width: 5%;">&nbsp;<a href="#" onclick="viewipdlist(\''.$row["accountcode_key"].'\')">'.$row["accountcode"].'</a></td>
          <td style="width: 32.2%;text-align: left;">&nbsp;<a href="#" '.$link_style.' onclick="viewipdlist(\''.$row["accountcode_key"].'\')">'.$row["accountname"].'</a></td>
          <td style="text-align: right;width: 10%;">&nbsp;'.number_format((float)$row["visitall"],0).'</td>
          <td style="text-align: right;width: 10%;">&nbsp;'.number_format((float)$row["visitdiff"],0).'</td>
          <td style="text-align: right;">&nbsp;'.formatMoney($row["incomeall"], 2).'</td>
          <td style="text-align: right;">&nbsp;'.formatMoney($row["incomediff"], 2).'</td>
          <td style="text-align: right;">&nbsp;'.formatMoney($row["incometotall"], 2).'</td>
          <td style="text-align: right;color: #00b215;">&nbsp;'.formatMoney($row["follow_money"], 2).'</td>
          <td style="text-align: right;color: #cd641f;">&nbsp;'.formatMoney($row["totaldiff"], 2).'</td>
          </tr>';

          $visitall += cleanNum($row["visitall"]);
          $visitdiff += cleanNum($row["visitdiff"]);
          $incomeall += cleanNum($row["incomeall"]);
          $incomediff += cleanNum($row["incomediff"]);
          $incometotall += cleanNum($row["incometotall"]);
          $follow_money += cleanNum($row["follow_money"]);
          $totaldiffa += cleanNum($row["totaldiff"]);
      }

      echo '<tr style="font-weight: bold;">
        <td style="width: 37.2%; height: 18px; text-align: center;" colspan="2">รวม</td>
        <td style="text-align: right;width: 10%;">&nbsp;'.number_format((float)$visitall,0).'</td>
        <td style="text-align: right;width: 10%;">&nbsp;'.number_format((float)$visitdiff,0).'</td>
        <td style="text-align: right;">&nbsp;'.formatMoney($incomeall, 2).'</td>
        <td style="text-align: right;">&nbsp;'.formatMoney($incomediff, 2).'</td>
        <td style="text-align: right;">&nbsp;'.formatMoney($incometotall, 2).'</td>
        <td style="text-align: right;color: #00b215; font-weight: bold;">&nbsp;'.formatMoney($follow_money, 2).'</td>
        <td style="text-align: right;color: #cd641f; font-weight: bold;">&nbsp;'.formatMoney($totaldiffa, 2).'</td>
      </tr>';

  } else {
      echo '<tr><td colspan="9" style="text-align:center;">ไม่พบข้อมูลลูกหนี้ที่ตรงกับเงื่อนไข</td></tr>';
  }
}






// =========================================================================
// [แก้ไขสมบูรณ์ 100%] ฝั่งผู้ป่วยนอก OPD รายตัวแยกแผนก (actionopdlistonlypp)
// รองรับระบบจำแนกกลุ่มย่อย CR, Badges, และการตัดโอนยอดข้ามผัง
// =========================================================================
if(isset($_POST['actionopdlistonlypp'])){

    $actionopdlistonlys = mysqli_real_escape_string($conn, $_POST['actionopdlistonlys']);
    $actionopdlistonly = mysqli_real_escape_string($conn, $_POST['actionopdlistonlypp']);
    $id = mysqli_real_escape_string($conn, $_POST['oid']);
    $selectTypeOptpp = isset($_POST['selectTypeOptpp']) && $_POST['selectTypeOptpp'] !== '' ? mysqli_real_escape_string($conn, $_POST['selectTypeOptpp']) : '00';

    $_SESSION['monthtxts'] = $actionopdlistonlys;
    $_SESSION['monthtxt'] = $actionopdlistonly;
    $_SESSION['oid'] = $id;

    $partss = explode('-', $actionopdlistonlys);
    $months = $partss[0];
    $years  = $partss[1];

    $parts = explode('-', $actionopdlistonly);
    $month = $parts[0];
    $year  = $parts[1];

    $date_start = sprintf('%s-%02d-01', $years, $months);
    $date_end_first = sprintf('%s-%02d-01', $year, $month);
    $last_day   = date('t', strtotime($date_end_first));
    $date_end   = sprintf('%s-%02d-%s', $year, $month, $last_day);

    $next_day = date('Y-m-d', strtotime($date_end . ' +1 day'));

    // 1. ดึง VN List ตามเงื่อนไข $selectTypeOptpp
    $vn_list = [];
    $sql_get_vn = '';
    $connection_for_vn = null;

    if ($selectTypeOptpp == '01') {
        $sql_get_vn = "SELECT vn FROM dental_care WHERE entry_datetime >= '$date_start 00:00:00' AND entry_datetime < '$next_day 00:00:00'";
        $connection_for_vn = $conn2;
    } elseif ($selectTypeOptpp == '02') {
        $sql_get_vn = "SELECT vn FROM physic_main WHERE vstdate BETWEEN '$date_start' AND '$date_end'";
        $connection_for_vn = $conn2;
    } elseif ($selectTypeOptpp == '03') {
        $sql_get_vn = "SELECT vn FROM health_med_service WHERE service_date BETWEEN '$date_start' AND '$date_end'";
        $connection_for_vn = $conn2;
    }

    if (!empty($sql_get_vn) && $connection_for_vn) {
        $result_vn = mysqli_query($connection_for_vn, $sql_get_vn);
        if ($result_vn) {
            while ($row_vn = mysqli_fetch_assoc($result_vn)) {
                if (isset($row_vn['cid'])) $row_vn['cid'] = decrypt_data($row_vn['cid']);
                if (isset($row_vn['tel'])) $row_vn['tel'] = decrypt_data($row_vn['tel']);
                $vn_list[] = mysqli_real_escape_string($conn, $row_vn['vn']);
            }
        }
    }

    if ($selectTypeOptpp != '00' && empty($vn_list)) {
        echo '<tr><td colspan="15" style="text-align:center;">ไม่พบข้อมูลบริการตามประเภทที่เลือกในเดือนนี้</td></tr>';
        return;
    }

    $cr_config = get_active_cr_config($conn);
    $auto_split_opd = is_cr_auto_split_enabled($cr_config, 'OPD');
    $my_hospcode = isset($configData['hospcode']) ? $configData['hospcode'] : '';
    $vn_filter_arg = ($selectTypeOptpp == '00') ? null : $vn_list;

    // 2. รวบรวมข้อมูลสรุปการโอนยอด CR และ Visits (กรองตาม $vn_filter_arg)
    $all_cr_summaries = [];
    $all_cr_visits = [];
    $all_queried_months_opd = [];

    $cur_time = strtotime($date_start);
    $end_time = strtotime($date_end);
    while ($cur_time <= $end_time) {
        $cur_m = intval(date('n', $cur_time));
        $cur_y = intval(date('Y', $cur_time));
        $m_txt = $cur_m . '-' . $cur_y;
        $all_queried_months_opd[] = $m_txt;
        if (is_cr_effective_for_month($cr_config, $m_txt) && $auto_split_opd) {
            $s = get_cr_splitting_summary_for_month($conn, $conn2, $m_txt, 'OPD', $cr_config, $my_hospcode, $vn_filter_arg);
            if ($s && !empty($s['cr_visits'])) {
                $all_cr_summaries[$m_txt] = $s;
                foreach ($s['cr_visits'] as $vn => $vinfo) {
                    $all_cr_visits[$vn] = $vinfo;
                }
            }
        }
        $cur_time = strtotime('+1 month', $cur_time);
    }

    // 2.1 รวบรวมข้อมูลสรุปการโอนยอด SSS Instrument สำหรับ OPD (กรองตาม $vn_filter_arg)
    $sss_config = get_active_sss_config($conn);
    $auto_split_sss_opd = is_sss_auto_split_enabled($sss_config, 'OPD');
    $all_sss_summaries = [];
    $all_sss_visits = [];

    $cur_time_sss = strtotime($date_start);
    while ($cur_time_sss <= $end_time) {
        $cur_m = intval(date('n', $cur_time_sss));
        $cur_y = intval(date('Y', $cur_time_sss));
        $m_txt = $cur_m . '-' . $cur_y;
        if (is_sss_effective_for_month($sss_config, $m_txt) && $auto_split_sss_opd) {
            $s_sss = get_sss_splitting_summary_for_month($conn, $conn2, $m_txt, 'OPD', $sss_config, $my_hospcode, $vn_filter_arg);
            if ($s_sss && !empty($s_sss['sss_visits'])) {
                $all_sss_summaries[$m_txt] = $s_sss;
                foreach ($s_sss['sss_visits'] as $vn => $vinfo) {
                    $all_sss_visits[$vn] = $vinfo;
                }
            }
        }
        $cur_time_sss = strtotime('+1 month', $cur_time_sss);
    }

    // 3. สร้าง SQL Query หลัก
    $vn_filter_sql = '';
    if ($selectTypeOptpp != '00' && !empty($vn_list)) {
        $vn_in_clause = "'" . implode("','", $vn_list) . "'";
        $vn_filter_sql = " AND o.vn IN ($vn_in_clause) ";
    }
    $should_run_query = true;

    $is_kidney_click = (strpos($id, '_KIDNEY') !== false);
    $is_target_216 = ($id === '1102050101.216');
    $is_target_309 = ($id === '1102050101.309');
    $is_sss_parent_opd = in_array($id, ['1102050101.301', '1102050101.303', '1102050101.307']);

    if ($is_kidney_click) {
        $base_account = str_replace('_KIDNEY', '', $id);
        $kidney_condition = "AND o.accountcode = '$base_account' AND (o.pttypename LIKE '%ฟอกไต%' OR o.pttypename LIKE '%ไต%')";
    } else {
        if ($is_target_216 && !empty($all_cr_summaries)) {
            $transfer_vns = array_keys($all_cr_visits);
            $transfer_vns_quoted = !empty($transfer_vns) ? "'" . implode("','", array_map(function($v) use ($conn) { return mysqli_real_escape_string($conn, $v); }, $transfer_vns)) . "'" : "''";
            $kidney_condition = "AND ((o.accountcode = '1102050101.216') OR (o.vn IN ($transfer_vns_quoted))) AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%')";
        } elseif ($is_target_309 && !empty($all_sss_summaries)) {
            $transfer_sss_vns = array_keys($all_sss_visits);
            $transfer_sss_vns_quoted = !empty($transfer_sss_vns) ? "'" . implode("','", array_map(function($v) use ($conn) { return mysqli_real_escape_string($conn, $v); }, $transfer_sss_vns)) . "'" : "''";
            $kidney_condition = "AND ((o.accountcode = '1102050101.309') OR (o.vn IN ($transfer_sss_vns_quoted))) AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%')";
        } else {
            $kidney_condition = "AND o.accountcode = '$id' AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%')";
        }
    }

    // ดึงข้อมูลชื่อผังบัญชี / สิทธิการเงิน สำหรับแสดงที่หัวตาราง Modal (เงินชดเชย OPD)
    $title_acc_name = '';
    $title_acc_code = $id;

    if ($is_target_216 || strpos($id, '1102050101.216') !== false) {
        $title_acc_code = '1102050101.216';
        $title_acc_name = 'ลูกหนี้ค่ารักษา UC - OP บริการเฉพาะ (CR)';
    } elseif ($is_target_309 || strpos($id, '1102050101.309') !== false) {
        $title_acc_code = '1102050101.309';
        $title_acc_name = 'ลูกหนี้ค่ารักษาประกันสังคม - ค่าใช้จ่ายสูง/อุบัติเหตุ/ฉุกเฉิน OP';
    } else {
        $base_code = strpos($id, '_') !== false ? explode('_', $id)[0] : $id;
        $account_info_q = mysqli_query($conn, "SELECT accountcode, accountname FROM imr_tb_debtor_rights_opd WHERE accountcode = '$base_code' LIMIT 1");
        if ($account_info_q && $acc_row = mysqli_fetch_assoc($account_info_q)) {
            $title_acc_name = $acc_row['accountname'];
            $title_acc_code = $acc_row['accountcode'];
        }
    }

    if (strpos($id, '_KIDNEY') !== false) {
        $title_acc_name = str_replace('ลูกหนี้ค่ารักษา', 'ผู้ป่วยไตวายเรื้อรัง', $title_acc_name);
    } elseif (strpos($id, '_HOSP_11504') !== false) {
        $title_acc_name = str_replace('ลูกหนี้ค่ารักษา', '- ลูกหนี้ รพ.ค่าย เบิก นค.', $title_acc_name);
    } elseif (strpos($id, '_HOSP_14429') !== false) {
        $title_acc_name = str_replace('ลูกหนี้ค่ารักษา', '- ลูกหนี้ เทศบาล 1 วัดเหนือ เบิก นค.', $title_acc_name);
    } elseif (strpos($id, '_HOSP_23576') !== false) {
        $title_acc_name = str_replace('ลูกหนี้ค่ารักษา', '- ลูกหนี้ เทศบาล 2 สระสิม เบิก นค.', $title_acc_name);
    }

    $title_suffix = '';
    if (!empty($title_acc_name)) {
        $title_suffix = " ($title_acc_name รหัส $title_acc_code)";
    } elseif (!empty($title_acc_code)) {
        $title_suffix = " (รหัส $title_acc_code)";
    }

    $modal_full_title = '📑 รายงานสรุปลูกหนี้รายตัว ตามสิทธิการเงิน' . $title_suffix;

    $sql = "SELECT 
                o.vn, o.hn, o.cid, o.ptname, o.vstdate, 
                (o.income) as income, 
                (o.income - COALESCE(o.original_debit, o.debit)) as incomediff, 
                (o.debit) as debit, 
                o.follow_money, o.bill, o.billdate, o.mobile,
                o.pttype_eclaim_name, o.accountname, o.accountcode, o.pttypename,
                SUM(IFNULL(stm.compensated, 0)) as compensated, 
                MAX(stm.rep) as rep,
                SUM(IFNULL(dckd.compensated, 0)) as compensatedckd, 
                MAX(dckd.rep) as repckd,
                SUM(IFNULL(ckd_ofc.amount, 0)) as compensatedckd_ofc, 
                MAX(ckd_ofc.stm_doc) as stm_doc
            FROM imr_tb_debtor_rights_opd o
            LEFT JOIN imr_tb_check_invoice stm on stm.vn=o.vn
            LEFT JOIN imr_tb_seamless_dckd dckd on dckd.vn=o.vn
            LEFT JOIN imr_tb_seamless_dckd_ofc ckd_ofc on ckd_ofc.vn=o.vn
            WHERE STR_TO_DATE(CONCAT('01-', o.monthtxt), '%d-%m-%Y') BETWEEN '$date_start' AND '$date_end'
            $kidney_condition $vn_filter_sql
            GROUP BY o.vn, o.hn, o.cid, o.ptname, o.vstdate, o.income, o.original_debit, o.debit, o.follow_money, o.bill, o.billdate, o.mobile, o.pttype_eclaim_name, o.accountname, o.accountcode, o.pttypename";

    if ($should_run_query) {
        $result = mysqli_query($conn, $sql);

        if ($result && mysqli_num_rows($result) > 0) {
            $raw_rows = [];
            $vns_to_detect = [];

            while ($r = mysqli_fetch_assoc($result)) {
                if (isset($r['cid'])) $r['cid'] = decrypt_data($r['cid']);
                if (isset($r['tel'])) $r['tel'] = decrypt_data($r['tel']);
                $raw_rows[] = $r;
                $vns_to_detect[] = $r['vn'];
            }

            $pp_m_opd = !empty($all_queried_months_opd) ? $all_queried_months_opd : ((!empty($date_start)) ? date('n-Y', strtotime($date_start)) : null);

            // จำแนกประเภทกลุ่มย่อย CR
            $cr_map = [];
            if (!empty($vns_to_detect) && $conn2) {
                $cr_map = detect_cr_types_for_visit_list($conn2, $vns_to_detect, 'OPD', $cr_config, $my_hospcode, $pp_m_opd);
            }

            // จำแนกประเภทกลุ่มย่อย SSS
            $sss_map = [];
            if (!empty($vns_to_detect) && $conn2) {
                $sss_map = detect_sss_types_for_visit_list($conn2, $vns_to_detect, 'OPD', $sss_config, $my_hospcode, $pp_m_opd);
            }

            // เตรียมโครงสร้าง Subgroup Stats สำหรับ Dynamic Tabs (รองรับ CR และ SSS)
            $base_id = explode('_', $id)[0];
            $is_cr_effective = !empty($all_cr_summaries);
            $is_sss_effective = !empty($all_sss_summaries);
            $is_cr_acc_opd = $is_cr_effective && $auto_split_opd && !$is_kidney_click && (
                $is_target_216 ||
                (in_array($base_id, ['1102050101.201', '1102050101.209', '1102050101.203']) && is_cr_parent_account_enabled($cr_config, $base_id))
            );
            $is_sss_acc_opd = $is_sss_effective && $auto_split_sss_opd && !$is_kidney_click && (
                $is_target_309 ||
                (in_array($base_id, ['1102050101.301', '1102050101.303', '1102050101.307']) && is_sss_parent_account_enabled($sss_config, $base_id))
            );

            $subgroup_stats = [];

            if ($is_sss_acc_opd) {
                $subgroup_stats['ALL'] = [
                    'id' => 'ALL',
                    'title' => 'ทั้งหมด (All SSS)',
                    'short_name' => 'ทั้งหมด',
                    'count' => 0,
                    'debit' => 0.0
                ];
                $sg_source_opd = isset($sss_config['subgroups_opd']) ? $sss_config['subgroups_opd'] : [];
                if (!empty($sg_source_opd)) {
                    foreach ($sg_source_opd as $sg_id => $sg) {
                        if (!is_sss_subgroup_enabled($sss_config, $sg_id, 'OPD', $pp_m_opd)) continue;
                        $subgroup_stats[$sg_id] = [
                            'id' => $sg_id,
                            'title' => $sg['title'] ?? $sg_id,
                            'short_name' => $sg['short_name'] ?? $sg_id,
                            'count' => 0,
                            'debit' => 0.0
                        ];
                    }
                }
            } elseif ($is_cr_acc_opd) {
                $subgroup_stats['ALL'] = [
                    'id' => 'ALL',
                    'title' => 'ทั้งหมด (All CR)',
                    'short_name' => 'ทั้งหมด',
                    'count' => 0,
                    'debit' => 0.0
                ];
                $sg_source_opd = isset($cr_config['subgroups_opd']) ? $cr_config['subgroups_opd'] : (isset($cr_config['subgroups']) ? $cr_config['subgroups'] : []);
                if (!empty($sg_source_opd)) {
                    foreach ($sg_source_opd as $sg_id => $sg) {
                        if (!is_cr_subgroup_enabled($cr_config, $sg_id, 'OPD', $pp_m_opd)) continue;
                        $subgroup_stats[$sg_id] = [
                            'id' => $sg_id,
                            'title' => $sg['title'] ?? $sg_id,
                            'short_name' => $sg['short_name'] ?? $sg_id,
                            'count' => 0,
                            'debit' => 0.0
                        ];
                    }
                }
            }

            $cr_bd_map = [];
            $sss_bd_map = [];
            if (!empty($vns_to_detect)) {
                $safe_det_vns = "'" . implode("','", array_map(function($v) use ($conn) { return mysqli_real_escape_string($conn, $v); }, $vns_to_detect)) . "'";
                $q_cr_bd = mysqli_query($conn, "SELECT vn, item_amount, general_remain_amount, cr_type, items_data, compensated, bill, billdate, settle_status FROM imr_tb_debtor_cr_breakdown WHERE visit_type = 'OPD' AND vn IN ($safe_det_vns) ORDER BY CASE WHEN bill IS NOT NULL AND TRIM(bill) != '' AND TRIM(bill) != '-' THEN 1 ELSE 2 END ASC, CASE WHEN compensated IS NOT NULL AND compensated > 0 THEN 1 ELSE 2 END ASC, id DESC");
                if ($q_cr_bd) {
                    while ($bd = mysqli_fetch_assoc($q_cr_bd)) {
                        $v = $bd['vn'];
                        if (!isset($cr_bd_map[$v]) || (!empty($bd['bill']) && empty($cr_bd_map[$v]['bill']))) {
                            $cr_bd_map[$v] = $bd;
                        }
                    }
                }
                $q_sss_bd = mysqli_query($conn, "SELECT vn, item_amount, general_remain_amount, sss_type, items_data, compensated, bill, billdate, settle_status FROM imr_tb_debtor_sss_breakdown WHERE visit_type = 'OPD' AND vn IN ($safe_det_vns) ORDER BY CASE WHEN bill IS NOT NULL AND TRIM(bill) != '' AND TRIM(bill) != '-' THEN 1 ELSE 2 END ASC, CASE WHEN compensated IS NOT NULL AND compensated > 0 THEN 1 ELSE 2 END ASC, id DESC");
                if ($q_sss_bd) {
                    while ($bd = mysqli_fetch_assoc($q_sss_bd)) {
                        $v = $bd['vn'];
                        if (!isset($sss_bd_map[$v]) || (!empty($bd['bill']) && empty($sss_bd_map[$v]['bill']))) {
                            $sss_bd_map[$v] = $bd;
                        }
                    }
                }
            }

            $all_display_rows = [];

            foreach ($raw_rows as $row) {
                $vn = $row['vn'];
                $row['income_original'] = floatval(cleanNum($row['income']));
                $row['incomediff_original'] = floatval(cleanNum($row['incomediff']));
                $is_transferred_visit = isset($all_cr_visits[$vn]);
                $is_sss_transferred_visit = isset($all_sss_visits[$vn]);

                if ($is_target_216 && !empty($all_cr_summaries)) {
                    if ($is_transferred_visit) {
                        $vinfo = $all_cr_visits[$vn];
                        if (!empty($vinfo['is_kidney'])) continue;
                        $row['debit'] = isset($cr_bd_map[$vn]) ? floatval($cr_bd_map[$vn]['item_amount']) : $vinfo['cr_amount'];
                        $row['income'] = $row['debit'];
                        $row['incomediff'] = 0.0;
                        $row['cr_origin_acc'] = $vinfo['origin_accountcode'] ?? ($vinfo['origin_account'] ?? '1102050101.201');
                        if (isset($cr_bd_map[$vn])) {
                            $row['items'] = !empty($cr_bd_map[$vn]['items_data']) ? json_decode($cr_bd_map[$vn]['items_data'], true) : (isset($cr_map[$vn]['items']) ? $cr_map[$vn]['items'] : []);
                            $row['cr_types'] = !empty($cr_bd_map[$vn]['cr_type']) ? array_filter(array_map('trim', explode(',', $cr_bd_map[$vn]['cr_type']))) : (isset($cr_map[$vn]['cr_types']) ? $cr_map[$vn]['cr_types'] : []);
                            $row['follow_money'] = cleanNum($cr_bd_map[$vn]['compensated']);
                            $row['compensated'] = cleanNum($cr_bd_map[$vn]['compensated']);
                            $row['bill'] = $cr_bd_map[$vn]['bill'];
                            $row['billdate'] = $cr_bd_map[$vn]['billdate'];
                        } else {
                            $row['cr_types'] = isset($cr_map[$vn]['cr_types']) ? $cr_map[$vn]['cr_types'] : [];
                            $row['items'] = isset($cr_map[$vn]['items']) ? $cr_map[$vn]['items'] : [];
                            $row['follow_money'] = min(cleanNum($row['follow_money']), floatval($vinfo['cr_amount']));
                        }
                    } else {
                        $row['cr_origin_acc'] = '1102050101.216';
                        if (isset($cr_bd_map[$vn])) {
                            $row['items'] = !empty($cr_bd_map[$vn]['items_data']) ? json_decode($cr_bd_map[$vn]['items_data'], true) : (isset($cr_map[$vn]['items']) ? $cr_map[$vn]['items'] : []);
                            $row['cr_types'] = !empty($cr_bd_map[$vn]['cr_type']) ? array_filter(array_map('trim', explode(',', $cr_bd_map[$vn]['cr_type']))) : (isset($cr_map[$vn]['cr_types']) ? $cr_map[$vn]['cr_types'] : []);
                            $row['follow_money'] = cleanNum($cr_bd_map[$vn]['compensated']);
                            $row['compensated'] = cleanNum($cr_bd_map[$vn]['compensated']);
                            $row['bill'] = $cr_bd_map[$vn]['bill'];
                            $row['billdate'] = $cr_bd_map[$vn]['billdate'];
                        } else {
                            $row['cr_types'] = isset($cr_map[$vn]['cr_types']) ? $cr_map[$vn]['cr_types'] : [];
                            $row['items'] = isset($cr_map[$vn]['items']) ? $cr_map[$vn]['items'] : [];
                        }
                    }
                    $all_display_rows[] = $row;

                } elseif ($is_target_309 && !empty($all_sss_summaries)) {
                    if ($is_sss_transferred_visit) {
                        $vinfo = $all_sss_visits[$vn];
                        $row['debit'] = isset($sss_bd_map[$vn]) ? floatval($sss_bd_map[$vn]['item_amount']) : $vinfo['sss_amount'];
                        $row['income'] = $row['debit'];
                        $row['incomediff'] = 0.0;
                        $row['sss_origin_acc'] = $vinfo['origin_accountcode'] ?? '1102050101.301';
                        if (isset($sss_bd_map[$vn])) {
                            $row['sss_items'] = !empty($sss_bd_map[$vn]['items_data']) ? json_decode($sss_bd_map[$vn]['items_data'], true) : (isset($sss_map[$vn]['items']) ? $sss_map[$vn]['items'] : []);
                            $row['sss_types'] = !empty($sss_bd_map[$vn]['sss_type']) ? array_filter(array_map('trim', explode(',', $sss_bd_map[$vn]['sss_type']))) : (isset($sss_map[$vn]['sss_types']) ? $sss_map[$vn]['sss_types'] : ['SSS-Instrument']);
                            $row['follow_money'] = cleanNum($sss_bd_map[$vn]['compensated']);
                            $row['compensated'] = cleanNum($sss_bd_map[$vn]['compensated']);
                            $row['bill'] = $sss_bd_map[$vn]['bill'];
                            $row['billdate'] = $sss_bd_map[$vn]['billdate'];
                        } else {
                            $row['sss_types'] = isset($sss_map[$vn]['sss_types']) ? $sss_map[$vn]['sss_types'] : ['SSS-Instrument'];
                            $row['sss_items'] = isset($sss_map[$vn]['items']) ? $sss_map[$vn]['items'] : [];
                            $row['follow_money'] = min(cleanNum($row['follow_money']), floatval($vinfo['sss_amount']));
                        }
                    } else {
                        $row['sss_origin_acc'] = '1102050101.309';
                        if (isset($sss_bd_map[$vn])) {
                            $row['sss_items'] = !empty($sss_bd_map[$vn]['items_data']) ? json_decode($sss_bd_map[$vn]['items_data'], true) : (isset($sss_map[$vn]['items']) ? $sss_map[$vn]['items'] : []);
                            $row['sss_types'] = !empty($sss_bd_map[$vn]['sss_type']) ? array_filter(array_map('trim', explode(',', $sss_bd_map[$vn]['sss_type']))) : (isset($sss_map[$vn]['sss_types']) ? $sss_map[$vn]['sss_types'] : ['SSS-Instrument']);
                            $row['follow_money'] = cleanNum($sss_bd_map[$vn]['compensated']);
                            $row['compensated'] = cleanNum($sss_bd_map[$vn]['compensated']);
                            $row['bill'] = $sss_bd_map[$vn]['bill'];
                            $row['billdate'] = $sss_bd_map[$vn]['billdate'];
                        } else {
                            $row['sss_types'] = isset($sss_map[$vn]['sss_types']) ? $sss_map[$vn]['sss_types'] : ['SSS-Instrument'];
                            $row['sss_items'] = isset($sss_map[$vn]['items']) ? $sss_map[$vn]['items'] : [];
                        }
                    }
                    $all_display_rows[] = $row;

                } elseif (!empty($all_cr_summaries) && !$is_kidney_click && in_array($id, ['1102050101.201', '1102050101.209', '1102050101.203'])) {
                    if ($is_transferred_visit) {
                        $vinfo = $all_cr_visits[$vn];
                        if ($vinfo['is_full_transfer']) {
                            continue;
                        } else {
                            $row['debit'] = isset($cr_bd_map[$vn]) ? floatval($cr_bd_map[$vn]['general_remain_amount']) : $vinfo['general_remain_amount'];
                            $row['cr_transferred_out'] = isset($cr_bd_map[$vn]) ? floatval($cr_bd_map[$vn]['item_amount']) : $vinfo['cr_amount'];
                            if (isset($cr_bd_map[$vn])) {
                                $row['items'] = !empty($cr_bd_map[$vn]['items_data']) ? json_decode($cr_bd_map[$vn]['items_data'], true) : (isset($cr_map[$vn]['items']) ? $cr_map[$vn]['items'] : []);
                                $row['cr_types'] = !empty($cr_bd_map[$vn]['cr_type']) ? array_filter(array_map('trim', explode(',', $cr_bd_map[$vn]['cr_type']))) : (isset($cr_map[$vn]['cr_types']) ? $cr_map[$vn]['cr_types'] : []);
                            } else {
                                $row['cr_types'] = isset($cr_map[$vn]['cr_types']) ? $cr_map[$vn]['cr_types'] : [];
                                $row['items'] = isset($cr_map[$vn]['items']) ? $cr_map[$vn]['items'] : [];
                            }

                            // หักเงินชดเชยที่โอนไปผังลูกออก
                            $cr_comp = isset($cr_bd_map[$vn]) ? cleanNum($cr_bd_map[$vn]['compensated']) : min(cleanNum($row['follow_money']), floatval($vinfo['cr_amount']));
                            $mother_comp = max(0, cleanNum($row['follow_money']) - $cr_comp);
                            $row['follow_money'] = $mother_comp;
                            $row['compensated'] = 0;

                            // ถ้าเลขใบเสร็จในตารางหลักตรงกับใบเสร็จของผังลูก และหนี้ผังแม่ยังไม่จบ ให้เคลียร์เพื่อรอตัดหนี้ผังแม่
                            $child_cr_bill = trim($cr_bd_map[$vn]['bill'] ?? ($vinfo['bill'] ?? ''));
                            $is_mother_debt_settled = ($mother_comp > 0 && ($row['debit'] - $mother_comp) <= 0.01);
                            if (!empty($child_cr_bill) && trim($row['bill']) === $child_cr_bill && !$is_mother_debt_settled) {
                                $row['bill'] = '';
                                $row['billdate'] = '';
                                if (isset($row['bookno']) && trim($row['bookno']) === $child_cr_bill) {
                                    $row['bookno'] = '';
                                }
                            }
                            $all_display_rows[] = $row;
                        }
                    } else {
                        $all_display_rows[] = $row;
                    }
                } elseif (!empty($all_sss_summaries) && !$is_kidney_click && $is_sss_parent_opd) {
                    if ($is_sss_transferred_visit) {
                        $vinfo = $all_sss_visits[$vn];
                        if ($vinfo['is_full_transfer']) {
                            continue;
                        } else {
                            $row['debit'] = isset($sss_bd_map[$vn]) ? floatval($sss_bd_map[$vn]['general_remain_amount']) : $vinfo['general_remain_amount'];
                            $row['sss_transferred_out'] = isset($sss_bd_map[$vn]) ? floatval($sss_bd_map[$vn]['item_amount']) : $vinfo['sss_amount'];
                            if (isset($sss_bd_map[$vn])) {
                                $row['sss_items'] = !empty($sss_bd_map[$vn]['items_data']) ? json_decode($sss_bd_map[$vn]['items_data'], true) : (isset($sss_map[$vn]['items']) ? $sss_map[$vn]['items'] : []);
                                $row['sss_types'] = !empty($sss_bd_map[$vn]['sss_type']) ? array_filter(array_map('trim', explode(',', $sss_bd_map[$vn]['sss_type']))) : (isset($sss_map[$vn]['sss_types']) ? $sss_map[$vn]['sss_types'] : ['SSS-Instrument']);
                            } else {
                                $row['sss_types'] = isset($sss_map[$vn]['sss_types']) ? $sss_map[$vn]['sss_types'] : ['SSS-Instrument'];
                                $row['sss_items'] = isset($sss_map[$vn]['items']) ? $sss_map[$vn]['items'] : [];
                            }

                            // หักเงินชดเชยที่โอนไปผังลูกออก
                            $sss_comp = isset($sss_bd_map[$vn]) ? cleanNum($sss_bd_map[$vn]['compensated']) : min(cleanNum($row['follow_money']), floatval($vinfo['sss_amount']));
                            $mother_comp = max(0, cleanNum($row['follow_money']) - $sss_comp);
                            $row['follow_money'] = $mother_comp;
                            $row['compensated'] = 0;

                            // ถ้าเลขใบเสร็จในตารางหลักตรงกับใบเสร็จของผังลูก และหนี้ผังแม่ยังไม่จบ ให้เคลียร์เพื่อรอตัดหนี้ผังแม่
                            $child_sss_bill = trim($sss_bd_map[$vn]['bill'] ?? ($vinfo['bill'] ?? ''));
                            $is_mother_debt_settled = ($mother_comp > 0 && ($row['debit'] - $mother_comp) <= 0.01);
                            if (!empty($child_sss_bill) && trim($row['bill']) === $child_sss_bill && !$is_mother_debt_settled) {
                                $row['bill'] = '';
                                $row['billdate'] = '';
                                if (isset($row['bookno']) && trim($row['bookno']) === $child_sss_bill) {
                                    $row['bookno'] = '';
                                }
                            }
                            $all_display_rows[] = $row;
                        }
                    } else {
                        $all_display_rows[] = $row;
                    }
                } else {
                    $all_display_rows[] = $row;
                }
            }

            // แสดงผลรายการ
            $i=0;$income=0;$incomediff=0;$debit=0;$total_comp=0;

            foreach ($all_display_rows as $row) {
                $i++;
                $vn = $row['vn'];
                $is_row_kidney = ($is_kidney_click || strpos($row["pttypename"], 'ฟอกไต') !== false || strpos($row["pttypename"], 'ไต') !== false);
                $row_color = $is_row_kidney ? 'style="color: #cd641f;"' : '';

                $is_pp_203_manual = (!$is_target_216 && !$is_target_309 && ($base_id === '1102050101.203' || ($row['accountcode'] ?? '') === '1102050101.203'));
                $is_pp_201_capitation = (!$is_target_216 && !$is_target_309 && ($base_id === '1102050101.201' || ($row['accountcode'] ?? '') === '1102050101.201'));
                if ($is_pp_201_capitation) {
                    $comp = 0.0;
                    $bill_no = '';
                    $bill_date = '';
                    $rep = '';
                } elseif ($is_pp_203_manual) {
                    $comp = cleanNum($row["follow_money"]);
                    $bill_no = (!empty($row["bill"]) && trim($row["bill"]) !== '-') ? format_debtor_bill_no($row["bill"]) : '';
                    $bill_date = (!empty($bill_no)) ? ($row["billdate"] ?? '') : '';
                    $rep = '';
                } else {
                    $comp_base = !empty($row["follow_money"]) ? cleanNum($row["follow_money"]) : cleanNum($row["compensated"]);
                    $comp = $comp_base + cleanNum($row["compensatedckd"]) + cleanNum($row["compensatedckd_ofc"]);

                    // จัดการข้อมูลเลขที่และวันที่ใบเสร็จ
                    $bill_no = '';
                    $bill_date = '';
                    if (!empty($row["bill"])) {
                        $bill_no = $row["bill"];
                        $bill_date = $row["billdate"] ?? '';
                    } elseif (!empty($row["mobile"])) {
                        if (strpos($row["mobile"], '-') !== false) {
                            list($b1, $bdate1) = explode('-', $row["mobile"], 2);
                            $bill_no = $b1;
                            $bill_date = $bdate1;
                        } else {
                            $bill_no = $row["mobile"];
                        }
                    }
                    $bill_no = format_debtor_bill_no($bill_no);

                    // จัดการ Rep.
                    $rep = '';
                    if (!empty($row["rep"])) {
                        $rep = $row["rep"];
                    } elseif (!empty($row["repckd"])) {
                        $rep = $row["repckd"];
                    } elseif (!empty($row["stm_doc"])) {
                        $rep = $row["stm_doc"];
                    }
                }

                // จัดการ CR / SSS Badges & Subgroups
                $cr_types = !empty($row['cr_types']) ? $row['cr_types'] : (isset($cr_map[$vn]['cr_types']) ? $cr_map[$vn]['cr_types'] : []);
                $cr_items = !empty($row['items']) ? $row['items'] : (isset($cr_map[$vn]['items']) ? $cr_map[$vn]['items'] : []);
                $sss_types = !empty($row['sss_types']) ? $row['sss_types'] : (isset($sss_map[$vn]['sss_types']) ? $sss_map[$vn]['sss_types'] : []);
                $sss_items = !empty($row['sss_items']) ? $row['sss_items'] : (isset($sss_map[$vn]['items']) ? $sss_map[$vn]['items'] : []);

                $all_types = array_unique(array_merge($cr_types, $sss_types));
                $cr_type_str = implode(',', $all_types);
                $cr_badge_html = '';

                if ($is_cr_acc_opd || $is_sss_acc_opd) {
                    $subgroup_stats['ALL']['count']++;
                    $subgroup_stats['ALL']['debit'] += cleanNum($row['debit']);
                    foreach ($all_types as $at) {
                        if (isset($subgroup_stats[$at])) {
                            $subgroup_stats[$at]['count']++;
                            $subgroup_stats[$at]['debit'] += cleanNum($row['debit']);
                        }
                    }
                }

                if ($is_cr_acc_opd && (!empty($cr_types) || !empty($row['cr_origin_acc']) || !empty($row['cr_transferred_out']))) {
                    $cr_amt_display = floatval(cleanNum($row['debit']));
                    $remain_debit_display = 0.0;
                    $original_debit_display = $cr_amt_display;
                    if (isset($cr_bd_map[$vn])) {
                        $cr_amt_display = floatval($cr_bd_map[$vn]['item_amount']);
                        $remain_debit_display = floatval($cr_bd_map[$vn]['general_remain_amount']);
                        $original_debit_display = $remain_debit_display + $cr_amt_display;
                    } elseif (!empty($row['cr_transferred_out']) && $row['cr_transferred_out'] > 0) {
                        $cr_amt_display = floatval($row['cr_transferred_out']);
                        $remain_debit_display = floatval(cleanNum($row['debit']));
                        $original_debit_display = $remain_debit_display + $cr_amt_display;
                    }

                    $cr_payload_data = [
                        'vn' => (string)$row['vn'],
                        'hn' => (string)($row['hn'] ?? ''),
                        'ptname' => (string)($row['ptname'] ?? ''),
                        'vstdate' => (string)($row['vstdate'] ?? ''),
                        'pttypename' => (string)($row['pttypename'] ?? ''),
                        'hospmain' => '',
                        'income' => floatval(cleanNum($row['income_original'] ?? ($row['income'] ?? $original_debit_display))),
                        'paid' => floatval(cleanNum($row['incomediff_original'] ?? ($row['incomediff'] ?? 0))),
                        'debit' => $original_debit_display,
                        'origin_acc' => (string)($row['cr_origin_acc'] ?? $row['accountcode']),
                        'target_acc' => '1102050101.216',
                        'cr_types' => $cr_types,
                        'cr_amount' => $cr_amt_display,
                        'remain_debit' => $remain_debit_display,
                        'items' => $cr_items
                    ];
                    $payload_json_str = htmlspecialchars(json_encode($cr_payload_data, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');

                    foreach ($cr_types as $ct) {
                        $cr_badge_html .= ' <span class="badge bg-label-primary font-monospace py-0 px-1 cr-item-badge-click" style="font-size:11px; cursor:pointer;" data-cr-payload="' . $payload_json_str . '" onclick="openCrPatientBreakdownModal(this)" title="คลิกดูรายการที่โอนมา / รายการ CR">' . htmlspecialchars($ct) . '</span>';
                    }

                    if (!empty($row['cr_origin_acc']) && $row['cr_origin_acc'] !== '1102050101.216') {
                        $orig_short = str_replace('1102050101.', '.', $row['cr_origin_acc']);
                        $cr_badge_html .= ' <span class="badge bg-label-info font-monospace py-0 px-1 cr-item-badge-click" style="font-size:10px; cursor:pointer;" data-cr-payload="' . $payload_json_str . '" onclick="openCrPatientBreakdownModal(this)" title="โอนมาจากผัง ' . htmlspecialchars($row['cr_origin_acc']) . '"><i class="bx bx-transfer-alt"></i> โอนจาก ' . htmlspecialchars($orig_short) . '</span>';
                    } elseif (!empty($row['cr_transferred_out']) && $row['cr_transferred_out'] > 0) {
                        $cr_badge_html .= ' <span class="badge bg-label-warning font-monospace py-0 px-1 cr-item-badge-click" style="font-size:10px; cursor:pointer;" data-cr-payload="' . $payload_json_str . '" onclick="openCrPatientBreakdownModal(this)" title="ตัดยอด CR ออกไปผัง .216 จำนวน ฿' . number_format($row['cr_transferred_out'], 2) . '"><i class="bx bx-cut"></i> ตัด CR -฿' . number_format($row['cr_transferred_out'], 2) . '</span>';
                    }
                }

                // จัดการ SSS Badges & Subgroups
                $sss_types = !empty($row['sss_types']) ? $row['sss_types'] : (isset($sss_map[$vn]['sss_types']) ? $sss_map[$vn]['sss_types'] : []);
                $sss_items = !empty($row['sss_items']) ? $row['sss_items'] : (isset($sss_map[$vn]['items']) ? $sss_map[$vn]['items'] : []);

                if ($is_sss_acc_opd && (!empty($sss_types) || !empty($row['sss_origin_acc']) || !empty($row['sss_transferred_out']))) {
                    $sss_amt_display = floatval(cleanNum($row['debit']));
                    $remain_debit_sss = 0.0;
                    $original_debit_sss = $sss_amt_display;
                    if (isset($sss_bd_map[$vn])) {
                        $sss_amt_display = floatval($sss_bd_map[$vn]['item_amount']);
                        $remain_debit_sss = floatval($sss_bd_map[$vn]['general_remain_amount']);
                        $original_debit_sss = $remain_debit_sss + $sss_amt_display;
                    } elseif (!empty($row['sss_transferred_out']) && $row['sss_transferred_out'] > 0) {
                        $sss_amt_display = floatval($row['sss_transferred_out']);
                        $remain_debit_sss = floatval(cleanNum($row['debit']));
                        $original_debit_sss = $remain_debit_sss + $sss_amt_display;
                    }

                    $sss_payload_data = [
                        'vn' => (string)$row['vn'],
                        'hn' => (string)($row['hn'] ?? ''),
                        'ptname' => (string)($row['ptname'] ?? ''),
                        'vstdate' => (string)($row['vstdate'] ?? ''),
                        'pttypename' => (string)($row['pttypename'] ?? ''),
                        'hospmain' => '',
                        'income' => floatval(cleanNum($row['income_original'] ?? ($row['income'] ?? $original_debit_sss))),
                        'paid' => floatval(cleanNum($row['incomediff_original'] ?? ($row['incomediff'] ?? 0))),
                        'debit' => $original_debit_sss,
                        'origin_acc' => (string)($row['sss_origin_acc'] ?? $row['accountcode']),
                        'target_acc' => '1102050101.309',
                        'sss_types' => $sss_types,
                        'sss_amount' => $sss_amt_display,
                        'remain_debit' => $remain_debit_sss,
                        'items' => $sss_items
                    ];
                    $sss_payload_json_str = htmlspecialchars(json_encode($sss_payload_data, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');

                    foreach ($sss_types as $st) {
                        $cr_badge_html .= ' <span class="badge bg-label-primary font-monospace py-0 px-1 sss-item-badge-click" style="font-size:11px; cursor:pointer;" data-sss-payload="' . $sss_payload_json_str . '" onclick="openSssPatientBreakdownModal(this)" title="คลิกดูรายการ Instrument ประกันสังคม">' . htmlspecialchars($st) . '</span>';
                    }

                    if (!empty($row['sss_origin_acc']) && $row['sss_origin_acc'] !== '1102050101.309') {
                        $orig_short = str_replace('1102050101.', '.', $row['sss_origin_acc']);
                        $cr_badge_html .= ' <span class="badge bg-label-info font-monospace py-0 px-1 sss-item-badge-click" style="font-size:10px; cursor:pointer;" data-sss-payload="' . $sss_payload_json_str . '" onclick="openSssPatientBreakdownModal(this)" title="โอนมาจากผัง ' . htmlspecialchars($row['sss_origin_acc']) . '"><i class="bx bx-transfer-alt"></i> โอนจาก ' . htmlspecialchars($orig_short) . '</span>';
                    } elseif (!empty($row['sss_transferred_out']) && $row['sss_transferred_out'] > 0) {
                        $cr_badge_html .= ' <span class="badge bg-label-warning font-monospace py-0 px-1 sss-item-badge-click" style="font-size:10px; cursor:pointer;" data-sss-payload="' . $sss_payload_json_str . '" onclick="openSssPatientBreakdownModal(this)" title="ตัดยอด Instrument ออกไปผัง .309 จำนวน ฿' . number_format($row['sss_transferred_out'], 2) . '"><i class="bx bx-cut"></i> ตัด Instrument -฿' . number_format($row['sss_transferred_out'], 2) . '</span>';
                    }
                }

                echo '<tr class="main-patient-row" data-cr-type="' . htmlspecialchars($cr_type_str) . '" '.$row_color.'>
                        <td style="text-align: center;">'.$i.'</td>
                        <td style="text-align: center;">'.$row["vn"].'</td>
                        <td style="text-align: center;">'.$row["hn"].'</td>
                        <td style="text-align: center;">'.$row["cid"].'</td>
                        <td>'.$row["ptname"].$cr_badge_html.'</td>
                        <td>'.$row["accountname"].'</td>
                        <td>'.$row["pttypename"].'</td>
                        <td style="text-align: center;">'.$row["vstdate"].'</td>
                        <td style="text-align: right;">'.formatMoney($row["income"], 2).'</td>
                        <td style="text-align: right;">'.formatMoney($row["incomediff"], 2).'</td>
                        <td style="text-align: right;">'.formatMoney($row["debit"], 2).'</td>
                        <td style="text-align: right;padding: 0px;" data-data1="'.$row["vn"].'">'.formatMoney($comp, 2).'</td>
                        <td style="text-align: center;padding: 0px;" data-data2="'.$row["vn"].'">'.$bill_no.'</td>
                        <td style="text-align: center;padding: 0px;" data-data3="'.$row["vn"].'">'.$bill_date.'</td>
                        <td style="text-align: center;padding: 0px;">'.$rep.'</td>
                      </tr>';

                $income += cleanNum($row["income"]);
                $incomediff += cleanNum($row["incomediff"]);
                $debit += cleanNum($row["debit"]);
                $total_comp += cleanNum($comp);
            }

            $percen = ($debit != 0) ? (($total_comp)/$debit)*100 : 0;
            echo '<tr class="spacer-row"><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>';
            echo '<tr class="summary-total-row" style="font-weight: bold;background-color: #13758b; color: #fff;">
                    <td style="text-align: center;" colspan="8">
                        รวม <span id="o0" style="display:none;">'.$i.'</span>
                        <span id="modal_report_title_data" style="display:none;" data-title="'.htmlspecialchars($modal_full_title, ENT_QUOTES, 'UTF-8').'"></span>
                    </td>
                    <td style="text-align: right;" id="o1">&nbsp;'.formatMoney($income, 2).'</td>
                    <td style="text-align: right;" id="o2">&nbsp;'.formatMoney($incomediff, 2).'</td>
                    <td style="text-align: right;" id="o3">&nbsp;'.formatMoney($debit, 2).'</td>
                    <td style="text-align: right;" id="o4">&nbsp;'.number_format($total_comp,2).' ('.formatMoney($percen, 2).')</td>
                    <td style="text-align: right;" id="o5">&nbsp;</td>
                    <td style="text-align: right;" id="o7">&nbsp;</td>
                    <td style="text-align: right;" id="o6"><input readonly type="text" id="typecc" name="typecc" value="OPD" readonly style="border: none;width: 40px;text-align: center;" /></td>
                  </tr>';

            // ส่ง JSON สรุปแท็บกลุ่มย่อย CR กลับไปยังหน้าบ้าน
            echo '<script id="cr_subgroup_summary_json" type="application/json">' . json_encode($subgroup_stats, JSON_UNESCAPED_UNICODE) . '</script>';

        } else {
             echo '<tr><td colspan="15" style="text-align:center;">ไม่พบรายชื่อลูกหนี้ที่ตรงกับเงื่อนไข<span id="modal_report_title_data" style="display:none;" data-title="'.htmlspecialchars($modal_full_title, ENT_QUOTES, 'UTF-8').'"></span></td></tr>';
        }
    }
}



// =========================================================================
// [แก้ไขสมบูรณ์ 100%] ฝั่งผู้ป่วยใน IPD รายตัวแยกแผนก (actionipdlistonlypp)
// รองรับระบบจำแนกกลุ่มย่อย CR, Badges, และการตัดโอนยอดข้ามผัง
// =========================================================================
if(isset($_POST['actionipdlistonlypp'])){

    $actionipdlistonlys = mysqli_real_escape_string($conn, $_POST['actionipdlistonlys']);
    $actionipdlistonly = mysqli_real_escape_string($conn, $_POST['actionipdlistonlypp']);
    $id = mysqli_real_escape_string($conn, $_POST['iid']);
    $selectTypeOptpp = isset($_POST['selectTypeOptpp']) && $_POST['selectTypeOptpp'] !== '' ? mysqli_real_escape_string($conn, $_POST['selectTypeOptpp']) : '00';

    $_SESSION['monthtxts'] = $actionipdlistonlys;
    $_SESSION['monthtxt'] = $actionipdlistonly;
    $_SESSION['iid'] = $id;

    $partss = explode('-', $actionipdlistonlys);
    $months = $partss[0];
    $years  = $partss[1];

    $parts = explode('-', $actionipdlistonly);
    $month = $parts[0];
    $year  = $parts[1];

    $date_start = sprintf('%s-%02d-01', $years, $months);
    $date_end_first = sprintf('%s-%02d-01', $year, $month);
    $last_day   = date('t', strtotime($date_end_first));
    $date_end   = sprintf('%s-%02d-%s', $year, $month, $last_day);

    $next_day = date('Y-m-d', strtotime($date_end . ' +1 day'));

    // 1. ดึง AN List ตามเงื่อนไข $selectTypeOptpp
    $an_list = [];
    $sql_get_an = '';
    $connection_for_an = null;

    if ($selectTypeOptpp == '01') {
        $sql_get_an = "SELECT o.an FROM dental_care d JOIN ovst o ON o.vn = d.vn WHERE d.entry_datetime >= '$date_start 00:00:00' AND d.entry_datetime < '$next_day 00:00:00' AND o.an IS NOT NULL AND o.an != ''";
        $connection_for_an = $conn2;
    } elseif ($selectTypeOptpp == '02') {
        $sql_get_an = "SELECT an FROM physic_main_ipd WHERE vstdate BETWEEN '$date_start' AND '$date_end' AND an IS NOT NULL AND an != ''";
        $connection_for_an = $conn2;
    } elseif ($selectTypeOptpp == '03') {
        $sql_get_an = "SELECT an FROM health_med_service WHERE service_date BETWEEN '$date_start' AND '$date_end' AND an IS NOT NULL AND an != ''";
        $connection_for_an = $conn2;
    }

    if (!empty($sql_get_an) && $connection_for_an) {
        $result_an = mysqli_query($connection_for_an, $sql_get_an);
        if ($result_an) {
            while ($row_an = mysqli_fetch_assoc($result_an)) {
                if (isset($row_an['cid'])) $row_an['cid'] = decrypt_data($row_an['cid']);
                if (isset($row_an['tel'])) $row_an['tel'] = decrypt_data($row_an['tel']);
                $an_list[] = mysqli_real_escape_string($conn, $row_an['an']);
            }
        }
    }

    if ($selectTypeOptpp != '00' && empty($an_list)) {
        echo '<tr><td colspan="15" style="text-align:center;">ไม่พบข้อมูลบริการ (IPD) ตามประเภทที่เลือกในเดือนนี้</td></tr>';
        return;
    }

    $cr_config_ipd = get_active_cr_config($conn);
    $auto_split_ipd = is_cr_auto_split_enabled($cr_config_ipd, 'IPD');
    $my_hospcode = isset($configData['hospcode']) ? $configData['hospcode'] : '';
    $an_filter_arg = ($selectTypeOptpp == '00') ? null : $an_list;

    // 2. รวบรวมข้อมูลสรุปการโอนยอด CR และ Visits (IPD) (กรองตาม $an_filter_arg)
    $all_cr_summaries_ipd = [];
    $all_cr_visits_ipd = [];
    $all_queried_months_ipd = [];

    $cur_time = strtotime($date_start);
    $end_time = strtotime($date_end);
    while ($cur_time <= $end_time) {
        $cur_m = intval(date('n', $cur_time));
        $cur_y = intval(date('Y', $cur_time));
        $m_txt = $cur_m . '-' . $cur_y;
        $all_queried_months_ipd[] = $m_txt;
        if (is_cr_effective_for_month($cr_config_ipd, $m_txt) && $auto_split_ipd) {
            $s = get_cr_splitting_summary_for_month($conn, $conn2, $m_txt, 'IPD', $cr_config_ipd, $my_hospcode, $an_filter_arg);
            if ($s && !empty($s['cr_visits'])) {
                $all_cr_summaries_ipd[$m_txt] = $s;
                foreach ($s['cr_visits'] as $an => $vinfo) {
                    $all_cr_visits_ipd[$an] = $vinfo;
                }
            }
        }
        $cur_time = strtotime('+1 month', $cur_time);
    }

    // 2.1 รวบรวมข้อมูลสรุปการโอนยอด SSS Instrument สำหรับ IPD (กรองตาม $an_filter_arg)
    $sss_config_ipd = get_active_sss_config($conn);
    $auto_split_sss_ipd = is_sss_auto_split_enabled($sss_config_ipd, 'IPD');
    $all_sss_summaries_ipd = [];
    $all_sss_visits_ipd = [];

    $cur_time_sss_ipd = strtotime($date_start);
    while ($cur_time_sss_ipd <= $end_time) {
        $cur_m = intval(date('n', $cur_time_sss_ipd));
        $cur_y = intval(date('Y', $cur_time_sss_ipd));
        $m_txt = $cur_m . '-' . $cur_y;
        if (is_sss_effective_for_month($sss_config_ipd, $m_txt) && $auto_split_sss_ipd) {
            $s_sss_ipd = get_sss_splitting_summary_for_month($conn, $conn2, $m_txt, 'IPD', $sss_config_ipd, $my_hospcode, $an_filter_arg);
            if ($s_sss_ipd && !empty($s_sss_ipd['sss_visits'])) {
                $all_sss_summaries_ipd[$m_txt] = $s_sss_ipd;
                foreach ($s_sss_ipd['sss_visits'] as $an => $vinfo) {
                    $all_sss_visits_ipd[$an] = $vinfo;
                }
            }
        }
        $cur_time_sss_ipd = strtotime('+1 month', $cur_time_sss_ipd);
    }

    // 3. สร้าง SQL Query หลัก
    $an_filter_sql = '';
    if ($selectTypeOptpp != '00' && !empty($an_list)) {
        $an_in_clause = "'" . implode("','", $an_list) . "'";
        $an_filter_sql = " AND o.an IN ($an_in_clause) ";
    }
    $should_run_query = true;

    $is_kidney_click = (strpos($id, '_KIDNEY') !== false);
    $is_target_217 = ($id === '1102050101.217');
    $is_target_310 = ($id === '1102050101.310');
    $is_sss_parent_ipd = in_array($id, ['1102050101.302', '1102050101.304', '1102050101.308']);

    if ($is_kidney_click) {
        $base_account = str_replace('_KIDNEY', '', $id);
        $kidney_condition = "AND o.accountcode = '$base_account' AND (o.pttypename LIKE '%ฟอกไต%' OR o.pttypename LIKE '%ไต%')";
    } else {
        if ($is_target_217 && !empty($all_cr_summaries_ipd)) {
            $transfer_ans = array_keys($all_cr_visits_ipd);
            $transfer_ans_quoted = !empty($transfer_ans) ? "'" . implode("','", array_map(function($v) use ($conn) { return mysqli_real_escape_string($conn, $v); }, $transfer_ans)) . "'" : "''";
            $kidney_condition = "AND ((o.accountcode = '1102050101.217') OR (o.an IN ($transfer_ans_quoted))) AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%')";
        } elseif ($is_target_310 && !empty($all_sss_summaries_ipd)) {
            $transfer_sss_ans = array_keys($all_sss_visits_ipd);
            $transfer_sss_ans_quoted = !empty($transfer_sss_ans) ? "'" . implode("','", array_map(function($v) use ($conn) { return mysqli_real_escape_string($conn, $v); }, $transfer_sss_ans)) . "'" : "''";
            $kidney_condition = "AND ((o.accountcode = '1102050101.310') OR (o.an IN ($transfer_sss_ans_quoted))) AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%')";
        } else {
            $kidney_condition = "AND o.accountcode = '$id' AND (o.pttypename NOT LIKE '%ฟอกไต%' AND o.pttypename NOT LIKE '%ไต%')";
        }
    }

    // ดึงข้อมูลชื่อผังบัญชี / สิทธิการเงิน สำหรับแสดงที่หัวตาราง Modal IPD (เงินชดเชย IPD)
    $title_acc_name = '';
    $title_acc_code = $id;

    if ($is_target_217 || strpos($id, '1102050101.217') !== false) {
        $title_acc_code = '1102050101.217';
        $title_acc_name = 'ลูกหนี้ค่ารักษา UC - IP  บริการเฉพาะ (CR)';
    } elseif ($is_target_310 || strpos($id, '1102050101.310') !== false) {
        $title_acc_code = '1102050101.310';
        $title_acc_name = 'ลูกหนี้ค่ารักษาประกันสังคม - ค่าใช้จ่ายสูง IP';
    } else {
        $base_code = strpos($id, '_') !== false ? explode('_', $id)[0] : $id;
        $account_info_q = mysqli_query($conn, "SELECT accountcode, accountname FROM imr_tb_debtor_rights_ipd WHERE accountcode = '$base_code' LIMIT 1");
        if ($account_info_q && $acc_row = mysqli_fetch_assoc($account_info_q)) {
            $title_acc_name = $acc_row['accountname'];
            $title_acc_code = $acc_row['accountcode'];
        }
    }

    $title_suffix = '';
    if (!empty($title_acc_name)) {
        $title_suffix = " ($title_acc_name รหัส $title_acc_code)";
    } elseif (!empty($title_acc_code)) {
        $title_suffix = " (รหัส $title_acc_code)";
    }

    $modal_full_title = '📑 รายงานสรุปลูกหนี้รายตัว ตามสิทธิการเงิน' . $title_suffix;

    if ($should_run_query) {
        $sql = "SELECT
                o.an, o.hn, o.cid, o.ptname, o.dchdate,
                (o.income) as income, (o.income - COALESCE(o.original_debit, o.debit)) as incomediff, (o.debit) as debit,
                o.follow_money, o.bill, o.billdate, o.mobile,
                o.pttype_eclaim_name, o.accountname, o.accountcode, o.pttypename,
                SUM(IFNULL(stm.compensated, 0)) as compensated, 
                MAX(stm.rep) as rep,
                SUM(IFNULL(dckd.compensated, 0)) as compensatedckd, 
                MAX(dckd.rep) as repckd,
                SUM(IFNULL(ckd_ofc.amount, 0)) as compensatedckd_ofc, 
                MAX(ckd_ofc.stm_doc) as stm_doc
                FROM imr_tb_debtor_rights_ipd o
                LEFT JOIN imr_tb_check_invoice stm on stm.vn=o.an
                LEFT JOIN imr_tb_seamless_dckd dckd on dckd.vn=o.an
                LEFT JOIN imr_tb_seamless_dckd_ofc ckd_ofc on ckd_ofc.vn=o.an
                WHERE STR_TO_DATE(CONCAT('01-', o.monthtxt), '%d-%m-%Y') BETWEEN '$date_start' AND '$date_end'
                $kidney_condition $an_filter_sql
                GROUP BY o.an, o.hn, o.cid, o.ptname, o.dchdate, o.income, o.original_debit, o.debit, o.follow_money, o.bill, o.billdate, o.mobile, o.pttype_eclaim_name, o.accountname, o.accountcode, o.pttypename";

        $result = mysqli_query($conn, $sql);

        if ($result && mysqli_num_rows($result) > 0) {
            $raw_rows = [];
            $ans_to_detect = [];

            while ($r = mysqli_fetch_assoc($result)) {
                if (isset($r['cid'])) $r['cid'] = decrypt_data($r['cid']);
                if (isset($r['tel'])) $r['tel'] = decrypt_data($r['tel']);
                $raw_rows[] = $r;
                $ans_to_detect[] = $r['an'];
            }

            $pp_m_ipd = !empty($all_queried_months_ipd) ? $all_queried_months_ipd : ((!empty($date_start)) ? date('n-Y', strtotime($date_start)) : null);

            // จำแนกประเภทกลุ่มย่อย CR (IPD)
            $cr_map_ipd = [];
            if (!empty($ans_to_detect) && $conn2) {
                $cr_map_ipd = detect_cr_types_for_visit_list($conn2, $ans_to_detect, 'IPD', $cr_config_ipd, $my_hospcode, $pp_m_ipd);
            }

            // จำแนกประเภทกลุ่มย่อย SSS (IPD)
            $sss_map_ipd = [];
            if (!empty($ans_to_detect) && $conn2) {
                $sss_map_ipd = detect_sss_types_for_visit_list($conn2, $ans_to_detect, 'IPD', $sss_config_ipd, $my_hospcode, $pp_m_ipd);
            }

            // เตรียมโครงสร้าง Subgroup Stats สำหรับ Dynamic Tabs (IPD รองรับ CR และ SSS)
            $base_id = explode('_', $id)[0];
            $is_cr_effective_ipd = !empty($all_cr_summaries_ipd);
            $is_sss_effective_ipd = !empty($all_sss_summaries_ipd);
            $is_cr_acc_ipd = $is_cr_effective_ipd && $auto_split_ipd && !$is_kidney_click && (
                $is_target_217 ||
                ($base_id === '1102050101.202' && is_cr_parent_account_enabled($cr_config_ipd, $base_id))
            );
            $is_sss_acc_ipd = $is_sss_effective_ipd && $auto_split_sss_ipd && !$is_kidney_click && (
                $is_target_310 ||
                (in_array($base_id, ['1102050101.302', '1102050101.304', '1102050101.308']) && is_sss_parent_account_enabled($sss_config_ipd, $base_id))
            );

            $subgroup_stats = [];

            if ($is_sss_acc_ipd) {
                $subgroup_stats['ALL'] = [
                    'id' => 'ALL',
                    'title' => 'ทั้งหมด (All SSS)',
                    'short_name' => 'ทั้งหมด',
                    'count' => 0,
                    'debit' => 0.0
                ];
                $sg_source_ipd = isset($sss_config_ipd['subgroups_ipd']) ? $sss_config_ipd['subgroups_ipd'] : [];
                if (!empty($sg_source_ipd)) {
                    foreach ($sg_source_ipd as $sg_id => $sg) {
                        if (!is_sss_subgroup_enabled($sss_config_ipd, $sg_id, 'IPD', $pp_m_ipd)) continue;
                        $subgroup_stats[$sg_id] = [
                            'id' => $sg_id,
                            'title' => $sg['title'] ?? $sg_id,
                            'short_name' => $sg['short_name'] ?? $sg_id,
                            'count' => 0,
                            'debit' => 0.0
                        ];
                    }
                }
            } elseif ($is_cr_acc_ipd) {
                $subgroup_stats['ALL'] = [
                    'id' => 'ALL',
                    'title' => 'ทั้งหมด (All CR)',
                    'short_name' => 'ทั้งหมด',
                    'count' => 0,
                    'debit' => 0.0
                ];
                $sg_source_ipd = isset($cr_config_ipd['subgroups_ipd']) ? $cr_config_ipd['subgroups_ipd'] : [];
                if (!empty($sg_source_ipd)) {
                    foreach ($sg_source_ipd as $sg_id => $sg) {
                        if (!is_cr_subgroup_enabled($cr_config_ipd, $sg_id, 'IPD', $pp_m_ipd)) continue;
                        $subgroup_stats[$sg_id] = [
                            'id' => $sg_id,
                            'title' => $sg['title'] ?? $sg_id,
                            'short_name' => $sg['short_name'] ?? $sg_id,
                            'count' => 0,
                            'debit' => 0.0
                        ];
                    }
                }
            }

            $cr_bd_map_i = [];
            $sss_bd_map_i = [];
            if (!empty($ans_to_detect)) {
                $safe_det_ans = "'" . implode("','", array_map(function($v) use ($conn) { return mysqli_real_escape_string($conn, $v); }, $ans_to_detect)) . "'";
                $q_cr_bd_i = mysqli_query($conn, "SELECT vn, item_amount, general_remain_amount, cr_type, items_data, compensated, bill, billdate, settle_status FROM imr_tb_debtor_cr_breakdown WHERE visit_type = 'IPD' AND vn IN ($safe_det_ans) ORDER BY CASE WHEN bill IS NOT NULL AND TRIM(bill) != '' AND TRIM(bill) != '-' THEN 1 ELSE 2 END ASC, CASE WHEN compensated IS NOT NULL AND compensated > 0 THEN 1 ELSE 2 END ASC, id DESC");
                if ($q_cr_bd_i) {
                    while ($bd = mysqli_fetch_assoc($q_cr_bd_i)) {
                        $v = $bd['vn'];
                        if (!isset($cr_bd_map_i[$v]) || (!empty($bd['bill']) && empty($cr_bd_map_i[$v]['bill']))) {
                            $cr_bd_map_i[$v] = $bd;
                        }
                    }
                }
                $q_sss_bd_i = mysqli_query($conn, "SELECT vn, item_amount, general_remain_amount, sss_type, items_data, compensated, bill, billdate, settle_status FROM imr_tb_debtor_sss_breakdown WHERE visit_type = 'IPD' AND vn IN ($safe_det_ans) ORDER BY CASE WHEN bill IS NOT NULL AND TRIM(bill) != '' AND TRIM(bill) != '-' THEN 1 ELSE 2 END ASC, CASE WHEN compensated IS NOT NULL AND compensated > 0 THEN 1 ELSE 2 END ASC, id DESC");
                if ($q_sss_bd_i) {
                    while ($bd = mysqli_fetch_assoc($q_sss_bd_i)) {
                        $v = $bd['vn'];
                        if (!isset($sss_bd_map_i[$v]) || (!empty($bd['bill']) && empty($sss_bd_map_i[$v]['bill']))) {
                            $sss_bd_map_i[$v] = $bd;
                        }
                    }
                }

                // ดึงใบเสร็จและเงินชดเชยจาก imr_tb_check_invoice เป็น fallback สำหรับผังลูก .217 และ .310
                $cr_stm_map_i = [];
                $q_cr_stm_pp = mysqli_query($conn, "SELECT vn, bill, billdate, compensated FROM imr_tb_check_invoice WHERE accountcode = '1102050101.217' AND vn IN ($safe_det_ans) AND bill IS NOT NULL AND TRIM(bill) != '' AND TRIM(bill) != '-' AND TRIM(bill) != '0000/0000' ORDER BY id DESC");
                if ($q_cr_stm_pp) {
                    while ($st = mysqli_fetch_assoc($q_cr_stm_pp)) {
                        $v = $st['vn'];
                        if (!isset($cr_stm_map_i[$v])) {
                            $cr_stm_map_i[$v] = $st;
                        }
                    }
                }
                $sss_stm_map_i = [];
                $q_sss_stm_pp = mysqli_query($conn, "SELECT vn, bill, billdate, compensated FROM imr_tb_check_invoice WHERE accountcode = '1102050101.310' AND vn IN ($safe_det_ans) AND bill IS NOT NULL AND TRIM(bill) != '' AND TRIM(bill) != '-' AND TRIM(bill) != '0000/0000' ORDER BY id DESC");
                if ($q_sss_stm_pp) {
                    while ($st = mysqli_fetch_assoc($q_sss_stm_pp)) {
                        $v = $st['vn'];
                        if (!isset($sss_stm_map_i[$v])) {
                            $sss_stm_map_i[$v] = $st;
                        }
                    }
                }
            }

            $all_display_rows = [];

            foreach ($raw_rows as $row) {
                $an = $row['an'];
                $row['income_original'] = floatval(cleanNum($row['income']));
                $row['incomediff_original'] = floatval(cleanNum($row['incomediff']));
                $is_transferred_visit = isset($all_cr_visits_ipd[$an]);
                $is_sss_transferred_visit = isset($all_sss_visits_ipd[$an]);

                if ($is_target_217 && !empty($all_cr_summaries_ipd)) {
                    if ($is_transferred_visit) {
                        $vinfo = $all_cr_visits_ipd[$an];
                        $row['debit'] = isset($cr_bd_map_i[$an]) ? floatval($cr_bd_map_i[$an]['item_amount']) : $vinfo['cr_amount'];
                        $row['income'] = $row['debit'];
                        $row['incomediff'] = 0.0;
                        $row['cr_origin_acc'] = $vinfo['origin_accountcode'] ?? ($vinfo['origin_account'] ?? '1102050101.202');
                        if (isset($cr_bd_map_i[$an])) {
                            $row['items'] = !empty($cr_bd_map_i[$an]['items_data']) ? json_decode($cr_bd_map_i[$an]['items_data'], true) : (isset($cr_map_ipd[$an]['items']) ? $cr_map_ipd[$an]['items'] : []);
                            $row['cr_types'] = !empty($cr_bd_map_i[$an]['cr_type']) ? array_filter(array_map('trim', explode(',', $cr_bd_map_i[$an]['cr_type']))) : (isset($cr_map_ipd[$an]['cr_types']) ? $cr_map_ipd[$an]['cr_types'] : []);
                            $row['follow_money'] = cleanNum($cr_bd_map_i[$an]['compensated']);
                            $row['compensated'] = cleanNum($cr_bd_map_i[$an]['compensated']);
                            $row['bill'] = $cr_bd_map_i[$an]['bill'];
                            $row['billdate'] = $cr_bd_map_i[$an]['billdate'];
                            $row['mobile'] = $cr_bd_map_i[$an]['bill'];
                        } else {
                            $row['cr_types'] = isset($cr_map_ipd[$an]['cr_types']) ? $cr_map_ipd[$an]['cr_types'] : [];
                            $row['items'] = isset($cr_map_ipd[$an]['items']) ? $cr_map_ipd[$an]['items'] : [];
                            // เคสโอนเข้าผังลูก (1102050101.217): ต้องตัดฝั่งแม่ก่อนเสมอ ฝั่งลูกจะมี STM มาตัดอีกที
                            $row['follow_money'] = 0.0;
                            $row['compensated'] = 0.0;
                            $row['bill'] = '';
                            $row['billdate'] = '';
                            $row['bookno'] = '';
                            $row['mobile'] = '';
                        }
                        // Fallback check from imr_tb_check_invoice for .217 if bill is empty
                        if ((empty($row['bill']) || $row['bill'] === '-') && isset($cr_stm_map_i[$an])) {
                            $row['bill'] = $cr_stm_map_i[$an]['bill'];
                            $row['billdate'] = $cr_stm_map_i[$an]['billdate'];
                            $row['mobile'] = $cr_stm_map_i[$an]['bill'];
                            if (empty($row['follow_money']) && !empty($cr_stm_map_i[$an]['compensated'])) {
                                $row['follow_money'] = cleanNum($cr_stm_map_i[$an]['compensated']);
                                $row['compensated'] = $row['follow_money'];
                            }
                        }
                    } else {
                        $row['cr_origin_acc'] = '1102050101.217';
                        if (isset($cr_bd_map_i[$an])) {
                            $row['items'] = !empty($cr_bd_map_i[$an]['items_data']) ? json_decode($cr_bd_map_i[$an]['items_data'], true) : (isset($cr_map_ipd[$an]['items']) ? $cr_map_ipd[$an]['items'] : []);
                            $row['cr_types'] = !empty($cr_bd_map_i[$an]['cr_type']) ? array_filter(array_map('trim', explode(',', $cr_bd_map_i[$an]['cr_type']))) : (isset($cr_map_ipd[$an]['cr_types']) ? $cr_map_ipd[$an]['cr_types'] : []);
                            $row['follow_money'] = cleanNum($cr_bd_map_i[$an]['compensated']);
                            $row['compensated'] = cleanNum($cr_bd_map_i[$an]['compensated']);
                            $row['bill'] = $cr_bd_map_i[$an]['bill'];
                            $row['billdate'] = $cr_bd_map_i[$an]['billdate'];
                        } else {
                            $row['cr_types'] = isset($cr_map_ipd[$an]['cr_types']) ? $cr_map_ipd[$an]['cr_types'] : [];
                            $row['items'] = isset($cr_map_ipd[$an]['items']) ? $cr_map_ipd[$an]['items'] : [];
                        }
                        // Fallback check from imr_tb_check_invoice for .217 if bill is empty
                        if ((empty($row['bill']) || $row['bill'] === '-') && isset($cr_stm_map_i[$an])) {
                            $row['bill'] = $cr_stm_map_i[$an]['bill'];
                            $row['billdate'] = $cr_stm_map_i[$an]['billdate'];
                            $row['mobile'] = $cr_stm_map_i[$an]['bill'];
                            if (empty($row['follow_money']) && !empty($cr_stm_map_i[$an]['compensated'])) {
                                $row['follow_money'] = cleanNum($cr_stm_map_i[$an]['compensated']);
                                $row['compensated'] = $row['follow_money'];
                            }
                        }
                    }
                    $all_display_rows[] = $row;

                } elseif ($is_target_310 && !empty($all_sss_summaries_ipd)) {
                    if ($is_sss_transferred_visit) {
                        $vinfo = $all_sss_visits_ipd[$an];
                        $row['debit'] = isset($sss_bd_map_i[$an]) ? floatval($sss_bd_map_i[$an]['item_amount']) : $vinfo['sss_amount'];
                        $row['income'] = $row['debit'];
                        $row['incomediff'] = 0.0;
                        $row['sss_origin_acc'] = $vinfo['origin_accountcode'] ?? '1102050101.302';
                        if (isset($sss_bd_map_i[$an])) {
                            $row['sss_items'] = !empty($sss_bd_map_i[$an]['items_data']) ? json_decode($sss_bd_map_i[$an]['items_data'], true) : (isset($sss_map_ipd[$an]['items']) ? $sss_map_ipd[$an]['items'] : []);
                            $row['sss_types'] = !empty($sss_bd_map_i[$an]['sss_type']) ? array_filter(array_map('trim', explode(',', $sss_bd_map_i[$an]['sss_type']))) : (isset($sss_map_ipd[$an]['sss_types']) ? $sss_map_ipd[$an]['sss_types'] : ['SSS-Instrument']);
                            $row['follow_money'] = cleanNum($sss_bd_map_i[$an]['compensated']);
                            $row['compensated'] = cleanNum($sss_bd_map_i[$an]['compensated']);
                            $row['bill'] = $sss_bd_map_i[$an]['bill'];
                            $row['billdate'] = $sss_bd_map_i[$an]['billdate'];
                        } else {
                            $row['sss_types'] = isset($sss_map_ipd[$an]['sss_types']) ? $sss_map_ipd[$an]['sss_types'] : ['SSS-Instrument'];
                            $row['sss_items'] = isset($sss_map_ipd[$an]['items']) ? $sss_map_ipd[$an]['items'] : [];
                            $row['follow_money'] = min(cleanNum($row['follow_money'] ?? 0), floatval($vinfo['sss_amount']));
                            $row['compensated'] = $row['follow_money'];
                        }
                        // Fallback check from imr_tb_check_invoice for .310 if bill is empty
                        if ((empty($row['bill']) || $row['bill'] === '-') && isset($sss_stm_map_i[$an])) {
                            $row['bill'] = $sss_stm_map_i[$an]['bill'];
                            $row['billdate'] = $sss_stm_map_i[$an]['billdate'];
                            $row['mobile'] = $sss_stm_map_i[$an]['bill'];
                            if (empty($row['follow_money']) && !empty($sss_stm_map_i[$an]['compensated'])) {
                                $row['follow_money'] = cleanNum($sss_stm_map_i[$an]['compensated']);
                                $row['compensated'] = $row['follow_money'];
                            }
                        }
                    } else {
                        $row['sss_origin_acc'] = '1102050101.310';
                        if (isset($sss_bd_map_i[$an])) {
                            $row['sss_items'] = !empty($sss_bd_map_i[$an]['items_data']) ? json_decode($sss_bd_map_i[$an]['items_data'], true) : (isset($sss_map_ipd[$an]['items']) ? $sss_map_ipd[$an]['items'] : []);
                            $row['sss_types'] = !empty($sss_bd_map_i[$an]['sss_type']) ? array_filter(array_map('trim', explode(',', $sss_bd_map_i[$an]['sss_type']))) : (isset($sss_map_ipd[$an]['sss_types']) ? $sss_map_ipd[$an]['sss_types'] : ['SSS-Instrument']);
                            $row['follow_money'] = cleanNum($sss_bd_map_i[$an]['compensated']);
                            $row['compensated'] = cleanNum($sss_bd_map_i[$an]['compensated']);
                            $row['bill'] = $sss_bd_map_i[$an]['bill'];
                            $row['billdate'] = $sss_bd_map_i[$an]['billdate'];
                        } else {
                            $row['sss_types'] = isset($sss_map_ipd[$an]['sss_types']) ? $sss_map_ipd[$an]['sss_types'] : ['SSS-Instrument'];
                            $row['sss_items'] = isset($sss_map_ipd[$an]['items']) ? $sss_map_ipd[$an]['items'] : [];
                        }
                        // Fallback check from imr_tb_check_invoice for .310 if bill is empty
                        if ((empty($row['bill']) || $row['bill'] === '-') && isset($sss_stm_map_i[$an])) {
                            $row['bill'] = $sss_stm_map_i[$an]['bill'];
                            $row['billdate'] = $sss_stm_map_i[$an]['billdate'];
                            $row['mobile'] = $sss_stm_map_i[$an]['bill'];
                            if (empty($row['follow_money']) && !empty($sss_stm_map_i[$an]['compensated'])) {
                                $row['follow_money'] = cleanNum($sss_stm_map_i[$an]['compensated']);
                                $row['compensated'] = $row['follow_money'];
                            }
                        }
                    }
                    $all_display_rows[] = $row;

                } elseif (!empty($all_cr_summaries_ipd) && !$is_kidney_click && $id === '1102050101.202') {
                    if ($is_transferred_visit) {
                        $vinfo = $all_cr_visits_ipd[$an];
                        if ($vinfo['is_full_transfer']) {
                            continue;
                        } else {
                            $row['debit'] = isset($cr_bd_map_i[$an]) ? floatval($cr_bd_map_i[$an]['general_remain_amount']) : $vinfo['general_remain_amount'];
                            $row['cr_transferred_out'] = isset($cr_bd_map_i[$an]) ? floatval($cr_bd_map_i[$an]['item_amount']) : $vinfo['cr_amount'];
                            if (isset($cr_bd_map_i[$an])) {
                                $row['items'] = !empty($cr_bd_map_i[$an]['items_data']) ? json_decode($cr_bd_map_i[$an]['items_data'], true) : (isset($cr_map_ipd[$an]['items']) ? $cr_map_ipd[$an]['items'] : []);
                                $row['cr_types'] = !empty($cr_bd_map_i[$an]['cr_type']) ? array_filter(array_map('trim', explode(',', $cr_bd_map_i[$an]['cr_type']))) : (isset($cr_map_ipd[$an]['cr_types']) ? $cr_map_ipd[$an]['cr_types'] : []);
                            } else {
                                $row['cr_types'] = isset($cr_map_ipd[$an]['cr_types']) ? $cr_map_ipd[$an]['cr_types'] : [];
                                $row['items'] = isset($cr_map_ipd[$an]['items']) ? $cr_map_ipd[$an]['items'] : [];
                            }

                            // หักเงินชดเชยที่โอนไปผังลูกออก
                            $cr_comp = isset($cr_bd_map_i[$an]) ? cleanNum($cr_bd_map_i[$an]['compensated']) : (floatval($vinfo['cr_compensated'] ?? 0));
                            $mother_comp = max(0, cleanNum($row['compensated'] ?? $row['follow_money']) - $cr_comp);
                            $row['follow_money'] = $mother_comp;
                            $row['compensated'] = $mother_comp;

                            // ถ้าเลขใบเสร็จในตารางหลักตรงกับใบเสร็จของผังลูก และหนี้ผังแม่ยังไม่จบ ให้เคลียร์เพื่อรอตัดหนี้ผังแม่
                            $child_cr_bill = trim($cr_bd_map_i[$an]['bill'] ?? ($vinfo['bill'] ?? ''));
                            $is_mother_debt_settled = ($mother_comp > 0 && ($row['debit'] - $mother_comp) <= 0.01);
                            if (!empty($child_cr_bill) && trim($row['bill']) === $child_cr_bill && !$is_mother_debt_settled) {
                                $row['bill'] = '';
                                $row['billdate'] = '';
                                if (isset($row['bookno']) && trim($row['bookno']) === $child_cr_bill) {
                                    $row['bookno'] = '';
                                }
                            }
                            $all_display_rows[] = $row;
                        }
                    } else {
                        $all_display_rows[] = $row;
                    }
                } elseif (!empty($all_sss_summaries_ipd) && !$is_kidney_click && $is_sss_parent_ipd) {
                    if ($is_sss_transferred_visit) {
                        $vinfo = $all_sss_visits_ipd[$an];
                        if ($vinfo['is_full_transfer']) {
                            continue;
                        } else {
                            $row['debit'] = isset($sss_bd_map_i[$an]) ? floatval($sss_bd_map_i[$an]['general_remain_amount']) : $vinfo['general_remain_amount'];
                            $row['sss_transferred_out'] = isset($sss_bd_map_i[$an]) ? floatval($sss_bd_map_i[$an]['item_amount']) : $vinfo['sss_amount'];
                            if (isset($sss_bd_map_i[$an])) {
                                $row['sss_items'] = !empty($sss_bd_map_i[$an]['items_data']) ? json_decode($sss_bd_map_i[$an]['items_data'], true) : (isset($sss_map_ipd[$an]['items']) ? $sss_map_ipd[$an]['items'] : []);
                                $row['sss_types'] = !empty($sss_bd_map_i[$an]['sss_type']) ? array_filter(array_map('trim', explode(',', $sss_bd_map_i[$an]['sss_type']))) : (isset($sss_map_ipd[$an]['sss_types']) ? $sss_map_ipd[$an]['sss_types'] : ['SSS-Instrument']);
                            } else {
                                $row['sss_types'] = isset($sss_map_ipd[$an]['sss_types']) ? $sss_map_ipd[$an]['sss_types'] : ['SSS-Instrument'];
                                $row['sss_items'] = isset($sss_map_ipd[$an]['items']) ? $sss_map_ipd[$an]['items'] : [];
                            }

                            // หักเงินชดเชยที่โอนไปผังลูกออก
                            $sss_comp = isset($sss_bd_map_i[$an]) ? cleanNum($sss_bd_map_i[$an]['compensated']) : min(cleanNum($row['compensated'] ?? $row['follow_money']), floatval($vinfo['sss_amount']));
                            $mother_comp = max(0, cleanNum($row['compensated'] ?? $row['follow_money']) - $sss_comp);
                            $row['follow_money'] = $mother_comp;
                            $row['compensated'] = $mother_comp;

                            // ถ้าเลขใบเสร็จในตารางหลักตรงกับใบเสร็จของผังลูก และหนี้ผังแม่ยังไม่จบ ให้เคลียร์เพื่อรอตัดหนี้ผังแม่
                            $child_sss_bill = trim($sss_bd_map_i[$an]['bill'] ?? ($vinfo['bill'] ?? ''));
                            $is_mother_debt_settled = ($mother_comp > 0 && ($row['debit'] - $mother_comp) <= 0.01);
                            if (!empty($child_sss_bill) && trim($row['bill']) === $child_sss_bill && !$is_mother_debt_settled) {
                                $row['bill'] = '';
                                $row['billdate'] = '';
                                if (isset($row['bookno']) && trim($row['bookno']) === $child_sss_bill) {
                                    $row['bookno'] = '';
                                }
                            }
                            $all_display_rows[] = $row;
                        }
                    } else {
                        $all_display_rows[] = $row;
                    }
                } else {
                    $all_display_rows[] = $row;
                }
            }

            // แสดงผลรายการ IPD
            $i=0;$income=0;$incomediff=0;$debit=0;$total_comp=0;

            foreach ($all_display_rows as $row) {
                $i++;
                $an = $row['an'];
                $is_row_kidney = ($is_kidney_click || strpos($row["pttypename"], 'ฟอกไต') !== false || strpos($row["pttypename"], 'ไต') !== false);
                $row_color = $is_row_kidney ? 'style="color: #cd641f;"' : '';

                $comp_base = !empty($row["follow_money"]) ? cleanNum($row["follow_money"]) : cleanNum($row["compensated"]);
                $comp = $comp_base + cleanNum($row["compensatedckd"]) + cleanNum($row["compensatedckd_ofc"]);

                // จัดการข้อมูลเลขที่และวันที่ใบเสร็จ
                $bill_no = '';
                $bill_date = '';
                if (!empty($row["bill"])) {
                    $bill_no = $row["bill"];
                    $bill_date = $row["billdate"] ?? '';
                } elseif (!empty($row["mobile"])) {
                    if (strpos($row["mobile"], '-') !== false) {
                        list($b1, $bdate1) = explode('-', $row["mobile"], 2);
                        $bill_no = $b1;
                        $bill_date = $bdate1;
                    } else {
                        $bill_no = $row["mobile"];
                    }
                }
                $bill_no = format_debtor_bill_no($bill_no);

                // จัดการ Rep.
                $rep = '';
                if (!empty($row["rep"])) {
                    $rep = $row["rep"];
                } elseif (!empty($row["repckd"])) {
                    $rep = $row["repckd"];
                } elseif (!empty($row["stm_doc"])) {
                    $rep = $row["stm_doc"];
                }

                // จัดการ CR Badges & Subgroups (IPD)
                $cr_types = !empty($row['cr_types']) ? $row['cr_types'] : (isset($cr_map_ipd[$an]['cr_types']) ? $cr_map_ipd[$an]['cr_types'] : []);
                $cr_items = !empty($row['items']) ? $row['items'] : (isset($cr_map_ipd[$an]['items']) ? $cr_map_ipd[$an]['items'] : []);
                $sss_types = !empty($row['sss_types']) ? $row['sss_types'] : (isset($sss_map_ipd[$an]['sss_types']) ? $sss_map_ipd[$an]['sss_types'] : []);
                $sss_items = !empty($row['sss_items']) ? $row['sss_items'] : (isset($sss_map_ipd[$an]['items']) ? $sss_map_ipd[$an]['items'] : []);

                $all_types_ipd = array_unique(array_merge($cr_types, $sss_types));
                $cr_type_str = implode(',', $all_types_ipd);
                $cr_badge_html = '';

                if (($is_cr_acc_ipd || $is_sss_acc_ipd) && !empty($subgroup_stats)) {
                    $subgroup_stats['ALL']['count']++;
                    $subgroup_stats['ALL']['debit'] += cleanNum($row['debit']);
                    foreach ($all_types_ipd as $ct) {
                        if (isset($subgroup_stats[$ct])) {
                            $subgroup_stats[$ct]['count']++;
                            $subgroup_stats[$ct]['debit'] += cleanNum($row['debit']);
                        }
                    }
                }

                if ($is_cr_acc_ipd && (!empty($cr_types) || !empty($row['cr_origin_acc']) || !empty($row['cr_transferred_out']))) {
                    $cr_amt_display_ipd = floatval(cleanNum($row['debit']));
                    $remain_debit_display_ipd = 0.0;
                    $original_debit_display_ipd = $cr_amt_display_ipd;
                    if (isset($cr_bd_map_i[$an])) {
                        $cr_amt_display_ipd = floatval($cr_bd_map_i[$an]['item_amount']);
                        $remain_debit_display_ipd = floatval($cr_bd_map_i[$an]['general_remain_amount']);
                        $original_debit_display_ipd = $remain_debit_display_ipd + $cr_amt_display_ipd;
                    } elseif (!empty($row['cr_transferred_out']) && $row['cr_transferred_out'] > 0) {
                        $cr_amt_display_ipd = floatval($row['cr_transferred_out']);
                        $remain_debit_display_ipd = floatval(cleanNum($row['debit']));
                        $original_debit_display_ipd = $remain_debit_display_ipd + $cr_amt_display_ipd;
                    }

                    $cr_payload_data = [
                        'vn' => (string)$row['an'],
                        'hn' => (string)($row['hn'] ?? ''),
                        'ptname' => (string)($row['ptname'] ?? ''),
                        'vstdate' => (string)($row['dchdate'] ?? ''),
                        'pttypename' => (string)($row['pttypename'] ?? ''),
                        'hospmain' => '',
                        'income' => floatval(cleanNum($row['income_original'] ?? ($row['income'] ?? $original_debit_display_ipd))),
                        'paid' => floatval(cleanNum($row['incomediff_original'] ?? ($row['incomediff'] ?? 0))),
                        'debit' => $original_debit_display_ipd,
                        'origin_acc' => (string)($row['cr_origin_acc'] ?? $row['accountcode']),
                        'target_acc' => '1102050101.217',
                        'cr_types' => $cr_types,
                        'cr_amount' => $cr_amt_display_ipd,
                        'remain_debit' => $remain_debit_display_ipd,
                        'items' => $cr_items
                    ];
                    $payload_json_str = htmlspecialchars(json_encode($cr_payload_data, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');

                    foreach ($cr_types as $ct) {
                        $cr_badge_html .= ' <span class="badge bg-label-primary font-monospace py-0 px-1 cr-item-badge-click" style="font-size:11px; cursor:pointer;" data-cr-payload="' . $payload_json_str . '" onclick="openCrPatientBreakdownModal(this)" title="คลิกดูรายการที่โอนมา / รายการ CR">' . htmlspecialchars($ct) . '</span>';
                    }

                    if (!empty($row['cr_origin_acc']) && $row['cr_origin_acc'] !== '1102050101.217') {
                        $orig_short = str_replace('1102050101.', '.', $row['cr_origin_acc']);
                        $cr_badge_html .= ' <span class="badge bg-label-info font-monospace py-0 px-1 cr-item-badge-click" style="font-size:10px; cursor:pointer;" data-cr-payload="' . $payload_json_str . '" onclick="openCrPatientBreakdownModal(this)" title="โอนมาจากผัง ' . htmlspecialchars($row['cr_origin_acc']) . '"><i class="bx bx-transfer-alt"></i> โอนจาก ' . htmlspecialchars($orig_short) . '</span>';
                    } elseif (!empty($row['cr_transferred_out']) && $row['cr_transferred_out'] > 0) {
                        $cr_badge_html .= ' <span class="badge bg-label-warning font-monospace py-0 px-1 cr-item-badge-click" style="font-size:10px; cursor:pointer;" data-cr-payload="' . $payload_json_str . '" onclick="openCrPatientBreakdownModal(this)" title="ตัดยอด CR ออกไปผัง .217 จำนวน ฿' . number_format($row['cr_transferred_out'], 2) . '"><i class="bx bx-cut"></i> ตัด CR -฿' . number_format($row['cr_transferred_out'], 2) . '</span>';
                    }
                }

                // จัดการ SSS Badges & Subgroups (IPD)
                if ($is_sss_acc_ipd && (!empty($sss_types) || !empty($row['sss_origin_acc']) || !empty($row['sss_transferred_out']))) {
                    $sss_amt_display_ipd = floatval(cleanNum($row['debit']));
                    $remain_debit_sss_ipd = 0.0;
                    $original_debit_sss_ipd = $sss_amt_display_ipd;
                    if (isset($sss_bd_map_i[$an])) {
                        $sss_amt_display_ipd = floatval($sss_bd_map_i[$an]['item_amount']);
                        $remain_debit_sss_ipd = floatval($sss_bd_map_i[$an]['general_remain_amount']);
                        $original_debit_sss_ipd = $remain_debit_sss_ipd + $sss_amt_display_ipd;
                    } elseif (!empty($row['sss_transferred_out']) && $row['sss_transferred_out'] > 0) {
                        $sss_amt_display_ipd = floatval($row['sss_transferred_out']);
                        $remain_debit_sss_ipd = floatval(cleanNum($row['debit']));
                        $original_debit_sss_ipd = $remain_debit_sss_ipd + $sss_amt_display_ipd;
                    }

                    $sss_payload_data = [
                        'vn' => (string)$row['an'],
                        'hn' => (string)($row['hn'] ?? ''),
                        'ptname' => (string)($row['ptname'] ?? ''),
                        'vstdate' => (string)($row['dchdate'] ?? ''),
                        'pttypename' => (string)($row['pttypename'] ?? ''),
                        'hospmain' => '',
                        'income' => floatval(cleanNum($row['income_original'] ?? ($row['income'] ?? $original_debit_sss_ipd))),
                        'paid' => floatval(cleanNum($row['incomediff_original'] ?? ($row['incomediff'] ?? 0))),
                        'debit' => $original_debit_sss_ipd,
                        'origin_acc' => (string)($row['sss_origin_acc'] ?? $row['accountcode']),
                        'target_acc' => '1102050101.310',
                        'sss_types' => $sss_types,
                        'sss_amount' => $sss_amt_display_ipd,
                        'remain_debit' => $remain_debit_sss_ipd,
                        'items' => $sss_items
                    ];
                    $sss_payload_json_str = htmlspecialchars(json_encode($sss_payload_data, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');

                    foreach ($sss_types as $st) {
                        $cr_badge_html .= ' <span class="badge bg-label-primary font-monospace py-0 px-1 sss-item-badge-click" style="font-size:11px; cursor:pointer;" data-sss-payload="' . $sss_payload_json_str . '" onclick="openSssPatientBreakdownModal(this)" title="คลิกดูรายการ Instrument ประกันสังคม">' . htmlspecialchars($st) . '</span>';
                    }

                    if (!empty($row['sss_origin_acc']) && $row['sss_origin_acc'] !== '1102050101.310') {
                        $orig_short = str_replace('1102050101.', '.', $row['sss_origin_acc']);
                        $cr_badge_html .= ' <span class="badge bg-label-info font-monospace py-0 px-1 sss-item-badge-click" style="font-size:10px; cursor:pointer;" data-sss-payload="' . $sss_payload_json_str . '" onclick="openSssPatientBreakdownModal(this)" title="โอนมาจากผัง ' . htmlspecialchars($row['sss_origin_acc']) . '"><i class="bx bx-transfer-alt"></i> โอนจาก ' . htmlspecialchars($orig_short) . '</span>';
                    } elseif (!empty($row['sss_transferred_out']) && $row['sss_transferred_out'] > 0) {
                        $cr_badge_html .= ' <span class="badge bg-label-warning font-monospace py-0 px-1 sss-item-badge-click" style="font-size:10px; cursor:pointer;" data-sss-payload="' . $sss_payload_json_str . '" onclick="openSssPatientBreakdownModal(this)" title="ตัดยอด Instrument ออกไปผัง .310 จำนวน ฿' . number_format($row['sss_transferred_out'], 2) . '"><i class="bx bx-cut"></i> ตัด Instrument -฿' . number_format($row['sss_transferred_out'], 2) . '</span>';
                    }
                }

                echo '<tr class="main-patient-row" data-cr-type="' . htmlspecialchars($cr_type_str) . '" '.$row_color.'>
                        <td style="text-align: center;">'.$i.'</td>
                        <td style="text-align: center;">'.$row["an"].'</td>
                        <td style="text-align: center;">'.$row["hn"].'</td>
                        <td style="text-align: center;">'.$row["cid"].'</td>
                        <td>'.$row["ptname"].$cr_badge_html.'</td>
                        <td>'.$row["accountname"].'</td>
                        <td>'.$row["pttypename"].'</td>
                        <td style="text-align: center;">'.$row["dchdate"].'</td>
                        <td style="text-align: right;">'.formatMoney($row["income"], 2).'</td>
                        <td style="text-align: right;">'.formatMoney($row["incomediff"], 2).'</td>
                        <td style="text-align: right;">'.formatMoney($row["debit"], 2).'</td>
                        <td style="text-align: right;padding: 0px;" data-data1i="'.$row["an"].'">'.formatMoney($comp, 2).'</td>
                        <td style="text-align: center;padding: 0px;" data-data2i="'.$row["an"].'">'.$bill_no.'</td>
                        <td style="text-align: center;padding: 0px;" data-data3i="'.$row["an"].'">'.$bill_date.'</td>
                        <td style="text-align: center;padding: 0px;">'.$rep.'</td>
                      </tr>';

                $income += cleanNum($row["income"]);
                $incomediff += cleanNum($row["incomediff"]);
                $debit += cleanNum($row["debit"]);
                $total_comp += cleanNum($comp);
            }

            $percen = ($debit != 0) ? (($total_comp)/$debit)*100 : 0;
            echo '<tr class="spacer-row"><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>';
            echo '<tr class="summary-total-row" style="font-weight: bold;background-color: #13758b; color: #fff;">
                  <td style="text-align: center;" colspan="8">
                      รวม <span id="i0" style="display:none;">'.$i.'</span>
                      <span id="modal_report_title_data" style="display:none;" data-title="'.htmlspecialchars($modal_full_title, ENT_QUOTES, 'UTF-8').'"></span>
                  </td>
                  <td style="text-align: right;" id="i1">&nbsp;'.formatMoney($income, 2).'</td>
                  <td style="text-align: right;" id="i2">&nbsp;'.formatMoney($incomediff, 2).'</td>
                  <td style="text-align: right;" id="i3">&nbsp;'.formatMoney($debit, 2).'</td>
                  <td style="text-align: right;" id="i4">&nbsp;'.number_format($total_comp,2).' ('.formatMoney($percen, 2).')</td>
                  <td style="text-align: right;" id="i5">&nbsp;</td>
                  <td style="text-align: right;" id="i6">&nbsp;</td>
                  <td style="text-align: right;" id="i7"><input readonly type="text" id="typecc" name="typecc" value="IPD" readonly style="border: none;width: 40px;text-align: center;" /></td>
                  </tr>';

            // ส่ง JSON สรุปแท็บกลุ่มย่อย CR (IPD) กลับไปยังหน้าบ้าน
            echo '<script id="cr_subgroup_summary_json" type="application/json">' . json_encode($subgroup_stats, JSON_UNESCAPED_UNICODE) . '</script>';

        } else {
             echo '<tr><td colspan="15" style="text-align:center;">ไม่พบรายชื่อลูกหนี้ (IPD) ที่ตรงกับเงื่อนไข<span id="modal_report_title_data" style="display:none;" data-title="'.htmlspecialchars($modal_full_title, ENT_QUOTES, 'UTF-8').'"></span></td></tr>';
        }
    }
}


if (isset($_POST['action_bulk_update_bill'])) {

    $typecc = mysqli_real_escape_string($conn, $_POST['typecc']);
    $bill = mysqli_real_escape_string($conn, format_debtor_bill_no($_POST['bulk_bill']));         // รับค่าจากชื่อใหม่
    $billdate = mysqli_real_escape_string($conn, $_POST['bulk_billdate']); // รับค่าจากชื่อใหม่
    $target_accountcode = isset($_POST['accountcode']) ? mysqli_real_escape_string($conn, $_POST['accountcode']) : '';

    $has_comp = (isset($_POST['bulk_compensated']) && trim($_POST['bulk_compensated']) !== '');
    $comp_sql_val = $has_comp ? floatval(str_replace(',', '', (string)$_POST['bulk_compensated'])) : null;
    $comp_set_bd = $has_comp ? ", compensated = '$comp_sql_val'" : "";
    $comp_set_main = $has_comp ? ", follow_money = '$comp_sql_val'" : "";
    $comp_set_main_alias = $has_comp ? ", o.follow_money = '$comp_sql_val'" : "";

    // ซิงค์ mobile เพื่อให้ระบบทุกโมดูล (รวมถึง STM Matching) รับรู้ว่ามีใบเสร็จแล้วทันที ป้องกันการตัดหนี้ซ้ำ
    $mobile_val = (!empty($bill) && !empty($billdate)) ? "$bill-$billdate" : "";
    $mobile_set_main = (!empty($mobile_val)) ? ", mobile = IF(mobile = '-' OR mobile = '' OR mobile IS NULL, '$mobile_val', mobile)" : "";
    $mobile_set_main_alias = (!empty($mobile_val)) ? ", o.mobile = IF(o.mobile = '-' OR o.mobile = '' OR o.mobile IS NULL, '$mobile_val', o.mobile)" : "";

    // แกะกล่อง JSON string กลับมาเป็น Array ของ PHP
    $ids = json_decode($_POST['ids'], true);

    if(empty($ids) || !is_array($ids)) {
        echo "error_no_data";
        exit;
    }

    // ทำความสะอาดข้อมูลใน Array ป้องกัน SQL Injection
    $safe_ids = array_map(function($id) use ($conn) {
        return "'" . mysqli_real_escape_string($conn, $id) . "'";
    }, $ids);

    // แปลง Array เป็น String เช่น '670101','670102'
    $id_string = implode(",", $safe_ids);

    $is_cr_child = (strpos($target_accountcode, '1102050101.216') !== false || strpos($target_accountcode, '1102050101.217') !== false);
    $is_sss_child = (strpos($target_accountcode, '1102050101.309') !== false || strpos($target_accountcode, '1102050101.310') !== false);

    if ($is_cr_child) {
        // อัปเดตใบเสร็จและยอดชดเชย (ถ้ามี) ลงตาราง breakdown ของ CR
        mysqli_query($conn, "UPDATE imr_tb_debtor_cr_breakdown 
            SET bill = '$bill', billdate = '$billdate', settle_status = 'SETTLED' $comp_set_bd
            WHERE visit_type = '$typecc' AND vn IN ($id_string)");

        // สำหรับเคสที่โอน 100% (ไม่มีหนี้คงเหลือที่ผังแม่ และยอด debit ในตารางหลัก <= 0) ให้อัปเดตตารางหลักด้วย
        if ($typecc === 'OPD') {
            // 1. อัปเดตตารางหลักสำหรับรายการ Native ใน 1102050101.216 หรือรายการที่ไม่มีใน breakdown
            mysqli_query($conn, "UPDATE imr_tb_debtor_rights_opd 
                SET bill = '$bill', billdate = '$billdate' $comp_set_main $mobile_set_main
                WHERE vn IN ($id_string) AND (accountcode LIKE '%1102050101.216%' OR vn NOT IN (SELECT vn FROM imr_tb_debtor_cr_breakdown WHERE visit_type = 'OPD' AND vn IN ($id_string)))");

            // 2. สำหรับรายการที่โอนมาจากผังแม่ 100% (ไม่มีหนี้คงเหลือที่ผังแม่ และตารางหลักมียอด debit <= 0) ให้อัปเดตตารางหลัก
            mysqli_query($conn, "UPDATE imr_tb_debtor_rights_opd o
                SET o.bill = '$bill', o.billdate = '$billdate' $comp_set_main_alias $mobile_set_main_alias
                WHERE o.vn IN ($id_string) 
                  AND o.accountcode NOT LIKE '%1102050101.216%'
                  AND (o.debit <= 0 OR o.debit IS NULL)
                  AND NOT EXISTS (
                      SELECT 1 FROM imr_tb_debtor_cr_breakdown b 
                      WHERE b.vn = o.vn AND b.visit_type = 'OPD' AND b.general_remain_amount > 0.01
                  )");
        } else {
            // 1. อัปเดตตารางหลักสำหรับรายการ Native ใน 1102050101.217 หรือรายการที่ไม่มีใน breakdown
            mysqli_query($conn, "UPDATE imr_tb_debtor_rights_ipd 
                SET bill = '$bill', billdate = '$billdate' $comp_set_main $mobile_set_main
                WHERE an IN ($id_string) AND (accountcode LIKE '%1102050101.217%' OR an NOT IN (SELECT vn FROM imr_tb_debtor_cr_breakdown WHERE visit_type = 'IPD' AND vn IN ($id_string)))");

            // 2. สำหรับรายการที่โอนมาจากผังแม่ 100% (ไม่มีหนี้คงเหลือที่ผังแม่ และตารางหลักมียอด debit <= 0) ให้อัปเดตตารางหลัก
            mysqli_query($conn, "UPDATE imr_tb_debtor_rights_ipd o
                SET o.bill = '$bill', o.billdate = '$billdate' $comp_set_main_alias $mobile_set_main_alias
                WHERE o.an IN ($id_string) 
                  AND o.accountcode NOT LIKE '%1102050101.217%'
                  AND (o.debit <= 0 OR o.debit IS NULL)
                  AND NOT EXISTS (
                      SELECT 1 FROM imr_tb_debtor_cr_breakdown b 
                      WHERE b.vn = o.an AND b.visit_type = 'IPD' AND b.general_remain_amount > 0.01
                  )");
        }
    } elseif ($is_sss_child) {
        // อัปเดตใบเสร็จและยอดชดเชย (ถ้ามี) ลงตาราง breakdown ของ SSS
        mysqli_query($conn, "UPDATE imr_tb_debtor_sss_breakdown 
            SET bill = '$bill', billdate = '$billdate', settle_status = 'SETTLED' $comp_set_bd
            WHERE visit_type = '$typecc' AND vn IN ($id_string)");

        if ($typecc === 'OPD') {
            mysqli_query($conn, "UPDATE imr_tb_debtor_rights_opd 
                SET bill = '$bill', billdate = '$billdate' $comp_set_main $mobile_set_main
                WHERE vn IN ($id_string) AND (accountcode LIKE '%1102050101.309%' OR vn NOT IN (SELECT vn FROM imr_tb_debtor_sss_breakdown WHERE visit_type = 'OPD' AND vn IN ($id_string)))");

            mysqli_query($conn, "UPDATE imr_tb_debtor_rights_opd o
                SET o.bill = '$bill', o.billdate = '$billdate' $comp_set_main_alias $mobile_set_main_alias
                WHERE o.vn IN ($id_string) 
                  AND o.accountcode NOT LIKE '%1102050101.309%'
                  AND (o.debit <= 0 OR o.debit IS NULL)
                  AND NOT EXISTS (
                      SELECT 1 FROM imr_tb_debtor_sss_breakdown b 
                      WHERE b.vn = o.vn AND b.visit_type = 'OPD' AND b.general_remain_amount > 0.01
                  )");
        } else {
            mysqli_query($conn, "UPDATE imr_tb_debtor_rights_ipd 
                SET bill = '$bill', billdate = '$billdate' $comp_set_main $mobile_set_main
                WHERE an IN ($id_string) AND (accountcode LIKE '%1102050101.310%' OR an NOT IN (SELECT vn FROM imr_tb_debtor_sss_breakdown WHERE visit_type = 'IPD' AND vn IN ($id_string)))");

            mysqli_query($conn, "UPDATE imr_tb_debtor_rights_ipd o
                SET o.bill = '$bill', o.billdate = '$billdate' $comp_set_main_alias $mobile_set_main_alias
                WHERE o.an IN ($id_string) 
                  AND o.accountcode NOT LIKE '%1102050101.310%'
                  AND (o.debit <= 0 OR o.debit IS NULL)
                  AND NOT EXISTS (
                      SELECT 1 FROM imr_tb_debtor_sss_breakdown b 
                      WHERE b.vn = o.an AND b.visit_type = 'IPD' AND b.general_remain_amount > 0.01
                  )");
        }
    } else {
        // ผังแม่ หรือผังทั่วไป
        if ($typecc === 'OPD') {
            $sql = "UPDATE imr_tb_debtor_rights_opd SET bill = '$bill', billdate = '$billdate' $comp_set_main $mobile_set_main WHERE vn IN ($id_string)";
        } else {
            $sql = "UPDATE imr_tb_debtor_rights_ipd SET bill = '$bill', billdate = '$billdate' $comp_set_main $mobile_set_main WHERE an IN ($id_string)";
        }
        mysqli_query($conn, $sql);
    }

    if (function_exists('system_log')) {
        $log_detail = "แนบเลขที่ใบเสร็จแบบกลุ่ม (จำนวน: " . count($ids) . " รายการ, เลขที่: $bill" . ($has_comp ? ", ยอดชดเชย: $comp_sql_val บาท" : "") . ")";
        system_log($conn, 'ตั้งลูกหนี้/รับชำระ', 'UPDATE', $log_detail);
    }

    if (function_exists('rehab_hook_sync_vns') && !empty($ids)) {
        rehab_hook_sync_vns($conn, $ids, $typecc);
    }

    echo "success";
    exit;
}

// =========================================================
// เพิ่มใหม่: สำหรับดึงข้อมูลการรับบริการซ้ำในวันเดียวกัน
// =========================================================
if (isset($_POST['action_get_duplicate_visits'])) {
    $cid = mysqli_real_escape_string($conn, $_POST['cid']);
    $vstdate = mysqli_real_escape_string($conn, $_POST['vstdate']);

    // รองรับทั้ง CID แบบ Plaintext และ Encrypted ในฐานข้อมูล
    $enc_cid = function_exists('encrypt_data') ? encrypt_data($cid) : $cid;
    $dec_cid = function_exists('decrypt_data') ? decrypt_data($cid) : $cid;
    $cid_conditions = "'$cid'";
    if (!empty($enc_cid) && $enc_cid !== $cid) {
        $cid_conditions .= ",'" . mysqli_real_escape_string($conn, $enc_cid) . "'";
    }
    if (!empty($dec_cid) && $dec_cid !== $cid) {
        $cid_conditions .= ",'" . mysqli_real_escape_string($conn, $dec_cid) . "'";
    }

    // ดึง OPD
    $sql_opd = "SELECT vn as id, ptname, vstdate as date, accountname, income, debit, (income - debit) as paid, 'OPD' as type
                FROM imr_tb_debtor_rights_opd
                WHERE cid IN ($cid_conditions) AND vstdate = '$vstdate'";

    // ดึง IPD
    $sql_ipd = "SELECT an as id, ptname, dchdate as date, accountname, income, debit, (income - debit) as paid, 'IPD' as type
                FROM imr_tb_debtor_rights_ipd
                WHERE cid IN ($cid_conditions) AND (dchdate = '$vstdate' OR admdate = '$vstdate')";

    $sql = "($sql_opd) UNION ALL ($sql_ipd) ORDER BY id";
    $result = mysqli_query($conn, $sql);

    echo '<table class="table table-bordered table-striped table-hover" style="font-size: 14px; margin-bottom: 0;">';
    echo '<thead style="background-color: #f1f1f1;">
            <tr>
                <th style="text-align: center;">ประเภท</th>
                <th style="text-align: center;">VN / AN</th>
                <th>ชื่อ-สกุล</th>
                <th style="text-align: center;">วันที่</th>
                <th>สิทธิ</th>
                <th style="text-align: right;">ค่าใช้จ่าย</th>
                <th style="text-align: right;">ชำระแล้ว</th>
                <th style="text-align: right;">ภาระหนี้</th>
            </tr>
          </thead>
          <tbody>';

    if($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
    if (isset($row['cid'])) $row['cid'] = decrypt_data($row['cid']);
    if (isset($row['tel'])) $row['tel'] = decrypt_data($row['tel']);
            $income = isset($row['income']) ? (float)$row['income'] : 0;
            $debit = isset($row['debit']) ? (float)$row['debit'] : 0;
            $paid = isset($row['paid']) ? (float)$row['paid'] : 0;

            echo '<tr>';
            echo '<td style="font-weight: bold; color: #555; text-align: center;">'.$row['type'].'</td>';
            echo '<td style="text-align: center;">'.$row['id'].'</td>';
            echo '<td>'.$row['ptname'].'</td>';
            echo '<td style="text-align: center;">'.$row['date'].'</td>';
            echo '<td>'.$row['accountname'].'</td>';
            echo '<td style="text-align: right;">'.formatMoney($income, 2).'</td>';
            echo '<td style="text-align: right;">'.formatMoney($paid, 2).'</td>';
            echo '<td style="color:blue; font-weight: bold; text-align: right;">'.formatMoney($debit, 2).'</td>';
            echo '</tr>';
        }
    } else {
        echo '<tr><td colspan="8" class="text-center" style="color: red;">ไม่พบข้อมูลเพิ่มเติมหรือเกิดข้อผิดพลาด</td></tr>';
    }
    echo '</tbody></table>';
    exit;
}