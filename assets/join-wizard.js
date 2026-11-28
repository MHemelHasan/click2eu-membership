(function () {
  'use strict';

  function checked(form, name) {
    return Array.prototype.slice.call(form.querySelectorAll('input[name="' + name + '"]:checked'));
  }

  function labels(inputs) {
    return inputs.map(function (input) {
      var span = input.closest('label').querySelector('span');
      return span ? span.textContent.trim() : input.value;
    });
  }

  function setup(form) {
    var dialog = form.querySelector('.c2eu-wizard-dialog');
    if (!dialog) return;
    var steps = Array.prototype.slice.call(dialog.querySelectorAll('.c2eu-wizard-step'));
    var progress = Array.prototype.slice.call(dialog.querySelectorAll('.c2eu-wizard-progress span'));
    var progressText = dialog.querySelector('.c2eu-wizard-progress strong');
    var error = dialog.querySelector('.c2eu-wizard-error');
    var step = 1;

    function showError(message) {
      error.textContent = message;
      error.hidden = !message;
      if (message) error.focus();
    }

    function counts() {
      var work = checked(form, 'click2eu_work_countries[]');
      var categories = checked(form, 'click2eu_category_ids[]');
      dialog.querySelector('.c2eu-work-count').textContent = work.length;
      dialog.querySelector('.c2eu-category-count').textContent = categories.length;
      Array.prototype.forEach.call(dialog.querySelectorAll('input[name="click2eu_category_ids[]"]'), function (input) {
        input.disabled = categories.length >= 3 && !input.checked && input.dataset.locked !== '1';
      });
    }

    function summary() {
      var work = labels(checked(form, 'click2eu_work_countries[]'));
      var categories = labels(checked(form, 'click2eu_category_ids[]'));
      var residence = form.querySelector('[name="click2eu_candidate_country"]');
      dialog.querySelector('[data-summary="work"]').textContent = work.join(', ') || '—';
      dialog.querySelector('[data-summary="categories"]').textContent = categories.join(', ') || '—';
      dialog.querySelector('[data-summary="residence"]').textContent = residence && residence.selectedIndex > 0 ? residence.options[residence.selectedIndex].text : '—';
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

    function go(next) {
      step = Math.max(1, Math.min(3, next));
      steps.forEach(function (section, index) {
        section.hidden = index + 1 !== step;
        section.classList.toggle('is-active', index + 1 === step);
      });
      progress.forEach(function (item, index) { item.classList.toggle('is-active', index + 1 <= step); });
      progressText.textContent = step + ' of 3';
      showError(''); counts(); summary();
      var heading = steps[step - 1].querySelector('h3');
      if (heading) heading.setAttribute('tabindex', '-1'), heading.focus();
    }

    form.querySelector('.c2eu-wizard-open').addEventListener('click', function () {
      if (typeof dialog.showModal === 'function') dialog.showModal(); else dialog.setAttribute('open', 'open');
      go(1);
    });
    dialog.querySelector('.c2eu-wizard-close').addEventListener('click', function () { dialog.close(); });
    dialog.addEventListener('cancel', function () { showError(''); });
    dialog.addEventListener('click', function (event) { if (event.target === dialog) dialog.close(); });
    Array.prototype.forEach.call(dialog.querySelectorAll('.c2eu-wizard-next'), function (button) {
      button.addEventListener('click', function () { if (validate(step)) go(step + 1); });
    });
    Array.prototype.forEach.call(dialog.querySelectorAll('.c2eu-wizard-back'), function (button) {
      button.addEventListener('click', function () { go(step - 1); });
    });
    dialog.addEventListener('change', function (event) {
      if (event.target.dataset.locked === '1' && !event.target.checked) event.target.checked = true;
      counts(); summary(); showError('');
    });
    var search = dialog.querySelector('.c2eu-category-search');
    if (search) search.addEventListener('input', function () {
      var query = search.value.toLowerCase().trim();
      Array.prototype.forEach.call(dialog.querySelectorAll('.c2eu-category-grid .c2eu-chip'), function (chip) {
        chip.hidden = query && chip.dataset.search.indexOf(query) === -1;
      });
    });
    form.addEventListener('submit', function (event) {
      if (!validate(3)) { event.preventDefault(); return; }
      var submit = form.querySelector('.c2eu-wizard-submit');
      submit.disabled = true;
      submit.setAttribute('aria-busy', 'true');
    });
    counts(); summary();
  }

  document.addEventListener('DOMContentLoaded', function () {
    Array.prototype.forEach.call(document.querySelectorAll('.c2eu-join-wizard'), setup);
  });
}());
