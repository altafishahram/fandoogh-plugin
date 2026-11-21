(function () {
  'use strict';
  var canHover = window.matchMedia('(hover: hover)');

  function init(root) {
    if (!root || root.dataset.faMegaReady) return;
    root.dataset.faMegaReady = '1';

    var trigger = root.querySelector('.fa-mega-trigger');
    var dropdown = root.querySelector('.fa-mega-dropdown');
    var closeButton = root.querySelector('.fa-mega-close');
    var tabs = Array.prototype.slice.call(root.querySelectorAll('.fa-mega-cat'));
    var panels = tabs.map(function (tab) { return document.getElementById(tab.dataset.panel); });
    var current = tabs.findIndex(function (tab) { return tab.classList.contains('is-active'); });
    var hydrated = false;

    // Menu images are only downloaded the first time the menu is opened.
    function hydrate() {
      if (hydrated) return;
      hydrated = true;
      root.querySelectorAll('img[data-fa-src]').forEach(function (img) {
        img.src = img.dataset.faSrc;
        img.removeAttribute('data-fa-src');
      });
    }

    var interactionMode = function () {
      var widgetMode = window.getComputedStyle(root).getPropertyValue('--fa-mega-interaction-mode').trim();
      if (widgetMode === 'click' || widgetMode === 'hover') return widgetMode;
      return root.dataset.interactionMode === 'click' ? 'click' : 'hover';
    };
    var supportsHover = function () { return interactionMode() === 'hover' && canHover.matches; };

    function open() {
      hydrate();
      root.classList.add('is-open');
      trigger.setAttribute('aria-expanded', 'true');
      dropdown.setAttribute('aria-hidden', 'false');
    }

    function close() {
      root.classList.remove('is-open');
      trigger.setAttribute('aria-expanded', 'false');
      dropdown.setAttribute('aria-hidden', 'true');
    }

    function activate(index) {
      if (index === current || index < 0) return;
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

    trigger.addEventListener('click', function () { root.classList.contains('is-open') ? close() : open(); });
    root.addEventListener('mouseenter', function () { if (supportsHover()) open(); });
    root.addEventListener('mouseleave', function () { if (supportsHover()) close(); });
    if (closeButton) {
      closeButton.addEventListener('click', function () { close(); trigger.focus(); });
    }
    tabs.forEach(function (tab, i) {
      tab.addEventListener('click', function () { activate(i); });
      tab.addEventListener('mouseenter', function () { if (supportsHover()) activate(i); });
    });
    root.addEventListener('keydown', function (event) { if (event.key === 'Escape') { close(); trigger.focus(); } });
    document.addEventListener('click', function (event) { if (!root.contains(event.target)) close(); });
  }

  function boot(scope) { (scope || document).querySelectorAll('[data-fa-mega-menu]').forEach(init); }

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
