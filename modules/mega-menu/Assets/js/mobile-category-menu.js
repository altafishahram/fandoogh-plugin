(function () {
  'use strict';

  var mobileViewport = window.matchMedia('(max-width: 1024px)');

  function init(root) {
    if (!root || root.dataset.faMobileNavReady) return;
    root.dataset.faMobileNavReady = '1';

    var back = root.querySelector('.fa-mobile-nav-back');
    var crumb = root.querySelector('.fa-mobile-nav-crumb');
    var level = root.querySelector('.fa-mobile-nav-level');
    var home = root.dataset.homeLabel || 'خانه';
    var treeData = root.querySelector('.fa-mobile-nav-tree-data');
    var tree;

    try {
      tree = JSON.parse(treeData ? treeData.textContent : '[]');
    } catch (error) {
      return;
    }

    var trail = [];
    var currentItems = [];

    function show(items, id) {
      currentItems = items;
      level.replaceChildren();
      items.forEach(function (item) {
        var li = document.createElement('li');
        var control = item.children && item.children.length
          ? document.createElement('button')
          : document.createElement('a');

        control.className = 'fa-mobile-nav-item';
        if (control.tagName === 'BUTTON') {
          control.type = 'button';
          control.dataset.target = String(item.id);
          control.dataset.label = item.label || '';
        } else {
          control.href = item.url || '#';
        }

        if (item.image) {
          var image = document.createElement('img');
          image.className = 'fa-mobile-nav-image';
          image.src = item.image;
          image.alt = item.label || '';
          image.loading = 'lazy';
          image.decoding = 'async';
          control.appendChild(image);
        }

        var label = document.createElement('span');
        label.className = 'fa-mobile-nav-label';
        label.textContent = item.label || '';
        control.appendChild(label);

        if (control.tagName === 'BUTTON') {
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
      if (!node || !node.children || !node.children.length) return;

      root.querySelectorAll('.fa-mobile-nav-item.is-selected').forEach(function (selected) {
        selected.classList.remove('is-selected');
      });
      item.classList.add('is-selected');
      trail.push(node);
      show(node.children, String(node.id));
    });

    back.addEventListener('click', function () {
      trail.pop();
      root.querySelectorAll('.fa-mobile-nav-item.is-selected').forEach(function (selected) {
        selected.classList.remove('is-selected');
      });

      var parent = trail.length ? trail[trail.length - 1] : null;
      var items = parent ? parent.children : tree;
      show(items, parent ? String(parent.id) : 'root');

      if (trail.length) {
        var previous = root.querySelector('[data-target="' + trail[trail.length - 1].id + '"]');
        if (previous) previous.classList.add('is-selected');
      }
    });

    show(tree, 'root');
  }

  function boot(scope) {
    if (!mobileViewport.matches) return;
    (scope || document).querySelectorAll('[data-fa-mobile-nav]').forEach(init);
  }

  document.addEventListener('DOMContentLoaded', function () { boot(); });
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
