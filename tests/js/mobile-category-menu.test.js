import { beforeAll, describe, expect, it } from 'vitest';

describe('mobile category menu', () => {
  let root;
  let level;
  let back;
  let mobileMatches = true;
  let mobileChange;

  beforeAll(async () => {
    const tree = [
      {
        id: '10',
        label: 'دسته اصلی',
        image: 'https://example.test/category.jpg',
        children: [
          {
            id: '11',
            label: 'زیر دسته',
            children: [
              {
                id: '12',
                label: 'دسته عمیق',
                url: 'https://example.test/category/deep',
              },
            ],
          },
          {
            id: '14',
            label: 'دسته هم‌سطح',
            url: 'https://example.test/category/sibling',
          },
        ],
      },
      {
        id: '20',
        label: 'دسته مستقل',
        url: 'https://example.test/category/standalone',
      },
    ];

    window.matchMedia = (query) => ({
      matches: query === '(max-width: 1024px)' ? mobileMatches : false,
      addEventListener: (event, callback) => {
        if (query === '(max-width: 1024px)') mobileChange = callback;
      },
    });

    document.body.innerHTML = `
      <script id="shared-mobile-data" type="application/json"></script>
      <nav data-fa-mobile-nav data-fa-menu-data-id="shared-mobile-data" data-home-label="خانه">
        <header>
          <button class="fa-mobile-nav-back" type="button" hidden>بازگشت</button>
          <p class="fa-mobile-nav-crumb">خانه</p>
        </header>
        <ul class="fa-mobile-nav-level" data-level="root"></ul>
      </nav>`;

    root = document.querySelector('[data-fa-mobile-nav]');
    document.getElementById('shared-mobile-data').textContent = JSON.stringify(tree);

    Object.defineProperty(document, 'readyState', { configurable: true, value: 'complete' });
    await import('../../modules/mega-menu/Assets/js/mobile-category-menu.js');

    level = root.querySelector('.fa-mobile-nav-level');
    back = root.querySelector('.fa-mobile-nav-back');
  });

  it('does not build the mobile menu DOM above its CSS breakpoint', () => {
    const hiddenRoot = root.cloneNode(true);
    delete hiddenRoot.dataset.faMobileNavReady;
    hiddenRoot.querySelector('.fa-mobile-nav-level').replaceChildren();
    document.body.appendChild(hiddenRoot);
    mobileMatches = false;
    mobileChange({ matches: false });
    expect(hiddenRoot.dataset.faMobileNavReady).toBeUndefined();
    expect(hiddenRoot.querySelector('.fa-mobile-nav-level').children).toHaveLength(0);

    mobileMatches = true;
    mobileChange({ matches: true });
    expect(hiddenRoot.dataset.faMobileNavReady).toBe('1');
    expect(hiddenRoot.querySelector('.fa-mobile-nav-level').children).toHaveLength(2);
  });

  it('renders only the current level and opens children on demand', () => {
    expect(level.children).toHaveLength(2);
    expect(root.querySelectorAll('.fa-mobile-nav-level')).toHaveLength(1);
    expect(level.querySelector('img').loading).toBe('lazy');
    expect(level.querySelector('img').alt).toBe('');
    expect(level.querySelector('[data-target="10"]').getAttribute('aria-label')).toBe('نمایش زیر دسته‌های دسته اصلی');
    expect(level.querySelector('[data-target="10"]').getAttribute('aria-expanded')).toBe('false');
    expect(level.querySelector('[data-target="10"]').getAttribute('aria-controls')).toBe(level.id);
    expect(level.querySelector('li').querySelectorAll('span')).toHaveLength(2);
    expect(level.querySelector('li').querySelector('.fa-mobile-nav-item-content')).toBeNull();
    expect(level.querySelector('li').querySelector('.fa-mobile-nav-image-wrap')).toBeNull();

    const rootCategoryButton = level.querySelector('[data-target="10"]');
    rootCategoryButton.click();
    expect(rootCategoryButton.getAttribute('aria-expanded')).toBe('true');

    expect(level.children).toHaveLength(2);
    expect(level.querySelector('a').getAttribute('href')).toBe('https://example.test/category/sibling');
    expect(level.querySelector('a').getAttribute('aria-label')).toBe('دسته هم‌سطح');
    expect(back.hidden).toBe(false);
    expect(root.querySelector('.fa-mobile-nav-crumb').textContent).toBe('خانه > دسته اصلی');
    expect(document.activeElement).toBe(level.querySelector('[data-target="11"]'));

    level.querySelector('[data-target="11"]').click();
    expect(level.children).toHaveLength(1);
    expect(level.querySelector('a').getAttribute('href')).toBe('https://example.test/category/deep');
    expect(root.querySelector('.fa-mobile-nav-crumb').textContent).toBe('خانه > دسته اصلی > زیر دسته');
    expect(document.activeElement).toBe(level.querySelector('a'));

    back.click();
    expect(level.children).toHaveLength(2);
    expect(level.querySelector('[data-target="11"]').classList.contains('is-selected')).toBe(true);
    expect(level.querySelector('[data-target="11"]').getAttribute('aria-expanded')).toBe('false');
    expect(document.activeElement).toBe(level.querySelector('[data-target="11"]'));
    expect(root.querySelector('.fa-mobile-nav-crumb').textContent).toBe('خانه > دسته اصلی');
  });

  it('returns to the previous level', () => {
    back.click();

    expect(level.children).toHaveLength(2);
    expect(level.dataset.level).toBe('root');
    expect(back.hidden).toBe(true);
    expect(root.querySelector('.fa-mobile-nav-crumb').textContent).toBe('خانه');
    expect(level.querySelector('.fa-mobile-nav-item.is-selected')).toBeNull();
    expect(document.activeElement).toBe(level.querySelector('[data-target="10"]'));
  });
});
