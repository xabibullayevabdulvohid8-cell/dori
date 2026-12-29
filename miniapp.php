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
      --card: rgba(255, 255, 255, 0.95);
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
      max-width: 480px;
      margin: 0 auto;
      padding: 14px 14px calc(98px + env(safe-area-inset-bottom, 0px));
    }
    .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; gap: 8px; }
    .brand { display: flex; align-items: center; gap: 9px; font-weight: 800; font-size: 16px; color: var(--forest); }
    .brand-icon { width: 34px; height: 34px; border-radius: 11px; background: var(--forest); color: #fff; display: grid; place-items: center; font-size: 16px; }
    .hero {
      border-radius: 26px; padding: 20px; color: #fff; margin-bottom: 14px;
      background: radial-gradient(circle at 85% 15%, rgba(137,201,163,0.32), transparent 55%), linear-gradient(135deg, #102d2a 0%, #194540 100%);
      background-size: 160% 160%;
      box-shadow: 0 18px 36px rgba(16,45,42,0.22);
      animation: fadeUp 0.42s cubic-bezier(.22,1,.36,1) both, heroGlow 9s ease-in-out infinite;
    }
    .hero-top { display: flex; justify-content: space-between; align-items: center; font-size: 12.5px; opacity: 0.86; }
    .hero-val { font-size: 42px; font-weight: 800; letter-spacing: -0.03em; margin: 6px 0 4px; }
    .hero-sub { font-size: 12.5px; opacity: 0.82; }
    .card {
      background: var(--card); border-radius: 22px; padding: 16px; margin-bottom: 12px;
      box-shadow: 0 8px 24px rgba(16,45,42,0.06); border: 1px solid rgba(16,45,42,0.06);
      animation: fadeUp 0.36s cubic-bezier(.22,1,.36,1) both;
    }
    .card:nth-of-type(2) { animation-delay: 0.05s; }
    .card:nth-of-type(3) { animation-delay: 0.1s; }
    .card-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; gap: 8px; }
    .card-title { font-size: 15px; font-weight: 800; }
    .pill { display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; white-space: nowrap; }
    .pill-green { background: #ddf3e6; color: #166534; }
    .pill-red { background: var(--danger-bg); color: var(--danger); }
    .pill-gray { background: #edf1f0; color: var(--muted); }
    .btn { border: none; border-radius: 999px; padding: 9px 14px; font-family: inherit; font-weight: 700; font-size: 12.5px; cursor: pointer; transition: transform 0.14s ease, opacity 0.15s ease; }
    .btn:disabled { opacity: 0.55; cursor: default; }
    .btn-dark { background: var(--forest); color: #fff; }
    .btn-mint { background: var(--mint); color: var(--forest); }
    .btn-soft { background: #edf3f0; color: var(--forest); }
    .btn-danger { background: var(--danger-bg); color: var(--danger); }
    .med-item { display: flex; flex-direction: column; gap: 8px; padding: 12px; border-radius: 16px; background: #f5f9f6; border: 1px solid rgba(16,45,42,0.06); margin-bottom: 9px; transition: transform 0.16s ease; }
    .med-row { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
    .med-actions { display: flex; gap: 6px; flex-wrap: wrap; }
    .form-box { background: #f5f9f6; padding: 13px; border-radius: 18px; margin-bottom: 12px; border: 1px solid rgba(16,45,42,0.08); }
    .field { display: flex; flex-direction: column; gap: 5px; margin-bottom: 10px; }
    .field label { font-size: 12px; font-weight: 700; color: var(--muted); }
    .field input, .field select {
      width: 100%; border: 1px solid rgba(16,45,42,0.14); border-radius: 13px; padding: 10px 12px;
      font-family: inherit; font-size: 14px; background: #fff; color: var(--ink);
    }
    .field input:focus, .field select:focus { outline: none; border-color: var(--forest); box-shadow: 0 0 0 3px rgba(137,201,163,0.28); }
    .chip-row { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 6px; }
    .chip {
      border: 1px solid rgba(16,45,42,0.14); background: #fff; color: var(--ink); border-radius: 999px;
      padding: 6px 10px; font-size: 11.5px; font-weight: 700; cursor: pointer; font-family: inherit;
      transition: transform 0.12s ease, background 0.18s ease;
    }
    .chip.active { background: var(--forest); color: #fff; border-color: var(--forest); }
    .chip.mint { background: var(--mint-pale); border-color: rgba(16,45,42,0.12); color: var(--forest); }
    .time-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 5px; margin-top: 6px; }
    .time-slot {
      border: 1px solid rgba(16,45,42,0.12); background: #fff; color: var(--ink); border-radius: 10px;
      padding: 7px 4px; font-size: 12px; font-weight: 700; cursor: pointer; font-family: inherit; text-align: center;
    }
    .time-slot.active { background: var(--forest); color: #fff; border-color: var(--forest); }
    .bars { display: flex; align-items: flex-end; justify-content: space-between; gap: 8px; height: 96px; margin-top: 8px; }
    .bar-col { flex: 1; display: flex; flex-direction: column; align-items: center; gap: 5px; height: 100%; justify-content: flex-end; }
    .bar-track { width: 100%; max-width: 26px; height: 70px; border-radius: 999px; background: #e8efec; display: flex; align-items: flex-end; overflow: hidden; }
    .bar-fill { width: 100%; border-radius: 999px; background: var(--forest); min-height: 4px; transform-origin: bottom; animation: barGrow 0.6s cubic-bezier(.22,1,.36,1) both; }
    .bar-lbl { font-size: 10.5px; font-weight: 700; color: var(--muted); }
    .dock {
      position: fixed; bottom: calc(12px + env(safe-area-inset-bottom, 0px)); left: 50%; transform: translateX(-50%);
      width: calc(100% - 28px); max-width: 420px; display: flex; gap: 4px; padding: 5px; border-radius: 999px;
      background: rgba(255,255,255,0.93); backdrop-filter: blur(14px);
      box-shadow: 0 14px 36px rgba(16,45,42,0.16); border: 1px solid rgba(16,45,42,0.08);
      animation: dockUp 0.42s 0.08s cubic-bezier(.22,1,.36,1) both;
    }
    .dock button {
      flex: 1; border: none; background: transparent; padding: 10px 6px; border-radius: 999px;
      font-family: inherit; font-size: 12px; font-weight: 700; color: var(--muted); cursor: pointer;
    }
    .dock button.active { background: var(--forest); color: #fff; }
    .toast {
      position: fixed; top: 12px; left: 50%; transform: translateX(-50%); z-index: 99; max-width: 90%;
      background: var(--forest); color: #fff; padding: 9px 16px; border-radius: 999px; font-size: 12.5px; font-weight: 700;
      box-shadow: 0 10px 24px rgba(16,45,42,0.28); display: none; text-align: center;
      animation: toastDrop 0.25s cubic-bezier(.22,1,.36,1) both;
    }
    .guard { text-align: center; padding: 34px 20px; margin-top: 24px; }
    .btn:active, .dock button:active, .chip:active, .time-slot:active { transform: scale(0.95); }

    /* Splash */
    .ma-splash {
      position: fixed; inset: 0; z-index: 999; display: flex; flex-direction: column;
      align-items: center; justify-content: center; text-align: center; color: #fff;
      background:
        radial-gradient(circle at 50% 38%, rgba(137,201,163,0.30) 0%, rgba(16,45,42,0) 58%),
        linear-gradient(160deg, #0d2623 0%, #16403c 55%, #0f2e2b 100%);
      transition: opacity 0.42s cubic-bezier(.22,1,.36,1), transform 0.42s cubic-bezier(.22,1,.36,1);
    }
    .ma-splash.exiting { opacity: 0; transform: scale(1.05); pointer-events: none; }
    .ma-rings { position: relative; width: 118px; height: 118px; display: grid; place-items: center; margin-bottom: 18px; }
    .ma-ring { position: absolute; inset: 0; border-radius: 50%; border: 1.5px solid rgba(137,201,163,0.42); animation: maRipple 1.8s ease-out infinite; }
    .ma-ring.r2 { animation-delay: 0.55s; }
    @keyframes maRipple { 0% { transform: scale(0.72); opacity: 0.9; } 100% { transform: scale(1.45); opacity: 0; } }
    .ma-logo-box {
      position: relative; z-index: 2; width: 78px; height: 78px; border-radius: 24px; display: grid; place-items: center;
      background: linear-gradient(145deg, rgba(255,255,255,0.22), rgba(255,255,255,0.06));
      border: 1px solid rgba(255,255,255,0.28); box-shadow: 0 20px 44px rgba(0,0,0,0.28);
      animation: maPop 0.6s cubic-bezier(.2,1.35,.38,1) both;
    }
    @keyframes maPop { 0% { transform: scale(0.6) translateY(14px); opacity: 0; } 100% { transform: scale(1) translateY(0); opacity: 1; } }
    .ma-splash-title { font-size: 28px; font-weight: 800; letter-spacing: -0.03em; margin-bottom: 5px; }
    .ma-splash-sub { font-size: 13px; color: rgba(215,240,225,0.82); margin-bottom: 20px; }
    .ma-loader { width: 140px; height: 4px; border-radius: 99px; background: rgba(255,255,255,0.16); overflow: hidden; }
    .ma-loader-fill { height: 100%; width: 0%; border-radius: 99px; background: linear-gradient(90deg, #89c9a3, #d7f5e3); animation: maFill 0.85s cubic-bezier(.22,1,.36,1) forwards; }
    @keyframes maFill { to { width: 100%; } }
    @keyframes fadeUp { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes barGrow { from { transform: scaleY(0.08); } to { transform: scaleY(1); } }
    @keyframes toastDrop { from { opacity: 0; transform: translate(-50%, -12px); } to { opacity: 1; transform: translate(-50%, 0); } }
    @keyframes dockUp { from { opacity: 0; transform: translate(-50%, 18px); } to { opacity: 1; transform: translate(-50%, 0); } }
    @keyframes heroGlow { 0%, 100% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } }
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
        <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#d7f5e3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m10.5 20.5 10-10a4.95 4.95 0 1 0-7-7l-10 10a4.95 4.95 0 1 0 7 7Z"/><path d="m8.5 8.5 7 7"/></svg>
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
    if (tg) {
      try {
        tg.ready();
        tg.expand();
        if (tg.setHeaderColor) tg.setHeaderColor('#102d2a');
        if (tg.setBackgroundColor) tg.setBackgroundColor('#edf3ef');
      } catch {}
    }
    const initData = tg ? (tg.initData || '') : '';

    const I18N = {
      uz: {
        home: '🏠 Asosiy', meds: '💊 Dorilar', settings: '⚙️ Sozlama',
        adherence: 'Bugungi intizom', active: 'Faol dorilar', todayPlan: 'Bugungi reja',
        todaySched: 'Bugungi jadval', add: '+ Qo‘shish', close: '✕ Yopish',
        noToday: 'Bugun uchun dori rejalashtirilmagan.', weekly: 'Haftalik intizom', days7: '7 kun',
        taken: 'Ichilgan', skipped: 'Ichilmagan', missed: 'Javobsiz', pending: 'Kutilmoqda',
        btnTaken: '✅ Ichdim', btnSkip: '❌ Ichmadim',
        myMeds: 'Dorilarim', noMeds: 'Hali dori qo‘shilmagan.',
        editTitle: 'Dorini tahrirlash', addTitle: 'Yangi dori qo‘shish',
        name: 'Dori nomi', dose: 'Doza (ixtiyoriy)', days: 'Kunlar',
        allDays: 'Har kuni', workDays: 'Dush–Jum', oddDays: 'Toq', evenDays: 'Juft', wkndDays: 'Dam olish',
        times: 'Vaqtlar (24 soatlik, yarim soat bilan)', timesPh: '08:30, 14:00, 20:30',
        stock: 'Qoldiq (dona)', course: 'Kurs (kun, bo‘sh = muntazam)', ongoing: 'Muntazam',
        until: 'gacha', save: '💾 Saqlash', saving: 'Saqlanmoqda…', cancel: 'Bekor qilish',
        pause: '⏸ Pauza', resume: '▶️ Yoqish', edit: '✏️ Tahrirlash', activeP: 'Faol', pausedP: 'Pauza',
        delConfirm: 'Dorini o‘chirishni tasdiqlaysizmi?', deleted: '🗑 O‘chirildi',
        saved: '✅ Saqlandi!', retry: '🔄 Qayta urinish',
        sTitle: '⚙️ Shaxsiy sozlamalar', sName: 'Ism (eslatmada aytiladi)',
        sLang: 'Til (AI ovozi shu tilda gapiradi)', sVoice: 'AI ovoz turi',
        sAuto: '✨ Avto (ismga qarab)', sMale: '👨 Erkak ovozi', sFemale: '👩 Ayol ovozi',
        sQs: 'Jim soat boshlanishi', sQe: 'Jim soat tugashi', sCg: 'Yaqin inson Telegram ID (ixtiyoriy)',
        needTg: 'Bu mini ilovani faqat Telegram bot (@dori_time_bot) ichidan oching. Shunda har bir foydalanuvchining ma’lumotlari alohida va xavfsiz ochiladi.',
        openBot: '@dori_time_bot ga o‘tish', errNameTime: 'Dori nomi va kamida 1 ta vaqt kiriting',
        pcs: 'dona', dayUnit: 'kun', loading: 'Yuklanmoqda…',
      },
      ru: {
        home: '🏠 Главная', meds: '💊 Лекарства', settings: '⚙️ Настройки',
        adherence: 'Дисциплина', active: 'Активных', todayPlan: 'Сегодня',
        todaySched: 'Расписание на сегодня', add: '+ Добавить', close: '✕ Закрыть',
        noToday: 'На сегодня лекарства не запланированы.', weekly: 'Недельная статистика', days7: '7 дней',
        taken: 'Выпито', skipped: 'Пропущено', missed: 'Без ответа', pending: 'Ожидается',
        btnTaken: '✅ Выпил(а)', btnSkip: '❌ Пропустить',
        myMeds: 'Мои лекарства', noMeds: 'Лекарства ещё не добавлены.',
        editTitle: 'Редактировать', addTitle: 'Новое лекарство',
        name: 'Название', dose: 'Доза (необязательно)', days: 'Дни',
        allDays: 'Каждый день', workDays: 'Пн–Пт', oddDays: 'Нечёт', evenDays: 'Чёт', wkndDays: 'Выходн.',
        times: 'Время (24ч, шаг 30 мин)', timesPh: '08:30, 14:00, 20:30',
        stock: 'Остаток (шт.)', course: 'Курс (дней, пусто = постоянно)', ongoing: 'Постоянно',
        until: 'до', save: '💾 Сохранить', saving: 'Сохранение…', cancel: 'Отмена',
        pause: '⏸ Пауза', resume: '▶️ Вкл.', edit: '✏️ Изм.', activeP: 'Активно', pausedP: 'Пауза',
        delConfirm: 'Удалить это лекарство?', deleted: '🗑 Удалено',
        saved: '✅ Сохранено!', retry: '🔄 Повторить',
        sTitle: '⚙️ Личные настройки', sName: 'Имя (для напоминаний)',
        sLang: 'Язык (AI говорит на этом языке)', sVoice: 'Голос AI',
        sAuto: '✨ Авто (по имени)', sMale: '👨 Мужской', sFemale: '👩 Женский',
        sQs: 'Тихие часы (с)', sQe: 'Тихие часы (до)', sCg: 'Telegram ID близкого (необязательно)',
        needTg: 'Открывайте мини-приложение только внутри Telegram бота (@dori_time_bot).',
        openBot: 'Открыть @dori_time_bot', errNameTime: 'Укажите название и хотя бы 1 время',
        pcs: 'шт.', dayUnit: 'дн.', loading: 'Загрузка…',
      },
      en: {
        home: '🏠 Home', meds: '💊 Medicines', settings: '⚙️ Settings',
        adherence: 'Adherence', active: 'Active', todayPlan: 'Today',
        todaySched: 'Today’s schedule', add: '+ Add', close: '✕ Close',
        noToday: 'No medicines scheduled for today.', weekly: 'Weekly adherence', days7: '7 days',
        taken: 'Taken', skipped: 'Skipped', missed: 'Missed', pending: 'Pending',
        btnTaken: '✅ Taken', btnSkip: '❌ Skip',
        myMeds: 'My medicines', noMeds: 'No medicines added yet.',
        editTitle: 'Edit medicine', addTitle: 'Add medicine',
        name: 'Medicine name', dose: 'Dose (optional)', days: 'Days',
        allDays: 'Every day', workDays: 'Mon–Fri', oddDays: 'Odd', evenDays: 'Even', wkndDays: 'Weekend',
        times: 'Times (24h, 30-min steps)', timesPh: '08:30, 14:00, 20:30',
        stock: 'Stock (pcs)', course: 'Course (days, empty = ongoing)', ongoing: 'Ongoing',
        until: 'until', save: '💾 Save', saving: 'Saving…', cancel: 'Cancel',
        pause: '⏸ Pause', resume: '▶️ Resume', edit: '✏️ Edit', activeP: 'Active', pausedP: 'Paused',
        delConfirm: 'Delete this medicine?', deleted: '🗑 Deleted',
        saved: '✅ Saved!', retry: '🔄 Retry',
        sTitle: '⚙️ Settings', sName: 'Name (used in reminders)',
        sLang: 'Language (AI voice language)', sVoice: 'AI voice gender',
        sAuto: '✨ Auto (by name)', sMale: '👨 Male', sFemale: '👩 Female',
        sQs: 'Quiet hours start', sQe: 'Quiet hours end', sCg: 'Caregiver Telegram ID (optional)',
        needTg: 'Open this mini app only inside Telegram bot (@dori_time_bot).',
        openBot: 'Open @dori_time_bot', errNameTime: 'Enter a name and at least 1 time',
        pcs: 'pcs', dayUnit: 'd', loading: 'Loading…',
      },
    };

    const DAY_LABELS = {
      uz: {1:'Du',2:'Se',3:'Ch',4:'Pa',5:'Ju',6:'Sh',7:'Ya'},
      ru: {1:'Пн',2:'Вт',3:'Ср',4:'Чт',5:'Пт',6:'Сб',7:'Вс'},
      en: {1:'Mo',2:'Tu',3:'We',4:'Th',5:'Fr',6:'Sa',7:'Su'},
    };

    const state = {
      tab: 'home',
      data: null,
      error: '',
      busy: false,
      showForm: false,
      editId: null,
      formTitle: '',
      formDose: '',
      formStock: '',
      formCourse: '',
      days: [1,2,3,4,5,6,7],
      selectedTimes: ['09:00'],
      timePage: 6,
    };

    const curLang = () => {
      const l = state.data && state.data.user ? state.data.user.lang : 'uz';
      return I18N[l] ? l : 'uz';
    };
    const T = (k) => (I18N[curLang()] || I18N.uz)[k] || I18N.uz[k] || k;
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    function haptic(kind = 'light') {
      try {
        if (!tg || !tg.HapticFeedback) return;
        if (kind === 'success' || kind === 'error') tg.HapticFeedback.notificationOccurred(kind);
        else tg.HapticFeedback.impactOccurred(kind);
      } catch {}
    }

    function confirmDialog(msg) {
      return new Promise((resolve) => {
        if (tg && tg.showConfirm) {
          try { tg.showConfirm(msg, (ok) => resolve(!!ok)); return; } catch {}
        }
        resolve(window.confirm(msg));
      });
    }

    function hideSplashOnce() {
      if (window.__maSplashDone) return;
      window.__maSplashDone = true;
      const el = document.getElementById('maSplash');
      if (!el) return;
      el.classList.add('exiting');
      setTimeout(() => { el.style.display = 'none'; }, 450);
    }

    function toast(msg) {
      const el = document.getElementById('toast');
      el.textContent = msg;
      el.style.display = 'block';
      clearTimeout(window.__t);
      window.__t = setTimeout(() => { el.style.display = 'none'; }, 2600);
    }

    async function api(route, method = 'GET', body = null) {
      const ctrl = new AbortController();
      const timer = setTimeout(() => ctrl.abort(), 15000);
      try {
        const res = await fetch(`api.php?route=${encodeURIComponent(route)}`, {
          method,
          headers: {
            'Content-Type': 'application/json',
            'X-Telegram-Init-Data': initData,
          },
          body: body ? JSON.stringify(body) : undefined,
          signal: ctrl.signal,
        });
        const text = await res.text();
        let json = null;
        try { json = JSON.parse(text); } catch {
          throw new Error(res.ok ? 'Server javobi noto‘g‘ri.' : `Server xatosi (${res.status}). Qayta urinib ko‘ring.`);
        }
        if (!res.ok || !json || json.ok === false) {
          throw new Error((json && json.error) ? json.error : `HTTP ${res.status}`);
        }
        return json;
      } catch (e) {
        if (e && e.name === 'AbortError') throw new Error('Tarmoq sekin — qayta urinib ko‘ring.');
        throw e;
      } finally {
        clearTimeout(timer);
      }
    }

    function updateDockLabels() {
      const map = { home: T('home'), meds: T('meds'), settings: T('settings') };
      document.querySelectorAll('#dock button').forEach(b => {
        b.textContent = map[b.dataset.tab] || b.textContent;
        b.classList.toggle('active', b.dataset.tab === state.tab);
      });
    }

    async function load() {
      const splashMin = window.__maSplashDone ? Promise.resolve() : new Promise(r => setTimeout(r, 850));
      if (!initData) {
        state.error = T('needTg');
        render();
        await splashMin;
        hideSplashOnce();
        return;
      }
      try {
        state.data = await api('miniapp/dashboard');
        state.error = '';
      } catch (e) {
        state.error = e.message || 'Xatolik yuz berdi';
      }
      render();
      await splashMin;
      hideSplashOnce();
    }

    function setTab(t) {
      haptic('light');
      state.tab = t;
      render();
    }

    function syncFormFields() {
      const tEl = document.getElementById('mTitle');
      const dEl = document.getElementById('mDose');
      const sEl = document.getElementById('mStock');
      const cEl = document.getElementById('mCourse');
      if (tEl) state.formTitle = tEl.value;
      if (dEl) state.formDose = dEl.value;
      if (sEl) state.formStock = sEl.value;
      if (cEl) state.formCourse = cEl.value;
    }

    function openAddForm() {
      haptic('light');
      state.editId = null;
      state.showForm = true;
      state.formTitle = '';
      state.formDose = '';
      state.formStock = '';
      state.formCourse = '';
      state.days = [1,2,3,4,5,6,7];
      state.selectedTimes = ['09:00'];
      state.timePage = 6;
      state.tab = 'meds';
      render();
    }

    function openEditForm(id) {
      const m = (state.data && state.data.medications || []).find(x => x.id === id);
      if (!m) return;
      haptic('light');
      state.editId = m.id;
      state.showForm = true;
      state.formTitle = m.title || '';
      state.formDose = m.dose_text || '';
      state.formStock = m.stock_count !== null && m.stock_count !== undefined ? String(m.stock_count) : '';
      state.formCourse = m.course_days ? String(m.course_days) : '';
      state.days = Array.isArray(m.weekdays) && m.weekdays.length ? [...m.weekdays] : [1,2,3,4,5,6,7];
      state.selectedTimes = Array.isArray(m.times) && m.times.length ? [...m.times] : ['09:00'];
      const firstH = parseInt((state.selectedTimes[0] || '09:00').slice(0, 2), 10);
      state.timePage = firstH < 6 ? 0 : firstH < 12 ? 6 : firstH < 18 ? 12 : 18;
      render();
    }

    function setDayPreset(arr) {
      syncFormFields();
      haptic('light');
      state.days = [...arr];
      render();
    }

    function toggleDay(d) {
      syncFormFields();
      haptic('light');
      if (state.days.includes(d)) {
        const next = state.days.filter(x => x !== d);
        state.days = next.length ? next : [1,2,3,4,5,6,7];
      } else {
        state.days = [...state.days, d].sort((a,b) => a - b);
      }
      render();
    }

    function setTimePage(p) {
      syncFormFields();
      haptic('light');
      state.timePage = p;
      render();
    }

    function setTimePreset(list) {
      syncFormFields();
      haptic('light');
      state.selectedTimes = [...list];
      render();
    }

    function toggleTimeSlot(t) {
      syncFormFields();
      haptic('light');
      if (state.selectedTimes.includes(t)) {
        state.selectedTimes = state.selectedTimes.filter(x => x !== t);
      } else {
        state.selectedTimes = [...state.selectedTimes, t].sort();
      }
      render();
    }

    function setCoursePreset(val) {
      syncFormFields();
      haptic('light');
      state.formCourse = val;
      render();
    }

    function parseManualTimes(raw) {
      const tokens = String(raw || '').split(/[\s,;]+/).filter(Boolean);
      const set = new Set();
      tokens.forEach(tok => {
        const m = tok.match(/^(\d{1,2}):(\d{1,2})$/);
        if (m) {
          const h = parseInt(m[1], 10), min = parseInt(m[2], 10);
          if (h >= 0 && h <= 23 && min >= 0 && min <= 59) {
            set.add(`${String(h).padStart(2,'0')}:${String(min).padStart(2,'0')}`);
          }
        }
      });
      return [...set].sort();
    }

    async function ackSlot(logId, action) {
      if (state.busy) return;
      state.busy = true;
      try {
        await api('miniapp/ack', 'POST', { log_id: logId, action });
        haptic('success');
        toast(action === 'taken' ? '✅ ' + T('taken') : '❌ ' + T('skipped'));
        await load();
      } catch (e) { haptic('error'); toast(e.message); }
      finally { state.busy = false; }
    }

    async function toggleMed(id) {
      if (state.busy) return;
      state.busy = true;
      try { await api('miniapp/medications/toggle', 'POST', { medication_id: id }); haptic('light'); await load(); }
      catch (e) { haptic('error'); toast(e.message); }
      finally { state.busy = false; }
    }

    async function restockMed(id, next) {
      if (state.busy) return;
      state.busy = true;
      try { await api('miniapp/medications/stock', 'POST', { medication_id: id, stock_count: next }); haptic('success'); toast(`📦 ${next} ${T('pcs')}`); await load(); }
      catch (e) { haptic('error'); toast(e.message); }
      finally { state.busy = false; }
    }

    async function deleteMed(id) {
      const ok = await confirmDialog(T('delConfirm'));
      if (!ok || state.busy) return;
      state.busy = true;
      try {
        await api('miniapp/medications/delete', 'POST', { medication_id: id });
        haptic('success');
        toast(T('deleted'));
        await load();
      } catch (e) { haptic('error'); toast(e.message); }
      finally { state.busy = false; }
    }

    async function saveMed(ev) {
      ev.preventDefault();
      if (state.busy) return;
      syncFormFields();
      const title = state.formTitle.trim();
      const dose_text = state.formDose.trim();
      const manualEl = document.getElementById('mTimes');
      const parsedManual = parseManualTimes(manualEl ? manualEl.value : '');
      const times = parsedManual.length ? parsedManual : state.selectedTimes;
      if (!title || !times.length) { haptic('error'); toast(T('errNameTime')); return; }

      const stockVal = state.formStock.trim();
      const courseVal = state.formCourse.trim();
      const payload = {
        title,
        dose_text,
        weekdays: state.days.length ? state.days : [1,2,3,4,5,6,7],
        times,
        stock_count: stockVal !== '' ? Math.max(0, parseInt(stockVal, 10) || 0) : null,
        course_days: courseVal !== '' && parseInt(courseVal, 10) > 0 ? parseInt(courseVal, 10) : null,
      };
      if (state.editId) payload.medication_id = state.editId;

      state.busy = true;
      render();
      try {
        await api(state.editId ? 'miniapp/medications/update' : 'miniapp/medications', 'POST', payload);
        state.showForm = false;
        state.editId = null;
        haptic('success');
        toast(T('saved'));
        await load();
      } catch (e) { haptic('error'); toast(e.message); }
      finally { state.busy = false; render(); }
    }

    async function saveSettings(ev) {
      ev.preventDefault();
      if (state.busy) return;
      state.busy = true;
      try {
        await api('miniapp/settings', 'POST', {
          patient_name: document.getElementById('sName').value.trim(),
          lang: document.getElementById('sLang').value,
          voice_gender: document.getElementById('sVoice').value,
          quiet_start: document.getElementById('sQs').value.trim(),
          quiet_end: document.getElementById('sQe').value.trim(),
          caregiver_chat_id: document.getElementById('sCg').value.trim(),
        });
        haptic('success');
        toast(T('saved'));
        await load();
      } catch (e) { haptic('error'); toast(e.message); }
      finally { state.busy = false; }
    }

    function sameArr(a, b) {
      return a.length === b.length && a.every((v, i) => v === b[i]);
    }

    function renderTimeGrid() {
      const slots = [];
      for (let h = state.timePage; h <= state.timePage + 5; h++) {
        for (const m of [0, 30]) {
          const t = `${String(h).padStart(2,'0')}:${String(m).padStart(2,'0')}`;
          const active = state.selectedTimes.includes(t);
          slots.push(`<button type="button" class="time-slot ${active?'active':''}" onclick="toggleTimeSlot('${t}')">${t}</button>`);
        }
      }
      return slots.join('');
    }

    function render() {
      const app = document.getElementById('app');
      const dock = document.getElementById('dock');

      if (state.error) {
        dock.style.display = 'none';
        app.innerHTML = `<div class="card guard"><div style="font-size:40px;margin-bottom:10px;">🔒</div><div class="card-title" style="margin-bottom:8px;">Dori Vaqti</div><div style="font-size:13.5px;color:var(--muted);line-height:1.5;">${esc(state.error)}</div><div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap;margin-top:16px;">${initData ? `<button class="btn btn-mint" onclick="load()">${T('retry')}</button>` : ''}<a href="https://t.me/dori_time_bot" style="text-decoration:none;" class="btn btn-dark">${T('openBot')}</a></div></div>`;
        return;
      }
      if (!state.data) {
        dock.style.display = 'none';
        app.innerHTML = `<div class="card guard">${T('loading')}</div>`;
        return;
      }

      dock.style.display = 'flex';
      updateDockLabels();
      const lang = curLang();
      const dLabels = DAY_LABELS[lang] || DAY_LABELS.uz;
      const u = state.data.user || {};
      const meds = state.data.medications || [];
      const slots = state.data.today_slots || [];
      const weekly = state.data.weekly_chart || [];
      const rate = state.data.adherence_rate ?? 0;

      const header = `<div class="topbar"><div class="brand"><span class="brand-icon">💊</span><span>Dori Vaqti</span></div><span class="pill pill-green">${esc(u.patient_name || 'User')}</span></div>`;

      if (state.tab === 'home') {
        app.innerHTML = header + `
          <div class="hero">
            <div class="hero-top"><span>${T('adherence')}</span><span>@dori_time_bot</span></div>
            <div class="hero-val">${rate}%</div>
            <div class="hero-sub">${T('active')}: ${meds.filter(m => m.is_active).length} • ${T('todayPlan')}: ${slots.length}</div>
          </div>
          <div class="card">
            <div class="card-head"><div class="card-title">${T('todaySched')}</div><button class="btn btn-mint" onclick="openAddForm()">${T('add')}</button></div>
            ${slots.length === 0 ? `<div style="font-size:13px;color:var(--muted);">${T('noToday')}</div>` : slots.map(s => `
              <div class="med-item">
                <div class="med-row">
                  <div><b>⏰ ${esc(s.time)}</b> — ${esc((s.medications || []).map(x => x.title).join(', '))}</div>
                  <span class="pill ${s.status === 'taken' ? 'pill-green' : (s.status === 'missed' || s.status === 'skipped' ? 'pill-red' : 'pill-gray')}">${s.status === 'taken' ? T('taken') : (s.status === 'skipped' ? T('skipped') : (s.status === 'missed' ? T('missed') : T('pending')))}</span>
                </div>
                ${s.log_id && s.status !== 'taken' ? `<div class="med-actions"><button class="btn btn-dark" onclick="ackSlot(${s.log_id}, 'taken')">${T('btnTaken')}</button><button class="btn btn-soft" onclick="ackSlot(${s.log_id}, 'skip')">${T('btnSkip')}</button></div>` : ''}
              </div>
            `).join('')}
          </div>
          <div class="card">
            <div class="card-head"><div class="card-title">${T('weekly')}</div><span class="pill pill-gray">${T('days7')}</span></div>
            <div class="bars">${weekly.map(w => `<div class="bar-col"><div class="bar-track"><div class="bar-fill" style="height:${Math.max(6, w.rate || 0)}%"></div></div><div class="bar-lbl">${esc(w.label)}</div></div>`).join('')}</div>
          </div>`;
      } else if (state.tab === 'meds') {
        const isAll = sameArr(state.days, [1,2,3,4,5,6,7]);
        const isWork = sameArr(state.days, [1,2,3,4,5]);
        const isOdd = sameArr(state.days, [1,3,5]);
        const isEven = sameArr(state.days, [2,4,6]);
        const isWknd = sameArr(state.days, [6,7]);
        const periods = [[0,'00–05'],[6,'06–11'],[12,'12–17'],[18,'18–23']];
        const hasPeriod = (start) => state.selectedTimes.some(t => { const h = parseInt(t.slice(0,2),10); return h >= start && h <= start + 5; });

        app.innerHTML = header + `
          <div class="card">
            <div class="card-head">
              <div class="card-title">${T('myMeds')} (${meds.length})</div>
              <button class="btn btn-mint" onclick="${state.showForm ? 'state.showForm=false;state.editId=null;render();' : 'openAddForm()'}">${state.showForm ? T('close') : T('add')}</button>
            </div>
            ${state.showForm ? `
              <form class="form-box" onsubmit="saveMed(event)">
                <div style="font-weight:800;font-size:13.5px;margin-bottom:9px;">${state.editId ? T('editTitle') : T('addTitle')}</div>
                <div class="field"><label>${T('name')}</label><input id="mTitle" value="${esc(state.formTitle)}" placeholder="Kardiomagnil" required /></div>
                <div class="field"><label>${T('dose')}</label><input id="mDose" value="${esc(state.formDose)}" placeholder="1 ta tabletka, ovqatdan keyin" /></div>
                <div class="field">
                  <label>${T('days')}</label>
                  <div class="chip-row">
                    <button type="button" class="chip ${isAll?'active':''}" onclick="setDayPreset([1,2,3,4,5,6,7])">${T('allDays')}</button>
                    <button type="button" class="chip ${isWork?'active':''}" onclick="setDayPreset([1,2,3,4,5])">${T('workDays')}</button>
                    <button type="button" class="chip ${isOdd?'active':''}" onclick="setDayPreset([1,3,5])">${T('oddDays')}</button>
                    <button type="button" class="chip ${isEven?'active':''}" onclick="setDayPreset([2,4,6])">${T('evenDays')}</button>
                    <button type="button" class="chip ${isWknd?'active':''}" onclick="setDayPreset([6,7])">${T('wkndDays')}</button>
                  </div>
                  <div class="chip-row">${[1,2,3,4,5,6,7].map(d => `<button type="button" class="chip ${state.days.includes(d)?'active':''}" onclick="toggleDay(${d})">${dLabels[d]}</button>`).join('')}</div>
                </div>
                <div class="field">
                  <label>${T('times')}</label>
                  <div class="chip-row">
                    <button type="button" class="chip mint" onclick="setTimePreset(['09:00','21:00'])">2× 09/21</button>
                    <button type="button" class="chip mint" onclick="setTimePreset(['08:00','14:00','20:00'])">3× 08/14/20</button>
                    <button type="button" class="chip mint" onclick="setTimePreset(['09:00','15:00','21:00'])">3× 09/15/21</button>
                  </div>
                  <div class="chip-row">${periods.map(([s, lbl]) => `<button type="button" class="chip ${state.timePage===s?'active':''}" onclick="setTimePage(${s})">${lbl}${hasPeriod(s)?'•':''}</button>`).join('')}</div>
                  <div class="time-grid">${renderTimeGrid()}</div>
                  <input id="mTimes" style="margin-top:8px;" value="${esc(state.selectedTimes.join(', '))}" placeholder="${T('timesPh')}" required />
                </div>
                <div class="field">
                  <label>${T('course')}</label>
                  <div class="chip-row">
                    ${['2','3','5','7','10','14','30'].map(v => `<button type="button" class="chip ${state.formCourse===v?'active':''}" onclick="setCoursePreset('${v}')">${v}</button>`).join('')}
                    <button type="button" class="chip ${state.formCourse===''?'active':''}" onclick="setCoursePreset('')">♾ ${T('ongoing')}</button>
                  </div>
                  <input id="mCourse" type="number" min="1" max="3650" value="${esc(state.formCourse)}" placeholder="${T('ongoing')}" />
                </div>
                <div class="field"><label>${T('stock')}</label><input id="mStock" type="number" min="0" value="${esc(state.formStock)}" placeholder="30" /></div>
                <div style="display:flex;gap:8px;">
                  <button type="submit" class="btn btn-dark" style="flex:1;" ${state.busy?'disabled':''}>${state.busy ? T('saving') : T('save')}</button>
                  ${state.editId ? `<button type="button" class="btn btn-soft" onclick="state.showForm=false;state.editId=null;render();">${T('cancel')}</button>` : ''}
                </div>
              </form>
            ` : ''}
            ${meds.length === 0 ? `<div style="font-size:13px;color:var(--muted);">${T('noMeds')}</div>` : meds.map(m => `
              <div class="med-item">
                <div class="med-row">
                  <div>
                    <b>${esc(m.title)}</b>
                    ${m.dose_text ? `<div style="font-size:12px;color:var(--muted);">${esc(m.dose_text)}</div>` : ''}
                    <div style="font-size:12px;margin-top:4px;">📅 ${esc(m.weekdays_label)} • ⏰ ${esc((m.times || []).join(', '))}</div>
                    <div style="font-size:11.5px;color:var(--muted);margin-top:3px;">📆 ${m.end_date ? `${esc(m.end_date)} ${T('until')}` : `♾ ${T('ongoing')}`}</div>
                    ${m.stock_count !== null && m.stock_count !== undefined ? `<div style="margin-top:5px;"><span class="pill ${m.is_low_stock ? 'pill-red' : 'pill-green'}">${m.is_low_stock ? '⚠️' : '📦'} ${m.stock_count} ${T('pcs')}</span></div>` : ''}
                  </div>
                  <span class="pill ${m.is_active ? 'pill-green' : 'pill-gray'}">${m.is_active ? T('activeP') : T('pausedP')}</span>
                </div>
                <div class="med-actions">
                  <button class="btn btn-soft" onclick="toggleMed(${m.id})">${m.is_active ? T('pause') : T('resume')}</button>
                  <button class="btn btn-soft" onclick="openEditForm(${m.id})">${T('edit')}</button>
                  <button class="btn btn-soft" onclick="restockMed(${m.id}, ${(m.stock_count ?? 0) + 10})">➕ 10</button>
                  <button class="btn btn-danger" onclick="deleteMed(${m.id})">🗑</button>
                </div>
              </div>
            `).join('')}
          </div>`;
      } else {
        app.innerHTML = header + `
          <div class="card">
            <div class="card-title" style="margin-bottom:12px;">${T('sTitle')}</div>
            <form onsubmit="saveSettings(event)">
              <div class="field"><label>${T('sName')}</label><input id="sName" value="${esc(u.patient_name || '')}" maxlength="100" /></div>
              <div class="field"><label>${T('sLang')}</label>
                <select id="sLang">
                  <option value="uz" ${u.lang === 'uz' ? 'selected' : ''}>🇺🇿 O‘zbekcha</option>
                  <option value="ru" ${u.lang === 'ru' ? 'selected' : ''}>🇷🇺 Русский</option>
                  <option value="en" ${u.lang === 'en' ? 'selected' : ''}>🇬🇧 English</option>
                </select>
              </div>
              <div class="field"><label>${T('sVoice')}</label>
                <select id="sVoice">
                  <option value="auto" ${u.voice_gender === 'auto' ? 'selected' : ''}>${T('sAuto')}</option>
                  <option value="male" ${u.voice_gender === 'male' ? 'selected' : ''}>${T('sMale')}</option>
                  <option value="female" ${u.voice_gender === 'female' ? 'selected' : ''}>${T('sFemale')}</option>
                </select>
              </div>
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                <div class="field"><label>${T('sQs')}</label><input id="sQs" type="time" value="${esc(u.quiet_start || '')}" /></div>
                <div class="field"><label>${T('sQe')}</label><input id="sQe" type="time" value="${esc(u.quiet_end || '')}" /></div>
              </div>
              <div class="field"><label>${T('sCg')}</label><input id="sCg" type="number" placeholder="123456789" value="${esc(u.caregiver_chat_id || '')}" /></div>
              <button type="submit" class="btn btn-dark" style="width:100%;" ${state.busy?'disabled':''}>${T('save')}</button>
            </form>
          </div>`;
      }
    }

    load();
  </script>
</body>
</html>
