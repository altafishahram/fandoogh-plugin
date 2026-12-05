import { beforeAll, describe, expect, it } from 'vitest';

describe('mega menu', () => {
  let root;
  let trigger;
  let dropdown;
  let closeButton;
  let firstTab;
  let secondTab;
  let content;
  let desktopMatches = true;
  let hoverMatches = false;
  let desktopChange;

  beforeAll(async () => {
    window.matchMedia = (query) => ({
      matches: query === '(min-width: 1025px)' ? desktopMatches : (query === '(hover: hover)' ? hoverMatches : false),
      addEventListener: (event, callback) => {
        if (query === '(min-width: 1025px)') desktopChange = callback;
      },
    });
    document.body.innerHTML = `
      <script id="shared-menu-data" type="application/json">[
        {"id":"one","label":"دسته اول","url":"https://example.test/one","children":[{"id":"child-one","label":"زیر دسته اول","url":"https://example.test/child-one"}]},
        {"id":"two","label":"دسته دوم","url":"https://example.test/two","children":[{"id":"child-two","label":"زیر دسته دوم","url":"https://example.test/child-two"}]}
      ]</script>
      <script id="shared-menu-meta" type="application/json">{
        "one":{"counts":{"child-one":"2 محصول"},"banner_html":"<div class='fa-mega-banner'>بنر</div>"},
        "two":{"counts":{"child-two":"3 محصول"}}
      }</script>
      <nav data-fa-mega-menu data-fa-mega-data-id="shared-menu-data" data-fa-mega-meta-id="shared-menu-meta" data-fa-mega-instance="mega-instance">
        <button class="fa-mega-trigger" aria-expanded="false"></button>
        <section class="fa-mega-dropdown" aria-hidden="true">
          <button class="fa-mega-close"></button>
          <div class="fa-mega-sidebar" role="tablist" aria-orientation="vertical"></div>
          <div class="fa-mega-content"></div>
        </section>
      </nav>`;

    Object.defineProperty(document, 'readyState', { configurable: true, value: 'complete' });
    await import('../../modules/mega-menu/Assets/js/mega-menu.js');

    root = document.querySelector('[data-fa-mega-menu]');
    trigger = root.querySelector('.fa-mega-trigger');
    dropdown = root.querySelector('.fa-mega-dropdown');
    closeButton = root.querySelector('.fa-mega-close');
    firstTab = root.querySelectorAll('.fa-mega-cat')[0];
    secondTab = root.querySelectorAll('.fa-mega-cat')[1];
    content = root.querySelector('.fa-mega-content');
  });

  it('does not initialize the desktop menu below its CSS breakpoint', () => {
    const hiddenRoot = root.cloneNode(true);
    delete hiddenRoot.dataset.faMegaReady;
    document.body.appendChild(hiddenRoot);
    trigger.click();
    expect(root.classList.contains('is-open')).toBe(true);

    desktopMatches = false;
    desktopChange({ matches: false });
    expect(root.classList.contains('is-open')).toBe(false);
    expect(trigger.getAttribute('aria-expanded')).toBe('false');
    expect(dropdown.getAttribute('aria-hidden')).toBe('true');
    expect(hiddenRoot.dataset.faMegaReady).toBeUndefined();

    desktopMatches = true;
    desktopChange({ matches: true });
    expect(hiddenRoot.dataset.faMegaReady).toBe('1');
  });

  it('opens and closes with accessible state', () => {
    trigger.click();
    expect(root.classList.contains('is-open')).toBe(true);
    expect(trigger.getAttribute('aria-expanded')).toBe('true');
    expect(dropdown.getAttribute('aria-hidden')).toBe('false');

    closeButton.click();
    expect(root.classList.contains('is-open')).toBe(false);
    expect(trigger.getAttribute('aria-expanded')).toBe('false');
    expect(dropdown.getAttribute('aria-hidden')).toBe('true');
  });

  it('keeps hover menu open while keyboard focus remains inside', () => {
    hoverMatches = true;
    root.dispatchEvent(new MouseEvent('mouseenter'));
    expect(root.classList.contains('is-open')).toBe(true);

    firstTab.focus();
    root.dispatchEvent(new MouseEvent('mouseleave'));
    expect(root.classList.contains('is-open')).toBe(true);

    root.dispatchEvent(new FocusEvent('focusout', { bubbles: true, relatedTarget: document.body }));
    expect(root.classList.contains('is-open')).toBe(false);
    expect(trigger.getAttribute('aria-expanded')).toBe('false');
    hoverMatches = false;
  });

  it('supports vertical tab keyboard navigation and complete ARIA relationships', () => {
    expect(firstTab.tabIndex).toBe(0);
    expect(firstTab.getAttribute('aria-label')).toBe('دسته اول');
    expect(secondTab.tabIndex).toBe(-1);
    expect(content.querySelector('[role="tabpanel"]').getAttribute('aria-labelledby')).toBe(firstTab.id);

    firstTab.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowDown', bubbles: true }));
    expect(secondTab.classList.contains('is-active')).toBe(true);
    expect(secondTab.tabIndex).toBe(0);
    expect(firstTab.tabIndex).toBe(-1);
    expect(content.querySelector('[role="tabpanel"]').getAttribute('aria-labelledby')).toBe(secondTab.id);

    secondTab.dispatchEvent(new KeyboardEvent('keydown', { key: 'Home', bubbles: true }));
    expect(firstTab.classList.contains('is-active')).toBe(true);
    expect(firstTab.tabIndex).toBe(0);

    firstTab.dispatchEvent(new KeyboardEvent('keydown', { key: 'End', bubbles: true }));
    expect(secondTab.classList.contains('is-active')).toBe(true);
    expect(secondTab.tabIndex).toBe(0);

    secondTab.dispatchEvent(new KeyboardEvent('keydown', { key: 'Home', bubbles: true }));
    expect(firstTab.classList.contains('is-active')).toBe(true);
  });

  it('builds category tabs and panels from the shared category payload', () => {
    expect(root.querySelectorAll('.fa-mega-cat')).toHaveLength(2);
    expect(content.querySelector('.fa-mega-panel h3').textContent).toBe('دسته اول');
    expect(content.querySelector('.fa-mega-banner').textContent).toBe('بنر');

    secondTab.click();
    expect(secondTab.classList.contains('is-active')).toBe(true);
    expect(secondTab.getAttribute('aria-selected')).toBe('true');
    expect(content.dataset.loadedPanel).toBe('mega-instance-panel-two');
    expect(content.querySelector('.fa-mega-panel h3').textContent).toBe('دسته دوم');
    expect(content.querySelector('.fa-mega-subcat-item strong').textContent).toBe('زیر دسته دوم');
    expect(content.querySelector('.fa-mega-subcat-item').getAttribute('aria-label')).toBe('زیر دسته دوم');
    expect(content.querySelector('.fa-mega-panel-header a').getAttribute('aria-label')).toBe('مشاهده همه دسته‌بندی دسته دوم');
    expect(content.querySelector('.fa-mega-subcat-item small').textContent).toBe('3 محصول');
  });
});
