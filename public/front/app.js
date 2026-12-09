'use strict';

/* =====================================================================
   Configuration
   - Servi depuis Laravel (http://localhost:8000/front/index.html) : /api
   - Servi ailleurs (Live Server, etc.) : http://localhost:8000/api
   ===================================================================== */
const API =
  localStorage.getItem('eventhub_api') ||
  (location.port === '8000' ? '/api' : 'http://localhost:8000/api');

const ROUTES = {
  login: '/login',
  register: '/register',
  logout: '/logout',
  me: '/me',
  events: '/event',
  categories: '/categorie',
  registration: (eventId) => `/event/${eventId}/registration`,
};

/* =====================================================================
   Utilitaires
   ===================================================================== */
const $ = (sel, root = document) => root.querySelector(sel);
const app = $('#app');
const modal = $('#modal');

const esc = (s) =>
  String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

// Accepte un tableau, ou un objet { data: [...] } / { categories: [...] }
function asList(r) {
  if (Array.isArray(r)) return r;
  if (r && typeof r === 'object') {
    for (const k of ['data', 'categories', 'categorie']) if (Array.isArray(r[k])) return r[k];
    return Object.values(r).find(Array.isArray) || [];
  }
  return [];
}

// Laravel renvoie les dates en UTC ("...Z") : on affiche l'heure telle qu'elle a été saisie.
const tzOf = (v) => (typeof v === 'string' && v.endsWith('Z') ? 'UTC' : undefined);
const fmt = (v, opts) => (v ? new Date(v).toLocaleString('fr-FR', { ...opts, timeZone: tzOf(v) }) : '—');
const wall = (v) => (typeof v === 'string' && v.endsWith('Z') ? new Date(v.slice(0, 19)) : new Date(v));
const LONG = { dateStyle: 'long', timeStyle: 'short' };

let toastTimer;
function toast(message, isError = false) {
  const el = $('#toast');
  el.textContent = message;
  el.className = 'show' + (isError ? ' error' : '');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => (el.className = ''), 3800);
}

/* =====================================================================
   Session et appels API
   ===================================================================== */
const state = {
  token: localStorage.getItem('eventhub_token'),
  user: JSON.parse(localStorage.getItem('eventhub_user') || 'null'),
  events: [],
  meta: null,
  page: 1,
  q: '',
  cat: '',
  categories: [],
  registered: JSON.parse(localStorage.getItem('eventhub_registered_' + (JSON.parse(localStorage.getItem('eventhub_user') || 'null')?.id || 'guest')) || '[]'),
};

function setSession(token, user) {
  state.token = token;
  state.user = user;
  localStorage.setItem('eventhub_token', token);
  localStorage.setItem('eventhub_user', JSON.stringify(user));
  state.registered = JSON.parse(localStorage.getItem('eventhub_registered_' + user.id) || '[]');
}
function clearSession() {
  state.token = null;
  state.user = null;
  localStorage.removeItem('eventhub_token');
  localStorage.removeItem('eventhub_user');
}

class ApiError extends Error {
  constructor(status, data) {
    super(data?.message || `Erreur ${status}`);
    this.status = status;
    this.errors = data?.errors || null;
  }
}

async function api(path, { method = 'GET', body } = {}) {
  const headers = { Accept: 'application/json' };
  if (body) headers['Content-Type'] = 'application/json';
  if (state.token) headers.Authorization = `Bearer ${state.token}`;

  let res;
  try {
    res = await fetch(API + path, { method, headers, body: body ? JSON.stringify(body) : undefined });
  } catch {
    throw new ApiError(0, { message: `Impossible de joindre l'API (${API}). Lance « php artisan serve » puis recharge la page.` });
  }
  const raw = res.status === 204 ? '' : await res.text();
  let data = null;
  if (raw) {
    try {
      data = JSON.parse(raw);
    } catch {
      // PHP peut afficher des avertissements avant le JSON : on cherche le début du JSON
      const i = raw.search(/[{[]/);
      try { data = i >= 0 ? JSON.parse(raw.slice(i)) : null; } catch { data = null; }
      if (data === null && res.ok) {
        throw new ApiError(res.status, {
          message: `Réponse inattendue de l'API (${res.status}) : ${raw.slice(0, 160).replace(/\s+/g, ' ')}`,
        });
      }
    }
  }
  if (!res.ok) {
    if (res.status === 401 && state.token) {
      clearSession();
      renderNav();
    }
    throw new ApiError(res.status, data || {});
  }
  return data;
}

/* =====================================================================
   Navigation
   ===================================================================== */
function renderNav() {
  const route = location.hash.slice(1) || '/';
  const link = (href, label) => `<a href="#${href}" ${route === href ? 'aria-current="page"' : ''}>${label}</a>`;

  let html = '';
  if (state.token) {
    html += link('/', 'Évènements') + link('/create', 'Créer un évènement') + link('/categories', 'Catégories');
    html += `<span class="who">${esc(state.user?.prenom || '')} ${esc(state.user?.nom || '')}</span>`;
    html += `<button type="button" data-action="logout">Se déconnecter</button>`;
  } else {
    html += link('/login', 'Se connecter') + link('/register', 'Créer un compte');
  }
  $('#nav').innerHTML = html;
}

const routes = {
  '/': viewEvents,
  '/login': viewLogin,
  '/register': viewRegister,
  '/create': viewCreate,
  '/categories': viewCategories,
};

async function router() {
  const path = location.hash.slice(1) || '/';
  if (path === '/create' && !state.token) return (location.hash = '#/login');
  renderNav();
  await (routes[path] || viewEvents)();
  app.focus();
}
window.addEventListener('hashchange', router);

/* =====================================================================
   Formulaires
   ===================================================================== */
function field(name, label, type = 'text', attrs = '') {
  return `<div class="field">
    <label for="f-${name}">${label}</label>
    <input id="f-${name}" name="${name}" type="${type}" ${attrs}>
    <div class="err" data-err="${name}"></div>
  </div>`;
}

function showFormErrors(form, err) {
  form.querySelectorAll('[data-err]').forEach((el) => (el.textContent = ''));
  form.querySelector(':scope > .alert')?.remove();
  if (err.errors) {
    for (const [name, msgs] of Object.entries(err.errors)) {
      const el = form.querySelector(`[data-err="${name}"]`);
      if (el) el.textContent = msgs[0];
    }
  }
  const box = document.createElement('div');
  box.className = 'alert error full';
  box.setAttribute('role', 'alert');
  if (err.errors) {
    const labels = {
      nom: 'Nom', description: 'Description', lieu: 'Lieu', categorie_id: 'Catégorie',
      debut_inscription: 'Début des inscriptions', fin_inscription: 'Fin des inscriptions',
      debut_evenement: "Début de l'évènement", fin_evenement: "Fin de l'évènement",
      nombre_place: 'Nombre de places', email: 'E-mail', password: 'Mot de passe', prenom: 'Prénom',
    };
    box.innerHTML = '<strong>Corrige les champs suivants :</strong><ul style="margin:6px 0 0;padding-left:20px">' +
      Object.entries(err.errors).map(([k, m]) => `<li>${esc(labels[k] || k)} : ${esc(m[0])}</li>`).join('') + '</ul>';
  } else {
    box.textContent = err.message;
  }
  form.prepend(box);
  box.scrollIntoView({ block: 'center', behavior: 'smooth' });
}

async function submitForm(form, action) {
  const btn = form.querySelector('button[type="submit"]');
  btn.disabled = true;
  try {
    await action(Object.fromEntries(new FormData(form)));
  } catch (err) {
    if (!(err instanceof ApiError)) throw err;
    showFormErrors(form, err);
  } finally {
    btn.disabled = false;
  }
}

/* =====================================================================
   Connexion et inscription
   ===================================================================== */
function viewLogin() {
  app.innerHTML = `
    <div class="narrow panel">
      <h1>Se connecter</h1>
      <form id="login" novalidate style="margin-top:20px">
        ${field('email', 'Adresse e-mail', 'email', 'autocomplete="email" required')}
        ${field('password', 'Mot de passe', 'password', 'autocomplete="current-password" required')}
        <button class="btn" type="submit">Se connecter</button>
      </form>
      <p class="hint" style="margin-top:16px">Pas de compte ? <a href="#/register">Créer un compte</a></p>
    </div>`;
  $('#login').addEventListener('submit', (e) => {
    e.preventDefault();
    submitForm(e.target, async (data) => {
      const res = await api(ROUTES.login, { method: 'POST', body: data });
      if (!res?.token) throw new ApiError(0, { message: "L'API n'a pas renvoyé de token. Vérifie l'URL de l'API et la réponse de /api/login." });
      setSession(res.token, res.user);
      toast('Connexion réussie');
      location.hash = '#/';
    });
  });
}

function viewRegister() {
  app.innerHTML = `
    <div class="narrow panel">
      <h1>Créer un compte</h1>
      <form id="register" novalidate style="margin-top:20px">
        ${field('nom', 'Nom', 'text', 'autocomplete="family-name" required')}
        ${field('prenom', 'Prénom', 'text', 'autocomplete="given-name" required')}
        ${field('email', 'Adresse e-mail', 'email', 'autocomplete="email" required')}
        ${field('password', 'Mot de passe (8 caractères minimum)', 'password', 'autocomplete="new-password" required')}
        ${field('password_confirmation', 'Confirmer le mot de passe', 'password', 'autocomplete="new-password" required')}
        <button class="btn" type="submit">Créer mon compte</button>
      </form>
      <p class="hint" style="margin-top:16px">Déjà inscrit ? <a href="#/login">Se connecter</a></p>
    </div>`;
  $('#register').addEventListener('submit', (e) => {
    e.preventDefault();
    submitForm(e.target, async (data) => {
      const res = await api(ROUTES.register, { method: 'POST', body: data });
      if (!res?.token) throw new ApiError(0, { message: "L'API n'a pas renvoyé de token. Vérifie l'URL de l'API et la réponse de /api/register." });
      setSession(res.token, res.user);
      toast('Compte créé, bienvenue !');
      location.hash = '#/';
    });
  });
}

/* =====================================================================
   Liste des évènements (réservée aux utilisateurs connectés par l'API)
   ===================================================================== */
function registrationStatus(e) {
  const now = new Date();
  if (e.debut_inscription && now < wall(e.debut_inscription)) return { cls: 'soon', label: 'Inscriptions à venir' };
  if (e.fin_inscription && now > wall(e.fin_inscription)) return { cls: 'closed', label: 'Inscriptions closes' };
  return { cls: 'open', label: 'Inscriptions ouvertes' };
}

const categoryName = (e) => e.categorie?.nom || state.categories.find((c) => c.id === e.categorie_id)?.nom || '';

// L'API peut fournir is_registered (état réel en base).
// En attendant ce champ, on conserve les inscriptions effectuées depuis ce navigateur.
function isRegistered(event) {
  if (typeof event.is_registered === 'boolean') return event.is_registered;
  return state.registered.includes(Number(event.id));
}

function saveRegistrationState(eventId, registered) {
  const id = Number(eventId);
  state.registered = registered
    ? [...new Set([...state.registered, id])]
    : state.registered.filter((x) => x !== id);

  if (state.user?.id) {
    localStorage.setItem('eventhub_registered_' + state.user.id, JSON.stringify(state.registered));
  }

  const event = state.events.find((item) => Number(item.id) === id);
  if (event) event.is_registered = registered;
}


function ticket(e) {
  const st = registrationStatus(e);
  const cat = categoryName(e);
  return `
    <button class="ticket" type="button" data-action="open" data-id="${e.id}">
      <div class="stub">
        <span class="day">${fmt(e.debut_evenement, { day: 'numeric' })}</span>
        <span class="month">${fmt(e.debut_evenement, { month: 'short' })}</span>
        <span class="year">${fmt(e.debut_evenement, { year: 'numeric' })}</span>
      </div>
      <div class="ticket-body">
        <h3>${esc(e.nom)}</h3>
        <div class="ticket-meta">${esc(e.lieu)} · ${fmt(e.debut_evenement, { hour: '2-digit', minute: '2-digit' })}</div>
        <div class="ticket-foot">
          <span class="badge ${st.cls}">${st.label}</span>
          ${cat ? `<span class="badge cat">${esc(cat)}</span>` : ''}
        </div>
      </div>
    </button>`;
}

function drawGrid() {
  const q = state.q.toLowerCase();
  const list = state.events.filter(
    (e) =>
      (!q || `${e.nom} ${e.lieu} ${e.description}`.toLowerCase().includes(q)) &&
      (!state.cat || String(e.categorie_id) === state.cat),
  );
  $('#grid').innerHTML = list.length
    ? list.map(ticket).join('')
    : `<div class="empty" style="grid-column:1/-1">${
        state.events.length ? 'Aucun évènement ne correspond à ta recherche.' : 'Aucun évènement pour le moment. Crée le premier !'
      }</div>`;
}

function drawPager() {
  const m = state.meta;
  const el = $('#pager');
  if (!m || m.last_page <= 1) return (el.innerHTML = '');
  el.innerHTML = `
    <button class="btn ghost small" type="button" data-action="page" data-page="${m.current_page - 1}" ${m.current_page <= 1 ? 'disabled' : ''}>Précédent</button>
    <span class="hint">Page ${m.current_page} sur ${m.last_page}</span>
    <button class="btn ghost small" type="button" data-action="page" data-page="${m.current_page + 1}" ${m.current_page >= m.last_page ? 'disabled' : ''}>Suivant</button>`;
}

async function loadEvents(page = state.page) {
  const [ev, cat] = await Promise.all([
    api(`${ROUTES.events}?page=${page}`),
    state.categories.length ? state.categories : api(ROUTES.categories).catch(() => []),
  ]);
  state.events = asList(ev);
  state.meta = ev?.meta || null;
  state.page = state.meta?.current_page || page;
  state.categories = asList(cat);
}

async function viewEvents() {
  if (!state.token) {
    app.innerHTML = `
      <div class="narrow panel" style="text-align:center">
        <h1>Trouve ton prochain évènement</h1>
        <p class="hint" style="margin:12px 0 20px">Connecte-toi pour voir les évènements et t'y inscrire.</p>
        <a class="btn" href="#/login">Se connecter</a>
        <a class="btn ghost" href="#/register">Créer un compte</a>
      </div>`;
    return;
  }

  app.innerHTML = `<div class="page-head"><div><h1>Évènements</h1><p>Chargement…</p></div></div>`;
  try {
    await loadEvents();
  } catch (err) {
    if (err.status === 401) return router();
    app.innerHTML = `<div class="alert error">${esc(err.message)}</div>`;
    return;
  }

  const total = state.meta?.total ?? state.events.length;
  const hasCat = state.events.some((e) => e.categorie_id != null);
  app.innerHTML = `
    <div class="page-head">
      <div>
        <h1>Évènements</h1>
        <p>${total} évènement${total > 1 ? 's' : ''} au programme</p>
      </div>
      <a class="btn sun" href="#/create">Créer un évènement</a>
    </div>
    <div class="filters">
      <input id="q" type="search" placeholder="Rechercher par nom, lieu ou description" aria-label="Rechercher" value="${esc(state.q)}">
      ${hasCat ? `<select id="cat" aria-label="Filtrer par catégorie">
        <option value="">Toutes les catégories</option>
        ${state.categories.map((c) => `<option value="${c.id}" ${String(c.id) === state.cat ? 'selected' : ''}>${esc(c.nom)}</option>`).join('')}
      </select>` : ''}
    </div>
    <div class="grid" id="grid"></div>
    <div class="pager" id="pager"></div>`;
  $('#q').addEventListener('input', (e) => { state.q = e.target.value; drawGrid(); });
  $('#cat')?.addEventListener('change', (e) => { state.cat = e.target.value; drawGrid(); });
  drawGrid();
  drawPager();
}

/* =====================================================================
   Détail + inscription à un évènement
   ===================================================================== */
function openEvent(id) {
  const e = state.events.find((x) => String(x.id) === String(id));
  if (!e) return;
  const st = registrationStatus(e);
  const cat = categoryName(e);
  const taken = e.participants_count;
  const orga = e.organizer ? `${e.organizer.prenom ?? ''} ${e.organizer.nom ?? ''}`.trim() : '';
  modal.innerHTML = `
    <div class="modal-inner">
      <span class="badge ${st.cls}">${st.label}</span>
      ${cat ? `<span class="badge cat">${esc(cat)}</span>` : ''}
      <h2 id="modal-title">${esc(e.nom)}</h2>
      <p>${esc(e.description)}</p>
      <dl class="facts">
        <dt>Lieu</dt><dd>${esc(e.lieu)}</dd>
        <dt>Début</dt><dd>${fmt(e.debut_evenement, LONG)}</dd>
        <dt>Fin</dt><dd>${fmt(e.fin_evenement, LONG)}</dd>
        <dt>Inscriptions</dt><dd>du ${fmt(e.debut_inscription, { dateStyle: 'long' })} au ${fmt(e.fin_inscription, { dateStyle: 'long' })}</dd>
        <dt>Places</dt><dd>${taken != null ? `${taken} inscrit${taken > 1 ? 's' : ''} sur ${e.nombre_place}` : e.nombre_place}</dd>
        ${orga ? `<dt>Organisateur</dt><dd>${esc(orga)}</dd>` : ''}
      </dl>
      <div id="modal-msg" role="alert"></div>
      <div class="modal-actions">
        ${Number(e.organizer?.id) === Number(state.user?.id) ? `<button class="btn ghost" type="button" data-action="edit" data-id="${e.id}">Modifier</button><button class="btn danger" type="button" data-action="delete" data-id="${e.id}">Supprimer</button>` : ''}
        <button class="btn ghost" type="button" data-action="close">Fermer</button>
        ${Number(e.organizer?.id) !== Number(state.user?.id) ? (isRegistered(e) ? `<button class="btn danger" type="button" data-action="unregister" data-id="${e.id}">Se désinscrire</button>` : `<button class="btn" type="button" data-action="register" data-id="${e.id}">S'inscrire</button>`) : ''}
      </div>
    </div>`;
  modal.showModal();
}

async function registerToEvent(id, btn) {
  btn.disabled = true;
  try {
    const res = await api(ROUTES.registration(id), { method: 'POST' });
    toast(res?.message || 'Inscription enregistrée');
    saveRegistrationState(id, true);
    modal.close();
    await loadEvents().catch(() => {});
    if ($('#grid')) { drawGrid(); drawPager(); }
  } catch (err) {
    const box = $('#modal-msg');
    if (box) box.innerHTML = `<div class="alert error">${esc(err.message)}</div>`;
    else toast(err.message, true);
  } finally {
    btn.disabled = false;
  }
}

/* =====================================================================
   Création d'un évènement
   ===================================================================== */
async function viewCreate() {
  if (!state.categories.length) state.categories = asList(await api(ROUTES.categories).catch(() => []));
  app.innerHTML = `
    <div class="page-head"><div><h1>Créer un évènement</h1></div></div>
    <div class="panel">
      <form id="create" class="form-grid" novalidate>
        <div class="full">${field('nom', 'Nom', 'text', 'required')}</div>
        <div class="full field">
          <label for="f-description">Description</label>
          <textarea id="f-description" name="description" required></textarea>
          <div class="err" data-err="description"></div>
        </div>
        ${field('lieu', 'Lieu', 'text', 'required')}
        <div class="field">
          <label for="f-categorie_id">Catégorie</label>
          <select id="f-categorie_id" name="categorie_id" required>
            <option value="">Choisir…</option>
            ${state.categories.map((c) => `<option value="${c.id}">${esc(c.nom)}</option>`).join('')}
          </select>
          <div class="err" data-err="categorie_id"></div>
        </div>
        ${field('debut_inscription', 'Début des inscriptions', 'datetime-local', 'required max="9999-12-31T23:59"')}
        ${field('fin_inscription', 'Fin des inscriptions', 'datetime-local', 'required max="9999-12-31T23:59"')}
        ${field('debut_evenement', "Début de l'évènement", 'datetime-local', 'required max="9999-12-31T23:59"')}
        ${field('fin_evenement', "Fin de l'évènement", 'datetime-local', 'required max="9999-12-31T23:59"')}
        ${field('nombre_place', 'Nombre de places', 'number', 'min="1" required')}
        <div class="full"><button class="btn" type="submit">Publier l'évènement</button></div>
      </form>
    </div>`;
  $('#create').addEventListener('submit', (e) => {
    e.preventDefault();
    submitForm(e.target, async (data) => {
      const errors = {};
      for (const k of ['debut_inscription', 'fin_inscription', 'debut_evenement', 'fin_evenement']) {
        const m = /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})/.exec(data[k] || '');
        if (m) data[k] = `${m[1]}-${m[2]}-${m[3]} ${m[4]}:${m[5]}:00`;
        else if (data[k]) errors[k] = ['Date invalide : vérifie que l\'année a 4 chiffres.'];
      }
      if (Object.keys(errors).length) throw new ApiError(422, { errors });
      data.organizer_id = state.user?.id;
      data.nombre_place = data.nombre_place === '' ? null : Number(data.nombre_place);
      data.categorie_id = data.categorie_id === '' ? null : Number(data.categorie_id);
      await api(ROUTES.events, { method: 'POST', body: data });
      toast('Évènement publié');
      state.page = 1;
      location.hash = '#/';
    });
  });
}


/* =====================================================================
   Modification / suppression / désinscription
   ===================================================================== */
function dateInput(v) {
  if (!v) return '';
  const d = new Date(v);
  const pad = n => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
}
function viewEdit(id) {
  const e = state.events.find(x => Number(x.id) === Number(id));
  if (!e) return;
  modal.close();
  app.innerHTML = `
    <div class="page-head"><div><h1>Modifier l'évènement</h1><p>Mets à jour les informations de ton événement.</p></div></div>
    <div class="panel"><form id="edit" class="form-grid" novalidate>
      <div class="full">${field('nom','Nom','text','required')}</div>
      <div class="full field"><label for="f-description">Description</label><textarea id="f-description" name="description" required></textarea><div class="err" data-err="description"></div></div>
      ${field('lieu','Lieu','text','required')}
      <div class="field"><label for="f-categorie_id">Catégorie</label><select id="f-categorie_id" name="categorie_id" required><option value="">Choisir…</option>${state.categories.map(c=>`<option value="${c.id}">${esc(c.nom)}</option>`).join('')}</select><div class="err" data-err="categorie_id"></div></div>
      ${field('debut_inscription','Début des inscriptions','datetime-local','required')}
      ${field('fin_inscription','Fin des inscriptions','datetime-local','required')}
      ${field('debut_evenement',"Début de l'évènement",'datetime-local','required')}
      ${field('fin_evenement',"Fin de l'évènement",'datetime-local','required')}
      ${field('nombre_place','Nombre de places','number',`min="${Math.max(1, Number(e.participants_count)||1)}" required`)}
      <div class="full modal-actions"><a class="btn ghost" href="#/">Annuler</a><button class="btn" type="submit">Enregistrer les modifications</button></div>
    </form></div>`;
  const form = $('#edit');
  for (const [k,v] of Object.entries({nom:e.nom,description:e.description,lieu:e.lieu,categorie_id:e.categorie_id,debut_inscription:dateInput(e.debut_inscription),fin_inscription:dateInput(e.fin_inscription),debut_evenement:dateInput(e.debut_evenement),fin_evenement:dateInput(e.fin_evenement),nombre_place:e.nombre_place})) {
    const input = form.elements[k]; if (input) input.value = v ?? '';
  }
  form.addEventListener('submit', ev => {
    ev.preventDefault();
    submitForm(form, async data => {
      for (const k of ['debut_inscription','fin_inscription','debut_evenement','fin_evenement']) data[k] = data[k].replace('T',' ') + ':00';
      data.nombre_place = Number(data.nombre_place); data.categorie_id = Number(data.categorie_id);
      await api(`${ROUTES.events}/${id}`, {method:'PUT',body:data});
      toast('Évènement modifié');
      await loadEvents(); location.hash = '#/';
    });
  });
}
async function unregisterFromEvent(id, btn) {
  btn.disabled = true;
  try {
    const res = await api(ROUTES.registration(id), {method:'DELETE'});
    saveRegistrationState(id, false);
    toast(res?.message || 'Inscription annulée');
    modal.close(); await loadEvents().catch(()=>{});
    if ($('#grid')) drawGrid();
  } catch(err) {
    $('#modal-msg') && ($('#modal-msg').innerHTML = `<div class="alert error">${esc(err.message)}</div>`);
  } finally { btn.disabled = false; }
}
async function deleteEvent(id) {
  if (!confirm('Supprimer définitivement cet événement ?')) return;
  try {
    await api(`${ROUTES.events}/${id}`, {method:'DELETE'});
    toast('Évènement supprimé'); modal.close(); await loadEvents(); drawGrid(); drawPager();
  } catch(err) { toast(err.message, true); }
}

/* =====================================================================
   Gestion des catégories (API : réservée aux administrateurs)
   ===================================================================== */
async function viewCategories() {
  app.innerHTML = '<div class="page-head"><div><h1>Catégories</h1><p>Chargement…</p></div></div>';
  try { state.categories = asList(await api(ROUTES.categories)); }
  catch(err) { app.innerHTML = `<div class="alert error">${esc(err.message)}</div>`; return; }
  app.innerHTML = `<div class="page-head"><div><h1>Catégories</h1><p>Organise les événements par thématique.</p></div></div>
    <section class="panel"><form id="cat-create" class="inline-form"><input name="nom" maxlength="255" placeholder="Nom de la nouvelle catégorie" required><button class="btn" type="submit">Ajouter</button></form>
    <p class="hint">La création, la modification et la suppression sont réservées aux administrateurs. L'API vérifie les autorisations.</p>
    <ul class="cat-list">${state.categories.map(c=>`<li><span class="cat-name">${esc(c.nom)}</span><button class="btn ghost small" data-action="cat-edit" data-id="${c.id}">Renommer</button><button class="btn danger small" data-action="cat-delete" data-id="${c.id}">Supprimer</button></li>`).join('') || '<li class="hint">Aucune catégorie pour le moment.</li>'}</ul></section>`;
  $('#cat-create').addEventListener('submit', async ev => {
    ev.preventDefault(); const btn=ev.target.querySelector('button'); btn.disabled=true;
    try { await api(ROUTES.categories,{method:'POST',body:{nom:ev.target.nom.value.trim()}}); toast('Catégorie créée'); viewCategories(); }
    catch(err) { toast(err.message,true); } finally { btn.disabled=false; }
  });
}
async function editCategory(id) {
  const c=state.categories.find(x=>Number(x.id)===Number(id)); if(!c)return;
  const nom=prompt('Nouveau nom de catégorie :',c.nom); if(nom===null)return;
  if(!nom.trim())return toast('Le nom ne peut pas être vide',true);
  try { await api(`${ROUTES.categories}/${id}`,{method:'PUT',body:{nom:nom.trim()}}); toast('Catégorie modifiée'); await viewCategories(); }
  catch(err){toast(err.message,true);}
}
async function deleteCategory(id) {
  const c=state.categories.find(x=>Number(x.id)===Number(id)); if(!c)return;
  if(!confirm(`Supprimer la catégorie « ${c.nom} » ?`))return;
  try { await api(`${ROUTES.categories}/${id}`,{method:'DELETE'}); toast('Catégorie supprimée'); await viewCategories(); }
  catch(err){toast(err.message,true);}
}

/* =====================================================================
   Actions (clics)
   ===================================================================== */
document.addEventListener('click', async (e) => {
  const el = e.target.closest('[data-action]');
  if (!el) return;
  const { action, id, page } = el.dataset;

  if (action === 'open') openEvent(id);
  if (action === 'close') modal.close();
  if (action === 'register') registerToEvent(id, el);
  if (action === 'unregister') unregisterFromEvent(id, el);
  if (action === 'edit') viewEdit(id);
  if (action === 'delete') deleteEvent(id);
  if (action === 'cat-edit') editCategory(id);
  if (action === 'cat-delete') deleteCategory(id);
  if (action === 'page') {
    state.page = Number(page);
    viewEvents();
  }
  if (action === 'logout') {
    try { await api(ROUTES.logout, { method: 'POST' }); } catch { /* token déjà invalide */ }
    clearSession();
    state.events = [];
    toast('Déconnecté');
    location.hash = '#/';
    router();
  }
});
modal.addEventListener('click', (e) => { if (e.target === modal) modal.close(); });

/* =====================================================================
   Démarrage : on vérifie que le token enregistré est encore valide
   ===================================================================== */
(async function init() {
  if (state.token) {
    try {
      const res = await api(ROUTES.me);
      setSession(state.token, res.user);
    } catch { /* api() a déjà nettoyé la session si le token est invalide */ }
  }
  router();
})();