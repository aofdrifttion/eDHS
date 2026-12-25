<?php
include './database_config/config.php';

$status_code = '';
$preserved_fullname = '';
$preserved_username = '';
$preserved_role = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username'] ?? '');
    $password_raw = $_POST['password'] ?? '';
    $fullname = trim($_POST['fullname'] ?? '');
    $role = trim($_POST['role'] ?? '');
    $pin_code = trim($_POST['pin_code'] ?? '');

    $preserved_fullname = $fullname;
    $preserved_username = $username;
    $preserved_role = $role;

    $allowed_roles = ['insurance', 'finance', 'accounting'];

    if ($fullname === '' || $username === '' || $password_raw === '' || !in_array($role, $allowed_roles, true)) {
        $status_code = 'invalid_input';
    } elseif (strlen($pin_code) === 6 && ctype_digit($pin_code)) {
        $password = password_hash($password_raw, PASSWORD_DEFAULT);
        $hashed_pin = password_hash($pin_code, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO users (username, password, fullname, role, status, pin_code) VALUES (?, ?, ?, ?, 'pending', ?)");
        $stmt->bind_param("sssss", $username, $password, $fullname, $role, $hashed_pin);

        try {
            if ($stmt->execute()) {
                $status_code = 'success';
                $preserved_fullname = '';
                $preserved_username = '';
                $preserved_role = '';
            } else {
                $status_code = ($conn->errno === 1062) ? 'duplicate_user' : 'db_error';
            }
        } catch (Throwable $e) {
            $status_code = ($conn->errno === 1062 || stripos($e->getMessage(), 'Duplicate') !== false) ? 'duplicate_user' : 'db_error';
        }
    } else {
        $status_code = 'invalid_pin';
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
    <title>สมัครสมาชิก - eDHS</title>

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
            min-height: 100%;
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
            opacity: 0.58;
            animation: waveBreath 14s ease-in-out infinite alternate;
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
            max-width: 1120px;
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 480px);
            align-items: center;
            gap: 52px;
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
            font-size: clamp(4.2rem, 7.4vw, 6.2rem);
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
            font-size: clamp(1.9rem, 3vw, 2.6rem);
            font-weight: 700;
            color: #696cff;
            margin-left: 6px;
            font-variant-numeric: tabular-nums;
            text-shadow:
                0 1.5px 0 rgba(255, 255, 255, 0.85),
                0 5px 14px rgba(105, 108, 255, 0.24);
        }

        .clock-date {
            font-size: clamp(1.45rem, 2.3vw, 2rem);
            font-weight: 700;
            color: var(--brand-deep);
            letter-spacing: -0.01em;
            margin-bottom: 8px;
            text-shadow:
                0 1.5px 0 rgba(255, 255, 255, 0.9),
                0 6px 14px rgba(59, 60, 166, 0.14);
        }

        .clock-weekday {
            font-size: clamp(1.1rem, 1.55vw, 1.35rem);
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
            background: linear-gradient(160deg, rgba(255, 255, 255, 0.68) 0%, rgba(244, 244, 255, 0.52) 100%);
            backdrop-filter: blur(22px) saturate(180%);
            -webkit-backdrop-filter: blur(22px) saturate(180%);
            padding: 6px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.85);
            box-shadow:
                inset 0 2px 4px rgba(255, 255, 255, 0.75),
                inset 0 -2px 5px rgba(59, 60, 166, 0.08),
                0 12px 28px rgba(59, 60, 166, 0.12),
                0 3px 0 rgba(207, 209, 250, 0.78);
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
            background: linear-gradient(155deg, rgba(255, 255, 255, 0.72) 0%, rgba(243, 243, 255, 0.54) 100%);
            backdrop-filter: blur(20px) saturate(175%);
            -webkit-backdrop-filter: blur(20px) saturate(175%);
            color: var(--brand-deep);
            border: 1px solid rgba(255, 255, 255, 0.88);
            border-bottom: 3px solid rgba(202, 205, 251, 0.85);
            border-radius: 999px;
            font-size: 0.88rem;
            font-weight: 600;
            max-width: 100%;
            box-shadow:
                inset 0 1.5px 1px rgba(255, 255, 255, 0.92),
                0 10px 24px rgba(59, 60, 166, 0.10);
        }

        .hospital-pill i {
            font-size: 0.85rem;
            color: var(--brand-primary);
            flex-shrink: 0;
        }

        /* Right Column: Balanced Liquid Glass 3D Register Card */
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
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.70) 0%, rgba(247, 248, 255, 0.56) 52%, rgba(255, 255, 255, 0.66) 100%);
            backdrop-filter: blur(28px) saturate(185%);
            -webkit-backdrop-filter: blur(28px) saturate(185%);
            border: 1.5px solid rgba(255, 255, 255, 0.84);
            border-bottom: 4.5px solid rgba(199, 202, 252, 0.85);
            border-radius: 26px;
            box-shadow:
                inset 0 2px 2px rgba(255, 255, 255, 0.96),
                inset 1px 0 1px rgba(255, 255, 255, 0.75),
                inset 0 -4px 12px rgba(105, 108, 255, 0.07),
                0 14px 28px -6px rgba(59, 60, 166, 0.12),
                0 32px 68px -12px rgba(59, 60, 166, 0.20);
            padding: 32px 34px 26px 34px;
            overflow: hidden;
            transform-style: preserve-3d;
            transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.28s ease;
        }

        .login-card::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: inherit;
            background: linear-gradient(130deg, rgba(255, 255, 255, 0.62) 0%, rgba(255, 255, 255, 0.12) 28%, rgba(255, 255, 255, 0) 58%, rgba(165, 168, 255, 0.14) 100%);
            pointer-events: none;
            z-index: 0;
        }

        .login-card::after {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: inherit;
            background: radial-gradient(360px circle at var(--mx) var(--my), rgba(255, 255, 255, 0.55) 0%, rgba(165, 168, 255, 0.10) 42%, rgba(255, 255, 255, 0) 72%);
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

        .card-header-row {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 22px;
            user-select: none;
        }

        .card-3d-badge {
            width: 54px;
            height: 54px;
            flex-shrink: 0;
            border-radius: 16px;
            background: linear-gradient(180deg, #f3f4ff 0%, #e2e3ff 100%);
            border: 1px solid #ffffff;
            border-bottom: 3.5px solid #c3c5ff;
            box-shadow:
                inset 0 2px 2px #ffffff,
                0 8px 18px rgba(105, 108, 255, 0.22);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            color: var(--brand-primary);
        }

        .card-title {
            font-family: 'Plus Jakarta Sans', 'Noto Sans Thai', sans-serif !important;
            font-size: 1.65rem;
            font-weight: 800;
            color: var(--brand-deep);
            letter-spacing: -0.02em;
            line-height: 1.18;
            margin-bottom: 3px;
            text-shadow:
                0 1.5px 0 rgba(255, 255, 255, 0.9),
                0 4px 10px rgba(59, 60, 166, 0.14);
        }

        .card-subtitle {
            font-size: 0.9rem;
            color: var(--text-muted);
        }

        /* Field Row with Sculpted 3D Icon Badge */
        .field-row {
            display: grid;
            grid-template-columns: 34px minmax(0, 1fr);
            column-gap: 12px;
            align-items: start;
            margin-bottom: 14px;
        }

        .field-icon {
            width: 34px;
            height: 34px;
            margin-top: 21px;
            border-radius: 10px;
            background: linear-gradient(180deg, #f9f9ff 0%, #eeeffe 100%);
            border: 1px solid #dcdefc;
            border-bottom: 2.5px solid #cacdfb;
            box-shadow:
                inset 0 1px 0 #ffffff,
                0 4px 10px rgba(59, 60, 166, 0.08);
            font-size: 0.92rem;
            color: #5f61e6;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .field-control label {
            display: block;
            font-size: 0.82rem;
            font-weight: 700;
            color: #32395e;
            letter-spacing: 0.015em;
            margin-bottom: 6px;
        }

        .label-hint {
            font-weight: 400;
            color: #8494aa;
            font-size: 0.78rem;
        }

        .input-box {
            position: relative;
            width: 100%;
        }

        .input-box input,
        .input-box select {
            display: block;
            width: 100%;
            height: 44px;
            background: linear-gradient(180deg, #f9f9ff 0%, #ffffff 35%);
            border: 1.5px solid #dcdff2;
            border-radius: 11px;
            padding: 0 14px;
            font-size: 0.93rem;
            font-weight: 400;
            color: var(--text-dark);
            box-shadow:
                inset 0 2px 5px rgba(59, 60, 166, 0.07),
                0 1px 0 rgba(255, 255, 255, 0.95);
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
        }

        .input-box select {
            appearance: none;
            -webkit-appearance: none;
            padding-right: 38px;
            cursor: pointer;
        }

        .input-box input.has-toggle {
            padding-right: 42px;
        }

        .input-box input.pin-field {
            letter-spacing: 0.28em;
            font-weight: 600;
        }

        .input-box input::placeholder {
            color: #adb8c7;
            letter-spacing: normal;
            font-weight: 400;
        }

        .input-box input:focus,
        .input-box select:focus {
            outline: none;
            background: #ffffff;
            border-color: var(--brand-primary);
            box-shadow:
                inset 0 1px 3px rgba(105, 108, 255, 0.08),
                0 0 0 4px rgba(105, 108, 255, 0.15),
                0 4px 12px rgba(105, 108, 255, 0.12);
        }

        .toggle-pw-btn,
        .select-caret {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            color: #94a3b8;
            font-size: 0.95rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .toggle-pw-btn {
            cursor: pointer;
            padding: 4px;
            transition: color 0.2s ease;
        }

        .toggle-pw-btn:hover {
            color: var(--brand-primary);
        }

        .select-caret {
            pointer-events: none;
            font-size: 0.8rem;
        }

        /* Action Buttons Row */
        .action-row {
            display: grid;
            grid-template-columns: 1fr 122px;
            gap: 12px;
            margin-top: 20px;
        }

        .btn-login-primary {
            position: relative;
            overflow: hidden;
            height: 48px;
            border: none;
            border-radius: 13px;
            background: linear-gradient(180deg, #7f82ff 0%, #696cff 55%, #5558e6 100%);
            color: #ffffff;
            font-size: 0.98rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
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
            height: 48px;
            border: 1.5px solid #cbd5e1;
            border-radius: 13px;
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            color: #475569;
            font-size: 0.95rem;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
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
            margin-top: 22px;
            text-align: center;
            font-size: 0.78rem;
            color: #7c8da3;
            font-weight: 500;
            user-select: none;
        }

        @media (prefers-reduced-motion: reduce) {
            .bg-orb, .bg-wave-svg, .clock-panel, .login-card-wrap, .btn-login-primary::after {
                animation: none !important;
            }
            .cursor-liquid-glow { display: none !important; }
        }

        @media (max-width: 940px) {
            body {
                align-items: flex-start;
                padding: 28px 16px 36px 16px;
            }
            .login-stage {
                grid-template-columns: 1fr;
                gap: 24px;
                max-width: 480px;
                margin: auto;
            }
            .clock-panel {
                padding: 4px 8px;
            }
            .clock-divider {
                margin: 16px auto 14px auto;
            }
            .login-card {
                padding: 28px 22px 22px 22px;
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

        <!-- Right Column: Sculpted 3D Register Card -->
        <div class="login-card-wrap">
        <section class="login-card" id="card3D">
            <div class="card-header-row">
                <div class="card-3d-badge">
                    <i class="fas fa-user-plus"></i>
                </div>
                <div>
                    <h1 class="card-title" id="txtTitle">สมัครสมาชิก</h1>
                    <p class="card-subtitle" id="txtSubtitle">เข้าร่วมใช้งานระบบ eDHS Dashboard</p>
                </div>
            </div>

            <form method="POST" autocomplete="off" id="registerForm">
                <!-- ชื่อ-นามสกุล -->
                <div class="field-row">
                    <div class="field-icon"><i class="fas fa-id-card"></i></div>
                    <div class="field-control">
                        <label for="fullname" id="lblFullname">ชื่อ-นามสกุล</label>
                        <div class="input-box">
                            <input type="text" id="fullname" name="fullname"
                                   value="<?= htmlspecialchars($preserved_fullname, ENT_QUOTES, 'UTF-8'); ?>"
                                   placeholder="กรอกชื่อ-นามสกุล" required autocomplete="off">
                        </div>
                    </div>
                </div>

                <!-- ชื่อผู้ใช้ -->
                <div class="field-row">
                    <div class="field-icon"><i class="fas fa-user"></i></div>
                    <div class="field-control">
                        <label for="username" id="lblUsername">ชื่อผู้ใช้ (USERNAME)</label>
                        <div class="input-box">
                            <input type="text" id="username" name="username"
                                   value="<?= htmlspecialchars($preserved_username, ENT_QUOTES, 'UTF-8'); ?>"
                                   placeholder="กรอกชื่อผู้ใช้" required autocomplete="off">
                        </div>
                    </div>
                </div>

                <!-- รหัสผ่าน -->
                <div class="field-row">
                    <div class="field-icon"><i class="fas fa-lock"></i></div>
                    <div class="field-control">
                        <label for="reg_password" id="lblPassword">รหัสผ่าน (PASSWORD)</label>
                        <div class="input-box">
                            <input type="password" id="reg_password" name="password" class="has-toggle"
                                   placeholder="ตั้งรหัสผ่านของคุณ" required autocomplete="new-password">
                            <button type="button" class="toggle-pw-btn" id="toggleRegPassword" aria-label="แสดง/ซ่อนรหัสผ่าน">
                                <i class="fas fa-eye" id="eyeIconReg"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- รหัส PIN 6 หลัก -->
                <div class="field-row">
                    <div class="field-icon"><i class="fas fa-key"></i></div>
                    <div class="field-control">
                        <label for="reg_pin">
                            <span id="lblPin">รหัส PIN 6 หลัก</span>
                            <span class="label-hint" id="lblPinHint">(ใช้ยืนยันการทำรายการสำคัญ)</span>
                        </label>
                        <div class="input-box">
                            <input type="password" id="reg_pin" name="pin_code" class="has-toggle pin-field"
                                   placeholder="ตั้งรหัส PIN 6 หลัก" maxlength="6" inputmode="numeric" pattern="\d{6}" required autocomplete="new-password">
                            <button type="button" class="toggle-pw-btn" id="toggleRegPin" aria-label="แสดง/ซ่อนรหัส PIN">
                                <i class="fas fa-eye" id="eyeIconRegPin"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- บทบาท -->
                <div class="field-row">
                    <div class="field-icon"><i class="fas fa-briefcase"></i></div>
                    <div class="field-control">
                        <label for="role" id="lblRole">เลือกบทบาท (ROLE)</label>
                        <div class="input-box">
                            <select id="role" name="role" required>
                                <option value="" disabled <?= $preserved_role === '' ? 'selected' : ''; ?> id="optRoleDefault">-- กรุณาเลือกบทบาท --</option>
                                <option value="insurance" <?= $preserved_role === 'insurance' ? 'selected' : ''; ?> id="optRoleInsurance">งานประกันฯ</option>
                                <option value="finance" <?= $preserved_role === 'finance' ? 'selected' : ''; ?> id="optRoleFinance">งานการเงิน</option>
                                <option value="accounting" <?= $preserved_role === 'accounting' ? 'selected' : ''; ?> id="optRoleAccounting">งานบัญชี</option>
                            </select>
                            <span class="select-caret"><i class="fas fa-chevron-down"></i></span>
                        </div>
                    </div>
                </div>

                <div class="action-row">
                    <button type="submit" class="btn-login-primary">
                        <i class="fas fa-check-circle"></i>
                        <span id="txtBtnSubmit">ยืนยันการสมัคร</span>
                    </button>
                    <a href="./login.php" class="btn-cancel-outline">
                        <span id="txtBtnCancel">ยกเลิก</span>
                    </a>
                </div>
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
            var STATUS_CODE = <?= json_encode($status_code, JSON_UNESCAPED_UNICODE); ?>;
            var SYSTEM_VERSION = <?= json_encode($system_version, JSON_UNESCAPED_UNICODE); ?>;

            var I18N = {
                th: {
                    pageTitle: 'สมัครสมาชิก - eDHS',
                    title: 'สมัครสมาชิก',
                    subtitle: 'เข้าร่วมใช้งานระบบ eDHS Dashboard',
                    lblFullname: 'ชื่อ-นามสกุล',
                    phFullname: 'กรอกชื่อ-นามสกุล',
                    lblUsername: 'ชื่อผู้ใช้ (USERNAME)',
                    phUsername: 'กรอกชื่อผู้ใช้',
                    lblPassword: 'รหัสผ่าน (PASSWORD)',
                    phPassword: 'ตั้งรหัสผ่านของคุณ',
                    lblPin: 'รหัส PIN 6 หลัก',
                    lblPinHint: '(ใช้ยืนยันการทำรายการสำคัญ)',
                    phPin: 'ตั้งรหัส PIN 6 หลัก',
                    lblRole: 'เลือกบทบาท (ROLE)',
                    optDefault: '-- กรุณาเลือกบทบาท --',
                    optInsurance: 'งานประกันฯ',
                    optFinance: 'งานการเงิน',
                    optAccounting: 'งานบัญชี',
                    btnSubmit: 'ยืนยันการสมัคร',
                    btnCancel: 'ยกเลิก',
                    footerPrefix: '© eDebtor Hospital System' + (SYSTEM_VERSION ? ' เวอร์ชั่น ' + SYSTEM_VERSION : ''),
                    months: ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'],
                    weekdays: ['วันอาทิตย์', 'วันจันทร์', 'วันอังคาร', 'วันพุธ', 'วันพฤหัสบดี', 'วันศุกร์', 'วันเสาร์'],
                    btnOk: 'ตกลง',
                    btnGoLogin: 'ไปหน้าเข้าสู่ระบบ',
                    alerts: {
                        success: { title: 'สมัครสมาชิกเรียบร้อย!', text: 'บันทึกข้อมูลแล้ว กรุณารอผู้ดูแลระบบอนุมัติก่อนเข้าใช้งาน', icon: 'success' },
                        invalid_input: { title: 'ข้อมูลไม่ครบถ้วน', text: 'กรุณากรอกข้อมูลให้ครบทุกช่องและเลือกบทบาทให้ถูกต้อง', icon: 'warning' },
                        invalid_pin: { title: 'รหัส PIN ไม่ถูกต้อง', text: 'รหัส PIN ต้องเป็นตัวเลข 6 หลักเท่านั้น', icon: 'warning' },
                        duplicate_user: { title: 'ชื่อผู้ใช้นี้มีอยู่แล้ว', text: 'กรุณาเปลี่ยนชื่อผู้ใช้ (Username) ใหม่แล้วลองอีกครั้ง', icon: 'warning' },
                        db_error: { title: 'เกิดข้อผิดพลาด', text: 'ไม่สามารถบันทึกข้อมูลได้ กรุณาลองใหม่อีกครั้ง', icon: 'error' }
                    }
                },
                en: {
                    pageTitle: 'Register - eDHS',
                    title: 'Create Account',
                    subtitle: 'Join the eDHS Dashboard system',
                    lblFullname: 'FULL NAME',
                    phFullname: 'Enter your full name',
                    lblUsername: 'USERNAME',
                    phUsername: 'Enter username',
                    lblPassword: 'PASSWORD',
                    phPassword: 'Create your password',
                    lblPin: '6-DIGIT PIN',
                    lblPinHint: '(for 2FA & secure actions)',
                    phPin: 'Set 6-digit PIN',
                    lblRole: 'SELECT ROLE',
                    optDefault: '-- Please select a role --',
                    optInsurance: 'Health Insurance',
                    optFinance: 'Finance',
                    optAccounting: 'Accounting',
                    btnSubmit: 'Confirm Registration',
                    btnCancel: 'Cancel',
                    footerPrefix: '© eDebtor Hospital System' + (SYSTEM_VERSION ? ' Version ' + SYSTEM_VERSION : ''),
                    months: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
                    weekdays: ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
                    btnOk: 'OK',
                    btnGoLogin: 'Go to Sign In',
                    alerts: {
                        success: { title: 'Registration Complete!', text: 'Your account has been submitted. Please wait for administrator approval.', icon: 'success' },
                        invalid_input: { title: 'Incomplete Details', text: 'Please fill in all required fields and choose a valid role.', icon: 'warning' },
                        invalid_pin: { title: 'Invalid PIN', text: 'PIN must be exactly 6 numeric digits.', icon: 'warning' },
                        duplicate_user: { title: 'Username Already Taken', text: 'Please choose a different username and try again.', icon: 'warning' },
                        db_error: { title: 'Registration Error', text: 'Unable to save your registration. Please try again.', icon: 'error' }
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
                document.getElementById('txtTitle').textContent = dict.title;
                document.getElementById('txtSubtitle').textContent = dict.subtitle;
                document.getElementById('lblFullname').textContent = dict.lblFullname;
                document.getElementById('fullname').placeholder = dict.phFullname;
                document.getElementById('lblUsername').textContent = dict.lblUsername;
                document.getElementById('username').placeholder = dict.phUsername;
                document.getElementById('lblPassword').textContent = dict.lblPassword;
                document.getElementById('reg_password').placeholder = dict.phPassword;
                document.getElementById('lblPin').textContent = dict.lblPin;
                document.getElementById('lblPinHint').textContent = dict.lblPinHint;
                document.getElementById('reg_pin').placeholder = dict.phPin;
                document.getElementById('lblRole').textContent = dict.lblRole;
                document.getElementById('optRoleDefault').textContent = dict.optDefault;
                document.getElementById('optRoleInsurance').textContent = dict.optInsurance;
                document.getElementById('optRoleFinance').textContent = dict.optFinance;
                document.getElementById('optRoleAccounting').textContent = dict.optAccounting;
                document.getElementById('txtBtnSubmit').textContent = dict.btnSubmit;
                document.getElementById('txtBtnCancel').textContent = dict.btnCancel;
                document.getElementById('txtFooter').textContent = dict.footerPrefix;
                document.getElementById('btnLangTh').classList.toggle('active', currentLang === 'th');
                document.getElementById('btnLangEn').classList.toggle('active', currentLang === 'en');
                updateClock();
            }

            window.setPageLang = applyLang;

            // Toggle password & PIN visibility
            function bindToggle(btnId, inputId, iconId) {
                var btn = document.getElementById(btnId);
                var inp = document.getElementById(inputId);
                var ico = document.getElementById(iconId);
                if (!btn || !inp || !ico) return;
                btn.addEventListener('click', function () {
                    var isPw = inp.getAttribute('type') === 'password';
                    inp.setAttribute('type', isPw ? 'text' : 'password');
                    ico.classList.toggle('fa-eye', !isPw);
                    ico.classList.toggle('fa-eye-slash', isPw);
                });
            }
            bindToggle('toggleRegPassword', 'reg_password', 'eyeIconReg');
            bindToggle('toggleRegPin', 'reg_pin', 'eyeIconRegPin');

            // Digits-only enforcement on PIN field
            var pinInp = document.getElementById('reg_pin');
            if (pinInp) {
                pinInp.addEventListener('input', function (e) {
                    e.target.value = (e.target.value || '').replace(/\D/g, '').slice(0, 6);
                });
            }

            // Subtle 3D Card Tilt + Liquid Specular Reflection + Spring Cursor Glow
            var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            var hasFinePointer = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;
            var card3D = document.getElementById('card3D');
            if (card3D && hasFinePointer && !reduceMotion) {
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
                    card3D.style.transform = 'rotateX(' + (-y * 4.2).toFixed(2) + 'deg) rotateY(' + (x * 4.2).toFixed(2) + 'deg) translateY(-3px)';
                });
                card3D.addEventListener('mouseleave', function () {
                    card3D.style.transform = 'none';
                });
                card3D.addEventListener('focusin', function () {
                    card3D.style.transform = 'none';
                });
            }

            var cursorGlow = document.getElementById('cursorLiquidGlow');
            if (cursorGlow && hasFinePointer && !reduceMotion) {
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

            applyLang(currentLang);
            setInterval(updateClock, 1000);

            if (STATUS_CODE) {
                var dictAl = I18N[currentLang] || I18N.th;
                var info = dictAl.alerts[STATUS_CODE];
                if (info) {
                    Swal.fire({
                        icon: info.icon,
                        title: info.title,
                        text: info.text,
                        confirmButtonText: (STATUS_CODE === 'success') ? dictAl.btnGoLogin : dictAl.btnOk,
                        confirmButtonColor: '#696cff'
                    }).then(function () {
                        if (STATUS_CODE === 'success') {
                            window.location.href = './login.php';
                        }
                    });
                }
            }
        })();
    </script>
</body>
</html>
