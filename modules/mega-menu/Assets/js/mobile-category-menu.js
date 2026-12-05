(function () {
  'use strict';

  var mobileViewport = window.matchMedia('(max-width: 1024px)');

  function init(root) {
    if (!root || root.dataset.faMobileNavReady) return;

    var dataElement = document.getElementById(root.dataset.faMenuDataId || '');
    var tree;
    try {
      tree = JSON.parse(dataElement ? dataElement.textContent : 'null');
    } catch (error) {
      return;
    }
    if (!Array.isArray(tree)) return;

    var back = root.querySelector('.fa-mobile-nav-back');
    var crumb = root.querySelector('.fa-mobile-nav-crumb');
    var level = root.querySelector('.fa-mobile-nav-level');
    if (!back || !crumb || !level) return;
    if (!level.id) level.id = (root.id || 'fa-mobile-nav') + '-level';
    back.setAttribute('aria-label', 'بازگشت به دسته قبلی');

    root.dataset.faMobileNavReady = '1';
    var home = root.dataset.homeLabel || 'خانه';
    var trail = [];
    var currentItems = [];

    function show(items, id) {
      currentItems = items;
      level.replaceChildren();

      items.forEach(function (item) {
        var li = document.createElement('li');
        var hasChildren = Array.isArray(item.children) && item.children.length > 0;
        var control = hasChildren ? document.createElement('button') : document.createElement('a');

        control.className = 'fa-mobile-nav-item';
        if (hasChildren) {
          control.type = 'button';
          control.dataset.target = String(item.id);
          control.dataset.label = item.label || '';
          control.setAttribute('aria-label', 'نمایش زیر دسته‌های ' + (item.label || ''));
          control.setAttribute('aria-expanded', 'false');
          control.setAttribute('aria-controls', level.id);
        } else {
          control.href = item.url || '#';
          control.setAttribute('aria-label', item.label || '');
        }

        if (item.image) {
          var image = document.createElement('img');
          image.className = 'fa-mobile-nav-image';
          image.src = item.image;
          image.alt = '';
          image.loading = 'lazy';
          image.decoding = 'async';
          control.appendChild(image);
        }

        var label = document.createElement('span');
        label.className = 'fa-mobile-nav-label';
        label.textContent = item.label || '';
        control.appendChild(label);

        if (hasChildren) {
          var arrow = document.createElement('span');
          arrow.className = 'dashicons dashicons-arrow-left-alt2';
          arrow.setAttribute('aria-hidden', 'true');
          control.appendChild(arrow);
        }

        li.appendChild(control);
        level.appendChild(li);
      });

      level.dataset.level = id;
      back.hidden = trail.length === 0;
      crumb.textContent = [home].concat(trail.map(function (item) { return item.label; })).join(' > ');
    }

    root.addEventListener('click', function (event) {
      var item = event.target.closest('[data-target]');
      if (!item || !root.contains(item)) return;
      event.preventDefault();

      var targetId = String(item.dataset.target);
      var node = currentItems.find(function (entry) { return String(entry.id) === targetId; });
      if (!node || !Array.isArray(node.children) || !node.children.length) return;

      root.querySelectorAll('.fa-mobile-nav-item.is-selected').forEach(function (selected) {
        selected.classList.remove('is-selected');
      });
      item.classList.add('is-selected');
      item.setAttribute('aria-expanded', 'true');
      trail.push(node);
      show(node.children, String(node.id));
      var firstItem = level.querySelector('.fa-mobile-nav-item');
      if (firstItem) firstItem.focus();
    });

    back.addEventListener('click', function () {
      var selectedNode = trail.pop();
      root.querySelectorAll('.fa-mobile-nav-item.is-selected').forEach(function (selected) {
        selected.classList.remove('is-selected');
      });

      var parent = trail.length ? trail[trail.length - 1] : null;
      var items = parent ? parent.children : tree;
      show(items, parent ? String(parent.id) : 'root');

      var focusTarget = null;
      if (selectedNode) {
        focusTarget = level.querySelector('[data-target="' + selectedNode.id + '"]');
        if (focusTarget) {
          focusTarget.setAttribute('aria-expanded', 'false');
          if (trail.length) focusTarget.classList.add('is-selected');
        }
      }

      if (!focusTarget) focusTarget = level.querySelector('.fa-mobile-nav-item');
      if (focusTarget) focusTarget.focus();
    });

    show(tree, 'root');
  }

  function boot(scope) {
    if (!mobileViewport.matches) return;
    (scope || document).querySelectorAll('[data-fa-mobile-nav]').forEach(init);
  }

  function onReady() { boot(); }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', onReady, { once: true });
  } else {
    boot();
  }
  mobileViewport.addEventListener('change', function (event) {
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
