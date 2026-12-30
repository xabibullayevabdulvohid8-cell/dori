<?php
declare(strict_types=1);
?><!doctype html>
<html lang="uz">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
  <title>Dori Vaqti — Admin Panel & Mobil Ko‘rinish</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="admin-web/src/styles/theme.css?v=5" />
  <style>
    .toast-banner {
      margin-bottom: 16px;
      padding: 12px 18px;
      border-radius: 16px;
      background: #dff3e7;
      color: #0e5a36;
      font-weight: 700;
      display: none;
    }

    /* Realistic Dual iPhone Stage (Growza-inspired) */
    .phone-stage {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      align-items: flex-start;
      gap: 44px;
      padding: 20px 0 48px;
    }
    .phone-stage-note {
      width: 100%;
      text-align: center;
      color: var(--ink-600);
      font-size: 13px;
      font-weight: 600;
      margin-bottom: -16px;
    }
    .iphone-shell {
      position: relative;
      width: 372px;
      height: 760px;
      padding: 11px;
      border-radius: 56px;
      background: linear-gradient(145deg, #2d3836 0%, #101716 42%, #242e2c 100%);
      box-shadow:
        0 0 0 1.5px rgba(255,255,255,0.22) inset,
        0 34px 70px rgba(13, 35, 32, 0.28),
        0 10px 24px rgba(13, 35, 32, 0.16);
      flex-shrink: 0;
    }
    .iphone-shell.offset-right {
      margin-top: 76px;
    }
    /* Side hardware buttons */
    .iphone-shell::before {
      content: '';
      position: absolute;
      left: -3px;
      top: 138px;
      width: 3px;
      height: 30px;
      border-radius: 3px 0 0 3px;
      background: #1d2625;
      box-shadow: 0 48px 0 #1d2625, 0 104px 0 #1d2625;
    }
    .iphone-shell::after {
      content: '';
      position: absolute;
      right: -3px;
      top: 196px;
      width: 3px;
      height: 74px;
      border-radius: 0 3px 3px 0;
      background: #1d2625;
    }
    .iphone-screen {
      position: relative;
      width: 100%;
      height: 100%;
      border-radius: 46px;
      overflow: hidden;
      display: flex;
      flex-direction: column;
      background:
        radial-gradient(ellipse 90% 24% at 18% 6%, rgba(255,255,255,0.92) 0%, rgba(255,255,255,0) 70%),
        radial-gradient(ellipse 75% 22% at 82% 8%, rgba(255,255,255,0.85) 0%, rgba(255,255,255,0) 68%),
        radial-gradient(ellipse 65% 18% at 50% 18%, rgba(255,255,255,0.72) 0%, rgba(255,255,255,0) 70%),
        linear-gradient(180deg, #b8d7e9 0%, #dcebf0 24%, #eef4f1 42%, #edf3ef 100%);
    }
    .ios-statusbar {
      position: relative;
      height: 46px;
      padding: 14px 26px 0;
      display: flex;
      align-items: center;
      justify-content: space-between;
      font-size: 13px;
      font-weight: 700;
      color: #0e1a18;
      flex-shrink: 0;
      z-index: 5;
    }
    .dynamic-island {
      position: absolute;
      left: 50%;
      top: 11px;
      transform: translateX(-50%);
      width: 104px;
      height: 29px;
      border-radius: 999px;
      background: #0a0f0e;
      box-shadow: 0 1px 0 rgba(255,255,255,0.08) inset;
    }
    .dynamic-island::after {
      content: '';
      position: absolute;
      right: 10px;
      top: 50%;
      transform: translateY(-50%);
      width: 9px;
      height: 9px;
      border-radius: 50%;
      background: radial-gradient(circle at 35% 35%, #2e4858, #090d0d 72%);
    }
    .ios-status-icons {
      display: flex;
      align-items: center;
      gap: 5px;
    }
    .ios-battery {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 24px;
      height: 12px;
      border-radius: 3.5px;
      background: #0e1a18;
      color: #fff;
      font-size: 8px;
      font-weight: 800;
      letter-spacing: -0.02em;
      position: relative;
    }
    .ios-battery::after {
      content: '';
      position: absolute;
      right: -2.5px;
      top: 3.5px;
      width: 1.5px;
      height: 5px;
      border-radius: 0 1px 1px 0;
      background: rgba(14,26,24,0.55);
    }
    .iphone-scroll {
      flex: 1;
      overflow-y: auto;
      padding: 6px 16px 124px;
      scrollbar-width: none;
    }
    .iphone-scroll::-webkit-scrollbar {
      display: none;
    }
    .iphone-topbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 12px;
    }
    .iphone-brand {
      display: flex;
      align-items: center;
      gap: 7px;
      font-weight: 800;
      font-size: 16px;
      letter-spacing: -0.02em;
      color: var(--forest-900);
    }
    .iphone-brand-icon {
      width: 26px;
      height: 26px;
      border-radius: 8px;
      background: var(--forest-900);
      color: var(--bg-mint-soft);
      display: grid;
      place-items: center;
    }
    .iphone-circle-btn {
      width: 36px;
      height: 36px;
      border-radius: 50%;
      border: 1px solid rgba(16,45,42,0.08);
      background: rgba(255,255,255,0.82);
      backdrop-filter: blur(10px);
      display: grid;
      place-items: center;
      color: var(--forest-900);
      cursor: pointer;
      position: relative;
    }
    .iphone-notif-dot {
      position: absolute;
      top: 7px;
      right: 8px;
      width: 7px;
      height: 7px;
      border-radius: 50%;
      background: #e5484d;
      border: 1.5px solid #fff;
    }
    .iphone-avatar {
      width: 36px;
      height: 36px;
      border-radius: 50%;
      background: linear-gradient(135deg, var(--forest-900), #235950);
      color: var(--bg-mint-soft);
      font-weight: 800;
      font-size: 14px;
      display: grid;
      place-items: center;
      border: 2px solid rgba(255,255,255,0.92);
    }

    /* Stacked frosted card tray inside phone */
    .phone-card-tray {
      position: relative;
      padding: 9px;
      border-radius: 26px;
      background: rgba(255,255,255,0.52);
      border: 1px solid rgba(255,255,255,0.88);
      box-shadow: 0 10px 26px rgba(16,45,42,0.06);
      backdrop-filter: blur(14px);
      margin-bottom: 14px;
      width: 100%;
    }
    .phone-card-back-mint {
      height: 50px;
      width: auto;
      margin: 0 14px -18px;
      padding: 9px 15px 0;
      border-radius: 16px 16px 0 0;
      background: linear-gradient(135deg, #c6e9d2 0%, #a9d9b9 100%);
      border: 1px solid rgba(16,45,42,0.05);
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      font-size: 11px;
      line-height: 1.25;
      font-weight: 700;
      color: var(--forest-900);
    }
    .phone-card-front {
      position: relative;
      z-index: 2;
      width: 100%;
      border-radius: 20px;
      background: linear-gradient(145deg, #102e2a 0%, #16403a 52%, #0a1f1c 100%);
      color: #fff;
      padding: 16px 18px 15px;
      box-shadow: 0 14px 28px rgba(10,31,28,0.22);
      overflow: hidden;
    }
    .phone-card-front::before {
      content: '';
      position: absolute;
      inset: 0;
      background: radial-gradient(circle at 84% 18%, rgba(184,223,198,0.16), transparent 44%);
      pointer-events: none;
    }
    .phone-card-meta {
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 11px;
      font-weight: 700;
      color: rgba(255,255,255,0.78);
      margin-bottom: 14px;
    }
    .phone-card-balance-row {
      display: flex;
      justify-content: space-between;
      align-items: flex-end;
      gap: 8px;
    }
    .phone-lang-pill {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      padding: 5px 10px;
      border-radius: 999px;
      background: rgba(255,255,255,0.13);
      border: 1px solid rgba(255,255,255,0.16);
      font-size: 11px;
      font-weight: 700;
      color: #fff;
    }
    .phone-qa-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 8px;
      margin: 2px 0 14px;
    }
    .phone-qa-btn {
      background: transparent;
      border: none;
      padding: 0;
      cursor: pointer;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 5px;
      color: var(--ink-600);
      font-family: inherit;
      font-size: 11px;
      font-weight: 600;
    }
    .phone-qa-circle {
      width: 48px;
      height: 48px;
      border-radius: 50%;
      background: rgba(255,255,255,0.92);
      border: 1px solid rgba(16,45,42,0.07);
      box-shadow: 0 6px 16px rgba(16,45,42,0.06);
      display: grid;
      place-items: center;
      color: var(--forest-900);
      transition: transform 0.14s ease, background 0.14s ease;
    }
    .phone-qa-circle.accent-ai {
      background: linear-gradient(145deg, #e7f6ec 0%, #c8ebd4 100%);
      border-color: rgba(16, 45, 42, 0.12);
      color: #0d2e29;
    }
    .phone-qa-btn:hover .phone-qa-circle {
      transform: translateY(-2px);
      background: #fff;
    }
    .phone-white-card {
      background: rgba(255,255,255,0.96);
      border-radius: 20px;
      border: 1px solid rgba(16,45,42,0.06);
      padding: 13px 15px;
      box-shadow: 0 8px 20px rgba(16,45,42,0.045);
      margin-bottom: 10px;
    }
    .phone-section-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin: 4px 2px 8px;
      font-size: 13.5px;
      font-weight: 700;
      color: var(--ink-900);
    }
    .phone-section-link {
      font-size: 11.5px;
      font-weight: 600;
      color: var(--ink-600);
      cursor: pointer;
      border: none;
      background: transparent;
      padding: 0;
      font-family: inherit;
    }
    .phone-mini-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      padding: 10px 0;
      border-bottom: 1px solid rgba(16,45,42,0.06);
    }
    .phone-mini-row:last-child {
      border-bottom: none;
      padding-bottom: 0;
    }
    .phone-mini-icon {
      width: 36px;
      height: 36px;
      border-radius: 12px;
      background: var(--bg-mint-pale);
      color: var(--forest-900);
      display: grid;
      place-items: center;
      flex-shrink: 0;
    }
    .ios-switch {
      width: 44px;
      height: 25px;
      border-radius: 999px;
      border: none;
      background: #cfd9d4;
      padding: 2.5px;
      cursor: pointer;
      display: flex;
      align-items: center;
      transition: background 0.18s ease;
    }
    .ios-switch.on {
      background: #23b567;
      justify-content: flex-end;
    }
    .ios-switch span {
      width: 20px;
      height: 20px;
      border-radius: 50%;
      background: #fff;
      box-shadow: 0 2px 6px rgba(0,0,0,0.16);
    }
    .phone-bottom-scrim {
      position: absolute;
      left: 0;
      right: 0;
      bottom: 0;
      height: 98px;
      background: linear-gradient(180deg, rgba(237,243,239,0) 0%, rgba(237,243,239,0.92) 48%, #edf3ef 100%);
      pointer-events: none;
      z-index: 5;
    }
    .phone-floating-dock {
      position: absolute;
      left: 20px;
      right: 20px;
      bottom: 22px;
      padding: 6px;
      border-radius: 999px;
      background: rgba(255,255,255,0.92);
      backdrop-filter: blur(18px);
      border: 1px solid rgba(16,45,42,0.08);
      box-shadow: 0 14px 30px rgba(16,45,42,0.14);
      display: flex;
      justify-content: space-between;
      z-index: 6;
    }
    .phone-dock-btn {
      flex: 1;
      border: none;
      background: transparent;
      border-radius: 999px;
      padding: 8px 6px;
      cursor: pointer;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 3px;
      font-family: inherit;
      font-size: 10.5px;
      font-weight: 700;
      color: var(--ink-600);
      transition: background 0.16s ease, color 0.16s ease;
    }
    .phone-dock-btn.active {
      background: var(--bg-mint-pale);
      color: var(--forest-900);
    }
    .ios-home-bar {
      position: absolute;
      bottom: 7px;
      left: 50%;
      transform: translateX(-50%);
      width: 122px;
      height: 4.5px;
      border-radius: 999px;
      background: rgba(14,26,24,0.85);
      z-index: 7;
      pointer-events: none;
    }

    /* Full-screen AI Incoming Call Overlay inside iPhone */
    .ai-call-overlay {
      position: absolute;
      inset: 0;
      z-index: 20;
      display: flex;
      flex-direction: column;
      align-items: center;
      padding: 64px 22px 30px;
      background: radial-gradient(circle at 50% 24%, #1a4f46 0%, #0d2522 52%, #071412 100%);
      color: #fff;
      text-align: center;
    }
    .ai-call-status {
      font-size: 13px;
      font-weight: 700;
      color: var(--bg-mint-soft);
      letter-spacing: 0.01em;
    }
    .ai-call-avatar {
      margin: 26px 0 18px;
      width: 102px;
      height: 102px;
      border-radius: 50%;
      background: rgba(184,223,198,0.16);
      border: 2px solid var(--bg-mint-soft);
      display: grid;
      place-items: center;
      position: relative;
      color: var(--bg-mint-soft);
    }
    .ai-call-avatar.pulsing::after {
      content: '';
      position: absolute;
      inset: -12px;
      border-radius: 50%;
      border: 2px solid rgba(184,223,198,0.45);
      animation: aiPulse 1.6s ease-out infinite;
    }
    @keyframes aiPulse {
      0% { transform: scale(0.92); opacity: 0.9; }
      100% { transform: scale(1.26); opacity: 0; }
    }
    .ai-wave {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 4px;
      height: 24px;
      margin: 14px 0 18px;
    }
    .ai-wave span {
      width: 4px;
      height: 6px;
      border-radius: 99px;
      background: var(--bg-mint-soft);
      opacity: 0.45;
    }
    .ai-wave.active span {
      opacity: 1;
      animation: aiWave 0.9s ease-in-out infinite alternate;
    }
    .ai-wave.active span:nth-child(2) { animation-delay: 0.15s; }
    .ai-wave.active span:nth-child(3) { animation-delay: 0.3s; }
    .ai-wave.active span:nth-child(4) { animation-delay: 0.45s; }
    .ai-wave.active span:nth-child(5) { animation-delay: 0.2s; }
    @keyframes aiWave {
      0% { height: 6px; }
      100% { height: 22px; }
    }
    .ai-script-box {
      width: 100%;
      background: rgba(255,255,255,0.09);
      border: 1px solid rgba(255,255,255,0.16);
      border-radius: 20px;
      padding: 15px;
      font-size: 13px;
      line-height: 1.5;
      color: rgba(255,255,255,0.94);
    }
    .ai-call-actions {
      margin-top: auto;
      width: 100%;
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
    }
    /* Signature Launch Splash Animation inside iPhone */
    .phone-splash {
      position: absolute;
      inset: 0;
      z-index: 30;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 28px;
      text-align: center;
      background:
        radial-gradient(circle at 50% 42%, #1d574d 0%, #102d2a 46%, #071513 100%);
      color: #fff;
      transition: opacity 0.45s cubic-bezier(0.22, 1, 0.36, 1), transform 0.5s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .phone-splash.exiting {
      opacity: 0;
      transform: scale(1.06);
      pointer-events: none;
    }
    .splash-rings {
      position: relative;
      width: 118px;
      height: 118px;
      display: grid;
      place-items: center;
      margin-bottom: 22px;
    }
    .splash-ring {
      position: absolute;
      inset: 0;
      border-radius: 50%;
      border: 1.5px solid rgba(184, 223, 198, 0.45);
      animation: splashRipple 1.9s cubic-bezier(0.16, 1, 0.3, 1) infinite;
    }
    .splash-ring.r2 {
      animation-delay: 0.48s;
    }
    @keyframes splashRipple {
      0% { transform: scale(0.72); opacity: 0.85; }
      100% { transform: scale(1.68); opacity: 0; }
    }
    .splash-logo-pill {
      position: relative;
      z-index: 2;
      width: 82px;
      height: 82px;
      border-radius: 26px;
      background: linear-gradient(145deg, #c9ebd5 0%, #98cfa9 100%);
      color: #0d2320;
      display: grid;
      place-items: center;
      box-shadow:
        0 20px 44px rgba(184, 223, 198, 0.28),
        0 0 0 1px rgba(255, 255, 255, 0.45) inset;
      animation: splashLogoPop 0.85s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
    }
    @keyframes splashLogoPop {
      0% { transform: scale(0.35) rotate(-26deg); opacity: 0; }
      65% { transform: scale(1.08) rotate(4deg); opacity: 1; }
      100% { transform: scale(1) rotate(0deg); opacity: 1; }
    }
    .splash-title {
      font-size: 28px;
      font-weight: 800;
      letter-spacing: -0.03em;
      opacity: 0;
      transform: translateY(16px);
      animation: splashTextUp 0.6s cubic-bezier(0.22, 1, 0.36, 1) 0.28s forwards;
    }
    .splash-sub {
      font-size: 13px;
      color: rgba(215, 240, 225, 0.78);
      margin-top: 6px;
      opacity: 0;
      transform: translateY(14px);
      animation: splashTextUp 0.6s cubic-bezier(0.22, 1, 0.36, 1) 0.42s forwards;
    }
    @keyframes splashTextUp {
      to { opacity: 1; transform: translateY(0); }
    }
    .splash-progress-track {
      width: 150px;
      height: 4px;
      border-radius: 99px;
      background: rgba(255, 255, 255, 0.14);
      margin-top: 28px;
      overflow: hidden;
    }
    .splash-progress-fill {
      height: 100%;
      width: 0%;
      border-radius: 99px;
      background: linear-gradient(90deg, #b8dfc6, #ffffff);
      animation: splashLoad 1.75s cubic-bezier(0.4, 0, 0.2, 1) 0.15s forwards;
    }
    @keyframes splashLoad {
      to { width: 100%; }
    }
    /* Smooth staggered entrance when home screen reveals or switches tabs */
    .phone-anim-enter > * {
      opacity: 0;
      transform: translateY(16px) scale(0.985);
      animation: phoneCardIn 0.46s cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }
    .phone-anim-enter > *:nth-child(1) { animation-delay: 0.03s; }
    .phone-anim-enter > *:nth-child(2) { animation-delay: 0.08s; }
    .phone-anim-enter > *:nth-child(3) { animation-delay: 0.13s; }
    .phone-anim-enter > *:nth-child(4) { animation-delay: 0.18s; }
    .phone-anim-enter > *:nth-child(5) { animation-delay: 0.23s; }
    .phone-anim-enter > *:nth-child(6) { animation-delay: 0.28s; }
    .phone-anim-enter > *:nth-child(7) { animation-delay: 0.33s; }
    @keyframes phoneCardIn {
      to { opacity: 1; transform: translateY(0) scale(1); }
    }

    .ai-hangup-btn {
      margin-top: 12px;
      width: 100%;
      border: none;
      border-radius: 999px;
      background: #e5484d;
      color: #fff;
      font-weight: 700;
      font-size: 13px;
      padding: 12px;
      cursor: pointer;
      font-family: inherit;
    }

    /* Clean compact topbar + crisp SVG look on narrow mobile panes */
    .topbar-icon-only { display: none; }
    .mobile-sub-tabs { display: none; }
    .qa-circle svg { color: var(--forest-900); }
    .nav-pill svg { flex-shrink: 0; }

    /* Full mobile responsiveness: NEVER show a fake phone bezel inside a real phone! */
    @media (max-width: 768px) {
      body {
        background:
          radial-gradient(ellipse 95% 22% at 20% 4%, rgba(255,255,255,0.9) 0%, rgba(255,255,255,0) 70%),
          radial-gradient(ellipse 80% 20% at 85% 6%, rgba(255,255,255,0.82) 0%, rgba(255,255,255,0) 68%),
          linear-gradient(180deg, #b8d7e9 0%, #dcebf0 180px, #eef4f1 320px, #edf3ef 100%);
      }
      .app-shell { padding: 14px 16px 94px; width: 100%; }
      .topbar {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 14px;
        flex-wrap: nowrap;
      }
      .brand { min-width: 0; gap: 9px; }
      .brand-mark { width: 34px; height: 34px; border-radius: 11px; font-size: 14px; flex-shrink: 0; }
      .brand-title { font-size: 15px; white-space: nowrap; }
      .brand-sub { display: none; }
      .topbar-actions {
        width: auto;
        display: flex;
        align-items: center;
        gap: 6px;
        flex-shrink: 0;
      }
      .topbar-actions .btn-label { display: none; }
      .topbar-actions .icon-pill,
      .topbar-actions .btn-dark {
        width: 34px;
        height: 34px;
        padding: 0;
        border-radius: 50%;
        display: grid;
        place-items: center;
        font-size: 14px;
      }
      .quick-actions { gap: 8px; margin: 14px 0; }
      .qa-circle { width: 48px; height: 48px; font-size: 17px; }
      .qa-label { font-size: 11px; }
      .kpi-strip { gap: 10px; margin-bottom: 14px; }
      .kpi-box { padding: 13px 14px; border-radius: 18px; }
      .kpi-label { font-size: 11px; }
      .kpi-val { font-size: 22px; margin-top: 4px; }
      .card { padding: 16px; border-radius: 22px; width: 100%; }
      .hero-card { padding: 20px; border-radius: 24px; width: 100%; }
      .hero-metric { font-size: 36px; }
      .tick-meter { height: 26px; display: flex; justify-content: space-between; align-items: center; }
      .tick-bar { flex: 0 0 2px; width: 2px; height: 14px; }
      .tick-bar.marker { flex: 0 0 2.5px; width: 2.5px; height: 23px; }
      .bar-chart { gap: 8px; height: 128px; }
      .bar-track { max-width: 28px; height: 94px; }
      .floating-nav {
        width: calc(100% - 20px);
        max-width: 440px;
        padding: 5px;
        gap: 2px;
        bottom: 10px;
        z-index: 60;
      }
      .nav-pill {
        flex: 1;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        gap: 3px;
        padding: 7px 4px;
        font-size: 10px;
        line-height: 1.1;
        white-space: nowrap;
      }

      /* Strip fake iPhone frame, Dynamic Island, status bar, side buttons & duplicate dock on real phones */
      .phone-stage {
        display: flex;
        flex-direction: column;
        align-items: stretch;
        padding: 0 0 12px;
        gap: 14px;
      }
      .phone-stage-note,
      .ios-statusbar,
      .dynamic-island,
      .ios-home-bar,
      .phone-bottom-scrim,
      .phone-floating-dock,
      .iphone-shell::before,
      .iphone-shell::after,
      .iphone-topbar {
        display: none !important;
      }
      .mobile-sub-tabs {
        display: flex;
        gap: 6px;
        background: rgba(255,255,255,0.72);
        padding: 4px;
        border-radius: 999px;
        border: 1px solid rgba(16,45,42,0.08);
        backdrop-filter: blur(10px);
      }
      .mobile-sub-tabs button {
        flex: 1;
        border: none;
        background: transparent;
        color: var(--ink-600);
        font-family: inherit;
        font-size: 12px;
        font-weight: 700;
        padding: 8px 6px;
        border-radius: 999px;
        cursor: pointer;
        white-space: nowrap;
      }
      .mobile-sub-tabs button.active {
        background: var(--forest-900);
        color: #fff;
      }
      .iphone-shell,
      .iphone-shell.offset-right {
        width: 100%;
        max-width: 100%;
        height: auto;
        min-height: 0;
        padding: 0;
        margin: 0;
        border-radius: 0;
        background: transparent;
        box-shadow: none;
      }
      .iphone-screen {
        border-radius: 0;
        background: transparent;
        overflow: visible;
        height: auto;
      }
      .iphone-scroll {
        overflow: visible;
        padding: 0 !important;
      }
      .phone-splash {
        position: fixed;
        inset: 0;
        z-index: 999;
        border-radius: 0;
      }
      .ai-call-overlay {
        position: fixed;
        inset: 0;
        z-index: 998;
        border-radius: 0;
      }
    }
  </style>
</head>
<body>
  <div class="app-shell">
    <header class="topbar">
      <div class="brand">
        <div class="brand-mark">D</div>
        <div>
          <div class="brand-title">Dori Vaqti</div>
          <div class="brand-sub">Jonli Admin Panel • @dori_time_bot bilan sinxron</div>
        </div>
      </div>
      <div class="topbar-actions">
        <a class="icon-pill" href="/DoriVaqti.apk" title="Android APK yuklab olish" style="text-decoration:none;"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg><span class="btn-label">APK</span></a>
        <a class="icon-pill" href="https://t.me/dori_time_bot" target="_blank" title="@dori_time_bot" style="text-decoration:none;"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg><span class="btn-label">@dori_time_bot</span></a>
        <button class="icon-pill" id="btnRefresh" title="Yangilash"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg><span class="btn-label">Yangilash</span></button>
        <button class="icon-pill" id="btnScheduler" title="Eslatmalarni tekshirish" style="display:none;"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/></svg><span class="btn-label">Navbat</span></button>
        <button class="icon-pill" id="btnAdminAuth" onclick="openAdminAuth()" title="Admin kirish"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></button>
        <button class="btn-dark" id="btnOpenAdd" title="Dori qo‘shish"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg><span class="btn-label"> Dori qo‘shish</span></button>
      </div>
    </header>

    <div class="toast-banner" id="toastBanner"></div>
    <div id="viewRoot"><div class="card">Ma’lumotlar yuklanmoqda...</div></div>
  </div>

  <nav class="floating-nav" id="bottomNav" style="display:none;">
    <button class="nav-pill admin-only" data-tab="overview" style="display:none;"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/></svg><span>Asosiy</span></button>
    <button class="nav-pill admin-only" data-tab="users" style="display:none;"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg><span>Bemorlar</span></button>
    <button class="nav-pill admin-only" data-tab="meds" style="display:none;"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m10.5 20.5 10-10a4.95 4.95 0 1 0-7-7l-10 10a4.95 4.95 0 1 0 7 7Z"/><path d="m8.5 8.5 7 7"/></svg><span>Dorilar</span></button>
    <button class="nav-pill admin-only" data-tab="logs" style="display:none;"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg><span>Loglar</span></button>
    <button class="nav-pill active" data-tab="mobile"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="14" height="20" x="5" y="2" rx="2" ry="2"/><path d="M12 18h.01"/></svg><span>Mobil</span></button>
  </nav>

  <div class="modal-backdrop" id="adminLoginModal" style="display:none;">
    <form class="modal-card" id="adminLoginForm" onsubmit="submitAdminLogin(event)" style="max-width:360px;">
      <div class="card-title-row">
        <div class="card-title">🔒 Admin kirish</div>
        <button type="button" class="icon-pill" onclick="document.getElementById('adminLoginModal').style.display='none'">✕</button>
      </div>
      <div class="field">
        <label>Egasi (Admin) paroli</label>
        <input id="adminPassInput" type="password" placeholder="Parolni kiriting" autocomplete="current-password" required />
      </div>
      <div style="display:flex;justify-content:flex-end;gap:8px;">
        <button type="button" class="icon-pill" onclick="document.getElementById('adminLoginModal').style.display='none'">Bekor</button>
        <button type="submit" class="btn-dark">Kirish</button>
      </div>
    </form>
  </div>

  <div class="modal-backdrop" id="addModal" style="display:none;">
    <form class="modal-card" id="addForm">
      <div class="card-title-row">
        <div class="card-title">Yangi dori qo‘shish</div>
        <button type="button" class="icon-pill" id="btnCloseModal">✕</button>
      </div>
      <div class="field" style="background:var(--bg-mint-pale);border:1px solid rgba(16,45,42,0.1);border-radius:16px;padding:12px;">
        <label style="color:var(--forest-900);display:flex;justify-content:space-between;align-items:center;">
          <span>Ovoz bilan to‘ldirish (UZ / RU / EN)</span>
          <span id="voiceRecStatus" style="font-size:11px;color:var(--ink-600);font-weight:600;">Tayyor</span>
        </label>
        <div style="display:flex;gap:8px;align-items:center;">
          <button type="button" id="btnVoiceMic" class="btn-dark" onclick="startVoiceMedCapture()" style="width:42px;height:42px;padding:0;border-radius:50%;display:grid;place-items:center;flex-shrink:0;" title="Mikrofon bilan aytish">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><path d="M12 19v3"/></svg>
          </button>
          <input id="voiceMedText" placeholder="Masalan: Seshanba Kardiomagnil 09:00, chorshanba Paratsetamol 20:00" style="background:#fff;flex:1;" />
          <button type="button" class="btn-mint" onclick="parseVoiceMedInput()" style="padding:10px 12px;font-size:12px;white-space:nowrap;">To‘ldirish</button>
        </div>
        <div id="voiceSchedulePreview" style="display:none;margin-top:10px;"></div>
      </div>
      <div class="field">
        <label>Bemor / foydalanuvchi</label>
        <select id="medUserSelect" required></select>
      </div>
      <div class="field">
        <label>Dori nomi</label>
        <input id="medTitle" placeholder="Masalan: Kardiomagnil" required />
      </div>
      <div class="field">
        <label>Doza va qoidasi</label>
        <input id="medDose" placeholder="1 ta tabletka, ovqatdan keyin" />
      </div>
      <div class="field">
        <label>Hafta kunlari</label>
        <div class="weekday-chips" id="weekdayChips"></div>
      </div>
      <div class="field">
        <label>Vaqtlar (vergul bilan)</label>
        <input id="medTimes" value="09:00, 21:00" required />
      </div>
      <div class="field">
        <label>Qoldiq soni — nechta dona bor (ixtiyoriy)</label>
        <input id="medStock" type="number" min="0" max="9999" placeholder="Masalan: 30" />
      </div>
      <div style="display:flex; justify-content:flex-end; gap:10px;">
        <button type="button" class="icon-pill" id="btnCancelModal">Bekor qilish</button>
        <button type="submit" class="btn-mint">💾 Saqlash</button>
      </div>
    </form>
  </div>

  <script>
    const urlTab = new URLSearchParams(location.search).get('tab');
    const state = {
      tab: 'mobile',
      isAdmin: false,
      phoneTab: 'home',
      autoSync: true,
      aiCall: null,
      showSplash: true,
      splashExiting: false,
      phoneAnimKey: 0,
      data: null,
      searchUsers: '',
      userFilter: 'all',
      searchMeds: '',
      logFilter: '',
      selectedDays: [1,2,3,4,5,6,7],
    };
    let aiCallTimer = null;
    let activeAiAudio = null;
    let splashPlayedOnce = false;
    let splashTimers = [];
    let isLoading = false;
    let animatePhoneNext = false;

    const DAY_LABELS = {1:'Dush',2:'Sesh',3:'Chor',4:'Pay',5:'Jum',6:'Shan',7:'Yak'};
    const BADGES = {
      taken: ['✅ Ichilgan', 'pill-green'],
      sent: ['📩 Yuborilgan', 'pill-amber'],
      snoozed: ['⏰ Kechiktirilgan', 'pill-amber'],
      skipped: ['❌ Ichilmagan', 'pill-red'],
      missed: ['⚠️ Javobsiz', 'pill-red'],
    };

    const ICONS = {
      bell: '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>',
      plus: '<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>',
      mic: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><path d="M12 19v3"/></svg>',
      pill: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m10.5 20.5 10-10a4.95 4.95 0 1 0-7-7l-10 10a4.95 4.95 0 1 0 7 7Z"/><path d="m8.5 8.5 7 7"/></svg>',
      chart: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>',
      home: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/></svg>',
      close: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>',
      info: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 16v-4M12 8h.01"/></svg>',
      send: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7M7 7h10v10"/></svg>',
      signal: '<svg width="15" height="10" viewBox="0 0 18 12" fill="#0e1a18"><rect x="0" y="7" width="3" height="5" rx="1"/><rect x="4.5" y="5" width="3" height="7" rx="1"/><rect x="9" y="2.5" width="3" height="9.5" rx="1"/><rect x="13.5" y="0" width="3" height="12" rx="1"/></svg>',
      wifi: '<svg width="13" height="10" viewBox="0 0 16 12" fill="none" stroke="#0e1a18" stroke-width="1.8" stroke-linecap="round"><path d="M1.5 4.2a10 10 0 0 1 13 0"/><path d="M4.2 7a6.5 6.5 0 0 1 7.6 0"/><circle cx="8" cy="10" r="1.1" fill="#0e1a18" stroke="none"/></svg>',
      phone: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>',
      user: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
      logo: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m10.5 20.5 10-10a4.95 4.95 0 1 0-7-7l-10 10a4.95 4.95 0 1 0 7 7Z"/><path d="m8.5 8.5 7 7"/></svg>',
    };

    function esc(s) {
      return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    function showToast(msg) {
      const el = document.getElementById('toastBanner');
      el.textContent = msg;
      el.style.display = 'block';
      setTimeout(() => { el.style.display = 'none'; }, 3600);
    }

    function applyAdminVisibility() {
      const show = Boolean(state.isAdmin);
      document.querySelectorAll('.admin-only').forEach(el => { el.style.display = show ? '' : 'none'; });
      const nav = document.getElementById('bottomNav');
      if (nav) nav.style.display = show ? 'flex' : 'none';
      const schedBtn = document.getElementById('btnScheduler');
      if (schedBtn) schedBtn.style.display = show ? '' : 'none';
      const lockBtn = document.getElementById('btnAdminAuth');
      if (lockBtn) {
        lockBtn.title = show ? 'Admin rejimidan chiqish' : 'Admin kirish';
        lockBtn.innerHTML = show
          ? '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#166534" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/></svg>'
          : '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>';
      }
      if (!show && ['overview','users','meds','logs'].includes(state.tab)) {
        state.tab = 'mobile';
      }
    }

    window.openAdminAuth = () => {
      if (state.isAdmin) {
        if (!confirm('Admin rejimidan chiqasizmi? («Bemorlar» yashiriladi)')) return;
        localStorage.removeItem('dori_admin_token');
        state.isAdmin = false;
        state.tab = 'mobile';
        applyAdminVisibility();
        showToast('🔒 Admin rejimi yopildi');
        load();
        return;
      }
      document.getElementById('adminPassInput').value = '';
      document.getElementById('adminLoginModal').style.display = 'grid';
      setTimeout(() => document.getElementById('adminPassInput').focus(), 50);
    };

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        const lm = document.getElementById('adminLoginModal');
        const am = document.getElementById('addModal');
        if (lm && lm.style.display !== 'none') lm.style.display = 'none';
        if (am && am.style.display !== 'none') am.style.display = 'none';
      }
    });

    window.submitAdminLogin = async (ev) => {
      ev.preventDefault();
      const password = document.getElementById('adminPassInput').value;
      try {
        const res = await apiCall('admin/login', 'POST', { password });
        localStorage.setItem('dori_admin_token', res.token);
        state.isAdmin = true;
        document.getElementById('adminLoginModal').style.display = 'none';
        applyAdminVisibility();
        showToast('🔓 Admin rejimi ochildi!');
        if (['overview','users','meds','logs'].includes(urlTab)) state.tab = urlTab;
        await load();
      } catch (err) {
        showToast('❌ ' + err.message);
      }
    };

    async function apiCall(route, method = 'GET', body = null) {
      const headers = { 'Content-Type': 'application/json' };
      const adminToken = localStorage.getItem('dori_admin_token') || '';
      if (adminToken) headers['X-Admin-Token'] = adminToken;
      const patientToken = localStorage.getItem('dori_patient_token') || '';
      if (patientToken) headers['Authorization'] = 'Bearer ' + patientToken;
      const opts = { method, headers };
      if (body) opts.body = JSON.stringify(body);
      const res = await fetch(`api.php?route=${encodeURIComponent(route)}`, opts);
      const json = await res.json();
      if (res.status === 401 && route.startsWith('patient/') && patientToken && !route.startsWith('patient/register')) {
        // Stale token (e.g. after DB reset) — clear it cleanly so user never gets stuck
        localStorage.removeItem('dori_patient_token');
      }
      if (!res.ok || json.ok === false) throw new Error(json.error || `HTTP ${res.status}`);
      return json;
    }

    function renderStatusBar() {
      return `
        <div class="ios-statusbar">
          <span>9:41</span>
          <div class="dynamic-island"></div>
          <div class="ios-status-icons">${ICONS.signal}${ICONS.wifi}<span class="ios-battery">99</span></div>
        </div>`;
    }

    function renderTicks(percent, leftLabel, rightLabel, count = 40) {
      const filled = Math.round((Math.min(100, Math.max(0, percent)) / 100) * count);
      const marker = Math.min(count - 1, Math.max(0, filled));
      let bars = '';
      for (let i = 0; i < count; i++) {
        bars += `<span class="tick-bar${i < filled ? ' filled' : ''}${i === marker ? ' marker' : ''}"></span>`;
      }
      return `
        <div class="tick-meter">${bars}</div>
        <div style="display:flex;justify-content:space-between;font-size:11.5px;color:var(--ink-600);">
          <span>${esc(leftLabel)}</span><span>${esc(rightLabel)}</span>
        </div>`;
    }

    const WEEKDAY_I18N = {
      uz: { Dush:'Dush', Sesh:'Sesh', Chor:'Chor', Pay:'Pay', Jum:'Jum', Shan:'Shan', Yak:'Yak' },
      ru: { Dush:'Пн', Sesh:'Вт', Chor:'Ср', Pay:'Чт', Jum:'Пт', Shan:'Сб', Yak:'Вс' },
      en: { Dush:'Mon', Sesh:'Tue', Chor:'Wed', Pay:'Thu', Jum:'Fri', Shan:'Sat', Yak:'Sun' },
    };

    function renderBarChart(weekly, compact = false, lang = 'uz') {
      const map = WEEKDAY_I18N[lang] || WEEKDAY_I18N.uz;
      const days = (weekly && weekly.length > 0)
        ? weekly
        : ['Dush', 'Sesh', 'Chor', 'Pay', 'Jum', 'Shan', 'Yak'].map(l => ({ date: '', label: l, taken: 0, total: 0, rate: 0 }));
      return `<div class="bar-chart" style="${compact ? 'height:126px;gap:9px;' : ''}">${days.map(w => `
        <div class="bar-col" title="${esc(w.date ? `${w.date}: ${w.taken}/${w.total} (${w.rate}%)` : `${map[w.label] || w.label}: 0%`)}">
          <div class="bar-track" style="${compact ? 'height:92px;max-width:28px;' : ''}"><div class="bar-fill" style="height:${w.rate > 0 ? Math.max(10, w.rate) : 6}%;${w.rate > 0 ? '' : 'opacity:0.28;'}"></div></div>
          <span class="bar-label" style="${compact ? 'font-size:10.5px;' : ''}">${esc(map[w.label] || w.label)}</span>
        </div>`).join('')}</div>`;
    }

    const I18N = {
      uz: {
        adherence: 'Bugungi intizom',
        takenOf: (a, b) => `${a} / ${b} dori ichildi`,
        add: 'Qo‘shish',
        aiCall: 'AI ovoz',
        name: 'Ism',
        report: 'Hisobot',
        todayStatus: 'Bugungi holat',
        seeAll: 'Barchasi',
        activeMeds: (n) => `Faol dorilar: ${n} ta`,
        dailyGoal: 'Kunlik reja',
        onTimeSub: 'O‘z vaqtida tasdiqlash foizi',
        takenShort: (n) => `${n} ichildi`,
        planShort: (n) => `${n} reja`,
        myMeds: 'Dorilarim',
        viewAll: 'Hammasini ko‘rish',
        active: 'Faol',
        paused: 'Pauza',
        noMeds: 'Hali dori qo‘shilmagan. «Qo‘shish» tugmasini bosing.',
        pcs: 'dona',
        days: 'kun',
        regTitle: 'Ro‘yxatdan o‘tish',
        regSub: 'Ilovani ochganda ism-familiya va tilni tanlaysiz',
        firstName: 'Ism',
        lastName: 'Familiya',
        phone: 'Telefon (AI qo‘ng‘iroq uchun)',
        langLabel: 'Til (AI ovozi ham shu tilda gapiradi)',
        saveContinue: 'Saqlash va davom etish →',
        reportsTitle: 'Hisobotlar',
        takenToday: 'Bugun ichilgan',
        onTimePct: (r) => `${r}% vaqtida`,
        weekly: 'Haftalik intizom',
        recent: 'Oxirgi eslatmalar',
        noLogs: 'Hali loglar yo‘q.',
        dockHome: 'Asosiy',
        dockMeds: 'Dorilar',
        dockProfile: 'Profil',
        dockStats: 'Hisobot',
        calling: (t) => `AI qo‘ng‘iroq qilmoqda • ${t}`,
        ended: 'Qo‘ng‘iroq tugadi (avtomatik yopildi)',
        speaking: 'Ovozli eslatma o‘qilmoqda…',
        spoken: 'Eslatma aytib bo‘lindi',
        btnTaken: '✅ Ichdim',
        btnSnooze: '⏰ 10 daq.',
        btnHangup: '📵 Qo‘ng‘iroqni yopish',
        langToast: 'Til o‘zgartirildi: O‘zbekcha',
        confirmedToday: 'Bugun tasdiqlangan',
        completeGoal: 'Kunlik maqsadni bajaring',
        goalProgress: (t, p) => `${p} ta rejadan ${t} tasi ichildi`,
        addMedBtn: 'Dori qo‘shish',
        nowLbl: 'Hozir',
        goalLbl: 'Maqsad',
        weeklyStats: 'Haftalik statistika',
        everyDay: 'Har kuni',
        infoToast: 'Barcha ma’lumotlar @dori_time_bot bilan jonli sinxronlanadi',
        countUnit: 'ta',
      },
      ru: {
        adherence: 'Дисциплина сегодня',
        takenOf: (a, b) => `${a} / ${b} принято`,
        add: 'Добавить',
        aiCall: 'AI Звонок',
        name: 'Имя',
        report: 'Отчёт',
        todayStatus: 'Сегодня',
        seeAll: 'Все',
        activeMeds: (n) => `Активных лекарств: ${n}`,
        dailyGoal: 'План на день',
        onTimeSub: 'Процент приёма вовремя',
        takenShort: (n) => `${n} принято`,
        planShort: (n) => `${n} план`,
        myMeds: 'Мои лекарства',
        viewAll: 'Показать все',
        active: 'Активно',
        paused: 'Пауза',
        noMeds: 'Лекарств пока нет. Нажмите «Добавить».',
        pcs: 'шт.',
        days: 'дн.',
        regTitle: 'Регистрация',
        regSub: 'Укажите имя, фамилию и язык озвучки AI',
        firstName: 'Имя',
        lastName: 'Фамилия',
        phone: 'Телефон (для звонков AI)',
        langLabel: 'Язык (AI будет говорить на нём)',
        saveContinue: 'Сохранить и продолжить →',
        reportsTitle: 'Отчёты',
        takenToday: 'Принято сегодня',
        onTimePct: (r) => `${r}% вовремя`,
        weekly: 'Недельная дисциплина',
        recent: 'Последние напоминания',
        noLogs: 'Логов пока нет.',
        dockHome: 'Главная',
        dockMeds: 'Лекарства',
        dockProfile: 'Профиль',
        dockStats: 'Отчёт',
        calling: (t) => `AI звонит • ${t}`,
        ended: 'Звонок завершён (автоматически)',
        speaking: 'Озвучивается напоминание…',
        spoken: 'Напоминание озвучено',
        btnTaken: '✅ Принял(а)',
        btnSnooze: '⏰ 10 мин.',
        btnHangup: '📵 Завершить',
        langToast: 'Язык изменён: Русский (AI говорит по-русски)',
        confirmedToday: 'Подтверждено сегодня',
        completeGoal: 'Выполните дневной план',
        goalProgress: (t, p) => `Принято ${t} из ${p} по плану`,
        addMedBtn: 'Добавить лекарство',
        nowLbl: 'Сейчас',
        goalLbl: 'Цель',
        weeklyStats: 'Недельная статистика',
        everyDay: 'Каждый день',
        infoToast: 'Все данные синхронизируются с @dori_time_bot',
        countUnit: 'шт.',
      },
      en: {
        adherence: 'Today’s adherence',
        takenOf: (a, b) => `${a} / ${b} doses taken`,
        add: 'Add',
        aiCall: 'AI Call',
        name: 'Name',
        report: 'Reports',
        todayStatus: 'Today’s status',
        seeAll: 'See all',
        activeMeds: (n) => `Active medicines: ${n}`,
        dailyGoal: 'Daily goal',
        onTimeSub: 'On-time confirmation rate',
        takenShort: (n) => `${n} taken`,
        planShort: (n) => `${n} planned`,
        myMeds: 'My medicines',
        viewAll: 'View all',
        active: 'Active',
        paused: 'Paused',
        noMeds: 'No medicines yet. Tap “Add”.',
        pcs: 'pcs',
        days: 'd',
        regTitle: 'Profile & Language',
        regSub: 'Enter your name and choose the AI voice language',
        firstName: 'First name',
        lastName: 'Last name',
        phone: 'Phone (for AI calls)',
        langLabel: 'Language (AI will speak in it)',
        saveContinue: 'Save and continue →',
        reportsTitle: 'Reports',
        takenToday: 'Taken today',
        onTimePct: (r) => `${r}% on time`,
        weekly: 'Weekly adherence',
        recent: 'Recent reminders',
        noLogs: 'No logs yet.',
        dockHome: 'Home',
        dockMeds: 'Meds',
        dockProfile: 'Profile',
        dockStats: 'Reports',
        calling: (t) => `AI is calling • ${t}`,
        ended: 'Call ended (auto hang-up)',
        speaking: 'Speaking reminder aloud…',
        spoken: 'Reminder delivered',
        btnTaken: '✅ Taken',
        btnSnooze: '⏰ 10 min',
        btnHangup: '📵 End call',
        langToast: 'Language changed: English (AI speaks English)',
        confirmedToday: 'Confirmed today',
        completeGoal: 'Complete your daily goal',
        goalProgress: (t, p) => `${t} of ${p} planned doses taken`,
        addMedBtn: 'Add medicine',
        nowLbl: 'Now',
        goalLbl: 'Goal',
        weeklyStats: 'Weekly statistics',
        everyDay: 'Every day',
        infoToast: 'All data syncs live with @dori_time_bot',
        countUnit: '',
      },
    };

    const FLAG_SVG = {
      uz: '<svg width="14" height="10" viewBox="0 0 18 12" style="border-radius:2px;flex-shrink:0;"><rect width="18" height="3.6" fill="#0099b5"/><rect y="3.6" width="18" height="0.6" fill="#ce1126"/><rect y="4.2" width="18" height="3.6" fill="#fff"/><rect y="7.8" width="18" height="0.6" fill="#ce1126"/><rect y="8.4" width="18" height="3.6" fill="#1eb53a"/></svg>',
      ru: '<svg width="14" height="10" viewBox="0 0 18 12" style="border-radius:2px;flex-shrink:0;"><rect width="18" height="4" fill="#fff"/><rect y="4" width="18" height="4" fill="#0039a6"/><rect y="8" width="18" height="4" fill="#d52b1e"/></svg>',
      en: '<svg width="14" height="10" viewBox="0 0 18 12" style="border-radius:2px;flex-shrink:0;"><rect width="18" height="12" fill="#012169"/><path d="M0 0l18 12M18 0L0 12" stroke="#fff" stroke-width="2.2"/><path d="M0 0l18 12M18 0L0 12" stroke="#c8102e" stroke-width="1"/><path d="M9 0v12M0 6h18" stroke="#fff" stroke-width="3.6"/><path d="M9 0v12M0 6h18" stroke="#c8102e" stroke-width="2"/></svg>',
    };

    function getUserLang(user) {
      const l = String(user?.lang || 'uz');
      return ['uz', 'ru', 'en'].includes(l) ? l : 'uz';
    }

    function renderMobileStage(k, users, meds, weekly, logs) {
      const firstUser = users[0] || { id: 0, patient_name: 'Dori Vaqti', lang: 'uz' };
      const lang = getUserLang(firstUser);
      const t = I18N[lang];
      const initial = String(firstUser.patient_name || 'D').charAt(0).toUpperCase();
      const takenToday = k.today_taken ?? 0;
      const plannedToday = Math.max(k.today_scheduled ?? 0, takenToday);
      const rate = k.adherence_rate ?? 0;

      const langSwitcher = `
        <div style="display:inline-flex;gap:3px;padding:3px;border-radius:999px;background:rgba(255,255,255,0.12);border:1px solid rgba(255,255,255,0.16);">
          ${['uz','ru','en'].map(code => `
            <button type="button" onclick="setAppLang('${code}', ${firstUser.id || 0})"
              style="border:none;border-radius:999px;padding:4px 7px;cursor:pointer;display:inline-flex;align-items:center;gap:4px;font-family:inherit;font-size:10px;font-weight:800;${lang === code ? 'background:#ffffff;color:#102d2a;' : 'background:transparent;color:rgba(255,255,255,0.8);'}">
              ${FLAG_SVG[code]}<span>${code.toUpperCase()}</span>
            </button>`).join('')}
        </div>`;

      let leftBody = '';
      if (state.phoneTab === 'home') {
        leftBody = `
          <div class="phone-card-tray">
            <div class="phone-card-front">
              <div class="phone-card-meta">
                <span>${esc(firstUser.patient_name || 'Dori Vaqti')}</span>
                <span style="color:var(--bg-mint-soft);">@dori_time_bot</span>
              </div>
              <div style="font-size:11.5px;color:rgba(255,255,255,0.72);margin-bottom:3px;">${t.adherence}</div>
              <div class="phone-card-balance-row">
                <div>
                  <div style="font-size:34px;font-weight:800;letter-spacing:-0.03em;line-height:1.05;">${rate}%</div>
                  <div style="font-size:11.5px;color:rgba(255,255,255,0.72);margin-top:4px;">${t.takenOf(takenToday, plannedToday)}</div>
                </div>
              </div>
              <div style="margin-top:12px;">${langSwitcher}</div>
            </div>
          </div>

          <div class="phone-qa-grid">
            <button class="phone-qa-btn" onclick="openAddModal()"><span class="phone-qa-circle">${ICONS.plus}</span><span>${t.add}</span></button>
            <button class="phone-qa-btn" onclick="startAiCall(${firstUser.id || 0}, '${lang}')"><span class="phone-qa-circle accent-ai">${ICONS.phone}</span><span>${t.aiCall}</span></button>
            <button class="phone-qa-btn" onclick="setPhoneTab('onboarding')"><span class="phone-qa-circle">${ICONS.user}</span><span>${t.name}</span></button>
            <button class="phone-qa-btn" onclick="setPhoneTab('stats')"><span class="phone-qa-circle">${ICONS.chart}</span><span>${t.report}</span></button>
          </div>

          <div class="phone-section-row"><span>${t.todayStatus}</span><button class="phone-section-link" onclick="setPhoneTab('stats')">${t.seeAll}</button></div>
          <div class="phone-white-card" style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
            <div style="display:flex;align-items:center;gap:10px;">
              <div class="phone-mini-icon">${ICONS.pill}</div>
              <div>
                <div style="font-size:13px;font-weight:700;">${esc(firstUser.patient_name || 'Bemor')}</div>
                <div style="font-size:11px;color:var(--ink-600);">${t.activeMeds(meds.length)}</div>
              </div>
            </div>
            <span class="pill pill-green" style="font-size:11px;">${rate}%</span>
          </div>

          <div class="phone-white-card">
            <div style="font-size:13px;font-weight:700;margin-bottom:2px;">${t.dailyGoal}</div>
            <div style="font-size:11px;color:var(--ink-600);margin-bottom:8px;">${t.onTimeSub}</div>
            ${renderTicks(rate, t.takenShort(takenToday), t.planShort(plannedToday), 32)}
          </div>

          <div class="phone-section-row"><span>${t.myMeds}</span><button class="phone-section-link" onclick="setPhoneTab('meds')">${t.viewAll}</button></div>
          <div class="phone-white-card">
            ${meds.slice(0, 3).map(m => `
              <div class="phone-mini-row">
                <div style="display:flex;align-items:center;gap:10px;">
                  <div class="phone-mini-icon">${ICONS.pill}</div>
                  <div>
                    <div style="font-size:12.5px;font-weight:700;">${esc(m.title)}</div>
                    <div style="font-size:11px;color:var(--ink-600);">${esc((m.times || []).join(', '))}</div>
                  </div>
                </div>
                <span class="pill ${m.is_active ? 'pill-green' : 'pill-gray'}" style="font-size:10px;">${m.is_active ? t.active : t.paused}</span>
              </div>`).join('') || `<div style="font-size:12px;color:var(--ink-600);">${t.noMeds}</div>`}
          </div>`;
      } else if (state.phoneTab === 'meds') {
        leftBody = `
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;gap:6px;">
            <div style="font-size:18px;font-weight:800;">${t.myMeds}</div>
            <div style="display:flex;gap:6px;">
              <button class="icon-pill" style="height:34px;padding:0 10px;font-size:11.5px;gap:5px;" onclick="openAddModal(true)" title="Ovoz bilan dori qo‘shish">${ICONS.mic}<span>Ovoz</span></button>
              <button class="btn-mint" style="padding:8px 12px;font-size:12px;" onclick="openAddModal(false)">+ ${t.add}</button>
            </div>
          </div>
          ${meds.map(m => {
            const stockBadge = m.stock_count !== null && m.stock_count !== undefined
              ? `<div style="margin-top:5px;"><span class="pill ${m.is_low_stock ? 'pill-red' : 'pill-green'}" style="font-size:10px;">${m.is_low_stock ? '⚠️' : '📦'} ${m.stock_count} ${t.pcs}${m.days_left !== null ? ` (~${m.days_left} ${t.days})` : ''}</span></div>`
              : '';
            return `
            <div class="phone-white-card" style="display:flex;justify-content:space-between;align-items:center;gap:10px;">
              <div>
                <div style="font-size:13.5px;font-weight:700;">${esc(m.title)}</div>
                ${m.dose_text ? `<div style="font-size:11px;color:var(--ink-600);">${esc(m.dose_text)}</div>` : ''}
                <div style="font-size:11px;color:var(--forest-900);font-weight:600;margin-top:4px;">${esc(m.weekdays_label)} • ${esc((m.times || []).join(', '))}</div>
                ${stockBadge}
              </div>
              <button class="ios-switch ${m.is_active ? 'on' : ''}" onclick="toggleMed(${m.id})" aria-label="Holat"><span></span></button>
            </div>`;
          }).join('') || `<div class="phone-white-card" style="font-size:12.5px;color:var(--ink-600);">${t.noMeds}</div>`}`;
      } else if (state.phoneTab === 'onboarding') {
        leftBody = `
          <div style="font-size:18px;font-weight:800;margin-bottom:4px;">${t.regTitle}</div>
          <div style="font-size:11.5px;color:var(--ink-600);margin-bottom:12px;">${t.regSub}</div>
          <form class="phone-white-card" onsubmit="submitOnboarding(event)">
            <input type="hidden" id="obUserId" value="${firstUser.id || 0}" />
            <div class="field"><label>${t.firstName}</label><input id="obFirstName" value="${esc(firstUser.first_name || firstUser.patient_name || '')}" placeholder="Abdulvohid" required /></div>
            <div class="field"><label>${t.lastName}</label><input id="obLastName" value="${esc(firstUser.last_name || '')}" placeholder="Karimov" required /></div>
            <div class="field"><label>${t.phone}</label><input id="obPhone" value="${esc(firstUser.phone || '+998 ')}" placeholder="+998 90 123 45 67" /></div>
            <div class="field">
              <label>${t.langLabel}</label>
              <select id="obLang">
                <option value="uz" ${lang === 'uz' ? 'selected' : ''}>UZ — O‘zbekcha</option>
                <option value="ru" ${lang === 'ru' ? 'selected' : ''}>RU — Русский</option>
                <option value="en" ${lang === 'en' ? 'selected' : ''}>EN — English</option>
              </select>
            </div>
            <div class="field">
              <label>${lang === 'ru' ? 'Голос AI' : (lang === 'en' ? 'AI voice' : 'AI ovoz turi')}</label>
              <select id="obVoiceGender">
                <option value="auto" ${(firstUser.voice_gender || 'auto') === 'auto' ? 'selected' : ''}>${lang === 'ru' ? 'Авто (по имени)' : (lang === 'en' ? 'Auto (by name)' : 'Avto (ismga qarab)')}</option>
                <option value="male" ${firstUser.voice_gender === 'male' ? 'selected' : ''}>${lang === 'ru' ? 'Мужской (Sardor / Dmitry)' : (lang === 'en' ? 'Male (Sardor / Guy)' : 'Erkak ovozi (Sardor)')}</option>
                <option value="female" ${firstUser.voice_gender === 'female' ? 'selected' : ''}>${lang === 'ru' ? 'Женский (Madina / Svetlana)' : (lang === 'en' ? 'Female (Madina / Jenny)' : 'Ayol ovozi (Madina)')}</option>
              </select>
            </div>
            <button type="submit" class="btn-dark" style="width:100%;">${t.saveContinue}</button>
          </form>`;
      } else {
        leftBody = `
          <div style="font-size:18px;font-weight:800;margin-bottom:12px;">${t.reportsTitle}</div>
          <div class="phone-white-card">
            <div style="font-size:12px;color:var(--ink-600);font-weight:600;">${t.takenToday}</div>
            <div style="font-size:34px;font-weight:800;margin:4px 0;">${k.today_taken ?? 0}</div>
            <span class="pill pill-green">${t.onTimePct(rate)}</span>
          </div>
          <div class="phone-white-card">
            <div style="font-size:13.5px;font-weight:700;margin-bottom:8px;">${t.weekly}</div>
            ${renderBarChart(weekly, true, lang)}
          </div>
          <div class="phone-white-card">
            <div style="font-size:13.5px;font-weight:700;margin-bottom:8px;">${t.recent}</div>
            ${logs.slice(0, 4).map(l => {
              const b = BADGES[l.status] || [l.status, 'pill-gray'];
              return `<div class="phone-mini-row"><div><div style="font-size:12px;font-weight:700;">${esc(l.scheduled_time)}</div><div style="font-size:10.5px;color:var(--ink-600);">${esc((l.medications || []).map(m => m.title).join(', '))}</div></div><span class="pill ${b[1]}" style="font-size:10px;">${b[0]}</span></div>`;
            }).join('') || `<div style="font-size:12px;color:var(--ink-600);">${t.noLogs}</div>`}
          </div>`;
      }

      return `
      <div class="phone-stage" style="padding-top:6px;">
          <div class="mobile-sub-tabs">
            <button class="${state.phoneTab === 'home' ? 'active' : ''}" onclick="setPhoneTab('home')">${t.dockHome}</button>
            <button class="${state.phoneTab === 'meds' ? 'active' : ''}" onclick="setPhoneTab('meds')">${t.dockMeds}</button>
            <button class="${state.phoneTab === 'onboarding' ? 'active' : ''}" onclick="setPhoneTab('onboarding')">${t.dockProfile}</button>
            <button class="${state.phoneTab === 'stats' ? 'active' : ''}" onclick="setPhoneTab('stats')">${t.dockStats}</button>
          </div>
          <!-- Left Interactive iPhone -->
          <div class="iphone-shell">
            <div class="iphone-screen">
              ${renderStatusBar()}
              <div class="iphone-scroll">
                <div class="iphone-topbar">
                  <div class="iphone-brand" onclick="replaySplash()" style="cursor:pointer;" title="Ochilish animatsiyasini qayta ko‘rish">
                    <span class="iphone-brand-icon">${ICONS.logo}</span>
                    <span>DORI VAQTI</span>
                  </div>
                  <div style="display:flex;align-items:center;gap:8px;">
                    <button class="iphone-circle-btn" onclick="load()" title="Yangilash">${ICONS.bell}<span class="iphone-notif-dot"></span></button>
                    <div class="iphone-avatar">${esc(initial)}</div>
                  </div>
                </div>
                <div class="${animatePhoneNext ? 'phone-anim-enter' : ''}" data-anim="${state.phoneAnimKey}">${leftBody}</div>
              </div>
              <div class="phone-bottom-scrim"></div>
              <div class="phone-floating-dock">
                <button class="phone-dock-btn ${state.phoneTab === 'home' ? 'active' : ''}" onclick="setPhoneTab('home')">${ICONS.home}<span>${t.dockHome}</span></button>
                <button class="phone-dock-btn ${state.phoneTab === 'meds' ? 'active' : ''}" onclick="setPhoneTab('meds')">${ICONS.pill}<span>${t.dockMeds}</span></button>
                <button class="phone-dock-btn ${state.phoneTab === 'onboarding' ? 'active' : ''}" onclick="setPhoneTab('onboarding')">${ICONS.user}<span>${t.dockProfile}</span></button>
                <button class="phone-dock-btn ${state.phoneTab === 'stats' ? 'active' : ''}" onclick="setPhoneTab('stats')">${ICONS.chart}<span>${t.dockStats}</span></button>
              </div>
              ${state.showSplash ? renderSplashOverlay(lang) : ''}
              ${state.aiCall ? renderAiCallOverlay(state.aiCall) : ''}
              <div class="ios-home-bar"></div>
            </div>
          </div>

          <!-- Right Interactive iPhone (Rewards/Reports screen style) -->
          <div class="iphone-shell offset-right">
            <div class="iphone-screen">
              ${renderStatusBar()}
              <div class="iphone-scroll" style="padding-bottom:32px;">
                <div class="iphone-topbar">
                  <button class="iphone-circle-btn" onclick="switchTab('overview')" title="Admin panel">${ICONS.close}</button>
                  <div style="font-weight:700;font-size:16px;color:var(--forest-900);">${t.reportsTitle}</div>
                  <button class="iphone-circle-btn" onclick="showToast('${t.infoToast}')" aria-label="Ma'lumot">${ICONS.info}</button>
                </div>

                <div class="phone-white-card" style="padding:18px;">
                  <div style="display:flex;justify-content:space-between;align-items:center;">
                    <span style="font-size:12.5px;color:var(--ink-600);font-weight:600;">${t.confirmedToday}</span>
                    <div style="display:flex;align-items:center;gap:7px;">
                      <span style="font-size:11px;font-weight:600;color:var(--ink-600);">Auto-sync</span>
                      <button class="ios-switch ${state.autoSync ? 'on' : ''}" onclick="toggleAutoSync()" aria-label="Auto-sync"><span></span></button>
                    </div>
                  </div>
                  <div style="font-size:38px;font-weight:800;letter-spacing:-0.03em;margin:8px 0 10px;">${takenToday}${t.countUnit ? ' ' + t.countUnit : ''}</div>
                  <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <span class="pill" style="background:#fdeaf0;color:#9d174d;">✦ ${t.onTimePct(rate)}</span>
                    <span class="pill pill-gray">◷ ${t.everyDay}</span>
                  </div>
                </div>

                <div class="phone-white-card" style="padding:18px;">
                  <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;">
                    <div class="phone-mini-icon" style="width:40px;height:40px;border-radius:14px;">${ICONS.pill}</div>
                    <div>
                      <div style="font-size:14px;font-weight:700;">${t.completeGoal}</div>
                      <div style="font-size:11.5px;color:var(--ink-600);">${t.goalProgress(takenToday, plannedToday)}</div>
                    </div>
                  </div>
                  <button class="btn-mint" style="width:100%;padding:13px;border-radius:14px;" onclick="openAddModal()">${t.addMedBtn}</button>
                  ${renderTicks(rate, `${takenToday} ${t.nowLbl}`, `${plannedToday} ${t.goalLbl}`, 34)}
                </div>

                <div class="phone-white-card" style="padding:18px;">
                  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                    <span style="font-size:14.5px;font-weight:700;">${t.weeklyStats}</span>
                    <span class="pill pill-gray">2026</span>
                  </div>
                  ${renderBarChart(weekly, true, lang)}
                </div>
              </div>
              <div class="ios-home-bar"></div>
            </div>
          </div>
        </div>`;
    }

    function render() {
      const root = document.getElementById('viewRoot');
      const d = state.data;
      if (!d) return;
      const k = d.kpis || {};
      const users = d.users || [];
      const meds = d.medications || [];
      const logs = d.recent_logs || [];
      const weekly = d.weekly_chart || [];

      if (state.tab === 'overview') {
        root.innerHTML = `
          <div class="dashboard-grid">
            <div>
              <div class="stack-card-wrap" style="padding-top:0;">
                <div class="hero-card">
                  <div class="hero-top"><span>**** LIVE BOT</span><span class="hero-badge">${k.active_users ?? 0} bemor faol</span></div>
                  <div class="hero-sub">Bugungi dori ichilish ko‘rsatkichi</div>
                  <div class="hero-metric">${k.adherence_rate ?? 0}%</div>
                  <div class="hero-sub">${k.today_taken ?? 0} ichildi • ${k.today_pending ?? 0} kutilmoqda • ${k.today_missed ?? 0} javobsiz</div>
                </div>
              </div>
              <div class="quick-actions">
                <button class="qa-item" onclick="openAddModal()"><span class="qa-circle">${ICONS.plus}</span><span class="qa-label">Qo‘shish</span></button>
                <button class="qa-item" onclick="runScheduler()"><span class="qa-circle"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/></svg></span><span class="qa-label">Navbat</span></button>
                <button class="qa-item" onclick="switchTab('users')"><span class="qa-circle">${ICONS.user}</span><span class="qa-label">Bemorlar</span></button>
                <button class="qa-item" onclick="switchTab('mobile')"><span class="qa-circle">${ICONS.phone}</span><span class="qa-label">Mobil UI</span></button>
              </div>
              <div class="card">
                <div class="card-title-row"><div class="card-title">Kunlik maqsad</div><span class="pill pill-green">Auto-sync</span></div>
                ${renderTicks(k.adherence_rate ?? 0, `${k.today_taken ?? 0} ta ichildi`, `${k.today_scheduled ?? 0} ta reja`)}
                <button class="btn-mint" style="width:100%;margin-top:16px;" onclick="switchTab('meds')">Dorilar jadvalini ko‘rish</button>
              </div>
            </div>
            <div>
              <div class="kpi-strip">
                <div class="kpi-box"><div class="kpi-label">Jami foydalanuvchi</div><div class="kpi-val">${k.total_users ?? 0}</div></div>
                <div class="kpi-box"><div class="kpi-label" style="color:#1b6d3c;">Foydalanyapti</div><div class="kpi-val" style="color:#1b6d3c;">${k.using_users ?? 0}</div></div>
                <div class="kpi-box"><div class="kpi-label" style="color:#9b1c1c;">Foydalanmayapti</div><div class="kpi-val" style="color:#9b1c1c;">${k.inactive_users ?? 0}</div></div>
                <div class="kpi-box"><div class="kpi-label">Faol dorilar</div><div class="kpi-val">${k.active_medications ?? 0}</div></div>
              </div>
              ${(k.low_stock_count ?? 0) > 0 ? `<div class="card" style="margin-bottom:14px;padding:12px 16px;background:#fde4e4;color:#9b1c1c;font-weight:700;font-size:13px;display:flex;justify-content:space-between;align-items:center;"><span>⚠️ ${k.low_stock_count} ta dori tugayapti (5 kunlikdan kam qoldi)</span><button class="icon-pill" style="height:30px;padding:0 12px;font-size:11.5px;" onclick="switchTab('meds')">Ko‘rish</button></div>` : ''}
              <div class="card" style="margin-bottom:20px;">
                <div class="card-title-row"><div class="card-title">Haftalik intizom</div><span class="pill pill-gray">Oxirgi 7 kun</span></div>
                ${renderBarChart(weekly)}
              </div>
              <div class="card">
                <div class="card-title-row"><div class="card-title">Oxirgi eslatmalar</div><button class="icon-pill" onclick="switchTab('logs')">Barchasi →</button></div>
                <div class="table-wrap">
                  <table>
                    <thead><tr><th>Bemor</th><th>Vaqt</th><th>Dorilar</th><th>Holat</th></tr></thead>
                    <tbody>${logs.length === 0 ? '<tr><td colspan="4" style="color:var(--ink-600)">Hali eslatmalar tarixi yo‘q.</td></tr>' : logs.map(l => {
                      const b = BADGES[l.status] || [l.status, 'pill-gray'];
                      return `<tr><td><b>${esc(l.patient_name || '#' + l.telegram_chat_id)}</b></td><td>${esc(l.scheduled_date)} <b>${esc(l.scheduled_time)}</b></td><td>${esc((l.medications || []).map(m => m.title).join(', '))}</td><td><span class="pill ${b[1]}">${b[0]}</span></td></tr>`;
                    }).join('')}</tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>`;
      } else if (state.tab === 'users') {
        const uq = state.searchUsers.trim().toLowerCase();
        const usingList = users.filter(u => Boolean(u.is_using));
        const inactiveList = users.filter(u => !u.is_using);
        const baseList = state.userFilter === 'using' ? usingList : (state.userFilter === 'inactive' ? inactiveList : users);
        const filteredUsers = uq
          ? baseList.filter(u => `${u.patient_name || ''} ${u.telegram_username || ''} ${u.phone || ''}`.toLowerCase().includes(uq))
          : baseList;
        const fmtAct = (u) => {
          if (!u.last_activity_at) return '—';
          return u.days_inactive === 0 ? 'Bugun' : `${u.days_inactive} kun oldin`;
        };
        root.innerHTML = `
          <div class="kpi-strip" style="margin-bottom:14px;">
            <div class="kpi-box"><div class="kpi-label">Jami</div><div class="kpi-val">${users.length}</div></div>
            <div class="kpi-box"><div class="kpi-label" style="color:#1b6d3c;">🟢 Foydalanyapti</div><div class="kpi-val" style="color:#1b6d3c;">${usingList.length}</div></div>
            <div class="kpi-box"><div class="kpi-label" style="color:#9b1c1c;">⚪ Foydalanmayapti</div><div class="kpi-val" style="color:#9b1c1c;">${inactiveList.length}</div></div>
            <div class="kpi-box"><div class="kpi-label">Faollik foizi</div><div class="kpi-val">${users.length ? Math.round((usingList.length / users.length) * 100) : 0}%</div></div>
          </div>
          <div class="card">
            <div class="card-title-row" style="gap:10px;flex-wrap:wrap;">
              <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                <button class="${state.userFilter === 'all' ? 'btn-dark' : 'icon-pill'}" style="padding:7px 12px;font-size:12px;" onclick="state.userFilter='all';render();">Barchasi (${users.length})</button>
                <button class="${state.userFilter === 'using' ? 'btn-dark' : 'icon-pill'}" style="padding:7px 12px;font-size:12px;" onclick="state.userFilter='using';render();">Foydalanyapti (${usingList.length})</button>
                <button class="${state.userFilter === 'inactive' ? 'btn-dark' : 'icon-pill'}" style="padding:7px 12px;font-size:12px;" onclick="state.userFilter='inactive';render();">Foydalanmayapti (${inactiveList.length})</button>
              </div>
              <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                <input class="icon-pill" style="cursor:text;min-width:160px;" placeholder="Qidirish..." value="${esc(state.searchUsers)}" oninput="state.searchUsers=this.value;render();" />
                ${inactiveList.length > 0 ? `<button class="icon-pill" style="background:#fde4e4;color:#9b1c1c;border-color:rgba(155,28,28,0.2);" onclick="deleteInactiveUsers(${inactiveList.length})">🗑 Ishlatmayotganlarni o‘chirish (${inactiveList.length})</button>` : ''}
              </div>
            </div>
            <div class="table-wrap">
              <table>
                <thead><tr><th>Ism</th><th>Aloqa</th><th>Dorilar</th><th>Oxirgi faollik</th><th>Holat</th><th>Amal</th></tr></thead>
                <tbody>${filteredUsers.map(u => `
                  <tr>
                    <td><b>${esc(u.patient_name || 'Kiritilmagan')}</b><div style="font-size:11px;color:var(--ink-600);">${esc((u.lang || 'uz').toUpperCase())} • ${u.taken_count}/${u.total_logs_count} ichilgan</div></td>
                    <td>${esc(u.telegram_username ? '@' + u.telegram_username : (u.phone || u.telegram_chat_id))}</td>
                    <td>${u.active_meds_count} ta</td>
                    <td style="font-size:12px;color:var(--ink-600);">${esc(fmtAct(u))}</td>
                    <td><span class="pill ${u.is_using ? 'pill-green' : 'pill-red'}">${u.is_using ? 'Foydalanyapti' : 'Foydalanmayapti'}</span><div style="font-size:10.5px;color:var(--ink-600);margin-top:2px;">${esc(u.status_reason || '')}</div></td>
                    <td style="display:flex;gap:6px;flex-wrap:nowrap;">
                      <button class="icon-pill" onclick="sendTest(${u.id})" title="Test eslatma">Test</button>
                      <button class="icon-pill" onclick="toggleUser(${u.id})" title="${u.is_active ? 'To‘xtatish' : 'Yoqish'}">${u.is_active ? '⏸' : '▶️'}</button>
                      <button class="icon-pill" style="color:#9b1c1c;" onclick="deleteUser(${u.id}, '${esc(u.patient_name || ('#' + u.id)).replace(/'/g, '')}')" title="O‘chirish">🗑</button>
                    </td>
                  </tr>`).join('') || '<tr><td colspan="6" style="color:var(--ink-600);">Hech narsa topilmadi.</td></tr>'}</tbody>
              </table>
            </div>
          </div>`;
      } else if (state.tab === 'meds') {
        const mq = state.searchMeds.trim().toLowerCase();
        const filteredMeds = mq
          ? meds.filter(m => `${m.title || ''} ${m.patient_name || ''} ${m.dose_text || ''}`.toLowerCase().includes(mq))
          : meds;
        root.innerHTML = `<div class="card"><div class="card-title-row" style="gap:10px;flex-wrap:wrap;"><div class="card-title">Dorilar jadvali (${filteredMeds.length})</div><div style="display:flex;gap:8px;flex-wrap:wrap;"><input class="icon-pill" style="cursor:text;min-width:160px;" placeholder="Qidirish..." value="${esc(state.searchMeds)}" oninput="state.searchMeds=this.value;render();" /><button class="btn-mint" onclick="openAddModal()">+ Yangi dori</button></div></div><div class="table-wrap"><table><thead><tr><th>Bemor</th><th>Dori</th><th>Kunlar</th><th>Vaqtlar</th><th>Qoldiq</th><th>Holat</th><th>Amal</th></tr></thead><tbody>${filteredMeds.map(m => {
          const stockHtml = (m.stock_count !== null && m.stock_count !== undefined)
            ? `<span class="pill ${m.is_low_stock ? 'pill-red' : 'pill-green'}">${m.is_low_stock ? '⚠️' : '📦'} ${m.stock_count} dona${m.days_left !== null ? ` (~${m.days_left}k)` : ''}</span>`
            : `<span style="color:var(--ink-400);font-size:12px;">—</span>`;
          return `
          <tr>
            <td>${esc(m.patient_name || '#' + m.telegram_chat_id)}</td>
            <td><b>${esc(m.title)}</b>${m.dose_text ? `<div style="font-size:12px;color:var(--ink-600)">${esc(m.dose_text)}</div>` : ''}</td>
            <td>${esc(m.weekdays_label)}</td>
            <td>${esc((m.times || []).join(', '))}</td>
            <td>${stockHtml}</td>
            <td><span class="pill ${m.is_active ? 'pill-green' : 'pill-gray'}">${m.is_active ? 'Faol' : 'Pauza'}</span></td>
            <td style="display:flex;gap:8px;">
              <button class="icon-pill" title="Qoldiqni +10 ga oshirish" onclick="restockMed(${m.id}, ${Number(m.stock_count ?? 0) + 10})">+10</button>
              <button class="icon-pill" onclick="toggleMed(${m.id})">${m.is_active ? '⏸' : '▶️'}</button>
              <button class="icon-pill" onclick="deleteMed(${m.id})">🗑</button>
            </td>
          </tr>`;
        }).join('') || '<tr><td colspan="7" style="color:var(--ink-600);">Hech narsa topilmadi.</td></tr>'}</tbody></table></div></div>`;
      } else if (state.tab === 'logs') {
        const filteredLogs = state.logFilter ? logs.filter(l => l.status === state.logFilter) : logs;
        const recentCalls = d.recent_calls || [];
        root.innerHTML = `
          <div class="card" style="margin-bottom:18px;">
            <div class="card-title-row" style="gap:10px;flex-wrap:wrap;">
              <div class="card-title">Eslatmalar tarixi (${filteredLogs.length})</div>
              <select class="icon-pill" onchange="state.logFilter=this.value;render();">
                <option value="" ${state.logFilter === '' ? 'selected' : ''}>Barchasi</option>
                <option value="taken" ${state.logFilter === 'taken' ? 'selected' : ''}>Ichilgan</option>
                <option value="sent" ${state.logFilter === 'sent' ? 'selected' : ''}>Yuborilgan</option>
                <option value="snoozed" ${state.logFilter === 'snoozed' ? 'selected' : ''}>Kechiktirilgan</option>
                <option value="skipped" ${state.logFilter === 'skipped' ? 'selected' : ''}>Ichilmagan</option>
                <option value="missed" ${state.logFilter === 'missed' ? 'selected' : ''}>Javobsiz</option>
              </select>
            </div>
            <div class="table-wrap"><table><thead><tr><th>ID</th><th>Bemor</th><th>Sana / Vaqt</th><th>Dorilar</th><th>Urinish</th><th>Holat</th></tr></thead><tbody>${filteredLogs.map(l => {
              const b = BADGES[l.status] || [l.status, 'pill-gray'];
              return `<tr><td>#${l.id}</td><td>${esc(l.patient_name || '#' + l.telegram_chat_id)}</td><td>${esc(l.scheduled_date)} <b>${esc(l.scheduled_time)}</b></td><td>${esc((l.medications || []).map(m => m.title).join(', '))}</td><td>${l.attempt_no}</td><td><span class="pill ${b[1]}">${b[0]}</span></td></tr>`;
            }).join('') || '<tr><td colspan="6" style="color:var(--ink-600);">Tanlangan holat bo‘yicha log yo‘q.</td></tr>'}</tbody></table></div>
          </div>
          <div class="card">
            <div class="card-title-row"><div class="card-title">AI qo‘ng‘iroqlar tarixi (${recentCalls.length})</div></div>
            <div class="table-wrap"><table><thead><tr><th>ID</th><th>Bemor</th><th>Matn</th><th>Ovoz</th><th>Vaqt (UTC)</th></tr></thead><tbody>${recentCalls.map(c => `
              <tr><td>#${c.id}</td><td><b>${esc(c.patient_name || '—')}</b></td><td>${esc(c.script_text)}</td><td><span class="pill pill-green">${esc(c.provider)}</span></td><td>${esc(c.created_at_utc)}</td></tr>`).join('') || '<tr><td colspan="5" style="color:var(--ink-600);">Hali qo‘ng‘iroqlar yo‘q.</td></tr>'}</tbody></table></div>
          </div>`;
      } else if (state.tab === 'mobile') {
        root.innerHTML = renderMobileStage(k, users, meds, weekly, logs);
      }
    }

    function switchTab(t) {
      if (!state.isAdmin && t !== 'mobile') {
        openAdminAuth();
        return;
      }
      state.tab = t;
      document.querySelectorAll('#bottomNav .nav-pill').forEach(b => b.classList.toggle('active', b.dataset.tab === t));
      const u = new URL(location.href);
      u.searchParams.set('tab', t);
      history.replaceState(null, '', u);
      render();
    }

    function renderAiCallOverlay(call) {
      const mm = String(Math.floor(call.seconds / 60)).padStart(2, '0');
      const ss = String(call.seconds % 60).padStart(2, '0');
      const active = call.phase === 'speaking';
      const t = I18N[call.lang] || I18N.uz;
      return `
        <div class="ai-call-overlay">
          <div class="ai-call-status">${active ? t.calling(`${mm}:${ss}`) : t.ended}</div>
          <div class="ai-call-avatar ${active ? 'pulsing' : ''}">${ICONS.phone}</div>
          <div style="font-size:24px;font-weight:800;letter-spacing:-0.02em;">Dori Vaqti AI</div>
          <div style="font-size:13px;color:rgba(255,255,255,0.76);margin-top:4px;display:inline-flex;align-items:center;gap:6px;">${FLAG_SVG[call.lang] || ''}<span>${esc(call.patientName)} (${String(call.lang).toUpperCase()})</span></div>
          <div class="ai-wave ${active ? 'active' : ''}"><span></span><span></span><span></span><span></span><span></span></div>
          <div class="ai-script-box">“${esc(call.script)}”</div>
          <div style="font-size:11px;color:rgba(255,255,255,0.62);margin-top:10px;">${active ? t.speaking : t.spoken}${call.voice ? ` • ${esc(call.voice.replace('Neural', ''))}` : ''}</div>
          <div class="ai-call-actions">
            <button class="btn-mint" style="border-radius:999px;padding:12px;" onclick="endAiCall('taken')">${t.btnTaken}</button>
            <button class="icon-pill" style="border-radius:999px;justify-content:center;background:rgba(255,255,255,0.14);color:#fff;border-color:rgba(255,255,255,0.2);" onclick="endAiCall('snoozed')">${t.btnSnooze}</button>
          </div>
          <button class="ai-hangup-btn" onclick="endAiCall('closed')">${t.btnHangup}</button>
        </div>`;
    }

    function pickSpeechVoice(lang) {
      if (!('speechSynthesis' in window)) return null;
      const voices = window.speechSynthesis.getVoices() || [];
      const prefixes = lang === 'ru' ? ['ru-ru', 'ru'] : (lang === 'en' ? ['en-us', 'en-gb', 'en'] : ['uz-uz', 'uz', 'tr']);
      for (const p of prefixes) {
        const match = voices.find(v => String(v.lang || '').toLowerCase().startsWith(p));
        if (match) return match;
      }
      return null;
    }

    window.setAppLang = async (lang, userId) => {
      try {
        await apiCall('patient/language', 'POST', { user_id: Number(userId || 0), lang });
        if (state.data && state.data.users && state.data.users[0]) {
          state.data.users[0].lang = lang;
        }
        showToast(I18N[lang].langToast);
        render();
      } catch (err) {
        showToast('Xatolik: ' + err.message);
      }
    };

    window.startAiCall = async (userId, langOverride) => {
      try {
        const activeLang = ['uz', 'ru', 'en'].includes(langOverride)
          ? langOverride
          : getUserLang(state.data?.users?.[0]);

        // Show ringing state immediately while native Uzbek/Russian/English neural audio generates
        state.aiCall = {
          patientName: state.data?.users?.[0]?.patient_name || 'Foydalanuvchi',
          script: activeLang === 'ru'
            ? 'Подготовка голосового звонка…'
            : (activeLang === 'en' ? 'Preparing AI voice call…' : 'AI ovozli qo‘ng‘iroq tayyorlanmoqda…'),
          lang: activeLang,
          voice: '',
          phase: 'speaking',
          seconds: 0,
        };
        if (aiCallTimer) { clearInterval(aiCallTimer); aiCallTimer = null; }
        if (activeAiAudio) { try { activeAiAudio.pause(); } catch (_) {} activeAiAudio = null; }
        render();

        const res = await apiCall('patient/ai-call', 'POST', { user_id: Number(userId || 0), lang: activeLang });
        const callData = res.call || {};
        const callLang = ['uz', 'ru', 'en'].includes(callData.lang) ? callData.lang : activeLang;
        if (!state.aiCall) return; // User hung up while loading

        state.aiCall = {
          patientName: res.patient_name || 'Foydalanuvchi',
          script: callData.script || 'Assalomu alaykum! Siz shu dorini ichib oling.',
          lang: callLang,
          voice: callData.voice || '',
          phase: 'speaking',
          seconds: 0,
        };
        render();

        let autoEndedByAudio = false;
        const finishCallPhase = () => {
          autoEndedByAudio = true;
          if (aiCallTimer) { clearInterval(aiCallTimer); aiCallTimer = null; }
          if (state.aiCall) {
            state.aiCall.phase = 'ended';
            render();
          }
        };

        if (callData.audio_url) {
          const audio = new Audio(callData.audio_url);
          activeAiAudio = audio;
          audio.onended = finishCallPhase;
          audio.onerror = () => fallbackSpeechSpeak(state.aiCall?.script || '', callLang, finishCallPhase);
          audio.play().catch(() => fallbackSpeechSpeak(state.aiCall?.script || '', callLang, finishCallPhase));
        } else {
          fallbackSpeechSpeak(state.aiCall.script, callLang, finishCallPhase);
        }

        aiCallTimer = setInterval(() => {
          if (!state.aiCall) { clearInterval(aiCallTimer); aiCallTimer = null; return; }
          state.aiCall.seconds += 1;
          if (state.aiCall.seconds >= 25 && !autoEndedByAudio) {
            finishCallPhase();
          } else {
            const stEl = document.querySelector('.ai-call-status');
            if (stEl && state.aiCall.phase === 'speaking') {
              const mm = String(Math.floor(state.aiCall.seconds / 60)).padStart(2, '0');
              const ss = String(state.aiCall.seconds % 60).padStart(2, '0');
              stEl.textContent = (I18N[callLang] || I18N.uz).calling(`${mm}:${ss}`);
            }
          }
        }, 1000);
      } catch (err) {
        state.aiCall = null;
        render();
        showToast('Xatolik: ' + err.message);
      }
    };

    function fallbackSpeechSpeak(script, callLang, onDone) {
      if (!('speechSynthesis' in window)) return;
      try {
        window.speechSynthesis.cancel();
        const utter = new SpeechSynthesisUtterance(script);
        utter.lang = callLang === 'ru' ? 'ru-RU' : (callLang === 'en' ? 'en-US' : 'uz-UZ');
        const voice = pickSpeechVoice(callLang);
        if (voice) utter.voice = voice;
        utter.rate = 1.0;
        utter.onend = onDone;
        window.speechSynthesis.speak(utter);
      } catch (_) {}
    }

    window.endAiCall = (action) => {
      if (aiCallTimer) { clearInterval(aiCallTimer); aiCallTimer = null; }
      if (activeAiAudio) {
        try { activeAiAudio.pause(); activeAiAudio.currentTime = 0; } catch (_) {}
        activeAiAudio = null;
      }
      if ('speechSynthesis' in window) {
        try { window.speechSynthesis.cancel(); } catch (_) {}
      }
      state.aiCall = null;
      if (action === 'taken') showToast('✅ Dori ichilgani belgilandi!');
      else if (action === 'snoozed') showToast('⏰ 10 daqiqadan keyin qayta qo‘ng‘iroq qilinadi');
      render();
    };

    window.submitOnboarding = async (e) => {
      e.preventDefault();
      try {
        const regRes = await apiCall('patient/register', 'POST', {
          user_id: Number(document.getElementById('obUserId').value || 0),
          first_name: document.getElementById('obFirstName').value,
          last_name: document.getElementById('obLastName').value,
          phone: document.getElementById('obPhone').value,
          lang: document.getElementById('obLang').value,
          voice_gender: document.getElementById('obVoiceGender')?.value || 'auto',
        });
        if (regRes && regRes.auth_token) {
          localStorage.setItem('dori_patient_token', regRes.auth_token);
        }
        showToast('✅ Ism-familiya saqlandi! Endi «AI Qo‘ng‘iroq» ni sinab ko‘ring.');
        state.phoneTab = 'home';
        await load();
      } catch (err) {
        showToast('Xatolik: ' + err.message);
      }
    };

    function renderSplashOverlay(lang) {
      const sub = lang === 'ru'
        ? 'AI голосовой помощник лекарств'
        : (lang === 'en' ? 'AI voice medicine reminder' : 'AI ovozli dori eslatuvchi');
      return `
        <div class="phone-splash ${state.splashExiting ? 'exiting' : ''}">
          <div class="splash-rings">
            <span class="splash-ring"></span>
            <span class="splash-ring r2"></span>
            <div class="splash-logo-pill">
              <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m10.5 20.5 10-10a4.95 4.95 0 1 0-7-7l-10 10a4.95 4.95 0 1 0 7 7Z"/><path d="m8.5 8.5 7 7"/></svg>
            </div>
          </div>
          <div class="splash-title">Dori Vaqti</div>
          <div class="splash-sub">${sub}</div>
          <div class="splash-progress-track"><div class="splash-progress-fill"></div></div>
        </div>`;
    }

    function clearSplashTimers() {
      while (splashTimers.length) clearTimeout(splashTimers.pop());
    }

    function runSplashSequence() {
      clearSplashTimers();
      state.showSplash = true;
      state.splashExiting = false;
      animatePhoneNext = false;
      render();

      splashTimers.push(setTimeout(() => {
        // Trigger smooth fade-out directly on the overlay DOM (zero full re-render!)
        state.splashExiting = true;
        const overlay = document.querySelector('.phone-splash');
        if (overlay) overlay.classList.add('exiting');

        // Animate cards in once cleanly as the splash lifts
        const content = document.querySelector('.iphone-scroll [data-anim]');
        if (content) {
          content.classList.remove('phone-anim-enter');
          void content.offsetWidth;
          content.classList.add('phone-anim-enter');
        }

        splashTimers.push(setTimeout(() => {
          state.showSplash = false;
          state.splashExiting = false;
          animatePhoneNext = false;
          if (overlay && overlay.parentNode) overlay.parentNode.removeChild(overlay);
        }, 460));
      }, 1750));
    }

    window.replaySplash = () => {
      runSplashSequence();
    };

    window.setPhoneTab = (pt) => {
      state.phoneTab = pt;
      state.phoneAnimKey += 1;
      animatePhoneNext = true;
      render();
      animatePhoneNext = false;
    };
    window.toggleAutoSync = () => {
      state.autoSync = !state.autoSync;
      showToast(state.autoSync ? 'Auto-sync yoqildi (har 30 soniya)' : 'Auto-sync to‘xtatildi');
      render();
    };

    async function load() {
      if (isLoading) return;
      isLoading = true;
      try {
        try {
          const ses = await apiCall('admin/session');
          state.isAdmin = Boolean(ses && ses.is_admin);
        } catch {
          state.isAdmin = false;
        }
        applyAdminVisibility();

        if (state.isAdmin) {
          if (['overview','users','meds','logs','mobile'].includes(urlTab) && !splashPlayedOnce) {
            state.tab = urlTab;
          }
          state.data = await apiCall('admin/overview');
        } else {
          // Normal visitors NEVER receive other users' data — only their own isolated token profile
          const pRes = await apiCall('patient/dashboard');
          state.data = {
            ok: true,
            kpis: {
              total_users: pRes.user ? 1 : 0,
              active_users: pRes.user ? 1 : 0,
              using_users: pRes.user ? 1 : 0,
              inactive_users: 0,
              active_medications: (pRes.medications || []).filter(m => m.is_active).length,
              today_scheduled: (pRes.today_slots || []).length,
              today_taken: (pRes.today_slots || []).filter(s => s.status === 'taken').length,
              adherence_rate: pRes.adherence_rate || 0,
            },
            weekly_chart: pRes.weekly_chart || [],
            recent_logs: [],
            recent_calls: [],
            users: pRes.user ? [pRes.user] : [],
            medications: pRes.medications || [],
          };
        }
        const sel = document.getElementById('medUserSelect');
        const users = state.data.users || [];
        sel.innerHTML = users.map(u => `<option value="${u.id}">${esc(u.patient_name || 'Chat #' + u.telegram_chat_id)}</option>`).join('');
        if (!splashPlayedOnce && state.tab === 'mobile') {
          splashPlayedOnce = true;
          runSplashSequence();
          return;
        }
        // Do not overwrite the DOM while splash animation is actively playing
        if (state.showSplash && state.tab === 'mobile') return;
        animatePhoneNext = false;
        render();
      } catch (err) {
        showToast('Server bilan ulanishda xato: ' + err.message);
      } finally {
        isLoading = false;
      }
    }

    function renderDayChips() {
      document.getElementById('weekdayChips').innerHTML = Object.entries(DAY_LABELS).map(([id, label]) => {
        const num = Number(id);
        const cls = state.selectedDays.includes(num) ? 'chip selected' : 'chip';
        return `<button type="button" class="${cls}" onclick="toggleDay(${num})">${label}</button>`;
      }).join('');
    }

    window.toggleDay = (n) => {
      state.selectedDays = state.selectedDays.includes(n)
        ? (state.selectedDays.length > 1 ? state.selectedDays.filter(x => x !== n) : state.selectedDays)
        : [...state.selectedDays, n].sort((a,b) => a - b);
      renderDayChips();
    };
    window.switchTab = switchTab;
    window.openAddModal = (autoVoice = false) => {
      if (!(state.data?.users || []).length) {
        showToast('Avval @dori_time_bot ga /start yuboring!');
        return;
      }
      renderDayChips();
      document.getElementById('voiceRecStatus').textContent = 'Tayyor';
      document.getElementById('addModal').style.display = 'grid';
      if (autoVoice) {
        setTimeout(() => window.startVoiceMedCapture(), 200);
      }
    };

    let activeVoiceRec = null;
    window.startVoiceMedCapture = () => {
      const statusEl = document.getElementById('voiceRecStatus');
      const inputEl = document.getElementById('voiceMedText');
      const micBtn = document.getElementById('btnVoiceMic');
      const SR = window.SpeechRecognition || window.webkitSpeechRecognition;

      if (!SR) {
        statusEl.textContent = 'Matn yozib «To‘ldirish» ni bosing';
        inputEl.focus();
        showToast('Bu brauzerda mikrofon API yo‘q — retseptni yozib «To‘ldirish» ni bosing.');
        return;
      }

      if (activeVoiceRec) {
        try { activeVoiceRec.stop(); } catch (_) {}
        activeVoiceRec = null;
        micBtn.style.background = '';
        statusEl.textContent = 'To‘xtatildi';
        return;
      }

      const lang = getUserLang(state.data?.users?.[0]);
      const rec = new SR();
      rec.lang = lang === 'ru' ? 'ru-RU' : (lang === 'en' ? 'en-US' : 'uz-UZ');
      rec.interimResults = true;
      rec.maxAlternatives = 1;
      activeVoiceRec = rec;

      micBtn.style.background = '#e5484d';
      statusEl.textContent = 'Tinglanmoqda…';

      rec.onresult = (event) => {
        let transcript = '';
        for (let i = 0; i < event.results.length; i++) {
          transcript += event.results[i][0].transcript;
        }
        inputEl.value = transcript.trim();
        if (event.results[event.results.length - 1].isFinal) {
          statusEl.textContent = 'Tushunildi, to‘ldirilmoqda…';
          window.parseVoiceMedInput();
        }
      };
      rec.onerror = (ev) => {
        statusEl.textContent = 'Ovoz xatosi: ' + (ev.error || 'noma’lum');
        micBtn.style.background = '';
        activeVoiceRec = null;
      };
      rec.onend = () => {
        micBtn.style.background = '';
        activeVoiceRec = null;
        if (statusEl.textContent === 'Tinglanmoqda…') statusEl.textContent = 'Tayyor';
      };

      try {
        rec.start();
      } catch (err) {
        micBtn.style.background = '';
        activeVoiceRec = null;
        statusEl.textContent = 'Xato';
        showToast('Mikrofon ishga tushmadi: ' + err.message);
      }
    };

    window.parsedVoiceSchedule = [];

    window.saveVoiceScheduleAll = async () => {
      const list = window.parsedVoiceSchedule || [];
      if (!list.length) return;
      const uid = Number(document.getElementById('medUser').value || state.data?.users?.[0]?.id || 0);
      if (!uid) {
        showToast('Avval bemor tanlang.');
        return;
      }
      try {
        let saved = 0;
        for (const item of list) {
          await apiCall('admin/medications', 'POST', {
            user_id: uid,
            title: item.title,
            dose_text: item.dose_text || '',
            weekdays: item.weekdays || [1,2,3,4,5,6,7],
            times: item.times || ['09:00'],
            stock_count: item.stock_count ?? null,
          });
          saved++;
        }
        window.parsedVoiceSchedule = [];
        document.getElementById('voiceSchedulePreview').style.display = 'none';
        document.getElementById('addModal').classList.remove('open');
        showToast(`✅ Jadval saqlandi (${saved} ta dori)`);
        load();
      } catch (err) {
        showToast('Xatolik: ' + err.message);
      }
    };

    window.parseVoiceMedInput = async () => {
      const text = document.getElementById('voiceMedText').value.trim();
      const statusEl = document.getElementById('voiceRecStatus');
      const previewEl = document.getElementById('voiceSchedulePreview');
      if (!text) {
        showToast('Avval mikrofon orqali gapiring yoki retsept yozing.');
        return;
      }
      try {
        statusEl.textContent = 'AI tahlil qilmoqda…';
        const lang = getUserLang(state.data?.users?.[0]);
        const res = await apiCall('patient/voice-parse', 'POST', { text, lang });
        const list = Array.isArray(res.medications) && res.medications.length ? res.medications : (res.medication ? [res.medication] : []);
        const med = list[0] || {};
        if (med.title) document.getElementById('medTitle').value = med.title;
        if (med.dose_text !== undefined) document.getElementById('medDose').value = med.dose_text;
        if (Array.isArray(med.weekdays) && med.weekdays.length) {
          state.selectedDays = med.weekdays;
          renderDayChips();
        }
        if (Array.isArray(med.times) && med.times.length) {
          document.getElementById('medTimes').value = med.times.join(', ');
        }
        if (med.stock_count !== null && med.stock_count !== undefined) {
          document.getElementById('medStock').value = String(med.stock_count);
        }
        if (list.length > 1) {
          window.parsedVoiceSchedule = list;
          previewEl.style.display = 'block';
          previewEl.innerHTML = `
            <div style="background:#fff;border-radius:12px;padding:10px;border:1px solid rgba(16,45,42,0.1);">
              <div style="font-size:12px;font-weight:800;margin-bottom:6px;">📅 Jadval (${list.length} ta dori):</div>
              <div style="display:flex;flex-direction:column;gap:6px;">
                ${list.map(it => `
                  <div style="display:flex;justify-content:space-between;align-items:center;font-size:12px;gap:8px;padding:6px 8px;background:var(--bg-mint-pale);border-radius:8px;">
                    <span><b>${esc(it.weekdays_label || '')}</b> — ${esc(it.title)}${it.corrected_from ? ` <em style="color:var(--ink-600);font-size:10.5px;">(✨ «${esc(it.corrected_from)}»)</em>` : ''}${it.dose_text ? ` (${esc(it.dose_text)})` : ''}</span>
                    <span class="pill pill-green" style="white-space:nowrap;">${esc((it.times || []).join(', '))}${it.stock_count !== null && it.stock_count !== undefined ? ` • ${it.stock_count} dona` : ''}</span>
                  </div>
                `).join('')}
              </div>
              <button type="button" class="btn-dark" onclick="saveVoiceScheduleAll()" style="width:100%;margin-top:8px;padding:9px 12px;font-size:12px;">✅ Jadvalni hammasini saqlash (${list.length} ta)</button>
            </div>
          `;
          statusEl.textContent = `${list.length} ta dori ajratildi`;
          showToast(`📅 Jadval tayyor: ${list.length} ta dori`);
        } else {
          window.parsedVoiceSchedule = [];
          previewEl.style.display = 'none';
          statusEl.textContent = med.corrected_from ? `Tuzatildi: ${med.corrected_from} → ${med.title}` : 'Tayyor — «Saqlash» ni bosing';
          showToast(med.corrected_from ? `✨ Tuzatildi: «${med.corrected_from}» → ${med.title}` : `✅ To‘ldirildi: ${med.title} (${(med.times || []).join(', ')})`);
        }
      } catch (err) {
        window.parsedVoiceSchedule = [];
        previewEl.style.display = 'none';
        statusEl.textContent = 'Tushunilmadi';
        showToast('Xatolik: ' + err.message);
      }
    };
    window.runScheduler = async () => {
      try {
        const r = await apiCall('admin/scheduler/run', 'POST');
        showToast(`Tekshirildi: yuborildi=${r.stats.sent}, qayta=${r.stats.retried}`);
        load();
      } catch (err) { showToast('Xatolik: ' + err.message); }
    };
    window.sendTest = async (uid) => {
      try {
        await apiCall('patient/test-reminder', 'POST', { user_id: uid });
        showToast('Test eslatma Telegramga yuborildi!');
      } catch (err) { showToast('Xatolik: ' + err.message); }
    };
    window.toggleUser = async (uid) => {
      try { await apiCall('admin/users/toggle', 'POST', { user_id: uid }); load(); }
      catch (err) { showToast('Xatolik: ' + err.message); }
    };
    window.deleteUser = async (uid, label) => {
      if (!confirm(`«${label}» foydalanuvchisini va uning barcha dorilarini o‘chirishni tasdiqlaysizmi?`)) return;
      try {
        await apiCall('admin/users/delete', 'POST', { user_id: uid });
        showToast(`🗑 O‘chirildi: ${label}`);
        load();
      } catch (err) { showToast('Xatolik: ' + err.message); }
    };
    window.deleteInactiveUsers = async (cnt) => {
      if (!confirm(`Saytdan foydalanmayotgan barcha ${cnt} ta foydalanuvchini o‘chirishni tasdiqlaysizmi?`)) return;
      try {
        const res = await apiCall('admin/users/delete-inactive', 'POST');
        showToast(`🧹 O‘chirildi: ${res.deleted_count ?? 0} ta nofaol foydalanuvchi`);
        load();
      } catch (err) { showToast('Xatolik: ' + err.message); }
    };
    window.toggleMed = async (mid) => {
      try { await apiCall('admin/medications/toggle', 'POST', { medication_id: mid }); load(); }
      catch (err) { showToast('Xatolik: ' + err.message); }
    };
    window.restockMed = async (mid, nextCount) => {
      try {
        await apiCall('admin/medications/stock', 'POST', { medication_id: mid, stock_count: nextCount });
        showToast(`Qoldiq yangilandi: ${nextCount} dona`);
        load();
      } catch (err) { showToast('Xatolik: ' + err.message); }
    };
    window.deleteMed = async (mid) => {
      try { await apiCall('admin/medications/delete', 'POST', { medication_id: mid }); showToast('Dori o‘chirildi'); load(); }
      catch (err) { showToast('Xatolik: ' + err.message); }
    };

    document.querySelectorAll('#bottomNav .nav-pill').forEach(btn => {
      btn.addEventListener('click', () => switchTab(btn.dataset.tab));
      btn.classList.toggle('active', btn.dataset.tab === state.tab);
    });
    document.getElementById('btnRefresh').onclick = load;
    document.getElementById('btnScheduler').onclick = window.runScheduler;
    document.getElementById('btnOpenAdd').onclick = window.openAddModal;
    document.getElementById('btnCloseModal').onclick = () => document.getElementById('addModal').style.display = 'none';
    document.getElementById('btnCancelModal').onclick = () => document.getElementById('addModal').style.display = 'none';
    document.getElementById('addForm').onsubmit = async (e) => {
      e.preventDefault();
      try {
        const rawStock = document.getElementById('medStock').value.trim();
        await apiCall('admin/medications', 'POST', {
          user_id: Number(document.getElementById('medUserSelect').value),
          title: document.getElementById('medTitle').value,
          dose_text: document.getElementById('medDose').value,
          weekdays: state.selectedDays,
          times_text: document.getElementById('medTimes').value,
          stock_count: rawStock !== '' ? Number(rawStock) : null,
        });
        document.getElementById('addModal').style.display = 'none';
        document.getElementById('medTitle').value = '';
        document.getElementById('medDose').value = '';
        document.getElementById('medStock').value = '';
        showToast('Dori saqlandi!');
        load();
      } catch (err) {
        showToast('Saqlashda xato: ' + err.message);
      }
    };

    load();
    setInterval(() => { if (state.autoSync && !document.hidden) load(); }, 30000);
  </script>
</body>
</html>
