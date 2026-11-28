(function () {
  'use strict';

  function checked(form, name) {
    return Array.prototype.slice.call(form.querySelectorAll('input[name="' + name + '"]:checked'));
  }

  function labels(inputs) {
    return inputs.map(function (input) {
      var label = input.closest('label');
      var text = label ? label.querySelector('.c2eu-chip__label') : null;
      return text ? text.textContent.trim() : input.value;
    });
  }

  function renderSummary(container, values) {
    if (!container) return;
    var fragment = document.createDocumentFragment();
    values.forEach(function (value) {
      var chip = document.createElement('span');
      chip.className = 'c2eu-summary-chip';
      chip.textContent = value;
      fragment.appendChild(chip);
    });
    container.replaceChildren(fragment);
  }

  function setup(form) {
    var dialog = form.querySelector('.c2eu-wizard-dialog');
    if (!dialog) return;
    var opener = form.querySelector('.c2eu-wizard-open');
    var steps = Array.prototype.slice.call(dialog.querySelectorAll('.c2eu-wizard-step'));
    var progress = Array.prototype.slice.call(dialog.querySelectorAll('.c2eu-wizard-progress__dot'));
    var progressText = dialog.querySelector('.c2eu-wizard-progress__status');
    var error = dialog.querySelector('.c2eu-wizard-error');
    var body = dialog.querySelector('.c2eu-wizard-body');
    var back = dialog.querySelector('.c2eu-wizard-back');
    var nextButton = dialog.querySelector('.c2eu-wizard-next');
    var submit = dialog.querySelector('.c2eu-wizard-submit');
    var search = dialog.querySelector('.c2eu-category-search');
    var searchClear = dialog.querySelector('.c2eu-category-search-clear');
    var emptySearch = dialog.querySelector('.c2eu-category-empty');
    var step = 1;
    var fallbackOpen = false;

    function showError(message) {
      error.textContent = message;
      error.hidden = !message;
      if (message) error.focus();
    }

    function counts() {
      var work = checked(form, 'click2eu_work_countries[]');
      var categories = checked(form, 'click2eu_category_ids[]');
      var workCount = dialog.querySelector('.c2eu-work-count');
      var categoryCount = dialog.querySelector('.c2eu-category-count');
      if (workCount) workCount.textContent = work.length;
      if (categoryCount) categoryCount.textContent = categories.length;
      Array.prototype.forEach.call(dialog.querySelectorAll('input[name="click2eu_category_ids[]"]'), function (input) {
        input.disabled = categories.length >= 3 && !input.checked && input.dataset.locked !== '1';
      });
    }

    function summary() {
      var work = labels(checked(form, 'click2eu_work_countries[]'));
      var categories = labels(checked(form, 'click2eu_category_ids[]'));
      renderSummary(dialog.querySelector('[data-summary="work"]'), work);
      renderSummary(dialog.querySelector('[data-summary="categories"]'), categories);
      var workCount = dialog.querySelector('[data-summary-count="work"]');
      var categoryCount = dialog.querySelector('[data-summary-count="categories"]');
      if (workCount) workCount.textContent = work.length;
      if (categoryCount) categoryCount.textContent = categories.length;
    }

    function validate(current) {
      if (current === 1 && checked(form, 'click2eu_work_countries[]').length < 1) {
        showError(c2euWizardI18n.workRequired); return false;
      }
      var categoryCount = checked(form, 'click2eu_category_ids[]').length;
      if (current === 2 && (categoryCount < 1 || categoryCount > 3)) {
        showError(categoryCount > 3 ? c2euWizardI18n.categoryMaximum : c2euWizardI18n.categoryRequired); return false;
      }
      if (current === 3 && !form.querySelector('[name="click2eu_candidate_country"]').value) {
        showError(c2euWizardI18n.countryRequired); return false;
      }
      showError(''); return true;
    }

    function go(next, focusHeading) {
      step = Math.max(1, Math.min(3, next));
      steps.forEach(function (section, index) {
        section.hidden = index + 1 !== step;
        section.classList.toggle('is-active', index + 1 === step);
      });
      progress.forEach(function (item, index) {
        item.classList.toggle('is-current', index + 1 === step);
        item.classList.toggle('is-completed', index + 1 < step);
        item.classList.toggle('is-upcoming', index + 1 > step);
      });
      progressText.textContent = 'Step ' + step + ' of 3';
      back.hidden = step === 1;
      nextButton.hidden = step === 3;
      submit.hidden = step !== 3;
      showError(''); counts(); summary();
      body.scrollTop = 0;
      if (focusHeading !== false) {
        var heading = steps[step - 1].querySelector('h3');
        if (heading) { heading.setAttribute('tabindex', '-1'); heading.focus(); }
      }
    }

    function closeDialog() {
      if (typeof dialog.close === 'function' && dialog.open && !fallbackOpen) {
        dialog.close();
      } else {
        dialog.removeAttribute('open');
        fallbackOpen = false;
        document.body.classList.remove('c2eu-wizard-fallback-open');
        if (opener) opener.focus();
      }
    }

    opener.addEventListener('click', function () {
      if (typeof dialog.showModal === 'function') dialog.showModal();
      else { fallbackOpen = true; dialog.setAttribute('open', 'open'); document.body.classList.add('c2eu-wizard-fallback-open'); }
      go(1, false);
      var heading = steps[0].querySelector('h3');
      if (heading) { heading.setAttribute('tabindex', '-1'); heading.focus(); }
    });
    dialog.querySelector('.c2eu-wizard-close').addEventListener('click', closeDialog);
    dialog.addEventListener('close', function () { showError(''); document.body.classList.remove('c2eu-wizard-fallback-open'); if (opener) opener.focus(); });
    dialog.addEventListener('cancel', function () { showError(''); });
    dialog.addEventListener('click', function (event) { if (event.target === dialog) closeDialog(); });
    document.addEventListener('keydown', function (event) { if (fallbackOpen && event.key === 'Escape') closeDialog(); });
    nextButton.addEventListener('click', function () { if (validate(step)) go(step + 1); });
    back.addEventListener('click', function () { go(step - 1); });
    Array.prototype.forEach.call(dialog.querySelectorAll('[data-edit-step]'), function (button) {
      button.addEventListener('click', function () { go(parseInt(button.dataset.editStep, 10)); });
    });
    dialog.addEventListener('change', function (event) {
      if (event.target.dataset.locked === '1' && !event.target.checked) event.target.checked = true;
      counts(); summary(); showError('');
    });
    function filterCategories() {
      var query = search.value.toLowerCase().trim();
      var visible = 0;
      Array.prototype.forEach.call(dialog.querySelectorAll('.c2eu-category-grid .c2eu-chip'), function (chip) {
        var matches = !query || chip.dataset.search.indexOf(query) !== -1;
        chip.hidden = !matches;
        if (matches) visible++;
      });
      searchClear.hidden = !query;
      emptySearch.hidden = visible !== 0;
    }
    if (search) {
      search.addEventListener('input', filterCategories);
      searchClear.addEventListener('click', function () { search.value = ''; filterCategories(); search.focus(); });
    }
    form.addEventListener('submit', function (event) {
      if (!validate(3)) { event.preventDefault(); return; }
      submit.disabled = true;
      submit.classList.add('is-loading');
      submit.setAttribute('aria-busy', 'true');
    });
    counts(); summary();
  }

  document.addEventListener('DOMContentLoaded', function () {
    Array.prototype.forEach.call(document.querySelectorAll('.c2eu-join-wizard'), setup);
  });
}());
