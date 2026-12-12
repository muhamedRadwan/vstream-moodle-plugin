// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Connected VStream library browser inside Moodle's mod_vstream activity form.
 *
 * @module     mod_vstream/mod-form-picker
 * @copyright  2026 VStream
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

(function () {
  function initPicker() {
    var root = document.getElementById('vstream-mod-form-picker');
    if (!root) {
      return;
    }

    var ajaxUrl = root.getAttribute('data-ajax-url') || '';
    var sesskey = root.getAttribute('data-sesskey') || '';
    var courseId = root.getAttribute('data-courseid') || '0';
    var labelSelect = root.getAttribute('data-label-select') || 'Select';
    var labelEmpty = root.getAttribute('data-label-empty') || 'No videos found.';
    var labelLoading = root.getAttribute('data-label-loading') || 'Loading...';
    var labelError = root.getAttribute('data-label-error') || 'Failed to load videos.';

    var searchInput = document.getElementById('vstream-picker-search');
    var loadBtn = document.getElementById('vstream-picker-load-btn');
    var resultsEl = document.getElementById('vstream-picker-results');
    var libField = document.getElementById('id_libraryuuid');
    var videoField = document.getElementById('id_videouuid');
    var nameField = document.getElementById('id_name');

    if (!loadBtn || !resultsEl || !ajaxUrl) {
      return;
    }

    function renderMessage(text) {
      resultsEl.style.display = 'block';
      resultsEl.innerHTML = '';
      var div = document.createElement('div');
      div.className = 'vstream-picker-item';
      div.textContent = text;
      resultsEl.appendChild(div);
    }

    function loadVideos() {
      var libUuid = libField ? String(libField.value || '').trim() : '';
      var q = searchInput ? String(searchInput.value || '').trim() : '';

      renderMessage(labelLoading);

      var params = new URLSearchParams();
      params.set('action', 'list_videos');
      params.set('sesskey', sesskey);
      params.set('courseid', courseId);
      if (libUuid) {
        params.set('libraryuuid', libUuid);
      }
      if (q) {
        params.set('search', q);
      }

      fetch(ajaxUrl + '?' + params.toString(), {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' }
      })
        .then(function (r) { return r.json(); })
        .then(function (json) {
          if (!json || !json.ok) {
            renderMessage((json && json.error) || labelError);
            return;
          }
          var videos = Array.isArray(json.videos) ? json.videos : [];
          if (!videos.length) {
            renderMessage(labelEmpty);
            return;
          }
          resultsEl.style.display = 'block';
          resultsEl.innerHTML = '';

          videos.forEach(function (video) {
            var row = document.createElement('div');
            row.className = 'vstream-picker-item';

            var meta = document.createElement('div');
            meta.className = 'vstream-picker-meta';

            var title = document.createElement('div');
            title.className = 'vstream-picker-title';
            title.textContent = video.title || video.uuid;

            var sub = document.createElement('div');
            sub.className = 'vstream-picker-sub';
            sub.textContent = [video.duration_label, video.status, video.uuid].filter(Boolean).join(' • ');

            meta.appendChild(title);
            meta.appendChild(sub);

            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-sm btn-outline-primary';
            btn.textContent = labelSelect;
            btn.addEventListener('click', function () {
              if (videoField) {
                videoField.value = video.uuid;
              }
              if (libField && video.library_uuid) {
                libField.value = video.library_uuid;
              }
              if (nameField && !String(nameField.value || '').trim() && video.title) {
                nameField.value = video.title;
              }
              Array.prototype.forEach.call(resultsEl.querySelectorAll('.vstream-picker-item'), function (el) {
                el.classList.remove('is-selected');
              });
              row.classList.add('is-selected');
            });

            row.appendChild(meta);
            row.appendChild(btn);
            resultsEl.appendChild(row);
          });
        })
        .catch(function () {
          renderMessage(labelError);
        });
    }

    loadBtn.addEventListener('click', loadVideos);
    if (searchInput) {
      searchInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
          e.preventDefault();
          loadVideos();
        }
      });
    }
    if (libField) {
      libField.addEventListener('change', function () {
        if (resultsEl.style.display !== 'none') {
          loadVideos();
        }
      });
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPicker);
  } else {
    initPicker();
  }
})();
