<?php
if (session_status() === PHP_SESSION_NONE) {
    if (!@session_start()) {
        // กรณีไฟล์ Session เดิมติด Lock บน Windows หลัง Logout ให้สร้าง Session ID ใหม่ทันที
        @session_id(bin2hex(random_bytes(16)));
        @session_start();
    }
}
include './database_config/config.php';

$login_error_code = '';
$preserved_username = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? ''; // do not trim or htmlspecialchars passwords to preserve integrity
    $preserved_username = $username;

    $stmt = $conn->prepare("SELECT id, fullname, password, role, status FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if ($user['status'] !== 'approved') {
            $login_error_code = 'not_approved';
        } elseif (password_verify($password, $user['password'])) {
            $_SESSION['2fa_pending_user_id'] = $user['id'];
            $_SESSION['2fa_pending_role'] = $user['role'];
            $_SESSION['2fa_pending_fullname'] = $user['fullname'];
            // พาไปหน้ากรอก PIN 6 หลัก
            echo "<script>
                    window.location.href = 'login_2fa.php';
                  </script>";
            exit();
        } else {
            if (function_exists('system_log')) {
                system_log($conn, 'ระบบสมาชิก', 'LOGIN_FAILED', "เข้าสู่ระบบไม่สำเร็จ (รหัสผ่านผิด) สำหรับผู้ใช้: $username");
            }
            session_unset();
            $login_error_code = 'wrong_password';
        }
    } else {
        if (function_exists('system_log')) {
            system_log($conn, 'ระบบสมาชิก', 'LOGIN_FAILED', "เข้าสู่ระบบไม่สำเร็จ (ไม่พบชื่อผู้ใช้: $username)");
        }
        $login_error_code = 'user_not_found';
    }
}

$hospital_name = trim((string)($configData['hospital'] ?? ''));
$system_version = function_exists('get_system_version') ? get_system_version() : '';
$system_changelog = function_exists('get_system_changelog') ? get_system_changelog() : [];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>eDebtor Hospital System (eDHS) - เข้าสู่ระบบ</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="../assets/img/favicon/favicon.ico" />

    <style media="screen">
        :root {
            --brand-deep: #3b3ca6;
            --brand-primary: #696cff;
            --brand-primary-hover: #5658e8;
            --brand-soft: #f0f1ff;
            --text-dark: #2c344e;
            --text-muted: #64708a;
            --text-light: #94a3b8;
            --border-input: #dcdff2;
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

        /* ป้องกันฟอนต์ไอคอน Font Awesome และ Boxicons ไม่ให้ถูกทับ */
        .fa, .fas, .far, .fal, .fad, .fab,
        .fa:before, .fas:before, .far:before, .fal:before, .fad:before, .fab:before,
        i[class*="fa-"], i[class*="fa-"]:before {
            font-family: 'Font Awesome 5 Free' !important;
        }
        .fab, .fab:before {
            font-family: 'Font Awesome 5 Brands' !important;
        }
        .bx, .bxs, .bxl, [class^="bx-"], [class*=" bx-"],
        .bx:before, .bxs:before, .bxl:before,
        i[class*="bx-"], i[class*="bx-"]:before {
            font-family: 'boxicons' !important;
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
            0% {
                transform: translate3d(0, 0, 0) scale(1) rotate(0deg);
                border-radius: 42% 58% 63% 37% / 45% 52% 48% 55%;
            }
            50% {
                transform: translate3d(34px, -22px, 0) scale(1.08) rotate(8deg);
                border-radius: 58% 42% 44% 56% / 56% 38% 62% 44%;
            }
            100% {
                transform: translate3d(-18px, 28px, 0) scale(0.97) rotate(-6deg);
                border-radius: 48% 52% 57% 43% / 40% 60% 40% 60%;
            }
        }

        @keyframes liquidMorphB {
            0% {
                transform: translate3d(0, 0, 0) scale(1) rotate(0deg);
                border-radius: 55% 45% 40% 60% / 50% 60% 40% 50%;
            }
            50% {
                transform: translate3d(-30px, -28px, 0) scale(1.09) rotate(-9deg);
                border-radius: 38% 62% 55% 45% / 42% 48% 52% 58%;
            }
            100% {
                transform: translate3d(26px, 18px, 0) scale(1.03) rotate(7deg);
                border-radius: 60% 40% 48% 52% / 55% 45% 55% 45%;
            }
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

        /* Main 2-Column Split Layout */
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

        /* Left Column: Real-Time Clock + Date + Language Toggle */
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

        /* Pill Language Switcher (Crisp White Recessed Track + Raised 3D Pill) */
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

        /* Right Column: Crisp Pure-White 3D Card */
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
            padding: 40px 38px 30px 38px;
            overflow: hidden;
            transform-style: preserve-3d;
            transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.28s ease;
        }

        /* Subtle Pure-White Specular Rim + Dynamic Mouse Sheen */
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

        .login-card > * {
            position: relative;
            z-index: 1;
        }

        .login-card:hover {
            box-shadow:
                inset 0 2px 0 #ffffff,
                inset 0 -3px 8px rgba(105, 108, 255, 0.05),
                0 20px 36px -6px rgba(59, 60, 166, 0.14),
                0 38px 78px -12px rgba(59, 60, 166, 0.22);
        }

        .card-header-block {
            margin-bottom: 26px;
            text-align: center;
            user-select: none;
        }

        .card-title {
            font-family: 'Plus Jakarta Sans', 'Noto Sans Thai', sans-serif !important;
            font-size: 2.05rem;
            font-weight: 800;
            color: var(--brand-deep);
            letter-spacing: -0.02em;
            line-height: 1.18;
            margin-bottom: 6px;
            text-shadow:
                0 1.5px 0 rgba(255, 255, 255, 0.9),
                0 4px 10px rgba(59, 60, 166, 0.14);
        }

        .card-subtitle {
            font-size: 0.98rem;
            font-weight: 400;
            color: var(--text-muted);
            line-height: 1.45;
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
            font-size: 0.82rem;
            color: var(--brand-primary);
            flex-shrink: 0;
        }

        .hospital-pill span {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Field Row with Sculpted 3D Icon Badge */
        .field-row {
            display: grid;
            grid-template-columns: 34px minmax(0, 1fr);
            column-gap: 12px;
            align-items: start;
            margin-bottom: 18px;
        }

        .field-icon {
            width: 34px;
            height: 34px;
            margin-top: 22px;
            border-radius: 10px;
            background: linear-gradient(180deg, #f9f9ff 0%, #eeeffe 100%);
            border: 1px solid #dcdefc;
            border-bottom: 2.5px solid #cacdfb;
            box-shadow:
                inset 0 1px 0 #ffffff,
                0 4px 10px rgba(59, 60, 166, 0.08);
            font-size: 0.95rem;
            color: #5f61e6;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .field-control label {
            display: block;
            font-size: 0.84rem;
            font-weight: 700;
            color: #32395e;
            letter-spacing: 0.02em;
            margin-bottom: 7px;
        }

        .input-box {
            position: relative;
            width: 100%;
        }

        .input-box input {
            display: block;
            width: 100%;
            height: 46px;
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.78) 0%, rgba(255, 255, 255, 0.90) 100%);
            border: 1.5px solid rgba(212, 215, 245, 0.92);
            border-radius: 12px;
            padding: 0 15px;
            font-size: 0.95rem;
            font-weight: 400;
            color: var(--text-dark);
            box-shadow:
                inset 0 2px 5px rgba(59, 60, 166, 0.06),
                0 1px 0 rgba(255, 255, 255, 0.95);
            transition: border-color 0.22s ease, box-shadow 0.22s ease, background-color 0.22s ease, transform 0.22s ease;
        }

        .input-box input.has-toggle {
            padding-right: 44px;
        }

        .input-box input::placeholder {
            color: #adb4c7;
        }

        .input-box input:focus {
            outline: none;
            background: #ffffff;
            border-color: var(--brand-primary);
            box-shadow:
                inset 0 1px 3px rgba(105, 108, 255, 0.08),
                0 0 0 4px rgba(105, 108, 255, 0.15),
                0 4px 12px rgba(105, 108, 255, 0.12);
        }

        .toggle-pw-btn {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            color: #94a3b8;
            font-size: 1rem;
            cursor: pointer;
            padding: 4px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: color 0.2s ease;
        }

        .toggle-pw-btn:hover {
            color: var(--brand-primary);
        }

        /* Tactile 3D Liquid Push Buttons with Specular Sheen */
        .btn-login-primary {
            position: relative;
            overflow: hidden;
            margin-top: 12px;
            width: 100%;
            height: 50px;
            border: none;
            border-radius: 13px;
            background: linear-gradient(180deg, #7f82ff 0%, #696cff 55%, #5558e6 100%);
            color: #ffffff;
            font-size: 1.04rem;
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

        .btn-register-outline {
            margin-top: 16px;
            width: 100%;
            height: 48px;
            border: 1.5px solid #696cff;
            border-radius: 13px;
            background: linear-gradient(180deg, #ffffff 0%, #f6f6ff 100%);
            color: #5658e8;
            font-size: 0.98rem;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            box-shadow:
                inset 0 1.5px 0 #ffffff,
                0 4px 0 #c8caff,
                0 8px 18px rgba(105, 108, 255, 0.14);
            transition: background-color 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
        }

        .btn-register-outline:hover {
            background: linear-gradient(180deg, #ffffff 0%, #ededff 100%);
            transform: translateY(-2px);
            box-shadow:
                inset 0 1.5px 0 #ffffff,
                0 6px 0 #bfc1ff,
                0 12px 22px rgba(105, 108, 255, 0.20);
        }

        .btn-register-outline:active {
            transform: translateY(2px);
            box-shadow:
                inset 0 1px 0 #ffffff,
                0 2px 0 #c8caff,
                0 4px 10px rgba(105, 108, 255, 0.14);
        }

        /* Card Footer */
        .card-footer-version {
            margin-top: 26px;
            text-align: center;
            font-size: 0.79rem;
            color: #7c8da3;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            cursor: pointer;
            transition: color 0.2s ease;
        }

        .card-footer-version:hover {
            color: var(--brand-deep);
        }

        .card-footer-version i {
            color: #696cff;
            font-size: 0.85rem;
        }

        /* Responsive */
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
                padding: 32px 26px 26px 26px;
            }
        }
    </style>
</head>
<body>

    <!-- Flowing Liquid Aurora Background -->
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
        <!-- Left Column: Live Clock + Date + Language Toggle -->
        <section class="clock-panel" aria-label="นาฬิกาและตัวเลือกภาษา">
            <div class="clock-time-wrap">
                <span class="clock-hm" id="clockHM">--:--</span>
                <span class="clock-sec" id="clockSec">:--</span>
            </div>
            <div class="clock-date" id="clockDate">&nbsp;</div>
            <div class="clock-weekday" id="clockWeekday">&nbsp;</div>

            <div class="clock-divider"></div>

            <div class="lang-switcher" role="group" aria-label="Language Switcher">
                <button type="button" class="lang-btn active" id="btnLangTh" data-lang="th" onclick="setLoginLang('th')">
                    <!-- Circular Thailand Flag SVG -->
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
                <button type="button" class="lang-btn" id="btnLangEn" data-lang="en" onclick="setLoginLang('en')">
                    <!-- Circular UK Flag SVG -->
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

        <!-- Right Column: Sculpted 3D Login Card -->
        <div class="login-card-wrap">
        <section class="login-card" id="loginCard3D">
            <div class="card-header-block">
                <h1 class="card-title">eDHS</h1>
                <p class="card-subtitle" id="txtSubtitle">ระบบบริหารจัดการลูกหนี้โรงพยาบาล</p>
            </div>

            <form action="./login.php" method="POST" autocomplete="off" id="loginForm">
                <div class="field-row">
                    <div class="field-icon"><i class="fas fa-user"></i></div>
                    <div class="field-control">
                        <label for="username" id="lblUsername">ชื่อผู้ใช้ (USERNAME)</label>
                        <div class="input-box">
                            <input type="text" id="username" name="username"
                                   value="<?= htmlspecialchars($preserved_username, ENT_QUOTES, 'UTF-8'); ?>"
                                   placeholder="ระบุชื่อผู้ใช้ของคุณ" required autocomplete="off" autofocus>
                        </div>
                    </div>
                </div>

                <div class="field-row">
                    <div class="field-icon"><i class="fas fa-lock"></i></div>
                    <div class="field-control">
                        <label for="password" id="lblPassword">รหัสผ่าน (PASSWORD)</label>
                        <div class="input-box">
                            <input type="password" id="password" name="password" class="has-toggle"
                                   placeholder="ระบุรหัสผ่านของคุณ" required autocomplete="new-password">
                            <button type="button" class="toggle-pw-btn" id="togglePassword" aria-label="แสดง/ซ่อนรหัสผ่าน">
                                <i class="fas fa-eye" id="togglePasswordIcon"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn-login-primary" id="btnSubmit">
                    <i class="fas fa-sign-in-alt"></i>
                    <span id="txtBtnLogin">เข้าสู่ระบบ</span>
                </button>

                <a href="register.php" class="btn-register-outline">
                    <i class="fas fa-user-plus"></i>
                    <span id="txtBtnRegister">สมัครสมาชิก</span>
                </a>
            </form>

            <div class="card-footer-version" id="btnShowChangelog" onclick="showChangelog()" title="คลิกเพื่อดูประวัติการอัปเดตระบบ">
                <i class="fas fa-info-circle"></i>
                <span id="txtVersionFooter">&copy; eDebtor Hospital System เวอร์ชั่น <?= htmlspecialchars($system_version, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
        </section>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        (function () {
            var SYSTEM_VERSION = <?= json_encode($system_version, JSON_UNESCAPED_UNICODE); ?>;
            var RELEASES = <?= json_encode($system_changelog, JSON_UNESCAPED_UNICODE); ?>;
            var LOGIN_ERROR_CODE = <?= json_encode($login_error_code, JSON_UNESCAPED_UNICODE); ?>;

            var I18N = {
                th: {
                    pageTitle: 'eDebtor Hospital System (eDHS) - เข้าสู่ระบบ',
                    subtitle: 'ระบบบริหารจัดการลูกหนี้โรงพยาบาล',
                    lblUsername: 'ชื่อผู้ใช้ (USERNAME)',
                    phUsername: 'ระบุชื่อผู้ใช้ของคุณ',
                    lblPassword: 'รหัสผ่าน (PASSWORD)',
                    phPassword: 'ระบุรหัสผ่านของคุณ',
                    btnLogin: 'เข้าสู่ระบบ',
                    btnRegister: 'สมัครสมาชิก',
                    versionPrefix: '© eDebtor Hospital System เวอร์ชั่น ',
                    versionTooltip: 'คลิกเพื่อดูประวัติการอัปเดตระบบ',
                    changelogTitle: 'ประวัติการอัปเดตระบบ (eDHS)',
                    changelogEmpty: 'ไม่มีข้อมูลการอัปเดต',
                    btnClose: 'ปิดหน้าต่าง',
                    months: ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'],
                    weekdays: ['วันอาทิตย์', 'วันจันทร์', 'วันอังคาร', 'วันพุธ', 'วันพฤหัสบดี', 'วันศุกร์', 'วันเสาร์'],
                    errors: {
                        not_approved: {
                            title: 'บัญชีรอการอนุมัติ',
                            text: 'บัญชีของคุณยังไม่ได้รับการอนุมัติ กรุณาติดต่อผู้ดูแลระบบ',
                            icon: 'warning'
                        },
                        wrong_password: {
                            title: 'เข้าสู่ระบบไม่สำเร็จ',
                            text: 'รหัสผ่านไม่ถูกต้อง กรุณาตรวจสอบและลองใหม่อีกครั้ง',
                            icon: 'error'
                        },
                        user_not_found: {
                            title: 'ไม่พบชื่อผู้ใช้งาน',
                            text: 'ไม่พบชื่อผู้ใช้งานนี้ในระบบ กรุณาตรวจสอบอีกครั้ง',
                            icon: 'error'
                        }
                    },
                    btnOk: 'ตกลง',
                    logoutSuccess: 'ออกจากระบบเรียบร้อยแล้ว'
                },
                en: {
                    pageTitle: 'eDebtor Hospital System (eDHS) - Sign In',
                    subtitle: 'Hospital Debtor Management System',
                    lblUsername: 'USERNAME',
                    phUsername: 'Enter your username',
                    lblPassword: 'PASSWORD',
                    phPassword: 'Enter your password',
                    btnLogin: 'Sign In',
                    btnRegister: 'Register',
                    versionPrefix: '© eDebtor Hospital System Version ',
                    versionTooltip: 'Click to view system changelog',
                    changelogTitle: 'System Changelog (eDHS)',
                    changelogEmpty: 'No release history available',
                    btnClose: 'Close',
                    months: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
                    weekdays: ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
                    errors: {
                        not_approved: {
                            title: 'Account Pending Approval',
                            text: 'Your account has not been approved yet. Please contact the system administrator.',
                            icon: 'warning'
                        },
                        wrong_password: {
                            title: 'Sign In Failed',
                            text: 'Incorrect password. Please check your credentials and try again.',
                            icon: 'error'
                        },
                        user_not_found: {
                            title: 'User Not Found',
                            text: 'This username does not exist in the system. Please check and try again.',
                            icon: 'error'
                        }
                    },
                    btnOk: 'OK',
                    logoutSuccess: 'Signed out successfully'
                }
            };

            var currentLang = 'th';
            try {
                var saved = localStorage.getItem('edhs_login_lang');
                if (saved === 'th' || saved === 'en') {
                    currentLang = saved;
                }
            } catch (e) {}

            function pad2(n) {
                return (n < 10 ? '0' : '') + n;
            }

            function updateClock() {
                var now = new Date();
                var dict = I18N[currentLang] || I18N.th;
                var h = pad2(now.getHours());
                var m = pad2(now.getMinutes());
                var s = pad2(now.getSeconds());

                document.getElementById('clockHM').textContent = h + ':' + m;
                document.getElementById('clockSec').textContent = ':' + s;

                var day = now.getDate();
                var monthName = dict.months[now.getMonth()];
                var yearNum = (currentLang === 'th') ? (now.getFullYear() + 543) : now.getFullYear();
                document.getElementById('clockDate').textContent = day + ' ' + monthName + ' ' + yearNum;
                document.getElementById('clockWeekday').textContent = dict.weekdays[now.getDay()];
            }

            function applyLang(lang) {
                currentLang = (lang === 'en') ? 'en' : 'th';
                try {
                    localStorage.setItem('edhs_login_lang', currentLang);
                } catch (e) {}

                var dict = I18N[currentLang];
                document.documentElement.lang = currentLang;
                document.title = dict.pageTitle;
                document.getElementById('txtSubtitle').textContent = dict.subtitle;
                document.getElementById('lblUsername').textContent = dict.lblUsername;
                document.getElementById('username').placeholder = dict.phUsername;
                document.getElementById('lblPassword').textContent = dict.lblPassword;
                document.getElementById('password').placeholder = dict.phPassword;
                document.getElementById('txtBtnLogin').textContent = dict.btnLogin;
                document.getElementById('txtBtnRegister').textContent = dict.btnRegister;
                document.getElementById('txtVersionFooter').textContent = dict.versionPrefix + SYSTEM_VERSION;
                document.getElementById('btnShowChangelog').title = dict.versionTooltip;

                document.getElementById('btnLangTh').classList.toggle('active', currentLang === 'th');
                document.getElementById('btnLangEn').classList.toggle('active', currentLang === 'en');

                updateClock();
            }

            window.setLoginLang = applyLang;

            // Password visibility toggle
            var toggleBtn = document.getElementById('togglePassword');
            var passwordInput = document.getElementById('password');
            var toggleIcon = document.getElementById('togglePasswordIcon');
            if (toggleBtn && passwordInput && toggleIcon) {
                toggleBtn.addEventListener('click', function () {
                    var isPw = passwordInput.getAttribute('type') === 'password';
                    passwordInput.setAttribute('type', isPw ? 'text' : 'password');
                    toggleIcon.classList.toggle('fa-eye', !isPw);
                    toggleIcon.classList.toggle('fa-eye-slash', isPw);
                });
            }

            function escHtml(str) {
                return String(str == null ? '' : str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            // System Changelog Modal
            window.showChangelog = function () {
                var dict = I18N[currentLang] || I18N.th;
                var htmlContent = '<div style="text-align: left; max-height: 380px; overflow-y: auto; padding-right: 5px; font-family: inherit;">';
                if (RELEASES && RELEASES.length > 0) {
                    RELEASES.forEach(function (rel, idx) {
                        var isLatest = (idx === 0);
                        htmlContent += '<div style="margin-bottom: 14px; padding: 12px 14px; border-radius: 10px; background: ' + (isLatest ? '#f0f1ff; border: 1px solid #d0d2ff;' : '#f8fafc; border: 1px solid #e2e8f0;') + '">';
                        htmlContent += '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">';
                        htmlContent += '<span style="font-weight: 700; color: #3b3ca6; font-size: 14px;"><i class="fas fa-code-branch" style="color: #696cff; margin-right: 6px;"></i>v' + escHtml(rel.version) + '</span>';
                        htmlContent += '<small style="color: #64748b; font-size: 12px;">' + escHtml(rel.date || '') + '</small>';
                        htmlContent += '</div>';
                        htmlContent += '<div style="font-size: 13px; font-weight: 600; color: #1e3a5f; margin-bottom: 6px;">' + escHtml(rel.title || '') + '</div>';
                        if (rel.changes && rel.changes.length > 0) {
                            htmlContent += '<ul style="margin: 0; padding-left: 18px; font-size: 12.5px; color: #475569;">';
                            rel.changes.forEach(function (c) {
                                htmlContent += '<li style="margin-bottom: 4px;"><strong>[' + escHtml(c.tag) + ']</strong> ' + escHtml(c.description) + '</li>';
                            });
                            htmlContent += '</ul>';
                        }
                        htmlContent += '</div>';
                    });
                } else {
                    htmlContent += '<p style="text-align: center; color: #94a3b8;">' + dict.changelogEmpty + '</p>';
                }
                htmlContent += '</div>';

                Swal.fire({
                    title: dict.changelogTitle,
                    html: htmlContent,
                    icon: 'info',
                    confirmButtonText: dict.btnClose,
                    confirmButtonColor: '#696cff',
                    width: 640
                });
            };

            // Subtle Interactive 3D Card Tilt + Liquid Specular Reflection + Spring Cursor Glow
            var hasFinePointer = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;
            var card3D = document.getElementById('loginCard3D');
            if (card3D && hasFinePointer) {
                card3D.addEventListener('mousemove', function (e) {
                    var rect = card3D.getBoundingClientRect();
                    var px = ((e.clientX - rect.left) / rect.width) * 100;
                    var py = ((e.clientY - rect.top) / rect.height) * 100;
                    card3D.style.setProperty('--mx', px.toFixed(1) + '%');
                    card3D.style.setProperty('--my', py.toFixed(1) + '%');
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
                    {
                        baseRatio: 0.81,
                        amp1: 20, freq1: 0.0034, speed1: 0.015,
                        amp2: 9,  freq2: 0.0072, speed2: 0.010,
                        phase: 0.6,
                        topColor: 'rgba(139, 142, 255, 0.045)',
                        botColor: 'rgba(139, 142, 255, 0.09)',
                        crestColor: 'rgba(105, 108, 255, 0.24)',
                        crestWidth: 1.4
                    },
                    {
                        baseRatio: 0.852,
                        amp1: 23, freq1: 0.0040, speed1: -0.020,
                        amp2: 10, freq2: 0.0082, speed2: -0.013,
                        phase: 2.1,
                        topColor: 'rgba(124, 127, 255, 0.07)',
                        botColor: 'rgba(105, 108, 255, 0.13)',
                        crestColor: 'rgba(105, 108, 255, 0.34)',
                        crestWidth: 1.7
                    },
                    {
                        baseRatio: 0.895,
                        amp1: 25, freq1: 0.0036, speed1: 0.024,
                        amp2: 11, freq2: 0.0076, speed2: 0.015,
                        phase: 0,
                        topColor: 'rgba(105, 108, 255, 0.095)',
                        botColor: 'rgba(105, 108, 255, 0.165)',
                        crestColor: 'rgba(105, 108, 255, 0.46)',
                        crestWidth: 2.0
                    }
                ];

                function getWaveY(w, x, t) {
                    return (spH * w.baseRatio)
                        + Math.sin(x * w.freq1 + t * w.speed1 + w.phase) * w.amp1
                        + Math.sin(x * w.freq2 + t * w.speed2 + w.phase + 1.4) * w.amp2;
                }

                function drawWaveLayer(w, t) {
                    var grad = spCtx.createLinearGradient(0, spH * w.baseRatio - 35, 0, spH);
                    grad.addColorStop(0, w.topColor);
                    grad.addColorStop(1, w.botColor);

                    spCtx.beginPath();
                    spCtx.moveTo(0, spH);
                    for (var x = 0; x <= spW + 16; x += 14) {
                        spCtx.lineTo(x, getWaveY(w, x, t));
                    }
                    spCtx.lineTo(spW, spH);
                    spCtx.closePath();
                    spCtx.fillStyle = grad;
                    spCtx.fill();
                }

                function tickWaveScene() {
                    if (!document.hidden) {
                        spCtx.clearRect(0, 0, spW, spH);
                        waveTime += 1;
                        for (var i = 0; i < waveLayers.length; i++) {
                            drawWaveLayer(waveLayers[i], waveTime);
                        }
                    }
                    requestAnimationFrame(tickWaveScene);
                }
                tickWaveScene();
            }

            // Initialize language & live clock
            applyLang(currentLang);
            setInterval(updateClock, 1000);

            // Show login error via SweetAlert2 (if any)
            if (LOGIN_ERROR_CODE) {
                var dictErr = I18N[currentLang] || I18N.th;
                var errInfo = dictErr.errors[LOGIN_ERROR_CODE];
                if (errInfo) {
                    Swal.fire({
                        icon: errInfo.icon,
                        title: errInfo.title,
                        text: errInfo.text,
                        confirmButtonText: dictErr.btnOk,
                        confirmButtonColor: '#696cff'
                    }).then(function () {
                        if (LOGIN_ERROR_CODE === 'wrong_password' && passwordInput) {
                            passwordInput.focus();
                        }
                    });
                }
            }
            // Show subtle toast on logout=success
            try {
                var urlParams = new URLSearchParams(window.location.search);
                if (urlParams.get('logout') === 'success' && !LOGIN_ERROR_CODE) {
                    var dictOut = I18N[currentLang] || I18N.th;
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: dictOut.logoutSuccess,
                        showConfirmButton: false,
                        timer: 2600,
                        timerProgressBar: true
                    });
                    if (window.history && window.history.replaceState) {
                        window.history.replaceState({}, document.title, window.location.pathname);
                    }
                }
            } catch (e) {}
        })();
    </script>
</body>
</html>
