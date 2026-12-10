/* ==========================================================================
   Lectura - Course form helpers
   - Theory/Practice track select follows the selected course
   - Lecturer fields follow the "has practical" switch
   ========================================================================== */
(function () {
  'use strict';

  function syncTrackFields() {
    var courseSelect = document.querySelector('[data-course-select]');
    var trackSelect = document.querySelector('[data-track-select]');
    var trackWrap = document.querySelector('[data-track-wrap]');
    if (!courseSelect || !trackSelect) return;

    var option = courseSelect.options[courseSelect.selectedIndex];
    var tracks = option && option.dataset.tracks
      ? option.dataset.tracks.split(',').filter(Boolean)
      : ['theory'];

    var firstAllowed = null;
    Array.prototype.forEach.call(trackSelect.options, function (opt) {
      var allowed = tracks.indexOf(opt.value) !== -1;
      opt.hidden = !allowed;
      opt.disabled = !allowed;
      if (allowed && firstAllowed === null) firstAllowed = opt.value;
    });

    if (tracks.indexOf(trackSelect.value) === -1) {
      trackSelect.value = firstAllowed || 'theory';
    }

    if (trackWrap) {
      trackWrap.classList.toggle('d-none', tracks.length <= 1);
    }
  }

  function initTrackSync() {
    var courseSelect = document.querySelector('[data-course-select]');
    if (!courseSelect) return;
    courseSelect.addEventListener('change', syncTrackFields);
    syncTrackFields();
  }

  function syncPracticalFields(form) {
    var toggle = form.querySelector('[data-has-practical]');
    var practice = form.querySelector('[data-practice-block]');
    var label = form.querySelector('[data-theory-lecturers-label]');
    if (!toggle) return;

    var enabled = toggle.checked;
    if (practice) practice.classList.toggle('d-none', !enabled);
    if (label) {
      var text = enabled ? label.dataset.labelTrack : label.dataset.labelSingle;
      if (text) label.textContent = text;
    }
  }

  function initPracticalToggles() {
    Array.prototype.forEach.call(document.querySelectorAll('[data-course-form]'), function (form) {
      var toggle = form.querySelector('[data-has-practical]');
      if (!toggle) return;
      toggle.addEventListener('change', function () { syncPracticalFields(form); });
      syncPracticalFields(form);
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initTrackSync();
    initPracticalToggles();
  });
})();
