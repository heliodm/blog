/**
 * SISTEMA DE CURRÍCULOS — PERITOS JUDICIAIS
 * JavaScript seguro — sem eval, sem innerHTML sem sanitização
 */

'use strict';

// ============================================================
// Toggle visibilidade de senha
// ============================================================
document.querySelectorAll('#togglePwd').forEach(btn => {
  btn.addEventListener('click', function () {
    const input = this.closest('.input-group').querySelector('input[type="password"], input[type="text"]');
    if (!input) return;
    const isPassword = input.type === 'password';
    input.type = isPassword ? 'text' : 'password';
    this.querySelector('i').className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
    this.setAttribute('aria-label', isPassword ? 'Ocultar senha' : 'Mostrar senha');
  });
});

// ============================================================
// Indicador de força de senha
// ============================================================
window.checkPasswordStrength = function (value) {
  const el = document.getElementById('pwStrength');
  if (!el) return;

  if (value.length === 0) {
    el.innerHTML = '';
    return;
  }

  let score = 0;
  const checks = [
    value.length >= 8,
    /[A-Z]/.test(value),
    /[a-z]/.test(value),
    /[0-9]/.test(value),
    /[\W_]/.test(value),
    value.length >= 12,
  ];
  checks.forEach(c => { if (c) score++; });

  const levels = [
    { label: 'Muito fraca', color: '#dc3545', pct: 16 },
    { label: 'Fraca',       color: '#fd7e14', pct: 32 },
    { label: 'Razoável',    color: '#ffc107', pct: 50 },
    { label: 'Boa',         color: '#0dcaf0', pct: 66 },
    { label: 'Forte',       color: '#198754', pct: 83 },
    { label: 'Excelente',   color: '#0d6efd', pct: 100 },
  ];
  const idx   = Math.min(score, levels.length - 1);
  const level = levels[idx];

  el.innerHTML =
    `<div class="d-flex align-items-center gap-2 mt-1">
       <div class="flex-grow-1 strength-bar"
            style="height:5px;border-radius:3px;background:#e9ecef;">
         <div style="width:${level.pct}%;height:100%;border-radius:3px;background:${level.color};transition:width .3s,background .3s;"></div>
       </div>
       <small style="color:${level.color};font-weight:600;min-width:80px;">${level.label}</small>
     </div>`;
};

// ============================================================
// Máscara CPF (client-side apenas, validação real é no PHP)
// ============================================================
document.querySelectorAll('.cpf-mask').forEach(input => {
  input.addEventListener('input', function () {
    let v = this.value.replace(/\D/g, '').substring(0, 11);
    if (v.length > 9)      v = v.replace(/(\d{3})(\d{3})(\d{3})(\d{0,2})/, '$1.$2.$3-$4');
    else if (v.length > 6) v = v.replace(/(\d{3})(\d{3})(\d{0,3})/, '$1.$2.$3');
    else if (v.length > 3) v = v.replace(/(\d{3})(\d{0,3})/, '$1.$2');
    this.value = v;
  });
});

// ============================================================
// Máscara CEP
// ============================================================
document.querySelectorAll('.cep-mask').forEach(input => {
  input.addEventListener('input', function () {
    let v = this.value.replace(/\D/g, '').substring(0, 8);
    if (v.length > 5) v = v.replace(/(\d{5})(\d{0,3})/, '$1-$2');
    this.value = v;
  });
});

// ============================================================
// Auto-fechar alertas após 5 segundos
// ============================================================
document.querySelectorAll('.alert.alert-success, .alert.alert-info').forEach(alert => {
  setTimeout(() => {
    const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
    if (bsAlert) bsAlert.close();
  }, 5000);
});

// ============================================================
// Confirmação de formulários destrutivos (redundância client-side)
// ============================================================
document.querySelectorAll('form[data-confirm]').forEach(form => {
  form.addEventListener('submit', function (e) {
    if (!window.confirm(this.dataset.confirm || 'Confirma a ação?')) {
      e.preventDefault();
    }
  });
});

// ============================================================
// Ativa tab pela âncora da URL (ex: curriculum.php#formacao)
// ============================================================
(function activateHashTab() {
  const hash = window.location.hash;
  if (hash) {
    const target = document.querySelector(`[data-bs-target="#pane-${hash.slice(1)}"]`);
    if (target) {
      const tab = new bootstrap.Tab(target);
      tab.show();
    }
  }
})();

// ============================================================
// Desabilita botões de submit após clique para evitar duplo envio
// ============================================================
document.querySelectorAll('form').forEach(form => {
  form.addEventListener('submit', function () {
    this.querySelectorAll('[type="submit"]').forEach(btn => {
      if (!btn.closest('[data-no-disable]')) {
        btn.disabled = true;
        btn.setAttribute('data-original', btn.innerHTML);
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Aguarde...';
      }
    });
  });
});
