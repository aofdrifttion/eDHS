<?php
session_start();
include './database_config/config.php';

// ตรวจสอบว่าผ่านการล็อกอินขั้นแรกมาหรือยัง
if (!isset($_SESSION['2fa_pending_user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['2fa_pending_user_id'];
$pending_fullname = trim((string)($_SESSION['2fa_pending_fullname'] ?? ''));
$error_code = '';

// ตรวจสอบว่าผู้ใช้มี PIN หรือยัง
$stmt = $conn->prepare("SELECT pin_code FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user_data = $result ? $result->fetch_assoc() : [];
$has_pin = !empty($user_data['pin_code']);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // รวมค่าจากกล่อง input 6 ช่อง
    $pin = ($_POST['pin1'] ?? '') . ($_POST['pin2'] ?? '') . ($_POST['pin3'] ?? '')
         . ($_POST['pin4'] ?? '') . ($_POST['pin5'] ?? '') . ($_POST['pin6'] ?? '');

    if (strlen($pin) !== 6 || !ctype_digit($pin)) {
        $error_code = 'pin_incomplete';
    } else {
        if (!$has_pin) {
            // กรณีตั้งรหัส PIN ใหม่
            $hashed_pin = password_hash($pin, PASSWORD_DEFAULT);
            $update_stmt = $conn->prepare("UPDATE users SET pin_code = ? WHERE id = ?");
            $update_stmt->bind_param("si", $hashed_pin, $user_id);
            if ($update_stmt->execute()) {
                $_SESSION['user_id'] = $_SESSION['2fa_pending_user_id'];
                $_SESSION['role'] = $_SESSION['2fa_pending_role'];
                $_SESSION['fullname'] = $_SESSION['2fa_pending_fullname'];

                if (function_exists('system_log')) {
                    system_log($conn, 'ระบบสมาชิก', 'LOGIN', 'เข้าสู่ระบบสำเร็จ (ตั้งรหัส PIN ใหม่)');
                }

                unset($_SESSION['2fa_pending_user_id'], $_SESSION['2fa_pending_role'], $_SESSION['2fa_pending_fullname']);

                echo "<script>window.parent.location.href = 'index.php';</script>";
                exit();
            } else {
                $error_code = 'pin_save_failed';
            }
        } else {
            // กรณีตรวจสอบรหัส PIN
            if (password_verify($pin, $user_data['pin_code'])) {
                $_SESSION['user_id'] = $_SESSION['2fa_pending_user_id'];
                $_SESSION['role'] = $_SESSION['2fa_pending_role'];
                $_SESSION['fullname'] = $_SESSION['2fa_pending_fullname'];

                if (function_exists('system_log')) {
                    system_log($conn, 'ระบบสมาชิก', 'LOGIN', 'เข้าสู่ระบบสำเร็จ');
                }

                unset($_SESSION['2fa_pending_user_id'], $_SESSION['2fa_pending_role'], $_SESSION['2fa_pending_fullname']);

                echo "<script>window.parent.location.href = 'index.php';</script>";
                exit();
            } else {
                $error_code = 'pin_invalid';
                if (function_exists('system_log')) {
                    $pending_user = !empty($pending_fullname) ? $pending_fullname : 'Unknown User';
                    system_log($conn, 'ระบบสมาชิก', 'LOGIN_FAILED', "ยืนยันรหัส PIN ไม่ถูกต้อง สำหรับผู้ใช้: " . $pending_user);
                }
            }
        }
    }
}

$hospital_name = trim((string)($configData['hospital'] ?? ''));
$system_version = function_exists('get_system_version') ? get_system_version() : '';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>eDHS - ยืนยันตัวตน 2 ขั้นตอน (2FA)</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="../assets/img/favicon/favicon.ico" />

    <style media="screen">
        :root {
            --brand-deep: #3b3ca6;
            --brand-primary: #696cff;
            --brand-soft: #f0f1ff;
            --text-dark: #2c344e;
            --text-muted: #64708a;
        }

        *, *:before, *:after {
            padding: 0;
            margin: 0;
            box-sizing: border-box;
        }

        html, body {
            height: 100%;
        }

        body {
            font-family: 'Noto Sans Thai', 'Plus Jakarta Sans', sans-serif !important;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #efeeff 0%, #f5f5ff 45%, #f2f4ff 72%, #fafaff 100%);
            color: var(--text-dark);
            position: relative;
            overflow-x: hidden;
            padding: 28px 20px;
        }

        input, button, select, textarea, label, h1, h2, h3, p, a, div, span, small, .swal2-popup, .swal2-popup * {
            font-family: 'Noto Sans Thai', 'Plus Jakarta Sans', sans-serif !important;
        }

        .fa, .fas, .far, .fal, .fad, .fab,
        .fa:before, .fas:before, .far:before, .fal:before, .fad:before, .fab:before,
        i[class*="fa-"], i[class*="fa-"]:before {
            font-family: 'Font Awesome 5 Free' !important;
        }
        .fab, .fab:before {
            font-family: 'Font Awesome 5 Brands' !important;
        }

        /* Flowing Liquid Aurora Background */
        .bg-canvas {
            position: fixed;
            inset: 0;
            z-index: 0;
            overflow: hidden;
            pointer-events: none;
        }

        .bg-orb {
            position: absolute;
            border-radius: 42% 58% 63% 37% / 45% 52% 48% 55%;
            filter: blur(64px);
            opacity: 0.78;
            will-change: transform, border-radius;
        }

        .bg-orb-1 {
            width: 580px;
            height: 580px;
            background: radial-gradient(circle at 35% 35%, rgba(124, 127, 255, 0.58) 0%, rgba(165, 168, 255, 0.16) 55%, rgba(165, 168, 255, 0) 74%);
            top: -170px;
            left: -130px;
            animation: liquidMorphA 16s ease-in-out infinite alternate;
        }

        .bg-orb-2 {
            width: 540px;
            height: 540px;
            background: radial-gradient(circle at 60% 45%, rgba(192, 132, 252, 0.48) 0%, rgba(196, 181, 253, 0.16) 55%, rgba(196, 181, 253, 0) 74%);
            bottom: -180px;
            left: 6%;
            animation: liquidMorphB 21s ease-in-out infinite alternate-reverse;
        }

        .bg-orb-3 {
            width: 620px;
            height: 620px;
            background: radial-gradient(circle at 45% 50%, rgba(129, 140, 248, 0.50) 0%, rgba(165, 180, 252, 0.15) 55%, rgba(165, 180, 252, 0) 74%);
            top: -130px;
            right: -140px;
            animation: liquidMorphA 19s ease-in-out infinite alternate-reverse;
        }

        .bg-orb-4 {
            width: 460px;
            height: 460px;
            background: radial-gradient(circle at 50% 50%, rgba(125, 211, 252, 0.42) 0%, rgba(165, 180, 252, 0.14) 55%, rgba(165, 180, 252, 0) 74%);
            bottom: -100px;
            right: 12%;
            animation: liquidMorphB 17s ease-in-out infinite alternate;
        }

        .cursor-liquid-glow {
            position: fixed;
            top: 0;
            left: 0;
            width: 380px;
            height: 380px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(139, 142, 255, 0.24) 0%, rgba(196, 181, 253, 0.11) 42%, rgba(255, 255, 255, 0) 72%);
            filter: blur(36px);
            pointer-events: none;
            z-index: 1;
            opacity: 0;
            transform: translate3d(-500px, -500px, 0);
            transition: opacity 0.45s ease;
            will-change: transform;
        }

        .bg-wave-svg {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0.45;
            animation: waveBreath 14s ease-in-out infinite alternate;
        }

        /* Unified Wave + Rolling Glass Spheres Canvas */
        .bg-spheres-canvas {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            display: block;
            z-index: 2;
        }

        @keyframes liquidMorphA {
            0% { transform: translate3d(0, 0, 0) scale(1) rotate(0deg); border-radius: 42% 58% 63% 37% / 45% 52% 48% 55%; }
            50% { transform: translate3d(34px, -22px, 0) scale(1.08) rotate(8deg); border-radius: 58% 42% 44% 56% / 56% 38% 62% 44%; }
            100% { transform: translate3d(-18px, 28px, 0) scale(0.97) rotate(-6deg); border-radius: 48% 52% 57% 43% / 40% 60% 40% 60%; }
        }

        @keyframes liquidMorphB {
            0% { transform: translate3d(0, 0, 0) scale(1) rotate(0deg); border-radius: 55% 45% 40% 60% / 50% 60% 40% 50%; }
            50% { transform: translate3d(-30px, -28px, 0) scale(1.09) rotate(-9deg); border-radius: 38% 62% 55% 45% / 42% 48% 52% 58%; }
            100% { transform: translate3d(26px, 18px, 0) scale(1.03) rotate(7deg); border-radius: 60% 40% 48% 52% / 55% 45% 55% 45%; }
        }

        @keyframes waveBreath {
            0% { transform: translateY(0px) scale(1); }
            100% { transform: translateY(-10px) scale(1.02); }
        }

        @keyframes liquidReveal {
            0% { opacity: 0; transform: translate3d(0, 26px, 0) scale(0.97); }
            100% { opacity: 1; transform: translate3d(0, 0, 0) scale(1); }
        }

        @keyframes sheenSweep {
            0% { transform: translateX(-140%) skewX(-24deg); }
            100% { transform: translateX(260%) skewX(-24deg); }
        }

        /* 2-Column Split Layout */
        .login-stage {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 1080px;
            display: grid;
            grid-template-columns: minmax(0, 1.05fr) minmax(0, 445px);
            align-items: center;
            gap: 56px;
        }

        /* Left Column: 3D Clock + Date + Language Toggle + Hospital Pill */
        .clock-panel {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 16px 12px;
            user-select: none;
            animation: liquidReveal 0.75s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        .clock-time-wrap {
            display: inline-flex;
            align-items: baseline;
            justify-content: center;
            line-height: 1;
            margin-bottom: 18px;
        }

        .clock-hm {
            font-family: 'Plus Jakarta Sans', 'Noto Sans Thai', sans-serif !important;
            font-size: clamp(4.2rem, 7.6vw, 6.4rem);
            font-weight: 800;
            color: var(--brand-deep);
            letter-spacing: -0.03em;
            font-variant-numeric: tabular-nums;
            text-shadow:
                0 2px 0 rgba(255, 255, 255, 0.9),
                0 4px 0 rgba(59, 60, 166, 0.18),
                0 10px 22px rgba(59, 60, 166, 0.22),
                0 20px 36px rgba(105, 108, 255, 0.16);
        }

        .clock-sec {
            font-family: 'Plus Jakarta Sans', 'Noto Sans Thai', sans-serif !important;
            font-size: clamp(1.9rem, 3.2vw, 2.7rem);
            font-weight: 700;
            color: #696cff;
            margin-left: 6px;
            font-variant-numeric: tabular-nums;
            text-shadow:
                0 1.5px 0 rgba(255, 255, 255, 0.85),
                0 5px 14px rgba(105, 108, 255, 0.24);
        }

        .clock-date {
            font-size: clamp(1.45rem, 2.4vw, 2.05rem);
            font-weight: 700;
            color: var(--brand-deep);
            letter-spacing: -0.01em;
            margin-bottom: 8px;
            text-shadow:
                0 1.5px 0 rgba(255, 255, 255, 0.9),
                0 6px 14px rgba(59, 60, 166, 0.14);
        }

        .clock-weekday {
            font-size: clamp(1.1rem, 1.6vw, 1.38rem);
            font-weight: 500;
            color: #54667e;
            text-shadow: 0 1px 0 rgba(255, 255, 255, 0.85);
        }

        .clock-divider {
            width: 245px;
            height: 1px;
            background: linear-gradient(90deg, rgba(105, 108, 255, 0) 0%, rgba(105, 108, 255, 0.22) 50%, rgba(105, 108, 255, 0) 100%);
            margin: 26px auto 24px auto;
        }

        .lang-switcher {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #ffffff;
            padding: 6px;
            border-radius: 999px;
            border: 1px solid #e6e8fe;
            box-shadow:
                inset 0 1px 0 #ffffff,
                0 10px 24px rgba(59, 60, 166, 0.10),
                0 3px 0 #d5d8fd;
        }

        .lang-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
            background: transparent;
            color: #475569;
            font-size: 0.92rem;
            font-weight: 600;
            padding: 8px 18px;
            border-radius: 999px;
            cursor: pointer;
            transition: all 0.2s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .lang-btn:hover:not(.active) {
            color: var(--brand-deep);
            background: rgba(105, 108, 255, 0.08);
        }

        .lang-btn.active {
            background: linear-gradient(180deg, #7c7fff 0%, #5e61f2 100%);
            color: #ffffff;
            box-shadow:
                inset 0 1.5px 1px rgba(255, 255, 255, 0.45),
                0 3.5px 0 #3f42c4,
                0 8px 16px rgba(105, 108, 255, 0.34);
            transform: translateY(-1px);
        }

        .flag-icon {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            flex-shrink: 0;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.18);
        }

        .hospital-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 20px;
            padding: 8px 18px;
            background: #ffffff;
            color: var(--brand-deep);
            border: 1px solid #e6e8fe;
            border-bottom: 3px solid #d5d8fd;
            border-radius: 999px;
            font-size: 0.88rem;
            font-weight: 600;
            max-width: 100%;
            box-shadow:
                inset 0 1px 0 #ffffff,
                0 8px 20px rgba(59, 60, 166, 0.09);
        }

        .hospital-pill i {
            font-size: 0.85rem;
            color: var(--brand-primary);
            flex-shrink: 0;
        }

        /* Right Column: Crisp Pure-White 3D 2FA Card */
        .login-card-wrap {
            perspective: 1200px;
            width: 100%;
            animation: liquidReveal 0.82s cubic-bezier(0.22, 1, 0.36, 1) 0.1s both;
        }

        .login-card {
            --mx: 50%;
            --my: 20%;
            position: relative;
            width: 100%;
            background: #ffffff;
            border: 1.5px solid #ebedff;
            border-bottom: 4.5px solid #d5d8fd;
            border-radius: 26px;
            box-shadow:
                inset 0 2px 0 #ffffff,
                inset 0 -3px 8px rgba(105, 108, 255, 0.04),
                0 14px 28px -6px rgba(59, 60, 166, 0.11),
                0 32px 68px -12px rgba(59, 60, 166, 0.18);
            padding: 38px 34px 28px 34px;
            text-align: center;
            overflow: hidden;
            transform-style: preserve-3d;
            transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.28s ease;
        }

        .login-card::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: inherit;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.9) 0%, rgba(255, 255, 255, 0) 45%);
            pointer-events: none;
            z-index: 0;
        }

        .login-card::after {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: inherit;
            background: radial-gradient(360px circle at var(--mx) var(--my), rgba(105, 108, 255, 0.045) 0%, rgba(255, 255, 255, 0) 70%);
            opacity: 0;
            pointer-events: none;
            z-index: 0;
            transition: opacity 0.35s ease;
        }

        .login-card:hover::after {
            opacity: 1;
        }

        .login-card:hover {
            box-shadow:
                inset 0 2px 0 #ffffff,
                inset 0 -3px 8px rgba(105, 108, 255, 0.05),
                0 20px 36px -6px rgba(59, 60, 166, 0.14),
                0 38px 78px -12px rgba(59, 60, 166, 0.22);
        }

        .login-card > * {
            position: relative;
            z-index: 1;
        }

        .card-3d-badge {
            width: 66px;
            height: 66px;
            margin: 0 auto 18px auto;
            border-radius: 18px;
            background: linear-gradient(180deg, #f3f4ff 0%, #e2e3ff 100%);
            border: 1px solid #ffffff;
            border-bottom: 4px solid #c3c5ff;
            box-shadow:
                inset 0 2px 2px #ffffff,
                0 10px 22px rgba(105, 108, 255, 0.22);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.65rem;
            color: var(--brand-primary);
        }

        .card-title {
            font-family: 'Plus Jakarta Sans', 'Noto Sans Thai', sans-serif !important;
            font-size: 1.7rem;
            font-weight: 800;
            color: var(--brand-deep);
            letter-spacing: -0.02em;
            margin-bottom: 6px;
            user-select: none;
            text-shadow:
                0 1.5px 0 rgba(255, 255, 255, 0.9),
                0 4px 10px rgba(59, 60, 166, 0.14);
        }

        .card-subtitle {
            font-size: 0.92rem;
            color: var(--text-muted);
            line-height: 1.5;
            margin-bottom: 14px;
            user-select: none;
        }

        .user-identity-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            margin-bottom: 24px;
            border-radius: 999px;
            background: linear-gradient(180deg, #f4f4ff 0%, #ebecff 100%);
            border: 1px solid #d5d7ff;
            color: #4345b8;
            font-size: 0.86rem;
            font-weight: 600;
            box-shadow: inset 0 1px 0 #ffffff;
        }

        .user-identity-pill i {
            color: var(--brand-primary);
        }

        /* 6-Digit Sculpted 3D PIN Boxes */
        .pin-container {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 24px;
        }

        .pin-input {
            width: 100%;
            height: 58px;
            font-family: 'Plus Jakarta Sans', sans-serif !important;
            font-size: 1.55rem;
            font-weight: 700;
            text-align: center;
            color: var(--brand-deep);
            background: linear-gradient(180deg, #f8f8ff 0%, #ffffff 40%);
            border: 1.5px solid #d8daf4;
            border-bottom: 3px solid #cacdf2;
            border-radius: 13px;
            box-shadow:
                inset 0 2px 5px rgba(59, 60, 166, 0.08),
                0 1px 0 rgba(255, 255, 255, 0.95);
            transition: all 0.18s ease;
        }

        .pin-input:focus {
            outline: none;
            background: #ffffff;
            border-color: var(--brand-primary);
            border-bottom-color: var(--brand-primary);
            transform: translateY(-2px);
            box-shadow:
                inset 0 1px 3px rgba(105, 108, 255, 0.08),
                0 0 0 4px rgba(105, 108, 255, 0.16),
                0 8px 16px rgba(105, 108, 255, 0.18);
        }

        .pin-input.filled {
            border-color: #9396ff;
            background: #f9f9ff;
        }

        /* Tactile 3D Liquid Push Buttons */
        .btn-login-primary {
            position: relative;
            overflow: hidden;
            width: 100%;
            height: 50px;
            border: none;
            border-radius: 13px;
            background: linear-gradient(180deg, #7f82ff 0%, #696cff 55%, #5558e6 100%);
            color: #ffffff;
            font-size: 1.02rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow:
                inset 0 1.5px 1px rgba(255, 255, 255, 0.50),
                inset 0 -2px 4px rgba(45, 47, 150, 0.25),
                0 5px 0 #3f42c4,
                0 12px 24px rgba(105, 108, 255, 0.36);
            transition: transform 0.16s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.16s ease, filter 0.16s ease;
        }

        .btn-login-primary::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 45%;
            height: 100%;
            background: linear-gradient(90deg, rgba(255, 255, 255, 0) 0%, rgba(255, 255, 255, 0.42) 50%, rgba(255, 255, 255, 0) 100%);
            transform: translateX(-140%) skewX(-24deg);
            pointer-events: none;
        }

        .btn-login-primary:hover::after {
            animation: sheenSweep 0.85s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .btn-login-primary:hover {
            transform: translateY(-2px);
            box-shadow:
                inset 0 1.5px 1px rgba(255, 255, 255, 0.55),
                inset 0 -2px 4px rgba(45, 47, 150, 0.22),
                0 7px 0 #3f42c4,
                0 16px 30px rgba(105, 108, 255, 0.44);
            filter: brightness(1.03);
        }

        .btn-login-primary:active {
            transform: translateY(3px);
            box-shadow:
                inset 0 1px 1px rgba(255, 255, 255, 0.35),
                0 2px 0 #3f42c4,
                0 5px 12px rgba(105, 108, 255, 0.30);
        }

        .btn-cancel-outline {
            margin-top: 15px;
            width: 100%;
            height: 46px;
            border: 1.5px solid #cbd5e1;
            border-radius: 13px;
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            color: #475569;
            font-size: 0.96rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow:
                inset 0 1.5px 0 #ffffff,
                0 4px 0 #cbd5e1,
                0 6px 14px rgba(15, 23, 42, 0.06);
            transition: all 0.15s ease;
        }

        .btn-cancel-outline:hover {
            background: linear-gradient(180deg, #ffffff 0%, #f1f5f9 100%);
            color: #1e293b;
            transform: translateY(-1.5px);
            box-shadow:
                inset 0 1.5px 0 #ffffff,
                0 5.5px 0 #cbd5e1,
                0 10px 18px rgba(15, 23, 42, 0.09);
        }

        .btn-cancel-outline:active {
            transform: translateY(2px);
            box-shadow:
                inset 0 1px 0 #ffffff,
                0 2px 0 #cbd5e1;
        }

        .card-footer-version {
            margin-top: 24px;
            text-align: center;
            font-size: 0.79rem;
            color: #7c8da3;
            font-weight: 500;
            user-select: none;
        }

        @media (max-width: 900px) {
            body {
                align-items: flex-start;
                padding: 32px 18px 40px 18px;
            }
            .login-stage {
                grid-template-columns: 1fr;
                gap: 28px;
                max-width: 460px;
                margin: auto;
            }
            .clock-panel {
                padding: 6px 8px;
            }
            .clock-divider {
                margin: 18px auto 16px auto;
            }
            .login-card {
                padding: 32px 22px 24px 22px;
            }
            .pin-container {
                gap: 7px;
            }
            .pin-input {
                height: 52px;
                font-size: 1.35rem;
            }
        }
    </style>
</head>
<body>

    <div class="bg-canvas" aria-hidden="true">
        <div class="bg-orb bg-orb-1"></div>
        <div class="bg-orb bg-orb-2"></div>
        <div class="bg-orb bg-orb-3"></div>
        <div class="bg-orb bg-orb-4"></div>
        <svg class="bg-wave-svg" viewBox="0 0 1440 900" preserveAspectRatio="none">
            <defs>
                <linearGradient id="waveGrad1" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#ffffff" stop-opacity="0.72" />
                    <stop offset="100%" stop-color="#dfe0ff" stop-opacity="0.22" />
                </linearGradient>
                <linearGradient id="waveGrad2" x1="0%" y1="100%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#e8dcff" stop-opacity="0.40" />
                    <stop offset="100%" stop-color="#ffffff" stop-opacity="0.10" />
                </linearGradient>
            </defs>
            <path d="M-80,260 C210,120 430,360 760,210 C1050,80 1260,180 1520,60 L1520,0 L-80,0 Z" fill="url(#waveGrad1)" />
            <path d="M-100,640 C180,520 460,790 830,680 C1140,590 1320,730 1540,610 L1540,940 L-100,940 Z" fill="url(#waveGrad2)" />
        </svg>
        <canvas class="bg-spheres-canvas" id="bgSpheresCanvas"></canvas>
    </div>
    <div class="cursor-liquid-glow" id="cursorLiquidGlow" aria-hidden="true"></div>

    <main class="login-stage">
        <!-- Left Column: Live Clock + Date + Language Toggle + Hospital Pill -->
        <section class="clock-panel" aria-label="นาฬิกาและตัวเลือกภาษา">
            <div class="clock-time-wrap">
                <span class="clock-hm" id="clockHM">--:--</span>
                <span class="clock-sec" id="clockSec">:--</span>
            </div>
            <div class="clock-date" id="clockDate">&nbsp;</div>
            <div class="clock-weekday" id="clockWeekday">&nbsp;</div>

            <div class="clock-divider"></div>

            <div class="lang-switcher" role="group" aria-label="Language Switcher">
                <button type="button" class="lang-btn active" id="btnLangTh" data-lang="th" onclick="setPageLang('th')">
                    <svg class="flag-icon" viewBox="0 0 24 24" aria-hidden="true">
                        <clipPath id="clipTh"><circle cx="12" cy="12" r="12"/></clipPath>
                        <g clip-path="url(#clipTh)">
                            <rect width="24" height="24" fill="#A51931"/>
                            <rect y="4" width="24" height="16" fill="#F4F5F8"/>
                            <rect y="8" width="24" height="8" fill="#2D2A4A"/>
                        </g>
                    </svg>
                    <span>ภาษาไทย</span>
                </button>
                <button type="button" class="lang-btn" id="btnLangEn" data-lang="en" onclick="setPageLang('en')">
                    <svg class="flag-icon" viewBox="0 0 24 24" aria-hidden="true">
                        <clipPath id="clipEn"><circle cx="12" cy="12" r="12"/></clipPath>
                        <g clip-path="url(#clipEn)">
                            <rect width="24" height="24" fill="#012169"/>
                            <path d="M0,0 L24,24 M24,0 L0,24" stroke="#FFFFFF" stroke-width="4.5"/>
                            <path d="M0,0 L24,24 M24,0 L0,24" stroke="#C8102E" stroke-width="2.2"/>
                            <path d="M12,0 V24 M0,12 H24" stroke="#FFFFFF" stroke-width="6.5"/>
                            <path d="M12,0 V24 M0,12 H24" stroke="#C8102E" stroke-width="3.6"/>
                        </g>
                    </svg>
                    <span>English</span>
                </button>
            </div>

            <?php if ($hospital_name !== ''): ?>
            <div class="hospital-pill" title="<?= htmlspecialchars($hospital_name, ENT_QUOTES, 'UTF-8'); ?>">
                <i class="fas fa-hospital"></i>
                <span><?= htmlspecialchars($hospital_name, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <?php endif; ?>
        </section>

        <!-- Right Column: Sculpted 3D 2FA Card -->
        <div class="login-card-wrap">
        <section class="login-card" id="card3D">
            <div class="card-3d-badge">
                <i class="fas fa-key"></i>
            </div>
            <h1 class="card-title" id="txtTitle"><?= $has_pin ? 'ยืนยันตัวตน' : 'ตั้งรหัส PIN ใหม่'; ?></h1>
            <p class="card-subtitle" id="txtDesc">
                <?= $has_pin ? 'กรุณากรอกรหัส PIN 6 หลักของคุณเพื่อเข้าสู่ระบบ' : 'เพื่อความปลอดภัย กรุณาตั้งรหัส PIN 6 หลักสำหรับการเข้าใช้งานครั้งต่อไป'; ?>
            </p>

            <?php if ($pending_fullname !== ''): ?>
            <div class="user-identity-pill">
                <i class="fas fa-user-shield"></i>
                <span><?= htmlspecialchars($pending_fullname, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <?php endif; ?>

            <form action="login_2fa.php" method="POST" id="pinForm" autocomplete="off">
                <div class="pin-container">
                    <input type="password" name="pin1" class="pin-input" maxlength="1" inputmode="numeric" pattern="[0-9]" required autocomplete="one-time-code">
                    <input type="password" name="pin2" class="pin-input" maxlength="1" inputmode="numeric" pattern="[0-9]" required autocomplete="off">
                    <input type="password" name="pin3" class="pin-input" maxlength="1" inputmode="numeric" pattern="[0-9]" required autocomplete="off">
                    <input type="password" name="pin4" class="pin-input" maxlength="1" inputmode="numeric" pattern="[0-9]" required autocomplete="off">
                    <input type="password" name="pin5" class="pin-input" maxlength="1" inputmode="numeric" pattern="[0-9]" required autocomplete="off">
                    <input type="password" name="pin6" class="pin-input" maxlength="1" inputmode="numeric" pattern="[0-9]" required autocomplete="off">
                </div>

                <button type="submit" class="btn-login-primary" id="btnVerify">
                    <i class="fas fa-check-circle"></i>
                    <span id="txtBtnVerify">ยืนยัน</span>
                </button>
                <button type="button" class="btn-cancel-outline" onclick="window.parent.location.href='logout.php';">
                    <i class="fas fa-arrow-left"></i>
                    <span id="txtBtnCancel">ยกเลิก</span>
                </button>
            </form>

            <div class="card-footer-version" id="txtFooter">
                &copy; eDebtor Hospital System<?= $system_version !== '' ? ' เวอร์ชั่น ' . htmlspecialchars($system_version, ENT_QUOTES, 'UTF-8') : ''; ?>
            </div>
        </section>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        (function () {
            var HAS_PIN = <?= $has_pin ? 'true' : 'false'; ?>;
            var ERROR_CODE = <?= json_encode($error_code, JSON_UNESCAPED_UNICODE); ?>;
            var SYSTEM_VERSION = <?= json_encode($system_version, JSON_UNESCAPED_UNICODE); ?>;

            var I18N = {
                th: {
                    pageTitle: 'eDHS - ยืนยันตัวตน 2 ขั้นตอน (2FA)',
                    titleVerify: 'ยืนยันตัวตน',
                    titleSetup: 'ตั้งรหัส PIN ใหม่',
                    descVerify: 'กรุณากรอกรหัส PIN 6 หลักของคุณเพื่อเข้าสู่ระบบ',
                    descSetup: 'เพื่อความปลอดภัย กรุณาตั้งรหัส PIN 6 หลักสำหรับการเข้าใช้งานครั้งต่อไป',
                    btnVerify: 'ยืนยัน',
                    btnCancel: 'ยกเลิก',
                    footerPrefix: '© eDebtor Hospital System' + (SYSTEM_VERSION ? ' เวอร์ชั่น ' + SYSTEM_VERSION : ''),
                    months: ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'],
                    weekdays: ['วันอาทิตย์', 'วันจันทร์', 'วันอังคาร', 'วันพุธ', 'วันพฤหัสบดี', 'วันศุกร์', 'วันเสาร์'],
                    btnOk: 'ตกลง',
                    errors: {
                        pin_incomplete: { title: 'รหัส PIN ไม่ครบถ้วน', text: 'กรุณากรอกรหัส PIN ตัวเลข 6 หลักให้ครบถ้วน', icon: 'warning' },
                        pin_save_failed: { title: 'บันทึกไม่สำเร็จ', text: 'เกิดข้อผิดพลาดในการบันทึกรหัส PIN กรุณาลองใหม่', icon: 'error' },
                        pin_invalid: { title: 'รหัส PIN ไม่ถูกต้อง', text: 'กรุณาตรวจสอบรหัส PIN 6 หลักและลองใหม่อีกครั้ง', icon: 'error' }
                    }
                },
                en: {
                    pageTitle: 'eDHS - Two-Factor Verification (2FA)',
                    titleVerify: 'Verify Identity',
                    titleSetup: 'Set New PIN',
                    descVerify: 'Please enter your 6-digit PIN to sign in',
                    descSetup: 'For your security, please set a 6-digit PIN for future sign-ins',
                    btnVerify: 'Verify',
                    btnCancel: 'Cancel',
                    footerPrefix: '© eDebtor Hospital System' + (SYSTEM_VERSION ? ' Version ' + SYSTEM_VERSION : ''),
                    months: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
                    weekdays: ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
                    btnOk: 'OK',
                    errors: {
                        pin_incomplete: { title: 'Incomplete PIN', text: 'Please enter all 6 numeric digits of your PIN.', icon: 'warning' },
                        pin_save_failed: { title: 'Save Failed', text: 'Unable to save your PIN. Please try again.', icon: 'error' },
                        pin_invalid: { title: 'Incorrect PIN', text: 'The 6-digit PIN is incorrect. Please try again.', icon: 'error' }
                    }
                }
            };

            var currentLang = 'th';
            try {
                var saved = localStorage.getItem('edhs_login_lang');
                if (saved === 'th' || saved === 'en') currentLang = saved;
            } catch (e) {}

            function pad2(n) { return (n < 10 ? '0' : '') + n; }

            function updateClock() {
                var now = new Date();
                var dict = I18N[currentLang] || I18N.th;
                document.getElementById('clockHM').textContent = pad2(now.getHours()) + ':' + pad2(now.getMinutes());
                document.getElementById('clockSec').textContent = ':' + pad2(now.getSeconds());
                var yearNum = (currentLang === 'th') ? (now.getFullYear() + 543) : now.getFullYear();
                document.getElementById('clockDate').textContent = now.getDate() + ' ' + dict.months[now.getMonth()] + ' ' + yearNum;
                document.getElementById('clockWeekday').textContent = dict.weekdays[now.getDay()];
            }

            function applyLang(lang) {
                currentLang = (lang === 'en') ? 'en' : 'th';
                try { localStorage.setItem('edhs_login_lang', currentLang); } catch (e) {}
                var dict = I18N[currentLang];
                document.documentElement.lang = currentLang;
                document.title = dict.pageTitle;
                document.getElementById('txtTitle').textContent = HAS_PIN ? dict.titleVerify : dict.titleSetup;
                document.getElementById('txtDesc').textContent = HAS_PIN ? dict.descVerify : dict.descSetup;
                document.getElementById('txtBtnVerify').textContent = dict.btnVerify;
                document.getElementById('txtBtnCancel').textContent = dict.btnCancel;
                document.getElementById('txtFooter').textContent = dict.footerPrefix;
                document.getElementById('btnLangTh').classList.toggle('active', currentLang === 'th');
                document.getElementById('btnLangEn').classList.toggle('active', currentLang === 'en');
                updateClock();
            }

            window.setPageLang = applyLang;

            // PIN 6-digit enhanced UX (numeric only, paste 6 digits, auto-submit when all 6 filled)
            var form = document.getElementById('pinForm');
            var inputs = Array.prototype.slice.call(document.querySelectorAll('.pin-input'));
            var isSubmitting = false;

            function checkAutoSubmit() {
                // Auto-submit เฉพาะกรณีมี PIN เดิมแล้ว (ยืนยันตัวตน); กรณีตั้ง PIN ใหม่ให้ผู้ใช้ตรวจสอบและกดปุ่มยืนยันเอง
                if (!HAS_PIN || isSubmitting) return;
                var allFilled = inputs.every(function (inp) { return /^\d$/.test(inp.value); });
                if (allFilled) {
                    isSubmitting = true;
                    setTimeout(function () { form.submit(); }, 120);
                }
            }

            inputs.forEach(function (input, index) {
                input.addEventListener('input', function (e) {
                    var clean = (e.target.value || '').replace(/\D/g, '');
                    if (clean.length > 1) {
                        for (var k = 0; k < clean.length && (index + k) < inputs.length; k++) {
                            inputs[index + k].value = clean.charAt(k);
                            inputs[index + k].classList.add('filled');
                        }
                        var nextIdx = Math.min(index + clean.length, inputs.length - 1);
                        inputs[nextIdx].focus();
                        checkAutoSubmit();
                        return;
                    }
                    e.target.value = clean;
                    e.target.classList.toggle('filled', clean.length === 1);
                    if (clean.length === 1) {
                        if (index < inputs.length - 1) {
                            inputs[index + 1].focus();
                        } else {
                            checkAutoSubmit();
                        }
                    }
                });

                input.addEventListener('keydown', function (e) {
                    if (e.key === 'Backspace' && e.target.value === '' && index > 0) {
                        inputs[index - 1].value = '';
                        inputs[index - 1].classList.remove('filled');
                        inputs[index - 1].focus();
                    } else if (e.key === 'ArrowLeft' && index > 0) {
                        inputs[index - 1].focus();
                    } else if (e.key === 'ArrowRight' && index < inputs.length - 1) {
                        inputs[index + 1].focus();
                    }
                });

                input.addEventListener('paste', function (e) {
                    e.preventDefault();
                    var pasteText = ((e.clipboardData || window.clipboardData).getData('text') || '').replace(/\D/g, '');
                    if (!pasteText) return;
                    for (var i = 0; i < inputs.length; i++) {
                        var ch = pasteText.charAt(i) || '';
                        inputs[i].value = ch;
                        inputs[i].classList.toggle('filled', ch !== '');
                    }
                    var focusIdx = Math.min(pasteText.length, inputs.length - 1);
                    inputs[focusIdx].focus();
                    checkAutoSubmit();
                });
            });

            // Subtle 3D Card Tilt + Liquid Specular Reflection + Spring Cursor Glow
            var hasFinePointer = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;
            var card3D = document.getElementById('card3D');
            if (card3D && hasFinePointer) {
                card3D.addEventListener('mousemove', function (e) {
                    var rect = card3D.getBoundingClientRect();
                    card3D.style.setProperty('--mx', (((e.clientX - rect.left) / rect.width) * 100).toFixed(1) + '%');
                    card3D.style.setProperty('--my', (((e.clientY - rect.top) / rect.height) * 100).toFixed(1) + '%');
                    if (document.activeElement && card3D.contains(document.activeElement) && /^(INPUT|SELECT|TEXTAREA)$/.test(document.activeElement.tagName)) {
                        card3D.style.transform = 'none';
                        return;
                    }
                    var x = (e.clientX - rect.left) / rect.width - 0.5;
                    var y = (e.clientY - rect.top) / rect.height - 0.5;
                    card3D.style.transform = 'rotateX(' + (-y * 4.5).toFixed(2) + 'deg) rotateY(' + (x * 4.5).toFixed(2) + 'deg) translateY(-3px)';
                });
                card3D.addEventListener('mouseleave', function () {
                    card3D.style.transform = 'none';
                });
                card3D.addEventListener('focusin', function () {
                    card3D.style.transform = 'none';
                });
            }

            var cursorGlow = document.getElementById('cursorLiquidGlow');
            if (cursorGlow && hasFinePointer) {
                var tx = window.innerWidth * 0.5, ty = window.innerHeight * 0.5;
                var cx = tx, cy = ty, glowActive = false;
                document.addEventListener('mousemove', function (e) {
                    tx = e.clientX - 190;
                    ty = e.clientY - 190;
                    if (!glowActive) {
                        glowActive = true;
                        cursorGlow.style.opacity = '1';
                    }
                });
                document.addEventListener('mouseleave', function () {
                    glowActive = false;
                    cursorGlow.style.opacity = '0';
                });
                (function animateGlow() {
                    cx += (tx - cx) * 0.085;
                    cy += (ty - cy) * 0.085;
                    cursorGlow.style.transform = 'translate3d(' + cx.toFixed(1) + 'px,' + cy.toFixed(1) + 'px,0)';
                    requestAnimationFrame(animateGlow);
                })();
            }

            // 3-Layer Silky Minimal Waves with Translucent eDHS Purple Crest Borders (60fps)
            var spCanvas = document.getElementById('bgSpheresCanvas');
            if (spCanvas && spCanvas.getContext) {
                var spCtx = spCanvas.getContext('2d');
                var spW = 0, spH = 0, spDpr = Math.min(window.devicePixelRatio || 1, 2);
                var waveTime = 0;

                function resizeWaveCanvas() {
                    spW = window.innerWidth;
                    spH = window.innerHeight;
                    spCanvas.width = Math.floor(spW * spDpr);
                    spCanvas.height = Math.floor(spH * spDpr);
                    spCtx.setTransform(spDpr, 0, 0, spDpr, 0, 0);
                }
                resizeWaveCanvas();
                window.addEventListener('resize', resizeWaveCanvas);

                var waveLayers = [
                    { baseRatio: 0.81,  amp1: 20, freq1: 0.0034, speed1:  0.015, amp2: 9,  freq2: 0.0072, speed2:  0.010, phase: 0.6, topColor: 'rgba(139, 142, 255, 0.045)', botColor: 'rgba(139, 142, 255, 0.09)',  crestColor: 'rgba(105, 108, 255, 0.24)', crestWidth: 1.4 },
                    { baseRatio: 0.852, amp1: 23, freq1: 0.0040, speed1: -0.020, amp2: 10, freq2: 0.0082, speed2: -0.013, phase: 2.1, topColor: 'rgba(124, 127, 255, 0.07)',  botColor: 'rgba(105, 108, 255, 0.13)',  crestColor: 'rgba(105, 108, 255, 0.34)', crestWidth: 1.7 },
                    { baseRatio: 0.895, amp1: 25, freq1: 0.0036, speed1:  0.024, amp2: 11, freq2: 0.0076, speed2:  0.015, phase: 0,   topColor: 'rgba(105, 108, 255, 0.095)', botColor: 'rgba(105, 108, 255, 0.165)', crestColor: 'rgba(105, 108, 255, 0.46)', crestWidth: 2.0 }
                ];

                function getWaveY(w, x, t) {
                    return (spH * w.baseRatio)
                        + Math.sin(x * w.freq1 + t * w.speed1 + w.phase) * w.amp1
                        + Math.sin(x * w.freq2 + t * w.speed2 + w.phase + 1.4) * w.amp2;
                }

                function drawWaveLayer(w, t) {
                    var grad = spCtx.createLinearGradient(0, spH * w.baseRatio - 35, 0, spH);
                    grad.addColorStop(0, w.topColor); grad.addColorStop(1, w.botColor);
                    spCtx.beginPath();
                    spCtx.moveTo(0, spH);
                    for (var x = 0; x <= spW + 16; x += 14) spCtx.lineTo(x, getWaveY(w, x, t));
                    spCtx.lineTo(spW, spH); spCtx.closePath();
                    spCtx.fillStyle = grad; spCtx.fill();
                }

                function tickWaveScene() {
                    if (!document.hidden) {
                        spCtx.clearRect(0, 0, spW, spH);
                        waveTime += 1;
                        for (var i = 0; i < waveLayers.length; i++) drawWaveLayer(waveLayers[i], waveTime);
                    }
                    requestAnimationFrame(tickWaveScene);
                }
                tickWaveScene();
            }

            applyLang(currentLang);
            setInterval(updateClock, 1000);

            if (ERROR_CODE) {
                var dictErr = I18N[currentLang] || I18N.th;
                var errInfo = dictErr.errors[ERROR_CODE];
                if (errInfo) {
                    Swal.fire({
                        icon: errInfo.icon,
                        title: errInfo.title,
                        text: errInfo.text,
                        confirmButtonText: dictErr.btnOk,
                        confirmButtonColor: '#696cff'
                    }).then(function () {
                        if (inputs.length > 0) inputs[0].focus();
                    });
                }
            } else if (inputs.length > 0) {
                inputs[0].focus();
            }
        })();
    </script>
</body>
</html>
