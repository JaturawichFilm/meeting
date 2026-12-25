/**
 * ระบบ Cascading Dropdown 3 ระดับ: สำนักงาน -> ส่วน/ฝ่าย/ศูนย์ -> กลุ่มงาน
 * รองรับทั้งโหมดฟอร์มกรอกข้อมูล (isFilter: false) และโหมดตัวกรองค้นหา (isFilter: true)
 */
(function (global) {
  function populateSelect(selectEl, items, placeholder, selectedValue) {
    selectEl.innerHTML = '';
    const phOpt = document.createElement('option');
    phOpt.value = '';
    phOpt.textContent = placeholder;
    selectEl.appendChild(phOpt);

    items.forEach(function (item) {
      const opt = document.createElement('option');
      opt.value = item;
      opt.textContent = item;
      if (item === selectedValue) {
        opt.selected = true;
      }
      selectEl.appendChild(opt);
    });
  }

  global.initOrgCascade = function initOrgCascade(opts) {
    const structure = opts.structure || {};
    const deptEl = opts.deptEl;
    const divWrap = opts.divWrap;
    const divEl = opts.divEl;
    const groupWrap = opts.groupWrap;
    const groupEl = opts.groupEl;
    const isFilter = Boolean(opts.isFilter);

    if (!deptEl || !divEl || !groupEl) return;

    const divPlaceholder = isFilter ? 'ทุกส่วน / ฝ่าย / ศูนย์' : '-- เลือกส่วน / ฝ่าย / ศูนย์ --';
    const groupPlaceholder = isFilter ? 'ทุกกลุ่มงาน' : '-- เลือกกลุ่มงาน --';

    function updateGroups(selectedGroup) {
      const dept = deptEl.value;
      const cfg = structure[dept];

      if (!cfg) {
        populateSelect(groupEl, [], groupPlaceholder, '');
        if (isFilter) {
          groupEl.disabled = true;
        } else {
          if (groupWrap) groupWrap.classList.add('hidden');
          groupEl.required = false;
        }
        return;
      }

      if (cfg.has_divisions) {
        const div = divEl.value;
        const groups = (cfg.divisions && cfg.divisions[div]) ? cfg.divisions[div] : [];
        if (groups.length > 0) {
          populateSelect(groupEl, groups, groupPlaceholder, selectedGroup || '');
          if (isFilter) {
            groupEl.disabled = false;
          } else {
            if (groupWrap) groupWrap.classList.remove('hidden');
            groupEl.required = true;
          }
        } else {
          populateSelect(groupEl, [], isFilter ? 'ไม่มีกลุ่มงานย่อย' : groupPlaceholder, '');
          if (isFilter) {
            groupEl.disabled = true;
          } else {
            if (groupWrap) groupWrap.classList.add('hidden');
            groupEl.required = false;
          }
        }
      } else {
        const groups = cfg.work_groups || [];
        populateSelect(groupEl, groups, groupPlaceholder, selectedGroup || '');
        if (isFilter) {
          groupEl.disabled = groups.length === 0;
        } else {
          if (groupWrap) groupWrap.classList.remove('hidden');
          groupEl.required = groups.length > 0;
        }
      }
    }

    function updateDivisions(selectedDiv, selectedGroup) {
      const dept = deptEl.value;
      const cfg = structure[dept];

      if (!cfg) {
        populateSelect(divEl, [], divPlaceholder, '');
        if (isFilter) {
          divEl.disabled = true;
        } else {
          if (divWrap) divWrap.classList.add('hidden');
          divEl.required = false;
        }
        updateGroups('');
        return;
      }

      if (cfg.has_divisions) {
        const divNames = Object.keys(cfg.divisions || {});
        populateSelect(divEl, divNames, divPlaceholder, selectedDiv || '');
        if (isFilter) {
          divEl.disabled = false;
        } else {
          if (divWrap) divWrap.classList.remove('hidden');
          divEl.required = true;
        }
      } else {
        populateSelect(divEl, [], isFilter ? 'ไม่มีแยกส่วน' : divPlaceholder, '');
        if (isFilter) {
          divEl.disabled = true;
        } else {
          if (divWrap) divWrap.classList.add('hidden');
          divEl.required = false;
        }
      }

      updateGroups(selectedGroup || '');
    }

    deptEl.addEventListener('change', function () {
      updateDivisions('', '');
    });

    divEl.addEventListener('change', function () {
      updateGroups('');
    });

    // ตั้งค่าเริ่มต้นตามค่าที่มีอยู่ (กรณีแก้ไขหรือโหลดซ้ำหลัง validate)
    if (opts.initialDept && structure[opts.initialDept]) {
      deptEl.value = opts.initialDept;
    }
    updateDivisions(opts.initialDiv || '', opts.initialGroup || '');
  };
})(window);
