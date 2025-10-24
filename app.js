// app.js - cleaned and consistent frontend logic

const showPage = (pageId) => {
  document.querySelectorAll('.page').forEach(p => p.classList.add('hidden'));
  const el = document.getElementById(pageId);
  if (el) el.classList.remove('hidden');
  // Hide Home button on student page to keep UI focused
  const homeBtn = document.getElementById('homeBtn');
  if (homeBtn) {
    if (pageId === 'studentAppointments') homeBtn.style.display = 'none';
    else homeBtn.style.display = 'inline-block';
  }
  // remember current page so refresh keeps it
  try { sessionStorage.setItem('currentPage', pageId); } catch (e) { /* ignore */ }
  // update URL hash so refresh / sharing keeps the page
  try {
    const hash = '#' + pageId;
    if (location.hash !== hash) {
      // use replace to avoid polluting history
      history.replaceState(null, '', hash);
    }
  } catch (e) { /* ignore */ }
};

const getFormData = (form) => Object.fromEntries(new FormData(form).entries());

const notify = (msg, timeout = 3000) => {
  const t = document.getElementById('toast');
  if (!t) { alert(msg); return; }
  t.textContent = msg;
  t.classList.remove('hidden');
  clearTimeout(t._timer);
  t._timer = setTimeout(() => t.classList.add('hidden'), timeout);
};

const showLoading = (show = true) => {
  const o = document.getElementById('loadingOverlay');
  if (!o) return;
  if (show) o.classList.remove('hidden'); else o.classList.add('hidden');
};

let currentUser = null; // in-memory current user
let csrfToken = null; // in-memory CSRF token issued by server for the session
let lastPageBeforeModal = null;

// logout: call server, clear in-memory session state
const logout = async () => {
  try {
    const headers = csrfToken ? { 'X-CSRF-Token': csrfToken } : {};
    await fetch('api/logout.php', { method: 'POST', headers });
  } catch (e) { /* ignore */ }
  currentUser = null;
  csrfToken = null;
  // update header/UI immediately without requiring a page refresh
  updateHeaderForUser(null);
  // clear any teacher-specific UI that may be visible
  const teacherList = document.getElementById('teacherAppointmentsList');
  if (teacherList) teacherList.innerHTML = '';
  notify('Logged out');
  goHome();
};

const updateHeaderForUser = (user) => {
  const userName = document.getElementById('userName');
  const logoutBtn = document.getElementById('logoutBtn');
  const loginBtn = document.getElementById('loginBtn');
  const registerBtn = document.getElementById('registerBtn');
  const aboutBtn = document.getElementById('aboutBtn');
  const homeBtn = document.getElementById('homeBtn');
  // avatar area and nav buttons
  if (user) {
    if (userName) userName.textContent = user.name + ' (' + user.user_type + ')';
    // show Edit Profile button
    const editBtn = document.getElementById('editProfileBtn'); if (editBtn) editBtn.style.display = 'inline-block';
    if (logoutBtn) logoutBtn.style.display = 'inline-block';
    if (loginBtn) loginBtn.style.display = 'none';
    if (registerBtn) registerBtn.style.display = 'none';
    if (aboutBtn) aboutBtn.style.display = 'none';
    // hide Home button for teachers to match UX
    if (homeBtn) homeBtn.style.display = (user.user_type === 'teacher') ? 'none' : 'inline-block';
  } else {
    if (userName) userName.textContent = '';
    if (logoutBtn) logoutBtn.style.display = 'none';
    if (loginBtn) loginBtn.style.display = 'inline-block';
    if (registerBtn) registerBtn.style.display = 'inline-block';
    if (aboutBtn) aboutBtn.style.display = 'inline-block';
    if (homeBtn) homeBtn.style.display = 'inline-block';
    const editBtn = document.getElementById('editProfileBtn'); if (editBtn) editBtn.style.display = 'none';
  }

  // populate header user profile (top-left) for students
  const headerProfile = document.getElementById('headerUserProfile');
  if (headerProfile) {
    headerProfile.textContent = '';
    if (user && user.user_type === 'student') {
      headerProfile.style.display = 'flex';
      headerProfile.style.alignItems = 'center';
      // avatar
      const img = document.createElement('img'); img.className = 'header-avatar';
      if (user.avatar) img.src = `data/avatars/${encodeURIComponent(user.avatar)}`; else img.style.background = '#333';
      img.alt = user.name || '';
      // name next to avatar
      const name = document.createElement('div'); name.className = 'header-username'; name.textContent = user.name || ''; name.style.color = 'white'; name.style.fontWeight = '700';
      headerProfile.appendChild(img);
      headerProfile.appendChild(name);
    } else {
      headerProfile.style.display = 'none';
    }
  }
};

const openProfileEditor = () => {
  // simple behavior: navigate to student page where profile is shown; in future this can open a dedicated editor
  if (!currentUser) return notify('Login to edit profile');
  // open modal and populate with current user
  const modal = document.getElementById('profileEditModal'); if (!modal) return;
  const form = document.getElementById('profileEditForm');
  if (form.email) form.email.value = currentUser.email || '';
  if (form.department) form.department.value = currentUser.department || '';
  if (form.university) form.university.value = currentUser.university || '';
  if (form.designation) form.designation.value = currentUser.designation || '';
  if (form.about_me) form.about_me.value = currentUser.about_me || '';
  if (form.research_interest) form.research_interest.value = currentUser.research_interest || '';
  if (form.experiences) form.experiences.value = currentUser.experiences || '';
  if (form.education) form.education.value = currentUser.education || '';
  if (form.publications) form.publications.value = currentUser.publications || '';
  // Do not allow changing email from the profile editor (if present)
  if (form.email) form.email.disabled = true;
  modal.classList.remove('hidden');
}

const closeProfileEditor = () => {
  const modal = document.getElementById('profileEditModal'); if (!modal) return; modal.classList.add('hidden');
}

document.addEventListener('DOMContentLoaded', () => {
  const profileForm = document.getElementById('profileEditForm');
  if (profileForm) {
    profileForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!currentUser) return notify('Login to edit');
      try {
        showLoading(true);
        const form = new FormData(profileForm);
        const headers = csrfToken ? { 'X-CSRF-Token': csrfToken } : {};
        const res = await fetch('api/update_profile.php', { method: 'POST', body: form, headers });
        const json = await res.json();
        if (!json.ok) return notify('Error: ' + (json.error || 'Update failed'));
        // update local user and UI
        currentUser = json.user;
        updateHeaderForUser(currentUser);
        renderStudentProfile();
        notify('Profile updated');
        closeProfileEditor();
      } catch (e) { notify('Network error'); }
      finally { showLoading(false); }
    });
  }
});

// Navigation
const goHome = () => showPage('home');
const goLogin = () => showPage('login');
const goRegister = () => showPage('register');
const goStudentAppointments = () => { showPage('studentAppointments'); renderStudentProfile(); };

const renderStudentProfile = () => {
  // render a small inline profile into the booking form area
  const inline = document.getElementById('studentInlineProfile');
  if (!inline) return;
  inline.textContent = '';
  if (!currentUser || currentUser.user_type !== 'student') return;
  const wrap = document.createElement('div'); wrap.style.display = 'flex'; wrap.style.alignItems = 'center'; wrap.style.gap = '8px';
  const img = document.createElement('img'); img.className = 'avatar'; img.style.width = '48px'; img.style.height = '48px'; img.style.borderRadius = '50%'; img.style.objectFit = 'cover';
  if (currentUser.avatar) img.src = `data/avatars/${encodeURIComponent(currentUser.avatar)}`; else img.style.background = '#333';
  img.alt = currentUser.name || '';
  const name = document.createElement('div'); name.textContent = currentUser.name || ''; name.style.fontWeight = '700'; name.style.color = 'white'; name.style.fontSize = '14px';
  wrap.appendChild(img); wrap.appendChild(name); inline.appendChild(wrap);
}

// load student appointments into a provided container for profile display
const loadStudentAppointmentsForProfile = async (container) => {
  if (!container) return;
  try {
    showLoading(true);
    const res = await fetch('api/load_student_appointments.php');
    const json = await res.json();
    container.textContent = '';
    if (!json.ok) return container.textContent = '';
    const list = document.createElement('div'); list.className = 'student-appt-list';
    json.appointments.forEach(a => {
      const card = document.createElement('div'); card.className = 'student-appt-card';
      const top = document.createElement('div'); top.className = 'student-appt-top';
      const left = document.createElement('div'); left.className = 'student-appt-left';
      const thumb = document.createElement('div'); thumb.className = 'appt-avatar';
      // teacher avatar may not be provided in this API; we fall back to student avatar if available
      if (a.teacher_avatar) {
        const img = document.createElement('img'); img.className = 'avatar'; img.src = `data/avatars/${encodeURIComponent(a.teacher_avatar)}`; img.alt = a.teacher_name || '';
        thumb.appendChild(img);
      } else {
        const ph = document.createElement('div'); ph.className = 'avatar'; ph.style.background = '#333'; thumb.appendChild(ph);
      }
      const meta = document.createElement('div'); meta.className = 'student-appt-meta';
      const tName = document.createElement('div'); tName.className = 'appt-name'; tName.textContent = a.teacher_name || 'Teacher';
      meta.appendChild(tName);
      left.appendChild(thumb); left.appendChild(meta);

      const right = document.createElement('div'); right.className = 'student-appt-right';
      const time = document.createElement('div'); time.className = 'appt-time'; time.textContent = a.time || '';
      const status = document.createElement('div'); status.className = 'appt-status'; status.textContent = a.status || '';
      right.appendChild(time); right.appendChild(status);

      top.appendChild(left); top.appendChild(right);
      card.appendChild(top);

      if (a.topic) { const topic = document.createElement('div'); topic.className = 'appt-message'; topic.textContent = a.topic; card.appendChild(topic); }
      if (a.status === 'accepted') { const sticker = document.createElement('div'); sticker.className = 'sticker'; sticker.textContent = '🎉 Accepted'; card.appendChild(sticker); }
      else if (a.status === 'rejected' && a.feedback) { const fb = document.createElement('div'); fb.className = 'feedback'; fb.innerHTML = `<strong>Teacher feedback:</strong> ${escapeHtml(a.feedback)}`; card.appendChild(fb); }

      list.appendChild(card);
    });
    container.appendChild(list);
    // small link to full appointments page
    const more = document.createElement('div'); more.style.marginTop = '8px'; const btn = document.createElement('button'); btn.className = 'btn ghost'; btn.textContent = 'See all appointments'; btn.onclick = () => { goStudentAppointments(); }; more.appendChild(btn); container.appendChild(more);
  } catch (e) {
    container.textContent = '';
  } finally { showLoading(false); }
};
const goTeacherAppointments = () => { showPage('teacherAppointments'); loadTeacherAppointments(); };

// render teacher profile area (picture, name, designation)
const renderTeacherProfile = () => {
  const el = document.getElementById('teacherProfile');
  if (!el) return;
  el.textContent = '';
  if (!currentUser || currentUser.user_type !== 'teacher') return;
  // centered large avatar and key info
  const img = document.createElement('img'); img.className = 'avatar';
  if (currentUser.avatar) img.src = `data/avatars/${encodeURIComponent(currentUser.avatar)}`;
  else { img.style.background = '#333'; }
  img.alt = currentUser.name || '';
  const info = document.createElement('div'); info.className = 'info';
  const h = document.createElement('h2'); h.textContent = currentUser.name || '';
  const uni = document.createElement('p'); uni.textContent = currentUser.university || '';
  const dept = document.createElement('p'); dept.textContent = currentUser.department || '';
  const des = document.createElement('p'); des.textContent = currentUser.designation || '';
  des.style.fontStyle = 'italic'; des.style.color = 'var(--muted)';
  info.appendChild(h); if (uni.textContent) info.appendChild(uni); if (dept.textContent) info.appendChild(dept); if (des.textContent) info.appendChild(des);
  el.appendChild(img); el.appendChild(info);
}

// Register
const handleRegistration = async (e) => {
  e.preventDefault();
  const data = getFormData(e.target);
  const form = new FormData(e.target);
  // ensure required avatar for students
  if (data.userType === 'student') {
    if (!e.target.querySelector('input[name="avatar"]').files.length) {
      notify('Please select a picture (avatar)');
      return;
    }
  }
  try {
    showLoading(true);
  const res = await fetch('api/register.php', { method: 'POST', body: form });
    const text = await res.text();
  let json = {};
  try { json = JSON.parse(text); } catch (e) { notify('Server returned invalid response: ' + text); return; }
    if (json.ok) { notify('Registered. Now login.'); goLogin(); }
    else notify('Error: ' + (json.error || 'unknown'));
  } catch (e) { notify('Network or server error'); }
  finally { showLoading(false); }
};

// Login
const handleLogin = async (e) => {
  e.preventDefault();
  const data = getFormData(e.target);
  const form = new FormData();
  form.append('email', data.email);
  form.append('password', data.password);
  try {
    showLoading(true);
    const res = await fetch('api/login.php', { method: 'POST', body: form });
    const json = await res.json();
    if (!json.ok) return notify('Login failed: ' + (json.error || ''));
    currentUser = json.user;
    csrfToken = json.csrf_token || null;
    updateHeaderForUser(currentUser);
  // render student profile avatar if student
  renderStudentProfile();
    notify(`Welcome ${currentUser.name} (${currentUser.user_type})`);
    if (currentUser.user_type === 'student') goStudentAppointments();
    else goTeacherAppointments();
  } catch (e) { notify('Network or server error'); }
  finally { showLoading(false); }
};

// Book appointment (student)
const bookAppointment = async (e) => {
  e.preventDefault();
  if (!currentUser || currentUser.user_type !== 'student') return notify('You must login as student to book.');
  const data = getFormData(e.target);
  const teacherId = Number(data.teacher);
  if (!teacherId || isNaN(teacherId)) return notify('Teacher selection invalid. Make sure option values are numeric teacher IDs.');
  const form = new FormData();
  form.append('teacher_id', teacherId);
  form.append('time', data.time);
  form.append('topic', data.reason || '');
  try {
    showLoading(true);
    const headers = csrfToken ? { 'X-CSRF-Token': csrfToken } : {};
    const res = await fetch('api/book.php', { method: 'POST', body: form, headers });
    const json = await res.json();
    if (json.ok) notify('Appointment booked');
    else notify('Error: ' + (json.error || ''));
  } catch (e) { notify('Network or server error'); }
  finally { showLoading(false); }
};

// Teacher Appointments
const loadTeacherAppointments = async () => {
  const list = document.getElementById('teacherAppointmentsList');
  if(!currentUser || currentUser.user_type !== 'teacher') { list.innerHTML = '<li>Please login as teacher.</li>'; return; }
  try {
    showLoading(true);
    // render teacher profile area
    renderTeacherProfile();
    const res = await fetch(`api/load_teacher_appointments.php?teacher_id=${currentUser.id}`);
    const json = await res.json();
    list.textContent = '';
    if(!json.ok) { list.innerHTML = '<li>Error loading</li>'; return; }
    json.appointments.forEach(app => {
      const li = document.createElement('li');
      // container flex: left = details, right = actions
      const row = document.createElement('div'); row.className = 'appt-row';

      // three parallel columns: pic | info | actions
      const picCol = document.createElement('div'); picCol.className = 'appt-pic';
      const avatarWrap = document.createElement('div'); avatarWrap.className = 'appt-avatar';
      if (app.student_avatar) {
        const img = document.createElement('img'); img.src = `data/avatars/${encodeURIComponent(app.student_avatar)}`; img.className = 'avatar'; img.alt = app.student_name || '';
        avatarWrap.appendChild(img);
      } else {
        const ph = document.createElement('div'); ph.className = 'avatar'; ph.style.background = '#333'; avatarWrap.appendChild(ph);
      }
      picCol.appendChild(avatarWrap);

      const infoCol = document.createElement('div'); infoCol.className = 'appt-info';
      const name = document.createElement('div'); name.className = 'appt-name'; name.textContent = app.student_name || '';
      const uni = document.createElement('div'); uni.className = 'appt-uni'; uni.textContent = app.student_university || '';
      const time = document.createElement('div'); time.className = 'appt-time'; time.textContent = app.time || '';
      const message = document.createElement('div'); message.className = 'appt-message'; message.textContent = app.topic || '';
      const status = document.createElement('div'); status.className = 'appt-status'; status.textContent = app.status || '';
      infoCol.appendChild(name); infoCol.appendChild(uni); infoCol.appendChild(time); infoCol.appendChild(message); infoCol.appendChild(status);

  // right actions
  const actions = document.createElement('div'); actions.className = 'appt-actions';
      const aboutBtn = document.createElement('button'); aboutBtn.textContent = 'About'; aboutBtn.onclick = () => openStudentAbout(app);
      const accept = document.createElement('button'); accept.textContent = 'Accept'; accept.onclick = () => respond(app.id, 'accept');
      const reject = document.createElement('button'); reject.textContent = 'Reject'; reject.onclick = async () => { const reason = prompt('Enter reason for rejection (optional):'); await respond(app.id, 'reject', reason); };
      const del = document.createElement('button'); del.textContent = 'Delete'; del.onclick = async () => { if (!confirm('Delete this appointment? This cannot be undone.')) return; await respond(app.id, 'delete'); li.remove(); };
      actions.appendChild(aboutBtn); actions.appendChild(accept); actions.appendChild(reject); actions.appendChild(del);

  row.appendChild(picCol); row.appendChild(infoCol); row.appendChild(actions);
      li.appendChild(row); list.appendChild(li);
    });
  } catch (e) { list.innerHTML = '<li>Network error</li>'; }
  finally { showLoading(false); }
};

const respond = async (id, action, feedback = null) => {
  try {
    showLoading(true);
    const form = new FormData(); form.append('id', id); form.append('action', action);
    if (feedback !== null) form.append('feedback', feedback);
    const headers = csrfToken ? { 'X-CSRF-Token': csrfToken } : {};
    const res = await fetch('api/respond.php', { method:'POST', body: form, headers });
    const json = await res.json();
    if(json.ok) { notify('Updated: ' + json.status); loadTeacherAppointments(); }
    else notify('Error: ' + (json.error || ''));
  } catch (e) { notify('Network error'); }
  finally { showLoading(false); }
};

// load student appointments and show status/feedback
const loadStudentAppointments = async () => {
  const container = document.getElementById('studentAppointments');
  const listRoot = document.getElementById('studentAppointmentsList');
  // ensure there's a place to show list; create if missing
  if (!listRoot) {
    const card = document.querySelector('#studentAppointments .card');
    if (card) {
      const ul = document.createElement('ul'); ul.id = 'studentAppointmentsList'; card.appendChild(ul);
    }
  }
  const list = document.getElementById('studentAppointmentsList');
  if (!list) return;
  try {
    showLoading(true);
    const res = await fetch('api/load_student_appointments.php');
    const json = await res.json();
    list.innerHTML = '';
    if (!json.ok) return list.innerHTML = '<li>Error loading</li>';
    json.appointments.forEach(a => {
      // create a clean appointment card with requested structure
      const card = document.createElement('div'); card.className = 'student-appt-card';

      // title line: Teacher — timestamp
      const title = document.createElement('div'); title.className = 'appt-title';
      const teacherSpan = document.createElement('strong'); teacherSpan.textContent = a.teacher_name || 'Teacher';
      const sep = document.createTextNode(' — ');
      const timeSpan = document.createElement('span'); timeSpan.className = 'appt-time'; timeSpan.textContent = a.time || '';
      title.appendChild(teacherSpan); title.appendChild(sep); title.appendChild(timeSpan);
      card.appendChild(title);

      // body: topic/message (preserve line breaks)
      if (a.topic) {
        const body = document.createElement('div'); body.className = 'appt-body';
        // safe text with preserved newlines
        body.textContent = a.topic;
        card.appendChild(body);
      }

      // footer: status and optional feedback
      const footer = document.createElement('div'); footer.className = 'appt-footer';
      const status = document.createElement('div'); status.className = 'appt-status';
      // show human-friendly status
      if (a.status === 'accepted') status.textContent = 'Accepted';
      else if (a.status === 'rejected') status.textContent = 'Rejected';
      else status.textContent = 'Pending';
      footer.appendChild(status);

      if (a.status === 'rejected' && a.feedback) {
        const fb = document.createElement('div'); fb.className = 'appt-feedback'; fb.textContent = 'Teacher feedback: ' + a.feedback; footer.appendChild(fb);
      } else if (a.status === 'accepted' && a.feedback) {
        const fb = document.createElement('div'); fb.className = 'appt-feedback'; fb.textContent = a.feedback; footer.appendChild(fb);
      }

      card.appendChild(footer);
      list.appendChild(card);
    });
  } catch (e) { list.innerHTML = '<li>Network error</li>'; }
  finally { showLoading(false); }
};

// simple HTML escape helper
const escapeHtml = (s) => {
  if (!s) return '';
  return s.replace(/&/g, '&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;');
}

// DOM bindings and teacher loading
document.addEventListener("DOMContentLoaded", async () => {
  const regForm = document.getElementById("registerForm"); if (regForm) regForm.addEventListener("submit", handleRegistration);
  const loginForm = document.getElementById("loginForm"); if (loginForm) loginForm.addEventListener("submit", handleLogin);
  const appointmentForm = document.getElementById("appointmentForm"); if (appointmentForm) appointmentForm.addEventListener("submit", bookAppointment);

  // teacher About button removed — feature disabled per user request

  const regType = document.getElementById("registerType");
  if (regType) regType.addEventListener("change", () => document.querySelectorAll(".student-only").forEach(el => el.classList.toggle("hidden", regType.value !== "student")));
  // show/hide teacher-only fields when selecting register type
  if (regType) regType.addEventListener('change', () => document.querySelectorAll('.teacher-only').forEach(el => el.classList.toggle('hidden', regType.value !== 'teacher')));

  // attempt to restore server-side session first
  try {
    const r = await fetch('api/current_user.php');
    const j = await r.json();
    if (j.ok && j.user) {
      currentUser = j.user;
      csrfToken = j.csrf_token || null;
      updateHeaderForUser(currentUser);
      notify(`Restored session: ${currentUser.name} (${currentUser.user_type})`);
  // restore page from URL hash, or sessionStorage, default to home
  const hashPage = (location.hash && location.hash.startsWith('#')) ? location.hash.slice(1) : null;
  const last = hashPage || sessionStorage.getItem('currentPage') || 'home';
  showPage(last);
      // load page-specific data
      if (last === 'studentAppointments') { renderStudentProfile(); loadStudentAppointments(); }
      if (last === 'teacherAppointments') loadTeacherAppointments();
    } else {
      // not logged in — restore page if any (public pages only)
      const hashPage = (location.hash && location.hash.startsWith('#')) ? location.hash.slice(1) : null;
      const last = hashPage || sessionStorage.getItem('currentPage') || 'home';
      showPage(last);
    }
  } catch (e) {
    // network error or api unavailable - stay on home
    // respect URL hash on load
    const hashPage = (location.hash && location.hash.startsWith('#')) ? location.hash.slice(1) : null;
    const last = hashPage || sessionStorage.getItem('currentPage') || 'home';
    showPage(last);
  }

  // cascading selects: universities -> departments -> teachers
  const uniSelect = document.getElementById('selectUniversity');
  const deptSelect = document.getElementById('selectDepartment');
  const teacherSelect = document.getElementById('selectTeacher');

  const loadUniversities = async () => {
    if (!uniSelect) return;
    try {
      const r = await fetch('api/list_universities.php');
      const j = await r.json();
      uniSelect.innerHTML = '<option value="">-- select university --</option>';
      if (j.ok && Array.isArray(j.universities)) {
        j.universities.forEach(u => {
          const o = document.createElement('option'); o.value = u; o.textContent = u; uniSelect.appendChild(o);
        });
      }
      // initial state: departments and teachers disabled until user selects a university
      if (deptSelect) { deptSelect.disabled = true; deptSelect.innerHTML = '<option value="">-- select department --</option>'; }
      if (teacherSelect) { teacherSelect.disabled = true; teacherSelect.innerHTML = '<option value="">-- select --</option>'; }
    } catch (e) { /* ignore */ }
  };

  const loadDepartments = async (univ) => {
    if (!deptSelect) return;
    deptSelect.innerHTML = '<option value="">-- select department --</option>';
    if (teacherSelect) teacherSelect.innerHTML = '<option value="">-- select --</option>';
    // ensure teacher select is disabled until a department is chosen
    if (teacherSelect) teacherSelect.disabled = true;
    if (!univ) {
      // no university chosen -> keep departments disabled
      deptSelect.disabled = true;
      return;
    }
    try {
      const r = await fetch('api/list_departments.php?university=' + encodeURIComponent(univ));
      const j = await r.json();
      if (j.ok && Array.isArray(j.departments)) {
        j.departments.forEach(d => { const o = document.createElement('option'); o.value = d; o.textContent = d; deptSelect.appendChild(o); });
      }
      deptSelect.disabled = false;
    } catch (e) { /* ignore */ }
  };

  const loadTeachersBy = async (univ, dept) => {
    if (!teacherSelect) return;
    teacherSelect.innerHTML = '<option value="">-- select --</option>';
    if (!univ || !dept) {
      teacherSelect.disabled = true;
      updateTeacherAboutButton();
      return;
    }
    try {
      const r = await fetch('api/teachers_by.php?university=' + encodeURIComponent(univ) + '&department=' + encodeURIComponent(dept));
      const j = await r.json();
      if (j.ok && Array.isArray(j.teachers) && j.teachers.length) {
        j.teachers.forEach(t => {
          const o = document.createElement('option'); o.value = t.id; o.textContent = t.name + ' — ' + t.department; teacherSelect.appendChild(o);
        });
        teacherSelect.disabled = false;
        updateTeacherAboutButton();
      } else {
        // no teachers found -> keep disabled
        teacherSelect.disabled = true;
        updateTeacherAboutButton();
      }
    } catch (e) { teacherSelect.disabled = true; }
  };

  if (uniSelect) uniSelect.addEventListener('change', (ev) => {
    const val = ev.target.value;
    // clear departments and teachers if university deselected
    if (!val) {
      if (deptSelect) { deptSelect.innerHTML = '<option value="">-- select department --</option>'; deptSelect.disabled = true; }
      if (teacherSelect) { teacherSelect.innerHTML = '<option value="">-- select --</option>'; teacherSelect.disabled = true; }
      return;
    }
    // university selected -> load departments (teachers remain disabled until dept chosen)
    loadDepartments(val);
  });

  if (deptSelect) deptSelect.addEventListener('change', (ev) => {
    const val = ev.target.value;
    const u = uniSelect ? uniSelect.value : '';
    if (!val) {
      if (teacherSelect) { teacherSelect.innerHTML = '<option value="">-- select --</option>'; teacherSelect.disabled = true; }
      return;
    }
    // department selected -> load teachers
    loadTeachersBy(u, val);
  });
  // fallback: if selects not present, keep previous behavior of loading a flat teacher list
  if (!uniSelect || !deptSelect || !teacherSelect) {
    const select = document.querySelector('#studentAppointments select[name="teacher"]');
    if (select) {
      try {
        const r = await fetch('api/teachers.php'); const json = await r.json(); if (json.ok) {
          const placeholder = document.createElement('option'); placeholder.value = ''; placeholder.textContent = '-- select --'; select.innerHTML = ''; select.appendChild(placeholder);
          json.teachers.forEach(t => { const opt = document.createElement('option'); opt.value = t.id; opt.textContent = `${t.name} — ${t.department}`; select.appendChild(opt); });
          // teacher about button removed — no extra wiring
        }
      } catch (e) { /* ignore */ }
    }
  } else {
    // initial populate universities
    loadUniversities();
  }

  // teacher About button removed — no button state to manage

  // hero heading animation: add slide-in class
  const heroH2 = document.querySelector('.hero-copy h2');
  if (heroH2) {
    // wrap content in a span to animate nicely
    const span = document.createElement('span');
    span.className = 'slide-in';
    span.textContent = heroH2.textContent;
    heroH2.textContent = '';
    heroH2.appendChild(span);
  }

  // HERO slideshow: cycle through images
  try {
    const slideshow = document.getElementById('heroSlideshow');
    if (slideshow) {
      const slides = Array.from(slideshow.querySelectorAll('.slide'));
      let idx = 0;
      let interval = null;
      const next = () => {
        slides[idx].classList.remove('active');
        idx = (idx + 1) % slides.length;
        slides[idx].classList.add('active');
      };
  const start = () => { if (!interval) interval = setInterval(next, 3000); };
      const stop = () => { if (interval) { clearInterval(interval); interval = null; } };
      // start unless user prefers reduced motion
      const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      if (!reduced) start();
      slideshow.addEventListener('mouseenter', stop);
      slideshow.addEventListener('mouseleave', start);
    }
  } catch (e) { /* ignore slideshow errors */ }
});

// keep in sync with back/forward and external hash changes
window.addEventListener('hashchange', () => {
  const hashPage = (location.hash && location.hash.startsWith('#')) ? location.hash.slice(1) : null;
  const page = hashPage || 'home';
  showPage(page);
});

// expose logout for debug
window.logout = logout;

// open student about modal (teacher view) - full screen with Back support
const openStudentAbout = (app) => {
  // save current page so we can restore on Back
  try { lastPageBeforeModal = sessionStorage.getItem('currentPage') || ((location.hash && location.hash.startsWith('#')) ? location.hash.slice(1) : 'home'); } catch(e){ lastPageBeforeModal = 'home'; }
  const modal = document.getElementById('studentAboutModal');
  const body = document.getElementById('studentAboutBody');
  if (!modal || !body) return;
  body.textContent = '';
  // header with back button and title
  const header = document.createElement('div'); header.className = 'about-header';
  const back = document.createElement('button'); back.className = 'about-back'; back.textContent = '← Back';
  back.onclick = () => { closeStudentAbout(); if (lastPageBeforeModal) showPage(lastPageBeforeModal); };
  const title = document.createElement('h2'); title.textContent = app.student_name || 'Student'; title.style.marginLeft = '8px';
  header.appendChild(back); header.appendChild(title);

  // body content
  const wrap = document.createElement('div'); wrap.className = 'about-body-wrap';
  const avatarWrap = document.createElement('div'); avatarWrap.style.marginBottom = '12px';
  if (app.student_avatar) {
    const img = document.createElement('img'); img.className = 'avatar'; img.src = `data/avatars/${encodeURIComponent(app.student_avatar)}`; img.alt = app.student_name || '';
    avatarWrap.appendChild(img);
  } else {
    const ph = document.createElement('div'); ph.className = 'avatar'; ph.style.background = '#333'; avatarWrap.appendChild(ph);
  }
  wrap.appendChild(avatarWrap);
  const meta = document.createElement('div'); meta.className = 'about-meta';
  meta.innerHTML = `<p><strong>Email:</strong> ${escapeHtml(app.student_email || '')}</p><p><strong>Department:</strong> ${escapeHtml(app.student_department || '')}</p><p><strong>Time:</strong> ${escapeHtml(app.time || '')}</p><p><strong>Topic:</strong> ${escapeHtml(app.topic || '')}</p><p><strong>Status:</strong> ${escapeHtml(app.status || '')}</p>`;
  wrap.appendChild(meta);

  // action buttons inside modal for quick responses
  const actionBar = document.createElement('div'); actionBar.className = 'about-actionbar';
  const modalAbout = document.createElement('button'); modalAbout.className = 'btn ghost'; modalAbout.textContent = 'About'; modalAbout.disabled = true; // current modal is already About
  const modalAccept = document.createElement('button'); modalAccept.className = 'btn'; modalAccept.textContent = 'Accept'; modalAccept.onclick = async () => { await respond(app.id, 'accept'); closeStudentAbout(); };
  const modalReject = document.createElement('button'); modalReject.className = 'btn ghost'; modalReject.textContent = 'Reject'; modalReject.onclick = async () => { const reason = prompt('Enter reason for rejection (optional):'); await respond(app.id, 'reject', reason); closeStudentAbout(); };
  const modalDelete = document.createElement('button'); modalDelete.className = 'btn ghost'; modalDelete.textContent = 'Delete'; modalDelete.onclick = async () => { if (!confirm('Delete this appointment? This cannot be undone.')) return; await respond(app.id, 'delete'); closeStudentAbout(); };
  actionBar.appendChild(modalAbout); actionBar.appendChild(modalAccept); actionBar.appendChild(modalReject); actionBar.appendChild(modalDelete);
  wrap.appendChild(actionBar);

  // populate modal content area (preserve existing close button)
  body.appendChild(header);
  body.appendChild(wrap);
  modal.classList.remove('hidden');
  // push history state so browser back closes modal as well
  try { history.pushState({modal: 'studentAbout'}, '', '#studentAbout'); } catch (e) {}
}

const closeStudentAbout = () => {
  const modal = document.getElementById('studentAboutModal');
  if (!modal) return;
  modal.classList.add('hidden');
  // if the hash was set for this modal, go back in history to restore previous URL
  try { if (location.hash === '#studentAbout') history.back(); } catch (e) {}
}

// Teacher About modal (read-only view for students)
const openTeacherAbout = async (teacherId) => {
  if (!teacherId) return notify('Please select a teacher first');
  try {
    showLoading(true);
    const res = await fetch('api/teacher.php?id=' + encodeURIComponent(teacherId));
    const j = await res.json();
    if (!j.ok) return notify('Failed to load teacher info');
    const t = j.teacher;
    const modal = document.getElementById('teacherAboutModal'); if (!modal) return;
    const body = document.getElementById('teacherAboutBody'); body.textContent = '';
    const header = document.createElement('div'); header.className = 'about-header';
    const title = document.createElement('h2'); title.textContent = t.name || 'Teacher'; header.appendChild(title);
    const wrap = document.createElement('div'); wrap.className = 'about-body-wrap';
    const avatarWrap = document.createElement('div'); avatarWrap.style.marginBottom = '12px';
    if (t.avatar) { const img = document.createElement('img'); img.className = 'avatar'; img.src = `data/avatars/${encodeURIComponent(t.avatar)}`; avatarWrap.appendChild(img); }
    else { const ph = document.createElement('div'); ph.className = 'avatar'; ph.style.background = '#333'; avatarWrap.appendChild(ph); }
    wrap.appendChild(avatarWrap);
    const meta = document.createElement('div'); meta.className = 'about-meta';
    const lines = [];
    if (t.email) lines.push(`<p><strong>Email:</strong> ${escapeHtml(t.email)}</p>`);
    if (t.university) lines.push(`<p><strong>University:</strong> ${escapeHtml(t.university)}</p>`);
    if (t.department) lines.push(`<p><strong>Department:</strong> ${escapeHtml(t.department)}</p>`);
    if (t.designation) lines.push(`<p><strong>Designation:</strong> ${escapeHtml(t.designation)}</p>`);
    ['about_me','research_interest','experiences','education','publications'].forEach(k => {
      if (t[k]) lines.push(`<p><strong>${k.replace(/_/g,' ') }:</strong><br>${escapeHtml(t[k])}</p>`);
    });
    meta.innerHTML = lines.join('\n');
    wrap.appendChild(meta);
    body.appendChild(header); body.appendChild(wrap);
    modal.classList.remove('hidden');
    try { history.pushState({modal: 'teacherAbout'}, '', '#teacherAbout'); } catch(e) {}
  } catch (e) { notify('Network error'); }
  finally { showLoading(false); }
}

const closeTeacherAbout = () => {
  const modal = document.getElementById('teacherAboutModal'); if (!modal) return; modal.classList.add('hidden');
  try { if (location.hash === '#teacherAbout') history.back(); } catch(e) {}
}

// make back / browser back close the modal if it's open
window.addEventListener('popstate', (e) => {
  const modal = document.getElementById('studentAboutModal');
  if (modal && !modal.classList.contains('hidden')) {
    // modal is open — close it and restore previous page
    modal.classList.add('hidden');
    if (lastPageBeforeModal) showPage(lastPageBeforeModal);
  }
});