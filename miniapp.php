<?php
declare(strict_types=1);
?><!doctype html>
<html lang="uz">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover" />
  <title>Dori Vaqti — Mini Ilova</title>
  <script src="https://telegram.org/js/telegram-web-app.js"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <style>
    :root {
      --forest: #102d2a;
      --forest-mid: #16403c;
      --mint: #89c9a3;
      --mint-pale: #e8f4ec;
      --ink: #0f2421;
      --muted: #5c706d;
      --card: rgba(255, 255, 255, 0.94);
      --danger: #9b1c1c;
      --danger-bg: #fde4e4;
    }
    * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
    html, body { margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', system-ui, sans-serif; color: var(--ink); min-height: 100vh; }
    body {
      background:
        radial-gradient(ellipse 95% 24% at 15% 4%, rgba(255,255,255,0.92) 0%, rgba(255,255,255,0) 70%),
        radial-gradient(ellipse 80% 22% at 85% 6%, rgba(255,255,255,0.85) 0%, rgba(255,255,255,0) 68%),
        linear-gradient(180deg, #b8d7e9 0%, #dcebf0 190px, #eef4f1 340px, #edf3ef 100%);
      padding: 14px 14px 96px;
    }
    .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; }
    .brand { display: flex; align-items: center; gap: 9px; font-weight: 800; font-size: 16px; color: var(--forest); }
    .brand-icon { width: 34px; height: 34px; border-radius: 11px; background: var(--forest); color: #fff; display: grid; place-items: center; font-size: 16px; }
    .hero {
      border-radius: 26px; padding: 20px; color: #fff; margin-bottom: 14px;
      background: radial-gradient(circle at 85% 15%, rgba(137,201,163,0.32), transparent 55%), linear-gradient(135deg, #102d2a 0%, #194540 100%);
      box-shadow: 0 18px 36px rgba(16,45,42,0.22);
    }
    .hero-top { display: flex; justify-content: space-between; align-items: center; font-size: 12.5px; opacity: 0.86; }
    .hero-val { font-size: 42px; font-weight: 800; letter-spacing: -0.03em; margin: 6px 0 4px; }
    .hero-sub { font-size: 12.5px; opacity: 0.82; }
    .card {
      background: var(--card); border-radius: 22px; padding: 16px; margin-bottom: 12px;
      box-shadow: 0 8px 24px rgba(16,45,42,0.06); border: 1px solid rgba(16,45,42,0.06);
    }
    .card-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; gap: 8px; }
    .card-title { font-size: 15px; font-weight: 800; }
    .pill { display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; }
    .pill-green { background: #ddf3e6; color: #166534; }
    .pill-red { background: var(--danger-bg); color: var(--danger); }
    .pill-gray { background: #edf1f0; color: var(--muted); }
    .btn { border: none; border-radius: 999px; padding: 9px 14px; font-family: inherit; font-weight: 700; font-size: 12.5px; cursor: pointer; }
    .btn-dark { background: var(--forest); color: #fff; }
    .btn-mint { background: var(--mint); color: var(--forest); }
    .btn-soft { background: #edf3f0; color: var(--forest); }
    .btn-danger { background: var(--danger-bg); color: var(--danger); }
    .med-item { display: flex; flex-direction: column; gap: 8px; padding: 12px; border-radius: 16px; background: #f5f9f6; border: 1px solid rgba(16,45,42,0.06); margin-bottom: 9px; }
    .med-row { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
    .med-actions { display: flex; gap: 6px; flex-wrap: wrap; }
    .field { display: flex; flex-direction: column; gap: 5px; margin-bottom: 10px; }
    .field label { font-size: 12px; font-weight: 700; color: var(--muted); }
    .field input, .field select {
      width: 100%; border: 1px solid rgba(16,45,42,0.14); border-radius: 13px; padding: 10px 12px;
      font-family: inherit; font-size: 14px; background: #fff; color: var(--ink);
    }
    .day-chips { display: flex; flex-wrap: wrap; gap: 6px; }
    .day-chip {
      border: 1px solid rgba(16,45,42,0.14); background: #fff; color: var(--ink); border-radius: 999px;
      padding: 6px 10px; font-size: 11.5px; font-weight: 700; cursor: pointer; font-family: inherit;
    }
    .day-chip.active { background: var(--forest); color: #fff; border-color: var(--forest); }
    .bars { display: flex; align-items: flex-end; justify-content: space-between; gap: 8px; height: 96px; margin-top: 8px; }
    .bar-col { flex: 1; display: flex; flex-direction: column; align-items: center; gap: 5px; height: 100%; justify-content: flex-end; }
    .bar-track { width: 100%; max-width: 26px; height: 70px; border-radius: 999px; background: #e8efec; display: flex; align-items: flex-end; overflow: hidden; }
    .bar-fill { width: 100%; border-radius: 999px; background: var(--forest); min-height: 4px; transition: height 0.35s ease; }
    .bar-lbl { font-size: 10.5px; font-weight: 700; color: var(--muted); }
    .dock {
      position: fixed; bottom: 12px; left: 50%; transform: translateX(-50%); width: calc(100% - 28px); max-width: 420px;
      display: flex; gap: 4px; padding: 5px; border-radius: 999px; background: rgba(255,255,255,0.92);
      backdrop-filter: blur(14px); box-shadow: 0 14px 36px rgba(16,45,42,0.16); border: 1px solid rgba(16,45,42,0.08);
    }
    .dock button {
      flex: 1; border: none; background: transparent; padding: 10px 6px; border-radius: 999px;
      font-family: inherit; font-size: 12px; font-weight: 700; color: var(--muted); cursor: pointer;
    }
    .dock button.active { background: var(--forest); color: #fff; }
    .toast {
      position: fixed; top: 12px; left: 50%; transform: translateX(-50%); z-index: 99;
      background: var(--forest); color: #fff; padding: 9px 16px; border-radius: 999px; font-size: 12.5px; font-weight: 700;
      box-shadow: 0 10px 24px rgba(16,45,42,0.28); display: none;
    }
    .guard { text-align: center; padding: 36px 20px; margin-top: 24px; animation: fadeUp 0.45s cubic-bezier(.22,1,.36,1) both; }

    /* Signature Mini App Splash Opening (GPU-accelerated, plays once cleanly) */
    .ma-splash {
      position: fixed; inset: 0; z-index: 999; display: flex; flex-direction: column;
      align-items: center; justify-content: center; text-align: center; color: #fff;
      background:
        radial-gradient(circle at 50% 38%, rgba(137,201,163,0.30) 0%, rgba(16,45,42,0) 58%),
        linear-gradient(160deg, #0d2623 0%, #16403c 55%, #0f2e2b 100%);
      transition: opacity 0.48s cubic-bezier(.22,1,.36,1), transform 0.48s cubic-bezier(.22,1,.36,1);
      will-change: opacity, transform;
    }
    .ma-splash.exiting { opacity: 0; transform: scale(1.06); pointer-events: none; }
    .ma-rings { position: relative; width: 124px; height: 124px; display: grid; place-items: center; margin-bottom: 20px; }
    .ma-ring {
      position: absolute; inset: 0; border-radius: 50%;
      border: 1.5px solid rgba(137,201,163,0.42);
      animation: maRipple 1.9s ease-out infinite;
    }
    .ma-ring.r2 { animation-delay: 0.6s; }
    @keyframes maRipple {
      0% { transform: scale(0.72); opacity: 0.9; }
      100% { transform: scale(1.48); opacity: 0; }
    }
    .ma-logo-box {
      position: relative; z-index: 2; width: 82px; height: 82px; border-radius: 26px;
      display: grid; place-items: center;
      background: linear-gradient(145deg, rgba(255,255,255,0.22), rgba(255,255,255,0.06));
      border: 1px solid rgba(255,255,255,0.28);
      box-shadow: 0 20px 44px rgba(0,0,0,0.28);
      animation: maPop 0.65s cubic-bezier(.2,1.35,.38,1) both;
    }
    @keyframes maPop {
      0% { transform: scale(0.6) translateY(16px); opacity: 0; }
      100% { transform: scale(1) translateY(0); opacity: 1; }
    }
    .ma-splash-title {
      font-size: 30px; font-weight: 800; letter-spacing: -0.03em; margin-bottom: 6px;
      animation: fadeUp 0.55s 0.14s cubic-bezier(.22,1,.36,1) both;
    }
    .ma-splash-sub {
      font-size: 13px; color: rgba(215,240,225,0.82); margin-bottom: 24px;
      animation: fadeUp 0.55s 0.24s cubic-bezier(.22,1,.36,1) both;
    }
    .ma-loader {
      width: 148px; height: 4px; border-radius: 99px; background: rgba(255,255,255,0.16); overflow: hidden;
      animation: fadeUp 0.5s 0.3s ease both;
    }
    .ma-loader-fill {
      height: 100%; width: 0%; border-radius: 99px;
      background: linear-gradient(90deg, #89c9a3, #d7f5e3);
      animation: maFill 1.15s cubic-bezier(.22,1,.36,1) forwards;
    }
    @keyframes maFill { to { width: 100%; } }

    /* Non-intrusive silky micro-animations */
    @keyframes fadeUp {
      from { opacity: 0; transform: translateY(14px); }
      to { opacity: 1; transform: translateY(0); }
    }
    @keyframes barGrow {
      from { transform: scaleY(0.08); }
      to { transform: scaleY(1); }
    }
    @keyframes toastDrop {
      from { opacity: 0; transform: translate(-50%, -14px) scale(0.95); }
      to { opacity: 1; transform: translate(-50%, 0) scale(1); }
    }
    @keyframes dockUp {
      from { opacity: 0; transform: translate(-50%, 22px); }
      to { opacity: 1; transform: translate(-50%, 0); }
    }
    @keyframes heroGlow {
      0%, 100% { background-position: 0% 50%; }
      50% { background-position: 100% 50%; }
    }
    .anim-enter { animation: fadeUp 0.38s cubic-bezier(.22,1,.36,1) both; }
    .hero {
      background-size: 160% 160%;
      animation: fadeUp 0.42s cubic-bezier(.22,1,.36,1) both, heroGlow 9s ease-in-out infinite;
    }
    .card { animation: fadeUp 0.44s cubic-bezier(.22,1,.36,1) both; }
    .card:nth-of-type(2) { animation-delay: 0.06s; }
    .card:nth-of-type(3) { animation-delay: 0.12s; }
    .med-item { animation: fadeUp 0.36s cubic-bezier(.22,1,.36,1) both; transition: transform 0.16s ease, box-shadow 0.2s ease; }
    .bar-fill { transform-origin: bottom; animation: barGrow 0.65s cubic-bezier(.22,1,.36,1) both; }
    .dock { animation: dockUp 0.46s 0.1s cubic-bezier(.22,1,.36,1) both; }
    .btn, .dock button, .day-chip { transition: transform 0.14s ease, background 0.2s ease, opacity 0.15s ease; }
    .btn:active, .dock button:active, .day-chip:active, .med-item:active { transform: scale(0.96); }
    .toast { animation: toastDrop 0.28s cubic-bezier(.22,1,.36,1) both; }
    @media (prefers-reduced-motion: reduce) {
      *, *::before, *::after { animation-duration: 0.01ms !important; animation-iteration-count: 1 !important; transition-duration: 0.01ms !important; }
    }
  </style>
</head>
<body>
  <div id="maSplash" class="ma-splash">
    <div class="ma-rings">
      <div class="ma-ring"></div>
      <div class="ma-ring r2"></div>
      <div class="ma-logo-box">
        <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="#d7f5e3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m10.5 20.5 10-10a4.95 4.95 0 1 0-7-7l-10 10a4.95 4.95 0 1 0 7 7Z"/><path d="m8.5 8.5 7 7"/></svg>
      </div>
    </div>
    <div class="ma-splash-title">Dori Vaqti</div>
    <div class="ma-splash-sub">Sog‘lig‘ingiz doimo nazoratda</div>
    <div class="ma-loader"><div class="ma-loader-fill"></div></div>
  </div>
  <div id="toast" class="toast"></div>
  <div id="app"></div>
  <nav id="dock" class="dock" style="display:none;">
    <button data-tab="home" class="active" onclick="setTab('home')">🏠 Asosiy</button>
    <button data-tab="meds" onclick="setTab('meds')">💊 Dorilar</button>
    <button data-tab="settings" onclick="setTab('settings')">⚙️ Sozlama</button>
  </nav>

  <script>
    const tg = window.Telegram && window.Telegram.WebApp ? window.Telegram.WebApp : null;
    if (tg) { tg.ready(); tg.expand(); }
    const initData = tg ? (tg.initData || '') : '';

    const state = {
      tab: 'home',
      data: null,
      error: '',
      showAdd: false,
      days: [1,2,3,4,5,6,7],
    };

    const DAY_LABELS = {1:'Dush',2:'Sesh',3:'Chor',4:'Pay',5:'Jum',6:'Shan',7:'Yak'};
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    function haptic(kind = 'light') {
      try {
        if (!tg || !tg.HapticFeedback) return;
        if (kind === 'success' || kind === 'error') tg.HapticFeedback.notificationOccurred(kind);
        else tg.HapticFeedback.impactOccurred(kind);
      } catch {}
    }

    function hideSplashOnce() {
      if (window.__maSplashDone) return;
      window.__maSplashDone = true;
      const el = document.getElementById('maSplash');
      if (!el) return;
      el.classList.add('exiting');
      setTimeout(() => { el.style.display = 'none'; }, 520);
    }

    function toast(msg) {
      const el = document.getElementById('toast');
      el.textContent = msg;
      el.style.display = 'block';
      clearTimeout(window.__t);
      window.__t = setTimeout(() => { el.style.display = 'none'; }, 2400);
    }

    async function api(route, method = 'GET', body = null) {
      const res = await fetch(`api.php?route=${encodeURIComponent(route)}`, {
        method,
        headers: {
          'Content-Type': 'application/json',
          'X-Telegram-Init-Data': initData,
        },
        body: body ? JSON.stringify(body) : undefined,
      });
      const json = await res.json();
      if (!res.ok || json.ok === false) {
        throw new Error(json.error || `HTTP ${res.status}`);
      }
      return json;
    }

    async function load() {
      const splashMin = window.__maSplashDone ? Promise.resolve() : new Promise(r => setTimeout(r, 1150));
      if (!initData) {
        state.error = 'Bu mini ilovani faqat Telegram bot (@dori_time_bot) ichidan oching. Shunda har bir foydalanuvchining ma’lumotlari alohida va xavfsiz ochiladi.';
        render();
        await splashMin;
        hideSplashOnce();
        return;
      }
      try {
        state.data = await api('miniapp/dashboard');
        state.error = '';
      } catch (e) {
        state.error = e.message;
      }
      render();
      await splashMin;
      hideSplashOnce();
    }

    function setTab(t) {
      haptic('light');
      state.tab = t;
      document.querySelectorAll('#dock button').forEach(b => b.classList.toggle('active', b.dataset.tab === t));
      render();
    }

    function toggleDay(d) {
      if (state.days.includes(d)) state.days = state.days.filter(x => x !== d);
      else state.days = [...state.days, d].sort((a,b) => a - b);
      render();
    }

    async function ackSlot(logId, action) {
      try {
        await api('miniapp/ack', 'POST', { log_id: logId, action });
        haptic('success');
        toast(action === 'taken' ? '✅ Ichilgan deb belgilandi' : '❌ O‘tkazib yuborildi');
        await load();
      } catch (e) { haptic('error'); toast('Xato: ' + e.message); }
    }

    async function toggleMed(id) {
      try { await api('miniapp/medications/toggle', 'POST', { medication_id: id }); await load(); }
      catch (e) { toast('Xato: ' + e.message); }
    }

    async function restockMed(id, next) {
      try { await api('miniapp/medications/stock', 'POST', { medication_id: id, stock_count: next }); toast(`📦 Qoldiq: ${next} dona`); await load(); }
      catch (e) { toast('Xato: ' + e.message); }
    }

    async function deleteMed(id) {
      if (!confirm('Dorini o‘chirishni tasdiqlaysizmi?')) return;
      try { await api('miniapp/medications/delete', 'POST', { medication_id: id }); toast('🗑 O‘chirildi'); await load(); }
      catch (e) { toast('Xato: ' + e.message); }
    }

    async function saveMed(ev) {
      ev.preventDefault();
      const title = document.getElementById('mTitle').value.trim();
      const dose_text = document.getElementById('mDose').value.trim();
      const times = document.getElementById('mTimes').value.trim();
      const stockRaw = document.getElementById('mStock').value.trim();
      const courseRaw = document.getElementById('mCourse').value;
      if (!title || !times) { toast('Nom va vaqtni kiriting'); return; }
      try {
        await api('miniapp/medications', 'POST', {
          title, dose_text, weekdays: state.days.length ? state.days : [1,2,3,4,5,6,7],
          times, stock_count: stockRaw !== '' ? Number(stockRaw) : null,
          course_days: courseRaw ? Number(courseRaw) : null,
        });
        state.showAdd = false;
        toast('✅ Dori saqlandi!');
        await load();
      } catch (e) { toast('Xato: ' + e.message); }
    }

    async function saveSettings(ev) {
      ev.preventDefault();
      try {
        await api('miniapp/settings', 'POST', {
          patient_name: document.getElementById('sName').value.trim(),
          lang: document.getElementById('sLang').value,
          voice_gender: document.getElementById('sVoice').value,
          quiet_start: document.getElementById('sQs').value.trim(),
          quiet_end: document.getElementById('sQe').value.trim(),
          caregiver_chat_id: document.getElementById('sCg').value.trim(),
        });
        toast('✅ Sozlamalar saqlandi!');
        await load();
      } catch (e) { toast('Xato: ' + e.message); }
    }

    function render() {
      const app = document.getElementById('app');
      const dock = document.getElementById('dock');

      if (state.error) {
        dock.style.display = 'none';
        app.innerHTML = `<div class="card guard"><div style="font-size:40px;margin-bottom:10px;">🔒</div><div class="card-title" style="margin-bottom:8px;">Dori Vaqti — Himoyalangan</div><div style="font-size:13.5px;color:var(--muted);line-height:1.5;">${esc(state.error)}</div><a href="https://t.me/dori_time_bot" style="display:inline-block;margin-top:16px;text-decoration:none;" class="btn btn-dark">@dori_time_bot ga o‘tish</a></div>`;
        return;
      }
      if (!state.data) {
        dock.style.display = 'none';
        app.innerHTML = `<div class="card guard">Yuklanmoqda…</div>`;
        return;
      }

      dock.style.display = 'flex';
      const u = state.data.user || {};
      const meds = state.data.medications || [];
      const slots = state.data.today_slots || [];
      const weekly = state.data.weekly_chart || [];
      const rate = state.data.adherence_rate || 0;

      const header = `<div class="topbar"><div class="brand"><span class="brand-icon">💊</span><span>Dori Vaqti</span></div><span class="pill pill-green">${esc(u.patient_name || 'Foydalanuvchi')}</span></div>`;

      if (state.tab === 'home') {
        app.innerHTML = header + `
          <div class="hero">
            <div class="hero-top"><span>Bugungi intizom</span><span>@dori_time_bot</span></div>
            <div class="hero-val">${rate}%</div>
            <div class="hero-sub">Faol dorilar: ${meds.filter(m => m.is_active).length} ta • Bugungi reja: ${slots.length} ta</div>
          </div>
          <div class="card">
            <div class="card-head"><div class="card-title">Bugungi jadval</div><button class="btn btn-mint" onclick="state.showAdd=true;setTab('meds')">+ Qo‘shish</button></div>
            ${slots.length === 0 ? `<div style="font-size:13px;color:var(--muted);">Bugun uchun dori rejalashtirilmagan.</div>` : slots.map(s => `
              <div class="med-item">
                <div class="med-row">
                  <div><b>⏰ ${esc(s.time)}</b> — ${esc((s.medications || []).map(x => x.title).join(', '))}</div>
                  <span class="pill ${s.status === 'taken' ? 'pill-green' : (s.status === 'missed' || s.status === 'skipped' ? 'pill-red' : 'pill-gray')}">${s.status === 'taken' ? 'Ichilgan' : (s.status === 'skipped' ? 'Ichilmagan' : (s.status === 'missed' ? 'Javobsiz' : 'Kutilmoqda'))}</span>
                </div>
                ${s.log_id && s.status !== 'taken' ? `<div class="med-actions"><button class="btn btn-dark" onclick="ackSlot(${s.log_id}, 'taken')">✅ Ichdim</button><button class="btn btn-soft" onclick="ackSlot(${s.log_id}, 'skip')">❌ Ichmadim</button></div>` : ''}
              </div>
            `).join('')}
          </div>
          <div class="card">
            <div class="card-head"><div class="card-title">Haftalik intizom</div><span class="pill pill-gray">7 kun</span></div>
            <div class="bars">${weekly.map(w => `<div class="bar-col"><div class="bar-track"><div class="bar-fill" style="height:${Math.max(6, w.rate || 0)}%"></div></div><div class="bar-lbl">${esc(w.label)}</div></div>`).join('')}</div>
          </div>`;
      } else if (state.tab === 'meds') {
        app.innerHTML = header + `
          <div class="card">
            <div class="card-head"><div class="card-title">Dorilarim (${meds.length})</div><button class="btn btn-mint" onclick="state.showAdd=!state.showAdd;render();">${state.showAdd ? '✕ Yopish' : '+ Qo‘shish'}</button></div>
            ${state.showAdd ? `
              <form onsubmit="saveMed(event)" style="background:#f5f9f6;padding:12px;border-radius:16px;margin-bottom:12px;">
                <div class="field"><label>Dori nomi</label><input id="mTitle" placeholder="Kardiomagnil" required /></div>
                <div class="field"><label>Doza (ixtiyoriy)</label><input id="mDose" placeholder="1 ta tabletka, ovqatdan keyin" /></div>
                <div class="field"><label>Kunlar</label><div class="day-chips">${[1,2,3,4,5,6,7].map(d => `<button type="button" class="day-chip ${state.days.includes(d)?'active':''}" onclick="toggleDay(${d})">${DAY_LABELS[d]}</button>`).join('')}</div></div>
                <div class="field"><label>Vaqtlar (vergul bilan)</label><input id="mTimes" value="09:00" placeholder="09:00, 21:00" required /></div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                  <div class="field"><label>Qoldiq (dona)</label><input id="mStock" type="number" min="0" placeholder="30" /></div>
                  <div class="field"><label>Kurs muddati</label><select id="mCourse"><option value="">Cheksiz</option><option value="7">7 kun</option><option value="14">14 kun</option><option value="30">30 kun</option></select></div>
                </div>
                <button type="submit" class="btn btn-dark" style="width:100%;">💾 Saqlash</button>
              </form>
            ` : ''}
            ${meds.length === 0 ? `<div style="font-size:13px;color:var(--muted);">Hali dori qo‘shilmagan.</div>` : meds.map(m => `
              <div class="med-item">
                <div class="med-row">
                  <div>
                    <b>${esc(m.title)}</b>
                    ${m.dose_text ? `<div style="font-size:12px;color:var(--muted);">${esc(m.dose_text)}</div>` : ''}
                    <div style="font-size:12px;margin-top:4px;">📅 ${esc(m.weekdays_label)} • ⏰ ${esc((m.times || []).join(', '))}</div>
                    ${m.stock_count !== null && m.stock_count !== undefined ? `<div style="margin-top:4px;"><span class="pill ${m.is_low_stock ? 'pill-red' : 'pill-green'}">${m.is_low_stock ? '⚠️' : '📦'} ${m.stock_count} dona</span></div>` : ''}
                  </div>
                  <span class="pill ${m.is_active ? 'pill-green' : 'pill-gray'}">${m.is_active ? 'Faol' : 'Pauza'}</span>
                </div>
                <div class="med-actions">
                  <button class="btn btn-soft" onclick="toggleMed(${m.id})">${m.is_active ? '⏸ Pauza' : '▶️ Yoqish'}</button>
                  <button class="btn btn-soft" onclick="restockMed(${m.id}, ${(m.stock_count ?? 0) + 10})">➕ 10 dona</button>
                  <button class="btn btn-danger" onclick="deleteMed(${m.id})">🗑</button>
                </div>
              </div>
            `).join('')}
          </div>`;
      } else {
        app.innerHTML = header + `
          <div class="card">
            <div class="card-title" style="margin-bottom:12px;">⚙️ Shaxsiy sozlamalar</div>
            <form onsubmit="saveSettings(event)">
              <div class="field"><label>Ism (eslatmada aytiladi)</label><input id="sName" value="${esc(u.patient_name || '')}" /></div>
              <div class="field"><label>Til (AI ovozi shu tilda gapiradi)</label>
                <select id="sLang">
                  <option value="uz" ${u.lang === 'uz' ? 'selected' : ''}>🇺🇿 O‘zbekcha</option>
                  <option value="ru" ${u.lang === 'ru' ? 'selected' : ''}>🇷🇺 Русский</option>
                  <option value="en" ${u.lang === 'en' ? 'selected' : ''}>🇬🇧 English</option>
                </select>
              </div>
              <div class="field"><label>AI ovoz turi</label>
                <select id="sVoice">
                  <option value="auto" ${u.voice_gender === 'auto' ? 'selected' : ''}>✨ Avto (ismga qarab)</option>
                  <option value="male" ${u.voice_gender === 'male' ? 'selected' : ''}>👨 Erkak ovozi</option>
                  <option value="female" ${u.voice_gender === 'female' ? 'selected' : ''}>👩 Ayol ovozi</option>
                </select>
              </div>
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                <div class="field"><label>Jim soat boshlanishi</label><input id="sQs" placeholder="23:00" value="${esc(u.quiet_start || '')}" /></div>
                <div class="field"><label>Jim soat tugashi</label><input id="sQe" placeholder="07:00" value="${esc(u.quiet_end || '')}" /></div>
              </div>
              <div class="field"><label>Yaqin inson Telegram ID (ixtiyoriy)</label><input id="sCg" type="number" placeholder="Masalan: 123456789" value="${esc(u.caregiver_chat_id || '')}" /></div>
              <button type="submit" class="btn btn-dark" style="width:100%;">💾 Saqlash</button>
            </form>
          </div>`;
      }
    }

    load();
  </script>
</body>
</html>
