(function () {
  'use strict';
  var canHover = window.matchMedia('(hover: hover)');
  var instances = [];

  function positionDropdown(root, dropdown) {
    if (window.innerWidth <= 600) {
      dropdown.style.removeProperty('--fa-mega-offset-x');
      return;
    }
    dropdown.style.setProperty('--fa-mega-offset-x', '0px');
    var rect = dropdown.getBoundingClientRect();
    var margin = 12;
    var shift = 0;

    if (rect.left < margin) {
      shift = margin - rect.left;
    } else if (rect.right > window.innerWidth - margin) {
      shift = (window.innerWidth - margin) - rect.right;
    }
    dropdown.style.setProperty('--fa-mega-offset-x', Math.round(shift) + 'px');
  }

  function hydrateScope(scope) {
    if (!scope) return;
    scope.querySelectorAll('img[data-fa-src]').forEach(function (img) {
      img.src = img.dataset.faSrc;
      img.removeAttribute('data-fa-src');
    });
  }

  function init(root) {
    if (!root || root.dataset.faMegaReady) return;
    root.dataset.faMegaReady = '1';

    var trigger = root.querySelector('.fa-mega-trigger');
    var dropdown = root.querySelector('.fa-mega-dropdown');
    var contentArea = root.querySelector('.fa-mega-content');
    var closeButton = root.querySelector('.fa-mega-close');
    var tabs = Array.prototype.slice.call(root.querySelectorAll('.fa-mega-cat'));
    var panels = tabs.map(function (tab) { return document.getElementById(tab.dataset.panel); });
    var current = tabs.findIndex(function (tab) { return tab.classList.contains('is-active'); });
    var sidebarHydrated = false;
    var closeTimer = null;

    function ensurePanel(index) {
      if (panels[index]) return panels[index];
      var tab = tabs[index];
      if (!tab || !tab.dataset.template) return null;
      var tpl = document.getElementById(tab.dataset.template);
      if (!tpl || !tpl.content) return null;
      var clone = tpl.content.firstElementChild.cloneNode(true);
      contentArea.appendChild(clone);
      tpl.remove();
      panels[index] = clone;
      return clone;
    }

    var interactionMode = function () {
      var widgetMode = window.getComputedStyle(root).getPropertyValue('--fa-mega-interaction-mode').trim();
      if (widgetMode === 'click' || widgetMode === 'hover') return widgetMode;
      return root.dataset.interactionMode === 'click' ? 'click' : 'hover';
    };
    var supportsHover = function () { return interactionMode() === 'hover' && canHover.matches; };

    function open() {
      clearTimeout(closeTimer);
      if (!sidebarHydrated) {
        sidebarHydrated = true;
        hydrateScope(root.querySelector('.fa-mega-sidebar'));
      }
      var activePanel = ensurePanel(current);
      hydrateScope(activePanel);
      root.classList.add('is-open');
      trigger.setAttribute('aria-expanded', 'true');
      dropdown.setAttribute('aria-hidden', 'false');
      positionDropdown(root, dropdown);
    }

    function close() {
      clearTimeout(closeTimer);
      root.classList.remove('is-open');
      trigger.setAttribute('aria-expanded', 'false');
      dropdown.setAttribute('aria-hidden', 'true');
    }

    function activate(index) {
      if (index === current || index < 0) return;
      var nextPanel = ensurePanel(index);
      hydrateScope(nextPanel);

      [current, index].forEach(function (i) {
        var on = i === index;
        if (i < 0) return;
        tabs[i].classList.toggle('is-active', on);
        tabs[i].setAttribute('aria-selected', on ? 'true' : 'false');
        if (panels[i]) {
          panels[i].classList.toggle('is-active', on);
          panels[i].hidden = !on;
        }
      });
      current = index;
    }

    trigger.addEventListener('click', function () {
      root.classList.contains('is-open') ? close() : open();
    });
    root.addEventListener('mouseenter', function () {
      if (supportsHover()) open();
    });
    root.addEventListener('mouseleave', function () {
      if (supportsHover()) {
        closeTimer = setTimeout(close, 120);
      }
    });
    if (closeButton) {
      closeButton.addEventListener('click', function () { close(); trigger.focus(); });
    }
    tabs.forEach(function (tab, i) {
      tab.addEventListener('click', function () { activate(i); });
      tab.addEventListener('mouseenter', function () { if (supportsHover()) activate(i); });
    });
    root.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') { close(); trigger.focus(); }
    });

    instances.push({ root: root, dropdown: dropdown, close: close });
  }

  document.addEventListener('click', function (event) {
    instances.forEach(function (inst) {
      if (!inst.root.contains(event.target)) inst.close();
    });
  });

  window.addEventListener('resize', function () {
    instances.forEach(function (inst) {
      if (inst.root.classList.contains('is-open')) {
        positionDropdown(inst.root, inst.dropdown);
      }
    });
  }, { passive: true });

  function boot(scope) {
    (scope || document).querySelectorAll('[data-fa-mega-menu]').forEach(init);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { boot(); });
  } else {
    boot();
  }

  window.addEventListener('elementor/frontend/init', function () {
    if (window.elementorFrontend) {
      elementorFrontend.hooks.addAction('frontend/element_ready/global', function ($scope) {
        boot($scope[0]);
      });
    }
  });
}());
