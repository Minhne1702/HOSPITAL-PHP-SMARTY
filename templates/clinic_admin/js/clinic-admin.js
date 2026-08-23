// MedicalCare HMS admin/staff interactions.
(function () {
  var sidebar = document.getElementById("sidebar");
  var sidebarToggle = document.getElementById("sidebarToggle");
  var mobileSidebarToggle = document.getElementById("mobileSidebarToggle");

  function storageGet(key) {
    try {
      return window.localStorage.getItem(key);
    } catch (e) {
      return null;
    }
  }

  function storageSet(key, value) {
    try {
      window.localStorage.setItem(key, value);
    } catch (e) {}
  }

  function setSidebarCollapsed(collapsed) {
    if (!sidebar) return;
    sidebar.classList.toggle("collapsed", collapsed);
    document.body.classList.toggle("sidebar-collapsed", collapsed);

    if (sidebarToggle) {
      sidebarToggle.setAttribute("aria-expanded", String(!collapsed));
    }
  }

  function closeMobileSidebar() {
    if (!sidebar) return;
    sidebar.classList.remove("mobile-open");
    document.body.classList.remove("sidebar-mobile-open");
    if (mobileSidebarToggle) {
      mobileSidebarToggle.setAttribute("aria-expanded", "false");
    }
  }

  if (sidebarToggle && sidebar) {
    sidebarToggle.setAttribute("aria-expanded", "true");
    sidebarToggle.addEventListener("click", function () {
      var collapsed = !sidebar.classList.contains("collapsed");
      setSidebarCollapsed(collapsed);
      storageSet("sidebarCollapsed", String(collapsed));
    });

    setSidebarCollapsed(storageGet("sidebarCollapsed") === "true");
  }

  if (mobileSidebarToggle && sidebar) {
    mobileSidebarToggle.setAttribute("aria-expanded", "false");
    mobileSidebarToggle.addEventListener("click", function (event) {
      event.stopPropagation();
      var isOpen = !sidebar.classList.contains("mobile-open");
      sidebar.classList.toggle("mobile-open", isOpen);
      document.body.classList.toggle("sidebar-mobile-open", isOpen);
      mobileSidebarToggle.setAttribute("aria-expanded", String(isOpen));
    });

    document.addEventListener("click", function (event) {
      if (!sidebar.contains(event.target) && !mobileSidebarToggle.contains(event.target)) {
        closeMobileSidebar();
      }
    });
  }

  window.openModal = function (id) {
    var modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.add("open");
    modal.setAttribute("aria-hidden", "false");
    document.body.classList.add("modal-open");
  };

  window.closeModal = function (id) {
    var modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.remove("open");
    modal.setAttribute("aria-hidden", "true");

    if (!document.querySelector(".modal-overlay.open")) {
      document.body.classList.remove("modal-open");
    }
  };

  document.querySelectorAll(".modal-overlay").forEach(function (overlay) {
    overlay.setAttribute("aria-hidden", overlay.classList.contains("open") ? "false" : "true");
    overlay.addEventListener("click", function (event) {
      if (event.target === overlay) {
        window.closeModal(overlay.id);
      }
    });
  });

  document.addEventListener("keydown", function (event) {
    if (event.key !== "Escape") return;

    var openModal = document.querySelector(".modal-overlay.open");
    if (openModal && openModal.id) {
      window.closeModal(openModal.id);
      return;
    }

    closeMobileSidebar();
  });

  document.querySelectorAll(".alert:not([data-persist='true'])").forEach(function (alert) {
    setTimeout(function () {
      alert.style.transition = "opacity .35s ease, transform .35s ease";
      alert.style.opacity = "0";
      alert.style.transform = "translateY(-4px)";
      setTimeout(function () {
        alert.remove();
      }, 380);
    }, 4500);
  });
})();

/* ============================================================
   PAGE-SPECIFIC FUNCTIONS (consolidated from inline <script> blocks)
   ============================================================ */

/* ---------- Specialties ---------- */
function resetSpecialtyForm() {
  document.getElementById("specialtyFormTitle").textContent = "Thêm chuyên khoa";
  document.getElementById("specialtyFormInline").action = "/admin/specialties/add";
  document.getElementById("spec_action").value = "create";
  document.getElementById("spec_id").value = "";
  document.getElementById("spec_name").value = "";
  document.getElementById("spec_code").value = "";
  document.getElementById("spec_desc").value = "";
  document.getElementById("spec_active").value = "1";
  document.getElementById("btnCancelEdit").style.display = "none";
  document.getElementById("btnSaveSpecialty").innerHTML = '<i class="fa-solid fa-save"></i> Lưu';
}

function editSpecialty(id, name, code, desc, active) {
  document.getElementById("specialtyFormTitle").textContent = "Sửa chuyên khoa";
  document.getElementById("specialtyFormInline").action = "/admin/specialties/edit?id=" + encodeURIComponent(id);
  document.getElementById("spec_action").value = "edit";
  document.getElementById("spec_id").value = id;
  document.getElementById("spec_name").value = name || "";
  document.getElementById("spec_code").value = code || "";
  document.getElementById("spec_desc").value = desc || "";
  document.getElementById("spec_active").value = String(active) === "1" ? "1" : "0";
  document.getElementById("btnCancelEdit").style.display = "inline-flex";
  document.getElementById("btnSaveSpecialty").innerHTML = '<i class="fa-solid fa-save"></i> Cập nhật';
  window.scrollTo({ top: 0, behavior: "smooth" });
}

/* ---------- Diseases ---------- */
function editDisease(id, icdCode, name, groupId, symptoms, description) {
  document.getElementById('modalDiseaseTitle').textContent = 'Sửa bệnh';
  document.getElementById('disease_id').value = id;
  var form = document.querySelector('#modalDisease form');
  if (form) {
    var icdEl = form.querySelector('input[name="icd_code"]');
    if (icdEl) icdEl.value = icdCode || '';
    var nameEl = form.querySelector('input[name="disease_name"]');
    if (nameEl) nameEl.value = name || '';
    var grpEl = form.querySelector('select[name="category_id"]');
    if (grpEl && groupId) grpEl.value = groupId;
    var symEl = form.querySelector('textarea[name="common_symptoms"]');
    if (symEl) symEl.value = symptoms || '';
    var descEl = form.querySelector('textarea[name="description"]');
    if (descEl) descEl.value = description || '';
  }
  openModal('modalDisease');
}

/* ---------- Disease-Drug Mapping (search drug dropdown) ---------- */
(function () {
  var _mapTimer;
  window.searchDrug = function (q) {
    clearTimeout(_mapTimer);
    var dd = document.getElementById('drugDropdown');
    if (!dd) return;
    if (q.length < 2) { dd.style.display = 'none'; return; }
    _mapTimer = setTimeout(function () {
      fetch('/ajax.php?op=clinic_search&act=drug&q=' + encodeURIComponent(q))
        .then(function (r) { return r.json(); })
        .then(function (resp) {
          var data = resp.results || [];
          dd.innerHTML = '';
          if (!data.length) {
            dd.innerHTML = '<div style="padding:10px;color:#888;font-size:13px">Không tìm thấy thuốc</div>';
          } else {
            data.forEach(function (d) {
              var el = document.createElement('div');
              el.textContent = d.name;
              el.style.cssText = 'padding:9px 12px;cursor:pointer;font-size:13px;border-bottom:1px solid #f0f0f0';
              el.onmouseenter = function () { el.style.background = '#f5f9ff'; };
              el.onmouseleave = function () { el.style.background = ''; };
              el.onclick = function () {
                document.getElementById('selectedDrugId').value = d.id;
                document.getElementById('drugSearchInput').value = d.name;
                dd.style.display = 'none';
                var p = document.getElementById('selectedDrugName');
                if (p) { p.querySelector('span').textContent = d.name; p.style.display = 'block'; }
                var btn = document.getElementById('btnAddMap');
                if (btn) btn.disabled = false;
              };
              dd.appendChild(el);
            });
          }
          dd.style.display = 'block';
        });
    }, 280);
  };
  document.addEventListener('click', function (e) {
    var dd = document.getElementById('drugDropdown');
    if (dd && !e.target.closest('#drugSearchInput')) dd.style.display = 'none';
  });
})();

/* ---------- Drugs ---------- */
function editDrug(id) {
  document.getElementById('modalDrugTitle').textContent = 'Sửa thuốc';
  document.getElementById('drug_id').value = id;
  openModal('modalDrug');
}

/* ---------- Drug Categories ---------- */
function editCat(id, name, code, desc) {
  document.getElementById('modalDrugCatTitle').textContent = 'Sửa nhóm thuốc';
  var catIdEl = document.getElementById('drugcat_id');
  if (catIdEl) catIdEl.value = id;
  var nameEl = document.getElementById('cat_name');
  if (nameEl) nameEl.value = name || '';
  var codeEl = document.getElementById('cat_code');
  if (codeEl) codeEl.value = code || '';
  var descEl = document.getElementById('cat_desc');
  if (descEl) descEl.value = desc || '';
  openModal('modalDrugCat');
}

/* ---------- Settings Tabs ---------- */
function switchTab(name, btn) {
  document.querySelectorAll('.settings-tab').forEach(function (t) { t.classList.remove('active'); });
  document.querySelectorAll('.settings-pane').forEach(function (p) { p.classList.remove('active'); });
  btn.classList.add('active');
  document.getElementById('tab-' + name).classList.add('active');
}

/* ---------- Permission Checkboxes ---------- */
window._clPmAllRow = function (master) {
  var key = master.getAttribute('data-perm-row');
  var els = document.getElementsByClassName('cl-pm-act-' + key);
  for (var i = 0; i < els.length; i++) { els[i].checked = master.checked; }
};

/* ---------- Reports Export ---------- */
function exportExcel() { window.location.href = '/reports?action=export'; }

/* ---------- Users Permission Checkboxes (rp-all / rp-act pattern) ---------- */
(function () {
  document.querySelectorAll('.rp-all').forEach(function (toggle) {
    toggle.addEventListener('change', function () {
      var f = this.getAttribute('data-rpfeat');
      if (!f) return;
      document.querySelectorAll('.rp-act[data-rpfeat="' + f + '"]:not([disabled])').forEach(function (cb) {
        cb.checked = toggle.checked;
      });
    });
  });
})();

/* ---------- Doctor Weekdays (slot chip toggles) ---------- */
(function () {
  function syncChip(chip) {
    var inp = chip.querySelector('input[type=checkbox]');
    if (!inp) return;
    chip.classList.toggle('slot-chip--on', inp.checked);
  }
  document.querySelectorAll('.slot-chip').forEach(function (chip) {
    var inp = chip.querySelector('input[type=checkbox]');
    if (inp) {
      inp.addEventListener('change', function () { syncChip(chip); });
      syncChip(chip);
    }
  });
  document.querySelectorAll('.js-wd-toggle').forEach(function (cb) {
    cb.addEventListener('change', function () {
      var wd = cb.id.replace('wd_', '');
      var box = document.querySelector('.slot-pick-grid[data-wd-box="' + wd + '"]');
      if (!box) return;
      box.classList.toggle('dw-slots--inactive', !cb.checked);
      box.querySelectorAll('input[type=checkbox]').forEach(function (x) {
        x.disabled = !cb.checked;
        if (!cb.checked) x.checked = false;
        var lbl = x.closest('.slot-chip');
        if (lbl) syncChip(lbl);
      });
    });
  });
})();

/* ---------- Public Holidays (month/day sync) ---------- */
(function () {
  var monthEl = document.getElementById('ph-month');
  var dayEl = document.getElementById('ph-day');
  if (!monthEl || !dayEl) return;
  function maxDaysInMonth(m) {
    m = parseInt(m, 10);
    if (m === 2) return 29;
    if (m === 4 || m === 6 || m === 9 || m === 11) return 30;
    return 31;
  }
  function syncDayOptions(prevDayOpt) {
    var m = parseInt(monthEl.value, 10) || 1;
    var maxD = maxDaysInMonth(m);
    var preferred = (typeof prevDayOpt === 'number' && !isNaN(prevDayOpt) && prevDayOpt >= 1) ? prevDayOpt : parseInt(dayEl.value, 10);
    if (isNaN(preferred) || preferred < 1) preferred = 1;
    if (preferred > maxD) preferred = maxD;
    while (dayEl.firstChild) dayEl.removeChild(dayEl.firstChild);
    var found = false;
    for (var i = 1; i <= maxD; i++) {
      var opt = document.createElement('option');
      opt.value = String(i);
      opt.textContent = String(i);
      if (i === preferred) { opt.selected = true; found = true; }
      dayEl.appendChild(opt);
    }
    if (!found && maxD >= 1) { dayEl.value = String(maxD); if (!dayEl.value && dayEl.firstChild) dayEl.selectedIndex = 0; }
  }
  monthEl.addEventListener('change', function () { syncDayOptions(isNaN(parseInt(dayEl.value, 10)) ? 1 : parseInt(dayEl.value, 10)); });
  syncDayOptions();
})();

/* ---------- Degree Prices (VND formatting + preview) ---------- */
(function () {
  function parseDigits(s) { var n = parseInt(String(s == null ? '' : s).replace(/\D/g, ''), 10); return isNaN(n) ? 0 : n; }
  function clampPct(p) { if (isNaN(p) || p < 0) return 0; if (p > 500) return 500; return Math.floor(p); }
  function formatVnd(n) { var x = Math.max(0, Math.floor(n)); return String(x).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
  function calcHolidayVnd(base, pct) { var b = Math.max(0, Math.floor(base)); var p = clampPct(pct); if (b <= 0 || p <= 0) return b; return Math.round(b * (1 + p / 100)); }
  function wireVndInput(el) {
    if (!el || el.getAttribute('data-dp-wired')) return;
    el.setAttribute('data-dp-wired', '1');
    el.addEventListener('blur', function () { el.value = formatVnd(parseDigits(el.value)); });
    el.addEventListener('focus', function () { el.select(); });
  }
  function runPreview() {
    var pctEl = document.getElementById('surcharge_percent');
    var toast = document.getElementById('dp-preview-toast');
    var pct = clampPct(parseDigits(pctEl ? pctEl.value : 0));
    if (pctEl) pctEl.value = String(pct);
    var rows = document.querySelectorAll('tr.dp-degree-row');
    for (var i = 0; i < rows.length; i++) {
      var inp = rows[i].querySelector('input.js-vnd-input');
      var prev = rows[i].querySelector('.js-holiday-preview');
      if (!inp || !prev) continue;
      prev.textContent = formatVnd(calcHolidayVnd(parseDigits(inp.value), pct));
    }
    if (toast) { toast.textContent = rows.length ? 'Đã áp «% tăng giá» = ' + pct + '% lên giá ngày thường từng dòng.' : 'Chưa có dòng học vị trong bảng.'; }
  }
  document.querySelectorAll('input.js-vnd-input').forEach(wireVndInput);
  var btn = document.getElementById('dp-btn-preview');
  if (btn) btn.addEventListener('click', runPreview);
  var form = document.getElementById('degree-prices-form');
  if (form) {
    form.addEventListener('submit', function () {
      document.querySelectorAll('input.js-vnd-input').forEach(function (el) { el.value = String(parseDigits(el.value)); });
    });
  }
})();

/* ---------- Appointments Add Form (slot loading) ---------- */
(function () {
  var form = document.getElementById('adminApptCreateForm');
  if (!form) return;
  var selDoc = document.getElementById('appt_doctor_id');
  var selDate = document.getElementById('appt_date');
  var selSlot = document.getElementById('appt_timeslot_id');
  var hidStart = document.getElementById('apt_slot_start');
  if (!selDoc || !selDate || !selSlot || !hidStart) return;

  function clearSlots(msg) {
    selSlot.innerHTML = '';
    var o = document.createElement('option');
    o.value = '';
    o.textContent = msg || '— Chọn bác sĩ và ngày —';
    selSlot.appendChild(o);
    hidStart.value = '';
  }

  function loadSlots() {
    var doc = selDoc.value;
    var dt = selDate.value;
    if (!doc || !dt) { clearSlots('— Chọn bác sĩ và ngày —'); return; }
    clearSlots('Đang tải...');
    fetch('/ajaxadmin.php?op=clinic_admin_slots&doctor_id=' + encodeURIComponent(doc) + '&date=' + encodeURIComponent(dt))
      .then(function (r) { return r.json(); })
      .then(function (j) {
        selSlot.innerHTML = '';
        var list = (j && j.slots) ? j.slots : [];
        if (!list.length) {
          var o0 = document.createElement('option');
          o0.value = '';
          o0.textContent = 'Không có ca trống — kiểm tra ngày làm BS và khung giờ';
          selSlot.appendChild(o0);
          return;
        }
        var oPl = document.createElement('option');
        oPl.value = '';
        oPl.textContent = '— Chọn khung giờ —';
        selSlot.appendChild(oPl);
        list.forEach(function (s) {
          var o = document.createElement('option');
          var tid = (s.timeslot_id !== undefined && s.timeslot_id !== null) ? parseInt(s.timeslot_id, 10) : 0;
          o.value = String(tid);
          o.setAttribute('data-slot-start', s.slot_start || '');
          o.setAttribute('data-available', String(s.available || 0));
          var name = s.name || ((s.start || '') + ' - ' + (s.end || ''));
          o.textContent = name + (parseInt(s.available, 10) ? '' : ' (đã đủ)');
          if (!parseInt(s.available, 10)) o.disabled = true;
          selSlot.appendChild(o);
        });
      })
      .catch(function () { clearSlots('Lỗi tải danh sách ca'); });
  }

  selDoc.addEventListener('change', loadSlots);
  selDate.addEventListener('change', loadSlots);
  selSlot.addEventListener('change', function () {
    var opt = selSlot.options[selSlot.selectedIndex];
    hidStart.value = opt ? (opt.getAttribute('data-slot-start') || '') : '';
  });
  form.addEventListener('submit', function (e) {
    var opt = selSlot.options[selSlot.selectedIndex];
    if (!selSlot.value || selSlot.value === '') { e.preventDefault(); alert('Vui lòng chọn khung giờ khám.'); return false; }
    if (opt && opt.disabled) { e.preventDefault(); alert('Khung giờ này không còn trống.'); return false; }
    hidStart.value = opt ? (opt.getAttribute('data-slot-start') || '') : '';
  });
})();

/* ---------- Audit Log (date range validation) ---------- */
(function(){
  var form = document.getElementById('audit-log-filter-form');
  if (!form) return;
  form.addEventListener('submit', function(ev){
    var df = form.querySelector('input[name="date_from"]');
    var dt = form.querySelector('input[name="date_to"]');
    if (!df || !dt || !df.value || !dt.value) return;
    var a = new Date(df.value + 'T12:00:00');
    var b = new Date(dt.value + 'T12:00:00');
    if (isNaN(a) || isNaN(b)) return;
    var diff = Math.abs(Math.round((b - a) / 86400000));
    if (diff > 30) {
      ev.preventDefault();
      alert('Khoảng lọc chỉ được tối đa 30 ngày. Vui lòng chọn lại ngày bắt đầu và kết thúc.');
    }
  });
})();

/* ---------- Doctor Slot Blocks (chip toggles + mode buttons) ---------- */
(function () {
  var checks = Array.prototype.slice.call(document.querySelectorAll('input[name="timeslot_ids[]"]'));
  var countEl = document.getElementById('pickedSlotCount');
  function chipForInput(inp) { return inp ? inp.closest('.slot-chip-dsb') : null; }
  function syncBlockChip(inp) {
    var chip = chipForInput(inp);
    if (!chip) return;
    chip.classList.toggle('slot-chip-block-on', !!(inp && inp.checked));
  }
  function refreshCount() {
    if (!countEl) return;
    var n = 0;
    checks.forEach(function (x) { if (x.checked) n++; });
    countEl.textContent = String(n);
  }
  function matchMode(cb, mode) {
    var h = parseInt(cb.getAttribute('data-slot-hour') || '0', 10);
    if (mode === 'all') return true;
    if (mode === 'clear') return false;
    if (mode === 'am') return h < 12;
    if (mode === 'pm') return h >= 12 && h < 18;
    if (mode === 'eve') return h >= 18;
    return false;
  }
  checks.forEach(function (cb) {
    syncBlockChip(cb);
    cb.addEventListener('change', function () { syncBlockChip(cb); refreshCount(); });
  });
  document.querySelectorAll('[data-select-mode]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var mode = btn.getAttribute('data-select-mode') || '';
      checks.forEach(function (cb) {
        if (mode === 'clear') { cb.checked = false; }
        else if (matchMode(cb, mode)) { cb.checked = true; }
        syncBlockChip(cb);
      });
      refreshCount();
    });
  });
  document.querySelectorAll('.js-reload-slots').forEach(function (el) {
    el.addEventListener('change', function () {
      var f = el.closest('form');
      if (!f) return;
      f.setAttribute('method', 'get');
      f.setAttribute('action', '/admin/doctor-slot-blocks');
      f.submit();
    });
  });
  refreshCount();
})();

/* ---------- Users Permission (perm-all / perm-act pattern) ---------- */
(function () {
  document.querySelectorAll('.perm-all').forEach(function (toggle) {
    toggle.addEventListener('change', function () {
      var moduleKey = this.getAttribute('data-perm-module');
      if (!moduleKey) return;
      document.querySelectorAll('.perm-act[data-perm-module="' + moduleKey + '"]').forEach(function (cb) {
        cb.checked = toggle.checked;
      });
    });
  });
})();

/* ---------- toggleAllChecksPrefix (company pattern, from admin) ---------- */
function toggleAllChecksPrefix(formName, prefix) {
  var form = document.forms[formName];
  if (!form) return;
  var allCheck = form.querySelector('input[name="' + prefix + '_all"]');
  if (!allCheck) return;
  var checkboxes = form.querySelectorAll('input[type="checkbox"][name^="' + prefix + '["]');
  for (var i = 0; i < checkboxes.length; i++) {
    checkboxes[i].checked = allCheck.checked;
  }
}
