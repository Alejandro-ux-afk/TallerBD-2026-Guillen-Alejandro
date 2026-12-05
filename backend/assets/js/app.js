(function () {
  'use strict';

  /* ========================================================================
     1. CONFIGURACIÓN DE SESIÓN DEMOSTRATIVA (sessionStorage)
     ======================================================================== */
  const SESSION_KEY = 'controlTechDemoProfile';
  const profileNames = { ADMINISTRADOR: 'Administrador', CONSULTA: 'Consulta' };
  const currentPage = window.location.pathname.split('/').pop() || 'index.html';

  function getProfile() {
    try { return JSON.parse(sessionStorage.getItem(SESSION_KEY)); } catch (error) { return null; }
  }

  function setProfile(profile) { sessionStorage.setItem(SESSION_KEY, JSON.stringify(profile)); }

  function logout() {
    sessionStorage.removeItem(SESSION_KEY);
    window.location.href = 'login.html';
  }

  /* ========================================================================
     2. LÓGICA DEL FORMULARIO DE INICIO DE SESIÓN (login.html)
     ======================================================================== */
  const loginForm = document.querySelector('#loginForm');
  if (loginForm) {
    if (getProfile()) window.location.href = 'index.html';
    loginForm.addEventListener('submit', function (event) {
      event.preventDefault();
      const username = document.querySelector('#nombre_usuario').value.trim();
      const role = document.querySelector('#rol_aplicacion').value;
      const message = document.querySelector('#loginMessage');
      if (!username || !role) {
        message.textContent = 'Selecciona un usuario y un perfil para continuar.';
        return;
      }
      setProfile({ username: username, role: role, label: profileNames[role] });
      window.location.href = 'index.html';
    });
  }

  /* ========================================================================
     3. PROTECCIÓN DE VISTAS INTERNAS Y CONTROL VISUAL DE PERFILES (Admin/Consulta)
     ======================================================================== */
  if (document.body.dataset.protected === 'true') {
    const profile = getProfile();
    if (!profile) {
      window.location.href = 'login.html';
      return;
    }
    const userChip = document.querySelector('#currentUser');
    if (userChip) userChip.textContent = profile.label + ' · ' + profile.username;
    document.querySelectorAll('[data-logout]').forEach(function (button) {
      button.addEventListener('click', logout);
    });
    if (profile.role !== 'ADMINISTRADOR') {
      document.querySelectorAll('.admin-only').forEach(function (element) { element.remove(); });
    }
  }

  /* ========================================================================
     4. MENÚ COLAPSABLE PARA CELULARES Y TABLETS
     ======================================================================== */
  const menuToggle = document.querySelector('#menuToggle');
  const sidebar = document.querySelector('#sidebar');
  if (menuToggle && sidebar) menuToggle.addEventListener('click', function () { sidebar.classList.toggle('open'); });

  /* ========================================================================
     5. BUSCADOR / FILTRO EN TIEMPO REAL PARA LAS TABLAS
     ======================================================================== */
  document.querySelectorAll('[data-table-search]').forEach(function (input) {
    input.addEventListener('input', function () {
      const table = document.getElementById(input.dataset.tableSearch);
      if (!table) return;
      const query = input.value.toLowerCase();
      table.querySelectorAll('tbody tr').forEach(function (row) { row.hidden = !row.textContent.toLowerCase().includes(query); });
    });
  });

  /* ========================================================================
     6. MENSAJES DEMOSTRATIVOS AL ENVIAR FORMULARIOS O PULSAR EDITAR/ELIMINAR
     ======================================================================== */
  document.querySelectorAll('.demo-form').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      const message = form.parentElement.querySelector('[data-form-message]');
      if (message) message.textContent = 'Registro validado de forma demostrativa. No se guardó en MariaDB.';
    });
  });

  document.querySelectorAll('.link-button').forEach(function (button) {
    button.addEventListener('click', function () {
      const action = button.textContent.trim();
      if (action === 'Eliminar' && !window.confirm('Esta acción es demostrativa. ¿Continuar?')) return;
      window.alert(action + ' disponible en el frontend demostrativo. La operación real se implementará con PHP.');
    });
  });
})();
