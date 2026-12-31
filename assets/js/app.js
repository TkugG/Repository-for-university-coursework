'use strict';

let currentSpecies = 'dog';
let currentEditingPetId = null;
let pendingDeletePetId = null;
let cachedPets = [];
let activeSpeciesFilter = 'all';
let csrfToken = '';

const SVG_NS = 'http://www.w3.org/2000/svg';

const AGE_LABELS = { pup: 'ลูกสัตว์', adult: 'โตเต็มวัย', senior: 'สูงวัย' };
const ACT_LABELS = { low: 'กิจกรรมน้อย', normal: 'กิจกรรมปกติ', high: 'คึกคักมาก' };
const FOOD_LABELS = { dry: 'อาหารเม็ด', wet: 'อาหารเปียก' };

document.addEventListener('DOMContentLoaded', () => {
  const metaToken = document.querySelector('meta[name="csrf-token"]');
  if (metaToken) {
    csrfToken = metaToken.getAttribute('content') || '';
  }

  bindGlobalEvents();

  const page = document.body.dataset.page || '';
  if (page === 'calculator') {
    initCalculatorPage();
  } else if (page === 'pets') {
    initPetsPage();
  } else if (page === 'auth') {
    initAuthPage();
  }
});

function setCsrfToken(token) {
  if (typeof token === 'string' && token.length > 0) {
    csrfToken = token;
    const metaToken = document.querySelector('meta[name="csrf-token"]');
    if (metaToken) metaToken.setAttribute('content', token);
  }
}

async function apiFetch(action, { method = 'GET', body = null } = {}) {
  const headers = {};
  const opts = { method, headers, credentials: 'same-origin' };

  if (method !== 'GET') {
    headers['X-CSRF-Token'] = csrfToken;
    if (body) opts.body = body;
  }

  const res = await fetch(`api.php?action=${encodeURIComponent(action)}`, opts);
  const data = await res.json();
  if (data && data.csrf_token) {
    setCsrfToken(data.csrf_token);
  }
  return { res, data };
}

function showToast(message, type = 'info') {
  const container = document.getElementById('toast-container');
  if (!container) return;

  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  toast.textContent = message;
  container.appendChild(toast);

  setTimeout(() => {
    toast.classList.add('toast-hide');
    setTimeout(() => toast.remove(), 220);
  }, 3200);
}

function setInlineAlert(id, message) {
  const el = document.getElementById(id);
  if (!el) return;
  if (message) {
    el.textContent = message;
    el.hidden = false;
  } else {
    el.textContent = '';
    el.hidden = true;
  }
}

function bindGlobalEvents() {
  document.getElementById('btn-logout')?.addEventListener('click', handleLogout);
  document.getElementById('btn-auth-logout')?.addEventListener('click', handleLogout);

  document.querySelectorAll('[data-modal-close]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const m = document.getElementById(btn.dataset.modalClose);
      if (m) m.style.display = 'none';
    });
  });

  document.querySelectorAll('.modal-overlay').forEach((overlay) => {
    overlay.addEventListener('click', (event) => {
      if (event.target === overlay) {
        overlay.style.display = 'none';
      }
    });
  });
}

async function handleLogout() {
  try {
    const { res, data } = await apiFetch('logout', { method: 'POST' });
    if (res.ok && data.success) {
      window.location.href = 'index.php';
    } else {
      showToast(data.message || 'ออกจากระบบไม่สำเร็จ', 'error');
    }
  } catch (err) {
    showToast('ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้', 'error');
  }
}

/* ==================================================
   CALCULATOR PAGE (index.php)
   ================================================== */
async function initCalculatorPage() {
  bindCalculatorEvents();

  const params = new URLSearchParams(window.location.search);
  const editId = params.get('pet_id');
  if (editId && /^\d+$/.test(editId)) {
    const loaded = await preloadPetById(Number(editId));
    if (loaded) return;
  }

  setSpecies('dog', true);
}

function setActiveStep(step) {
  const target = String(step);
  document.querySelectorAll('[data-step-target]').forEach((btn) => {
    if (btn.classList.contains('step-tab')) {
      btn.classList.toggle('is-active', btn.dataset.stepTarget === target);
    }
  });
  document.querySelectorAll('[data-step-panel]').forEach((panel) => {
    panel.classList.toggle('is-active', panel.dataset.stepPanel === target);
  });
}

function bindCalculatorEvents() {
  // Step switcher
  document.querySelectorAll('[data-step-target]').forEach((btn) => {
    btn.addEventListener('click', () => setActiveStep(btn.dataset.stepTarget));
  });

  document.getElementById('btn-step-done')?.addEventListener('click', () => {
    document.querySelector('.prescription-hero')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
  });

  // Species switch
  document.querySelectorAll('[data-species]').forEach((btn) => {
    btn.addEventListener('click', () => setSpecies(btn.dataset.species));
  });

  // Weight stepper
  document.querySelectorAll('[data-weight-step]').forEach((btn) => {
    btn.addEventListener('click', () => stepWeight(parseFloat(btn.dataset.weightStep)));
  });

  // Presets
  document.querySelectorAll('[data-preset-kcal]').forEach((btn) => {
    btn.addEventListener('click', () => {
      setKcal(parseFloat(btn.dataset.presetKcal), btn.dataset.presetType, btn);
    });
  });

  // Sync food-type radio defaults
  const foodDry = document.querySelector('input[name="food-type"][value="dry"]');
  const foodWet = document.querySelector('input[name="food-type"][value="wet"]');
  foodDry?.addEventListener('change', () => {
    if (foodDry.checked) setKcal(360, 'dry');
  });
  foodWet?.addEventListener('change', () => {
    if (foodWet.checked) setKcal(85, 'wet');
  });

  const petForm = document.getElementById('petForm');
  petForm?.addEventListener('input', (event) => {
    if (event.target.id === 'food-cal') {
      document.querySelectorAll('.preset-chip').forEach((chip) => chip.classList.remove('active'));
    }
    if (event.target.type !== 'radio' && event.target.type !== 'checkbox' && event.target.tagName !== 'SELECT') {
      runCalc();
    }
  });
  petForm?.addEventListener('change', (event) => {
    if (event.target.name === 'food-type') return;
    runCalc();
  });
  petForm?.addEventListener('submit', (event) => {
    event.preventDefault();
    runCalc();
  });

  document.getElementById('btn-save-pet')?.addEventListener('click', savePetData);
  document.getElementById('btn-reset-form')?.addEventListener('click', resetPetForm);
}

async function preloadPetById(petId) {
  try {
    const { res, data } = await apiFetch('get_pets', { method: 'GET' });
    if (!res.ok || !data.success || !Array.isArray(data.pets)) {
      return false;
    }
    const pet = data.pets.find((p) => Number(p.id) === petId);
    if (!pet) {
      showToast('ไม่พบข้อมูลสัตว์เลี้ยงที่เลือก', 'error');
      return false;
    }
    loadPetToForm(pet);
    return true;
  } catch (err) {
    return false;
  }
}

function updateSaveButtonLabel() {
  const label = document.querySelector('#btn-save-pet .btn-label');
  if (label) {
    label.textContent = currentEditingPetId ? 'อัปเดตแผนนี้' : 'บันทึกแผนนี้';
  }
}

function setSpecies(species, shouldCalc = true) {
  currentSpecies = species === 'cat' ? 'cat' : 'dog';
  document.body.dataset.species = currentSpecies;

  const isDog = currentSpecies === 'dog';
  const tabDog = document.getElementById('tab-dog');
  const tabCat = document.getElementById('tab-cat');
  const breedBox = document.getElementById('breed-size-container');

  tabDog?.classList.toggle('active', isDog);
  tabDog?.setAttribute('aria-pressed', String(isDog));
  tabCat?.classList.toggle('active', !isDog);
  tabCat?.setAttribute('aria-pressed', String(!isDog));
  if (breedBox) breedBox.hidden = !isDog;

  if (shouldCalc) runCalc();
}

function stepWeight(delta) {
  const input = document.getElementById('pet-weight');
  let val = parseFloat(input.value) || 0;
  val = Math.max(0.1, Math.min(200.0, val + delta));
  input.value = val.toFixed(1);
  runCalc();
}

function setKcal(val, type = null, element = null) {
  document.getElementById('food-cal').value = String(val);

  if (type === 'dry' || type === 'wet') {
    const radio = document.querySelector(`input[name="food-type"][value="${type}"]`);
    if (radio) radio.checked = true;
  }

  document.querySelectorAll('.preset-chip').forEach((chip) => chip.classList.remove('active'));
  if (element) {
    element.classList.add('active');
  } else {
    const matched = Array.from(document.querySelectorAll('.preset-chip')).find(
      (chip) => Number(chip.dataset.presetKcal) === Number(val) && (!type || chip.dataset.presetType === type)
    );
    if (matched) matched.classList.add('active');
  }

  runCalc();
}

function loadPetToForm(pet) {
  currentEditingPetId = Number(pet.id);
  updateSaveButtonLabel();

  setSpecies(pet.species, false);
  document.getElementById('pet-name').value = pet.name;
  document.getElementById('pet-weight').value = pet.weight;

  const ageRadio = document.querySelector(`input[name="age-stage"][value="${pet.age_stage}"]`);
  if (ageRadio) ageRadio.checked = true;

  const actRadio = document.querySelector(`input[name="activity-level"][value="${pet.activity_level}"]`);
  if (actRadio) actRadio.checked = true;

  document.getElementById('is-neutered').checked = parseInt(pet.is_neutered, 10) === 1;
  if (pet.breed_size) document.getElementById('breed-size').value = pet.breed_size;

  const foodRadio = document.querySelector(`input[name="food-type"][value="${pet.food_type}"]`);
  if (foodRadio) foodRadio.checked = true;

  const mealsRadio = document.querySelector(`input[name="meals-count"][value="${pet.meals_per_day}"]`);
  if (mealsRadio) mealsRadio.checked = true;

  document.getElementById('start-time').value = pet.first_meal_time;
  setKcal(parseFloat(pet.calories_per_100g), pet.food_type);
}

function resetPetForm() {
  currentEditingPetId = null;
  updateSaveButtonLabel();
  setInlineAlert('calc-error', '');

  document.getElementById('pet-name').value = '';
  document.getElementById('pet-weight').value = '';
  document.getElementById('food-cal').value = '';

  document.querySelectorAll('#petForm input[type="radio"]').forEach((r) => {
    r.checked = false;
  });
  document.querySelectorAll('.preset-chip').forEach((c) => c.classList.remove('active'));
  document.getElementById('is-neutered').checked = false;
  document.getElementById('breed-size').value = 'medium';
  document.getElementById('start-time').value = '08:00';

  document.getElementById('badge-pet-info').textContent = '-';
  document.getElementById('res-daily-grams').textContent = '0';
  document.getElementById('res-meal-sub').textContent = '0.0 กรัม / มื้อ';
  document.getElementById('res-meal-count-label').textContent = '-';
  document.getElementById('res-rer').textContent = '0';
  document.getElementById('res-factor').textContent = '0.00x';
  document.getElementById('res-der').textContent = '0';
  document.getElementById('res-der-inline').textContent = '0';
  document.getElementById('res-water-name').textContent = '-';
  document.getElementById('res-water-val').textContent = '0';

  document.getElementById('timeline-list')?.replaceChildren();
  document.getElementById('timeline-svg-wrap')?.replaceChildren();

  setSpecies('dog', false);
  setActiveStep(1);
  showToast('ล้างค่าเรียบร้อยแล้ว', 'info');
}

async function runCalc() {
  const name = document.getElementById('pet-name')?.value.trim() || '';
  const weightRaw = document.getElementById('pet-weight')?.value ?? '';
  const foodCalRaw = document.getElementById('food-cal')?.value ?? '';

  if (weightRaw === '' || foodCalRaw === '') {
    setInlineAlert('calc-error', '');
    return;
  }

  const weight = parseFloat(weightRaw);
  const foodCal = parseFloat(foodCalRaw);

  if (isNaN(weight) || weight < 0.1 || weight > 200) {
    setInlineAlert('calc-error', 'น้ำหนักต้องอยู่ระหว่าง 0.1 ถึง 200.0 กก.');
    return;
  }
  if (isNaN(foodCal) || foodCal < 10 || foodCal > 1000) {
    setInlineAlert('calc-error', 'พลังงานอาหารต้องอยู่ระหว่าง 10 ถึง 1000 kcal/100g');
    return;
  }

  setInlineAlert('calc-error', '');

  const formData = new FormData();
  formData.append('species', currentSpecies);
  formData.append('name', name || 'น้อง');
  formData.append('weight', String(weight));
  formData.append('age_stage', document.querySelector('input[name="age-stage"]:checked')?.value || 'adult');
  formData.append('activity_level', document.querySelector('input[name="activity-level"]:checked')?.value || 'normal');
  formData.append('is_neutered', document.getElementById('is-neutered')?.checked ? '1' : '0');
  formData.append('breed_size', document.getElementById('breed-size')?.value || 'medium');
  formData.append('food_type', document.querySelector('input[name="food-type"]:checked')?.value || 'dry');
  formData.append('calories_per_100g', String(foodCal));
  formData.append('meals_count', document.querySelector('input[name="meals-count"]:checked')?.value || '2');
  formData.append('first_meal_time', document.getElementById('start-time')?.value || '08:00');

  try {
    const { res, data: result } = await apiFetch('calculate', { method: 'POST', body: formData });
    if (!res.ok || !result.success) {
      setInlineAlert('calc-error', result.message || 'ข้อมูลไม่ถูกต้อง');
      return;
    }

    const d = result.data;
    const displayName = name || 'น้อง';
    const derRounded = Math.round(d.der).toLocaleString();

    document.getElementById('badge-pet-info').textContent = `${displayName} (${weight.toFixed(1)} kg)`;
    document.getElementById('res-daily-grams').textContent = Math.round(d.dailyGrams).toLocaleString();
    document.getElementById('res-meal-sub').textContent = `${Number(d.mealGrams).toFixed(1)} กรัม / มื้อ (${d.slots.length} มื้อ/วัน)`;
    document.getElementById('res-meal-count-label').textContent = `${d.slots.length} มื้อ`;
    document.getElementById('res-rer').textContent = Math.round(d.rer).toLocaleString();
    document.getElementById('res-factor').textContent = `${Number(d.factor).toFixed(2)}x`;
    document.getElementById('res-der').textContent = derRounded;
    document.getElementById('res-der-inline').textContent = derRounded;
    document.getElementById('res-water-name').textContent = displayName;
    document.getElementById('res-water-val').textContent = Math.round(d.water).toLocaleString();

    renderTimelineSvg(d.slots);
    renderTimelineRows(d.slots);
  } catch (err) {
    setInlineAlert('calc-error', 'ไม่สามารถคำนวณได้ในขณะนี้');
  }
}

function createSvgEl(tag, attrs = {}) {
  const el = document.createElementNS(SVG_NS, tag);
  Object.entries(attrs).forEach(([k, v]) => el.setAttribute(k, String(v)));
  return el;
}

function parseSlotMinutes(timeText) {
  const m = String(timeText).match(/(\d{1,2}):(\d{2})/);
  if (!m) return 480;
  return (parseInt(m[1], 10) * 60) + parseInt(m[2], 10);
}

function renderTimelineSvg(slots) {
  const wrap = document.getElementById('timeline-svg-wrap');
  if (!wrap) return;
  wrap.replaceChildren();

  const w = 480;
  const h = 64;
  const padX = 24;
  const trackY = 34;
  const trackW = w - (padX * 2);

  const svg = createSvgEl('svg', { viewBox: `0 0 ${w} ${h}`, role: 'img', 'aria-label': 'ช่วงเวลามื้ออาหารใน 24 ชั่วโมง' });

  // Base 24h bar
  svg.appendChild(createSvgEl('rect', {
    x: padX, y: trackY - 4, width: trackW, height: 8, rx: 4, fill: '#dfe4dc',
  }));

  // Hour ticks (00, 06, 12, 18, 24)
  [0, 6, 12, 18, 24].forEach((hr) => {
    const x = padX + ((hr / 24) * trackW);
    svg.appendChild(createSvgEl('line', {
      x1: x, y1: trackY + 6, x2: x, y2: trackY + 11, stroke: '#9aa59d', 'stroke-width': 1.2,
    }));
    const lbl = createSvgEl('text', {
      x, y: h - 4, 'text-anchor': 'middle', fill: '#4e5e56', 'font-size': 10, 'font-family': 'Outfit, sans-serif',
    });
    lbl.textContent = `${String(hr).padStart(2, '0')}:00`;
    svg.appendChild(lbl);
  });

  // Meal markers
  const accent = currentSpecies === 'cat' ? '#255d82' : '#1d6b52';
  slots.forEach((slot) => {
    const mins = parseSlotMinutes(slot.time) % 1440;
    const x = padX + ((mins / 1440) * trackW);

    svg.appendChild(createSvgEl('circle', {
      cx: x, cy: trackY, r: 7, fill: accent, stroke: '#ffffff', 'stroke-width': 2,
    }));
    const tag = createSvgEl('text', {
      x, y: 16, 'text-anchor': 'middle', fill: '#16231d', 'font-size': 10, 'font-weight': 700, 'font-family': 'Outfit, sans-serif',
    });
    tag.textContent = `${String(slot.time).replace(' น.', '')}`;
    svg.appendChild(tag);
  });

  wrap.appendChild(svg);
}

function renderTimelineRows(slots) {
  const container = document.getElementById('timeline-list');
  if (!container) return;
  container.replaceChildren();

  slots.forEach((slot) => {
    const chip = document.createElement('div');
    chip.className = 'timeline-chip';

    const t = document.createElement('span');
    t.className = 'timeline-chip-time';
    t.textContent = String(slot.time);

    const l = document.createElement('span');
    l.className = 'timeline-chip-label';
    l.textContent = String(slot.label);

    const g = document.createElement('span');
    g.className = 'timeline-chip-grams';
    g.textContent = `${Number(slot.grams).toFixed(1)} ก.`;

    chip.appendChild(t);
    chip.appendChild(l);
    chip.appendChild(g);
    container.appendChild(chip);
  });
}

async function savePetData() {
  const name = document.getElementById('pet-name').value.trim();
  const weight = parseFloat(document.getElementById('pet-weight').value);
  const foodCal = parseFloat(document.getElementById('food-cal').value);

  if (!name || isNaN(weight) || weight < 0.1 || weight > 200) {
    showToast('กรุณากรอกชื่อและน้ำหนักระหว่าง 0.1 - 200.0 กก.', 'error');
    return;
  }
  if (isNaN(foodCal) || foodCal < 10 || foodCal > 1000) {
    showToast('กรุณากรอกพลังงานระหว่าง 10 - 1000 kcal/100g', 'error');
    return;
  }

  const formData = new FormData();
  if (currentEditingPetId) formData.append('pet_id', String(currentEditingPetId));
  formData.append('name', name);
  formData.append('species', currentSpecies);
  formData.append('weight', String(weight));
  formData.append('age_stage', document.querySelector('input[name="age-stage"]:checked')?.value || 'adult');
  formData.append('activity_level', document.querySelector('input[name="activity-level"]:checked')?.value || 'normal');
  formData.append('is_neutered', document.getElementById('is-neutered')?.checked ? '1' : '0');
  formData.append('breed_size', document.getElementById('breed-size')?.value || 'medium');
  formData.append('food_type', document.querySelector('input[name="food-type"]:checked')?.value || 'dry');
  formData.append('calories_per_100g', String(foodCal));
  formData.append('meals_per_day', document.querySelector('input[name="meals-count"]:checked')?.value || '2');
  formData.append('first_meal_time', document.getElementById('start-time').value || '08:00');

  try {
    const { res, data } = await apiFetch('save_pet', { method: 'POST', body: formData });
    if (res.ok && data.success) {
      currentEditingPetId = Number(data.pet_id);
      updateSaveButtonLabel();
      showToast(data.message || 'บันทึกแผนเรียบร้อยแล้ว', 'success');
    } else if (res.status === 401) {
      showToast('กรุณาเข้าสู่ระบบก่อนบันทึกแผน', 'error');
      setTimeout(() => {
        window.location.href = 'auth.php';
      }, 600);
    } else {
      showToast(data.message || 'บันทึกไม่สำเร็จ', 'error');
    }
  } catch (err) {
    showToast('เกิดข้อผิดพลาดในการบันทึกข้อมูล', 'error');
  }
}

/* ==================================================
   PETS DASHBOARD PAGE (pets.php)
   ================================================== */
async function initPetsPage() {
  document.querySelectorAll('[data-filter-species]').forEach((btn) => {
    btn.addEventListener('click', () => {
      activeSpeciesFilter = btn.dataset.filterSpecies;
      document.querySelectorAll('[data-filter-species]').forEach((b) => {
        b.classList.toggle('is-active', b === btn);
      });
      renderPetsGrid();
    });
  });

  document.getElementById('btn-confirm-delete')?.addEventListener('click', confirmDeletePet);
  await loadPetsList();
}

async function loadPetsList() {
  const guestState = document.getElementById('pets-guest-state');
  const authedArea = document.getElementById('pets-authed-area');

  try {
    const { res, data } = await apiFetch('get_pets', { method: 'GET' });
    if (res.status === 401) {
      guestState.hidden = false;
      authedArea.hidden = true;
      return;
    }

    guestState.hidden = true;
    authedArea.hidden = false;

    const pets = Array.isArray(data.pets) ? data.pets : [];
    // Compute nutrition summary via backend Single Source of Truth
    cachedPets = await Promise.all(
      pets.map(async (pet) => {
        try {
          const fd = new FormData();
          fd.append('species', pet.species);
          fd.append('name', pet.name);
          fd.append('weight', String(pet.weight));
          fd.append('age_stage', pet.age_stage);
          fd.append('activity_level', pet.activity_level);
          fd.append('is_neutered', String(pet.is_neutered));
          fd.append('breed_size', pet.breed_size || 'medium');
          fd.append('food_type', pet.food_type);
          fd.append('calories_per_100g', String(pet.calories_per_100g));
          fd.append('meals_count', String(pet.meals_per_day));
          fd.append('first_meal_time', pet.first_meal_time);
          const calcRes = await apiFetch('calculate', { method: 'POST', body: fd });
          return { ...pet, plan: calcRes.data?.data || null };
        } catch (err) {
          return { ...pet, plan: null };
        }
      })
    );

    renderPetsGrid();
  } catch (err) {
    showToast('ไม่สามารถโหลดรายการสัตว์เลี้ยงได้', 'error');
  }
}

function renderPetsGrid() {
  const grid = document.getElementById('pets-grid');
  const empty = document.getElementById('pets-empty-state');
  const countLbl = document.getElementById('pets-count-label');
  if (!grid || !empty) return;

  grid.replaceChildren();
  const filtered = cachedPets.filter((p) => activeSpeciesFilter === 'all' || p.species === activeSpeciesFilter);
  if (countLbl) countLbl.textContent = `แสดง ${filtered.length} จาก ${cachedPets.length} ตัว`;

  if (filtered.length === 0) {
    empty.hidden = false;
    return;
  }
  empty.hidden = true;

  filtered.forEach((pet) => {
    const card = document.createElement('article');
    card.className = 'pet-card';

    const top = document.createElement('div');
    top.className = 'pet-card-top';

    const nameEl = document.createElement('h2');
    nameEl.className = 'pet-card-name';
    nameEl.textContent = String(pet.name);

    const badge = document.createElement('span');
    badge.className = `pet-species-tag ${pet.species === 'dog' ? 'tag-dog' : 'tag-cat'}`;
    badge.textContent = pet.species === 'dog' ? 'สุนัข' : 'แมว';

    top.appendChild(nameEl);
    top.appendChild(badge);

    const tags = document.createElement('div');
    tags.className = 'pet-card-tags';
    const tagList = [
      `${pet.weight} kg`,
      AGE_LABELS[pet.age_stage] || pet.age_stage,
      ACT_LABELS[pet.activity_level] || pet.activity_level,
      `${FOOD_LABELS[pet.food_type] || pet.food_type} (${pet.calories_per_100g} kcal/100g)`,
      `${pet.meals_per_day} มื้อ`,
    ];
    if (parseInt(pet.is_neutered, 10) === 1) tagList.push('ทำหมันแล้ว');
    tagList.forEach((txt) => {
      const span = document.createElement('span');
      span.className = 'meta-pill';
      span.textContent = txt;
      tags.appendChild(span);
    });

    const metrics = document.createElement('div');
    metrics.className = 'pet-card-metrics';
    const metricItems = pet.plan
      ? [
          [`${Math.round(pet.plan.dailyGrams)} ก.`, 'อาหาร/วัน'],
          [`${Math.round(pet.plan.water)} มล.`, 'น้ำดื่ม/วัน'],
          [`${Math.round(pet.plan.der)}`, 'DER (kcal)'],
        ]
      : [
          ['-', 'อาหาร/วัน'],
          ['-', 'น้ำดื่ม/วัน'],
          ['-', 'DER (kcal)'],
        ];
    metricItems.forEach(([val, lbl]) => {
      const box = document.createElement('div');
      const v = document.createElement('div');
      v.className = 'pet-metric-val';
      v.textContent = val;
      const l = document.createElement('div');
      l.className = 'pet-metric-lbl';
      l.textContent = lbl;
      box.appendChild(v);
      box.appendChild(l);
      metrics.appendChild(box);
    });

    const actions = document.createElement('div');
    actions.className = 'pet-card-actions';

    const editLink = document.createElement('a');
    editLink.className = 'btn btn-secondary';
    editLink.href = `index.php?pet_id=${encodeURIComponent(String(pet.id))}`;
    editLink.textContent = 'แก้ไขแผน';

    const delBtn = document.createElement('button');
    delBtn.type = 'button';
    delBtn.className = 'btn btn-danger-outline';
    delBtn.textContent = 'ลบ';
    delBtn.addEventListener('click', () => requestDeletePet(pet));

    actions.appendChild(editLink);
    actions.appendChild(delBtn);

    card.appendChild(top);
    card.appendChild(tags);
    card.appendChild(metrics);
    card.appendChild(actions);
    grid.appendChild(card);
  });
}

function requestDeletePet(pet) {
  pendingDeletePetId = Number(pet.id);
  const msg = document.getElementById('delete-modal-message');
  if (msg) msg.textContent = `ต้องการลบแผนของ "${pet.name}" ใช่หรือไม่?`;
  const modal = document.getElementById('delete-confirm-modal');
  if (modal) modal.style.display = 'flex';
}

async function confirmDeletePet() {
  if (!pendingDeletePetId) return;
  const idToDelete = pendingDeletePetId;
  pendingDeletePetId = null;

  const modal = document.getElementById('delete-confirm-modal');
  if (modal) modal.style.display = 'none';

  const fd = new FormData();
  fd.append('pet_id', String(idToDelete));

  try {
    const { res, data } = await apiFetch('delete_pet', { method: 'POST', body: fd });
    if (res.ok && data.success) {
      showToast(data.message || 'ลบข้อมูลเรียบร้อยแล้ว', 'success');
      await loadPetsList();
    } else {
      showToast(data.message || 'ลบข้อมูลไม่สำเร็จ', 'error');
    }
  } catch (err) {
    showToast('เกิดข้อผิดพลาดในการลบข้อมูล', 'error');
  }
}

/* ==================================================
   AUTH PAGE (auth.php)
   ================================================== */
function initAuthPage() {
  const tabs = document.querySelectorAll('[data-auth-tab]');
  const panels = document.querySelectorAll('[data-auth-panel]');

  tabs.forEach((tab) => {
    tab.addEventListener('click', () => {
      const target = tab.dataset.authTab;
      tabs.forEach((t) => {
        const active = t.dataset.authTab === target;
        t.classList.toggle('is-active', active);
        t.setAttribute('aria-selected', String(active));
      });
      panels.forEach((p) => {
        p.hidden = p.dataset.authPanel !== target;
      });
    });
  });

  document.getElementById('login-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    setInlineAlert('login-error', '');
    const fd = new FormData();
    fd.append('email', document.getElementById('login-email').value.trim());
    fd.append('password', document.getElementById('login-password').value);

    try {
      const { res, data } = await apiFetch('login', { method: 'POST', body: fd });
      if (res.ok && data.success) {
        window.location.href = 'pets.php';
      } else {
        setInlineAlert('login-error', data.message || 'อีเมลหรือรหัสผ่านไม่ถูกต้อง');
      }
    } catch (err) {
      setInlineAlert('login-error', 'ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้');
    }
  });

  document.getElementById('register-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    setInlineAlert('register-error', '');
    const fd = new FormData();
    fd.append('fullname', document.getElementById('reg-name').value.trim());
    fd.append('email', document.getElementById('reg-email').value.trim());
    fd.append('password', document.getElementById('reg-password').value);

    try {
      const { res, data } = await apiFetch('register', { method: 'POST', body: fd });
      if (res.ok && data.success) {
        window.location.href = 'pets.php';
      } else {
        setInlineAlert('register-error', data.message || 'สมัครสมาชิกไม่สำเร็จ');
      }
    } catch (err) {
      setInlineAlert('register-error', 'ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้');
    }
  });
}
