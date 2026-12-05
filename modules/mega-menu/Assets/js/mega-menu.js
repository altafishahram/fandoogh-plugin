(function () {
  'use strict';

  var desktopViewport = window.matchMedia('(min-width: 1025px)');

  function createTab(item, instance, active) {
    var panelId = instance + '-panel-' + item.id;
    var tab = document.createElement('button');
    tab.type = 'button';
    tab.id = instance + '-tab-' + item.id;
    tab.tabIndex = active ? 0 : -1;
    tab.className = 'fa-mega-cat' + (active ? ' is-active' : '');
    tab.setAttribute('role', 'tab');
    tab.setAttribute('aria-label', item.label || '');
    tab.setAttribute('aria-selected', active ? 'true' : 'false');
    tab.setAttribute('aria-controls', panelId);
    tab.dataset.panel = panelId;

    if (item.image) {
      var image = document.createElement('img');
      image.className = 'fa-mega-cat-icon';
      image.src = item.image;
      image.alt = '';
      image.loading = 'lazy';
      image.decoding = 'async';
      tab.appendChild(image);
    }

    var label = document.createElement('span');
    label.textContent = item.label || '';
    tab.appendChild(label);
    return tab;
  }

  function createPanel(item, instance, tabId, metadata) {
    var itemMetadata = metadata[item.id] || {};
    var counts = itemMetadata.counts || {};
    var panel = document.createElement('section');
    panel.id = instance + '-panel-' + item.id;
    panel.className = 'fa-mega-panel is-active';
    panel.setAttribute('role', 'tabpanel');
    panel.setAttribute('aria-labelledby', tabId);
    panel.tabIndex = 0;

    var header = document.createElement('header');
    header.className = 'fa-mega-panel-header';
    var title = document.createElement('h3');
    title.textContent = item.label || '';
    header.appendChild(title);

    if (item.url) {
      var allLink = document.createElement('a');
      allLink.href = item.url;
      allLink.textContent = 'مشاهده همه';
      allLink.setAttribute('aria-label', 'مشاهده همه دسته‌بندی ' + (item.label || ''));
      var arrow = document.createElement('span');
      arrow.className = 'dashicons dashicons-arrow-left-alt';
      arrow.setAttribute('aria-hidden', 'true');
      allLink.appendChild(arrow);
      header.appendChild(allLink);
    }
    panel.appendChild(header);

    var children = Array.isArray(item.children) ? item.children : [];
    if (!children.length) {
      var empty = document.createElement('p');
      empty.className = 'fa-mega-empty';
      empty.textContent = 'این دسته‌بندی زیر‌دسته‌ای ندارد.';
      panel.appendChild(empty);
    } else {
      var grid = document.createElement('div');
      grid.className = 'fa-mega-subcat-grid';
      children.forEach(function (child) {
        if (!child.url) return;
        var link = document.createElement('a');
        link.href = child.url;
        link.className = 'fa-mega-subcat-item' + (child.image ? ' has-image' : '');
        link.setAttribute('aria-label', child.label || '');

        if (child.image) {
          var image = document.createElement('img');
          image.className = 'fa-mega-subcat-icon';
          image.src = child.image;
          image.alt = '';
          image.loading = 'lazy';
          image.decoding = 'async';
          link.appendChild(image);
        }

        var name = document.createElement('strong');
        name.textContent = child.label || '';
        link.appendChild(name);

        var count = document.createElement('small');
        count.textContent = counts[child.id] || '';
        link.appendChild(count);
        grid.appendChild(link);
      });
      panel.appendChild(grid);
    }

    if (itemMetadata.banner_html) {
      var banner = document.createElement('div');
      banner.innerHTML = itemMetadata.banner_html;
      while (banner.firstChild) panel.appendChild(banner.firstChild);
    }

    return panel;
  }

  function init(root) {
    if (!root || root.dataset.faMegaReady) return;

    var dataElement = document.getElementById(root.dataset.faMegaDataId || '');
    var metadataElement = document.getElementById(root.dataset.faMegaMetaId || '');
    var categories;
    var metadata = {};
    try {
      categories = JSON.parse(dataElement ? dataElement.textContent : 'null');
      metadata = JSON.parse(metadataElement ? metadataElement.textContent : '{}');
    } catch (error) {
      return;
    }
    if (!Array.isArray(categories) || !categories.length) return;
    if (!metadata || typeof metadata !== 'object' || Array.isArray(metadata)) metadata = {};

    var trigger = root.querySelector('.fa-mega-trigger');
    var dropdown = root.querySelector('.fa-mega-dropdown');
    var closeButton = root.querySelector('.fa-mega-close');
    var sidebar = root.querySelector('.fa-mega-sidebar');
    var content = root.querySelector('.fa-mega-content');
    if (!trigger || !dropdown || !closeButton || !sidebar || !content) return;

    root.dataset.faMegaReady = '1';
    var instance = root.dataset.faMegaInstance || root.id || 'fa-mega';
    var tabs = [];
    var activeItem = categories[0];
    var activeTabId = instance + '-tab-' + activeItem.id;
    var activePanelId = instance + '-panel-' + activeItem.id;

    function interactionMode() {
      var widgetMode = window.getComputedStyle(root).getPropertyValue('--fa-mega-interaction-mode').trim();
      if (widgetMode === 'click' || widgetMode === 'hover') return widgetMode;
      return root.dataset.interactionMode === 'click' ? 'click' : 'hover';
    }

    function supportsHover() {
      return interactionMode() === 'hover' && window.matchMedia('(hover: hover)').matches;
    }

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

    function activate(item, tab) {
      var panelId = tab.dataset.panel;
      if (activePanelId !== panelId) {
        content.replaceChildren(createPanel(item, instance, tab.id, metadata));
        activePanelId = panelId;
        activeTabId = tab.id;
        content.dataset.loadedPanel = panelId;
      }

      activeItem = item;
      tabs.forEach(function (entry) {
        var active = entry.tab === tab;
        entry.tab.classList.toggle('is-active', active);
        entry.tab.setAttribute('aria-selected', active ? 'true' : 'false');
        entry.tab.tabIndex = active ? 0 : -1;
      });
    }

    sidebar.addEventListener('click', function (event) {
      var tab = event.target.closest('[role="tab"]');
      if (!tab || !sidebar.contains(tab)) return;
      var entry = tabs.find(function (candidate) { return candidate.tab === tab; });
      if (entry) activate(entry.item, entry.tab);
    });

    sidebar.addEventListener('mouseover', function (event) {
      var tab = event.target.closest('[role="tab"]');
      if (!tab || !sidebar.contains(tab) || !supportsHover()) return;
      if (event.relatedTarget && tab.contains(event.relatedTarget)) return;
      var entry = tabs.find(function (candidate) { return candidate.tab === tab; });
      if (entry) activate(entry.item, entry.tab);
    });

    sidebar.addEventListener('keydown', function (event) {
      var currentTab = event.target.closest('[role="tab"]');
      if (!currentTab) return;

      var currentIndex = tabs.findIndex(function (entry) { return entry.tab === currentTab; });
      if (currentIndex < 0) return;

      var nextIndex = currentIndex;
      if (event.key === 'ArrowDown') nextIndex = (currentIndex + 1) % tabs.length;
      else if (event.key === 'ArrowUp') nextIndex = (currentIndex - 1 + tabs.length) % tabs.length;
      else if (event.key === 'Home') nextIndex = 0;
      else if (event.key === 'End') nextIndex = tabs.length - 1;
      else return;

      event.preventDefault();
      var next = tabs[nextIndex];
      activate(next.item, next.tab);
      next.tab.focus();
    });

    categories.forEach(function (item, index) {
      var tab = createTab(item, instance, index === 0);
      tabs.push({ item: item, tab: tab });
      sidebar.appendChild(tab);
    });

    content.replaceChildren(createPanel(activeItem, instance, activeTabId, metadata));
    content.dataset.loadedPanel = activePanelId;

    trigger.addEventListener('click', function () {
      root.classList.contains('is-open') ? close() : open();
    });
    root.addEventListener('mouseenter', function () {
      if (supportsHover()) open();
    });
    root.addEventListener('mouseleave', function () {
      if (supportsHover() && !root.contains(document.activeElement)) close();
    });
    root.addEventListener('focusout', function (event) {
      if (supportsHover() && !root.matches(':hover') && !root.contains(event.relatedTarget)) close();
    });
    closeButton.addEventListener('click', function () {
      close();
      trigger.focus();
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

  function closeMenu(root) {
    root.classList.remove('is-open');
    var trigger = root.querySelector('.fa-mega-trigger');
    var dropdown = root.querySelector('.fa-mega-dropdown');
    if (trigger) trigger.setAttribute('aria-expanded', 'false');
    if (dropdown) dropdown.setAttribute('aria-hidden', 'true');
  }

  document.addEventListener('click', function (event) {
    if (event.target.closest('[data-fa-mega-menu]')) return;
    document.querySelectorAll('[data-fa-mega-menu].is-open').forEach(closeMenu);
  });

  function onReady() { boot(); }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', onReady, { once: true });
  } else {
    boot();
  }
  desktopViewport.addEventListener('change', function (event) {
    if (event.matches) {
      boot();
    } else {
      document.querySelectorAll('[data-fa-mega-menu].is-open').forEach(closeMenu);
    }
  });
  window.addEventListener('elementor/frontend/init', function () {
    if (window.elementorFrontend) {
      elementorFrontend.hooks.addAction('frontend/element_ready/global', function ($scope) {
        boot($scope[0]);
      });
    }
  });
}());
