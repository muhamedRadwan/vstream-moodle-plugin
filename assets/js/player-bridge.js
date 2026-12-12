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
 * Verified postMessage player bridge for mod_vstream resume & Activity Completion.
 *
 * @module     mod_vstream/player-bridge
 * @copyright  2026 VStream
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

(function () {
  var cfg = window.vstreamMoodleBridgeConfig || {};
  var ajaxUrl = String(cfg.ajaxUrl || '');
  var sesskey = String(cfg.sesskey || '');
  var isLoggedIn = Boolean(cfg.isLoggedIn);
  var resumeEnabled = cfg.resumePlayback !== false;
  var completedLabel = String(cfg.completedLabel || 'Completed');

  var lastSentByCmid = {};
  var resumedByCmid = {};

  function getWrappers() {
    return Array.prototype.slice.call(
      document.querySelectorAll('.vstream-player-wrapper[data-vstream-video]')
    );
  }

  function applyDynamicAspectRatio(wrap, videoWidth, videoHeight) {
    if (!wrap || wrap.getAttribute('data-vstream-aspect-mode') !== 'auto') {
      return;
    }
    var w = Number(videoWidth || 0);
    var h = Number(videoHeight || 0);
    if (!isFinite(w) || !isFinite(h) || w <= 0 || h <= 0) {
      return;
    }
    var ratio = Math.min(2.5, Math.max(0.45, w / h));
    var pct = ((1 / ratio) * 100).toFixed(4) + '%';
    if (wrap.style.paddingBottom !== pct) {
      wrap.style.paddingBottom = pct;
    }
    if (wrap.classList) {
      wrap.classList.toggle('is-portrait', ratio < 0.85);
    }
  }

  function updateProgressCard(cmid, maxPercent, completed) {
    var card = document.querySelector('[data-vstream-progress-card="' + cmid + '"]');
    if (!card) {
      return;
    }
    var clamped = Math.max(0, Math.min(100, Math.round(Number(maxPercent || 0))));
    var fill = card.querySelector('.vstream-progress-fill');
    var badge = card.querySelector('.vstream-progress-badge');
    if (fill) {
      fill.style.width = clamped + '%';
    }
    if (badge) {
      if (completed) {
        badge.classList.add('is-completed');
        badge.textContent = completedLabel;
      } else if (!badge.classList.contains('is-completed')) {
        badge.textContent = clamped + '%';
      }
    }
  }

  function sendProgress(cmid, currentTime, duration, percent, ended, force) {
    if (!isLoggedIn || !ajaxUrl || !sesskey || cmid <= 0) {
      return;
    }
    var now = Date.now();
    if (!force && lastSentByCmid[cmid] && now - lastSentByCmid[cmid] < 5000) {
      return;
    }
    lastSentByCmid[cmid] = now;

    var form = new URLSearchParams();
    form.set('action', 'save_progress');
    form.set('sesskey', sesskey);
    form.set('cmid', String(cmid));
    form.set('currenttime', String(Number(currentTime || 0)));
    form.set('duration', String(Number(duration || 0)));
    form.set('percent', String(Number(percent || 0)));
    form.set('ended', ended ? '1' : '0');

    fetch(ajaxUrl, {
      method: 'POST',
      credentials: 'same-origin',
      keepalive: Boolean(force),
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
        Accept: 'application/json'
      },
      body: form.toString()
    })
      .then(function (resp) {
        return resp.ok ? resp.json() : null;
      })
      .then(function (json) {
        if (json && json.ok && json.data) {
          updateProgressCard(cmid, json.data.maxpercent, Boolean(json.data.completed));
        }
      })
      .catch(function () {
        // Ignore transient network errors during progress heartbeats.
      });
  }

  function tryResumePlayback(wrap, iframe, cmid, expectedOrigin) {
    if (!resumeEnabled || resumedByCmid[cmid]) {
      return;
    }
    var resumeTime = Number(wrap.getAttribute('data-vstream-resume-time') || 0);
    if (!isFinite(resumeTime) || resumeTime < 2) {
      resumedByCmid[cmid] = true;
      return;
    }
    resumedByCmid[cmid] = true;
    try {
      iframe.contentWindow.postMessage(
        {
          source: 'vstream-host',
          command: 'seek',
          time: resumeTime
        },
        expectedOrigin || '*'
      );
    } catch (e) {
      // Ignore postMessage failure if iframe navigated away.
    }
  }

  window.addEventListener('message', function (event) {
    var data = event.data;
    if (!data || typeof data !== 'object' || data.source !== 'vstream-player' || Number(data.version) !== 1) {
      return;
    }

    var wrappers = getWrappers();
    var targetWrap = null;
    var targetIframe = null;
    var targetOrigin = '';

    for (var i = 0; i < wrappers.length; i++) {
      var wrap = wrappers[i];
      var iframe = wrap.querySelector('iframe.vstream-player-iframe');
      if (!iframe || iframe.contentWindow !== event.source) {
        continue;
      }
      var expectedOrigin = wrap.getAttribute('data-vstream-origin') || cfg.playerOrigin || '';
      if (expectedOrigin && event.origin !== expectedOrigin) {
        return;
      }
      targetWrap = wrap;
      targetIframe = iframe;
      targetOrigin = expectedOrigin;
      break;
    }

    if (!targetWrap || !targetIframe) {
      return;
    }

    if (data.videoWidth && data.videoHeight) {
      applyDynamicAspectRatio(targetWrap, data.videoWidth, data.videoHeight);
    }

    var cmid = Number(targetWrap.getAttribute('data-vstream-cmid') || cfg.cmid || 0);
    var currentTime = Number(data.currentTime || 0);
    var duration = Number(data.duration || 0);
    var percent = Number(data.percent || 0);
    var evt = String(data.event || '');

    if (evt === 'ready') {
      tryResumePlayback(targetWrap, targetIframe, cmid, targetOrigin);
    } else if (evt === 'timeupdate') {
      var threshold = Number(targetWrap.getAttribute('data-vstream-complete-threshold') || cfg.completionPercent || 0);
      var reached = threshold > 0 && percent >= threshold;
      sendProgress(cmid, currentTime, duration, percent, false, reached);
    } else if (evt === 'pause' || evt === 'seeked' || evt === 'ended') {
      sendProgress(cmid, currentTime, duration, percent, evt === 'ended', true);
    }

    targetWrap.dispatchEvent(new CustomEvent('vstream:' + evt, { bubbles: true, detail: data }));
  });
})();
