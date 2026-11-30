(function () {
  'use strict';

  function init(root) {
    if (!root || root.dataset.faMobileNavReady) return;
    root.dataset.faMobileNavReady = '1';

    var back = root.querySelector('.fa-mobile-nav-back');
    var crumb = root.querySelector('.fa-mobile-nav-crumb');
    var level = root.querySelector('.fa-mobile-nav-level');
    var home = root.dataset.homeLabel || 'خانه';
    var tree;

    try {
      tree = JSON.parse(root.dataset.tree || '[]');
    } catch (error) {
      return;
    }

    var trail = [];
    var nodes = new Map();

    function index(items) {
      items.forEach(function (item) {
        nodes.set(String(item.id), item);
        if (Array.isArray(item.children)) index(item.children);
      });
    }

    function show(items, id) {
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

        var content = document.createElement('span');
        content.className = 'fa-mobile-nav-item-content';

        if (item.image) {
          var imageWrap = document.createElement('span');
          imageWrap.className = 'fa-mobile-nav-image-wrap';
          var image = document.createElement('img');
          image.className = 'fa-mobile-nav-image';
          image.src = item.image;
          image.alt = item.label || '';
          image.loading = 'lazy';
          image.decoding = 'async';
          imageWrap.appendChild(image);
          content.appendChild(imageWrap);
        }

        var label = document.createElement('span');
        label.className = 'fa-mobile-nav-label';
        label.textContent = item.label || '';
        content.appendChild(label);
        control.appendChild(content);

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

      var node = nodes.get(String(item.dataset.target));
      if (!node || !node.children || !node.children.length) return;

      root.querySelectorAll('.fa-mobile-nav-item.is-selected').forEach(function (selected) {
        selected.classList.remove('is-selected');
      });
      item.classList.add('is-selected');
      trail.push({ id: String(node.id), label: node.label || '' });
      show(node.children, String(node.id));
    });

    back.addEventListener('click', function () {
      trail.pop();
      root.querySelectorAll('.fa-mobile-nav-item.is-selected').forEach(function (selected) {
        selected.classList.remove('is-selected');
      });

      var parent = trail.length ? nodes.get(trail[trail.length - 1].id) : null;
      var items = parent ? parent.children : tree;
      show(items, parent ? String(parent.id) : 'root');

      if (trail.length) {
        var previous = root.querySelector('[data-target="' + trail[trail.length - 1].id + '"]');
        if (previous) previous.classList.add('is-selected');
      }
    });

    index(tree);
    show(tree, 'root');
  }

  function boot(scope) {
    (scope || document).querySelectorAll('[data-fa-mobile-nav]').forEach(init);
  }

  document.addEventListener('DOMContentLoaded', function () { boot(); });
  window.addEventListener('elementor/frontend/init', function () {
    if (window.elementorFrontend) {
      elementorFrontend.hooks.addAction('frontend/element_ready/global', function ($scope) {
        boot($scope[0]);
      });
    }
  });
}());
