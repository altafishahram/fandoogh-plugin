(function () {
  'use strict';

  var desktopViewport = window.matchMedia('(min-width: 1025px)');

  function init(root) {
    if (!root || root.dataset.faMegaReady) return;
    root.dataset.faMegaReady = '1';

    var trigger = root.querySelector('.fa-mega-trigger');
    var dropdown = root.querySelector('.fa-mega-dropdown');
    var closeButton = root.querySelector('.fa-mega-close');
    var content = root.querySelector('.fa-mega-content');
    var tabs = root.querySelectorAll('.fa-mega-cat');
    var data = root.querySelector('.fa-mega-panels-data');
    var panels = {};

    try {
      panels = JSON.parse(data ? data.textContent : '{}');
    } catch (error) {
      panels = {};
    }

    var interactionMode = function () {
      var widgetMode = window.getComputedStyle(root).getPropertyValue('--fa-mega-interaction-mode').trim();
      if (widgetMode === 'click' || widgetMode === 'hover') return widgetMode;
      return root.dataset.interactionMode === 'click' ? 'click' : 'hover';
    };
    var supportsHover = function () {
      return interactionMode() === 'hover' && window.matchMedia('(hover: hover)').matches;
    };

    function open() {
      root.classList.add('is-open');
      trigger.setAttribute('aria-expanded', 'true');
      dropdown.setAttribute('aria-hidden', 'false');
    }

    function close() {
      root.classList.remove('is-open');
      trigger.setAttribute('aria-expanded', 'false');
      dropdown.setAttribute('aria-hidden', 'true');
    }

    function activate(tab) {
      var panelId = tab.dataset.panel;
      if (content.dataset.loadedPanel !== panelId) {
        content.innerHTML = panels[panelId] || '';
        content.dataset.loadedPanel = panelId;
      }

      tabs.forEach(function (item) {
        var active = item === tab;
        item.classList.toggle('is-active', active);
        item.setAttribute('aria-selected', active ? 'true' : 'false');
      });
    }

    trigger.addEventListener('click', function () {
      root.classList.contains('is-open') ? close() : open();
    });
    root.addEventListener('mouseenter', function () {
      if (supportsHover()) open();
    });
    root.addEventListener('mouseleave', function () {
      if (supportsHover()) close();
    });
    closeButton.addEventListener('click', function () {
      close();
      trigger.focus();
    });
    tabs.forEach(function (tab) {
      tab.addEventListener('click', function () { activate(tab); });
      tab.addEventListener('mouseenter', function () {
        if (supportsHover()) activate(tab);
      });
    });
    root.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') {
        close();
        trigger.focus();
      }
    });
  }

  function boot(scope) {
    if (!desktopViewport.matches) return;
    (scope || document).querySelectorAll('[data-fa-mega-menu]').forEach(init);
  }

  document.addEventListener('click', function (event) {
    if (event.target.closest('[data-fa-mega-menu]')) return;
    document.querySelectorAll('[data-fa-mega-menu].is-open').forEach(function (root) {
      root.classList.remove('is-open');
      var trigger = root.querySelector('.fa-mega-trigger');
      var dropdown = root.querySelector('.fa-mega-dropdown');
      if (trigger) trigger.setAttribute('aria-expanded', 'false');
      if (dropdown) dropdown.setAttribute('aria-hidden', 'true');
    });
  });

  document.addEventListener('DOMContentLoaded', function () { boot(); });
  desktopViewport.addEventListener('change', function (event) {
    if (event.matches) boot();
  });
  window.addEventListener('elementor/frontend/init', function () {
    if (window.elementorFrontend) {
      elementorFrontend.hooks.addAction('frontend/element_ready/global', function ($scope) {
        boot($scope[0]);
      });
    }
  });
}());
