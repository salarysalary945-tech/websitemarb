/**
 * Yemen Aman Admin UI helpers
 * Bulk selection + bulk actions for news/reports tables (legacy pages)
 * Works with existing IDs:
 *  - selectAll (master checkbox)
 *  - bulkActions (container)
 *  - selectedCount (span)
 *  - selectedIds (hidden input)
 */

(function () {
  'use strict';

  function detectConfig() {
    const isNews = document.querySelector('.news-row') !== null;
    const isReports = document.querySelector('.report-row') !== null;

    const rowSelector = isNews ? '.news-row' : (isReports ? '.report-row' : null);
    if (!rowSelector) return null;

    return {
      rowSelector,
      checkboxSelector: rowSelector + " input[type='checkbox']",
      masterCheckboxId: 'selectAll',
      bulkActionsId: 'bulkActions',
      selectedCountId: 'selectedCount',
      selectedIdsId: 'selectedIds',
      confirmMessage: isNews
        ? 'هل أنت متأكد من حذف الأخبار المحددة؟'
        : 'هل أنت متأكد من حذف العناصر المحددة؟'
    };
  }

  function setRowSelectedClass(row, isSelected) {
    if (!row) return;
    row.classList.toggle('selected', !!isSelected);
  }

  function getCheckedCheckboxes(cfg) {
    return Array.from(document.querySelectorAll(cfg.checkboxSelector + ':checked'));
  }

  // Expose legacy global functions used by inline handlers
  window.toggleSelectAll = function toggleSelectAll() {
    const cfg = detectConfig();
    if (!cfg) return;

    const master = document.getElementById(cfg.masterCheckboxId);
    if (!master) return;

    const checkboxes = document.querySelectorAll(cfg.checkboxSelector);
    checkboxes.forEach(cb => {
      cb.checked = master.checked;
      setRowSelectedClass(cb.closest(cfg.rowSelector), cb.checked);
    });

    window.updateBulkActions();
  };

  window.updateBulkActions = function updateBulkActions() {
    const cfg = detectConfig();
    if (!cfg) return;

    const bulkActions = document.getElementById(cfg.bulkActionsId);
    const selectedCount = document.getElementById(cfg.selectedCountId);
    const selectedIds = document.getElementById(cfg.selectedIdsId);

    if (!bulkActions || !selectedCount || !selectedIds) return;

    const checked = getCheckedCheckboxes(cfg);
    selectedCount.textContent = String(checked.length);

    const ids = checked.map(cb => cb.value);
    selectedIds.value = ids.join(',');

    if (checked.length > 0) bulkActions.classList.add('active');
    else bulkActions.classList.remove('active');

    // update row selected class
    document.querySelectorAll(cfg.rowSelector).forEach(row => {
      const cb = row.querySelector("input[type='checkbox']");
      setRowSelectedClass(row, cb && cb.checked);
    });

    // keep master checkbox in sync (checked if all row checkboxes checked)
    const master = document.getElementById(cfg.masterCheckboxId);
    if (master) {
      const all = Array.from(document.querySelectorAll(cfg.checkboxSelector));
      master.checked = all.length > 0 && all.every(cb => cb.checked);
      master.indeterminate = all.some(cb => cb.checked) && !master.checked;
    }
  };

  window.deselectAll = function deselectAll() {
    const cfg = detectConfig();
    if (!cfg) return;

    const master = document.getElementById(cfg.masterCheckboxId);
    if (master) {
      master.checked = false;
      master.indeterminate = false;
    }

    const checkboxes = document.querySelectorAll(cfg.checkboxSelector);
    checkboxes.forEach(cb => {
      cb.checked = false;
      setRowSelectedClass(cb.closest(cfg.rowSelector), false);
    });

    window.updateBulkActions();
  };

  window.confirmBulkDelete = function confirmBulkDelete() {
    const cfg = detectConfig();
    if (!cfg) return false;

    const checked = getCheckedCheckboxes(cfg);
    if (checked.length === 0) {
      alert('يرجى تحديد عنصر واحد على الأقل');
      return false;
    }
    return confirm(cfg.confirmMessage);
  };

  // Ensure row checkbox change updates bulk actions even if inline handler missing
  document.addEventListener('DOMContentLoaded', function () {
    const cfg = detectConfig();
    if (!cfg) return;

    document.querySelectorAll(cfg.checkboxSelector).forEach(cb => {
      cb.addEventListener('change', window.updateBulkActions);
    });

    const master = document.getElementById(cfg.masterCheckboxId);
    if (master) master.addEventListener('change', window.toggleSelectAll);

    window.updateBulkActions();
  });
})();
